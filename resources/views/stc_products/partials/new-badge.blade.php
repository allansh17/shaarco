@php
    $isNew = isset($product) && (string) ($product->new_products ?? '') === 'yes';
    $isOutOfStock = isset($product) && (string) ($product->stock_status ?? '1') === '0';
@endphp
@if($isNew)
    <span
        class="product-new-badge{{ $isOutOfStock ? ' product-new-badge--opposite' : '' }}"
        aria-label="{{ __('shop.badge_new') }}"
    >{{ __('shop.badge_new') }}</span>
@endif
