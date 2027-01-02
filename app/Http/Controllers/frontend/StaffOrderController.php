<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Brands;
use App\Models\Category;
use App\Models\Checkout;
use App\Models\Customer;
use App\Models\ProductOrder;
use App\Models\StaffOrderStatus;
use App\Services\TwilioWhatsAppService;
use App\Support\StaffPhoneLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class StaffOrderController extends Controller
{
    /**
     * Recent storefront orders (checkouts) for staff fulfillment.
     */
    public function index()
    {
        $checkouts = Checkout::query()
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $orderIds = $checkouts->pluck('id')->all();
        $statuses = [];
        if (!empty($orderIds) && Schema::hasTable('staff_order_statuses')) {
            $statuses = StaffOrderStatus::query()
                ->whereIn('order_id', $orderIds)
                ->pluck('status', 'order_id')
                ->all();
        }

        $itemCounts = [];
        $totals = [];
        $customerNames = [];

        if (!empty($orderIds)) {
            $counts = ProductOrder::query()
                ->whereIn('checkout_id', $orderIds)
                ->selectRaw('checkout_id, COUNT(*) as item_count, COALESCE(SUM(qty), 0) as qty_sum')
                ->groupBy('checkout_id')
                ->get()
                ->keyBy('checkout_id');

            foreach ($orderIds as $id) {
                $row = $counts->get($id);
                $itemCounts[$id] = $row ? (int) $row->item_count : 0;
            }
        }

        $customerIds = $checkouts->pluck('user_id')->filter()->unique()->values()->all();
        $customers = !empty($customerIds)
            ? Customer::query()->whereIn('id', $customerIds)->get()->keyBy('id')
            : collect();

        /** @var TwilioWhatsAppService $twilio */
        $twilio = app(TwilioWhatsAppService::class);

        $rows = [];
        foreach ($checkouts as $checkout) {
            $customer = $checkout->user_id ? $customers->get($checkout->user_id) : null;
            $summary = $twilio->summarizeCheckout($checkout, $customer);
            $name = $this->resolveName($checkout, $customer);
            $status = $statuses[$checkout->id] ?? StaffOrderStatus::STATUS_NEW;

            $rows[] = [
                'id' => (int) $checkout->id,
                'created_at' => $checkout->created_at,
                'customer_name' => $name,
                'item_count' => count($summary['items'] ?? []),
                'total' => $summary['total'],
                'status' => $status,
            ];
        }

        return view('stc_products.staff_orders.index', array_merge(
            $this->storefrontChrome(),
            ['orders' => $rows]
        ));
    }

    /**
     * Single-order fulfillment details.
     */
    public function show($id)
    {
        $checkout = Checkout::findOrFail((int) $id);
        $customer = $checkout->user_id ? Customer::find($checkout->user_id) : null;

        /** @var TwilioWhatsAppService $twilio */
        $twilio = app(TwilioWhatsAppService::class);
        $summary = $twilio->summarizeCheckout($checkout, $customer);

        $productOrders = ProductOrder::with('products')
            ->where('checkout_id', $checkout->id)
            ->get();

        $userType = 'normal';
        if ($customer && !empty($customer->user_type)) {
            $userType = (string) $customer->user_type;
        }

        $lineItems = [];
        foreach ($productOrders as $row) {
            $product = $row->products;
            $qty = (int) ($row->qty ?? 0);
            $unit = null;
            if ($product) {
                $unit = $this->resolveUnitPrice($product, $userType);
            }
            $lineTotal = $unit !== null ? round($unit * max($qty, 0), 2) : null;

            $lineItems[] = [
                'name' => $product && !empty($product->name) ? (string) $product->name : ('Product #' . $row->product_id),
                'code' => $product && !empty($product->code) ? (string) $product->code : null,
                'image' => $product && !empty($product->product_image)
                    ? optimized_upload_url('product/product_image/' . $product->product_image, 'thumb')
                    : null,
                'qty' => $qty,
                'unit_price' => $unit,
                'line_total' => $lineTotal,
            ];
        }

        $statusRow = Schema::hasTable('staff_order_statuses')
            ? StaffOrderStatus::forOrder((int) $checkout->id)
            : null;
        $status = $statusRow && $statusRow->status
            ? (string) $statusRow->status
            : StaffOrderStatus::STATUS_NEW;

        $phone = '';
        if ($customer && !empty($customer->phone)) {
            $phone = (string) $customer->phone;
        } elseif (!empty($checkout->guest_phone)) {
            $phone = (string) $checkout->guest_phone;
        }

        $address = null;
        if (!empty($checkout->guest_location)) {
            $address = (string) $checkout->guest_location;
        }

        return view('stc_products.staff_orders.show', array_merge(
            $this->storefrontChrome(),
            [
                'checkout' => $checkout,
                'customer_name' => $this->resolveName($checkout, $customer),
                'phone' => $phone,
                'tel_href' => StaffPhoneLinks::telHref($phone),
                'whatsapp_href' => StaffPhoneLinks::whatsappHref($phone),
                'address' => $address,
                'notes' => $checkout->message,
                'line_items' => $lineItems,
                'total' => $summary['total'],
                'status' => $status,
                'statuses' => StaffOrderStatus::allowedStatuses(),
            ]
        ));
    }

    /**
     * Update fulfillment status (standalone staff_order_statuses table).
     */
    public function updateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:' . implode(',', StaffOrderStatus::allowedStatuses()),
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('staff.orders.show', ['id' => $id])
                ->withErrors($validator)
                ->withInput();
        }

        if (!Schema::hasTable('staff_order_statuses')) {
            return redirect()
                ->route('staff.orders.show', ['id' => $id])
                ->with('error', __('shop.staff_status_unavailable'));
        }

        $checkout = Checkout::findOrFail((int) $id);
        $actorId = Auth::guard('local')->id();

        StaffOrderStatus::query()->updateOrCreate(
            ['order_id' => (int) $checkout->id],
            [
                'status' => (string) $request->input('status'),
                'updated_by_customer_id' => $actorId ? (int) $actorId : null,
            ]
        );

        return redirect()
            ->route('staff.orders.show', ['id' => $checkout->id])
            ->with('success', __('shop.staff_status_updated'));
    }

    protected function storefrontChrome(): array
    {
        return [
            'brands' => Brands::all(),
            'categorys' => Category::all(),
        ];
    }

    protected function resolveName(Checkout $checkout, $customer = null): string
    {
        $name = '';
        if ($customer) {
            $name = trim((string) (($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')));
        }
        if ($name === '') {
            $name = trim((string) $checkout->customerDisplayName());
        }
        if ($name === '') {
            $name = trim((string) (($checkout->guest_first_name ?? '') . ' ' . ($checkout->guest_last_name ?? '')));
        }

        return $name !== '' ? $name : __('shop.staff_unknown_customer');
    }

    /**
     * Mirror TwilioWhatsAppService pricing tiers without exposing its protected method.
     */
    protected function resolveUnitPrice($product, string $userType): ?float
    {
        $userType = strtolower(trim($userType));
        $candidates = [];

        if ($userType === 'loyal') {
            $candidates[] = $product->loyal_price ?? null;
        } elseif ($userType === 'wholesaler') {
            $candidates[] = $product->wholesaler_price ?? null;
        }

        $candidates[] = $product->price ?? null;
        $candidates[] = $product->mrp ?? null;

        foreach ($candidates as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (is_numeric($value)) {
                return (float) $value;
            }
        }

        return null;
    }
}
