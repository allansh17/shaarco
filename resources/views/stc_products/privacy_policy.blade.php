@extends('layouts.stc_product.header')

@section('title', __('shop.privacy_policy'))

@push('head')
<style>
    .legal-page {
        padding: 24px 0 56px;
    }
    .legal-page .legal-heading {
        font-size: 26px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 8px;
    }
    .legal-page .legal-lead {
        color: #5F6C72;
        font-size: 15px;
        margin: 0 0 28px;
        max-width: 720px;
    }
    .legal-section {
        margin-bottom: 28px;
        max-width: 800px;
    }
    .legal-section h2 {
        font-size: 18px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #E4E7E9;
    }
    .legal-section p,
    .legal-section li {
        color: #475156;
        font-size: 15px;
        line-height: 1.7;
        margin: 0 0 10px;
    }
    .legal-section ul {
        padding-inline-start: 1.25rem;
        margin: 0 0 10px;
    }
    .legal-section a {
        color: #3887CD;
        font-weight: 600;
        text-decoration: none;
    }
    .legal-section a:hover {
        text-decoration: underline;
    }
    .legal-meta {
        color: #77878F;
        font-size: 13px;
        margin-bottom: 24px;
    }
</style>
@endpush

@section('content')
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
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.privacy_policy') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="legal-page">
    <div class="container">
        <h1 class="legal-heading">{{ __('shop.privacy_title') }}</h1>
        <p class="legal-lead">{{ __('shop.privacy_intro') }}</p>
        <p class="legal-meta">{{ __('shop.privacy_updated') }}</p>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_who_title') }}</h2>
            <p>{{ __('shop.privacy_who_body') }}</p>
            <ul>
                <li>{{ __('shop.address') }}</li>
                <li><a href="https://shaar.ps" rel="noopener">https://shaar.ps</a></li>
                <li><a href="mailto:stc@shaar.ps">stc@shaar.ps</a></li>
            </ul>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_scope_title') }}</h2>
            <p>{{ __('shop.privacy_scope_body') }}</p>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_collect_title') }}</h2>
            <p>{{ __('shop.privacy_collect_intro') }}</p>
            <ul>
                <li>{{ __('shop.privacy_collect_account') }}</li>
                <li>{{ __('shop.privacy_collect_orders') }}</li>
                <li>{{ __('shop.privacy_collect_fcm') }}</li>
            </ul>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_use_title') }}</h2>
            <ul>
                <li>{{ __('shop.privacy_use_orders') }}</li>
                <li>{{ __('shop.privacy_use_tier') }}</li>
                <li>{{ __('shop.privacy_use_notify') }}</li>
            </ul>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_third_title') }}</h2>
            <p>{{ __('shop.privacy_third_body') }}</p>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_retain_title') }}</h2>
            <p>{{ __('shop.privacy_retain_body') }}</p>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_rights_title') }}</h2>
            <p>{{ __('shop.privacy_rights_body') }}</p>
            <p>
                <a href="{{ route('account-deletion') }}">{{ __('shop.privacy_rights_link') }}</a>
            </p>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.privacy_contact_title') }}</h2>
            <p>{{ __('shop.privacy_contact_body') }}</p>
            <ul>
                <li><a href="mailto:stc@shaar.ps">stc@shaar.ps</a></li>
                <li><a href="{{ route('contact_us') }}">{{ __('shop.contact') }}</a></li>
            </ul>
        </section>
    </div>
</div>
@endsection
