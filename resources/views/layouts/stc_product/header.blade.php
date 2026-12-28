@php
    $siteLocale = app()->getLocale() === 'en' ? 'en' : 'ar';
    $isShaarCoAndroidApp = shaarco_is_android_app();
@endphp
<!doctype html>
<html lang="{{ $siteLocale }}" dir="{{ $siteLocale === 'ar' ? 'rtl' : 'ltr' }}"@if($isShaarCoAndroidApp) class="shaarco-android-app"@endif>

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- owl-carousel -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="{{asset('stc_css/images/shaarco-logo.png')}}?v={{ filemtime(public_path('stc_css/images/shaarco-logo.png')) }}">


    <!-- Storefront fonts: Roboto (Latin) + IBM Plex Sans Arabic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- font-awesome (icon font — do not override with page text fonts) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel='stylesheet' href='https://sachinchoolur.github.io/lightslider/dist/css/lightslider.css'>
    <link rel='stylesheet' href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.13/css/intlTelInput.css">
    <!-- Toastr CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css">
    <!-- custome-css -->
    <link rel="stylesheet" href="{{ asset('stc_css/style.css') }}?v={{ @filemtime(public_path('stc_css/style.css')) ?: time() }}" />
    <link rel="stylesheet" href="{{ asset('stc_css/water-effects.css') }}?v={{ @filemtime(public_path('stc_css/water-effects.css')) ?: time() }}" />
    <link rel="stylesheet" href="{{ asset('stc_css/live-search.css') }}?v={{ @filemtime(public_path('stc_css/live-search.css')) ?: time() }}" />
    <link rel="stylesheet" href="{{ asset('stc_css/app-store-badges.css') }}?v={{ @filemtime(public_path('stc_css/app-store-badges.css')) ?: time() }}" />

    <title>@yield('title', __('shop.home'))</title>
    @stack('head')
    <style>
        .cart {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            flex-shrink: 0;
        }

        .user_login {
            position: relative;
            display: inline-block;
            max-width: min(280px, 32vw);
            min-width: 0;
            flex-shrink: 1;
        }

        .login_user_name {
            font-size: 16px;
            text-transform: capitalize;
            display: inline-block;
            max-width: min(280px, 32vw);
            width: auto !important;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
            line-height: 1.4;
        }

        .dropdown_menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background-color: #fff;
            border: 1px solid #ddd;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            min-width: 100px;
            border-radius: 8px;
        }

        .dropdown_menu ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .dropdown_menu ul li {
            padding: 10px;
            border-bottom: 1px solid #f0f0f0;
        }

        .dropdown_menu ul li a {
            text-decoration: none;
            color: #333;
            display: block;
            transition: all 0.3s ease;
        }

        .dropdown_menu ul li a:hover {
            background-color: #f8f8f8;
            color: #3887CD;
        }

        .user_login:hover .dropdown_menu {
            display: block;
        }

        /* New Navigation Styles */
        .navbar-nav {
            gap: 1rem;
        }

        .nav-link {
            color: #333 !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 6px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover {
            color: #3887CD !important;
            background-color: rgba(56, 135, 205, 0.1);
        }

        .nav-link i {
            font-size: 1.1rem;
        }

        .dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: transparent !important;
            border: none !important;
            padding: 0.5rem 1rem !important;
            border-radius: 6px !important;
            transition: all 0.3s ease;
            color: #333 !important;
        }

        .dropdown-toggle:hover {
            background-color: rgba(56, 135, 205, 0.1) !important;
            color: #3887CD !important;
        }

        .dropdown-toggle::after {
            position: static;
            margin: 0 0 0 0.35rem;
            transform: none;
        }

        .dropdown-menu {
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border: 1px solid #eee;
            padding: 0.5rem;
        }

        .dropdown-item {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background-color: rgba(56, 135, 205, 0.1);
            color: #3887CD;
        }

        .dropdown-item.active {
            background-color: #3887CD;
            color: white;
        }

        /* Specific styles for mobile menu when open */
        .navbar-collapse.show .nav-link,
        .navbar-collapse.show .dropdown-toggle {
            color: white !important;
        }

        /* Mobile user icon visibility */
        @media (max-width: 991px) {
            /* Hide original cart and user login on mobile */
            .cart {
                display: none !important;
            }
        }
        
        /* Mobile Navigation Bar */
        .mobile-nav-bar {
            display: none;
            background-color: #3887CD;
            padding: 10px 0;
            position: relative;
            z-index: 50;
        }
        
        @media (max-width: 991px) {
            .mobile-nav-bar {
                display: block !important;
            }
            
            /* Ensure mobile menu appears above mobile nav bar */
            .navbar-collapse {
                z-index: 9999 !important;
                margin-top: 15px !important;
                background: linear-gradient(135deg, #3887CD 0%, #2c6bb3 100%) !important;
                border-radius: 0 0 12px 12px !important;
                box-shadow: 0 4px 20px rgba(56, 135, 205, 0.3) !important;
            }
            
            .bottom-nav {
                position: relative;
                z-index: 1000;
            }
        }
        
        .mobile-nav-content {
            display: flex;
            justify-content: center;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
            gap: 30px;
        }
        
        .mobile-nav-left {
            display: flex;
            align-items: center;
        }
        
        .mobile-nav-right {
            display: flex;
            align-items: center;
        }
        
        .mobile-cart-icon,
        .mobile-user-icon {
            position: relative;
            padding: 8px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .mobile-cart-icon:hover,
        .mobile-user-icon:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .mobile-cart-icon img,
        .mobile-user-icon img {
            width: 24px;
            height: 24px;
            filter: brightness(0) invert(1);
        }
        
        .mobile-user-dropdown {
            position: relative;
        }
        
        .mobile-user-name {
            color: white;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            padding: 8px 12px;
            max-width: min(200px, 50vw);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .mobile-user-name:hover {
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .mobile-user-name i {
            margin-left: 8px;
        }

        .btn-add-to-cart {
            position: relative;
            overflow: hidden;
            transition: transform 0.2s ease, background-color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
        }

        .btn-add-to-cart.is-adding {
            transform: scale(0.97);
            opacity: 0.88;
            pointer-events: none;
        }

        .btn-add-to-cart.is-added {
            background-color: #198754 !important;
            border-color: #198754 !important;
            transform: scale(1.02);
            box-shadow: 0 6px 18px rgba(25, 135, 84, 0.35);
        }

        @keyframes addToCartPulse {
            0% { box-shadow: 0 0 0 0 rgba(27, 99, 146, 0.45); }
            70% { box-shadow: 0 0 0 10px rgba(27, 99, 146, 0); }
            100% { box-shadow: 0 0 0 0 rgba(27, 99, 146, 0); }
        }

        .btn-add-to-cart.is-pulse {
            animation: addToCartPulse 0.55s ease-out;
        }

        @keyframes cartBadgePop {
            0%, 100% { transform: scale(1); }
            40% { transform: scale(1.35); }
            70% { transform: scale(0.92); }
        }

        .cart-count.cart-badge-pop {
            animation: cartBadgePop 0.5s ease;
        }

        .cart-count {
            position: absolute;
            top: -6px;
            right: -6px;
            min-width: 20px;
            height: 20px;
            padding: 0 4px;
            display: none;
            align-items: center;
            justify-content: center;
            background-color: #ffffff;
            color: #0a2d45;
            border: 2px solid #ffffff;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
            z-index: 2;
        }

        .cart-count.is-visible {
            display: flex;
        }

        .mobile-cart-icon .cart-count {
            top: -8px;
            right: -8px;
        }
    </style>
</head>

<body>

    <!-- top-nav-bar -->
    <!-- social-links -->


    <header>
        <div class="container">
            <div class="top-nav d-flex justify-content-between align-items-center">
                <div class="text">
                    <h6>{{ __('shop.welcome') }}</h6>
                </div>
                <div class="top-nav-tools d-flex align-items-center">
                <div class="lang-switch" aria-label="Language">
                    <a href="{{ route('language.switch', 'en') }}" class="{{ $siteLocale === 'en' ? 'is-active' : '' }}" @if($siteLocale === 'en') aria-current="true" @endif>EN</a>
                    <a href="{{ route('language.switch', 'ar') }}" class="{{ $siteLocale === 'ar' ? 'is-active' : '' }}" @if($siteLocale === 'ar') aria-current="true" @endif>AR</a>
                </div>
                <div class="social-icons d-flex">
                    <p>{{ __('shop.follow_us') }}</p>
                    <ul class="d-flex list-unstyled">
                        <li><a href="{{ company_setting()->facebook }}" target="_blank"><img
                                    src="{{asset('stc_css/images/Facebook.svg')}}" alt="Facebook"></a></li>
                        <li><a href="{{ company_setting()->instagram }}" target="_blank"><img
                                    src="{{asset('stc_css/images/Instagram.svg')}}" alt="Instagram"></a></li>
                        <li><a href="{{ company_setting()->twitter }}" target="_blank"><img
                                    src="{{asset('stc_css/images/tiktok.svg')}}" alt="TikTok" style="width: 17px;"></a>
                        </li>
                        <li><a href="{{ company_setting()->linkedin }}" target="_blank"><img
                                    src="{{asset('stc_css/images/Youtube.svg')}}" alt="Youtube"></a></li>
                    </ul>

                </div>
                </div>
            </div>
        </div>

        <div class="card_brand">
            <div class="container">
                <div class="Cart-part d-flex justify-content-between align-items-center">
                    <div class="logo">
                        <a href="{{route('index')}}">
                            <img src="{{asset('stc_css/images/shaarco-logo.png')}}?v={{ filemtime(public_path('stc_css/images/shaarco-logo.png')) }}" alt="ShaarCo">
                        </a>
                    </div>

                    <div class="search-bar d-flex">
                        <form style="width: 100% !important;">
                            <div class="input_search d-flex">
                                <span class="search-button"><i class="fas fa-search"></i></span>
                                <input type="text" name="query" id="search" class="form-control"
                                    value="{{ request('query') }}" placeholder="{{ __('shop.search') }}">
                            </div>
                        </form>
                        <div class="dropdown">
                           
                            <div id="product-container"></div>



                        </div>
                    </div>

                    <!-- <div class="cart">
                        <a class="cart_icon" href="{{route('cart-page')}}"><img src="{{asset('stc_css/images/ShoppingCartSimple.svg')}}"
                                alt="Cart"></a>
                        <a class="user_login" href="#"><img src="{{asset('stc_css/images/User.svg')}}" alt="User"></a>
                    </div> -->
                    <div class="cart">
                        <a class="cart_icon" href="{{ route('cart-page') }}" style="position: relative;">
                            <img src="{{ asset('stc_css/images/ShoppingCartSimple.svg') }}" alt="{{ __('shop.cart') }}"
                                style="width: 30px; height: 30px;">
                            @php
                                $totalItems = App\Helpers\CartHelper::getTotalItems();
                            @endphp
                            @if ($totalItems > 0)
                                <span id="desktop-cart-count" class="cart-count is-visible">{{ $totalItems }}</span>
                            @else
                                <span id="desktop-cart-count" class="cart-count"></span>
                            @endif
                        </a>



                        @if(Auth::guard('local')->check())
                            <div class="user_login">
                                <div class="login_user_name" title="{{ Auth::guard('local')->user()->first_name }}">

                                    <i class="fa-solid fa-caret-right fa-rotate-by"
                                        style="--fa-rotate-angle: 90deg;"></i>&nbsp;&nbsp;{{ Auth::guard('local')->user()->first_name }}
                                </div>

                                <div class="dropdown_menu">
                                    <ul>
                                        <li><a href="{{ route('profile') }}">{{ __('shop.my_profile') }}</a></li>
                                        <li><a href="{{ route('log_out') }}">{{ __('shop.logout') }}</a></li>
                                    </ul>
                                </div>
                            </div>
                        @else
                            <div class="user_login">
                                <a href="{{ route('sign_in') }}"><img src="{{asset('stc_css/images/User.svg')}}"
                                        alt="{{ __('shop.user') }}"></a>

                            </div>
                        @endif


                    </div>



                </div>
            </div>
        </div>

        <!-- Bottom navigation bar -->
        <div class="bottom-nav">
            <div class="container d-flex justify-content-center">
                <nav class="navbar navbar-expand-lg">
                    <div class="container">
                        {{-- The 'جميع العلامات التجارية' dropdown button has been moved into the navbar-collapse for mobile --}}
                        

                        
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                            data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false"
                            aria-label="{{ __('shop.open_menu') }}">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarNav">
                            <ul class="navbar-nav">
                                <li class="nav-item">
                                    <div class="dropdown">
                                        <button class="nav-link dropdown-toggle" type="button" id="categoryDropdown"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fas fa-table-cells-large"></i>
                                            {{ $brands->firstWhere('id', request('id'))?->name ?? __('shop.all_brands') }}
                                        </button>
                                        <ul class="dropdown-menu" aria-labelledby="categoryDropdown">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('products') }}">
                                                    {{ __('shop.all_brands') }}
                                                </a>
                                            </li>
                                            @foreach ($brands as $brand)
                                                <li>
                                                    <a class="dropdown-item {{ request('id') == $brand->id ? 'active' : '' }}"
                                                       href="{{ route('getproducts', ['id' => $brand->id]) }}">
                                                        {{ $brand->name }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{route('products')}}">
                                        <i class="fas fa-box-open"></i>
                                        {{ __('shop.products') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('nozzle.finder') }}">
                                        <i class="fas fa-crosshairs"></i>
                                        {{ __('shop.nozzle_finder_nav') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{route('about-us')}}">
                                        <i class="fas fa-building"></i>
                                        {{ __('shop.about') }}
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="{{route('contact_us')}}">
                                        <i class="fas fa-headset"></i>
                                        {{ __('shop.support') }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Bar -->
    <div class="mobile-nav-bar">
        <div class="mobile-nav-content">
            <div class="mobile-nav-left">
                <!-- Mobile Cart Icon -->
                <a href="{{ route('cart-page') }}" class="mobile-cart-icon">
                    <div style="position: relative;">
                        <img src="{{ asset('stc_css/images/ShoppingCartSimple.svg') }}" alt="{{ __('shop.cart') }}">
                        @php
                            $totalItems = App\Helpers\CartHelper::getTotalItems();
                        @endphp
                        @if ($totalItems > 0)
                            <span id="mobile-cart-count" class="cart-count is-visible">{{ $totalItems }}</span>
                        @else
                            <span id="mobile-cart-count" class="cart-count"></span>
                        @endif
                    </div>
                </a>
            </div>
            
            <div class="mobile-nav-right">
                <!-- Mobile User Section -->
                @if(Auth::guard('local')->check())
                    <div class="mobile-user-dropdown">
                        <div class="mobile-user-name" onclick="toggleMobileUserMenu()" title="{{ Auth::guard('local')->user()->first_name }}">
                            <i class="fas fa-user"></i>
                            {{ Auth::guard('local')->user()->first_name }}
                            <i class="fas fa-chevron-down" style="margin-left: 5px; font-size: 12px;"></i>
                        </div>
                        <div id="mobile-user-menu" style="display: none; position: absolute; top: 100%; right: 0; background: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1); border-radius: 8px; min-width: 150px; z-index: 1000; margin-top: 5px;">
                            <a href="{{ route('profile') }}" style="display: block; padding: 10px 15px; color: #333; text-decoration: none; border-bottom: 1px solid #eee;">
                                <i class="fas fa-user-circle" style="margin-right: 8px;"></i>{{ __('shop.my_profile') }}
                            </a>
                            <a href="{{ route('log_out') }}" style="display: block; padding: 10px 15px; color: #333; text-decoration: none;">
                                <i class="fas fa-sign-out-alt" style="margin-right: 8px;"></i>{{ __('shop.logout') }}
                            </a>
                        </div>
                    </div>
                @else
                    <a href="{{ route('sign_in') }}" class="mobile-user-icon">
                        <img src="{{ asset('stc_css/images/User.svg') }}" alt="{{ __('shop.user') }}">
                    </a>
                @endif
            </div>
        </div>
    </div>

    @yield('content')
    @include('layouts.stc_product.footer')
    @include('layouts.stc_product.partials.mobile-install-banner')





    <!-- jQuery -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <!-- Toastr JS -->
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
    <!-- Bootstrap JS (Optional, if used elsewhere) -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.min.js"></script>

    <!-- Owl Carousel JS -->
    <!-- <script src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js')}}"></script> -->
    <!-- Owl Carousel JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
    <script src='https://sachinchoolur.github.io/lightslider/dist/js/lightslider.js'></script>

    <script src='https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.13/js/intlTelInput-jquery.min.js'></script>


    @stack('script')

    @if(session('order_placed'))
    <script>
        $(function () {
            toastr.success(@json(session('order_placed')), '', {
                timeOut: 6000,
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-center'
            });
        });
    </script>
    @endif

    <script>
        $(document).ready(function () {
            $(".hero_carousel").owlCarousel({
                loop: true,
                margin: 10,
                dots: true,
                autoplay: true,
                autoplayTimeout: 5000000,
                rtl: @json($siteLocale === 'ar'),
                autoHeight: true,
                responsive: {
                    0: {
                        items: 1
                    }
                }
            });

            function refreshHeroCarousel() {
                $(".hero_carousel").trigger("refresh.owl.carousel");
            }

            $(".hero_slider .hero_carousel .item img").on("load", refreshHeroCarousel);
            $(window).on("resize", refreshHeroCarousel);
            $('#search').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    // Live search handles Enter when a dropdown row is highlighted
                    // (stopImmediatePropagation). Otherwise keep the normal search fallback.
                    if (e.isDefaultPrevented && e.isDefaultPrevented()) {
                        return;
                    }
                    e.preventDefault();

                    var query = $(this).val();
                    searchProduct(query);
                }
            });

            // Adding click event for the search button
            $('.search-button').on('click', function () {
                var query = $('#search').val();
                searchProduct(query);
            });

            // Function to perform the search
            function searchProduct(query) {
                query = (query || '').toString().trim();
                if (!query) {
                    return;
                }
                // Same destination as live-search "View all" / unselected Enter fallback.
                window.location.href = '/product-list?query=' + encodeURIComponent(query);
            }
            window.shaarcoSearchProduct = searchProduct;


        });
    </script>


    <script>

        function filterProductsByCategory(categoryName) {
            // Redirect to the products page with the category name as a query parameter
            window.location.href = `/products?category_name=${categoryName}`;
        }


        $(document).ready(function () {
            $(".brand_carousel").owlCarousel({
                autoWidth: true,
                loop: true,
                margin: 15,
                nav: true,
                dots: false,
                rtl: @json($siteLocale === 'ar'),
                navText: [
                    '<i class="custom-arrow left-arrow"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"/></svg></i>', // Custom left arrow
                    '<i class="custom-arrow right-arrow"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"/></svg></i>'  // Custom right arrow
                ],
            });
        });

    </script>

    <script>
        // Mobile user dropdown toggle
        function toggleMobileUserMenu() {
            const menu = document.getElementById('mobile-user-menu');
            if (menu.style.display === 'none' || menu.style.display === '') {
                menu.style.display = 'block';
            } else {
                menu.style.display = 'none';
            }
        }

        // Close mobile user menu when clicking outside
        document.addEventListener('click', function(event) {
            const userDropdown = document.querySelector('.mobile-user-dropdown');
            const menu = document.getElementById('mobile-user-menu');
            
            if (userDropdown && !userDropdown.contains(event.target)) {
                menu.style.display = 'none';
            }
        });

        // Close mobile navbar menu when scrolling
        window.addEventListener('scroll', function() {
            const navbarCollapse = document.getElementById('navbarNav');
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                // Try Bootstrap's collapse method first
                if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                    const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse) || new bootstrap.Collapse(navbarCollapse, { toggle: false });
                    bsCollapse.hide();
                } else {
                    // Fallback: manually remove show class and update aria attributes
                    navbarCollapse.classList.remove('show');
                    navbarCollapse.setAttribute('aria-expanded', 'false');
                    const navbarToggler = document.querySelector('[data-bs-target="#navbarNav"]');
                    if (navbarToggler) {
                        navbarToggler.setAttribute('aria-expanded', 'false');
                        navbarToggler.classList.add('collapsed');
                    }
                }
            }
        }, { passive: true });
    </script>


    <script>
        $(document).ready(function () {

            $('.counter').each(function () {
                $(this).prop('Counter', 0).animate({
                    Counter: $(this).text()
                }, {
                    duration: 4000,
                    easing: 'swing',
                    step: function (now) {
                        $(this).text(Math.ceil(now));
                    }
                });
            });

        });
    </script>

    <script>
        window.ShaarcoCart = {
            defaultLabel: @json(__('shop.add_to_cart')),
            successLabel: @json(__('shop.added')),
            toastSuccess: @json(__('shop.cart_success')),
            toastError: @json(__('shop.cart_error')),

            refreshBadge: function () {
                $.get('{{ route('get.cart.count') }}', function (data) {
                    var count = parseInt(data.count, 10) || 0;
                    var $desktopCount = $('#desktop-cart-count');
                    var $mobileCount = $('#mobile-cart-count');

                    if (count > 0) {
                        $desktopCount.text(count).addClass('is-visible cart-badge-pop');
                        $mobileCount.text(count).addClass('is-visible cart-badge-pop');
                        setTimeout(function () {
                            $desktopCount.removeClass('cart-badge-pop');
                            $mobileCount.removeClass('cart-badge-pop');
                        }, 500);
                    } else {
                        $desktopCount.removeClass('is-visible cart-badge-pop');
                        $mobileCount.removeClass('is-visible cart-badge-pop');
                    }
                });
            },

            animateSuccess: function ($button) {
                var defaultText = $button.data('default-text') || this.defaultLabel;

                $button.removeClass('is-adding is-pulse')
                    .addClass('is-added')
                    .text(this.successLabel);

                setTimeout(function () {
                    $button.removeClass('is-added').text(defaultText);
                }, 1800);
            },

            animateError: function ($button) {
                var defaultText = $button.data('default-text') || this.defaultLabel;
                $button.removeClass('is-adding is-pulse is-added').text(defaultText);
            }
        };

        $(document).on('submit', '.add-to-cart-form', function (e) {
            e.preventDefault();

            var form = $(this);
            var productId = form.data('product-id');
            var quantity = form.find('input[name="qty"]').val() || 1;
            var $button = form.find('.btn-add-to-cart');

            if ($button.prop('disabled')) {
                return;
            }

            $button.prop('disabled', true).addClass('is-adding is-pulse');

            $.ajax({
                url: '/add_tocart/' + productId,
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    qty: quantity,
                    selected_colors: form.find('#selectedColorsInput').val() || ''
                },
                success: function () {
                    toastr.success(ShaarcoCart.toastSuccess, '', {
                        timeOut: 1800,
                        closeButton: false,
                        progressBar: false
                    });
                    ShaarcoCart.animateSuccess($button);
                    ShaarcoCart.refreshBadge();
                },
                error: function () {
                    toastr.error(ShaarcoCart.toastError, '', {
                        timeOut: 2000,
                        closeButton: false,
                        progressBar: false
                    });
                    ShaarcoCart.animateError($button);
                },
                complete: function () {
                    $button.prop('disabled', false).removeClass('is-adding');
                }
            });
        });
    </script>

    <script src="{{ asset('stc_css/js/water-ripple.js') }}?v={{ @filemtime(public_path('stc_css/js/water-ripple.js')) ?: time() }}" defer></script>
    <script src="{{ asset('stc_css/js/app-store-badges.js') }}?v={{ @filemtime(public_path('stc_css/js/app-store-badges.js')) ?: time() }}" defer></script>
    <script>
        window.ShaarcoLiveSearch = {
            endpoint: @json(route('search.suggest')),
            resultsUrl: @json(url('/product-list')),
            locale: @json($siteLocale),
            labels: {
                viewAll: @json(__('shop.live_search_view_all')),
                noResults: @json(__('shop.live_search_no_results')),
                outOfStock: @json(__('shop.out_of_stock'))
            }
        };
    </script>
    <script src="{{ asset('stc_css/js/live-search.js') }}?v={{ @filemtime(public_path('stc_css/js/live-search.js')) ?: time() }}" defer></script>

</body>

</html>