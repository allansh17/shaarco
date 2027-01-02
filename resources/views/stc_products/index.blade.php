@extends('layouts.stc_product.header')
@section('content')
<style>
    .owl-nav {
        display: none;
    }
    /* Best brands grid (homepage) - keep in sync with style.css */
    .brands_section .brands_grid {
        grid-template-columns: repeat(auto-fill, minmax(155px, 190px));
        justify-content: center;
        gap: 18px;
    }
    .brands_section .brand_bubble {
        max-width: 190px;
        width: 100%;
        margin: 0 auto;
        aspect-ratio: 1 / 1;
        min-height: 0;
        padding: 8px;
    }
    .brands_section .brand_logo_container {
        flex: 1 1 auto;
        position: relative;
        width: 100%;
        height: 100%;
        min-height: 0;
        padding: 0;
    }
    .brands_section .brand_logo {
        position: absolute !important;
        inset: 0 !important;
        width: 100% !important;
        height: 100% !important;
        max-width: none !important;
        max-height: none !important;
        object-fit: contain !important;
        object-position: center;
    }
    @media (max-width: 768px) {
        .brands_section .brands_grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            padding: 8px 0;
        }
        .brands_section .brand_bubble {
            max-width: none;
            min-width: 0;
            padding: 4px;
        }
    }
    @media (max-width: 991px) {
        .imag_offer {
            display: block !important;
            width: 100% !important;
            max-height: 220px !important;
            height: 220px !important;
            margin-bottom: 16px;
            padding-right: 0 !important;
        }
        .imag_offer img {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain !important;
        }
    }
    @media (max-width: 767px) {
        .offer_card {
            padding-top: 12px;
            padding-bottom: 16px;
        }
        .offer_card .row {
            margin-left: -4px;
            margin-right: -4px;
        }
        .offer_card .col-6 {
            display: flex;
            padding-left: 4px;
            padding-right: 4px;
        }
        /* Keep product link + WhatsApp button inside the card (do not use
           height:100% on the link — that pushed .product_wa outside the border
           and under the ad banner below). */
        .best-product-card {
            display: flex;
            flex-direction: column;
            height: 100%;
            padding: 10px 8px 12px !important;
            margin-bottom: 16px !important;
            border-radius: 14px !important;
            overflow: visible;
            box-sizing: border-box;
        }
        .best-product-card > a {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
        }
        .best-product-card .d-flex {
            flex: 1;
            flex-direction: column;
        }
        .best-product-card .offer_contant {
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .best-product-card .imag_offer {
            order: -1;
            width: 100% !important;
            height: 100px !important;
            max-height: 100px !important;
            margin-bottom: 8px !important;
            padding: 0 !important;
        }
        .best-product-card .offer_contant {
            width: 100%;
        }
        .offer_card .hedding_part.d-flex {
            margin-bottom: 10px;
        }
        .best-product-card .offer_contant h2 {
            font-size: 13px;
            line-height: 1.35;
            margin: 0;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        .best-product-card .offer_contant p {
            display: none;
        }
        .best-product-card .product_price {
            margin-top: auto;
            font-size: 14px;
        }
        .best-product-card .product_wa {
            flex-shrink: 0;
            width: 100%;
            padding: 0;
            margin-top: 4px;
        }
        .best-product-card .product_wa a.btn-whatsapp {
            width: 100%;
            margin-top: 8px;
            min-height: 38px;
            padding: 6px 10px;
            font-size: 12px;
            box-sizing: border-box;
        }
        .product_slider {
            padding: 16px 0 8px;
        }
        .product_slider .hedding_part.d-flex {
            margin-bottom: 10px;
        }
        .product_slider .product_inner .row {
            margin-left: -4px;
            margin-right: -4px;
        }
        .product_slider .col-6 {
            display: flex;
            padding-left: 4px;
            padding-right: 4px;
        }
        .product_slider .product_card {
            display: flex;
            flex-direction: column;
            width: 100%;
            height: 100%;
            margin-bottom: 8px;
            border-radius: 14px;
        }
        .product_slider .product_card > a {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            min-height: 0;
        }
        .product_slider .product_card .product_wa {
            flex-shrink: 0;
        }
        .product_slider .product_img {
            height: 100px;
            max-height: 100px;
        }
        .product_slider .product_img img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .product_slider .product_con {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 8px;
        }
        .product_slider .product_con h6 {
            font-size: 11px;
            line-height: 1.3;
            margin-bottom: 4px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .product_slider .product_con h3 {
            font-size: 13px;
            line-height: 1.35;
            min-height: 0;
            margin-bottom: 4px;
        }
        .product_slider .product_con h5 {
            font-size: 12px;
            margin-bottom: 4px;
        }
        .product_slider .product_price {
            font-size: 14px;
            margin-top: auto;
        }
    }
    /* Newly Arrived section border with fancy effect */
    .product_slider {
        border: 2px solid #e0e6f7;
        border-radius: 20px;
        background: linear-gradient(135deg, #f8faff 80%, #eaf3ff 100%);
        padding: 32px 0 18px 0;
        margin-bottom: 40px;
        box-shadow: 0 4px 24px 0 #b3d6f533, 0 1.5px 6px 0 #3887cd22;
        transition: box-shadow 0.3s, transform 0.3s;
    }
    .product_slider:hover {
        box-shadow: 0 8px 32px 0 #3887cd44, 0 3px 12px 0 #3887cd33;
        transform: translateY(-6px) scale(1.01);
    }
    .offer_card .hedding_part.d-flex {
        margin-bottom: 30px;
    }
    .offer_card .hedding_part.d-flex h2 {
        margin-bottom: 0;
    }
</style>
<!-- machine-text-carousel-start -->

<div class="hero_slider">
    <div class="hero_slider-fullwidth">
        <div class="hero_card pressure-wash-host" id="shaarcoPressureWashHero">
            <div class="owl-carousel hero_carousel {{ app()->getLocale() === 'ar' ? 'owl-rtl' : '' }} owl-loaded owl-drag">
                <div class="owl-stage-outer">
                    <div class="owl-stage"
                        style="transform: translate3d(4504px, 0px, 0px); transition: 0.25s; width: 7882px;">

                        @foreach($sliders as $key => $slider)
                            <div class="owl-item {{ $key == 0 ? 'active' : '' }}" style="width: 1116px; margin-left: 10px;">
                                <div class="item">
                                    <!-- <div class="slider_contant">

                                        <h1>{{$slider->title}}</h1>
                                        <p>{!! $slider->description !!}</p>
                                        
                                    </div> -->
                                    <div class="hero_images" id="banner-img">
                                        <img src="{{ optimized_upload_url('slider_image/' . $slider->image, 'large') }}"
                                             alt="First slide"
                                             @if($key > 0) loading="lazy" decoding="async" @else decoding="async" @endif>
                                    </div>
                                    <div class="slider_btn_hero">
                                        <a href="{{route('products')}}">
                                            <button type="button" class="btn btn-hero" id="btnn">{{ __('shop.more_info') }}</button>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="owl-nav disabled">
                    <button type="button" role="presentation" class="owl-prev"><span
                            aria-label="Previous"></span></button>
                    <button type="button" role="presentation" class="owl-next"><span aria-label="Next"></span></button>
                </div>
                <!-- <div class="owl-dots">
                    @foreach($sliders as $key => $slider)
                        <button role="button" class="owl-dot {{ $key == 0 ? 'active' : '' }}"><span></span></button>
                    @endforeach
                </div> -->
            </div>
            {{-- High-pressure wash reveal: canvas is pointer-events:none so hero links/carousel stay clickable --}}
            <div class="pressure-wash-layer" aria-hidden="true">
                <canvas class="pressure-wash-canvas"></canvas>
            </div>
            <button type="button"
                class="pressure-wash-replay"
                data-no-ripple
                data-label-replay="{{ __('shop.replay_wash') }}"
                data-label-exit="{{ __('shop.exit_wash') }}">
                {{ __('shop.replay_wash') }}
            </button>
        </div>
    </div>
</div>









<!-- machine-text-carousel-start -->

<!-- brands section -->
<div class="brands_section">
    <div class="container">
        <div class="hedding_part">
            <h2>{{ __('shop.featured_categories') }}</h2>
        </div>
        
        <!-- Brand Navigation Container -->
        <div class="brand_navigation_container">
            <!-- Brands Grid -->
            <div class="brands_grid" id="brandsGrid">
                @foreach($brands as $brand)
                <div class="brand_bubble" data-brand-id="{{ $brand->id }}" data-brand-name="{{ $brand->name }}" title="{{ $brand->name }}">
                    <div class="bubble_content">
                        <div class="brand_logo_container">
                            @if($brand->image && file_exists(public_path('uploads/Brands/' . $brand->image)))
                                <img src="{{ optimized_upload_url('Brands/' . $brand->image, 'thumb') }}"
                                     alt="{{ $brand->name }}"
                                     class="brand_logo"
                                     loading="lazy"
                                     decoding="async">
                            @else
                                <div class="brand_logo_fallback">
                                    <i class="{{ get_brand_icon($brand->name) }}"></i>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            
            <!-- Categories Grid (Hidden by default) -->
            <div class="categories_grid" id="categoriesGrid" style="display: none;">
                <div class="navigation_header">
                    <button class="back_button" id="backToBrands">
                        <i class="fas fa-arrow-right"></i>
                        العودة للعلامات التجارية
                    </button>
                    <h3 id="selectedBrandName">الفئات</h3>
                </div>
                <div class="categories_container" id="categoriesContainer">
                    <!-- Categories will be loaded dynamically -->
                </div>
            </div>
            
            <!-- Subcategories Grid (Hidden by default) -->
            <div class="subcategories_grid" id="subcategoriesGrid" style="display: none;">
                <div class="navigation_header">
                    <button class="back_button" id="backToCategories">
                        <i class="fas fa-arrow-right"></i>
                        العودة للفئات
                    </button>
                    <h3 id="selectedCategoryName">الفئات الفرعية</h3>
                </div>
                <div class="subcategories_container" id="subcategoriesContainer">
                    <!-- Subcategories will be loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- End brands section -->




<!-- Product Section -->

<div class="product_slider">
    <div class="container">
        <div class="hedding_part d-flex">
            <h2>{{ __('shop.newly_arrived') }}</h2>
            <div class="btn_all">
                <a href="{{ route('products', ['filter' => 'new_products']) }}">{{ __('shop.show_all') }} <svg width="21" height="20" viewBox="0 0 21 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.375 10H3.625" stroke="#3887CD" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M9.25 4.375L3.625 10L9.25 15.625" stroke="#3887CD" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="product_inner">
            <div class="row">
                @foreach ($products as $product)
                    <div class="col-lg-3 col-md-6 col-sm-6 col-6">
                        <div class="product_card">
                            <a href="{{ route('productdetails', $product->id) }}">
                                <div class="product_img">
                                    <img src="{{ optimized_upload_url('product/product_image/' . $product->product_image, 'thumb') }}"
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         decoding="async">
                                    @include('stc_products.partials.new-badge', ['product' => $product])
                                </div>
                                <div class="product_con">
                                    <h6>{{$product->category_name}}</h6>
                                    <h3>{{$product->name}}</h3>
                                    <h5>{{$product->code}}</h5>
                                    {{-- @if(Auth::guard('local')->check() && Auth::guard('local')->user()->user_type ==
                                    "loyal")
                                    <div class="product_price">{{$product->loyal_price}}</div>
                                    @endif --}}
                                    @if(Auth::guard('local')->check() && Auth::guard('local')->user()->user_type == "loyal")
                                        <div class="product_price">{{$product->loyal_price}}</div>
                                    @elseif(Auth::guard('local')->check() && Auth::guard('local')->user()->user_type == "wholesaler")
                                        <div class="product_price">{{$product->wholesaler_price}}</div>
                                    @else
                                        <div class="product_price">{{$product->normal_price}}</div>
                                    @endif
                                </div>
                            </a>
                            <div class="product_wa">
                                @include('stc_products.partials.whatsapp-product', [
                                    'name' => $product->name,
                                    'url' => route('productdetails', $product->id),
                                ])
                            </div>
                        </div>
                    </div>
                @endforeach


                <!-- <div class="col-lg-3 col-md-6 col-sm-6 col-6">
                    <div class="product_card">
                        <a href="">
                            <div class="product_img">
                                <img src="{{asset('stc_css/images/cardimg2.png')}}" alt="">
                            </div>
                            <div class="product_con">
                                <h6>قطع غيار</h6>
                                <h3>صمام التفريغ</h3>
                                <h5>TCM-36MPA</h5>
                                <div class="product_price">₪ 3400.00</div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6 col-6">
                    <div class="product_card">
                        <a href="">
                            <div class="product_img">
                                <img src="{{asset('stc_css/images/cardimg3.png')}}" alt="">
                            </div>
                            <div class="product_con">
                                <h6>قطع غيار</h6>
                                <h3>صمام التفريغ</h3>
                                <h5>TCM-36MPA</h5>
                                <div class="product_price">₪ 3400.00</div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6 col-6">
                    <div class="product_card">
                        <a href="">
                            <div class="product_img">
                                <img src="{{asset('stc_css/images/cardimg4.png')}}" alt="">
                            </div>
                            <div class="product_con">
                                <h6>قطع غيار</h6>
                                <h3>صمام التفريغ</h3>
                                <h5>TCM-36MPA</h5>
                                <div class="product_price">₪ 3400.00</div>
                            </div>
                        </a>
                    </div>
                </div> -->

            </div>
        </div>

    </div>
</div>

<!-- End Product Section -->


<!-- Offer Car -->

<div class="offer_card">
    <div class="container">
        <div class="hedding_part d-flex">
            <h2>{{ __('shop.most_sold') }}</h2>
            <div class="btn_all">
                <a href="{{ route('products', ['filter' => 'best_seller']) }}">{{ __('shop.show_all') }} <svg width="21" height="20" viewBox="0 0 21 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.375 10H3.625" stroke="#3887CD" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M9.25 4.375L3.625 10L9.25 15.625" stroke="#3887CD" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="row">
            @foreach ($mostproducts as $product)
                <div class="col-6">

                    <div class="offer_card_inner best-product-card" style="border: 2px solid #3887CD; border-radius: 18px; box-shadow: 0 2px 12px #3887cd22; padding: 24px; margin-bottom: 24px;">

                        <a href="{{ route('productdetails', $product->id) }}">
                            <div class="d-flex">

                                <div class="offer_contant">
                                    <h2>
                                        {{$product->name}}
                                        @if((string) ($product->new_products ?? '') === 'yes')
                                            <span class="product-new-pill" aria-label="{{ __('shop.badge_new') }}">{{ __('shop.badge_new') }}</span>
                                        @endif
                                    </h2>
                                    @if(Auth::guard('local')->check() && Auth::guard('local')->user()->user_type == "loyal")
                                        <div class="product_price">{{$product->loyal_price}}</div>
                                    @elseif(Auth::guard('local')->check() && Auth::guard('local')->user()->user_type == "wholesaler")
                                        <div class="product_price">{{$product->wholesaler_price}}</div>
                                    @else
                                        <div class="product_price">{{$product->normal_price}}</div>
                                    @endif
                                    <p>{!! $product->full_description !!}</p>
                                </div>
                                <div class="imag_offer">
                                    <img src="{{ optimized_upload_url('product/product_image/' . $product->product_image, 'thumb') }}"
                                         alt="{{ $product->name }}"
                                         loading="lazy"
                                         decoding="async">
                                    @include('stc_products.partials.new-badge', ['product' => $product])
                                </div>

                            </div>
                        </a>
                        <div class="product_wa">
                            @include('stc_products.partials.whatsapp-product', [
                                'name' => $product->name,
                                'url' => route('productdetails', $product->id),
                            ])
                        </div>

                    </div>

                </div>
            @endforeach


        </div>
    </div>
</div>

<!-- End Offer Car -->


<!-- Google Ad Section -->
<div class="ads_card">
    <div class="container">

    <div class="hero_slider">
    <div class="container">
        <div class="hero_card">
            <div class="owl-carousel hero_carousel {{ app()->getLocale() === 'ar' ? 'owl-rtl' : '' }} owl-loaded owl-drag">
                <div class="owl-stage-outer">
                    <div class="owl-stage"
                        style="transform: translate3d(4504px, 0px, 0px); transition: 0.25s; width: 7882px;">

                        @foreach($ads as $key => $slider)
                            <div class="owl-item {{ $key == 0 ? 'active' : '' }}" style="width: 1116px; margin-left: 10px;">
                                
                                   
                                    <div class="hero_imagess" id="bannerr-img">
                                        <img src="{{ optimized_upload_url('ad_image/' . $slider->image, 'large') }}"
                                             alt="Advertisement"
                                             loading="lazy"
                                             decoding="async">
                                    </div>

                                @endforeach
                            </div>
                        </div>
                        <div class="owl-nav disabled">
                            <button type="button" role="presentation" class="owl-prev"><span
                                    aria-label="Previous"></span></button>
                            <button type="button" role="presentation" class="owl-next"><span
                                    aria-label="Next"></span></button>
                        </div>
                        <!-- <div class="owl-dots">
                    @foreach($sliders as $key => $slider)
                        <button role="button" class="owl-dot {{ $key == 0 ? 'active' : '' }}"><span></span></button>
                    @endforeach
                </div> -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- End Google Ad Section -->


<!-- About Section -->
<div class="about_card">
    <div class="container">
        <div class="about_card_inner">
            <div class="card_item">
                <div class="ab_card_icon">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M35.2344 21.25H30.2344C29.5713 21.25 28.9354 21.5134 28.4666 21.9823C27.9978 22.4511 27.7344 23.087 27.7344 23.75V30C27.7344 30.6631 27.9978 31.299 28.4666 31.7678C28.9354 32.2366 29.5713 32.5 30.2344 32.5H32.7344C33.3974 32.5 34.0333 32.2366 34.5021 31.7678C34.971 31.299 35.2344 30.6631 35.2344 30V21.25ZM35.2344 21.25C35.2344 19.2696 34.8424 17.3088 34.0807 15.4808C33.3191 13.6527 32.203 11.9935 30.7969 10.599C29.3907 9.20447 27.7224 8.10219 25.888 7.35576C24.0537 6.60933 22.0897 6.23353 20.1094 6.25003C18.1304 6.2356 16.1681 6.61294 14.3355 7.36029C12.503 8.10765 10.8365 9.21026 9.432 10.6046C8.02751 11.9989 6.91283 13.6574 6.15218 15.4844C5.39153 17.3115 4.99995 19.271 5 21.25V30C5 30.6631 5.26339 31.299 5.73223 31.7678C6.20107 32.2366 6.83696 32.5 7.5 32.5H10C10.663 32.5 11.2989 32.2366 11.7678 31.7678C12.2366 31.299 12.5 30.6631 12.5 30V23.75C12.5 23.087 12.2366 22.4511 11.7678 21.9823C11.2989 21.5134 10.663 21.25 10 21.25H5"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="feature_text">
                    <h4>{{ __('shop.support_247') }}</h4>
                    <p>{{ __('shop.support_call') }}</p>
                    <p><a href="https://wa.me/972585332645" target="_blank" rel="noopener">00972585332645</a></p>
                    <p><a href="https://wa.me/972524012039" target="_blank" rel="noopener">00972524012039</a></p>
                </div>
            </div>

            <div class="card_item">
                <div class="ab_card_icon">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M35 8.75H5C4.30964 8.75 3.75 9.30964 3.75 10V30C3.75 30.6904 4.30964 31.25 5 31.25H35C35.6904 31.25 36.25 30.6904 36.25 30V10C36.25 9.30964 35.6904 8.75 35 8.75Z"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M26.25 26.25H31.25" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M18.75 26.25H21.25" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M3.75 15.1406H36.25" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>

                </div>
                <div class="feature_text">
                    <h4>{{ __('shop.safe_payment') }}</h4>
                    <p>{{ __('shop.money_safe') }}</p>
                    @if(__('shop.pay_visa_cash') !== '')
                    <p>{{ __('shop.pay_visa_cash') }}</p>
                    @endif
                </div>
            </div>

            <div class="card_item">
                <div class="ab_card_icon">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M8.75 8.75V17.3594C8.75 23.5625 13.7187 28.7031 19.9219 28.75C21.4058 28.7603 22.8771 28.4769 24.2511 27.9162C25.625 27.3554 26.8744 26.5284 27.9274 25.4827C28.9803 24.437 29.816 23.1933 30.3862 21.8233C30.9565 20.4533 31.25 18.984 31.25 17.5V8.75C31.25 8.41848 31.1183 8.10054 30.8839 7.86612C30.6495 7.6317 30.3315 7.5 30 7.5H10C9.66848 7.5 9.35054 7.6317 9.11612 7.86612C8.8817 8.10054 8.75 8.41848 8.75 8.75Z"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M15 35H25" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path d="M20 28.75V35" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                        <path
                            d="M30.9688 20H32.5C33.8261 20 35.0979 19.4732 36.0355 18.5355C36.9732 17.5979 37.5 16.3261 37.5 15V12.5C37.5 12.1685 37.3683 11.8505 37.1339 11.6161C36.8995 11.3817 36.5815 11.25 36.25 11.25H31.25"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path
                            d="M9.0625 20H7.48438C6.15829 20 4.88652 19.4732 3.94884 18.5355C3.01116 17.5979 2.48438 16.3261 2.48438 15V12.5C2.48438 12.1685 2.61607 11.8505 2.85049 11.6161C3.08491 11.3817 3.40285 11.25 3.73438 11.25H8.73438"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>

                </div>
                <div class="feature_text">
                    <h4>{{ __('shop.refund_24') }}</h4>
                    <p>{{ __('shop.refund_guarantee') }}</p>
                    @if(__('shop.refund_quality') !== '')
                    <p>{{ __('shop.refund_quality') }}</p>
                    @endif
                </div>
            </div>

            <div class="card_item">
                <div class="ab_card_icon">
                    <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M35 27.7031V12.2968C34.9988 12.0743 34.939 11.856 34.8265 11.664C34.714 11.4719 34.5529 11.313 34.3594 11.2031L20.6094 3.4687C20.4241 3.36173 20.2139 3.30542 20 3.30542C19.7861 3.30542 19.5759 3.36173 19.3906 3.4687L5.64062 11.2031C5.44711 11.313 5.28599 11.4719 5.17352 11.664C5.06105 11.856 5.0012 12.0743 5 12.2968V27.7031C5.0012 27.9256 5.06105 28.1439 5.17352 28.3359C5.28599 28.528 5.44711 28.6869 5.64062 28.7968L19.3906 36.5312C19.5759 36.6382 19.7861 36.6945 20 36.6945C20.2139 36.6945 20.4241 36.6382 20.6094 36.5312L34.3594 28.7968C34.5529 28.6869 34.714 28.528 34.8265 28.3359C34.939 28.1439 34.9988 27.9256 35 27.7031V27.7031Z"
                            stroke="#191C1F" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M27.6562 23.8281V15.7031L12.5 7.34375" stroke="#191C1F" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M34.8281 11.6562L20.1406 20L5.17188 11.6562" stroke="#191C1F" stroke-width="1.5"
                            stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M20.1406 20L20 36.6875" stroke="#191C1F" stroke-width="1.5" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>

                </div>
                <div class="feature_text">
                    <h4>{{ __('shop.fast_delivery') }}</h4>
                    <p>{{ __('shop.delivery_24') }}</p>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

<!-- Brand Navigation Script -->
<script>
$(document).ready(function() {
    // Brand navigation data (category image_url points at optimized thumbs when available)
    @php
        $brandsNavPayload = $brands->map(function ($brand) {
            $data = $brand->toArray();
            if (!empty($data['categories'])) {
                foreach ($data['categories'] as &$category) {
                    if (!empty($category['image'])) {
                        $category['image_url'] = optimized_upload_url('Category/' . $category['image'], 'thumb');
                    }
                }
                unset($category);
            }
            return $data;
        })->values();
    @endphp
    const brandsData = @json($brandsNavPayload);

    function categoryThumbHtml(category) {
        const src = category.image_url || null;
        if (src) {
            return `<div class="category_thumb category_thumb--photo">
                <img src="${src}" alt="" loading="lazy" decoding="async">
            </div>`;
        }
        return `<div class="category_thumb category_thumb--fallback">
            <i class="fas fa-layer-group"></i>
        </div>`;
    }
    
    // Show categories when brand bubble is clicked
    $('.brand_bubble').click(function() {
        const brandId = $(this).data('brand-id');
        const brandName = $(this).data('brand-name');
        const brand = brandsData.find(b => b.id == brandId);
        
        if (brand && brand.categories && brand.categories.length > 0) {
            showCategories(brand, brandName);
        } else {
            // If no categories, go directly to products page
            window.location.href = "{{route('products')}}?brands[]=" + brandId;
        }
    });
    
    // Back to brands button
    $('#backToBrands').click(function() {
        $('#categoriesGrid').hide();
        $('#subcategoriesGrid').hide();
        $('#brandsGrid').show();
    });
    
    // Back to categories button
    $('#backToCategories').click(function() {
        $('#subcategoriesGrid').hide();
        $('#categoriesGrid').show();
    });
    
    function showCategories(brand, brandName) {
        $('#selectedBrandName').text('فئات ' + brandName);
        $('#categoriesContainer').empty();
        
        brand.categories.forEach(function(category) {
            const categoryHtml = `
                <div class="category_bubble" data-category-id="${category.id}" data-brand-id="${brand.id}" data-category-name="${category.name}">
                    <div class="bubble_content">
                        ${categoryThumbHtml(category)}
                        <div class="category_info">
                            <h4>${category.name}</h4>
                            <span class="category_count">${category.subcategories ? category.subcategories.length : 0} فئة فرعية</span>
                        </div>
                    </div>
                </div>
            `;
            $('#categoriesContainer').append(categoryHtml);
        });
        
        // Add event listeners to category bubbles
        $('.category_bubble').click(function() {
            const categoryId = $(this).data('category-id');
            const brandId = $(this).data('brand-id');
            const categoryName = $(this).data('category-name');
            const category = brand.categories.find(c => c.id == categoryId);
            
            if (category && category.subcategories && category.subcategories.length > 0) {
                showSubcategories(category, categoryName, brandId);
            } else {
                // If no subcategories, go to products page
                window.location.href = "{{route('products')}}?brands[]=" + brandId + "&categories[]=" + categoryId;
            }
        });
        
        $('#brandsGrid').hide();
        $('#categoriesGrid').show();
        // Scroll to categoriesGrid on mobile only
        if (window.innerWidth <= 767) {
            setTimeout(function() {
                const catGrid = document.getElementById('categoriesGrid');
                if (catGrid) {
                    catGrid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 200); // slight delay to ensure visibility
        }
    }
    
    function showSubcategories(category, categoryName, brandId) {
        $('#selectedCategoryName').text('فئات فرعية لـ ' + categoryName);
        $('#subcategoriesContainer').empty();
        
        category.subcategories.forEach(function(subcategory) {
            const subcategoryHtml = `
                <div class="subcategory_bubble" data-subcategory-id="${subcategory.id}" data-category-id="${category.id}" data-brand-id="${brandId}">
                    <div class="bubble_content">
                        <div class="subcategory_icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <div class="subcategory_info">
                            <h4>${subcategory.name}</h4>
                            <span class="subcategory_link">عرض المنتجات</span>
                        </div>
                        <div class="bubble_arrow">
                            <i class="fas fa-chevron-left"></i>
                        </div>
                    </div>
                </div>
            `;
            $('#subcategoriesContainer').append(subcategoryHtml);
        });
        
        // Add event listeners to subcategory bubbles
        $('.subcategory_bubble').click(function() {
            const subcategoryId = $(this).data('subcategory-id');
            const categoryId = $(this).data('category-id');
            const brandId = $(this).data('brand-id');
            
            // Go to products page with all filters
            window.location.href = "{{route('products')}}?brands[]=" + brandId + "&categories[]=" + categoryId + "&subcategories[]=" + subcategoryId;
        });
        
        $('#categoriesGrid').hide();
        $('#subcategoriesGrid').show();
    }
});
</script>

<!-- End About Section -->

<script>
    $(document).ready(function () {
        if ($(".hero_carousel").hasClass("owl-loaded")) {
            $(".hero_carousel").trigger("destroy.owl.carousel");
        }
        $(".hero_carousel").owlCarousel({
            loop: true,
            margin: 10,
            nav: true,
            dots: true,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            rtl: @json(app()->getLocale() === 'ar'),
            autoHeight: true,
            responsive: {
                0: { items: 1 },
                768: { items: 1 },
                1200: { items: 1 }
            }
        });
        $(".hero_slider .hero_carousel .item img").on("load", function () {
            $(".hero_carousel").trigger("refresh.owl.carousel");
        });
    });
</script>

<script src="{{ asset('stc_css/js/pressure-wash-sweep.js') }}?v={{ @filemtime(public_path('stc_css/js/pressure-wash-sweep.js')) ?: time() }}" defer></script>

<!-- Footer -->

@endsection