@extends('layouts.stc_product.header')

@push('head')
<style>
    .profile-page {
        padding: 24px 0 48px;
    }
    .profile-page .profile-heading {
        font-size: 22px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 20px;
    }
    .profile-card {
        border: 1px solid #E4E7E9;
        border-radius: 8px;
        background: #fff;
        padding: 20px 18px;
        margin-bottom: 20px;
    }
    .profile-card h3 {
        font-size: 16px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 16px;
        padding-bottom: 10px;
        border-bottom: 1px solid #E4E7E9;
    }
    .profile-info-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    @media (min-width: 768px) {
        .profile-info-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    .profile-info-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .profile-info-item .label {
        font-size: 12px;
        color: #77878F;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.02em;
    }
    .profile-info-item .value {
        font-size: 15px;
        color: #191C1F;
        font-weight: 600;
        word-break: break-word;
    }
    .profile-tier {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 13px;
        font-weight: 600;
        background: #EAF4FF;
        color: #3887CD;
        width: fit-content;
    }
    .profile-tier.is-loyal {
        background: #FFF4E5;
        color: #C97A1A;
    }
    .profile-tier.is-wholesaler {
        background: #E8F8EF;
        color: #2DB224;
    }
    .inquiry-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .inquiry-item {
        border: 1px solid #E4E7E9;
        border-radius: 8px;
        padding: 14px 14px 12px;
        background: #FAFBFC;
    }
    .inquiry-item-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
        margin-bottom: 8px;
    }
    .inquiry-id {
        font-size: 15px;
        font-weight: 700;
        color: #191C1F;
        margin: 0;
    }
    .inquiry-date {
        font-size: 13px;
        color: #5F6C72;
        margin: 2px 0 0;
    }
    .inquiry-status {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        background: #F2F4F5;
        color: #5F6C72;
        white-space: nowrap;
    }
    .inquiry-status.is-pending { background: #FFF4E5; color: #C97A1A; }
    .inquiry-status.is-confirmed { background: #EAF4FF; color: #3887CD; }
    .inquiry-status.is-shipped,
    .inquiry-status.is-intransit { background: #E8F1FF; color: #2A6CB5; }
    .inquiry-status.is-delivered { background: #E8F8EF; color: #2DB224; }
    .inquiry-status.is-cancelled { background: #FCEAEA; color: #EE5858; }
    .inquiry-summary {
        font-size: 13px;
        color: #5F6C72;
        margin: 0 0 6px;
        line-height: 1.45;
    }
    .inquiry-total {
        font-size: 14px;
        font-weight: 700;
        color: #191C1F;
        margin: 0;
    }
    .profile-empty {
        text-align: center;
        padding: 28px 16px;
    }
    .profile-empty p {
        color: #5F6C72;
        margin: 0 0 16px;
        font-size: 14px;
    }
    .profile-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
    }
    .btn-profile-logout {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 10px 18px;
        border-radius: 6px;
        background: #EE5858;
        border: 1px solid #EE5858;
        color: #fff !important;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none !important;
        width: 100%;
    }
    .btn-profile-logout:hover {
        background: #d94848;
        border-color: #d94848;
        color: #fff !important;
    }
    .profile-deletion-link {
        display: block;
        margin-top: 14px;
        text-align: center;
        font-size: 13px;
        color: #77878F;
        text-decoration: none;
    }
    .profile-deletion-link:hover {
        color: #5F6C72;
        text-decoration: underline;
    }
    .btn-profile-browse {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 10px 18px;
        border-radius: 6px;
        background: #3887CD;
        border: 1px solid #3887CD;
        color: #fff !important;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none !important;
    }
    .btn-profile-browse:hover {
        background: #2f75b3;
        border-color: #2f75b3;
        color: #fff !important;
    }
    .btn-profile-staff {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 44px;
        padding: 10px 18px;
        border-radius: 6px;
        background: #191C1F;
        border: 1px solid #191C1F;
        color: #fff !important;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none !important;
        width: 100%;
    }
    .btn-profile-staff:hover {
        background: #2d3236;
        border-color: #2d3236;
        color: #fff !important;
    }
    html[dir="rtl"] .inquiry-item-top {
        flex-direction: row-reverse;
    }
</style>
@endpush

@section('content')
@php
    $fullName = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
    $userType = strtolower((string) ($customer->user_type ?? 'normal'));
    $tierClass = match ($userType) {
        'loyal' => 'is-loyal',
        'wholesaler' => 'is-wholesaler',
        default => '',
    };
    $tierLabel = match ($userType) {
        'loyal' => __('shop.tier_loyal'),
        'wholesaler' => __('shop.tier_wholesaler'),
        default => __('shop.tier_normal'),
    };

    $addressLine = null;
    if (!empty($address)) {
        $parts = array_filter([
            $address->address ?? null,
            $address->city ?? null,
            $address->state ?? null,
            $address->pin_code ?? null,
        ], function ($part) {
            return filled($part);
        });
        if (!empty($parts)) {
            $addressLine = implode(', ', $parts);
        }
    }
@endphp

<div class="breadcrumb_card">
    <div class="container">
        <nav style="--bs-breadcrumb-divider: url(&#34;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8'%3E%3Cpath d='M2.5 0L1 1.5 3.5 4 1 6.5 2.5 8l4-4-4-4z' fill='currentColor'/%3E%3C/svg%3E&#34;);"
            aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('index') }}"><svg width="20" height="20" viewBox="0 0 20 20"
                            fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M11.875 16.2498V12.4998C11.875 12.334 11.8092 12.1751 11.6919 12.0579C11.5747 11.9406 11.4158 11.8748 11.25 11.8748H8.75C8.58424 11.8748 8.42527 11.9406 8.30806 12.0579C8.19085 12.1751 8.125 12.334 8.125 12.4998V16.2498C8.125 16.4156 8.05915 16.5745 7.94194 16.6917C7.82473 16.809 7.66576 16.8748 7.5 16.8748H3.75C3.58424 16.8748 3.42527 16.809 3.30806 16.6917C3.19085 16.5745 3.125 16.4156 3.125 16.2498V9.02324C3.1264 8.93674 3.14509 8.8514 3.17998 8.77224C3.21486 8.69308 3.26523 8.6217 3.32812 8.5623L9.57812 2.88261C9.69334 2.77721 9.84384 2.71875 10 2.71875C10.1562 2.71875 10.3067 2.77721 10.4219 2.88261L16.6719 8.5623C16.7348 8.6217 16.7851 8.69308 16.82 8.77224C16.8549 8.8514 16.8736 8.93674 16.875 9.02324V16.2498C16.875 16.4156 16.8092 16.5745 16.6919 16.6917C16.5747 16.809 16.4158 16.8748 16.25 16.8748H12.5C12.3342 16.8748 12.1753 16.809 12.0581 16.6917C11.9408 16.5745 11.875 16.4156 11.875 16.2498Z"
                                stroke="#5F6C72" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        {{ __('shop.home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.my_profile') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="profile-page">
    <div class="container">
        <h1 class="profile-heading">{{ __('shop.my_profile') }}</h1>

        <div class="profile-card">
            <h3>{{ __('shop.profile_info') }}</h3>
            <div class="profile-info-grid">
                <div class="profile-info-item">
                    <span class="label">{{ __('shop.full_name') }}</span>
                    <span class="value">{{ $fullName !== '' ? $fullName : '—' }}</span>
                </div>
                <div class="profile-info-item">
                    <span class="label">{{ __('shop.email') }}</span>
                    <span class="value">{{ $customer->email ?: '—' }}</span>
                </div>
                <div class="profile-info-item">
                    <span class="label">{{ __('shop.phone') }}</span>
                    <span class="value">{{ $customer->phone ?: '—' }}</span>
                </div>
                <div class="profile-info-item">
                    <span class="label">{{ __('shop.customer_tier') }}</span>
                    <span class="profile-tier {{ $tierClass }}">{{ $tierLabel }}</span>
                </div>
                @if($addressLine)
                    <div class="profile-info-item" style="grid-column: 1 / -1;">
                        <span class="label">{{ __('shop.address_label') }}</span>
                        <span class="value">{{ $addressLine }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="profile-card">
            <h3>{{ __('shop.past_inquiries') }}</h3>

            @if($inquiries->isEmpty())
                <div class="profile-empty">
                    <p>{{ __('shop.no_inquiries') }}</p>
                    <a href="{{ route('products') }}" class="btn-profile-browse">{{ __('shop.browse_products') }}</a>
                </div>
            @else
                <div class="inquiry-list">
                    @foreach($inquiries as $inquiry)
                        @php
                            $statusRaw = $inquiry->order_status;
                            $statusKey = ($statusRaw === null || $statusRaw === '') ? '0' : (string) $statusRaw;
                            $statusMeta = match ($statusKey) {
                                '1' => ['class' => 'is-confirmed', 'label' => __('shop.status_confirmed')],
                                '2' => ['class' => 'is-shipped', 'label' => __('shop.status_shipped')],
                                '3' => ['class' => 'is-intransit', 'label' => __('shop.status_intransit')],
                                '4' => ['class' => 'is-delivered', 'label' => __('shop.status_delivered')],
                                '5' => ['class' => 'is-cancelled', 'label' => __('shop.status_cancelled')],
                                default => ['class' => 'is-pending', 'label' => __('shop.status_pending')],
                            };
                            $createdAt = $inquiry->created_at
                                ? \Illuminate\Support\Carbon::parse($inquiry->created_at)->format('Y-m-d H:i')
                                : '—';
                            $totalAmount = $inquiry->total_amount ?? null;
                            $hasTotal = is_numeric($totalAmount) && (float) $totalAmount > 0;
                            $itemSummary = is_array($inquiry->item_summary ?? null) ? $inquiry->item_summary : [];
                        @endphp
                        <article class="inquiry-item">
                            <div class="inquiry-item-top">
                                <div>
                                    <p class="inquiry-id">{{ __('shop.inquiry') }} #{{ $inquiry->id }}</p>
                                    <p class="inquiry-date">{{ $createdAt }}</p>
                                </div>
                                <span class="inquiry-status {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span>
                            </div>

                            @if(!empty($itemSummary))
                                <p class="inquiry-summary">{{ implode(' · ', $itemSummary) }}</p>
                            @else
                                <p class="inquiry-summary">{{ __('shop.no_items') }}</p>
                            @endif

                            @if($hasTotal)
                                <p class="inquiry-total">{{ __('shop.cart_total') }}: {{ number_format((float) $totalAmount, 2) }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="profile-actions">
            @if(!empty($hasStaffOrderAccess))
                <a href="{{ route('staff.orders.index') }}" class="btn-profile-staff">
                    <i class="fas fa-clipboard-list" aria-hidden="true"></i>
                    {{ __('shop.staff_orders_button') }}
                </a>
            @endif
            <a href="{{ route('log_out') }}" class="btn-profile-logout">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                {{ __('shop.logout') }}
            </a>
        </div>
        <a href="{{ route('account-deletion') }}" class="profile-deletion-link">
            {{ __('shop.request_account_deletion') }}
        </a>
    </div>
</div>
@endsection
