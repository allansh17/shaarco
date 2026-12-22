<?php

namespace App\Services;

use App\Models\Checkout;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends WhatsApp alerts via Twilio REST API using pure PHP curl.
 *
 * No Composer Twilio packages — same lightweight approach as FirebasePushService.
 * Failures are logged and never thrown to the customer request path.
 */
class TwilioWhatsAppService
{
    public const API_BASE = 'https://api.twilio.com/2010-04-01/Accounts';

    public const CONNECT_TIMEOUT_SECONDS = 3;

    public const TIMEOUT_SECONDS = 5;

    public const ADMIN_ORDER_BASE = 'https://shaar.ps/order';

    public const ADMIN_INQUIRY_BASE = 'https://shaar.ps/inquiry';

    /**
     * Whether WhatsApp sending is enabled and credentials look complete.
     */
    public function isEnabled(): bool
    {
        $explicit = config('services.twilio.whatsapp_enabled');
        if ($explicit === false) {
            return false;
        }

        return $this->hasRequiredConfig();
    }

    /**
     * SID, token, From, and at least one To are all present.
     */
    public function hasRequiredConfig(): bool
    {
        return $this->accountSid() !== ''
            && $this->authToken() !== ''
            && $this->whatsappFrom() !== ''
            && !empty($this->whatsappToList());
    }

    /**
     * Human-readable config gaps for the artisan test command (never includes the token).
     *
     * @return string[]
     */
    public function missingConfigKeys(): array
    {
        $missing = [];

        if ($this->accountSid() === '') {
            $missing[] = 'TWILIO_ACCOUNT_SID';
        }
        if ($this->authToken() === '') {
            $missing[] = 'TWILIO_AUTH_TOKEN';
        }
        if ($this->whatsappFrom() === '') {
            $missing[] = 'TWILIO_WHATSAPP_FROM';
        }
        if (empty($this->whatsappToList())) {
            $missing[] = 'TWILIO_WHATSAPP_TO';
        }

        return $missing;
    }

    /**
     * Send a WhatsApp message (Body or ContentSid template) to every configured recipient.
     *
     * @param  array<string, string>|null  $templateVars  ContentVariables map when ContentSid is set
     * @return array<int, array{to: string, ok: bool, status: int|null, sid: string|null, error: string|null, body: string|null}>
     */
    public function sendMessage(string $body, ?array $templateVars = null): array
    {
        $results = [];

        if (!$this->isEnabled()) {
            $missing = $this->missingConfigKeys();
            $reason = $missing
                ? 'Twilio WhatsApp not configured (missing: ' . implode(', ', $missing) . ')'
                : 'Twilio WhatsApp disabled (TWILIO_WHATSAPP_ENABLED=false)';

            Log::warning('Twilio WhatsApp send skipped', ['reason' => $reason]);

            return [[
                'to' => '',
                'ok' => false,
                'status' => null,
                'sid' => null,
                'error' => $reason,
                'body' => null,
            ]];
        }

        foreach ($this->whatsappToList() as $to) {
            $results[] = $this->sendToRecipient($to, $body, $templateVars);
        }

        return $results;
    }

    /**
     * Alert staff about a new cart inquiry (logged-in customer path).
     *
     * @param  array<int, array{name?: string, qty?: int|string, price?: float|int|string|null}>  $items
     * @return array<int, array{to: string, ok: bool, status: int|null, sid: string|null, error: string|null, body: string|null}>
     */
    public function notifyNewInquiry($checkout, $customer = null, array $items = [], $total = null): array
    {
        try {
            $payload = $this->buildAlertPayload('inquiry', $checkout, $customer, $items, $total);
            $body = $this->formatAlertBody('New Inquiry', $payload);
            $templateVars = $this->buildTemplateVars($payload);

            return $this->sendMessage($body, $templateVars);
        } catch (Throwable $e) {
            Log::warning('Twilio WhatsApp notifyNewInquiry failed', [
                'message' => $e->getMessage(),
                'checkout_id' => is_object($checkout) ? ($checkout->id ?? null) : null,
            ]);

            return [[
                'to' => '',
                'ok' => false,
                'status' => null,
                'sid' => null,
                'error' => $e->getMessage(),
                'body' => null,
            ]];
        }
    }

