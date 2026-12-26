@extends('layouts.stc_product.header')

@push('head')
<style>
    .cart-items-scroll {
        max-height: min(420px, 55vh);
        overflow-y: auto;
        overflow-x: auto;
        border: 1px solid #E4E7E9;
        border-radius: 0 0 6px 6px;
        -webkit-overflow-scrolling: touch;
    }
    .cart-items-scroll .cart-table {
        margin-bottom: 0;
    }
    .cart-items-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #F2F4F5;
        box-shadow: 0 1px 0 #E4E7E9;
    }
    .cart-product-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 160px;
    }
    .cart-product-thumb {
        width: 52px;
        height: 52px;
        object-fit: contain;
        flex-shrink: 0;
        border: 1px solid #E4E7E9;
        border-radius: 4px;
        background: #fff;
    }
    .cart-product-name {
        line-height: 1.35;
        word-break: break-word;
    }
    .guest-captcha-box {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .guest-captcha-box img {
        height: 50px;
        border: 1px solid #E4E7E9;
        border-radius: 4px;
        background: #fff;
    }
</style>
@endpush

@section('content')

<div class="breadcrumb_card">
    <div class="container">
        <nav style="--bs-breadcrumb-divider: url(&#34;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8'%3E%3Cpath d='M2.5 0L1 1.5 3.5 4 1 6.5 2.5 8l4-4-4-4z' fill='currentColor'/%3E%3C/svg%3E&#34;);"
            aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{route('index')}}"><svg width="20" height="20" viewBox="0 0 20 20"
                            fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M11.875 16.2498V12.4998C11.875 12.334 11.8092 12.1751 11.6919 12.0579C11.5747 11.9406 11.4158 11.8748 11.25 11.8748H8.75C8.58424 11.8748 8.42527 11.9406 8.30806 12.0579C8.19085 12.1751 8.125 12.334 8.125 12.4998V16.2498C8.125 16.4156 8.05915 16.5745 7.94194 16.6917C7.82473 16.809 7.66576 16.8748 7.5 16.8748H3.75C3.58424 16.8748 3.42527 16.809 3.30806 16.6917C3.19085 16.5745 3.125 16.4156 3.125 16.2498V9.02324C3.1264 8.93674 3.14509 8.8514 3.17998 8.77224C3.21486 8.69308 3.26523 8.6217 3.32812 8.5623L9.57812 2.88261C9.69334 2.77721 9.84384 2.71875 10 2.71875C10.1562 2.71875 10.3067 2.77721 10.4219 2.88261L16.6719 8.5623C16.7348 8.6217 16.7851 8.69308 16.82 8.77224C16.8549 8.8514 16.8736 8.93674 16.875 9.02324V16.2498C16.875 16.4156 16.8092 16.5745 16.6919 16.6917C16.5747 16.809 16.4158 16.8748 16.25 16.8748H12.5C12.3342 16.8748 12.1753 16.809 12.0581 16.6917C11.9408 16.5745 11.875 16.4156 11.875 16.2498Z"
                                stroke="#5F6C72" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        {{ __('shop.cart_home') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.cart_title') }}</li>
            </ol>
        </nav>
    </div>
</div>


<div class="cart_page">
    <div class="container">
        <div class="row">
            <div class="col-md-8">
                <div class="cart_list">
                    <h3>{{ __('shop.cart_title') }}</h3>
                    {{-- Cart list for logged-in customers and guests --}}
                    @if (!empty($cart))
                                <div class="cart-items-scroll">
                                <table class="cart-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('shop.cart_products') }}</th>
                                            <th>{{ __('shop.cart_price') }}</th>
                                            <th>{{ __('shop.cart_qty') }}</th>
                                            <th>{{ __('shop.cart_product_name') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        @foreach($cart as $item)
                                        {{-- @php
                                        print_r($item);die;
                                        @endphp --}}
                                                            @php
                                                                $unitPrice = isset($item['price_per_unit'])
                                                                    ? (float) $item['price_per_unit']
                                                                    : ((int) $item['quantity'] > 0
                                                                        ? ((float) $item['price'] / (int) $item['quantity'])
                                                                        : (float) $item['price']);
                                                            @endphp
                                                            <tr class="cart-item-row"
                                                                data-product-id="{{ $item['product_id'] }}"
                                                                data-qty="{{ $item['quantity'] }}"
                                                                data-unit-price="{{ $unitPrice }}"
                                                                data-line-total="{{ $item['price'] }}">
                                                                <td>
                                                                    <div class="list_c">
                                                                        <div class="remove">
                                                                            <a href="{{ route('remove_tocart', ['item_id' => $item['product_id']]) }}">
                                                                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                                                                    xmlns="http://www.w3.org/2000/svg">
                                                                                    <path
                                                                                        d="M12 21C16.9706 21 21 16.9706 21 12C21 7.02944 16.9706 3 12 3C7.02944 3 3 7.02944 3 12C3 16.9706 7.02944 21 12 21Z"
                                                                                        stroke="#929FA5" stroke-width="1.5" stroke-miterlimit="10">
                                                                                    </path>
                                                                                    <path d="M15 9L9 15" stroke="#929FA5" stroke-width="1.5"
                                                                                        stroke-linecap="round" stroke-linejoin="round"></path>
                                                                                    <path d="M15 15L9 9" stroke="#929FA5" stroke-width="1.5"
                                                                                        stroke-linecap="round" stroke-linejoin="round"></path>
                                                                                </svg>
                                                                            </a>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td class="js-line-total">₪ {{ number_format($item['price'], 2) }}</td>

                                                                <td>
                                                                    <div class="input-add d-flex" id="item-{{ $item['product_id'] }}">
                                                                        <span class="input-group-btn">
                                                                            <button type="button" class="btn btn-default btn-number" data-type="minus"
                                                                                data-field="qty-{{ $item['product_id'] }}">
                                                                                <span class="glyphicon glyphicon-minus">-</span>
                                                                            </button>
                                                                        </span>
                                                                        <input type="text" name="qty-{{ $item['product_id'] }}"
                                                                            class="form-control input-number" value="{{ $item['quantity'] }}" min="1"
                                                                            max="10">
                                                                        <span class="input-group-btn">
                                                                            <button type="button" class="btn btn-default btn-number" data-type="plus"
                                                                                data-field="qty-{{ $item['product_id'] }}" @if($item['quantity'] == 10)
                                                                                disabled @endif>
                                                                                <span class="glyphicon glyphicon-plus">+</span>
                                                                            </button>
                                                                        </span>
                                                                    </div>
                                                                </td>

                                                                <td>
                                                                    <div class="cart-product-cell">
                                                                        @if(!empty($item['product_image']))
                                                                            <img src="{{ asset('uploads/product/product_image/' . $item['product_image']) }}"
                                                                                alt="{{ $item['name'] }}"
                                                                                class="cart-product-thumb">
                                                                        @else
                                                                            <img src="{{ asset('stc_css/images/shaarco-logo.png') }}"
                                                                                alt=""
                                                                                class="cart-product-thumb">
                                                                        @endif
                                                                        <span class="cart-product-name">{{ $item['name'] }}</span>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                        @endforeach

                                    </tbody>
                                </table>
                                </div>
                    @else
                        <p>{{ __('shop.cart_empty') }}</p>
                    @endif
                    <div class="cunt_shoping">
                            <a href="{{route('products')}}">
                                <button type="button" class="btn btn-sho">{{ __('shop.back_to_store') }} <svg
                                        xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                                        width="24px" fill="#5f6368">
                                        <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"></path>
                                    </svg></button>
                            </a>
                        </div>
                </div>
            </div>

            @if(!empty($cart))
                <div class="col-md-4">
                    @if($totalSubTotal  > 0 || $totalAmount > 0)
                        <div class="cart_det">
                            <h3>{{ __('shop.cart_totals') }}</h3>
                            <div class="cart_amount">
                                <div class="cart_am">
                                    <p>{{ __('shop.cart_subtotal') }}</p>
                                    <h4 class="js-cart-subtotal" data-grand-total="{{ $totalSubTotal }}">₪ {{ number_format($totalSubTotal, 2) }}</h4>
                                </div>
                                <!-- <div class="cart_am">
                                    <p>شحن</p>
                                    <h4>₪ {{ number_format($shippingCost, 2) }}</h4>
                                </div> -->
                                {{-- <div class="cart_am">
                                    <p>ضريبة</p>
                                    <h4>₪ {{ number_format($tax, 2) }}</h4>
                                </div> --}}
                                <div class="cart_am total_am">
                                    <p>{{ __('shop.cart_total') }}</p>
                                    <h4 class="js-cart-grand-total" data-grand-total="{{ $totalAmount }}">₪ {{ number_format($totalAmount, 2) }}</h4>
                                </div>
                                {{-- <a href="{{ route('enquire_now') }}">
                                    <button type="button" class="btn btn-cart w-100">الاستفسار الان
                                        <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                                            width="24px" fill="#5f6368">
                                            <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"></path>
                                        </svg>
                                    </button>
                                </a> --}}
                                @if(Auth::guard('local')->check())
                                    <button type="button" class="btn btn-cart w-100" id="openInquiryModal" data-bs-toggle="modal" data-bs-target="#inquiryModal">
                                        {{ __('shop.inquire_now') }}
                                        <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                                            width="24px" fill="#5f6368">
                                            <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"></path>
                                        </svg>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-cart w-100" id="openGuestCheckoutModal" data-bs-toggle="modal" data-bs-target="#guestCheckoutModal">
                                        {{ __('shop.place_order') }}
                                        <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                                            width="24px" fill="#5f6368">
                                            <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"></path>
                                        </svg>
                                    </button>
                                @endif                                
                            </div>
                        </div>
                    @endif

                </div>
            @endif

            <div class="modal fade" id="inquiryModal" tabindex="-1" aria-labelledby="inquiryModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="inquiryModalLabel">{{ __('shop.inquiry') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="inquiryForm">
                                @csrf
                                <div class="mb-3">
                                    <label for="message" class="form-label">{{ __('shop.your_message') }}</label>
                                    <textarea class="form-control" name="message" id="message" rows="4" placeholder="{{ __('shop.inquiry_placeholder') }}"></textarea>
                                </div>
            
                                <!-- Dynamic Product List with hidden fields for product_id and qty -->
                                <div id="productList" style="display:none;"></div>
            
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">{{ __('shop.save') }}</button>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('shop.close') }}</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="guestCheckoutModal" tabindex="-1" aria-labelledby="guestCheckoutModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="guestCheckoutModalLabel">{{ __('shop.place_order') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="guestCheckoutForm">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="guest_first_name" class="form-label">{{ __('shop.first_name') }} *</label>
                                        <input type="text" class="form-control" name="guest_first_name" id="guest_first_name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="guest_last_name" class="form-label">{{ __('shop.last_name') }} *</label>
                                        <input type="text" class="form-control" name="guest_last_name" id="guest_last_name" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="guest_phone" class="form-label">{{ __('shop.phone') }} *</label>
                                        <input type="text" class="form-control" name="guest_phone" id="guest_phone" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="guest_email" class="form-label">{{ __('shop.email') }}</label>
                                        <input type="email" class="form-control" name="guest_email" id="guest_email">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="guest_location" class="form-label">{{ __('shop.location') }} *</label>
                                    <textarea class="form-control" name="guest_location" id="guest_location" rows="2" placeholder="{{ __('shop.location_placeholder') }}" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="guest_message" class="form-label">{{ __('shop.notes') }}</label>
                                    <textarea class="form-control" name="message" id="guest_message" rows="3" placeholder="{{ __('shop.notes_placeholder') }}"></textarea>
                                </div>
                                <div id="guestProductList" style="display:none;"></div>
                                <div class="mb-3">
                                    <label for="guest_captcha" class="form-label">{{ __('shop.security_code') }} *</label>
                                    <div class="guest-captcha-box mb-2">
                                        <img src="{{ route('guest.captcha') }}" id="guestCaptchaImage" alt="{{ __('shop.security_code') }}">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="refreshGuestCaptcha">↻ {{ __('shop.new_code') }}</button>
                                    </div>
                                    <input type="text" class="form-control" name="captcha" id="guest_captcha" required autocomplete="off" placeholder="{{ __('shop.captcha_placeholder') }}">
                                    <small class="text-muted">{{ __('shop.captcha_hint') }}</small>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">{{ __('shop.place_order') }}</button>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('shop.close') }}</button>
                        </div>
                    </div>
                </div>
            </div>
            



            <!-- Add cart items table and other logic as needed -->




        </div>
    </div>
</div>





@push('script')
<script>




        //plugin bootstrap minus and plus
        //http://jsfiddle.net/laelitenetwork/puJ6G/
        // $('.btn-number').click(function (e) {
        //     e.preventDefault();

        //     var fieldName = $(this).attr('data-field');
        //     var type = $(this).attr('data-type');
        //     var input = $("input[name='" + fieldName + "']");
        //     var currentVal = parseInt(input.val());
        //     var min = parseInt(input.attr('min'));
        //     var max = parseInt(input.attr('max'));

        //     if (!isNaN(currentVal)) {
        //         if (type == 'minus') {
        //             if (currentVal > min) {
        //                 input.val(currentVal - 1).change();
        //             }

        //             // Disable the minus button when the minimum value is reached
        //             if (currentVal - 1 <= min) {
        //                 $(this).attr('disabled', true);
        //             }
        //         } else if (type == 'plus') {
        //             if (currentVal < max) {
        //                 input.val(currentVal + 1).change();
        //             }

        //             // Disable the plus button when the maximum value is reached
        //             if (currentVal + 1 >= max) {
        //                 $(this).attr('disabled', true);
        //             }
        //         }
        //     } else {
        //         input.val(0);
        //     }

        //     // Enable/disable buttons based on current value for each item
        //     var itemId = $(this).closest('div').attr('id').replace('item-', '');
        //     var itemInput = $("input[name='qty-" + itemId + "']");
        //     var currentVal = parseInt(itemInput.val());

        //     if (currentVal <= min) {
        //         $('.btn-number[data-field="qty-' + itemId + '"][data-type="minus"]').attr('disabled', true);
        //     } else {
        //         $('.btn-number[data-field="qty-' + itemId + '"][data-type="minus"]').attr('disabled', false);
        //     }

        //     if (currentVal >= max) {
        //         $('.btn-number[data-field="qty-' + itemId + '"][data-type="plus"]').attr('disabled', true);
        //     } else {
        //         $('.btn-number[data-field="qty-' + itemId + '"][data-type="plus"]').attr('disabled', false);
        //     }
        // });

        // $('.input-number').focusin(function () {
        //     $(this).data('oldValue', $(this).val());
        // });
        // $('.input-number').change(function () {

        //     minValue = parseInt($(this).attr('min'));
        //     maxValue = parseInt($(this).attr('max'));
        //     valueCurrent = parseInt($(this).val());

        //     name = $(this).attr('name');
        //     if (valueCurrent >= minValue) {
        //         $(".btn-number[dat a-type='minus'][data-field='" + name + "']").removeAttr('disabled')
        //     } else {
        //         alert('Sorry, the minimum value was reached');
        //         $(this).val($(this).data('oldValue'));
        //     }
        //     if (valueCurrent <= maxValue) {
        //         $(".btn-number[data-type='plus'][data-field='" + name + "']").removeAttr('disabled')
        //     } else {
        //         alert('Sorry, the maximum value was reached');
        //         $(this).val($(this).data('oldValue'));
        //     }


        // });
        // $(".input-number").keydown(function (e) {
        //     // Allow: backspace, delete, tab, escape, enter and .
        //     if ($.inArray(e.keyCode, [46, 8, 9, 27, 13, 190]) !== -1 ||
        //         // Allow: Ctrl+A
        //         (e.keyCode == 65 && e.ctrlKey === true) ||
        //         // Allow: home, end, left, right
        //         (e.keyCode >= 35 && e.keyCode <= 39)) {
        //         // let it happen, don't do anything
        //         return;
        //     }
        //     // Ensure that it is a number and stop the keypress
        //     if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
        //         e.preventDefault();
        //     }
        // });

//         $('.btn-number').click(function (e) {
//     e.preventDefault();

//     var fieldName = $(this).attr('data-field');
//     var type = $(this).attr('data-type');
//     var input = $("input[name='" + fieldName + "']");
//     var currentVal = parseInt(input.val());
//     var min = parseInt(input.attr('min'));
//     var max = parseInt(input.attr('max'));

//     if (!isNaN(currentVal)) {
//         if (type === 'minus') {
//             if (currentVal > min) {
//                 input.val(currentVal - 1).change();
//             }
//         } else if (type === 'plus') {
//             if (currentVal < max) {
//                 input.val(currentVal + 1).change();
//             }
//         }
//     } else {
//         // input.val(min);
//     }

//     // **Update button state after value change**
//     updateButtonState(input, min, max);
// });

// // **Function to enable/disable buttons properly**
// function updateButtonState(input, min, max) {
//     var currentVal = parseInt(input.val());

//     // Minus button disable/enable
//     if (currentVal <= min) {
//         $(".btn-number[data-type='minus'][data-field='" + input.attr('name') + "']").attr('disabled', true);
//     } else {
//         $(".btn-number[data-type='minus'][data-field='" + input.attr('name') + "']").removeAttr('disabled');
//     }

//     // Plus button disable/enable
//     if (currentVal >= max) {
//         $(".btn-number[data-type='plus'][data-field='" + input.attr('name') + "']").attr('disabled', true);
//     } else {
//         $(".btn-number[data-type='plus'][data-field='" + input.attr('name') + "']").removeAttr('disabled');
//     }
// }

// // **Input change event to recheck button states**
// $('.input-number').change(function () {
//     var minValue = parseInt($(this).attr('min'));
//     var maxValue = parseInt($(this).attr('max'));
//     var valueCurrent = parseInt($(this).val());

//     // Validate input value
//     if (valueCurrent < minValue) {
//         alert('Sorry, the minimum value was reached');
//         $(this).val(minValue);
//     } else if (valueCurrent > maxValue) {
//         alert('Sorry, the maximum value was reached');
//         $(this).val(maxValue);
//     }

//     // Update button state
//     updateButtonState($(this), minValue, maxValue);
// });

// // **Prevent non-numeric values**
// $(".input-number").keydown(function (e) {
//     if ($.inArray(e.keyCode, [46, 8, 9, 27, 13, 190]) !== -1 ||
//         (e.keyCode == 65 && e.ctrlKey === true) ||
//         (e.keyCode >= 35 && e.keyCode <= 39)) {
//         return;
//     }
//     if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
//         e.preventDefault();
//     }
// });

    </script>
<script>
    function loadCartProductsInto(containerSelector) {
        $.ajax({
            url: '{{ route("get.cart.data") }}',
            method: 'GET',
            success: function(response) {
                if (response.length > 0) {
                    var productListHtml = '';
                    response.forEach(function(item) {
                        productListHtml += `
                            <input type="hidden" name="product_id[]" value="${item.product_id}">
                            <input type="hidden" name="qty[]" value="${item.qty}">
                        `;
                    });
                    $(containerSelector).html(productListHtml);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error fetching cart data:', error);
            }
        });
    }

    function refreshGuestCaptcha() {
        $('#guestCaptchaImage').attr('src', '{{ route('guest.captcha') }}?refresh=1&t=' + Date.now());
        $('#guest_captcha').val('');
    }

    $(document).ready(function() {
        $('#openInquiryModal').on('click', function() {
            loadCartProductsInto('#productList');
        });

        $('#openGuestCheckoutModal').on('click', function() {
            loadCartProductsInto('#guestProductList');
            refreshGuestCaptcha();
        });

        $('#refreshGuestCaptcha').on('click', function() {
            refreshGuestCaptcha();
        });

        $('#inquiryForm').on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: '{{ route("save.inquiry") }}',
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    window.location.href = response.redirect;
                },
                error: function(xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.error
                        ? xhr.responseJSON.error
                        : @json(__('shop.error_try_again'));
                    alert(message);
                }
            });
        });

        $('#guestCheckoutForm').on('submit', function(e) {
            e.preventDefault();

            if (!$('#guest_captcha').val().trim()) {
                alert(@json(__('shop.captcha_required')));
                return;
            }

            $.ajax({
                url: '{{ route("save.inquiry") }}',
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    window.location.href = response.redirect;
                },
                error: function(xhr) {
                    refreshGuestCaptcha();
                    var message = xhr.responseJSON && xhr.responseJSON.error
                        ? xhr.responseJSON.error
                        : @json(__('shop.error_try_again'));
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        message = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                    alert(message);
                }
            });
        });
    });
</script>

<form id="qty-update-fallback-form" action="{{ route('update.quantity') }}" method="POST" style="display:none;">
    @csrf
    <input type="hidden" name="product_id" value="">
    <input type="hidden" name="quantity" value="">
    @if(Auth::guard('local')->check())
        <input type="hidden" name="user_id" value="{{ Auth::guard('local')->id() }}">
    @endif
</form>

<script>
    $(document).ready(function () {
    var isLoggedIn = {{ Auth::guard('local')->check() ? 'true' : 'false' }};
    var userId = {{ Auth::guard('local')->check() ? Auth::guard('local')->id() : 'null' }};
    var csrfToken = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    var qtyUpdateUrl = @json(route('update.quantity'));
    var pendingQtyUpdates = {};

    $(".btn-number").click(function (e) {
        e.preventDefault();

        let button = $(this);
        if (button.prop('disabled')) {
            return;
        }

        let type = button.attr("data-type");
        let input = button.closest(".input-add").find("input");
        let productId = input.attr("name").split("-")[1];
        let currentValue = parseInt(input.val(), 10) || 0;
        let min = parseInt(input.attr('min'), 10) || 1;
        let max = parseInt(input.attr('max'), 10) || 10;
        let nextValue;

        if (type === "plus" && currentValue < max) {
            nextValue = currentValue + 1;
        } else if (type === "minus" && currentValue >= 1) {
            // Qty 1 → 0 removes the line without a full page reload.
            nextValue = currentValue - 1;
        } else {
            return;
        }

        input.val(nextValue > 0 ? nextValue : 1);
        updateButtonState(input, min, max);
        updateQty(productId, nextValue, input);
    });

    $(".input-number").change(function () {
        let input = $(this);
        let min = parseInt(input.attr('min'), 10) || 1;
        let max = parseInt(input.attr('max'), 10) || 10;
        let valueCurrent = parseInt(input.val(), 10);
        let productId = input.attr("name").split("-")[1];

        if (isNaN(valueCurrent) || valueCurrent < min) {
            alert("Minimum quantity reached");
            input.val(min);
            valueCurrent = min;
        } else if (valueCurrent > max) {
            alert("Maximum quantity reached");
            input.val(max);
            valueCurrent = max;
        }

        updateButtonState(input, min, max);
        updateQty(productId, valueCurrent, input);
    });

    function updateButtonState(input, min, max) {
        let currentVal = parseInt(input.val(), 10) || 0;
        // Minus stays enabled at 1 so a tap can remove the item (qty → 0).
        input.closest(".input-add").find(".btn-number[data-type='minus']").prop("disabled", currentVal < 1);
        input.closest(".input-add").find(".btn-number[data-type='plus']").prop("disabled", currentVal >= max);
    }

    function setRowBusy($row, busy) {
        $row.find('.btn-number, .input-number').prop('disabled', !!busy);
    }

    function formatMoney(amount) {
        var n = Number(amount);
        if (isNaN(n)) {
            n = 0;
        }
        return n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function updateCartBadge(count) {
        count = parseInt(count, 10) || 0;
        var $desktopCount = $('#desktop-cart-count');
        var $mobileCount = $('#mobile-cart-count');

        if (typeof window.ShaarcoCart !== 'undefined' && typeof window.ShaarcoCart.refreshBadge === 'function') {
            window.ShaarcoCart.refreshBadge();
            return;
        }

        if (count > 0) {
            $desktopCount.text(count).addClass('is-visible');
            $mobileCount.text(count).addClass('is-visible');
        } else {
            $desktopCount.removeClass('is-visible').text('');
            $mobileCount.removeClass('is-visible').text('');
        }
    }

    function syncModalQtyFields(productId, qty, removed) {
        ['#productList', '#guestProductList'].forEach(function (selector) {
            var $container = $(selector);
            if (!$container.length) {
                return;
            }
            $container.find('input[name="product_id[]"]').each(function (index) {
                if (String($(this).val()) !== String(productId)) {
                    return;
                }
                var $qtyInput = $container.find('input[name="qty[]"]').eq(index);
                if (removed) {
                    $(this).remove();
                    $qtyInput.remove();
                } else if ($qtyInput.length) {
                    $qtyInput.val(qty);
                }
            });
        });
    }

    function applyQtyResponse(productId, data, $input) {
        var $row = $('.cart-item-row[data-product-id="' + productId + '"]');
        var formattedGrand = data.grand_total_formatted || formatMoney(data.grand_total);
        var totalItems = data.total_items != null ? data.total_items : data.cart_count;

        $('.js-cart-subtotal, .js-cart-grand-total')
            .attr('data-grand-total', data.grand_total)
            .text('₪ ' + formattedGrand);

        updateCartBadge(totalItems);

        if (data.removed) {
            syncModalQtyFields(productId, 0, true);
            $row.fadeOut(150, function () {
                $(this).remove();
                if ($('.cart-item-row').length === 0) {
                    window.location.reload();
                }
            });
            return;
        }

        var qty = parseInt(data.qty, 10) || 0;
        var lineFormatted = data.line_total_formatted || formatMoney(data.line_total);

        if ($input && $input.length) {
            $input.val(qty);
            updateButtonState($input, parseInt($input.attr('min'), 10) || 1, parseInt($input.attr('max'), 10) || 10);
        }

        $row.attr({
            'data-qty': qty,
            'data-line-total': data.line_total
        });
        $row.find('.js-line-total').text('₪ ' + lineFormatted);
        syncModalQtyFields(productId, qty, false);
    }

    function fallbackUpdate(productId, quantity) {
        var form = document.getElementById('qty-update-fallback-form');
        if (!form) {
            window.location.reload();
            return;
        }
        form.querySelector('[name="product_id"]').value = productId;
        form.querySelector('[name="quantity"]').value = quantity;
        form.submit();
    }

    $(".input-number").keydown(function (e) {
        if ($.inArray(e.keyCode, [46, 8, 9, 27, 13]) !== -1 ||
            (e.keyCode == 65 && e.ctrlKey === true) ||
            (e.keyCode >= 35 && e.keyCode <= 39)) {
            return;
        }
        if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
            e.preventDefault();
        }
    });

    function updateQty(productId, newValue, $input) {
        productId = String(productId);
        newValue = parseInt(newValue, 10);

        if (pendingQtyUpdates[productId]) {
            return;
        }

        var $row = $('.cart-item-row[data-product-id="' + productId + '"]');
        pendingQtyUpdates[productId] = true;
        setRowBusy($row, true);

        var body = new URLSearchParams();
        body.append('product_id', productId);
        body.append('quantity', String(newValue));
        body.append('_token', csrfToken);
        if (isLoggedIn && userId) {
            body.append('user_id', String(userId));
        }

        fetch(qtyUpdateUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            var contentType = response.headers.get('content-type') || '';
            if (!response.ok || contentType.indexOf('application/json') === -1) {
                throw new Error('non-json');
            }
            return response.json();
        }).then(function (data) {
            if (!data || data.ok !== true) {
                throw new Error('bad-payload');
            }
            applyQtyResponse(productId, data, $input);
        }).catch(function () {
            fallbackUpdate(productId, newValue);
        }).finally(function () {
            pendingQtyUpdates[productId] = false;
            if ($('.cart-item-row[data-product-id="' + productId + '"]').length) {
                setRowBusy($row, false);
                if ($input && $input.length) {
                    updateButtonState(
                        $input,
                        parseInt($input.attr('min'), 10) || 1,
                        parseInt($input.attr('max'), 10) || 10
                    );
                }
            }
        });
    }
});
</script>

@endpush

@endsection