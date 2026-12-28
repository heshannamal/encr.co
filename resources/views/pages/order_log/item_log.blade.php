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
        min-width: 0;
    }

    .ol-title {
        font-size: 17px;
        font-weight: 700;
        color: #111;
        margin: 0 0 1rem;
    }

    .ol-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }

    .ol-span {
        grid-column: 1 / -1;
    }

    .ol-row {
        display: flex;
        align-items: center;
        padding: .72rem .35rem;
        border-bottom: 1px solid #e5e7eb;
        min-height: 44px;
        cursor: default;
        transition: background-color .15s ease;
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
        font-size: 13px;
        padding-right: .5rem;
    }

    .ol-value {
        flex: 1;
        color: #111827;
        font-size: 13px;
        font-weight: 500;
        overflow-wrap: anywhere;
        padding-right: .5rem;
    }

    .ol-hist {
        flex: 0 0 auto;
        min-width: 24px;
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

    .ol-pill {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 10px;
        background: #e0f2fe;
        color: #0369a1;
        font-size: 12px;
        font-weight: 600;
    }

    .ol-df-nav {
        border-right: 1px solid #e5e7eb;
        padding-right: 0;
    }

    .ol-df-nav .nav-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #6b7280;
        font-size: 12px;
        font-weight: 600;
        padding: .75rem 1rem;
        border-radius: 0;
        border-right: 2px solid transparent;
        text-transform: uppercase;
    }

    .ol-df-nav .nav-link.active {
        color: #111;
        font-weight: 700;
        background: transparent;
        border-right: 2px solid #111;
    }

    .ol-df-box {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        border-radius: 4px;
        padding: .85rem 1rem;
        background: #fafafa;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
    }

    .ol-df-box:hover {
        border-color: #17a589;
        background: #f4fbf9;
    }

    .ol-df-box .text-truncate {
        max-width: 100%;
    }

    .ol-roster-tabs {
        border-bottom: 1px solid #e5e7eb;
        margin-bottom: 1rem;
    }

    .ol-roster-tabs .nav-link {
        font-size: 12px;
        font-weight: 700;
        color: #6b7280;
        padding: .6rem 1.1rem;
        border: 0;
        border-bottom: 2px solid transparent;
    }

    .ol-roster-tabs .nav-link.active {
        color: #17a589;
        border-bottom: 2px solid #17a589;
        background: transparent;
    }

    .ol-card .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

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
        padding: .7rem .75rem;
        white-space: nowrap;
        border: 0;
    }

    .ol-table tbody td {
        padding: .65rem .75rem;
        border-bottom: 1px solid #e5e7eb;
        font-size: 12.5px;
        color: #111827;
        vertical-align: middle;
    }

    .ol-table tbody td.has-history {
        cursor: pointer;
    }

    .ol-table tbody td.has-history:hover {
        background: #f4fbf9;
    }

    .numseq-cell {
        min-width: 28px;
        height: 28px;
        text-align: center;
        padding: 2px !important;
        font-size: 12px;
    }

    #number_pane .table-responsive {
        overflow: visible;
    }

    #number_pane .ol-table,
    #number_pane .ol-table tbody {
        display: block;
        width: 100%;
        border: 0;
    }

    #number_pane .ol-table thead {
        display: none;
    }

    #number_pane .ol-table tbody th,
    #number_pane .ol-table tbody td {
        border: 0 !important;
        box-sizing: border-box;
    }

    #number_pane .ol-table tbody tr:nth-child(odd) {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 12px;
        padding: 1rem 1.25rem .6rem;
        background: #fff;
        border: 1px solid #e6e9ef;
        border-radius: 12px 12px 0 0;
    }

    #number_pane .ol-table tbody tr:nth-child(odd):first-child {
        margin-top: 0;
    }

    #number_pane .ol-table tbody tr:nth-child(even) {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 0 1.25rem 1rem;
        background: #fff;
        border: 1px solid #e6e9ef;
        border-top: 0;
        border-radius: 0 0 12px 12px;
    }

    #number_pane .ol-table tbody tr:nth-child(even):not(:has(.numseq-cell:not(.text-muted))) {
        display: none;
    }

    #number_pane .ol-table tbody tr:nth-child(odd):has(+ tr:not(:has(.numseq-cell:not(.text-muted)))) {
        border-radius: 12px;
        padding-bottom: 1rem;
    }

    #number_pane .ol-table tbody tr:nth-child(odd)>th {
        flex: 0 0 auto;
        width: auto !important;
        text-align: left !important;
        background: transparent !important;
        padding: 0 !important;
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    #number_pane .ol-table tbody tr:nth-child(odd)>td:nth-child(2) {
        flex: 0 0 auto;
        width: auto !important;
        background: #fff1f1 !important;
        border: 1px solid #fecaca !important;
        border-radius: 999px;
        padding: 2px 10px !important;
        font-size: 11px;
        font-weight: 600;
        color: #ef4444;
    }

    #number_pane .ol-table tbody tr:nth-child(odd)>td:nth-child(2)::before {
        content: "Qty ";
        font-weight: 500;
    }

    #number_pane .ol-table tbody tr:nth-child(odd)::before {
        content: "Player Numbers";
        order: 1;
        flex: 0 0 100%;
        margin-top: 4px;
        font-size: 11px;
        font-weight: 500;
        color: #9aa3b2;
    }

    #number_pane .ol-table tbody td.numseq-cell {
        order: 2;
        display: flex;
        align-items: center;
        justify-content: center;
        flex: none;
        width: 32px;
        min-width: 32px;
        height: 32px;
        padding: 0 !important;
        font-size: 13px;
        font-weight: 600;
        color: #111827;
        background: #f1f3f6;
        border: 1px solid #e5e7eb !important;
        border-radius: 8px;
    }

    #number_pane .ol-table tbody td.numseq-cell.text-muted {
        color: transparent;
        background: #f6f7f9;
        border-color: #eef0f4 !important;
    }

    #number_pane .ol-table tbody td.numseq-cell:hover {
        background: #e8f7f0 !important;
        border-color: #3fc68a !important;
    }

    @media (max-width: 1199px) {
        .ol-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767px) {

        .header-layout {
            padding-top: 80px;
        }

        .header1 {
            margin-top: 10px;
        }

        .ol-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .ol-df-nav {
            border-right: 0;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 1rem;
        }

        #number_pane .ol-table tbody tr:nth-child(odd) {
            align-content: flex-start;
            padding: 0 .75rem .75rem;
            border-radius: 14px 14px 0 0;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
            background: linear-gradient(to bottom, #fff 52px, #f8f9fb 52px);
        }

        #number_pane .ol-table tbody tr:nth-child(even) {
            margin-top: -1px;
            padding: 0 .75rem .75rem;
            background: #f8f9fb;
            border-radius: 0 0 14px 14px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        }

        #number_pane .ol-table tbody tr:nth-child(odd):has(+ tr:not(:has(.numseq-cell:not(.text-muted)))) {
            border-radius: 14px;
            padding-bottom: .75rem;
        }

        #number_pane .ol-table tbody tr:nth-child(odd)>th {
            flex: 1 1 auto;
            height: 52px;
            display: flex;
            align-items: center;
            font-size: 15px;
        }

        #number_pane .ol-table tbody tr:nth-child(odd)>td:nth-child(2) {
            align-self: center;
            margin-left: auto;
        }

        #number_pane .ol-table tbody tr:nth-child(odd)::before {
            content: "PLAYER NUMBERS";
            font-weight: 600;
            letter-spacing: .04em;
        }

        #number_pane .ol-table tbody td.numseq-cell {
            width: 40px;
            min-width: 40px;
            height: 40px;
            font-weight: 400;
        }

        #number_pane .ol-table tbody td.numseq-cell.text-muted {
            display: none;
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
    }
