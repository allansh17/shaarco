@extends('layouts.stc_product.header')

@section('title', __('shop.staff_order_number', ['id' => $checkout->id]))

@push('head')
<style>
    .staff-detail-page { padding: 20px 0 48px; }
    .staff-detail-page h1 {
        font-size: 22px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 6px;
    }
    .staff-detail-date {
        color: #5F6C72;
        font-size: 14px;
        margin: 0 0 16px;
    }
    .staff-section {
        border: 1px solid #E4E7E9;
        border-radius: 8px;
        background: #fff;
        padding: 16px;
        margin-bottom: 14px;
    }
    .staff-section h2 {
        font-size: 15px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #E4E7E9;
    }
    .staff-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        background: #F2F4F5;
        color: #5F6C72;
    }
    .staff-badge.is-new { background: #FFF4E5; color: #C97A1A; }
    .staff-badge.is-preparing { background: #EAF4FF; color: #3887CD; }
    .staff-badge.is-ready { background: #E8F1FF; color: #2A6CB5; }
    .staff-badge.is-delivered { background: #E8F8EF; color: #2DB224; }
    .staff-kv { margin: 0 0 10px; }
    .staff-kv .label {
        display: block;
        font-size: 12px;
        color: #77878F;
        font-weight: 500;
        margin-bottom: 2px;
    }
    .staff-kv .value {
        font-size: 15px;
        font-weight: 600;
        color: #191C1F;
        word-break: break-word;
    }
    .staff-contact-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }
    .staff-contact-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 8px 14px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none !important;
        flex: 1 1 140px;
    }
    .staff-contact-btn.call {
        background: #3887CD;
        color: #fff !important;
    }
    .staff-contact-btn.wa {
        background: #25D366;
        color: #fff !important;
    }
    .staff-line-item {
        display: flex;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid #F2F4F5;
    }
    .staff-line-item:last-child { border-bottom: 0; }
    .staff-line-thumb {
        width: 56px;
        height: 56px;
        border-radius: 6px;
        object-fit: cover;
        background: #F2F4F5;
        flex-shrink: 0;
    }
    .staff-line-thumb.placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ADB5BD;
        font-size: 18px;
    }
    .staff-line-body { flex: 1; min-width: 0; }
    .staff-line-name {
        font-size: 14px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 2px;
    }
    .staff-line-code {
        font-size: 12px;
        color: #77878F;
        margin: 0 0 4px;
    }
    .staff-line-meta {
        font-size: 13px;
        color: #5F6C72;
        margin: 0;
    }
    .staff-grand-total {
        font-size: 16px;
        font-weight: 700;
        color: #191C1F;
        margin: 12px 0 0;
        padding-top: 10px;
        border-top: 1px solid #E4E7E9;
    }
    .staff-status-form .status-options {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }
    @media (min-width: 576px) {
        .staff-status-form .status-options {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    .staff-status-form label.option {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #E4E7E9;
        border-radius: 6px;
        padding: 10px 12px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        color: #191C1F;
        margin: 0;
        background: #FAFBFC;
    }
    .staff-status-form label.option.is-selected {
        border-color: #3887CD;
        background: #EAF4FF;
    }
    .staff-status-form .btn-save {
        margin-top: 12px;
        width: 100%;
        min-height: 44px;
        border: 0;
        border-radius: 6px;
        background: #191C1F;
        color: #fff;
        font-weight: 600;
        font-size: 14px;
    }
    .staff-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 14px;
        color: #3887CD;
        font-weight: 600;
        text-decoration: none !important;
        font-size: 14px;
    }
    .staff-alert {
        padding: 10px 12px;
        border-radius: 6px;
        margin-bottom: 14px;
        font-size: 14px;
    }
    .staff-alert.ok { background: #E8F8EF; color: #2DB224; }
    .staff-alert.err { background: #FCEAEA; color: #EE5858; }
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
    $created = $checkout->created_at
        ? \Illuminate\Support\Carbon::parse($checkout->created_at)->format('Y-m-d H:i')
        : '—';
@endphp

<div class="breadcrumb_card">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('index') }}">{{ __('shop.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('staff.orders.index') }}">{{ __('shop.staff_orders_title') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">#{{ $checkout->id }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="staff-detail-page">
    <div class="container">
        <a class="staff-back" href="{{ route('staff.orders.index') }}">← {{ __('shop.staff_back_to_list') }}</a>

        @if (session('success'))
            <div class="staff-alert ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="staff-alert err">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="staff-alert err">{{ $errors->first() }}</div>
        @endif

        <h1>{{ __('shop.staff_order_number', ['id' => $checkout->id]) }}</h1>
        <p class="staff-detail-date">
            {{ $created }}
            · <span class="staff-badge is-{{ $status }}">{{ $statusLabels[$status] ?? $status }}</span>
        </p>

        <div class="staff-section">
            <h2>{{ __('shop.staff_customer') }}</h2>
            <div class="staff-kv">
                <span class="label">{{ __('shop.full_name') }}</span>
                <span class="value">{{ $customer_name }}</span>
            </div>
            <div class="staff-kv">
                <span class="label">{{ __('shop.phone') }}</span>
                <span class="value">{{ $phone !== '' ? $phone : '—' }}</span>
            </div>
            @if ($tel_href || $whatsapp_href)
                <div class="staff-contact-actions">
                    @if ($tel_href)
                        <a class="staff-contact-btn call" href="{{ $tel_href }}">
                            <i class="fas fa-phone" aria-hidden="true"></i>
                            {{ __('shop.staff_call') }}
                        </a>
                    @endif
                    @if ($whatsapp_href)
                        <a class="staff-contact-btn wa" href="{{ $whatsapp_href }}" target="_blank" rel="noopener noreferrer">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                            {{ __('shop.staff_whatsapp') }}
                        </a>
                    @endif
                </div>
            @endif
        </div>

        @if ($address || $notes)
            <div class="staff-section">
                <h2>{{ __('shop.staff_delivery_notes') }}</h2>
                @if ($address)
                    <div class="staff-kv">
                        <span class="label">{{ __('shop.address_label') }}</span>
                        <span class="value">{{ $address }}</span>
                    </div>
                @endif
                @if ($notes)
                    <div class="staff-kv">
                        <span class="label">{{ __('shop.staff_notes') }}</span>
                        <span class="value">{{ $notes }}</span>
                    </div>
                @endif
            </div>
        @endif

        <div class="staff-section">
            <h2>{{ __('shop.staff_items') }}</h2>
            @forelse ($line_items as $item)
                <div class="staff-line-item">
                    @if (!empty($item['image']))
                        <img class="staff-line-thumb" src="{{ $item['image'] }}" alt="">
                    @else
                        <div class="staff-line-thumb placeholder"><i class="fas fa-box" aria-hidden="true"></i></div>
                    @endif
                    <div class="staff-line-body">
                        <p class="staff-line-name">{{ $item['name'] }}</p>
                        @if (!empty($item['code']))
                            <p class="staff-line-code">{{ __('shop.staff_sku') }}: {{ $item['code'] }}</p>
                        @endif
                        <p class="staff-line-meta">
                            {{ __('shop.staff_qty') }}: {{ $item['qty'] }}
                            @if ($item['unit_price'] !== null)
                                · {{ number_format((float) $item['unit_price'], 2) }}
                            @endif
                            @if ($item['line_total'] !== null)
                                · {{ number_format((float) $item['line_total'], 2) }}
                            @endif
                        </p>
                    </div>
                </div>
            @empty
                <p class="staff-line-meta">{{ __('shop.no_items') }}</p>
            @endforelse

            <p class="staff-grand-total">
                {{ __('shop.cart_total') }}:
                @if ($total !== null)
                    {{ number_format((float) $total, 2) }}
                @else
                    —
                @endif
            </p>
        </div>

        <div class="staff-section">
            <h2>{{ __('shop.staff_fulfillment_status') }}</h2>
            <form class="staff-status-form" method="POST" action="{{ route('staff.orders.status', ['id' => $checkout->id]) }}">
                @csrf
                <div class="status-options">
                    @foreach ($statuses as $option)
                        <label class="option {{ $status === $option ? 'is-selected' : '' }}">
                            <input type="radio" name="status" value="{{ $option }}"
                                   {{ $status === $option ? 'checked' : '' }}
                                   onchange="this.closest('form').querySelectorAll('label.option').forEach(function(el){el.classList.remove('is-selected')}); this.closest('label').classList.add('is-selected');">
                            {{ $statusLabels[$option] ?? $option }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="btn-save">{{ __('shop.staff_save_status') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
