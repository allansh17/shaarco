@extends('layouts.stc_product.header')

@section('title', __('shop.nozzle_finder_title'))

@push('head')
<link rel="stylesheet" href="{{ asset('stc_css/nozzle-finder.css') }}?v={{ @filemtime(public_path('stc_css/nozzle-finder.css')) ?: time() }}">
@endpush

@section('content')
@php
    $storeWhatsapp = $storeWhatsapp ?? '970592340012';
    $siteLocale = app()->getLocale() === 'en' ? 'en' : 'ar';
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
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.nozzle_finder_nav') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="nf-page" id="nozzleFinder"
     data-locale="{{ $siteLocale }}"
     data-whatsapp="{{ $storeWhatsapp }}">
    <div class="container">
        <h1 class="nf-heading">{{ __('shop.nozzle_finder_title') }}</h1>
        <p class="nf-lead">{{ __('shop.nozzle_finder_lead') }}</p>

        <div class="nf-grid">
            <div class="nf-panel" id="nfCalculator">
                <h2>{{ __('shop.nozzle_finder_inputs') }}</h2>

                <div class="nf-field">
                    <label for="nfPressure">{{ __('shop.nozzle_finder_pressure') }}</label>
                    <div class="nf-input-row">
                        <input id="nfPressure" type="number" min="1" step="any" value="200" inputmode="decimal"
                               data-nf="pressure" aria-label="{{ __('shop.nozzle_finder_pressure') }}">
                        <div class="nf-unit-toggle" role="group" aria-label="{{ __('shop.nozzle_finder_pressure_unit') }}">
                            <button type="button" class="is-active" data-nf-pressure-unit="bar">Bar</button>
                            <button type="button" data-nf-pressure-unit="psi">PSI</button>
                        </div>
                    </div>
                </div>

                <div class="nf-field">
                    <label for="nfFlow">{{ __('shop.nozzle_finder_flow') }}</label>
                    <div class="nf-input-row">
                        <input id="nfFlow" type="number" min="0.1" step="any" value="15" inputmode="decimal"
                               data-nf="flow" aria-label="{{ __('shop.nozzle_finder_flow') }}">
                        <div class="nf-unit-toggle" role="group" aria-label="{{ __('shop.nozzle_finder_flow_unit') }}">
                            <button type="button" class="is-active" data-nf-flow-unit="lpm">L/min</button>
                            <button type="button" data-nf-flow-unit="gpm">GPM</button>
                        </div>
                    </div>
                </div>

                <h2 style="margin-top: 8px;">{{ __('shop.nozzle_finder_presets') }}</h2>
                <div class="nf-presets" role="group" aria-label="{{ __('shop.nozzle_finder_presets') }}">
                    <button type="button" class="nf-preset" data-nf-preset data-bar="150" data-lpm="12">
                        150 Bar · 12 L/min
                        <small>{{ __('shop.nozzle_finder_preset_150') }}</small>
                    </button>
                    <button type="button" class="nf-preset is-active" data-nf-preset data-bar="200" data-lpm="15">
                        200 Bar · 15 L/min
                        <small>{{ __('shop.nozzle_finder_preset_200') }}</small>
                    </button>
                    <button type="button" class="nf-preset" data-nf-preset data-bar="250" data-lpm="15">
                        250 Bar · 15 L/min
                        <small>{{ __('shop.nozzle_finder_preset_250') }}</small>
                    </button>
                    <button type="button" class="nf-preset" data-nf-preset data-bar="500" data-lpm="15">
                        500 Bar · 15 L/min
                        <small>{{ __('shop.nozzle_finder_preset_500') }}</small>
                    </button>
                </div>

                <h2>{{ __('shop.nozzle_finder_angle') }}</h2>
                <div class="nf-angles" role="group" aria-label="{{ __('shop.nozzle_finder_angle') }}">
                    <button type="button" class="nf-angle" data-nf-angle="0" data-angle="0">
                        <span class="nf-swatch" aria-hidden="true"></span>
                        <span class="nf-angle-deg">0°</span>
                        <span class="nf-angle-name">{{ __('shop.nozzle_finder_angle_0_name') }}</span>
                        <span class="nf-angle-desc">{{ __('shop.nozzle_finder_angle_0_desc') }}</span>
                    </button>
                    <button type="button" class="nf-angle" data-nf-angle="15" data-angle="15">
                        <span class="nf-swatch" aria-hidden="true"></span>
                        <span class="nf-angle-deg">15°</span>
                        <span class="nf-angle-name">{{ __('shop.nozzle_finder_angle_15_name') }}</span>
                        <span class="nf-angle-desc">{{ __('shop.nozzle_finder_angle_15_desc') }}</span>
                    </button>
                    <button type="button" class="nf-angle is-active" data-nf-angle="25" data-angle="25">
                        <span class="nf-swatch" aria-hidden="true"></span>
                        <span class="nf-angle-deg">25°</span>
                        <span class="nf-angle-name">{{ __('shop.nozzle_finder_angle_25_name') }}</span>
                        <span class="nf-angle-desc">{{ __('shop.nozzle_finder_angle_25_desc') }}</span>
                    </button>
                    <button type="button" class="nf-angle" data-nf-angle="40" data-angle="40">
                        <span class="nf-swatch" aria-hidden="true"></span>
                        <span class="nf-angle-deg">40°</span>
                        <span class="nf-angle-name">{{ __('shop.nozzle_finder_angle_40_name') }}</span>
                        <span class="nf-angle-desc">{{ __('shop.nozzle_finder_angle_40_desc') }}</span>
                    </button>
                    <button type="button" class="nf-angle" data-nf-angle="65" data-angle="65">
                        <span class="nf-swatch" aria-hidden="true"></span>
                        <span class="nf-angle-deg">65°</span>
                        <span class="nf-angle-name">{{ __('shop.nozzle_finder_angle_65_name') }}</span>
                        <span class="nf-angle-desc">{{ __('shop.nozzle_finder_angle_65_desc') }}</span>
                    </button>
                </div>
            </div>

            <div class="nf-panel nf-result" id="nfResults">
                <h2>{{ __('shop.nozzle_finder_result') }}</h2>

                <div class="nf-hero-code">
                    <div class="nf-hero-label">{{ __('shop.nozzle_finder_recommended') }}</div>
                    <div class="nf-hero-value" data-nf-out="industryCode">25045</div>
                    <div class="nf-hero-meta" data-nf-out="heroMeta">25° · #045</div>
                </div>

                <div class="nf-stat-grid">
                    <div class="nf-stat">
                        <div class="nf-stat-label">{{ __('shop.nozzle_finder_orifice') }}</div>
                        <div class="nf-stat-value" data-nf-out="orifice">#045</div>
                    </div>
                    <div class="nf-stat">
                        <div class="nf-stat-label">{{ __('shop.nozzle_finder_exact') }}</div>
                        <div class="nf-stat-value" data-nf-out="exact">—</div>
                    </div>
                    <div class="nf-stat" style="grid-column: 1 / -1;">
                        <div class="nf-stat-label">{{ __('shop.nozzle_finder_converted') }}</div>
                        <div class="nf-stat-value" data-nf-out="converted">—</div>
                    </div>
                </div>

                <div class="nf-compare">
                    <div class="nf-compare-row is-tighter" data-nf-compare="tighter">
                        <div>
                            <div class="nf-compare-title" data-nf-compare-title>{{ __('shop.nozzle_finder_tighter') }}</div>
                            <div class="nf-compare-sub" data-nf-compare-sub></div>
                            <span class="nf-badge-warn" data-nf-compare-badge hidden>{{ __('shop.nozzle_finder_over_pressure') }}</span>
                        </div>
                        <div class="nf-compare-pressure" data-nf-compare-pressure>—</div>
                    </div>
                    <div class="nf-compare-row is-looser" data-nf-compare="looser">
                        <div>
                            <div class="nf-compare-title" data-nf-compare-title>{{ __('shop.nozzle_finder_looser') }}</div>
                            <div class="nf-compare-sub" data-nf-compare-sub></div>
                            <span class="nf-badge-warn" data-nf-compare-badge hidden></span>
                        </div>
                        <div class="nf-compare-pressure" data-nf-compare-pressure>—</div>
                    </div>
                </div>

                <div class="nf-power">
                    <div class="nf-stat-label">{{ __('shop.nozzle_finder_power') }}</div>
                    <div class="nf-power-value" data-nf-out="power">—</div>
                    <div class="nf-power-hint" data-nf-out="powerHint"></div>
                </div>

                <a class="nf-wa-btn"
                   data-nf="whatsapp"
                   href="https://wa.me/{{ $storeWhatsapp }}"
                   target="_blank"
                   rel="noopener">
                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                    <span>{{ __('shop.nozzle_finder_order_whatsapp') }}</span>
                </a>
            </div>
        </div>

        <section class="nf-products" aria-labelledby="nfProductsHeading">
            <h2 id="nfProductsHeading">{{ __('shop.nozzle_finder_products') }}</h2>
            <p class="nf-products-lead">{{ __('shop.nozzle_finder_products_lead') }}</p>

            <div id="nfProductEmpty" class="nf-empty-products" @if(!empty($products) && count($products)) hidden @endif>
                {{ __('shop.nozzle_finder_products_empty') }}
            </div>

            <div class="nf-product-grid" id="nfProductGrid">
                @foreach ($products ?? [] as $product)
                    @php
                        $p = is_array($product) ? $product : [
                            'id' => $product->id,
                            'name' => $product->name,
                            'code' => $product->code,
                            'image' => !empty($product->product_image)
                                ? asset('uploads/product/product_image/' . $product->product_image)
                                : null,
                            'price_display' => null,
                            'url' => route('productdetails', $product->id),
                            'whatsapp_url' => null,
                        ];
                    @endphp
                    <div class="nf-product-card">
                        <a class="nf-product-link" href="{{ $p['url'] }}">
                            <div class="nf-product-img">
                                @if (!empty($p['image']))
                                    <img src="{{ $p['image'] }}" alt="" loading="lazy">
                                @else
                                    <span class="nf-product-placeholder">{{ __('shop.nozzle_finder_no_image') }}</span>
                                @endif
                            </div>
                            <div class="nf-product-body">
                                <h3 class="nf-product-name">{{ $p['name'] }}</h3>
                                @if (!empty($p['code']))
                                    <p class="nf-product-code">{{ $p['code'] }}</p>
                                @endif
                                @if ($p['price_display'] !== null && $p['price_display'] !== '')
                                    <div class="nf-product-price">{{ $p['price_display'] }}</div>
                                @endif
                            </div>
                        </a>
                        @if (!empty($p['whatsapp_url']))
                            <div class="nf-product-wa">
                                <a class="btn-whatsapp" href="{{ $p['whatsapp_url'] }}" target="_blank" rel="noopener">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                    <span>{{ __('shop.whatsapp_ask') }}</span>
                                </a>
                            </div>
                        @else
                            <div class="nf-product-wa">
                                @include('stc_products.partials.whatsapp-product', [
                                    'name' => $p['name'],
                                    'url' => $p['url'],
                                ])
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('script')
<script>
    window.ShaarcoNozzleFinder = {
        locale: @json($siteLocale),
        storeWhatsapp: @json($storeWhatsapp),
        productsUrl: @json(route('nozzle.finder.products')),
        labels: {
            tighter: @json(__('shop.nozzle_finder_tighter')),
            looser: @json(__('shop.nozzle_finder_looser')),
            orifice: @json(__('shop.nozzle_finder_orifice')),
            exact: @json(__('shop.nozzle_finder_exact')),
            overPressure: @json(__('shop.nozzle_finder_over_pressure')),
            powerSingle: @json(__('shop.nozzle_finder_power_single')),
            powerThree: @json(__('shop.nozzle_finder_power_three')),
            whatsappAsk: @json(__('shop.whatsapp_ask')),
            noImage: @json(__('shop.nozzle_finder_no_image'))
        },
        angles: {
            "0": {
                name: @json(__('shop.nozzle_finder_angle_0_name')),
                color: @json(__('shop.nozzle_finder_angle_0_color')),
                desc: @json(__('shop.nozzle_finder_angle_0_desc'))
            },
            "15": {
                name: @json(__('shop.nozzle_finder_angle_15_name')),
                color: @json(__('shop.nozzle_finder_angle_15_color')),
                desc: @json(__('shop.nozzle_finder_angle_15_desc'))
            },
            "25": {
                name: @json(__('shop.nozzle_finder_angle_25_name')),
                color: @json(__('shop.nozzle_finder_angle_25_color')),
                desc: @json(__('shop.nozzle_finder_angle_25_desc'))
            },
            "40": {
                name: @json(__('shop.nozzle_finder_angle_40_name')),
                color: @json(__('shop.nozzle_finder_angle_40_color')),
                desc: @json(__('shop.nozzle_finder_angle_40_desc'))
            },
            "65": {
                name: @json(__('shop.nozzle_finder_angle_65_name')),
                color: @json(__('shop.nozzle_finder_angle_65_color')),
                desc: @json(__('shop.nozzle_finder_angle_65_desc'))
            }
        }
    };
</script>
<script src="{{ asset('stc_css/js/nozzle-finder.js') }}?v={{ @filemtime(public_path('stc_css/js/nozzle-finder.js')) ?: time() }}" defer></script>
@endpush
