@extends('layouts.stc_product.header')

@php
    $siteLocale = app()->getLocale() === 'en' ? 'en' : 'ar';
    $summaryDate = $siteLocale === 'ar'
        ? now()->locale('ar')->translatedFormat('j F Y')
        : now()->format('M j, Y');
    // Same sales WhatsApp number used by product WhatsApp buttons
    $storeWhatsapp = '970592340012';
@endphp

@push('head')
<style>
    .cart-items-scroll {
        max-height: min(520px, 60vh);
        overflow-y: auto;
        overflow-x: hidden;
        border: 1px solid #E4E7E9;
        border-radius: 0 0 6px 6px;
        -webkit-overflow-scrolling: touch;
    }
    .cart-items-scroll .cart-table {
        margin-bottom: 0;
        width: 100%;
        table-layout: fixed;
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
        min-width: 0;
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
    .cart-product-meta {
        min-width: 0;
        flex: 1;
    }
    .cart-product-name {
        display: block;
        line-height: 1.35;
        word-break: break-word;
        overflow-wrap: anywhere;
        font-weight: 600;
        color: #191C1F;
    }
    .cart-product-code {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: #5F6C72;
        word-break: break-word;
    }
    .cart-td-price,
    .cart-td-total {
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .cart-line-total-value {
        font-weight: 600;
        color: #191C1F;
    }
    .cart-td-remove {
        width: 48px;
        text-align: center;
    }
    .cart-td-remove .remove a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px;
    }
    .cart-mobile-only {
        display: none;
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
    .cart-list-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .cart-list-header h3 {
        margin: 0;
    }
    .btn-clear-cart {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.2;
        color: #C62828;
        background: transparent;
        border: 1px solid #C62828;
        border-radius: 4px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .btn-clear-cart:hover,
    .btn-clear-cart:focus {
        color: #fff;
        background: #C62828;
        outline: none;
    }
    .btn-clear-cart svg {
        flex-shrink: 0;
    }
    .cart-flash-success {
        margin-bottom: 12px;
        padding: 10px 14px;
        border: 1px solid #A5D6A7;
        border-radius: 4px;
        background: #E8F5E9;
        color: #2E7D32;
        font-size: 14px;
    }

    /* Clear-cart confirmation modal (Bootstrap — works in Android WebView) */
    #clearCartModal .modal-dialog {
        max-width: 420px;
        margin: 0.75rem auto;
    }
    #clearCartModal .modal-content {
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #E4E7E9;
    }
    #clearCartModal .modal-header {
        display: flex;
        align-items: center;
        gap: 12px;
        border-bottom: 1px solid #E4E7E9;
    }
    #clearCartModal .modal-header .btn-close {
        margin: 0;
        margin-inline-start: auto;
        flex-shrink: 0;
    }
    #clearCartModal .modal-body {
        padding: 20px 16px;
        color: #191C1F;
        font-size: 1rem;
        line-height: 1.45;
    }
    #clearCartModal .modal-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: stretch;
        gap: 10px;
        margin: 0;
        padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px));
        border-top: 1px solid #E4E7E9;
        background: #fff;
    }
    #clearCartModal .modal-footer > .btn,
    #clearCartModal .modal-footer > form {
        flex: 1 1 calc(50% - 5px);
        min-width: 120px;
        margin: 0;
    }
    #clearCartModal .modal-footer .btn {
        width: 100%;
        font-weight: 600;
    }
    #clearCartModal .btn-clear-cart-confirm {
        color: #fff;
        background: #C62828;
        border-color: #C62828;
    }
    #clearCartModal .btn-clear-cart-confirm:hover,
    #clearCartModal .btn-clear-cart-confirm:focus {
        color: #fff;
        background: #B71C1C;
        border-color: #B71C1C;
    }

    /* Cart summary / checkout actions */
    .cart-actions-stack {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 4px;
    }
    .btn-cart-summary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        border: 1.5px solid #3887CD;
        background: #fff;
        color: #3887CD;
        font-weight: 600;
        padding: 10px 14px;
        border-radius: 6px;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        text-align: start;
    }
    .btn-cart-summary:hover,
    .btn-cart-summary:focus {
        background: #3887CD;
        color: #fff;
    }
    .btn-cart-summary i {
        font-size: 1rem;
        flex-shrink: 0;
    }
    .btn-cart-summary-text {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
        min-width: 0;
        line-height: 1.25;
    }
    .btn-cart-summary-label {
        font-weight: 600;
        font-size: 0.95rem;
    }
    .btn-cart-summary-hint {
        font-weight: 400;
        font-size: 0.75rem;
        color: #929FA5;
        letter-spacing: 0.01em;
    }
    .btn-cart-summary:hover .btn-cart-summary-hint,
    .btn-cart-summary:focus .btn-cart-summary-hint {
        color: rgba(255, 255, 255, 0.85);
    }
    @media (min-width: 480px) {
        .btn-cart-summary-text {
            flex-direction: row;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 6px 8px;
        }
        .btn-cart-summary-hint {
            font-size: 0.8rem;
        }
    }
    button.btn.btn-cart {
        background: #3887CD;
        border-color: #3887CD;
        color: #fff;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    button.btn.btn-cart:hover {
        background: #2f74b3;
        border-color: #2f74b3;
        color: #fff;
    }

    /* Summary modal — pinned actions, scrollable items */
    #cartSummaryModal .modal-dialog {
        max-width: 560px;
        margin: 0.75rem auto;
        max-height: min(82dvh, calc(100vh - 5.5rem));
    }
    #cartSummaryModal .modal-content {
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        max-height: min(82dvh, calc(100vh - 5.5rem));
    }
    #cartSummaryModal .modal-header {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 0 0 auto;
    }
    #cartSummaryModal .modal-header .btn-close {
        margin: 0;
        margin-inline-start: auto;
        flex-shrink: 0;
    }
    #cartSummaryModal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 12px;
    }
    #cartSummaryModal .cart-summary-actions-footer {
        flex: 0 0 auto;
        display: flex;
        flex-direction: column;
        flex-wrap: nowrap;
        align-items: stretch;
        justify-content: flex-start;
        gap: 12px;
        margin: 0;
        padding: 12px 16px calc(12px + env(safe-area-inset-bottom, 0px));
        border-top: 1px solid #E4E7E9;
        background: #fff;
    }
    #cartSummaryModal .cart-summary-actions-footer .btn-secondary {
        width: 100%;
    }
    .cart-summary-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid #E4E7E9;
        margin-bottom: 12px;
    }
    .cart-summary-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    .cart-summary-brand img {
        width: 40px;
        height: 40px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .cart-summary-brand strong {
        font-size: 1.05rem;
        color: #191C1F;
    }
    .cart-summary-date {
        font-size: 0.875rem;
        color: #5F6C72;
        white-space: nowrap;
    }
    .cart-summary-list {
        list-style: none;
        margin: 0;
        padding: 0;
        max-height: none;
        overflow: visible;
    }
    .cart-summary-list li {
        padding: 12px 0;
        border-bottom: 1px solid #EEF1F3;
    }
    .cart-summary-list li:last-child {
        border-bottom: 0;
    }
    .cart-summary-item-top {
        display: flex;
        gap: 10px;
        align-items: flex-start;
    }
    .cart-summary-index {
        flex-shrink: 0;
        font-weight: 700;
        color: #3887CD;
        min-width: 1.5rem;
        unicode-bidi: isolate;
    }
    .cart-summary-thumb {
        width: 48px;
        height: 48px;
        object-fit: contain;
        flex-shrink: 0;
        border: 1px solid #E4E7E9;
        border-radius: 6px;
        background: #fff;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .cart-summary-item-body {
        min-width: 0;
        flex: 1;
    }
    .cart-summary-item-name {
        font-weight: 600;
        color: #191C1F;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    .cart-summary-item-name bdi {
        unicode-bidi: isolate;
    }
    .cart-summary-item-code {
        display: block;
        margin-top: 2px;
        font-size: 0.8125rem;
        color: #5F6C72;
    }
    .cart-summary-item-math {
        margin-top: 6px;
        font-size: 0.9rem;
        color: #5F6C72;
        font-variant-numeric: tabular-nums;
    }
    .cart-summary-footer {
        margin-top: 12px;
        padding-top: 12px;
        border-top: 1px solid #E4E7E9;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .cart-summary-footer-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .cart-summary-footer-row span {
        color: #5F6C72;
    }
    .cart-summary-footer-row strong {
        color: #191C1F;
        font-variant-numeric: tabular-nums;
    }
    .cart-summary-footer-row.is-grand strong {
        font-size: 1.15rem;
        color: #3887CD;
    }
    .cart-summary-actions {
        display: grid;
        grid-template-columns: 1fr;
        gap: 8px;
        margin: 0;
        width: 100%;
    }
    @media (min-width: 480px) {
        .cart-summary-actions {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    .cart-summary-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        border-radius: 6px;
        font-weight: 600;
        padding: 10px 12px;
        border: 1px solid transparent;
        font-size: 0.9rem;
        white-space: nowrap;
        text-decoration: none !important;
        box-sizing: border-box;
        cursor: pointer;
    }
    a.cart-summary-action-btn.is-whatsapp,
    a.cart-summary-action-btn.is-whatsapp:visited {
        background: #25D366;
        color: #fff !important;
    }
    a.cart-summary-action-btn.is-whatsapp:hover,
    a.cart-summary-action-btn.is-whatsapp:focus {
        background: #1ebe57;
        color: #fff !important;
    }
    .cart-summary-action-btn.is-copy {
        background: #F2F4F5;
        color: #191C1F;
        border-color: #E4E7E9;
    }
    .cart-summary-action-btn.is-copy.is-copied {
        background: #E8F5E9;
        color: #1B5E20;
        border-color: #A5D6A7;
    }
    .cart-summary-action-btn.is-whatsapp {
        background: #25D366;
        color: #fff;
    }
    .cart-summary-action-btn.is-whatsapp:hover {
        background: #1ebe57;
        color: #fff;
    }
    .cart-summary-action-btn.is-print {
        background: #3887CD;
        color: #fff;
    }
    .cart-summary-action-btn.is-print:hover {
        background: #2f74b3;
        color: #fff;
    }

    /* Printable quote (screen-hidden; shown only for print) */
    #cartSummaryPrintRoot {
        display: none;
    }

    /* ===== Mobile: stacked cart cards, zero sideways scroll ===== */
    @media (max-width: 767.98px) {
        .cart_page {
            padding: 20px 0 32px;
            overflow-x: hidden;
        }
        .cart_page > .container {
            max-width: 100%;
            padding-left: 12px;
            padding-right: 12px;
            overflow-x: hidden;
        }
        .cart_page .row {
            margin-left: 0;
            margin-right: 0;
        }
        .cart_page .row > [class*="col-"] {
            padding-left: 0;
            padding-right: 0;
            width: 100%;
            max-width: 100%;
        }
        .cart_list {
            padding: 14px 0 10px;
            border: 0;
            overflow: visible;
        }
        .cart_list h3 {
            padding-inline: 4px;
            margin-bottom: 12px;
        }
        .cart-items-scroll {
            max-height: none;
            overflow: visible;
            border: 0;
            border-radius: 0;
            background: transparent;
        }
        .cart-table,
        .cart-table tbody {
            display: block;
            width: 100%;
        }
        .cart-table thead {
            display: none;
        }
        .cart-table colgroup {
            display: none;
        }
        .cart-item-row {
            display: grid;
            grid-template-columns: 64px minmax(0, 1fr) auto;
            grid-template-areas:
                "thumb info remove"
                "thumb price price"
                "qty qty total";
            gap: 8px 10px;
            align-items: start;
            width: 100%;
            max-width: 100%;
            box-sizing: border-box;
            margin: 0 0 12px;
            padding: 12px;
            background: #fff;
            border: 1px solid #E4E7E9;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(25, 28, 31, 0.04);
        }
        .cart-td-product {
            display: contents;
            padding: 0 !important;
            border: 0 !important;
            min-width: 0;
            width: auto !important;
        }
        .cart-product-cell {
            display: contents;
        }
        .cart-product-thumb {
            grid-area: thumb;
            width: 64px;
            height: 64px;
            border-radius: 8px;
        }
        .cart-product-meta {
            grid-area: info;
            min-width: 0;
        }
        .cart-product-name {
            font-size: 0.95rem;
        }
        .cart-td-price {
            grid-area: price;
            padding: 0 !important;
            border: 0 !important;
            white-space: normal;
            font-size: 0.875rem;
            color: #5F6C72;
        }
        .cart-td-price::before {
            content: attr(data-label) ": ";
            color: #929FA5;
        }
        .cart-td-qty {
            grid-area: qty;
            padding: 0 !important;
            border: 0 !important;
            align-self: end;
        }
        .cart_list .input-add {
            width: auto;
            max-width: 100%;
            height: 40px;
            margin: 0;
            display: inline-flex;
        }
        .cart_list .input-add input.form-control.input-number {
            max-width: 48px;
            min-width: 40px;
            padding: 4px 2px;
            font-size: 0.95rem;
        }
        .cart_list button.btn.btn-default.btn-number {
            font-size: 22px;
            padding: 0 10px;
            line-height: 1;
        }
        .cart-td-total {
            grid-area: total;
            padding: 0 !important;
            border: 0 !important;
            text-align: end;
            align-self: end;
            font-size: 0.95rem;
        }
        .cart-td-total .cart-mobile-only {
            display: block;
            font-size: 0.75rem;
            color: #929FA5;
            font-weight: 400;
            margin-bottom: 2px;
        }
        .cart-td-remove {
            grid-area: remove;
            width: auto;
            padding: 0 !important;
            border: 0 !important;
            justify-self: end;
        }
        .cunt_shoping {
            padding: 12px 4px 0;
        }
        .cart_det {
            margin-top: 16px;
        }
        .cart-summary-actions {
            grid-template-columns: 1fr;
        }
    }

    /* Desktop: hide mobile-only labels; keep table clean */
    @media (min-width: 768px) {
        .cart-table col.col-product { width: 38%; }
        .cart-table col.col-price { width: 16%; }
        .cart-table col.col-qty { width: 18%; }
        .cart-table col.col-total { width: 18%; }
        .cart-table col.col-remove { width: 10%; }
        .cart-item-row td {
            vertical-align: middle;
        }
    }

    /* Print: only the ShaarCo quote */
    @media print {
        @page {
            margin: 16mm;
        }
        html, body {
            background: #fff !important;
            color: #000 !important;
        }
        body * {
            visibility: hidden !important;
        }
        #cartSummaryPrintRoot,
        #cartSummaryPrintRoot * {
            visibility: visible !important;
        }
        #cartSummaryPrintRoot {
            display: block !important;
            position: absolute;
            inset: 0;
            width: 100%;
            padding: 0;
            margin: 0;
            background: #fff;
        }
        .modal,
        .modal-backdrop,
        .breadcrumb_card,
        header,
        footer,
        nav,
        .cart_page,
        .btn,
        button {
            display: none !important;
        }
        .print-quote {
            font-family: 'IBM Plex Sans Arabic', 'Roboto', Arial, sans-serif;
            color: #191C1F;
            max-width: 720px;
            margin: 0 auto;
        }
        .print-quote-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            border-bottom: 2px solid #3887CD;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .print-quote-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .print-quote-brand img {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }
        .print-quote-brand h1 {
            font-size: 22px;
            margin: 0;
        }
        .print-quote-brand p {
            margin: 2px 0 0;
            color: #5F6C72;
            font-size: 13px;
        }
        .print-quote-meta {
            text-align: end;
            font-size: 13px;
            color: #5F6C72;
        }
        .print-quote-list {
            list-style: none;
            padding: 0;
            margin: 0 0 18px;
        }
        .print-quote-list li {
            padding: 10px 0;
            border-bottom: 1px solid #E4E7E9;
            page-break-inside: avoid;
        }
        .print-quote-item-row {
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .print-quote-index {
            flex-shrink: 0;
            font-weight: 700;
            color: #3887CD;
            min-width: 1.5rem;
            unicode-bidi: isolate;
        }
        .print-quote-thumb {
            width: 48px;
            height: 48px;
            object-fit: contain;
            flex-shrink: 0;
            border: 1px solid #E4E7E9;
            border-radius: 6px;
            background: #fff;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
        .print-quote-item-body {
            min-width: 0;
            flex: 1;
        }
        .print-quote-item-name {
            font-weight: 700;
            font-size: 14px;
        }
        .print-quote-item-name bdi {
            unicode-bidi: isolate;
        }
        .print-quote-item-code {
            font-size: 12px;
            color: #5F6C72;
            margin-top: 2px;
        }
        .print-quote-item-math {
            margin-top: 4px;
            font-size: 13px;
        }
        .print-quote img {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
        .print-quote-totals {
            border-top: 2px solid #191C1F;
            padding-top: 12px;
            font-size: 14px;
        }
        .print-quote-totals .row-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .print-quote-totals .grand {
            font-size: 18px;
            font-weight: 700;
        }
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
                    <div class="cart-list-header">
                        <h3>{{ __('shop.cart_title') }}</h3>
                        @if (!empty($cart))
                            <button type="button"
                                class="btn-clear-cart"
                                data-bs-toggle="modal"
                                data-bs-target="#clearCartModal"
                                aria-label="{{ __('shop.clear_cart') }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                    xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M3 6H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M8 6V4.5C8 3.67157 8.67157 3 9.5 3H14.5C15.3284 3 16 3.67157 16 4.5V6"
                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M19 6L18.2 19.1C18.09 20.18 17.18 21 16.09 21H7.91C6.82 21 5.91 20.18 5.8 19.1L5 6"
                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M10 11V16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                    <path d="M14 11V16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                                <span>{{ __('shop.clear_cart') }}</span>
                            </button>
                        @endif
                    </div>
                    @if (session('success'))
                        <div class="cart-flash-success" role="status">{{ session('success') }}</div>
                    @endif
                    {{-- Cart list for logged-in customers and guests --}}
                    @if (!empty($cart))
                                <div class="cart-items-scroll">
                                <table class="cart-table">
                                    <colgroup>
                                        <col class="col-product">
                                        <col class="col-price">
                                        <col class="col-qty">
                                        <col class="col-total">
                                        <col class="col-remove">
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th>{{ __('shop.cart_product_name') }}</th>
                                            <th>{{ __('shop.cart_price') }}</th>
                                            <th>{{ __('shop.cart_qty') }}</th>
                                            <th>{{ __('shop.cart_line_total') }}</th>
                                            <th><span class="visually-hidden">{{ __('shop.cart_remove') }}</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        @foreach($cart as $item)
                                                            @php
                                                                $unitPrice = isset($item['price_per_unit'])
                                                                    ? (float) $item['price_per_unit']
                                                                    : ((int) $item['quantity'] > 0
                                                                        ? (float) $item['price'] / (int) $item['quantity']
                                                                        : (float) $item['price']);
                                                                $lineTotal = (float) $item['price'];
                                                                $productCode = trim((string) ($item['code'] ?? ''));
                                                            @endphp
                                                            @php
                                                                $thumbUrl = !empty($item['product_image'])
                                                                    ? optimized_upload_url('product/product_image/' . $item['product_image'], 'thumb')
                                                                    : asset('stc_css/images/shaarco-logo.png');
                                                            @endphp
                                                            <tr class="cart-item-row"
                                                                data-product-id="{{ $item['product_id'] }}"
                                                                data-name="{{ $item['name'] }}"
                                                                data-code="{{ $productCode }}"
                                                                data-image="{{ $thumbUrl }}"
                                                                data-qty="{{ $item['quantity'] }}"
                                                                data-unit-price="{{ number_format($unitPrice, 2, '.', '') }}"
                                                                data-line-total="{{ number_format($lineTotal, 2, '.', '') }}">
                                                                <td class="cart-td-product">
                                                                    <div class="cart-product-cell">
                                                                        <img src="{{ $thumbUrl }}"
                                                                            alt="{{ $item['name'] }}"
                                                                            class="cart-product-thumb"
                                                                            loading="lazy"
                                                                            decoding="async">
                                                                        <div class="cart-product-meta">
                                                                            <span class="cart-product-name">{{ $item['name'] }}</span>
                                                                            @if($productCode !== '')
                                                                                <span class="cart-product-code">{{ __('shop.cart_code') }}: {{ $productCode }}</span>
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td class="cart-td-price" data-label="{{ __('shop.cart_unit_price') }}">
                                                                    ₪ {{ number_format($unitPrice, 2) }}
                                                                </td>
                                                                <td class="cart-td-qty">
                                                                    <div class="input-add d-flex" id="item-{{ $item['product_id'] }}">
                                                                        <span class="input-group-btn">
                                                                            <button type="button" class="btn btn-default btn-number" data-type="minus"
                                                                                data-field="qty-{{ $item['product_id'] }}">
                                                                                <span class="glyphicon glyphicon-minus">−</span>
                                                                            </button>
                                                                        </span>
                                                                        <input type="text" name="qty-{{ $item['product_id'] }}"
                                                                            class="form-control input-number" value="{{ $item['quantity'] }}" min="1"
                                                                            max="10"
                                                                            inputmode="numeric"
                                                                            aria-label="{{ __('shop.cart_qty') }}">
                                                                        <span class="input-group-btn">
                                                                            <button type="button" class="btn btn-default btn-number" data-type="plus"
                                                                                data-field="qty-{{ $item['product_id'] }}" @if($item['quantity'] == 10)
                                                                                disabled @endif>
                                                                                <span class="glyphicon glyphicon-plus">+</span>
                                                                            </button>
                                                                        </span>
                                                                    </div>
                                                                </td>
                                                                <td class="cart-td-total">
                                                                    <span class="cart-mobile-only">{{ __('shop.cart_line_total') }}</span>
                                                                    <span class="cart-line-total-value">₪ {{ number_format($lineTotal, 2) }}</span>
                                                                </td>
                                                                <td class="cart-td-remove">
                                                                    <div class="list_c">
                                                                        <div class="remove">
                                                                            <a href="{{ route('remove_tocart', ['item_id' => $item['product_id']]) }}"
                                                                                aria-label="{{ __('shop.cart_remove') }}">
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
                                    <h4 id="cartSubtotalDisplay">₪ {{ number_format($totalSubTotal, 2) }}</h4>
                                </div>
                                <div class="cart_am total_am">
                                    <p>{{ __('shop.cart_total') }}</p>
                                    <h4 id="cartTotalDisplay">₪ {{ number_format($totalAmount, 2) }}</h4>
                                </div>
                                <div class="cart-actions-stack">
                                    <button type="button"
                                        class="btn-cart-summary"
                                        id="openCartSummaryModal"
                                        data-bs-toggle="modal"
                                        data-bs-target="#cartSummaryModal">
                                        <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                                        <span class="btn-cart-summary-text">
                                            <span class="btn-cart-summary-label">{{ __('shop.cart_summary') }}</span>
                                            <span class="btn-cart-summary-hint">{{ __('shop.cart_summary_hint') }}</span>
                                        </span>
                                    </button>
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

            @if(!empty($cart))
            {{-- In-page Yes/No confirmation modal (Android WebView safe) --}}
            <div class="modal fade" id="clearCartModal" tabindex="-1" aria-labelledby="clearCartModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="clearCartModalLabel">{{ __('shop.clear_cart') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('shop.clear_cart_cancel') }}"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">{{ __('shop.clear_cart_confirm') }}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                {{ __('shop.clear_cart_cancel') }}
                            </button>
                            <form id="clearCartForm" action="{{ route('clear_cart') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-clear-cart-confirm">
                                    {{ __('shop.clear_cart_yes') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="cartSummaryModal" tabindex="-1" aria-labelledby="cartSummaryModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="cartSummaryModalLabel">{{ __('shop.cart_summary') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('shop.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="cart-summary-header">
                                <div class="cart-summary-brand">
                                    <img src="{{ asset('stc_css/images/shaarco-logo.png') }}" alt="ShaarCo">
                                    <div>
                                        <strong>ShaarCo</strong>
                                        <div class="cart-summary-date">{{ __('shop.cart_summary_date') }}: <span id="cartSummaryDateLabel">{{ $summaryDate }}</span></div>
                                    </div>
                                </div>
                            </div>
                            <ol class="cart-summary-list" id="cartSummaryList"></ol>
                            <div class="cart-summary-footer">
                                <div class="cart-summary-footer-row">
                                    <span>{{ __('shop.cart_summary_total_items') }}</span>
                                    <strong id="cartSummaryTotalItems">0</strong>
                                </div>
                                <div class="cart-summary-footer-row is-grand">
                                    <span>{{ __('shop.cart_summary_grand_total') }}</span>
                                    <strong id="cartSummaryGrandTotal">₪ 0.00</strong>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer cart-summary-actions-footer">
                            <div class="cart-summary-actions">
                                <button type="button" class="cart-summary-action-btn is-copy" id="cartSummaryCopyBtn">
                                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                    <span class="cart-summary-copy-label">{{ __('shop.cart_summary_copy') }}</span>
                                </button>
                                {{-- Real wa.me link (same pattern as product WhatsApp buttons) — no window.open --}}
                                <a class="cart-summary-action-btn is-whatsapp"
                                   id="cartSummaryWaLink"
                                   href="https://wa.me/{{ $storeWhatsapp }}">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                    <span>{{ __('shop.cart_summary_whatsapp') }}</span>
                                </a>
                                <button type="button" class="cart-summary-action-btn is-print" id="cartSummaryPrintBtn">
                                    <i class="fa-solid fa-print" aria-hidden="true"></i>
                                    <span>{{ __('shop.cart_summary_print') }}</span>
                                </button>
                            </div>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('shop.close') }}</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</div>

@if(!empty($cart))
<div id="cartSummaryPrintRoot" aria-hidden="true"></div>
@endif

@push('script')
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
            nextValue = currentValue - 1;
        } else {
            return;
        }

        if (nextValue > 0) {
            input.val(nextValue);
        }
        updateButtonState(input, min, max);
        updateQty(productId, nextValue, input);
    });

    $(".input-number").change(function () {
        let input = $(this);
        let min = parseInt(input.attr('min'), 10) || 1;
        let max = parseInt(input.attr('max'), 10) || 10;
        let valueCurrent = parseInt(input.val(), 10);
        let productId = input.attr("name").split("-")[1];

        if (isNaN(valueCurrent) || valueCurrent < 0) {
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

        if (count > 0) {
            $desktopCount.text(count).addClass('is-visible cart-badge-pop');
            $mobileCount.text(count).addClass('is-visible cart-badge-pop');
            setTimeout(function () {
                $desktopCount.removeClass('cart-badge-pop');
                $mobileCount.removeClass('cart-badge-pop');
            }, 500);
        } else {
            $desktopCount.removeClass('is-visible cart-badge-pop').text('');
            $mobileCount.removeClass('is-visible cart-badge-pop').text('');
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

    function refreshCartSummaryIfAvailable() {
        if (typeof window.ShaarcoCartSummaryRefresh === 'function') {
            window.ShaarcoCartSummaryRefresh();
        }
    }

    function applyQtyResponse(productId, data, $input) {
        var $row = $('.cart-item-row[data-product-id="' + productId + '"]');
        var formattedGrand = data.grand_total_formatted || formatMoney(data.grand_total);
        var totalItems = data.total_items != null ? data.total_items : data.cart_count;

        $('#cartSubtotalDisplay, #cartTotalDisplay').text('₪ ' + formattedGrand);
        updateCartBadge(totalItems);

        if (data.removed) {
            syncModalQtyFields(productId, 0, true);
            $row.fadeOut(150, function () {
                $(this).remove();
                refreshCartSummaryIfAvailable();
                if ($('.cart-item-row').length === 0) {
                    window.location.reload();
                }
            });
            return;
        }

        var qty = parseInt(data.qty, 10) || 0;
        var lineNumeric = Number(data.line_total);
        if (isNaN(lineNumeric)) {
            lineNumeric = 0;
        }
        var lineFormatted = data.line_total_formatted || formatMoney(lineNumeric);

        if ($input && $input.length) {
            $input.val(qty);
            updateButtonState($input, parseInt($input.attr('min'), 10) || 1, parseInt($input.attr('max'), 10) || 10);
        }

        $row.attr({
            'data-qty': qty,
            'data-line-total': lineNumeric.toFixed(2)
        });
        $row.find('.cart-line-total-value').text('₪ ' + lineFormatted);
        syncModalQtyFields(productId, qty, false);
        refreshCartSummaryIfAvailable();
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

@if(!empty($cart))
<script>
(function () {
    var i18n = {
        intro: @json(__('shop.cart_summary_intro')),
        dateLabel: @json(__('shop.cart_summary_date')),
        codeLabel: @json(__('shop.cart_code')),
        totalItems: @json(__('shop.cart_summary_total_items')),
        grandTotal: @json(__('shop.cart_summary_grand_total')),
        quote: @json(__('shop.cart_summary_quote')),
        copy: @json(__('shop.cart_summary_copy')),
        copied: @json(__('shop.cart_summary_copied')),
        summaryDate: @json($summaryDate)
    };
    var storeWhatsapp = @json($storeWhatsapp);
    var logoUrl = @json(asset('stc_css/images/shaarco-logo.png'));
    var copyTimer = null;

    function formatMoney(value) {
        var num = Number(value);
        if (isNaN(num)) {
            num = 0;
        }
        var fixed = num.toFixed(2);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return '₪ ' + parts.join('.');
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function readCartItemsLive() {
        var items = [];
        document.querySelectorAll('.cart-item-row').forEach(function (row) {
            var qtyInput = row.querySelector('input.input-number');
            var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;
            if (isNaN(qty) || qty < 1) {
                qty = 1;
            }
            var unit = parseFloat(row.getAttribute('data-unit-price') || '0');
            if (isNaN(unit)) {
                unit = 0;
            }
            var line = unit * qty;
            // Prefer the already-loaded cart thumb so print preview shows images immediately
            var thumbEl = row.querySelector('img.cart-product-thumb');
            var image = '';
            if (thumbEl) {
                image = thumbEl.currentSrc || thumbEl.src || '';
            }
            if (!image) {
                image = row.getAttribute('data-image') || logoUrl;
            }
            items.push({
                name: row.getAttribute('data-name') || '',
                code: row.getAttribute('data-code') || '',
                image: image,
                qty: qty,
                unit: unit,
                line: line
            });
        });
        return items;
    }

    function buildPlainText(items) {
        var lines = [];
        lines.push('ShaarCo');
        lines.push(i18n.intro);
        lines.push(i18n.dateLabel + ': ' + i18n.summaryDate);
        lines.push('');
        var totalQty = 0;
        var grand = 0;
        items.forEach(function (item, index) {
            totalQty += item.qty;
            grand += item.line;
            lines.push((index + 1) + '. ' + item.name);
            if (item.code) {
                lines.push('   ' + i18n.codeLabel + ': ' + item.code);
            }
            lines.push('   ' + item.qty + ' × ' + formatMoney(item.unit) + ' = ' + formatMoney(item.line));
            lines.push('');
        });
        lines.push(i18n.totalItems + ': ' + totalQty);
        lines.push(i18n.grandTotal + ': ' + formatMoney(grand));
        return lines.join('\n').trim();
    }

    function renderSummaryModal(items) {
        var list = document.getElementById('cartSummaryList');
        var totalItemsEl = document.getElementById('cartSummaryTotalItems');
        var grandEl = document.getElementById('cartSummaryGrandTotal');
        if (!list || !totalItemsEl || !grandEl) {
            return;
        }

        var html = '';
        var totalQty = 0;
        var grand = 0;
        items.forEach(function (item, index) {
            totalQty += item.qty;
            grand += item.line;
            var imgSrc = item.image || logoUrl;
            html += '<li>';
            html += '<div class="cart-summary-item-top">';
            html += '<span class="cart-summary-index">' + (index + 1) + '.</span>';
            html += '<img class="cart-summary-thumb" src="' + escapeHtml(imgSrc) + '" alt="" width="48" height="48" loading="eager" decoding="sync">';
            html += '<div class="cart-summary-item-body">';
            // <bdi> keeps Arabic product names from flipping the "1." index via bidi reordering
            html += '<div class="cart-summary-item-name"><bdi>' + escapeHtml(item.name) + '</bdi></div>';
            if (item.code) {
                html += '<span class="cart-summary-item-code">' + escapeHtml(i18n.codeLabel) + ': ' + escapeHtml(item.code) + '</span>';
            }
            html += '<div class="cart-summary-item-math">' + item.qty + ' × ' + formatMoney(item.unit) + ' = ' + formatMoney(item.line) + '</div>';
            html += '</div></div>';
            html += '</li>';
        });
        list.innerHTML = html;
        totalItemsEl.textContent = String(totalQty);
        grandEl.textContent = formatMoney(grand);
    }

    function renderPrintRoot(items) {
        var root = document.getElementById('cartSummaryPrintRoot');
        if (!root) {
            return;
        }
        var totalQty = 0;
        var grand = 0;
        var listHtml = '';
        items.forEach(function (item, index) {
            totalQty += item.qty;
            grand += item.line;
            var imgSrc = item.image || logoUrl;
            listHtml += '<li>';
            listHtml += '<div class="print-quote-item-row">';
            listHtml += '<span class="print-quote-index">' + (index + 1) + '.</span>';
            listHtml += '<img class="print-quote-thumb" src="' + escapeHtml(imgSrc) + '" alt="" width="48" height="48" loading="eager" decoding="sync">';
            listHtml += '<div class="print-quote-item-body">';
            listHtml += '<div class="print-quote-item-name"><bdi>' + escapeHtml(item.name) + '</bdi></div>';
            if (item.code) {
                listHtml += '<div class="print-quote-item-code">' + escapeHtml(i18n.codeLabel) + ': ' + escapeHtml(item.code) + '</div>';
            }
            listHtml += '<div class="print-quote-item-math">' + item.qty + ' × ' + formatMoney(item.unit) + ' = ' + formatMoney(item.line) + '</div>';
            listHtml += '</div></div>';
            listHtml += '</li>';
        });

        root.innerHTML =
            '<div class="print-quote">' +
                '<div class="print-quote-header">' +
                    '<div class="print-quote-brand">' +
                        '<img src="' + logoUrl + '" alt="ShaarCo">' +
                        '<div><h1>ShaarCo</h1><p>' + escapeHtml(i18n.quote) + '</p></div>' +
                    '</div>' +
                    '<div class="print-quote-meta">' +
                        escapeHtml(i18n.dateLabel) + ': ' + escapeHtml(i18n.summaryDate) +
                    '</div>' +
                '</div>' +
                '<ul class="print-quote-list">' + listHtml + '</ul>' +
                '<div class="print-quote-totals">' +
                    '<div class="row-line"><span>' + escapeHtml(i18n.totalItems) + '</span><strong>' + totalQty + '</strong></div>' +
                    '<div class="row-line grand"><span>' + escapeHtml(i18n.grandTotal) + '</span><strong>' + formatMoney(grand) + '</strong></div>' +
                '</div>' +
            '</div>';
    }

    function fallbackCopyText(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        ta.setSelectionRange(0, ta.value.length);
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (err) {
            ok = false;
        }
        document.body.removeChild(ta);
        return ok;
    }

    function copySummaryText(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text).then(function () {
                return true;
            }).catch(function () {
                return fallbackCopyText(text);
            });
        }
        return Promise.resolve(fallbackCopyText(text));
    }

    function showCopiedState(btn) {
        if (!btn) {
            return;
        }
        var label = btn.querySelector('.cart-summary-copy-label');
        btn.classList.add('is-copied');
        if (label) {
            label.textContent = i18n.copied;
        }
        if (copyTimer) {
            clearTimeout(copyTimer);
        }
        copyTimer = setTimeout(function () {
            btn.classList.remove('is-copied');
            if (label) {
                label.textContent = i18n.copy;
            }
        }, 2000);
    }

    function updateWhatsappLink(items) {
        var waLink = document.getElementById('cartSummaryWaLink');
        if (!waLink) {
            return;
        }
        var text = buildPlainText(items || readCartItemsLive());
        waLink.setAttribute('href', 'https://wa.me/' + storeWhatsapp + '?text=' + encodeURIComponent(text));
    }

    function refreshSummaryUi() {
        var items = readCartItemsLive();
        renderSummaryModal(items);
        renderPrintRoot(items);
        updateWhatsappLink(items);
        return items;
    }

    window.ShaarcoCartSummaryRefresh = refreshSummaryUi;

    function waitForPrintImages() {
        var root = document.getElementById('cartSummaryPrintRoot');
        if (!root) {
            return Promise.resolve();
        }
        var imgs = Array.prototype.slice.call(root.querySelectorAll('img'));
        if (!imgs.length) {
            return Promise.resolve();
        }
        return Promise.all(imgs.map(function (img) {
            if (img.complete && img.naturalWidth > 0) {
                return Promise.resolve();
            }
            return new Promise(function (resolve) {
                var done = function () {
                    img.removeEventListener('load', done);
                    img.removeEventListener('error', done);
                    resolve();
                };
                img.addEventListener('load', done);
                img.addEventListener('error', done);
            });
        }));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var modalEl = document.getElementById('cartSummaryModal');
        var copyBtn = document.getElementById('cartSummaryCopyBtn');
        var waLink = document.getElementById('cartSummaryWaLink');
        var printBtn = document.getElementById('cartSummaryPrintBtn');

        if (modalEl) {
            modalEl.addEventListener('show.bs.modal', function () {
                refreshSummaryUi();
            });
        }

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var text = buildPlainText(refreshSummaryUi());
                copySummaryText(text).then(function (ok) {
                    if (ok) {
                        showCopiedState(copyBtn);
                    }
                });
            });
        }

        // Keep href fresh on tap; use same-window navigation (reliable in Android WebView)
        if (waLink) {
            waLink.addEventListener('click', function (e) {
                refreshSummaryUi();
                var href = waLink.getAttribute('href') || '';
                if (!href || href.indexOf('wa.me') === -1) {
                    e.preventDefault();
                    return;
                }
                // Prefer native navigation over window.open (blocked in many WebViews)
                e.preventDefault();
                window.location.href = href;
            });
        }

        if (printBtn) {
            printBtn.addEventListener('click', function () {
                refreshSummaryUi();
                waitForPrintImages().then(function () {
                    window.print();
                });
            });
        }

        // Seed WhatsApp href even before first open
        updateWhatsappLink();
    });
})();
</script>
@endif

@endpush

@endsection
