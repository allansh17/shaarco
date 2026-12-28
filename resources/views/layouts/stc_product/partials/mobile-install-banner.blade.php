@php
    $playStoreUrl = shaarco_play_store_url();
    $appStoreUrl = shaarco_app_store_url();
@endphp

@if (shaarco_has_any_store_url() && !shaarco_is_android_app())
<div id="shaarcoInstallBanner"
     class="shaarco-install-banner"
     data-hide-in-app="true"
     data-shaarco-install-banner="true"
     data-play-url="{{ $playStoreUrl }}"
     data-app-store-url="{{ $appStoreUrl }}"
     data-dismiss-days="14"
     data-storage-key="shaarco_install_banner_dismissed_until"
     hidden>
    <div class="shaarco-install-banner__inner">
        <div class="shaarco-install-banner__brand">
            <img class="shaarco-install-banner__icon"
                 src="{{ asset('stc_css/images/shaarco-logo.png') }}?v={{ @filemtime(public_path('stc_css/images/shaarco-logo.png')) ?: time() }}"
                 width="36"
                 height="36"
                 alt="">
            <span class="shaarco-install-banner__title">{{ __('shop.install_banner_title') }}</span>
        </div>
        <div class="shaarco-install-banner__actions">
            <a class="shaarco-install-banner__cta"
               href="#"
               data-shaarco-install-cta
               target="_blank"
               rel="noopener noreferrer">{{ __('shop.install_banner_cta') }}</a>
            <button type="button"
                    class="shaarco-install-banner__dismiss"
                    data-shaarco-install-dismiss
                    aria-label="{{ __('shop.install_banner_dismiss') }}">&times;</button>
        </div>
    </div>
</div>
@endif
