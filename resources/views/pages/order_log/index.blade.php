@extends('layouts.app', ['activePage' => 'order_log', 'titlePage' => __('Order Activity Logs')])

@section('content')

<style>
    .ol-page {
        background: #f4f5f7;
        padding: 1.25rem 1.5rem 3.5rem;
        min-height: calc(100vh - 80px);
        margin-top: -59px;
    }

    .ol-card {
        background: #fff;
        padding: 1.5rem;
        border-radius: 4px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }

    .ol-title {
        font-size: 18px;
        font-weight: 700;
        color: #111;
        margin: 0 0 1rem;
    }

    /* Search bar */
    .ol-search {
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        padding: .75rem 1.5rem;
        margin-bottom: 1.25rem;
    }

    .ol-search form {
        width: 420px;
        max-width: 100%;
        margin: 0;
    }

    .ol-search .ol-search-wrap {
        position: relative;
    }

    .ol-search .ol-search-icon {
        position: absolute;
        left: 8px;
        top: 10px;
        z-index: 2;
        color: #9ca3af;
        pointer-events: none;
    }

    .ol-search .select2-container--default .select2-selection--single {
        border: 0;
        border-bottom: 1px solid #d1d5db;
        border-radius: 0;
        height: 38px;
        background: transparent;
    }

    .ol-search .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        padding-left: 30px;
        color: #374151;
        font-size: 14px;
    }

    .ol-search .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }

    .ol-full-log {
        position: absolute;
        right: 1.25rem;
        top: 50%;
        transform: translateY(-50%);
        background: #3ecfbd;
        color: #fff;
        border: 0;
        border-radius: 4px;
        padding: .55rem 1.1rem;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        box-shadow: 0 2px 6px rgba(62, 207, 189, .35);
        cursor: pointer;
    }

    .ol-full-log:hover {
        color: #fff;
        background: #2fbfad;
    }

    /* 3-column grid */
    .ol-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }

    .ol-span {
        grid-column: 1 / -1;
    }

    /* Clean horizontal rows */
    .ol-row {
        display: flex;
        align-items: center;
        padding: .75rem .35rem;
        border-bottom: 1px solid #e5e7eb;
        min-height: 46px;
        cursor: default;
        transition: background-color 0.15s ease;
    }

    .ol-row:last-child {
        border-bottom: 0;
    }

    .ol-row.has-history {
        cursor: pointer;
    }

    .ol-row.has-history:hover {
        background: #f4fbf9;
    }

    .ol-label {
        flex: 0 0 42%;
        color: #6b7280;
        font-size: 13.5px;
        padding-right: .5rem;
    }

    .ol-value {
        flex: 1;
        color: #111827;
        font-size: 13.5px;
        font-weight: 500;
        overflow-wrap: anywhere;
        padding-right: .5rem;
    }

    .ol-value.only {
        flex: 1;
    }

    .ol-hist {
        flex: 0 0 auto;
        min-width: 28px;
        text-align: right;
        color: #17a589;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .ol-hist svg {
        width: 17px;
        height: 17px;
        vertical-align: -4px;
        stroke: #17a589;
        fill: none;
        stroke-width: 1.7;
    }

    /* Status pill */
    .ol-pill {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 10px;
        background: #fff3c4;
        color: #e09600;
        font-size: 12.5px;
        font-weight: 600;
    }

    /* Items table */
    .ol-table {
        width: 100%;
        border-collapse: collapse;
    }

    .ol-table thead th {
        background: #6b6b6b;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: .8rem .85rem;
        white-space: nowrap;
        border: 0;
    }

    .ol-table tbody td {
        padding: .75rem .85rem;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
        color: #111827;
        vertical-align: middle;
    }

    .ol-table tbody td:nth-child(3) {
        white-space: nowrap;
    }

    .ol-table tbody td.has-history {
        cursor: pointer;
    }

    .ol-table tbody td.has-history:hover {
        background: #f4fbf9;
    }

    .ol-table .num {
        text-align: right;
    }

    .ol-eye-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 4px;
        color: #17a589;
        border: 1px solid #cdeee6;
        background: #f4fbf9;
        transition: all 0.15s ease;
    }

    .ol-eye-btn:hover {
        background: #17a589;
        color: #fff;
        border-color: #17a589;
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single {
        border: 1px solid #b8c0cc !important;
        border-radius: 10px !important;
        height: 44px !important;
        background: #f8f9fb !important;
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px;
        padding-left: 34px;
        color: #374151;
        font-size: 14px;
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px;
    }

    .ol-search .ol-search-icon {
        top: 13px;
        left: 12px;
    }

    .ol-search .ol-search-wrap .select2-container--default.select2-container--focus .select2-selection--single,
    .ol-search .ol-search-wrap .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #3fc68a !important;
        box-shadow: 0 0 0 3px rgba(63, 198, 138, .15);
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px !important;
        height: 42px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        padding-left: 34px !important;
        padding-right: 40px !important;
        display: block;
        color: #374151 !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single .select2-selection__clear {
        position: absolute;
        right: 28px;
        top: 0;
        line-height: 42px;
        margin: 0;
    }

    .ol-search .ol-search-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
        top: 0 !important;
        height: 42px !important;
    }

    @media (max-width: 1199px) {
        .ol-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 767px) {
        .ol-grid {
            /* grid-template-columns: 1fr; */
            grid-template-columns: minmax(0, 1fr);
        }

        .ol-page {
            margin-top: -37px;
            padding: 1rem .75rem 3.5rem;
        }

        .ol-full-log {
            position: static;
            transform: none;
            margin-top: .75rem;
        }

        .ol-search {
            flex-direction: column;
            padding: .75rem;
        }

        .header-layout {
            padding-top: 80px;
        }

        .ol-label {
            flex: 0 0 40%;
        }

        .ol-card .table-responsive {
            overflow: visible;
        }

        .ol-table,
        .ol-table tbody {
            display: block;
            width: 100%;
            border: 0;
        }

        .ol-table thead {
            display: none;
        }

        .ol-table tbody tr {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 10px 12px;
            padding: .85rem 1rem;
            margin-bottom: 12px;
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        }

        .ol-table tbody td {
            display: block;
            padding: 0;
            border: 0;
            font-size: 13px;
            white-space: normal !important;
            min-width: 0;
        }

        .ol-table tbody td:nth-child(1) {
            display: none;
        }

        .ol-table tbody td:nth-child(2) {
            order: 2;
            margin-left: auto;
        }

        .ol-table tbody td:nth-child(3) {
            order: 1;
            flex: 1 1 0;
            font-size: 14px;
        }

        .ol-table tbody tr::after {
            content: "";
            order: 3;
            flex: 0 0 100%;
            height: 1px;
            background: #eef0f4;
        }

        .ol-table tbody td:nth-child(n+4) {
            order: 4;
            flex: 0 0 calc(50% - 6px);
            text-align: left;
        }

        /* .ol-table tbody td[data-label]::before {
            content: attr(data-label);
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #9aa3b2;
            margin-bottom: 2px;
        } */

        .ol-table tbody td.has-history:hover {
            background: transparent;
        }

        .ol-table tbody td[colspan] {
            flex: 1 1 100%;
            text-align: center;
        }

        #orderLogHistoryModal .modal-dialog {
            margin: .75rem;
            max-width: none;
        }

        #orderLogHistoryModal .modal-content {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 24px 60px rgba(16, 24, 40, .22);
        }

        #orderLogHistoryModal .modal-header {
            padding: 1rem 1.1rem .75rem;
            border-bottom: 1px solid #eef0f4;
            align-items: flex-start;
        }

        #orderLogHistoryModal .modal-title {
            font-size: 17px;
            font-weight: 700;
            color: #111827;
            line-height: 1.3;
        }

        #orderLogHistoryModal .modal-body {
            padding: .9rem 1.1rem 1.1rem;
        }

        #orderLogHistoryBody .table-responsive {
            overflow: visible;
            border: 0;
        }

        #orderLogHistoryBody table,
        #orderLogHistoryBody tbody {
            display: block;
            width: 100%;
            border: 0;
        }

        #orderLogHistoryBody thead {
            display: none;
        }

        #orderLogHistoryBody tbody tr {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            padding: .85rem 1rem;
            margin-bottom: 12px;
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        }

        #orderLogHistoryBody tbody td {
            display: block;
            padding: 0 !important;
            border: 0 !important;
            font-size: 13px;
            color: #111827;
            white-space: normal !important;
        }

        #orderLogHistoryBody tbody td:nth-child(2) {
            order: 1;
            flex: 1 1 auto;
            font-weight: 600;
        }

        #orderLogHistoryBody tbody td:nth-child(1) {
            order: 2;
            margin-left: auto;
            text-align: right;
            font-size: 11px;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody tr::after {
            content: "";
            order: 3;
            flex: 0 0 100%;
            height: 1px;
            background: #eef0f4;
        }

        #orderLogHistoryBody tbody td:nth-child(3) {
            order: 4;
            flex: 0 0 auto;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody td:nth-child(n+4) {
            order: 5;
            flex: 0 1 auto;
            min-width: 0;
            padding: 2px 10px !important;
            background: #f1f3f6;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            word-break: break-word;
        }

        #orderLogHistoryBody tbody td:nth-child(4)::before {
            content: "From: ";
            font-weight: 500;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody td:nth-child(5)::before {
            content: "To: ";
            font-weight: 500;
            color: #166534;
        }

        #orderLogHistoryBody tbody td:nth-child(5) {
            background: #dcfce7;
            color: #166534;
        }

        #orderLogHistoryBody tbody td:empty {
            display: none;
        }

        /* modal */
        #orderLogHistoryModal .modal-dialog {
            margin: .75rem;
            max-width: none;
        }

        #orderLogHistoryModal .modal-content {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 24px 60px rgba(16, 24, 40, .22);
        }

        #orderLogHistoryModal .modal-header {
            padding: 1rem 1.1rem .75rem;
            border-bottom: 1px solid #eef0f4;
            align-items: flex-start;
        }

        #orderLogHistoryModal .modal-title {
            font-size: 17px;
            font-weight: 700;
            color: #111827;
            line-height: 1.3;
        }

        #orderLogHistoryModal .modal-body {
            padding: .9rem 1.1rem 1.1rem;
        }

        #orderLogHistoryBody .table-responsive {
            overflow: visible;
            border: 0;
        }

        #orderLogHistoryBody table,
        #orderLogHistoryBody tbody {
            display: block;
            width: 100%;
            border: 0;
        }

        #orderLogHistoryBody thead {
            display: none;
        }

        #orderLogHistoryBody tbody tr {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            padding: .85rem 1rem;
            margin-bottom: 12px;
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        }

        #orderLogHistoryBody tbody td {
            display: block;
            padding: 0 !important;
            border: 0 !important;
            font-size: 13px;
            color: #111827;
            white-space: normal !important;
        }

        #orderLogHistoryBody tbody td:nth-child(2) {
            order: 1;
            flex: 1 1 auto;
            font-weight: 600;
        }

        #orderLogHistoryBody tbody td:nth-child(1) {
            order: 2;
            margin-left: auto;
            text-align: right;
            font-size: 11px;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody tr::after {
            content: "";
            order: 3;
            flex: 0 0 100%;
            height: 1px;
            background: #eef0f4;
        }

        #orderLogHistoryBody tbody td:nth-child(3) {
            order: 4;
            flex: 0 0 auto;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody td:nth-child(n+4) {
            order: 5;
            flex: 0 1 auto;
            min-width: 0;
            padding: 2px 10px !important;
            background: #f1f3f6;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            word-break: break-word;
        }

        #orderLogHistoryBody tbody td:nth-child(4)::before {
            content: "From: ";
            font-weight: 500;
            color: #6b7280;
        }

        #orderLogHistoryBody tbody td:nth-child(5)::before {
            content: "To: ";
            font-weight: 500;
            color: #166534;
        }

        #orderLogHistoryBody tbody td:nth-child(5) {
            background: #dcfce7;
            color: #166534;
        }

        #orderLogHistoryBody tbody td:empty {
            display: none;
        }
    }
