@extends('layouts.stc_product.header')

@section('title', __('shop.account_deletion'))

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
        margin: 0 0 24px;
        max-width: 720px;
    }
    .legal-section {
        margin-bottom: 24px;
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
    .deletion-form-card {
        max-width: 640px;
        border: 1px solid #E4E7E9;
        border-radius: 8px;
        background: #fff;
        padding: 22px 20px;
        margin-top: 8px;
    }
    .deletion-form-card h2 {
        font-size: 18px;
        font-weight: 700;
        color: #191C1F;
        margin: 0 0 8px;
    }
    .deletion-form-card .form-hint {
        color: #5F6C72;
        font-size: 14px;
        margin: 0 0 18px;
    }
    .deletion-form-card .form-group {
        margin-bottom: 14px;
    }
    .deletion-form-card label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #191C1F;
        margin-bottom: 6px;
    }
    .deletion-form-card .form-control {
        min-height: 44px;
    }
    .deletion-form-card .btn-contact {
        margin-top: 6px;
    }
    .deletion-form-card .text-danger {
        font-size: 13px;
        margin-top: 4px;
        display: block;
    }
    .deletion-privacy-link {
        margin-top: 18px;
        font-size: 14px;
    }
    .deletion-privacy-link a {
        color: #3887CD;
        font-weight: 600;
        text-decoration: none;
    }
    .deletion-privacy-link a:hover {
        text-decoration: underline;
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
                <li class="breadcrumb-item active" aria-current="page">{{ __('shop.account_deletion') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="legal-page">
    <div class="container">
        <h1 class="legal-heading">{{ __('shop.deletion_title') }}</h1>
        <p class="legal-lead">{{ __('shop.deletion_intro') }}</p>

        <section class="legal-section">
            <h2>{{ __('shop.deletion_what_title') }}</h2>
            <p>{{ __('shop.deletion_what_intro') }}</p>
            <ul>
                <li>{{ __('shop.deletion_what_profile') }}</li>
                <li>{{ __('shop.deletion_what_login') }}</li>
                <li>{{ __('shop.deletion_what_fcm') }}</li>
            </ul>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.deletion_retain_title') }}</h2>
            <p>{{ __('shop.deletion_retain_body') }}</p>
        </section>

        <section class="legal-section">
            <h2>{{ __('shop.deletion_process_title') }}</h2>
            <p>{{ __('shop.deletion_process_body') }}</p>
        </section>

        <div class="deletion-form-card">
            <h2>{{ __('shop.deletion_form_title') }}</h2>
            <p class="form-hint">{{ __('shop.deletion_form_hint') }}</p>

            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <form method="POST" action="{{ route('account-deletion.submit') }}" novalidate>
                @csrf
                <div style="position: absolute; left: -9999px; opacity: 0; pointer-events: none;" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-group">
                    <label for="deletion_name">{{ __('shop.contact_full_name') }}</label>
                    <input type="text" id="deletion_name" name="name" class="form-control"
                        value="{{ old('name', $prefillName) }}" required maxlength="255"
                        autocomplete="name">
                    @error('name')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="deletion_email">{{ __('shop.contact_email') }}</label>
                    <input type="email" id="deletion_email" name="email" class="form-control"
                        value="{{ old('email', $prefillEmail) }}" maxlength="255"
                        autocomplete="email"
                        placeholder="{{ __('shop.deletion_email_or_phone_hint') }}">
                    @error('email')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="deletion_phone">{{ __('shop.contact_phone') }}</label>
                    <input type="text" id="deletion_phone" name="phone" class="form-control"
                        value="{{ old('phone', $prefillPhone) }}" maxlength="32"
                        autocomplete="tel"
                        placeholder="{{ __('shop.deletion_email_or_phone_hint') }}">
                    @error('phone')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="deletion_note">{{ __('shop.deletion_note_label') }}</label>
                    <textarea id="deletion_note" name="note" class="form-control" rows="3"
                        maxlength="1000"
                        placeholder="{{ __('shop.deletion_note_placeholder') }}">{{ old('note') }}</textarea>
                    @error('note')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-contact">
                    {{ __('shop.deletion_submit') }}
                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960"
                        width="24px" fill="#5f6368">
                        <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z"></path>
                    </svg>
                </button>
            </form>
        </div>

        <p class="deletion-privacy-link">
            <a href="{{ route('privacy-policy') }}">{{ __('shop.privacy_policy') }}</a>
        </p>
    </div>
</div>
@endsection
