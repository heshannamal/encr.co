@extends('layouts.app', ['activePage' => 'Team Stores', 'titlePage' => __('Team Stores')])

@section('sub-sidebar-content')

<style>
    .main_card {
        margin-top: 20px;
        border: unset;
        padding-bottom: 15px;
        border-radius: unset;
    }

    .share_btn {
        border: unset;
        background-color: transparent;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
        color: #B3B3B3;
    }

    .btn_section {
        margin-right: 15px;
        padding: 15px;
        padding-bottom: unset;
    }

    .product_report {
        font-size: 18px;
    }

    .card_div {
        padding: 15px;
        padding-bottom: 5px;
    }

    .manage_group_p {
        font-size: 11px;
        color: #717070;
        font-weight: 500;
        margin-bottom: unset;
    }

    .share_btn_div {
        border-right: 1px solid #DEDEDE;
        margin: 5px;
    }

    .total_qty_text {
        font-size: 10px;
        color: #B3B3B3;
        font-weight: 500;
        margin-bottom: unset;
    }

    .total_qty_text2 {
        font-size: 11px;
        color: #B3B3B3;
        font-weight: 500;
        margin-bottom: unset;
    }

    .includes {
        font-size: 11px;
        color: #717070;
        font-weight: 700;
        margin-bottom: unset;
    }

    .qty_div {
        margin-right: 5px;
    }

    .qty_div2 {
        margin-right: 10px;
        margin-left: 5px;
        border-right: 1px solid #DEDEDE;
        padding-right: 10px;
    }

    .date_div {
        margin-right: 5px;
        margin-left: 5px;
        padding-left: 5px;
        padding-right: 5px;
        border-radius: 8px;
    }

    .manufacturer_div {
        margin-right: 5px;
        margin-left: 5px;
        padding-left: 5px;
        padding-right: 5px;
        border-radius: 8px;
    }

    .symbol1 {
        font-size: 16px;
        font-weight: 100;
        line-height: 1.3;
        color: #B3B3B3;
        margin-bottom: unset;
    }

    .table_header_text {
        color: white;
        height: 40px;
    }

    .table_body {
        color: #4E4C4C;
        height: 40px;
    }

    .se-pre-con {
        position: fixed;
        left: 0px;
        top: 0px;
        width: 100%;
        height: 100%;
        z-index: 9999;
        background: url("{{ asset('argon') }}/img/loader/Spinner-1s-200px.gif") center no-repeat #ffffff99;
        display: none;
    }

    .view-order {
        cursor: pointer;
    }

    .mobile-product-cards {
        display: none;
    }

    @media (max-width: 767px) {
        .bg-box.container-fluid.fix-nav.header-layout {
            margin-bottom: 0 !important;
        }

        .product_table_wrapper {
            height: auto !important;
            padding-left: 0 !important;
            overflow-x: visible !important;
        }

        #product_report_table {
            display: none !important;
        }

        .main_card {
            background: #fff !important;
            border-radius: 14px !important;
            width: auto !important;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08) !important;
        }

        .mobile-product-cards {
            display: block !important;
            margin-top: 12px !important;
        }

        .mp-card {
            background: #fff !important;
            border-radius: 14px !important;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08) !important;
            margin-bottom: 12px !important;
            width: 100% !important;
            box-sizing: border-box !important;
            /* NOTE: no overflow:hidden here - it clipped the expanded body */
        }

        .mp-card-header {
            display: flex !important;
            align-items: center !important;
            padding: 12px !important;
            cursor: pointer !important;
            border-radius: 14px !important;
        }

        .mp-card-img {
            width: 48px !important;
            height: 48px !important;
            border-radius: 8px !important;
            object-fit: cover !important;
            background: #F3F3F3 !important;
            margin-right: 12px !important;
            flex-shrink: 0 !important;
        }

        .mp-card-title-wrap {
            flex: 1 1 auto !important;
            min-width: 0 !important;
        }

        .mp-card-title {
            font-size: 15px !important;
            font-weight: 700 !important;
            color: #1a1a1a !important;
            margin-bottom: 2px !important;
            white-space: normal !important;
        }

        .mp-card-subtitle {
            font-size: 12px !important;
            color: #9a9a9a !important;
        }

        .mp-card-qty {
            background: #E7F7F1 !important;
            color: #12A587 !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            padding: 4px 10px !important;
            border-radius: 20px !important;
            margin-right: 8px !important;
            white-space: nowrap !important;
        }

        .mp-card-chevron {
            transition: transform 0.2s ease !important;
            color: #4E4C4C !important;
        }

        .mp-card-chevron.open {
            transform: rotate(180deg) !important;
        }

        .mp-card-body {
            display: none;
            background: #F8F8F8 !important;
            padding: 0 12px 12px 12px !important;
            border-bottom-left-radius: 14px !important;
            border-bottom-right-radius: 14px !important;
        }

        .mp-card-body.open {
            display: block;
        }

        .mp-detail-row {
            background: #fff !important;
            border-radius: 14px !important;
            padding: 12px !important;
            margin-top: 10px !important;
        }

        .mp-detail-size-row {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            margin-bottom: 10px !important;
        }

        .mp-detail-size {
            background: #F1F1F1 !important;
            border-radius: 14px !important;
            padding: 4px 10px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            color: #4E4C4C !important;
        }

        .mp-detail-qty {
            color: #12A587 !important;
            font-weight: 700 !important;
            font-size: 13px !important;
        }

        .mp-detail-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 10px !important;
        }

        .mp-detail-label {
            font-size: 10px !important;
            color: #B3B3B3 !important;
            font-weight: 500 !important;
            margin-bottom: 2px !important;
        }

        .mp-detail-value {
            font-size: 13px !important;
            color: #1a1a1a !important;
            font-weight: 600 !important;
        }

        .desktop-report-header {
            display: none !important;
        }

        .mobile-report-header {
            display: block !important;
            padding: 0 10px 12px 10px !important;
        }

        .mrh-title {
            font-size: 17px !important;
            font-weight: 700 !important;
            color: #1a1a1a !important;
            margin-bottom: 12px !important;
        }

        .mrh-stats {
            display: flex !important;
            gap: 10px !important;
            margin-bottom: 12px !important;
        }

        .mrh-stat-box {
            flex: 1 1 0 !important;
            background: #F5F5F5 !important;
            border-radius: 14px !important;
            padding: 10px 12px !important;
            text-align: center !important;
        }

        .mrh-stat-label {
            font-size: 11px !important;
            color: #9a9a9a !important;
            font-weight: 500 !important;
            margin-bottom: 4px !important;
        }

        .mrh-stat-value {
            font-size: 22px !important;
            color: #1a1a1a !important;
            font-weight: 700 !important;
        }

        .mrh-actions {
            display: flex !important;
            gap: 8px !important;
        }

        .mrh-action-btn {
            flex: 1 1 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            background: #fff !important;
            border: 1px solid #E5E5E5 !important;
            border-radius: 14px !important;
            padding: 8px 0 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #4E4C4C !important;
            cursor: pointer !important;
        }

        .mrh-action-btn i {
            font-size: 12px !important;
        }

        .mrh-action-btn.pdf i,
        .mrh-action-btn.pdf {
            color: #E24C4C !important;
        }

        .mrh-action-btn.csv i,
        .mrh-action-btn.csv {
            color: #2E7BE0 !important;
        }

        /* .mobile-report-header {
            display: none;
        } */

        /* Prevent iOS Safari from auto-zooming on focus */
        input[type="text"],
        input[type="number"],
        input[type="search"],
        input[type="email"],
        input[type="password"],
        input[type="tel"],
        input[type="url"],
        select,
        textarea,
        .form-control,
        .select2-selection,
        .select2-search__field,
        .select2-search input {
            font-size: 16px !important;
        }
        
        .header-layout {
            margin-bottom: 0 !important;
            height: auto !important;
            min-height: 0 !important;
        }

    }