</style>

<!-- <div class="container-fluid" style="padding-top: 1rem; padding-bottom: 4rem;"> -->
<div class="ol-page">
    <div class="se-pre-con"></div>

    @section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK TO HOME</a>
    @endsection

    @section('order-header')
    <span>Orders Activity Logs</span>
    @endsection

    @section('back-btn-Mobile')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK</a>
    @endsection

    {{-- Top Search Bar --}}
    <div class="ol-card ol-search">
        <form action="{{ route('order_log.index') }}" method="GET" id="orderLogSearchForm">
            <div class="ol-search-wrap">
                <svg class="ol-search-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7" />
                    <path d="M21 21l-4.3-4.3" />
                </svg>
                <select name="order_id" id="order_id" class="form-control" required>
                    <option value=""></option>
                    @foreach ($ordersList as $o)
                    <!-- <option value="{{ $o->id }}" {{ (string) $selectedOrderId === (string) $o->id ? 'selected' : '' }}>
                        #{{ $o->id }}
                        @if ($o->order_no) - {{ $o->order_no }} @endif
                        @if ($o->invoice_no) ({{ $o->invoice_no }}) @endif
                    </option> -->
                    <option value="{{ $o->id }}" {{ (string) $selectedOrderId === (string) $o->id ? 'selected' : '' }}>
                        {{ $o->order_no ?: '#' . $o->id }}@if (optional($o->organizationDetails)->organization_name) - {{ $o->organizationDetails->organization_name }}@endif
                    </option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- @if ($order)
        <button type="button" class="ol-full-log" onclick="window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' })">
            Full Activity Log
        </button>
        @endif -->
    </div>

    @if ($order)
    <div class="ol-grid">

        {{-- Card 1: Order Details --}}
        <div class="ol-card">
            <h3 class="ol-title">Order Details</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_no']) }}"
                data-label="Order #">
                <div class="ol-label">Order #</div>
                <div class="ol-value">{{ $order->order_no ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_status_id']) }}"
                data-label="Status">
                <div class="ol-label">Status</div>
                <div class="ol-value">
                    <span class="ol-pill">{{ optional($order->statusDetails)->status_name ?: 'Not Set' }}</span>
                </div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'organization_id']) }}"
                data-label="Organization">
                <div class="ol-label">Organization</div>
                <div class="ol-value">{{ optional($order->organizationDetails)->organization_name ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'user_id']) }}"
                data-label="Sales Rep">
                <div class="ol-label">Sales Rep</div>
                <div class="ol-value">{{ optional($order->userDetails)->name ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_procesing_user_id']) }}"
                data-label="Order Processing Rep">
                <div class="ol-label">Order Processing Rep</div>
                <div class="ol-value">{{ optional($order->orderProcessingUserDetails)->name ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            @if ($order->is_reordered == 1)
            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_ref_no']) }}"
                data-label="Order Reference #">
                <div class="ol-label">Order Reference #</div>
                <div class="ol-value">{{ $order->order_ref_no ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>
            @endif

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'discount_hidation']) }}"
                data-label="Discount">
                <div class="ol-label">Discount</div>
                <div class="ol-value">{{ $order->discount_hidation == 1 ? 'Yes' : 'No' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'plorder']) }}"
                data-label="White Labeling">
                <div class="ol-label">White Labeling</div>
                <div class="ol-value">{{ $order->plorder == 1 ? 'Yes' : 'No' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'write_off_order']) }}"
                data-label="Write-Off Order">
                <div class="ol-label">Write-Off Order</div>
                <div class="ol-value">{{ $order->write_off_order == 1 ? 'Yes' : 'No' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Card 2: Shipping --}}
        @php
        $methodName = 'Standard';
        if ($order->address_type == 1) $methodName = 'Direct Ship to Customers';
        elseif ($order->address_type == 2) $methodName = 'Bulk Ship to Coach';
        elseif ($order->address_type == 3) $methodName = 'Pick Up';
        elseif ($order->address_type == 4) $methodName = 'Direct & Pick Up';

        $defaultReceiverName = html_entity_decode(
        trim(($order->contactDetails->first_name ?? '') . ' ' . ($order->contactDetails->last_name ?? '')),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
        );
        $primaryReceiverName = !empty(trim($order->contactDetails->receiver_name ?? ''))
        ? $order->contactDetails->receiver_name
        : $defaultReceiverName;
        $secondaryReceiverName = !empty(trim($order->contactDetails->receiver_name2 ?? ''))
        ? $order->contactDetails->receiver_name2
        : $defaultReceiverName;

        if ($order->is_new_shipping_address == 1 && !empty(trim($order->receiver_name ?? ''))) {
        $displayReceiverName = $order->receiver_name;
        } elseif ($order->is_new_shipping_address == 3) {
        $displayReceiverName = $secondaryReceiverName;
        } elseif ($order->is_new_shipping_address == 2) {
        $displayReceiverName = $primaryReceiverName;
        } else {
        $displayReceiverName = $defaultReceiverName;
        }

        if ($order->is_new_shipping_address == 1) {
        $shippingAddrTypeLabel = 'New Address';
        $addressLine1 = $order->apartment ?: $order->street;
        $addressLine2 = ($order->apartment && $order->street) ? $order->street : '';
        $cityStateZip = trim(($order->city ?? '') . ' ' . ($order->state ?? '') . ' ' . ($order->postal_code ?? ''));
        $country = $order->country ?: '';
        $phone = $order->phone_no ?: 'Not Set';
        $email = $order->email ?: 'Not Set';
        } elseif ($order->is_new_shipping_address == 3) {
        $shippingAddrTypeLabel = 'Secondary';
        $addressLine1 = $order->contactDetails->apartment2 ?? '';
        $addressLine2 = $order->contactDetails->shipping_street_2 ?? '';
        $cityStateZip = trim(($order->contactDetails->shipping_city_2 ?? '') . ' ' . ($order->contactDetails->shipping_state_2 ?? '') . ' ' . ($order->contactDetails->shipping_zip_2 ?? ''));
        $country = $order->contactDetails->shipping_country_2 ?? '';
        $phone = $order->contactDetails->phone_no ?? 'Not Set';
        $email = $order->contactDetails->email ?? 'Not Set';
        } else {
        $shippingAddrTypeLabel = 'Primary';
        $addressLine1 = $order->contactDetails->apartment ?? '';
        $addressLine2 = $order->contactDetails->shipping_street ?? '';
        $cityStateZip = trim(($order->contactDetails->shipping_city ?? '') . ' ' . ($order->contactDetails->shipping_state ?? '') . ' ' . ($order->contactDetails->shipping_zip ?? ''));
        $country = $order->contactDetails->shipping_country ?? '';
        $phone = $order->contactDetails->phone_no ?? 'Not Set';
        $email = $order->contactDetails->email ?? 'Not Set';
        }
        @endphp

        <div class="ol-card">
            <h3 class="ol-title">Shipping</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'address_type']) }}"
                data-label="Shipping Method">
                <div class="ol-label">Shipping Method</div>
                <div class="ol-value">{{ $methodName }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'contact_id']) }}"
                data-label="Customer Name">
                <div class="ol-label">Customer Name</div>
                <div class="ol-value">
                    {{ trim((optional($order->contactDetails)->first_name ?? '') . ' ' . (optional($order->contactDetails)->last_name ?? '')) ?: 'Not Set' }}
                </div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'is_new_shipping_address']) }}"
                data-label="Shipping Address">
                <div class="ol-label">Shipping Address</div>
                <div class="ol-value">{{ $shippingAddrTypeLabel }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => ($order->is_new_shipping_address == 1 ? 'receiver_name' : 'contact_id')]) }}"
                data-label="Receiver Name">
                <div class="ol-label">Receiver Name</div>
                <div class="ol-value">{{ $displayReceiverName ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => ($order->is_new_shipping_address == 1 ? 'street' : 'contact_id')]) }}"
                data-label="Address">
                <div class="ol-label">Address</div>
                <div class="ol-value">
                    @if ($addressLine1 && $addressLine1 !== '--') <div>{{ $addressLine1 }}</div> @endif
                    @if ($addressLine2 && $addressLine2 !== '--') <div>{{ $addressLine2 }}</div> @endif
                    @if ($cityStateZip) <div>{{ $cityStateZip }}</div> @endif
                    @if ($country && $country !== '--') <div>{{ $country }}</div> @endif
                    @if (!$addressLine1 && !$addressLine2 && !$cityStateZip && !$country) Not Set @endif
                </div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => ($order->is_new_shipping_address == 1 ? 'phone_no' : 'contact_id')]) }}"
                data-label="Phone Number">
                <div class="ol-label">Phone Number</div>
                <div class="ol-value">{{ $phone }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => ($order->is_new_shipping_address == 1 ? 'email' : 'contact_id')]) }}"
                data-label="Email">
                <div class="ol-label">Email</div>
                <div class="ol-value">{{ $email }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Card 3: Timeline --}}
        <div class="ol-card">
            <h3 class="ol-title">Timeline</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'open_date']) }}"
                data-label="Quote Created Date">
                <div class="ol-label">Quote Created Date</div>
                <div class="ol-value">{{ $order->open_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'due_date']) }}"
                data-label="In-Hand Due Date">
                <div class="ol-label">In-Hand Due Date</div>
                <div class="ol-value">{{ $order->due_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'est_delivery_date']) }}"
                data-label="Est. Delivery Date">
                <div class="ol-label">Est. Delivery Date</div>
                <div class="ol-value">{{ $order->est_delivery_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'ex_factory_date']) }}"
                data-label="Ex Factory Date">
                <div class="ol-label">Ex Factory Date</div>
                <div class="ol-value">{{ $order->ex_factory_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'production_date']) }}"
                data-label="Sent to Production">
                <div class="ol-label">Sent to Production</div>
                <div class="ol-value">{{ $order->production_date ?: 'Not in production' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row">
                <div class="ol-label">Test Print Due Date</div>
                <div class="ol-value">{{ $Order_test_print_due_date ?: 'Not Set' }}</div>
                <div class="ol-hist"></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'factory_confirmation_date']) }}"
                data-label="Factory Confirmation">
                <div class="ol-label">Factory Confirmation</div>
                <div class="ol-value">{{ $order->factory_confirmation_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'actual_delivery_date']) }}"
                data-label="Actual Delivery Date">
                <div class="ol-label">Actual Delivery Date</div>
                <div class="ol-value">{{ $order->actual_delivery_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>

            @if (!($order->order_type == 0 || ($order->order_type == 1 && $order->address_type == 2)))
            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'encore_packing_date']) }}"
                data-label="Encore Packing Date">
                <div class="ol-label">Encore Packing Date</div>
                <div class="ol-value">{{ $order->encore_packing_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>
            @endif
        </div>

        {{-- Order Description (Full Width) --}}
        <div class="ol-card ol-span">
            <h3 class="ol-title">Order Description</h3>
            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_description']) }}"
                data-label="Order Description">
                <div class="ol-value only">{{ $order->order_description ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Items Table (Full Width) --}}
        @php
        $hasTestPrint = false;
        foreach ($order->orderItems as $itemCheck) {
        if (!empty($itemCheck->test_print_due_date)) {
        $hasTestPrint = true;
        break;
        }
        }
        @endphp

        <div class="ol-card ol-span">
            <h3 class="ol-title">Items</h3>
            <div class="table-responsive">
                <table class="ol-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 40px;">#</th>
                            <th class="text-center" style="width: 45px;"><i class="fa fa-eye" title="View Item Activity Log"></i></th>
                            <th>ITEM</th>
                            <th>STATUS</th>
                            <th>EST. DELIVERY</th>
                            @if ($hasTestPrint)
                            <th>TEST PRINT DUE DATE</th>
                            @endif
                            <th>FACTORY CODE</th>
                            <th>FABRIC</th>
                            <th>EMBELLISHMENT</th>
                            <th class="num">QTY</th>
                            @can('show order price')
                            <th class="num">UNIT PRICE ($)</th>
                            <th class="num">TOTAL ($)</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($order->orderItems as $idx => $orderItem)
                        @php
                        $orderItemProduct = $subProducts->where('sub_product_no', $orderItem->sub_product_no)->first();
                        $product_name = empty($orderItem->display_name)
                        ? ($orderItemProduct ? $orderItemProduct->product_name : optional($orderItem->productDetails)->product_name)
                        : $orderItem->display_name;

                        $item_attributes = '';
                        if (isset($orderItem->orderItemAttributes)) {
                        foreach ($orderItem->orderItemAttributes as $attr) {
                        $attrName = $attr['attribute']['attribute_name'] ?? '';
                        if ($attrName) {
                        $item_attributes = $item_attributes === '' ? $attrName : ($item_attributes . ', ' . $attrName);
                        }
                        }
                        }
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="text-center">
                                <a href="{{ route('order_log.item', ['orderId' => $order->id, 'orderItemId' => $orderItem->id]) }}"
                                    target="_blank"
                                    class="ol-eye-btn"
                                    title="Open Item Activity Log in new tab">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </td>
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'display_name']) }}"
                                data-label="Item ({{ $product_name }})">
                                <strong>{{ $product_name ?: 'Not Set' }}</strong>
                                @if ($item_attributes)
                                <div class="text-muted small">{{ $item_attributes }}</div>
                                @endif
                            </td>
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'order_status_id']) }}"
                                data-label="Status (Item #{{ $orderItem->id }})">
                                <span class="ol-pill">{{ optional($orderItem->statusDetails)->status_name ?: 'Not Set' }}</span>
                            </td>
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'est_delivery_date']) }}"
                                data-label="Est Delivery (Item #{{ $orderItem->id }})">
                                {{ $orderItem->est_delivery_date ?: 'Not Set' }}
                            </td>
                            @if ($hasTestPrint)
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'test_print_due_date']) }}"
                                data-label="Test Print Due Date (Item #{{ $orderItem->id }})">
                                {{ $orderItem->test_print_due_date ?: 'Not Set' }}
                            </td>
                            @endif
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'factory_id']) }}"
                                data-label="Factory (Item #{{ $orderItem->id }})">
                                {{ optional($orderItem->factoryDetails)->factory_code ?? optional($orderItem->factoryDetails)->factory_name ?? 'Not Set' }}
                            </td>
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'fabric_id']) }}"
                                data-label="Fabric (Item #{{ $orderItem->id }})">
                                {{ optional($orderItem->fabricDetails)->fabric_name ?: 'Not Set' }}
                            </td>
                            <td class="has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'embellishment_type_id']) }}"
                                data-label="Embellishment (Item #{{ $orderItem->id }})">
                                {{ optional($orderItem->embellishmentDetails)->embellishment_name ?: 'Not Set' }}
                            </td>
                            <td class="num has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'qty']) }}"
                                data-label="Qty (Item #{{ $orderItem->id }})">
                                {{ $orderItem->qty }}
                            </td>
                            @can('show order price')
                            <td class="num has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'unit_price']) }}"
                                data-label="Unit Price (Item #{{ $orderItem->id }})">
                                {{ number_format((float)$orderItem->unit_price, 2) }}
                            </td>
                            <td class="num has-history js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'total']) }}"
                                data-label="Total (Item #{{ $orderItem->id }})">
                                {{ number_format((float)$orderItem->total, 2) }}
                            </td>
                            @endcan
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-3 text-muted">No order items found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Payment Summary (Full Width) --}}
        <!-- @can('show order price')
        <div class="ol-card ol-span">
            <h3 class="ol-title">Payment Summary</h3>

            <div class="row">
                <div class="col-md-6">
                    <div class="ol-row">
                        <div class="ol-label">Total Studio Item Qty</div>
                        <div class="ol-value">{{ $totalStudioItemQty }}</div>
                        <div class="ol-hist"></div>
                    </div>
                    <div class="ol-row">
                        <div class="ol-label">Total Item Qty</div>
                        <div class="ol-value">{{ $totalItemQty }}</div>
                        <div class="ol-hist"></div>
                    </div>
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'sub_total']) }}"
                        data-label="Invoice amount">
                        <div class="ol-label">Invoice Amount ($)</div>
                        <div class="ol-value">{{ number_format((float)$order->sub_total, 2) }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'artwork']) }}"
                        data-label="Artwork & other fees">
                        <div class="ol-label">Artwork &amp; Other Fees ($)</div>
                        <div class="ol-value">{{ number_format((float)$order->artwork, 2) }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    @if ($order->discount_hidation == 1 || (float)$order->discount > 0)
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'discount']) }}"
                        data-label="Discount">
                        <div class="ol-label">Discount ({{ $order->discountType == 1 ? '%' : '$' }})</div>
                        <div class="ol-value">{{ $order->discount }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    @endif
                </div>

                <div class="col-md-6">
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'sales_tax']) }}"
                        data-label="Sales Tax">
                        <div class="ol-label">Sales Tax ($) ({{ $order->sales_tax_rate ?? 0 }}%)</div>
                        <div class="ol-value">{{ number_format((float)$order->sales_tax, 2) }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'shipping']) }}"
                        data-label="Shipping Fee">
                        <div class="ol-label">Shipping Fee ($)</div>
                        <div class="ol-value">{{ number_format((float)$order->shipping, 2) }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'order_total']) }}"
                        data-label="Grand Total">
                        <div class="ol-label"><strong>Grand Total ($)</strong></div>
                        <div class="ol-value"><strong>{{ number_format((float)$order->order_total, 2) }}</strong></div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    <div class="ol-row">
                        <div class="ol-label">Paid Amount ($)</div>
                        <div class="ol-value">{{ number_format((float)$payment, 2) }}</div>
                        <div class="ol-hist"></div>
                    </div>
                    <div class="ol-row has-history js-order-log-history"
                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'order', 'recordId' => $order->id, 'field' => 'processing_fee']) }}"
                        data-label="Paid processing fees">
                        <div class="ol-label">Paid Processing Fees ($)</div>
                        <div class="ol-value">{{ number_format((float)$processingFee, 2) }}</div>
                        <div class="ol-hist"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l3.5 2" /></svg></div>
                    </div>
                    @if ($paymentStatus == 1)
                    <div class="ol-row">
                        <div class="ol-label"><strong>Balance Invoice Amount ($)</strong></div>
                        <div class="ol-value"><strong>{{ number_format((float)$balnceToBePaid, 2) }}</strong></div>
                        <div class="ol-hist"></div>
                    </div>
                    @endif
                    <div class="ol-row">
                        <div class="ol-label">Payment Status</div>
                        <div class="ol-value">
                            @if ($paymentStatus == 0)
                            <span class="badge badge-secondary">Pending</span>
                            @elseif ($paymentStatus == 1)
                            <span class="badge badge-warning">Partial</span>
                            @elseif ($paymentStatus == 2)
                            <span class="badge badge-success">Paid</span>
                            @endif
                        </div>
                        <div class="ol-hist"></div>
                    </div>
                </div>
            </div>
        </div>
        @endcan -->

    </div>
    @else
    <div class="ol-card text-center py-5">
        <div class="text-muted">
            <i class="fa fa-search fa-3x mb-3 text-secondary"></i>
            <h5>Please select an order above to view its activity logs</h5>
        </div>
    </div>
    @endif