    /**
     * Alert staff about a new customer order (guest checkout path / future order paths).
     *
     * @param  array<int, array{name?: string, qty?: int|string, price?: float|int|string|null}>  $items
     * @return array<int, array{to: string, ok: bool, status: int|null, sid: string|null, error: string|null, body: string|null}>
     */
    public function notifyNewOrder($checkout, $customer = null, array $items = [], $total = null): array
    {
        try {
            $payload = $this->buildAlertPayload('order', $checkout, $customer, $items, $total);
            $body = $this->formatAlertBody('New Order', $payload);
            $templateVars = $this->buildTemplateVars($payload);

            return $this->sendMessage($body, $templateVars);
        } catch (Throwable $e) {
            Log::warning('Twilio WhatsApp notifyNewOrder failed', [
                'message' => $e->getMessage(),
                'checkout_id' => is_object($checkout) ? ($checkout->id ?? null) : null,
            ]);

            return [[
                'to' => '',
                'ok' => false,
                'status' => null,
                'sid' => null,
                'error' => $e->getMessage(),
                'body' => null,
            ]];
        }
    }

    /**
     * Build item rows + total from a saved Checkout (safe if columns/relations are missing).
     *
     * @return array{items: array<int, array{name: string, qty: int, price: float|null}>, total: float|null}
     */
    public function summarizeCheckout(Checkout $checkout, $customer = null): array
    {
        $items = [];
        $total = 0.0;
        $hasPrice = false;

        try {
            $rows = ProductOrder::where('checkout_id', $checkout->id)->get();
        } catch (Throwable $e) {
            $rows = collect();
        }

        $userType = 'normal';
        if ($customer && isset($customer->user_type) && $customer->user_type) {
            $userType = (string) $customer->user_type;
        }

        foreach ($rows as $row) {
            $qty = (int) ($row->qty ?? 0);
            $name = 'Product #' . ($row->product_id ?? '?');
            $unit = null;

            try {
                $product = Product::find($row->product_id);
                if ($product) {
                    $name = (string) ($product->name ?? $name);
                    $unit = $this->resolveUnitPrice($product, $userType);
                }
            } catch (Throwable $e) {
                // keep defaults
            }

            if ($unit !== null) {
                $hasPrice = true;
                $total += $unit * max($qty, 0);
            }

            $items[] = [
                'name' => $name,
                'qty' => $qty,
                'price' => $unit,
            ];
        }

        return [
            'items' => $items,
            'total' => $hasPrice ? round($total, 2) : null,
        ];
    }

