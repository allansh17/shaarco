<?php

namespace App\Services;

use App\Models\Checkout;
use App\Models\Customer;
use App\Models\MobilePushToken;
use App\Models\StaffOrderAccess;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sends an FCM push to devices belonging to staff_order_access accounts
 * when a new storefront order (checkout) is placed.
 *
 * Failures are logged only — never rethrown into checkout.
 */
class StaffOrderPushNotifier
{
    public const STAFF_ORDER_BASE = 'https://shaar.ps/staff/orders';

    /** @var FirebasePushService */
    protected $firebase;

    /** @var TwilioWhatsAppService */
    protected $twilio;

    public function __construct(FirebasePushService $firebase, TwilioWhatsAppService $twilio)
    {
        $this->firebase = $firebase;
        $this->twilio = $twilio;
    }

    /**
     * @return array{ok: bool, skipped?: bool, reason?: string, sent?: int, failed?: int, summary?: string}
     */
    public function notifyNewOrder(Checkout $checkout, $customer = null): array
    {
        try {
            if (!Schema::hasTable('staff_order_access') || !Schema::hasTable('mobile_push_tokens')) {
                return ['ok' => false, 'skipped' => true, 'reason' => 'tables_missing'];
            }

            $staffCustomerIds = StaffOrderAccess::query()
                ->pluck('customer_id')
                ->map(function ($id) {
                    return (int) $id;
                })
                ->filter(function ($id) {
                    return $id > 0;
                })
                ->unique()
                ->values();

            if ($staffCustomerIds->isEmpty()) {
                return ['ok' => false, 'skipped' => true, 'reason' => 'no_staff_access'];
            }

            $tokens = MobilePushToken::query()
                ->whereIn('user_id', $staffCustomerIds->all())
                ->whereNotNull('token')
                ->where('token', '!=', '')
                ->orderBy('id')
                ->get()
                ->unique('token')
                ->values();

            if ($tokens->isEmpty()) {
                return ['ok' => false, 'skipped' => true, 'reason' => 'no_tokens'];
            }

            if (!$customer && !empty($checkout->user_id)) {
                $customer = Customer::find($checkout->user_id);
            }

            $summary = $this->twilio->summarizeCheckout($checkout, $customer);
            $itemCount = count($summary['items'] ?? []);
            $total = $summary['total'] ?? null;
            $customerName = $this->resolveCustomerName($checkout, $customer);
            $orderId = (int) $checkout->id;
            $staffUrl = self::STAFF_ORDER_BASE . '/' . $orderId;

            $totalLabel = $total !== null
                ? number_format((float) $total, 2)
                : '—';

            $title = 'طلب جديد #' . $orderId;
            $body = sprintf(
                '%s · %d منتج · %s',
                $customerName,
                $itemCount,
                $totalLabel
            );

            $result = $this->firebase->sendToTokens($tokens, [
                'title' => $title,
                'body' => $body,
                'target_url' => $staffUrl,
            ]);

            return [
                'ok' => (bool) ($result['ok'] ?? false),
                'sent' => (int) ($result['sent'] ?? 0),
                'failed' => (int) ($result['failed'] ?? 0),
                'summary' => (string) ($result['summary'] ?? ''),
            ];
        } catch (Throwable $e) {
            Log::warning('Staff order FCM push failed', [
                'checkout_id' => $checkout->id ?? null,
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'summary' => $e->getMessage(),
            ];
        }
    }

    protected function resolveCustomerName(Checkout $checkout, $customer = null): string
    {
        $name = '';

        if ($customer && isset($customer->first_name)) {
            $name = trim((string) (($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')));
        }

        if ($name === '' && method_exists($checkout, 'customerDisplayName')) {
            $name = trim((string) $checkout->customerDisplayName());
        }

        if ($name === '') {
            $name = trim((string) (($checkout->guest_first_name ?? '') . ' ' . ($checkout->guest_last_name ?? '')));
        }

        return $name !== '' ? $name : 'عميل';
    }
}