</style>

<div class="container-fluid mb-5" style="padding: 0 !important;">
    <div class="se-pre-con"></div>

    <!-- Mobile Header -->
    <div class="d-block d-md-none" style="position: relative; background-color: #ffffff; border-bottom: 1px solid #e8e8e8; padding: 1rem 10px; margin: 0 -10px 1rem -10px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); min-height: auto; z-index: 10;">
        <!-- Back button -->
        <a href="{{ route('store.overview', ['id' => $store->id]) }}" 
        style="position: absolute; left: 0; top: 50%; transform: translateY(-50%); color: #555; font-size: 1.25rem; padding: 1rem 10px; z-index: 2; text-decoration: none;">
            <i class="fa fa-arrow-left"></i>
        </a>
        <!-- Centered title -->
        <h2 class="font-weight-bold text-center m-0" 
            style="color: #333; font-size: 1.25rem; padding: 0 2rem; line-height: 1.6rem;">
            Product Report
        </h2>
    </div>

    @include('pages.stores.layouts.top_header')

    @yield('stores_header')

    <div class="card col-lg-12 main_card" style="margin-top: 20px;">
        <div class="desktop-report-header">
            <div class="row">
                <div class="card_div">
                    <strong class="product_report">Product Report</strong>
                </div>
                <div class="ml-auto btn_section">
                    <div class="row">
                        <div class="share_btn_div">
                            <button class="share_btn"><i class="fa fa-share" style="padding: 5px;"></i> SHARE</button>
                        </div>
                        <div class="share_btn_div">
                            <button class="share_btn download-as-exel"><i class="fa fa-download" style="padding: 5px;"></i> CSV</button>
                        </div>
                        <div class="share_btn_div" style="border: unset;">
                            <button class="share_btn download-as-pdf"><i class="fa fa-download" style="padding: 5px;"></i> PDF</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="" style="padding-left: 15px;">
                    <div class="row" style="padding: 15px;">
                        <div class="qty_div">
                            <p class="total_qty_text">Total quantity of products</p>
                        </div>
                        <div class="qty_div2">
                            <p class="total_qty_text" style="color: #717070;">
                                {{ optional($store->StoreOrders->map->OrderItems->flatten())->sum('qty') ?: 'N/A' }}
                            </p>
                        </div>
                        <div class="qty_div">
                            <p class="total_qty_text">Total number of orders</p>
                        </div>
                        <div class="qty_div2">
                            <p class="total_qty_text" style="color: #717070;">
                                {{ optional($store->StoreOrders)->count() ?? 'N/A' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mobile header --}}
        <div class="mobile-report-header">
            <div class="mrh-title">Product Report</div>

            <div class="mrh-stats">
                <div class="mrh-stat-box">
                    <div class="mrh-stat-label">Products</div>
                    <div class="mrh-stat-value">{{ optional($store->StoreOrders->map->OrderItems->flatten())->sum('qty') ?: '0' }}</div>
                </div>
                <div class="mrh-stat-box">
                    <div class="mrh-stat-label">Orders</div>
                    <div class="mrh-stat-value">{{ optional($store->StoreOrders)->count() ?? '0' }}</div>
                </div>
            </div>

            <div class="mrh-actions">
                <button class="mrh-action-btn share"><i class="fa fa-share-alt"></i> Share</button>
                <button class="mrh-action-btn csv download-as-exel"><i class="fa fa-file"></i> CSV</button>
                <button class="mrh-action-btn pdf download-as-pdf"><i class="fa fa-file-alt"></i> PDF</button>
            </div>
        </div>

        <hr style="margin: unset; margin-bottom: 10px;">

    </div>

    @php
    $orderItems = $store->StoreOrders->map->OrderItems->flatten();

    $groupedOrderItems = $orderItems->groupBy(function($item) {
    return optional($item->productDetails)->id;
    })->filter();
    @endphp

    <div class="product_table_wrapper" style="padding-left: 35px; padding-right: 10px; overflow-x: auto; height: 80vh;">
        <table class="table align-items-center" id="product_report_table">
            <thead style="background-color: #717070;">
                <tr>
                    <th scope="col" class="table_header_text" style="width: 3%;"></th>
                    <th scope="col" class="table_header_text" style="width: 30%;">PRODUCT</th>
                    <th scope="col" class="table_header_text text-center" colspan="8" style="width: 65%;">QTY</th>
                </tr>
            </thead>

            @foreach ($groupedOrderItems as $productId => $items)
            @php
            $firstItem = $items->first();
            $product = $firstItem->productDetails;
            $totalQty = $items->sum('qty');
            $toggleKey = 'product_' . $productId;
            @endphp

            <tbody>
                <tr style="border-bottom: 1px solid #DEDEDE; background-color: #f3f3f3;">
                    <td scope="col" class="table_body text-center" style="padding: .5rem;">
                        <i class="fa fa-chevron-right toggle-icon"
                            aria-hidden="true"
                            style="cursor: pointer;"
                            onclick="toggledata('{{ $toggleKey }}', this)"></i>
                    </td>
                    <td scope="col" class="table_body" style="padding-left: .5rem;">
                        @if (!empty($product->images) && isset($product->images[0]->url))
                        <img style="height: 4rem; width:auto; margin-right:.5rem;"
                            src="{{ asset($product->images[0]->url) }}" alt="Product Image">
                        @endif
                        {{ $product->product_name }}
                    </td>
                    <td scope="col" colspan="8" class="table_body text-center">
                        {{ $totalQty }}
                    </td>
                </tr>

                {{-- Hidden header for product details --}}
                <tr class="closet_{{ $toggleKey }}" style="background-color: #717070; display:none;">
                    <th></th>
                    <th></th>
                    <th class="table_header_text text-center">NAME</th>
                    <th class="table_header_text text-center">NUMBER</th>
                    <th class="table_header_text text-center">SIZE</th>
                    <th class="table_header_text text-center">QTY</th>
                    <th class="table_header_text text-right">TOTAL ($)</th>
                    <th class="table_header_text text-right">PAID ($)</th>
                </tr>

                {{-- Hidden detail rows --}}
                @php
                $productSizes = [31, 1, 2, 3, 4, 5, 6, 7, 8, 9, 26, 17, 18, 19, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25, 16, 28, 29];
                $allDetails = $items->flatMap(function ($orderItem) {return $orderItem->OrderItemDetails;});
                $sortedDetails = $allDetails->groupBy('size')->sortBy(function ($group, $size) use ($productSizes) {$index = array_search($size, $productSizes, true);return $index !== false ? $index : PHP_INT_MAX;})->flatten(1)->values();
                $isNameAvailable = $product->set_individual_name == 1 ? true : false;
                $isNumberAvailable = $product->set_individual_number == 1 ? true : false;
                @endphp

                @foreach ($sortedDetails as $detail)
                <tr class="closet_{{ $toggleKey }} view-order" data-store-order-item-id="{{ $detail->store_order_item_id ?? '-' }}" data-item-detail-id="{{ $detail->id ?? '-' }}" style="border-bottom: 1px solid #DEDEDE; display:none;">
                    <td></td>
                    <td></td>
                    <td class="table_body text-center">{{ $isNameAvailable ? ($detail->player_name ?? '-') : 'N/A' }}</td>
                    <td class="table_body text-center">{{ $isNumberAvailable ? ($detail->player_number ?? '-') : 'N/A' }}</td>
                    <td class="table_body text-center">{{ optional($detail->SizeDetails)->size_name ?? '-' }}</td>
                    <td class="table_body text-center">{{ $detail->qty }}</td>
                    <td class="table_body text-right">{{ $detail->total_amount }}</td>
                    <td class="table_body text-right">{{ $detail->paid_amount }}</td>
                </tr>
                @endforeach

            </tbody>
            @endforeach
        </table>
    </div>

    {{-- Mobile card view --}}
    <div class="mobile-product-cards">
        @foreach ($groupedOrderItems as $productId => $items)
        @php
        $firstItem = $items->first();
        $product = $firstItem->productDetails;
        $totalQty = $items->sum('qty');
        $toggleKey = 'product_' . $productId;

        $productSizes = [31, 1, 2, 3, 4, 5, 6, 7, 8, 9, 26, 17, 18, 19, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25, 16, 28, 29];
        $allDetails = $items->flatMap(function ($orderItem) {return $orderItem->OrderItemDetails;});
        $sortedDetails = $allDetails->groupBy('size')->sortBy(function ($group, $size) use ($productSizes) {$index = array_search($size, $productSizes, true);return $index !== false ? $index : PHP_INT_MAX;})->flatten(1)->values();
        $isNameAvailable = $product->set_individual_name == 1 ? true : false;
        $isNumberAvailable = $product->set_individual_number == 1 ? true : false;
        @endphp

        <div class="mp-card">
            <div class="mp-card-header" onclick="toggleMobileCard('mp_{{ $toggleKey }}', this)">
                @if (!empty($product->images) && isset($product->images[0]->url))
                <img class="mp-card-img" src="{{ asset($product->images[0]->url) }}" alt="Product Image">
                @else
                <div class="mp-card-img"></div>
                @endif
                <div class="mp-card-title-wrap">
                    <div class="mp-card-title">{{ $product->product_name }}</div>
                    @if (!empty($product->manufacturer))
                    <div class="mp-card-subtitle">{{ $product->manufacturer }}</div>
                    @endif
                </div>
                <span class="mp-card-qty">Qty: {{ $totalQty }}</span>
                <i class="fa fa-chevron-down mp-card-chevron"></i>
            </div>

            <div class="mp-card-body" id="mp_{{ $toggleKey }}">
                @foreach ($sortedDetails as $detail)
                <div class="mp-detail-row view-order"
                    data-store-order-item-id="{{ $detail->store_order_item_id ?? '-' }}"
                    data-item-detail-id="{{ $detail->id ?? '-' }}">
                    <div class="mp-detail-size-row">
                        <span class="mp-detail-size">{{ optional($detail->SizeDetails)->size_name ?? '-' }}</span>
                        <span class="mp-detail-qty">Qty {{ $detail->qty }}</span>
                    </div>
                    <div class="mp-detail-grid">
                        <div>
                            <div class="mp-detail-label">Player Name</div>
                            <div class="mp-detail-value">{{ $isNameAvailable ? ($detail->player_name ?? '-') : 'N/A' }}</div>
                        </div>
                        <div>
                            <div class="mp-detail-label">Player Number</div>
                            <div class="mp-detail-value">{{ $isNumberAvailable ? ($detail->player_number ?? '-') : 'N/A' }}</div>
                        </div>
                        <div>
                            <div class="mp-detail-label">Total</div>
                            <div class="mp-detail-value">${{ number_format($detail->total_amount, 2) }}</div>
                        </div>
                        <div>
                            <div class="mp-detail-label">Paid</div>
                            <div class="mp-detail-value">${{ number_format($detail->paid_amount, 2) }}</div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</div>

