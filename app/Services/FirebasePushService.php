<?php

namespace App\Services;

use App\Models\MobilePushToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Sends push notifications via Firebase Cloud Messaging HTTP v1.
 *
 * Uses pure PHP OpenSSL to mint a short-lived Google OAuth2 access token from
 * storage/app/firebase-service-account.json — no Composer Firebase packages.
 *
 * Supports:
 * - Broadcast to the "all_users" topic (everyone, including guests)
 * - Targeted send to tokens for a Customer Type (customers.user_type) or guests
 */
class FirebasePushService
{
    public const SERVICE_ACCOUNT_RELATIVE = 'app/firebase-service-account.json';

    public const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const ANDROID_CHANNEL_ID = 'shaarco_general';

    public const DEFAULT_TOPIC = 'all_users';

    public const AUDIENCE_ALL = 'all_users';

    public const AUDIENCE_GUESTS = 'guests';

    /**
     * Exact Customer Type values stored on customers.user_type in this codebase.
     * Labels match the admin customer form (Normal / Loyal / Wholesaler).
     *
     * @var array<string, string>
     */
    public const CUSTOMER_TYPES = [
        'normal' => 'Normal',
        'loyal' => 'Loyal',
        'wholesaler' => 'Wholesaler',
    ];

    /** @var string|null Cached access token for this request lifecycle. */
    protected $accessToken;

    /** @var int|null Unix timestamp when $accessToken expires. */
    protected $accessTokenExpiresAt;

    /** @var array|null Parsed service-account credentials. */
    protected $credentials;

    /**
     * Absolute path to the Firebase service-account JSON file.
     */
    public function serviceAccountPath(): string
    {
        return storage_path(self::SERVICE_ACCOUNT_RELATIVE);
    }

    /**
     * Whether the service-account file exists and parses with required fields.
     */
    public function isConfigured(): bool
    {
        try {
            $this->loadCredentials();

            return true;
        } catch (RuntimeException $e) {
            return false;
        }
    }

    /**
     * Human-readable setup status for the admin UI.
     *
     * @return array{connected: bool, label: string, detail: string|null}
     */
    public function connectionStatus(): array
    {
        $path = $this->serviceAccountPath();

        if (!is_readable($path)) {
            return [
                'connected' => false,
                'label' => 'Setup needed: upload `storage/app/firebase-service-account.json` on your server',
                'detail' => 'Service account JSON file is missing.',
            ];
        }

        try {
            $credentials = $this->loadCredentials();

            return [
                'connected' => true,
                'label' => 'Firebase Connected',
                'detail' => 'Project: ' . ($credentials['project_id'] ?? ''),
            ];
        } catch (RuntimeException $e) {
            return [
                'connected' => false,
                'label' => 'Setup needed: upload `storage/app/firebase-service-account.json` on your server',
                'detail' => $e->getMessage(),
            ];
        }
    }

    /**
     * Allowed audience keys for admin validation / UI.
     *
     * @return string[]
     */
    public function allowedAudiences(): array
    {
        return array_merge(
            [self::AUDIENCE_ALL, self::AUDIENCE_GUESTS],
            array_keys(self::CUSTOMER_TYPES)
        );
    }

    /**
     * Human label for an audience key (for confirms + recent log display).
     */
    public function audienceLabel(string $audience): string
    {
        if ($audience === self::AUDIENCE_ALL) {
            return 'All app users';
        }

        if ($audience === self::AUDIENCE_GUESTS) {
            return 'Guests (not logged in)';
        }

        if (isset(self::CUSTOMER_TYPES[$audience])) {
            return self::CUSTOMER_TYPES[$audience];
        }

        return $audience;
    }

