@php
    $playStoreUrl = shaarco_play_store_url();
    $appStoreUrl = shaarco_app_store_url();
    $playLive = $playStoreUrl !== '';
    $appLive = $appStoreUrl !== '';
@endphp

<div class="shaarco-app-downloads" data-hide-in-app="true" data-shaarco-app-downloads="true">
    <h3 class="shaarco-app-downloads__title">{{ __('shop.get_the_app') }}</h3>
    <div class="shaarco-app-downloads__badges">
        {{-- Google Play --}}
        @if ($playLive)
            <a class="shaarco-store-badge shaarco-store-badge--play is-live"
               href="{{ $playStoreUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="{{ __('shop.play_store_badge_line1') }} {{ __('shop.play_store_badge_line2') }}">
                <span class="shaarco-store-badge__face">
                    @include('layouts.stc_product.partials.store-badge-play-icon')
                    <span class="shaarco-store-badge__copy">
                        <span class="shaarco-store-badge__line1">{{ __('shop.play_store_badge_line1') }}</span>
                        <span class="shaarco-store-badge__line2">{{ __('shop.play_store_badge_line2') }}</span>
                    </span>
                </span>
            </a>
        @else
            <span class="shaarco-store-badge shaarco-store-badge--play is-soon"
                  role="img"
                  aria-label="{{ __('shop.play_store_badge_line2') }} — {{ __('shop.coming_soon') }}">
                <span class="shaarco-store-badge__face">
                    @include('layouts.stc_product.partials.store-badge-play-icon')
                    <span class="shaarco-store-badge__copy">
                        <span class="shaarco-store-badge__line1">{{ __('shop.play_store_badge_line1') }}</span>
                        <span class="shaarco-store-badge__line2">{{ __('shop.play_store_badge_line2') }}</span>
                    </span>
                </span>
                <span class="shaarco-store-badge__soon">{{ __('shop.coming_soon') }}</span>
            </span>
        @endif

        {{-- App Store --}}
        @if ($appLive)
            <a class="shaarco-store-badge shaarco-store-badge--apple is-live"
               href="{{ $appStoreUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               aria-label="{{ __('shop.app_store_badge_line1') }} {{ __('shop.app_store_badge_line2') }}">
                <span class="shaarco-store-badge__face">
                    @include('layouts.stc_product.partials.store-badge-apple-icon')
                    <span class="shaarco-store-badge__copy">
                        <span class="shaarco-store-badge__line1">{{ __('shop.app_store_badge_line1') }}</span>
                        <span class="shaarco-store-badge__line2">{{ __('shop.app_store_badge_line2') }}</span>
                    </span>
                </span>
            </a>
        @else
            <span class="shaarco-store-badge shaarco-store-badge--apple is-soon"
                  role="img"
                  aria-label="{{ __('shop.app_store_badge_line2') }} — {{ __('shop.coming_soon') }}">
                <span class="shaarco-store-badge__face">
                    @include('layouts.stc_product.partials.store-badge-apple-icon')
                    <span class="shaarco-store-badge__copy">
                        <span class="shaarco-store-badge__line1">{{ __('shop.app_store_badge_line1') }}</span>
                        <span class="shaarco-store-badge__line2">{{ __('shop.app_store_badge_line2') }}</span>
                    </span>
                </span>
                <span class="shaarco-store-badge__soon">{{ __('shop.coming_soon') }}</span>
            </span>
        @endif
    </div>
</div>