</style>

@php
$orderItemProduct = $subProducts->where('sub_product_no', $orderItem->sub_product_no)->first();
$styleName = $orderItemProduct ? $orderItemProduct->product_name : optional($orderItem->productDetails)->product_name;
$patternCode = $orderItem->subProduct['pattern_code'] ?? ($orderItem->productDetails['pattern_code'] ?? 'Not Set');
$primaryFabric = optional($orderItem->fabricDetails)->fabric_name ?? 'Not Set';
$secondaryFabric = optional($orderItem->secFabricDetails)->fabric_name ?? 'Not Set';
$embellishmentName = optional($orderItem->embellishmentDetails)->embellishment_name ?? 'Not Set';
$factoryName = optional($orderItem->factoryDetails)->factory_code ?? optional($orderItem->factoryDetails)->factory_name ?? 'Not Set';
@endphp

<!-- <div class="container-fluid" style="padding-top: 1rem; padding-bottom: 4rem;"> -->
<div class="ol-page">
    @section('order-header')
    <span>Item Activity Logs</span>
    @endsection
    {{-- Top Back Link --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="{{ route('order_log.index', ['order_id' => $order->id]) }}" class="btn btn-sm btn-outline-secondary" style="background: #fff;">
            <i class="fa fa-arrow-left mr-1"></i> Back to Order Activities (#{{ $order->order_no ?? $order->id }})
        </a>
        <!-- <span class="text-muted small">
            {{ $orderItem->is_studio_item == 1 ? 'Studio Item' : 'Item' }} #{{ $orderItem->item_no }} &mdash; Click any field with a clock icon to view history
        </span> -->
    </div>

    <div class="ol-grid">

        {{-- Card 1: General Details --}}
        <div class="ol-card">
            <h3 class="ol-title">General Details</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'sub_product_no']) }}"
                data-label="Style Name">
                <div class="ol-label">Style Name</div>
                <div class="ol-value">{{ $styleName ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            @can('show order price')
            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'unit_price']) }}"
                data-label="Unit Price">
                <div class="ol-label">Unit Price</div>
                <div class="ol-value">${{ number_format((float)$orderItem->unit_price, 2) }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>
            @endcan

            <div class="ol-row">
                <div class="ol-label">Pattern Code</div>
                <div class="ol-value">{{ $patternCode ?: 'Not Set' }}</div>
                <div class="ol-hist"></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'order_status_id']) }}"
                data-label="Item Status">
                <div class="ol-label">Item Status</div>
                <div class="ol-value">
                    <span class="ol-pill">{{ optional($orderItem->statusDetails)->status_name ?: 'Not Set' }}</span>
                </div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'display_name']) }}"
                data-label="Display Name">
                <div class="ol-label">Display Name</div>
                <div class="ol-value">{{ $orderItem->display_name ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>
        </div>

        {{-- Card 2: Fabrics Details --}}
        <div class="ol-card">
            <h3 class="ol-title">Fabrics Details</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'fabric_id']) }}"
                data-label="Primary Fabric">
                <div class="ol-label">Primary Fabric</div>
                <div class="ol-value">{{ $primaryFabric }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'secondary_fabric_id']) }}"
                data-label="Secondary Fabric">
                <div class="ol-label">Secondary Fabric</div>
                <div class="ol-value">{{ $secondaryFabric }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'embellishment_type_id']) }}"
                data-label="Embellishment">
                <div class="ol-label">Embellishment</div>
                <div class="ol-value">{{ $embellishmentName }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'factory_id']) }}"
                data-label="Factory">
                <div class="ol-label">Factory</div>
                <div class="ol-value">{{ $factoryName }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>
        </div>

        {{-- Card 3: Attributes Details --}}
        <div class="ol-card">
            <h3 class="ol-title">Attributes Details</h3>

            @if ($orderItem->orderItemAttributes && $orderItem->orderItemAttributes->isNotEmpty())
            @foreach ($orderItem->orderItemAttributes as $itemAttr)
            @if (optional($itemAttr->attribute)->attribute_name)
            <div class="ol-row">
                <div class="ol-label">Attribute</div>
                <div class="ol-value">{{ $itemAttr->attribute->attribute_name }}</div>
                <div class="ol-hist"></div>
            </div>
            @endif
            @endforeach
            @else
            <div class="ol-row">
                <div class="ol-label">Attributes</div>
                <div class="ol-value">Not Set</div>
                <div class="ol-hist"></div>
            </div>
            @endif
        </div>

        {{-- Card 4: Customer Details --}}
        <div class="ol-card">
            <h3 class="ol-title">Customer Details</h3>

            <div class="ol-row">
                <div class="ol-label">Team Name</div>
                <div class="ol-value">{{ optional($order->organizationDetails)->organization_name ?: 'Not Set' }}</div>
                <div class="ol-hist"></div>
            </div>

            <div class="ol-row">
                <div class="ol-label">Shipping Receipt</div>
                <div class="ol-value">
                    {{ trim((optional($order->contactDetails)->title_name ?? '') . ' ' . (optional($order->contactDetails)->first_name ?? '') . ' ' . (optional($order->contactDetails)->last_name ?? '')) ?: 'Not Set' }}
                </div>
                <div class="ol-hist"></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'ex_factory_id']) }}"
                data-label="Ex-Factory Address">
                <div class="ol-label">Ex-Factory Address</div>
                <div class="ol-value">
                    @if ($orderItem->ex_factory_id == 0)
                    Same as Customer Address
                    @else
                    {{ optional($orderItem->exFactoryDetails)->ex_factory_name ?: 'Custom Address #' . $orderItem->ex_factory_id }}
                    @endif
                </div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row">
                <div class="ol-label">Phone Number</div>
                <div class="ol-value">{{ optional($order->contactDetails)->phone_no ?: 'Not Set' }}</div>
                <div class="ol-hist"></div>
            </div>

            <div class="ol-row">
                <div class="ol-label">Email</div>
                <div class="ol-value">{{ optional($order->contactDetails)->email ?: 'Not Set' }}</div>
                <div class="ol-hist"></div>
            </div>
        </div>

        {{-- Card 5: Timeline --}}
        <div class="ol-card">
            <h3 class="ol-title">Timeline</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'in_hand_due_date']) }}"
                data-label="Customer In Hand Date">
                <div class="ol-label">Customer In Hand Date</div>
                <div class="ol-value">{{ $orderItem->in_hand_due_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'est_delivery_date']) }}"
                data-label="Est. Delivery Date">
                <div class="ol-label">Est. Delivery Date</div>
                <div class="ol-value">{{ $orderItem->est_delivery_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'ex_factory_date']) }}"
                data-label="Ex-Factory Date">
                <div class="ol-label">Ex-Factory Date</div>
                <div class="ol-value">{{ $orderItem->ex_factory_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'test_print_due_date']) }}"
                data-label="Test Print Due Date">
                <div class="ol-label">Test Print Due Date</div>
                <div class="ol-value">{{ $orderItem->test_print_due_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'encore_packing_date']) }}"
                data-label="Encore Packing Date">
                <div class="ol-label">Encore Packing Date</div>
                <div class="ol-value">{{ $orderItem->encore_packing_date ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>
        </div>

        {{-- Card 6: Item Tracking Details --}}
        <div class="ol-card">
            <h3 class="ol-title">Item Tracking Details</h3>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'tracking_no']) }}"
                data-label="Tracking No">
                <div class="ol-label">Tracking No</div>
                <div class="ol-value">{{ $orderItem->tracking_no ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>

            <div class="ol-row has-history js-order-log-history"
                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item', 'recordId' => $orderItem->id, 'field' => 'tracking_link']) }}"
                data-label="Tracking Link">
                <div class="ol-label">Tracking Link</div>
                <div class="ol-value">{{ $orderItem->tracking_link ?: 'Not Set' }}</div>
                <div class="ol-hist"><svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M12 6v6l3.5 2" />
                    </svg></div>
            </div>
        </div>

        {{-- Design Files (Full Width) --}}
        @php
        $techPackFiles = $orderItem->orderItemFiles->pluck('tech_pack_files')->filter()->values();
        $techPackImages = $orderItem->orderItemFiles->pluck('tech_pack_images')->filter()->values();
        $testPrintImages = $orderItem->orderItemFiles->pluck('test_print_images')->filter()->values();
        $rawPhotos = $orderItem->orderItemFiles->pluck('product_picture_raw_images')->filter()->values();
        $editedPhotos = $orderItem->orderItemFiles->pluck('product_picture_edited_images')->filter()->values();
        @endphp

        <div class="ol-card ol-span">
            <h3 class="ol-title">Design Files</h3>

            <div class="row">
                <div class="col-lg-2 ol-df-nav">
                    <div class="nav flex-column nav-pills" id="designFilesTab" role="tablist" aria-orientation="vertical">
                        <a class="nav-link active" id="tech-pack-tab" data-toggle="pill" href="#tech_pack_pane" role="tab" aria-controls="tech_pack_pane" aria-selected="true">
                            <span>TECH PACK</span>
                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M12 6v6l3.5 2" />
                                </svg></span>
                        </a>
                        <a class="nav-link" id="test-print-tab" data-toggle="pill" href="#test_print_pane" role="tab" aria-controls="test_print_pane" aria-selected="false">
                            <span>TEST PRINT</span>
                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M12 6v6l3.5 2" />
                                </svg></span>
                        </a>
                        <a class="nav-link" id="product-photos-tab" data-toggle="pill" href="#product_photos_pane" role="tab" aria-controls="product_photos_pane" aria-selected="false">
                            <span>PRODUCT PHOTOS</span>
                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M12 6v6l3.5 2" />
                                </svg></span>
                        </a>
                    </div>
                </div>

                <div class="col-lg-10">
                    <div class="tab-content" id="designFilesTabContent">
                        {{-- TECH PACK --}}
                        <div class="tab-pane fade show active" id="tech_pack_pane" role="tabpanel" aria-labelledby="tech-pack-tab">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <div class="ol-df-box js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item_file', 'recordId' => $orderItem->id, 'field' => 'tech_pack_files']) }}"
                                        data-label="Tech Pack Files">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong style="font-size: 13px;">Tech Pack Files (PDF)</strong>
                                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                                    <circle cx="12" cy="12" r="10" />
                                                    <path d="M12 6v6l3.5 2" />
                                                </svg></span>
                                        </div>
                                        @if ($techPackFiles->isNotEmpty())
                                        @foreach ($techPackFiles as $file)
                                        <div class="text-truncate small"><i class="fa fa-file-pdf text-danger mr-1"></i>{{ basename($file) }}</div>
                                        @endforeach
                                        @else
                                        <span class="text-muted small">No Tech Pack files uploaded.</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6 mb-2">
                                    <div class="ol-df-box js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item_file', 'recordId' => $orderItem->id, 'field' => 'tech_pack_images']) }}"
                                        data-label="Tech Pack Images">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong style="font-size: 13px;">Tech Pack Images (JPG)</strong>
                                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                                    <circle cx="12" cy="12" r="10" />
                                                    <path d="M12 6v6l3.5 2" />
                                                </svg></span>
                                        </div>
                                        @if ($techPackImages->isNotEmpty())
                                        @foreach ($techPackImages as $img)
                                        <div class="text-truncate small"><i class="fa fa-image text-info mr-1"></i>{{ basename($img) }}</div>
                                        @endforeach
                                        @else
                                        <span class="text-muted small">No Tech Pack images uploaded.</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- TEST PRINT --}}
                        <div class="tab-pane fade" id="test_print_pane" role="tabpanel" aria-labelledby="test-print-tab">
                            <div class="ol-df-box js-order-log-history"
                                data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item_file', 'recordId' => $orderItem->id, 'field' => 'test_print_images']) }}"
                                data-label="Test Print Images">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong style="font-size: 13px;">Test Print Images (JPG)</strong>
                                    <span class="ol-hist"><svg viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="10" />
                                            <path d="M12 6v6l3.5 2" />
                                        </svg></span>
                                </div>
                                @if ($testPrintImages->isNotEmpty())
                                @foreach ($testPrintImages as $img)
                                <div class="text-truncate small"><i class="fa fa-image text-info mr-1"></i>{{ basename($img) }}</div>
                                @endforeach
                                @else
                                <span class="text-muted small">No Test Print images uploaded.</span>
                                @endif
                            </div>
                        </div>

                        {{-- PRODUCT PHOTOS --}}
                        <div class="tab-pane fade" id="product_photos_pane" role="tabpanel" aria-labelledby="product-photos-tab">
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <div class="ol-df-box js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item_file', 'recordId' => $orderItem->id, 'field' => 'product_picture_raw_images']) }}"
                                        data-label="Product Raw Photos">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong style="font-size: 13px;">Raw Photos (JPG)</strong>
                                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                                    <circle cx="12" cy="12" r="10" />
                                                    <path d="M12 6v6l3.5 2" />
                                                </svg></span>
                                        </div>
                                        @if ($rawPhotos->isNotEmpty())
                                        @foreach ($rawPhotos as $img)
                                        <div class="text-truncate small"><i class="fa fa-image text-info mr-1"></i>{{ basename($img) }}</div>
                                        @endforeach
                                        @else
                                        <span class="text-muted small">No Raw photos uploaded.</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6 mb-2">
                                    <div class="ol-df-box js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'item_file', 'recordId' => $orderItem->id, 'field' => 'product_picture_edited_images']) }}"
                                        data-label="Product Edited Photos">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong style="font-size: 13px;">Edited Photos (JPG)</strong>
                                            <span class="ol-hist"><svg viewBox="0 0 24 24">
                                                    <circle cx="12" cy="12" r="10" />
                                                    <path d="M12 6v6l3.5 2" />
                                                </svg></span>
                                        </div>
                                        @if ($editedPhotos->isNotEmpty())
                                        @foreach ($editedPhotos as $img)
                                        <div class="text-truncate small"><i class="fa fa-image text-info mr-1"></i>{{ basename($img) }}</div>
                                        @endforeach
                                        @else
                                        <span class="text-muted small">No Edited photos uploaded.</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Item Roster (Full Width) --}}
        @php
        $productSizes = [31, 1, 2, 3, 4, 5, 6, 7, 8, 9, 26, 17, 18, 19, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25, 16, 28, 29];
        $orderItemDetails = $orderItem->orderItemDetails->sortBy(function ($item) use ($productSizes) {
        return array_search($item->sizeDetails['id'] ?? 0, $productSizes, true);
        });

        $numseqFields1 = [
        'numseq_one', 'numseq_two', 'numseq_three', 'numseq_four', 'numseq_five',
        'numseq_six', 'numseq_seven', 'numseq_eight', 'numseq_nine', 'numseq_ten',
        'numseq_eleven', 'numseq_twelve', 'numseq_thirteen', 'numseq_fourteen', 'numseq_fifteen',
        'numseq_sixteen', 'numseq_seventeen', 'numseq_eighteen', 'numseq_nineteen', 'numseq_twenty',
        'numseq_twenty_one', 'numseq_twenty_two', 'numseq_twenty_three', 'numseq_twenty_four', 'numseq_twenty_five'
        ];
        $numseqFields2 = [
        'numseq_twenty_six', 'numseq_twenty_seven', 'numseq_twenty_eight', 'numseq_twenty_nine', 'numseq_thirty',
        'numseq_thirty_one', 'numseq_thirty_two', 'numseq_thirty_three', 'numseq_thirty_four', 'numseq_thirty_five',
        'numseq_thirty_six', 'numseq_thirty_seven', 'numseq_thirty_eight', 'numseq_thirty_nine', 'numseq_forty',
        'numseq_forty_one', 'numseq_forty_two', 'numseq_forty_three', 'numseq_forty_four', 'numseq_forty_five',
        'numseq_forty_six', 'numseq_forty_seven', 'numseq_forty_eight', 'numseq_forty_nine', 'numseq_fifty'
        ];

        $totalRosterQty = $orderItemDetails->sum('qty');
        $totalBlanksQty = $orderItemDetails->sum('blanks');

        $hasPlayerNumberAttr = false;
        $hasPlayerNameAttr = false;
        if ($orderItem->orderItemAttributes) {
        foreach ($orderItem->orderItemAttributes as $ia) {
        $aName = strtolower(optional($ia->attribute)->attribute_name ?? '');
        if (str_contains($aName, 'player #') || str_contains($aName, 'individual number')) {
        $hasPlayerNumberAttr = true;
        }
        if (str_contains($aName, 'player name') || str_contains($aName, 'individual name')) {
        $hasPlayerNameAttr = true;
        }
        }
        }

        $hasAnyNumseq = $orderItemDetails->contains(function ($d) use ($numseqFields1, $numseqFields2) {
        foreach (array_merge($numseqFields1, $numseqFields2) as $f) {
        if (!empty($d->$f)) return true;
        }
        return false;
        });
        $hasAnyPlayer = $orderItemDetails->contains(function ($d) {
        return !empty($d->playerDetails) && !empty($d->playerDetails->name);
        });

        if (!$hasPlayerNumberAttr && !$hasPlayerNameAttr) {
        $hasPlayerNumberAttr = $hasAnyNumseq;
        $hasPlayerNameAttr = $hasAnyPlayer;
        }

        $showQtyTab = !$hasPlayerNumberAttr;
        $showNumberTab = $hasPlayerNumberAttr;
        $showNameTab = $hasPlayerNameAttr && ($hasAnyNumseq || $hasAnyPlayer);
        $qtyTabLabel = ($showNameTab && !$hasPlayerNumberAttr) ? 'SIZE QUANTITY' : 'QUANTITY';

        $activeRosterTab = $showQtyTab ? 'qty' : ($showNumberTab ? 'number' : 'name');
        @endphp

        <div class="ol-card ol-span">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="ol-title mb-0">Item Roster - Total Quantity: {{ $totalRosterQty ?: $totalBlanksQty }}</h3>
                <!-- <small class="text-muted">Click any quantity, number, or name cell to view history</small> -->
            </div>

            <ul class="nav nav-tabs ol-roster-tabs" id="rosterTabs" role="tablist">
                @if ($showQtyTab)
                <li class="nav-item">
                    <a class="nav-link {{ $activeRosterTab === 'qty' ? 'active' : '' }}" id="quantity-tab" data-toggle="tab" href="#quantity_pane" role="tab" aria-controls="quantity_pane" aria-selected="{{ $activeRosterTab === 'qty' ? 'true' : 'false' }}">
                        {{ $qtyTabLabel }}
                    </a>
                </li>
                @endif
                @if ($showNumberTab)
                <li class="nav-item">
                    <a class="nav-link {{ $activeRosterTab === 'number' ? 'active' : '' }}" id="number-tab" data-toggle="tab" href="#number_pane" role="tab" aria-controls="number_pane" aria-selected="{{ $activeRosterTab === 'number' ? 'true' : 'false' }}">
                        NUMBER ROSTER
                    </a>
                </li>
                @endif
                @if ($showNameTab)
                <li class="nav-item">
                    <a class="nav-link {{ $activeRosterTab === 'name' ? 'active' : '' }}" id="name-tab" data-toggle="tab" href="#name_pane" role="tab" aria-controls="name_pane" aria-selected="{{ $activeRosterTab === 'name' ? 'true' : 'false' }}">
                        NAME ROSTER
                    </a>
                </li>
                @endif
            </ul>

            <div class="tab-content" id="rosterTabContent">
                @if ($showQtyTab)
                <div class="tab-pane fade {{ $activeRosterTab === 'qty' ? 'show active' : '' }}" id="quantity_pane" role="tabpanel" aria-labelledby="quantity-tab">
                    <div class="table-responsive" style="max-width: 370px;">
                        <table class="ol-table">
                            <thead>
                                <tr>
                                    <th style="width: 60%;">SIZES</th>
                                    <th class="text-right" style="width: 40%;">QUANTITY</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($orderItemDetails as $detail)
                                @php
                                $displayQty = ($detail->blanks !== null && $detail->blanks !== '') ? $detail->blanks : $detail->qty;
                                $qtyField = ($detail->blanks !== null && $detail->blanks !== '') ? 'blanks' : 'qty';
                                @endphp
                                <tr>
                                    <td><strong>{{ optional($detail->sizeDetails)->size_name ?: '-' }}</strong></td>
                                    <td class="text-right has-history js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'roster', 'recordId' => $detail->id, 'field' => $qtyField]) }}"
                                        data-label="Size {{ optional($detail->sizeDetails)->size_name }} Qty">
                                        {{ $displayQty }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-3">No sizes found for this item.</td>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr style="background: #f3f4f6; font-weight: 700;">
                                    <td style="padding: .65rem .75rem;">TOTAL QTY</td>
                                    <td class="text-right" style="padding: .65rem .75rem;">{{ $totalBlanksQty ?: $totalRosterQty }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                @endif

                @if ($showNumberTab)
                <div class="tab-pane fade {{ $activeRosterTab === 'number' ? 'show active' : '' }}" id="number_pane" role="tabpanel" aria-labelledby="number-tab">
                    <div class="table-responsive">
                        <table class="ol-table table-bordered">
                            <thead>
                                <tr>
                                    <th style="width: 70px;" class="text-center">SIZES</th>
                                    <th style="width: 45px;" class="text-center">QTY</th>
                                    <th colspan="25" class="text-center">NUMBER SEQUENCE (1 - 25 &amp; 26 - 50)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orderItemDetails as $detail)
                                <tr>
                                    <th rowspan="2" class="text-center align-middle bg-light" style="width: 70px;">
                                        {{ optional($detail->sizeDetails)->size_name ?: '-' }}
                                    </th>
                                    <td rowspan="2" class="text-center align-middle font-weight-bold bg-light" style="width: 45px;">
                                        {{ $detail->qty }}
                                    </td>
                                    @foreach ($numseqFields1 as $f1)
                                    <td class="numseq-cell has-history js-order-log-history {{ !empty($detail->$f1) ? 'font-weight-bold' : 'text-muted' }}"
                                        style="{{ !empty($detail->$f1) ? 'background-color: #f0fdf4 !important;' : '' }}"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'roster', 'recordId' => $detail->id, 'field' => $f1]) }}"
                                        data-label="Size {{ optional($detail->sizeDetails)->size_name }} ({{ str_replace('numseq_', '#', $f1) }})">
                                        {{ $detail->$f1 ?: '-' }}
                                    </td>
                                    @endforeach
                                </tr>
                                <tr>
                                    @foreach ($numseqFields2 as $f2)
                                    <td class="numseq-cell has-history js-order-log-history {{ !empty($detail->$f2) ? 'font-weight-bold' : 'text-muted' }}"
                                        style="{{ !empty($detail->$f2) ? 'background-color: #f0fdf4 !important;' : '' }}"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'roster', 'recordId' => $detail->id, 'field' => $f2]) }}"
                                        data-label="Size {{ optional($detail->sizeDetails)->size_name }} ({{ str_replace('numseq_', '#', $f2) }})">
                                        {{ $detail->$f2 ?: '-' }}
                                    </td>
                                    @endforeach
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                @if ($showNameTab)
                {{-- NAME ROSTER --}}
                <div class="tab-pane fade {{ $activeRosterTab === 'name' ? 'show active' : '' }}" id="name_pane" role="tabpanel" aria-labelledby="name-tab">
                    @php
                    $fullNumseqFields = array_merge($numseqFields1, $numseqFields2);
                    $hasAnyPlayerNames = false;
                    @endphp
                    <div class="table-responsive" style="max-height: 550px; overflow-y: auto;">
                        <table class="ol-table table-bordered">
                            <thead>
                                <tr>
                                    <th>SIZE NAME</th>
                                    <th>NUMBER</th>
                                    <th>PLAYER NAME</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orderItemDetails as $detail)
                                @if ($detail->qty > 0 || $detail->blanks > 0)
                                @php
                                $playersBySeq = collect($detail->playerDetails ?? [])->keyBy('number_sequence');
                                @endphp
                                @foreach ($fullNumseqFields as $fieldKey => $seqField)
                                @if (isset($detail->$seqField) && $detail->$seqField !== '')
                                @php
                                $hasAnyPlayerNames = true;
                                $seqNum = $fieldKey + 1;
                                $playerObj = $playersBySeq->get($seqNum);
                                @endphp
                                <tr>
                                    <td><strong>{{ optional($detail->sizeDetails)->size_name ?: '-' }}</strong></td>
                                    <td class="has-history js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'roster', 'recordId' => $detail->id, 'field' => $seqField]) }}"
                                        data-label="Size {{ optional($detail->sizeDetails)->size_name }} (#{{ $seqNum }})">
                                        {{ $detail->$seqField }}
                                    </td>
                                    @if ($playerObj)
                                    <td class="has-history js-order-log-history"
                                        data-url="{{ route('order_log.history', ['orderId' => $order->id, 'type' => 'player', 'recordId' => $playerObj->id, 'field' => 'name']) }}"
                                        data-label="Player Name (Size {{ optional($detail->sizeDetails)->size_name }} #{{ $detail->$seqField }})">
                                        {{ $playerObj->name ?: 'Not Set' }}
                                    </td>
                                    @else
                                    <td class="text-muted">Not Set</td>
                                    @endif
                                </tr>
                                @endif
                                @endforeach
                                @endif
                                @endforeach
                                @unless ($hasAnyPlayerNames)
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No player numbers or names found for this item.</td>
                                </tr>
                                @endunless
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
        </div>

    </div>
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