    /**
     * Live device counts for the admin Target Audience dropdown.
     *
     * @return array{
     *     all: int,
     *     guests: int,
     *     types: array<string, array{key: string, label: string, count: int}>
     * }
     */
    public function audienceDeviceCounts(): array
    {
        $all = (int) MobilePushToken::query()->count();
        $guests = (int) MobilePushToken::query()->whereNull('user_id')->count();

        $typeCounts = [];
        foreach (self::CUSTOMER_TYPES as $key => $label) {
            $typeCounts[$key] = [
                'key' => $key,
                'label' => $label,
                'count' => 0,
            ];
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('mobile_push_tokens', 'user_id')) {
            $rows = MobilePushToken::query()
                ->join('customers', 'customers.id', '=', 'mobile_push_tokens.user_id')
                ->when(
                    Schema::hasColumn('customers', 'deleted_at'),
                    function ($query) {
                        $query->whereNull('customers.deleted_at');
                    }
                )
                ->whereNotNull('customers.user_type')
                ->where('customers.user_type', '!=', '')
                ->groupBy('customers.user_type')
                ->select('customers.user_type', DB::raw('COUNT(DISTINCT mobile_push_tokens.id) as device_count'))
                ->get();

            foreach ($rows as $row) {
                $key = (string) $row->user_type;
                $count = (int) $row->device_count;

                if (isset($typeCounts[$key])) {
                    $typeCounts[$key]['count'] = $count;
                } else {
                    // Surface unexpected live values without inventing new catalog types in the form defaults.
                    $typeCounts[$key] = [
                        'key' => $key,
                        'label' => ucfirst($key),
                        'count' => $count,
                    ];
                }
            }
        }

        return [
            'all' => $all,
            'guests' => $guests,
            'types' => $typeCounts,
        ];
    }

    /**
     * Send based on audience: topic broadcast or per-token targeted send.
     *
     * @param  array{title: string, body: string, target_url?: string|null, image_url?: string|null, audience?: string|null}  $payload
     * @return array{ok: bool, status: string, summary: string, audience: string, http_status?: int, response?: mixed, sent?: int, failed?: int, pruned?: int}
     */
    public function sendToAudience(array $payload): array
    {
        $audience = trim((string) ($payload['audience'] ?? self::AUDIENCE_ALL));
        if ($audience === '') {
            $audience = self::AUDIENCE_ALL;
        }

        if ($audience === self::AUDIENCE_ALL) {
            $result = $this->sendToTopic(array_merge($payload, [
                'topic' => self::DEFAULT_TOPIC,
            ]));
            $result['audience'] = self::AUDIENCE_ALL;

            return $result;
        }

        $tokens = $this->tokensForAudience($audience);
        $result = $this->sendToTokens($tokens, $payload);
        $result['audience'] = $audience;

        return $result;
    }

    /**
     * Distinct valid FCM tokens for a targeted audience.
     *
     * @return Collection|MobilePushToken[]
     */
    public function tokensForAudience(string $audience): Collection
    {
        if ($audience === self::AUDIENCE_GUESTS) {
            return MobilePushToken::query()
                ->whereNull('user_id')
                ->whereNotNull('token')
                ->where('token', '!=', '')
                ->orderBy('id')
                ->get()
                ->unique('token')
                ->values();
        }

        if (!isset(self::CUSTOMER_TYPES[$audience]) && !in_array($audience, $this->allowedAudiences(), true)) {
            // Still allow querying an unexpected live user_type string from the DB.
        }

        $query = MobilePushToken::query()
            ->join('customers', 'customers.id', '=', 'mobile_push_tokens.user_id')
            ->where('customers.user_type', $audience)
            ->whereNotNull('mobile_push_tokens.token')
            ->where('mobile_push_tokens.token', '!=', '');

        if (Schema::hasColumn('customers', 'deleted_at')) {
            $query->whereNull('customers.deleted_at');
        }

        return $query
            ->select('mobile_push_tokens.*')
            ->orderBy('mobile_push_tokens.id')
            ->get()
            ->unique('token')
            ->values();
    }