</div>

{{-- Audit History Modal --}}
<div class="modal fade" id="orderLogHistoryModal" tabindex="-1" role="dialog"
    aria-labelledby="orderLogHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderLogHistoryModalLabel">Field History</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="orderLogHistoryBody"></div>
        </div>
    </div>
</div>

<script>
    $(function() {
        if ($.fn.select2) {
            $('#order_id').select2({
                width: '100%',
                placeholder: 'Search Order ID, Order No, or Invoice No',
                allowClear: true
            }).on('change', function() {
                if ($(this).val()) {
                    $('#orderLogSearchForm').submit();
                }
            });
        }

        $(document).on('click', '.js-order-log-history', function() {
            var url = $(this).data('url');
            var label = $(this).data('label');

            if (!url) return;

            $('#orderLogHistoryModalLabel').text(label + ' History');
            $('#orderLogHistoryBody').html('<p class="text-muted mb-0"><i class="fa fa-spinner fa-spin"></i> Loading history...</p>');
            $('#orderLogHistoryModal').modal('show');

            $.get(url)
                .done(function(html) {
                    $('#orderLogHistoryBody').html(html);
                })
                .fail(function(xhr) {
                    var message = xhr.status === 403 ?
                        'Permission not granted.' :
                        'Could not load this field history.';
                    $('#orderLogHistoryBody').html(
                        $('<p class="text-danger mb-0">').text(message)
                    );
                });
        });
    });
</script>
@endsection