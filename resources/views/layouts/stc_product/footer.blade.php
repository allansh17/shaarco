<footer>
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-sm-6 col-6">
                <div class="footer_links">
                    <h3>{{ __('shop.quick_links') }}</h3>
                    <ul>
                        <li><a href="{{ route('products') }}">{{ __('shop.products') }}</a></li>
                        <li><a href="{{ route('nozzle.finder') }}">{{ __('shop.nozzle_finder_nav') }}</a></li>
                        <!--  <li><a href="{{ route('index') }}">منتجات جديدة</a></li>
                        <li><a href="{{ route('index') }}">الأكثر مبيعا</a></li> -->
                        <li><a href="{{ route('contact_us') }}">{{ __('shop.contact') }}</a></li>
                        <li><a href="{{ route('about-us') }}">{{ __('shop.about') }}</a></li>
                        <li><a href="{{ route('privacy-policy') }}">{{ __('shop.privacy_policy') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-6">
                <div class="footer_links">

                    <h3>{{ __('shop.top_categories') }}</h3>
                   
                   
                    @foreach ($brands as $brand)
                        <ul>
                            <li>
                                <a href="{{ route('getproducts', ['id' => $brand->id]) }}">
                                      {{ $brand->name }}
                                </a>
                            </li>
                        </ul>
                    @endforeach

                </div>
            </div>

            <div class="col-lg-4 col-sm-12 col-12">
                <div class="footer_about">
                    <div class="logo_footer">
                        <a href="{{ route('index') }}">
                            <img src="{{ asset('stc_css/images/shaarco-logo.png') }}?v={{ filemtime(public_path('stc_css/images/shaarco-logo.png')) }}" alt="ShaarCo">
                        </a>
                    </div>
                    <p>{{ __('shop.support_label') }}</p>
                    <div class="phone_foot" style="    display: inline-flex;align-items: anchor-center;">
                        <i class="fa-brands fa-whatsapp" style="margin-left: 15px; color: #dde1de;"></i>
                        &nbsp;&nbsp;
                        <div>
                            <a href="https://wa.me/972585332645" target="_blank" rel="noopener">00972585332645</a>
                            <a href="https://wa.me/972524012039" target="_blank" rel="noopener">00972524012039</a>
                        </div>
                        
                    </div>
                    <p>{{ __('shop.address') }}</p>
                    <div class="phone_foot" style="    display: inline-flex;align-items: anchor-center;">
                        <i class="fa-solid fa-envelope" style="margin-left: 15px; color: #ddd;"></i>&nbsp;&nbsp;
                        <div>
                            <p style="display: flex; align-items: baseline;"><a href="mailto:allansh17@hotmail.com">allansh17@hotmail.com</a>&nbsp;&nbsp;- {{ __('shop.retail') }} </p>
                            <p style="display: flex; align-items: baseline;"><a href="mailto:magic-washer11@hotmail.com">magic-washer11@hotmail.com</a>&nbsp;&nbsp;- {{ __('shop.wholesale') }}</p>
                            <p style="display: flex; align-items: baseline;"><a href="mailto:stc@shaar.ps">stc@shaar.ps</a>&nbsp;&nbsp;- {{ __('shop.management') }}</p>
                        </div>    
                    </div>
                </div>
            </div>
        </div>
    </div>

    @unless(shaarco_is_android_app())
        @include('layouts.stc_product.partials.app-store-badges')
    @endunless

    <div class="footer_bottom">
        <p>{{ __('shop.credits') }}</p>

    </div>
</footer>