<script>
    function toggledata(key, icon) {
        const rows = document.querySelectorAll('.closet_' + key);
        if (!rows.length) return;

        const isHidden = Array.from(rows).every(row => row.style.display === 'none');
        rows.forEach(row => {
            row.style.display = isHidden ? 'table-row' : 'none';
        });

        if (icon) {
            icon.classList.toggle('fa-chevron-right', !isHidden);
            icon.classList.toggle('fa-chevron-down', isHidden);
        }
    }

    function toggleMobileCard(id, headerEl) {
        const body = document.getElementById(id);
        if (!body) return;

        const isOpen = body.classList.contains('open');

        if (isOpen) {
            body.classList.remove('open');
        } else {
            body.classList.add('open');
        }

        const chevron = headerEl.querySelector('.mp-card-chevron');
        if (chevron) chevron.classList.toggle('open', !isOpen);
    }

    $(document).on('click', '.download-as-exel', function(e) {
        e.preventDefault();

        $(".se-pre-con").fadeIn("slow");
        var safetyTimer = setTimeout(function() {
            $(".se-pre-con").fadeOut("slow");
        }, 8000);

        $.ajax({
            url: "{{ route('store.product_report.download') }}",
            type: 'GET',
            data: {
                store_id: "{{ $store->id }}"
            },
            xhrFields: {
                responseType: 'blob'
            },
            success: function(data, status, xhr) {
                clearTimeout(safetyTimer);

                const disposition = xhr.getResponseHeader('Content-Disposition');
                let filename = 'product_report.csv';
                if (disposition && disposition.indexOf('filename=') !== -1) {
                    filename = disposition.split('filename=')[1].replace(/"/g, '');
                }

                const blob = new Blob([data], {
                    type: 'text/csv'
                });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                $(".se-pre-con").fadeOut("slow");
            },
            error: function() {
                clearTimeout(safetyTimer);

                $(".se-pre-con").fadeOut("slow");
                console.error('Failed to download product report.');
            }
        });
    });

    $(document).on('click', '.download-as-pdf', function(e) {
        e.preventDefault();

        $(".se-pre-con").fadeIn("slow");
        var safetyTimer = setTimeout(function() {
            $(".se-pre-con").fadeOut("slow");
        }, 8000);

        const storeId = "{{ $store->id }}";

        $.ajax({
            url: "{{ route('store.product_report.pdf') }}",
            type: 'GET',
            data: {
                store_id: storeId
            },
            xhrFields: {
                responseType: 'blob'
            },
            success: function(data, status, xhr) {
                clearTimeout(safetyTimer);

                const disposition = xhr.getResponseHeader('Content-Disposition');
                let filename = 'product_report.pdf';
                if (disposition && disposition.indexOf('filename=') !== -1) {
                    filename = disposition.split('filename=')[1].replace(/"/g, '');
                }
                $(".se-pre-con").fadeOut("slow");

                const blob = new Blob([data], {
                    type: 'application/pdf'
                });
                const link = document.createElement('a');
                link.href = window.URL.createObjectURL(blob);
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            },
            error: function() {
                clearTimeout(safetyTimer);
                $(".se-pre-con").fadeOut("slow");
                console.error('Failed to download product report PDF.');
            }
        });
    });

    $(document).on('click', '.view-order', function() {

        const store_order_item_id = $(this).data('store-order-item-id');
        const item_detail_id = $(this).data('item-detail-id');

        $(".se-pre-con").fadeIn("slow");

        $.ajax({
            url: "{{ route('store.product_report.get_order_no') }}",
            type: 'GET',
            data: {
                store_order_item_id: store_order_item_id
            },

            success: function(response) {

                $(".se-pre-con").fadeOut("slow");
                if (response) {

                    const baseUrl = "{{ route('store.individual_player', '') }}";
                    const redirectedUrl = baseUrl + '/' + response.order_no + '/' + '?item_detail_id=' + item_detail_id;

                    window.open(redirectedUrl, '_blank');

                } else {
                    swal('Error', 'Unable to retrieve order details.', 'error');
                }

            },

            error: function() {
                $(".se-pre-con").fadeOut("slow");
                swal('Error', 'An error occurred while fetching order details.', 'error');
            }
        });

    });
</script>

@endsection
@section('content')
@include('pages.stores.layouts.sidebar', ['sub_content' => 'overview'])
@endsection