    /**
     * Send a notification to an FCM topic (default: all_users).
     *
     * @param  array{title: string, body: string, target_url?: string|null, image_url?: string|null, topic?: string|null}  $payload
     * @return array{ok: bool, status: string, summary: string, http_status?: int, response?: mixed}
     */
    public function sendToTopic(array $payload): array
    {
        $title = trim((string) ($payload['title'] ?? ''));
        $body = trim((string) ($payload['body'] ?? ''));
        $targetUrl = isset($payload['target_url']) ? trim((string) $payload['target_url']) : '';
        $imageUrl = isset($payload['image_url']) ? trim((string) $payload['image_url']) : '';
        $topic = trim((string) ($payload['topic'] ?? self::DEFAULT_TOPIC));

        if ($title === '' || $body === '') {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => 'Title and message are required.',
            ];
        }

        if ($topic === '') {
            $topic = self::DEFAULT_TOPIC;
        }

        try {
            $credentials = $this->loadCredentials();
            $accessToken = $this->getAccessToken($credentials);
        } catch (RuntimeException $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => $e->getMessage(),
            ];
        }

        $projectId = $credentials['project_id'];
        $endpoint = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send';
        $message = $this->buildMessagePayload([
            'topic' => $topic,
        ], $title, $body, $targetUrl, $imageUrl);

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(20)
                ->post($endpoint, ['message' => $message]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => 'FCM request failed: ' . $e->getMessage(),
            ];
        }

        $httpStatus = $response->status();
        $json = $response->json();
        $rawBody = $response->body();

        if ($response->successful()) {
            $name = is_array($json) ? ($json['name'] ?? null) : null;

            return [
                'ok' => true,
                'status' => 'sent',
                'summary' => $name
                    ? 'Sent to topic "' . $topic . '" (' . $name . ').'
                    : 'Sent to topic "' . $topic . '".',
                'http_status' => $httpStatus,
                'response' => $json,
            ];
        }

        $errorMessage = $this->extractFcmError($json, $rawBody);

        return [
            'ok' => false,
            'status' => 'failed',
            'summary' => 'FCM error (HTTP ' . $httpStatus . '): ' . $errorMessage,
            'http_status' => $httpStatus,
            'response' => $json ?? $rawBody,
        ];
    }

    /**
     * Fan-out to individual device tokens, reusing one OAuth2 access token.
     * Prunes UNREGISTERED / INVALID_ARGUMENT tokens automatically.
     *
     * @param  Collection|MobilePushToken[]  $tokenRows
     * @param  array{title: string, body: string, target_url?: string|null, image_url?: string|null}  $payload
     * @return array{ok: bool, status: string, summary: string, sent: int, failed: int, pruned: int, http_status?: int, response?: mixed}
     */
    public function sendToTokens($tokenRows, array $payload): array
    {
        $title = trim((string) ($payload['title'] ?? ''));
        $body = trim((string) ($payload['body'] ?? ''));
        $targetUrl = isset($payload['target_url']) ? trim((string) $payload['target_url']) : '';
        $imageUrl = isset($payload['image_url']) ? trim((string) $payload['image_url']) : '';

        if ($title === '' || $body === '') {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => 'Title and message are required.',
                'sent' => 0,
                'failed' => 0,
                'pruned' => 0,
            ];
        }

        $tokens = collect($tokenRows)
            ->map(function ($row) {
                if ($row instanceof MobilePushToken) {
                    return trim((string) $row->token);
                }

                if (is_array($row) && isset($row['token'])) {
                    return trim((string) $row['token']);
                }

                return trim((string) $row);
            })
            ->filter(function ($token) {
                return $token !== '';
            })
            ->unique()
            ->values();

        $total = $tokens->count();

        if ($total === 0) {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => 'No registered devices for this audience.',
                'sent' => 0,
                'failed' => 0,
                'pruned' => 0,
            ];
        }

        try {
            $credentials = $this->loadCredentials();
            $accessToken = $this->getAccessToken($credentials);
        } catch (RuntimeException $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'summary' => $e->getMessage(),
                'sent' => 0,
                'failed' => $total,
                'pruned' => 0,
            ];
        }

        $projectId = $credentials['project_id'];
        $endpoint = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send';

        $sent = 0;
        $failed = 0;
        $pruned = 0;
        $lastHttpStatus = null;
        $lastResponse = null;

        foreach ($tokens as $deviceToken) {
            // Reuse the cached access token across the whole batch.
            $accessToken = $this->getAccessToken($credentials);

            $message = $this->buildMessagePayload([
                'token' => $deviceToken,
            ], $title, $body, $targetUrl, $imageUrl);

            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->timeout(20)
                    ->post($endpoint, ['message' => $message]);
            } catch (\Throwable $e) {
                $failed++;
                $lastResponse = $e->getMessage();
                continue;
            }

            $lastHttpStatus = $response->status();
            $json = $response->json();
            $lastResponse = $json ?? $response->body();

            if ($response->successful()) {
                $sent++;
                continue;
            }

            $failed++;

            if ($this->shouldPruneToken($json, $response->body(), $response->status())) {
                MobilePushToken::where('token', $deviceToken)->delete();
                $pruned++;
            }
        }

        $summary = sprintf(
            'Sent to %d of %d devices%s.',
            $sent,
            $total,
            $pruned > 0
                ? sprintf(' (%d expired token%s removed)', $pruned, $pruned === 1 ? '' : 's')
                : ''
        );

        return [
            'ok' => $sent > 0,
            'status' => $sent > 0 ? 'sent' : 'failed',
            'summary' => $summary,
            'sent' => $sent,
            'failed' => $failed,
            'pruned' => $pruned,
            'http_status' => $lastHttpStatus,
            'response' => $lastResponse,
        ];
    }

    /**
     * Load and validate the Firebase service-account JSON.
     *
     * @return array{project_id: string, client_email: string, private_key: string}
     */
    public function loadCredentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = $this->serviceAccountPath();

        if (!is_readable($path)) {
            throw new RuntimeException(
                'Firebase service account file is missing. Upload storage/app/firebase-service-account.json on your server.'
            );
        }

        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            throw new RuntimeException('Firebase service account file is empty or unreadable.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Firebase service account JSON is invalid and could not be parsed.');
        }

        foreach (['project_id', 'client_email', 'private_key'] as $field) {
            if (empty($decoded[$field]) || !is_string($decoded[$field])) {
                throw new RuntimeException(
                    'Firebase service account JSON is missing required field: ' . $field . '.'
                );
            }
        }

        $this->credentials = [
            'project_id' => $decoded['project_id'],
            'client_email' => $decoded['client_email'],
            'private_key' => $decoded['private_key'],
        ];

        return $this->credentials;
    }

    /**
     * Mint (or reuse) a short-lived Google OAuth2 access token.
     *
     * @param  array{project_id: string, client_email: string, private_key: string}  $credentials
     */
    protected function getAccessToken(array $credentials): string
    {
        if (
            $this->accessToken !== null
            && $this->accessTokenExpiresAt !== null
            && time() < ($this->accessTokenExpiresAt - 60)
        ) {
            return $this->accessToken;
        }

        $now = time();
        $jwt = $this->buildSignedJwt($credentials, $now);

        try {
            $response = Http::asForm()
                ->timeout(15)
                ->post(self::TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Failed to request Google OAuth2 token: ' . $e->getMessage());
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'Google OAuth2 token request failed (HTTP ' . $response->status() . '): ' . $response->body()
            );
        }

        $json = $response->json();
        $token = is_array($json) ? ($json['access_token'] ?? null) : null;
        $expiresIn = is_array($json) ? (int) ($json['expires_in'] ?? 3600) : 3600;

        if (!is_string($token) || $token === '') {
            throw new RuntimeException('Google OAuth2 response did not include an access_token.');
        }

        $this->accessToken = $token;
        $this->accessTokenExpiresAt = $now + max(60, $expiresIn);

        return $this->accessToken;
    }

    /**
     * Build a RS256-signed JWT assertion for Google OAuth2.
     *
     * @param  array{project_id: string, client_email: string, private_key: string}  $credentials
     */
    protected function buildSignedJwt(array $credentials, int $now): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $credentials['client_email'],
            'scope' => self::FCM_SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $segments = $this->base64UrlEncode(json_encode($header))
            . '.'
            . $this->base64UrlEncode(json_encode($claims));

        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if ($privateKey === false) {
            throw new RuntimeException(
                'Firebase private_key is invalid. OpenSSL error: ' . $this->opensslErrorString()
            );
        }

        $signature = '';
        $ok = openssl_sign($segments, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if (PHP_VERSION_ID < 80000 && is_resource($privateKey)) {
            openssl_free_key($privateKey);
        }

        if (!$ok) {
            throw new RuntimeException(
                'Failed to sign Firebase JWT. OpenSSL error: ' . $this->opensslErrorString()
            );
        }

        return $segments . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @param  array{topic?: string, token?: string}  $target
     * @return array<string, mixed>
     */
    protected function buildMessagePayload(array $target, string $title, string $body, string $targetUrl, string $imageUrl): array
    {
        $notification = [
            'title' => $title,
            'body' => $body,
        ];

        if ($imageUrl !== '') {
            $notification['image'] = $imageUrl;
        }

        $data = [];
        if ($targetUrl !== '') {
            // ShaarCo Android (v1.0.20+) opens either key inside the WebView.
            $data['url'] = $targetUrl;
            $data['link'] = $targetUrl;
        }

        $androidNotification = [
            'channel_id' => self::ANDROID_CHANNEL_ID,
        ];
        if ($imageUrl !== '') {
            $androidNotification['image'] = $imageUrl;
        }

        $message = $target;
        $message['notification'] = $notification;
        $message['android'] = [
            'notification' => $androidNotification,
        ];

        if ($data !== []) {
            $message['data'] = $data;
        }

        return $message;
    }

    /**
     * Whether FCM says this device token should be deleted from our DB.
     *
     * @param  mixed  $json
     */
    protected function shouldPruneToken($json, string $rawBody, int $httpStatus): bool
    {
        $haystack = strtoupper($rawBody);

        if (is_array($json)) {
            $status = strtoupper((string) ($json['error']['status'] ?? ''));
            $message = strtoupper((string) ($json['error']['message'] ?? ''));
            $haystack .= ' ' . $status . ' ' . $message;

            if (isset($json['error']['details']) && is_array($json['error']['details'])) {
                foreach ($json['error']['details'] as $detail) {
                    if (is_array($detail) && isset($detail['errorCode'])) {
                        $haystack .= ' ' . strtoupper((string) $detail['errorCode']);
                    }
                }
            }
        }

        if (strpos($haystack, 'UNREGISTERED') !== false) {
            return true;
        }

        if (strpos($haystack, 'INVALID_ARGUMENT') !== false) {
            return true;
        }

        // Common HTTP mappings when the token is gone / malformed.
        if (in_array($httpStatus, [404, 400], true) && (
            strpos($haystack, 'NOT_FOUND') !== false
            || strpos($haystack, 'REQUESTED ENTITY WAS NOT FOUND') !== false
            || strpos($haystack, 'INVALID REGISTRATION') !== false
            || strpos($haystack, 'REGISTRATION TOKEN') !== false
        )) {
            return true;
        }

        return false;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function opensslErrorString(): string
    {
        $messages = [];
        while (($message = openssl_error_string()) !== false) {
            $messages[] = $message;
        }

        return $messages !== [] ? implode('; ', $messages) : 'unknown';
    }

    /**
     * @param  mixed  $json
     */
    protected function extractFcmError($json, string $fallback): string
    {
        if (is_array($json)) {
            if (isset($json['error']['message']) && is_string($json['error']['message'])) {
                return $json['error']['message'];
            }
            if (isset($json['error']) && is_string($json['error'])) {
                return $json['error'];
            }
        }

        $trimmed = trim($fallback);

        return $trimmed !== '' ? $trimmed : 'Unknown FCM error.';
    }
}
