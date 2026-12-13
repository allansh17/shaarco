@php
    $waText = __('shop.whatsapp_inquire') . "\n" . ($name ?? '');
    if (!empty($url)) {
        // WhatsApp keeps the old picture for a link it already saw.
        $shareUrl = $url . (str_contains($url, '?') ? '&' : '?') . 'share=1';
        $waText .= "\n" . $shareUrl;
    }
    $waHref = 'https://wa.me/970592340012?text=' . rawurlencode($waText);
@endphp
<a class="btn-whatsapp" href="{{ $waHref }}" target="_blank" rel="noopener">
    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
    <span>{{ __('shop.whatsapp_ask') }}</span>
</a>
