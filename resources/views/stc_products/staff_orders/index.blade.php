@extends('layouts.stc_product.header')

@section('title', __('shop.staff_orders_title'))

@push('head')
<style>
    .staff-orders-page { padding: 20px 0 48px; }
    .staff-orders-page h1 {
        font-size: 22px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 8px;
    }
    .staff-orders-page .staff-sub {
        color: #5F6C72;
        font-size: 14px;
        margin: 0 0 20px;
    }
    .staff-order-list { display: flex; flex-direction: column; gap: 10px; }
    .staff-order-row {
        display: block;
        text-decoration: none !important;
        color: inherit;
        border: 1px solid #E4E7E9;
        border-radius: 8px;
        background: #fff;
        padding: 14px 14px 12px;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .staff-order-row:hover {
        border-color: #3887CD;
        box-shadow: 0 2px 8px rgba(25, 28, 31, 0.06);
    }
    .staff-order-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }
    .staff-order-id {
        font-size: 15px;
        font-weight: 700;
        color: #191C1F;
        margin: 0;
    }
    .staff-order-date {
        font-size: 13px;
        color: #5F6C72;
        margin: 2px 0 0;
    }
    .staff-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        background: #F2F4F5;
        color: #5F6C72;
    }
    .staff-badge.is-new { background: #FFF4E5; color: #C97A1A; }
    .staff-badge.is-preparing { background: #EAF4FF; color: #3887CD; }
    .staff-badge.is-ready { background: #E8F1FF; color: #2A6CB5; }
    .staff-badge.is-delivered { background: #E8F8EF; color: #2DB224; }
    .staff-order-meta {
        font-size: 13px;
        color: #5F6C72;
        margin: 0 0 4px;
        line-height: 1.45;
    }
    .staff-order-total {
        font-size: 14px;
        font-weight: 700;
        color: #191C1F;
        margin: 0;
    }
    .staff-empty {
        text-align: center;
        padding: 36px 16px;
        color: #5F6C72;
        border: 1px dashed #E4E7E9;
        border-radius: 8px;
    }
    html[dir="rtl"] .staff-order-top { flex-direction: row-reverse; }
</style>
@endpush

@section('content')
@php
    $statusLabels = [
        'new' => __('shop.staff_status_new'),
        'preparing' => __('shop.staff_status_preparing'),
        'ready' => __('shop.staff_status_ready'),
        'delivered' => __('shop.staff_status_delivered'),
    ];
@endphp

<div class="breadcrumb_card">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('index') }}">{{ __('shop.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('profile') }}">{{ __('shop.my_profile') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.staff_orders_title') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="staff-orders-page">
    <div class="container">
        <h1>{{ __('shop.staff_orders_title') }}</h1>
        <p class="staff-sub">{{ __('shop.staff_orders_subtitle') }}</p>

        @if (empty($orders))
            <div class="staff-empty">{{ __('shop.staff_orders_empty') }}</div>
        @else
            <div class="staff-order-list">
                @foreach ($orders as $order)
                    @php
                        $status = $order['status'] ?? 'new';
                        $badgeClass = 'is-' . $status;
                        $created = $order['created_at']
                            ? \Illuminate\Support\Carbon::parse($order['created_at'])->format('Y-m-d H:i')
                            : '—';
                        $total = $order['total'];
                    @endphp
                    <a class="staff-order-row" href="{{ route('staff.orders.show', ['id' => $order['id']]) }}">
                        <div class="staff-order-top">
                            <div>
                                <p class="staff-order-id">{{ __('shop.staff_order_number', ['id' => $order['id']]) }}</p>
                                <p class="staff-order-date">{{ $created }}</p>
                            </div>
                            <span class="staff-badge {{ $badgeClass }}">{{ $statusLabels[$status] ?? $status }}</span>
                        </div>
                        <p class="staff-order-meta">
                            {{ $order['customer_name'] }}
                            · {{ __('shop.staff_item_count', ['count' => $order['item_count']]) }}
                        </p>
                        <p class="staff-order-total">
                            @if ($total !== null)
                                {{ __('shop.cart_total') }}: {{ number_format((float) $total, 2) }}
                            @else
                                {{ __('shop.cart_total') }}: —
                            @endif
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