    /**
     * @param  array<string, string>|null  $templateVars
     * @return array{to: string, ok: bool, status: int|null, sid: string|null, error: string|null, body: string|null}
     */
    protected function sendToRecipient(string $to, string $body, ?array $templateVars = null): array
    {
        $result = [
            'to' => $to,
            'ok' => false,
            'status' => null,
            'sid' => null,
            'error' => null,
            'body' => null,
        ];

        try {
            $sid = $this->accountSid();
            $url = self::API_BASE . '/' . rawurlencode($sid) . '/Messages.json';

            $post = [
                'From' => $this->whatsappFrom(),
                'To' => $to,
            ];

            $contentSid = $this->contentSid();
            if ($contentSid !== '') {
                $post['ContentSid'] = $contentSid;
                if (!empty($templateVars)) {
                    $post['ContentVariables'] = json_encode($templateVars, JSON_UNESCAPED_UNICODE);
                }
            } else {
                $post['Body'] = $body;
            }

            $ch = curl_init($url);
            if ($ch === false) {
                $result['error'] = 'curl_init failed';
                Log::warning('Twilio WhatsApp curl_init failed', ['to' => $to]);

                return $result;
            }

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERPWD => $sid . ':' . $this->authToken(),
                CURLOPT_POSTFIELDS => http_build_query($post),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/x-www-form-urlencoded',
                ],
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
                CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            ]);

            $raw = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $result['status'] = $status ?: null;
            $result['body'] = is_string($raw) ? $raw : null;

            if ($errno) {
                $result['error'] = 'curl error: ' . $error;
                Log::warning('Twilio WhatsApp curl error', [
                    'to' => $to,
                    'errno' => $errno,
                    'error' => $error,
                ]);

                return $result;
            }

            $decoded = json_decode(is_string($raw) ? $raw : '', true);
            if (is_array($decoded) && !empty($decoded['sid'])) {
                $result['sid'] = (string) $decoded['sid'];
            }

            if ($status >= 200 && $status < 300) {
                $result['ok'] = true;

                return $result;
            }

            $twilioMessage = is_array($decoded) ? ($decoded['message'] ?? $decoded['error_message'] ?? null) : null;
            $result['error'] = $twilioMessage
                ? (string) $twilioMessage
                : ('HTTP ' . $status);

            Log::warning('Twilio WhatsApp API error', [
                'to' => $to,
                'status' => $status,
                'error' => $result['error'],
                'sid' => $result['sid'],
            ]);
        } catch (Throwable $e) {
            $result['error'] = $e->getMessage();
            Log::warning('Twilio WhatsApp send exception', [
                'to' => $to,
                'message' => $e->getMessage(),
            ]);
        }

        return $result;
    }

    /**
     * @param  array<int, array{name?: string, qty?: int|string, price?: float|int|string|null}>  $items
     * @return array{
     *     id: string|int,
     *     name: string,
     *     phone: string,
     *     email: string,
     *     item_count: int,
     *     summary: string,
     *     total: string,
     *     admin_url: string
     * }
     */
    protected function buildAlertPayload(string $kind, $checkout, $customer = null, array $items = [], $total = null): array
    {
        $id = is_object($checkout) ? ($checkout->id ?? '?') : (string) $checkout;

        $name = '';
        $phone = '';
        $email = '';

        if ($customer instanceof Customer || (is_object($customer) && isset($customer->first_name))) {
            $name = trim((string) (($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')));
            $phone = (string) ($customer->phone ?? '');
            $email = (string) ($customer->email ?? '');
        }

        if (is_object($checkout)) {
            if ($name === '' && method_exists($checkout, 'customerDisplayName')) {
                $name = trim((string) $checkout->customerDisplayName());
            }
            if ($name === '') {
                $name = trim((string) (($checkout->guest_first_name ?? '') . ' ' . ($checkout->guest_last_name ?? '')));
            }
            if ($phone === '') {
                $phone = (string) ($checkout->guest_phone ?? '');
            }
            if ($email === '') {
                $email = (string) ($checkout->guest_email ?? '');
            }
        }

        if ($name === '') {
            $name = 'Unknown';
        }

        $lines = [];
        foreach ($items as $item) {
            $itemName = trim((string) ($item['name'] ?? 'Item'));
            $qty = (int) ($item['qty'] ?? 0);
            $price = $item['price'] ?? null;
            if ($price !== null && $price !== '') {
                $lines[] = sprintf('%s x%d (%.2f)', $itemName, $qty, (float) $price);
            } else {
                $lines[] = sprintf('%s x%d', $itemName, $qty);
            }
        }

        $summary = $lines ? implode('; ', array_slice($lines, 0, 8)) : 'n/a';
        if (count($lines) > 8) {
            $summary .= '; …';
        }

        $totalLabel = ($total !== null && $total !== '')
            ? number_format((float) $total, 2)
            : 'n/a';

        // Customer cart submissions (logged-in inquiries + guest orders) all save to
        // `checkouts` and are managed under the admin Orders panel.
        $adminUrl = self::ADMIN_ORDER_BASE;
        if (is_numeric($id)) {
            $adminUrl = self::ADMIN_ORDER_BASE . '/view/' . base64_encode((string) $id);
        } elseif ($kind === 'inquiry') {
            $adminUrl = self::ADMIN_INQUIRY_BASE;
        }

        return [
            'id' => $id,
            'name' => $name,
            'phone' => $phone !== '' ? $phone : 'n/a',
            'email' => $email !== '' ? $email : 'n/a',
            'item_count' => count($items),
            'summary' => $summary,
            'total' => $totalLabel,
            'admin_url' => $adminUrl,
        ];
    }

    /**
     * @param  array{
     *     id: string|int,
     *     name: string,
     *     phone: string,
     *     email: string,
     *     item_count: int,
     *     summary: string,
     *     total: string,
     *     admin_url: string
     * }  $payload
     */
    protected function formatAlertBody(string $title, array $payload): string
    {
        return implode("\n", [
            $title,
            'ID: #' . $payload['id'],
            'Customer: ' . $payload['name'],
            'Phone: ' . $payload['phone'],
            'Email: ' . $payload['email'],
            'Items: ' . $payload['item_count'] . ' — ' . $payload['summary'],
            'Total: ' . $payload['total'],
            'Admin: ' . $payload['admin_url'],
        ]);
    }

    /**
     * Numbered ContentVariables for Meta-approved templates (optional).
     *
     * @param  array{
     *     id: string|int,
     *     name: string,
     *     phone: string,
     *     email: string,
     *     item_count: int,
     *     summary: string,
     *     total: string,
     *     admin_url: string
     * }  $payload
     * @return array<string, string>|null
     */
    protected function buildTemplateVars(array $payload): ?array
    {
        if ($this->contentSid() === '') {
            return null;
        }

        return [
            '1' => (string) $payload['id'],
            '2' => (string) $payload['name'],
            '3' => (string) $payload['phone'],
            '4' => (string) $payload['email'],
            '5' => (string) $payload['item_count'],
            '6' => (string) $payload['summary'],
            '7' => (string) $payload['total'],
            '8' => (string) $payload['admin_url'],
        ];
    }

    protected function resolveUnitPrice(Product $product, string $userType): float
    {
        if ($userType === 'loyal') {
            return (float) ($product->loyal_price ?? 0);
        }
        if ($userType === 'wholesaler') {
            return (float) ($product->wholesaler_price ?? 0);
        }

        return (float) ($product->normal_price ?? $product->price ?? 0);
    }

    protected function accountSid(): string
    {
        return trim((string) config('services.twilio.account_sid', ''));
    }

    protected function authToken(): string
    {
        return trim((string) config('services.twilio.auth_token', ''));
    }

    protected function whatsappFrom(): string
    {
        return $this->normalizeWhatsAppAddress((string) config('services.twilio.whatsapp_from', ''));
    }

    /**
     * @return string[]
     */
    public function whatsappToList(): array
    {
        $raw = (string) config('services.twilio.whatsapp_to', '');
        $parts = preg_split('/\s*,\s*/', $raw) ?: [];
        $list = [];

        foreach ($parts as $part) {
            $normalized = $this->normalizeWhatsAppAddress($part);
            if ($normalized !== '') {
                $list[] = $normalized;
            }
        }

        return array_values(array_unique($list));
    }

    protected function contentSid(): string
    {
        return trim((string) config('services.twilio.whatsapp_content_sid', ''));
    }

    protected function normalizeWhatsAppAddress(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (stripos($value, 'whatsapp:') === 0) {
            return 'whatsapp:' . ltrim(substr($value, strlen('whatsapp:')), ' ');
        }

        return 'whatsapp:' . $value;
    }
}
