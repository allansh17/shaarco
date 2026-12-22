<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends push notifications via Firebase Cloud Messaging HTTP v1.
 *
 * Uses pure PHP OpenSSL to mint a short-lived Google OAuth2 access token from
 * storage/app/firebase-service-account.json — no Composer Firebase packages.
 */
class FirebasePushService
{
    public const SERVICE_ACCOUNT_RELATIVE = 'app/firebase-service-account.json';

    public const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const ANDROID_CHANNEL_ID = 'shaarco_general';

    public const DEFAULT_TOPIC = 'all_users';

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

        $notification = [
            'title' => $title,
            'body' => $body,
        ];

        if ($imageUrl !== '') {
            $notification['image'] = $imageUrl;
        }

        $data = [];
        if ($targetUrl !== '') {
            $data['url'] = $targetUrl;
        }

        $androidNotification = [
            'channel_id' => self::ANDROID_CHANNEL_ID,
        ];
        if ($imageUrl !== '') {
            $androidNotification['image'] = $imageUrl;
        }

        $message = [
            'topic' => $topic,
            'notification' => $notification,
            'android' => [
                'notification' => $androidNotification,
            ],
        ];

        if ($data !== []) {
            $message['data'] = $data;
        }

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
