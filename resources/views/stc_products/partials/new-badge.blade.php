@php
    $isNew = isset($product) && (string) ($product->new_products ?? '') === 'yes';
    $isOutOfStock = isset($product) && (string) ($product->stock_status ?? '1') === '0';
@endphp
@if($isNew && !$isOutOfStock)
    <span class="product-new-badge" aria-label="{{ __('shop.badge_new') }}">
        <span class="product-new-badge__text">{{ __('shop.badge_new') }}</span>
    </span>
@endif
