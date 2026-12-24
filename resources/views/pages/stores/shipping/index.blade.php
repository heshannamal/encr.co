@extends('layouts.app', ['activePage' => 'Team Stores', 'titlePage' => __('Team Stores')])

@section('sub-sidebar-content')

<style>
    .main_card {
        margin-top: 20px;
        border: unset;
        padding-bottom: 15px;
        border-radius: unset;
    }
    .export_csv {
        width: 125px;
        height: 35px;
        background-color: #F8F8F8;
        border: 1px solid #DEDEDE;
        cursor: pointer;
        font-size: 11px;
        font-weight: 600;
        color: #B3B3B3;
    }
    .export_csv_div {
        margin-right: 15px;
        padding: 15px;
        padding-bottom: unset;
    }
    .shipping_header {
        font-size: 18px;
    }
    .card_div {
        padding: 15px;
        padding-bottom: 5px;
    }
    .per_page {
        font-size: 11px;
        color: #717070;
        font-weight: 500;
        margin-bottom: unset;
    }
    .search_icon {
        padding-top: 3px;
        padding-right: 6px;
    }
    .search_input {
        height: 25px;
        border: unset;
        width: 160px;
    }
    .table_header_text {
        color: white;
        height: 40px;
    }
    .page_qty {
        margin-top: 4px;
        margin-left: 10px;
        border: 1px solid #DEDEDE;
        border-radius: 11px;
        width: 40px;
        text-align: center;
        color: #47D6B6;
    }
    .order_id_select_div {
        margin-right: 5px;
        margin-left: 15px;
        padding-left: 5px;
        padding-right: 5px;
        border-radius: 8px;
        height: 20px;
        margin-top: 4px;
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
    .pin_filter_div {
        margin-right: 5px;
        margin-left: 5px;
        padding-left: 5px;
        padding-right: 5px;
        border-radius: 8px;
        margin-top: 4px;
    }

    /* Responsive utilities */
    @media (min-width: 768px) {
        .mobile-only {
            display: none !important;
        }
    }
    @media (max-width: 767px) {
        .desktop-only {
            display: none !important;
        }
        .main_card {
            background-color: transparent !important;
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
            margin-top: 10px !important;
        }
        
        /* Mobile specific styles */
        .mobile-search-wrapper {
            position: relative;
            margin-bottom: 12px;
        }
        .mobile-search-input {
            width: 100%;
            height: 40px;
            padding-left: 36px;
            border-radius: 10px;
            border: 1px solid #f0f0f0;
            background: #fff;
            font-size: 13px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .mobile-search-icon {
            position: absolute;
            left: 12px;
            top: 13px;
            color: #999;
        }
        .mobile-filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: #fff;
            border-radius: 10px;
            border: 1px solid #f0f0f0;
            cursor: pointer;
            margin-bottom: 12px;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .mobile-filter-body {
            background: #fff;
            border-radius: 10px;
            border: 1px solid #f0f0f0;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .mobile-filter-group {
            margin-bottom: 12px;
        }
        .mobile-filter-label {
            font-size: 12px;
            font-weight: 600;
            color: #717070;
            margin-bottom: 4px;
        }
        .mobile-filter-select {
            width: 100%;
            height: 40px;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            padding: 0 10px;
            font-size: 13px;
            background-color: #fafafa;
        }
        .mobile-filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 12px;
        }
        .mobile-filter-input {
            width: 100%;
            height: 40px;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            padding: 0 10px;
            font-size: 13px;
            background-color: #fafafa;
        }
        .mobile-filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .mobile-btn-reset {
            flex: 1;
            height: 38px;
            border: 1px solid #e5e5e5;
            background: #fff;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }
        .mobile-btn-apply {
            flex: 1;
            height: 38px;
            background: #17a589;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }
        
        /* Shipment Cards */
        .mobile-shipment-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            border: 1px solid #f0f0f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }
        .mobile-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
        }
        .mobile-order-no {
            font-size: 14px;
            font-weight: 700;
            color: #333;
        }
        .mobile-carrier-sub {
            font-size: 11px;
            color: #999;
            margin-top: 2px;
        }
        .mobile-status-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
        }
        .mobile-status-badge.success {
            background: rgba(23, 165, 137, 0.12);
            color: #17a589;
        }
        .mobile-status-badge.pending {
            background: #f3f4f6;
            color: #6b7280;
        }
        .mobile-shipping-name {
            font-size: 15px;
            font-weight: 700;
            color: #333;
            margin-bottom: 12px;
        }
        .mobile-carrier-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }
        .mobile-carrier-pill {
            display: inline-flex;
            align-items: center;
            background: #eef2ff;
            color: #4f46e5;
            padding: 3px 8px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 11px;
            gap: 5px;
        }
        .mobile-carrier-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #4f46e5;
            color: #fff;
            font-size: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .mobile-est-days {
            font-size: 12px;
            font-weight: 700;
            color: #333;
        }
        .mobile-service-name {
            font-size: 12px;
            color: #717070;
            margin-bottom: 12px;
        }
        .mobile-tracking-box {
            background: #f9fafb;
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            border: 1px solid #f3f4f6;
        }
        .mobile-tracking-label {
            font-size: 11px;
            color: #999;
            margin-bottom: 2px;
        }
        .mobile-tracking-value {
            font-size: 13px;
            font-weight: 600;
            color: #333;
        }
        .mobile-copy-btn {
            background: transparent;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 14px;
            padding: 4px;
        }
        .mobile-copy-btn:hover {
            color: #333;
        }
        .mobile-card-actions {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 8px;
            border-top: 1px solid #f3f4f6;
            padding-top: 12px;
        }
        .mobile-action-btn {
            height: 36px;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
            text-decoration: none !important;
        }
        .mobile-action-btn:hover {
            background: #f9fafb;
            color: #111827;
        }
        .mobile-share-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4b5563;
            cursor: pointer;
        }
        .header-layout {
            margin-bottom: 0 !important;
            height: auto !important;
            min-height: 0 !important;
        }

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
    }
</style>


<div class="container-fluid mb-5" style="background-color: transparent;padding: 0 !important;">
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
            Shipping
        </h2>
    </div>

    @include('pages.stores.layouts.top_header')

    @yield('stores_header')

    <div class="card col-lg-12 main_card" style="margin-top: 20px;">
        
        <!-- Desktop Only Layout -->
        <div class="desktop-only">
            <div class="">
                <div class="row">
                    <div class="card_div" style="width: 80%;">
                        <strong class="shipping_header">Shipping</strong>
                    </div>
                </div>
                <hr style="margin: unset; margin-bottom: 10px;">
            </div>

            <div style=" padding-top: 5px; overflow-x: auto;">
                <table class="table align-items-center" id="product_report_table" style="min-width: 100%;">
                    <thead style="background-color: #717070;">
                        <th scope="col" class="table_header_text">ORDER ID</th>
                        <th scope="col" class="table_header_text">SHIPPING NAME </th>
                        <th scope="col" class="table_header_text">CREATED DATE</th>
                        <th scope="col" class="table_header_text">CARRIER </th>
                        <th scope="col" class="table_header_text">RATE</th>
                        <th scope="col" class="table_header_text">TRACKING NO </th>
                        <th scope="col" class="table_header_text">TRACKING LINK </th>
                        <th scope="col" class="table_header_text">SERVICE</th>
                        <th scope="col" class="table_header_text">ESTIMATE DAYS</th>
                        <th scope="col" class="table_header_text">LABEL STATUS </th>
                    </thead>
                    <tbody>
                        @foreach ($shipments as $shipment)
                            <tr>
                                <td><a target="blank" href="{{ route('store.individual_player', ['id' => $shipment->store_order_no]) }}" style="color: white;font-weight: 600;font-size: .8rem;">#{{$shipment->store_order_no ?? 'N/A'}}</a></td>
                                <td>{{$shipment->shipping_name}}</td>
                                <td>{{$shipment->created_at->format('m/d/Y')}}</td>
                                <td>{{$shipment->carrier}}</td>
                                <td>{{$shipment->rate}}</td>
                                <td>{{$shipment->tracking_number }}</td>
                                <td>
                                    @if($shipment->tracking_url)
                                        <a target="blank" href="{{ $shipment->tracking_url }}" style="font-size: .8rem; padding: .5rem; background-color: #ecfdb5; color: black !important;">View Tracking</a>
                                    @else
                                        <span style="font-size: .8rem; padding: .5rem; background-color: #b3b3b3; color: white !important;">N/A</span>
                                    @endif
                                </td>
                                <td>{{$shipment->service}}</td>
                                <td>{{$shipment->estimated_days}}</td>
                                <td>
                                    @if($shipment->label_url)
                                        <a target="_blank" href="{{ $shipment->label_url }}" style="font-size: .8rem; padding: .5rem; background-color: #ecfdb5; color: black !important;">
                                            View Label
                                        </a>
                                    @else
                                        <a class="a_tag_onclick"
                                        href="{{ route('usps.create_lable', [
                                                'shipment_id' => $shipment->shipment_id,
                                                'selected_rate' => $shipment->selected_rate ?? ''
                                        ]) }}"
                                        style="font-size: .8rem; padding: .5rem; background-color: #b3b3b3; color: white !important;">
                                            Create Label
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Only Layout -->
        <div class="mobile-only">
            <!-- 1. Search Bar -->
            <div class="mobile-search-wrapper">
                <i class="fa fa-search mobile-search-icon"></i>
                <input type="text" id="mobile_search_input" class="mobile-search-input" placeholder="Search order ID, name, or tracking #">
            </div>

            <!-- 2. Filters Toggle -->
            <div class="mobile-filter-header" onclick="toggleMobileFilters()">
                <span><i class="fa fa-filter" style="margin-right: 5px;"></i> Filters <span class="badge badge-success" id="mobile_filter_badge" style="display:none; background-color: #17a589; margin-left: 5px;">0</span></span>
                <i class="fa fa-chevron-down" id="mobile_filter_chevron"></i>
            </div>

            <!-- Filters Container -->
            <div class="mobile-filter-body" id="mobile_filter_container" style="display: none;">
                <div class="mobile-filter-group">
                    <label class="mobile-filter-label">Carrier</label>
                    <select id="mobile_carrier_filter" class="mobile-filter-select">
                        <option value="all">All</option>
                        @foreach($shipments->pluck('carrier')->unique()->filter() as $c)
                            <option value="{{ strtolower($c) }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mobile-filter-group">
                    <label class="mobile-filter-label">Shipping Service</label>
                    <select id="mobile_service_filter" class="mobile-filter-select">
                        <option value="all">All</option>
                        @foreach($shipments->pluck('service')->unique()->filter() as $s)
                            <option value="{{ strtolower($s) }}">{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mobile-filter-group">
                    <label class="mobile-filter-label">Label Status</label>
                    <select id="mobile_status_filter" class="mobile-filter-select">
                        <option value="all">All</option>
                        <option value="created">Label Created</option>
                        <option value="pending">Pending Label</option>
                    </select>
                </div>
                <div class="mobile-filter-row">
                    <div>
                        <label class="mobile-filter-label">Start Date</label>
                        <input type="date" id="mobile_start_date" class="mobile-filter-input">
                    </div>
                    <div>
                        <label class="mobile-filter-label">End Date</label>
                        <input type="date" id="mobile_end_date" class="mobile-filter-input">
                    </div>
                </div>
                <div class="mobile-filter-group">
                    <label class="mobile-filter-label">Sort by</label>
                    <select id="mobile_sort_filter" class="mobile-filter-select">
                        <option value="order_id">Order ID</option>
                        <option value="name">Name</option>
                        <option value="date_newest">Date (newest)</option>
                        <option value="date_oldest">Date (oldest)</option>
                    </select>
                </div>
                <div class="mobile-filter-actions">
                    <button type="button" class="mobile-btn-reset" onclick="resetMobileFilters()">Reset</button>
                    <button type="button" class="mobile-btn-apply" onclick="applyMobileFilters()">Apply Filters</button>
                </div>
            </div>

            <!-- 3. Cards List Container -->
            <div id="mobile_shipments_list">
                @foreach ($shipments as $shipment)
                    @php
                        $hasLabel = !empty($shipment->label_url);
                        $statusClass = $hasLabel ? 'success' : 'pending';
                        $statusText = $hasLabel ? 'Label Created' : 'Pending Label';
                    @endphp
                    <div class="mobile-shipment-card"
                         data-order-id="{{ $shipment->store_order_no ?? '' }}"
                         data-name="{{ strtolower($shipment->shipping_name ?? '') }}"
                         data-carrier="{{ strtolower($shipment->carrier ?? '') }}"
                         data-service="{{ strtolower($shipment->service ?? '') }}"
                         data-status="{{ $hasLabel ? 'created' : 'pending' }}"
                         data-date="{{ $shipment->created_at->format('Y-m-d') }}"
                         data-tracking="{{ strtolower($shipment->tracking_number ?? '') }}">
                        
                        <div class="mobile-card-header">
                            <div>
                                <div class="mobile-order-no">#{{ $shipment->store_order_no ?? 'N/A' }}</div>
                                <div class="mobile-carrier-sub">Carrier: {{ $shipment->carrier ?? 'N/A' }}</div>
                            </div>
                            <span class="mobile-status-badge {{ $statusClass }}">{{ $statusText }}</span>
                        </div>

                        <div class="mobile-shipping-name">{{ $shipment->shipping_name }}</div>

                        <div class="mobile-carrier-info-row">
                            <span class="mobile-carrier-pill">
                                <span class="mobile-carrier-dot">{{ substr($shipment->carrier ?? 'U', 0, 1) }}</span>
                                {{ $shipment->carrier ?? 'USPS' }}
                            </span>
                            <span class="mobile-est-days">Est. {{ $shipment->estimated_days ?? '1-5 Days' }}</span>
                        </div>

                        <div class="mobile-service-name">{{ $shipment->service ?? 'N/A' }}</div>

                        <div class="mobile-tracking-box">
                            <div>
                                <div class="mobile-tracking-label">Tracking No.</div>
                                <div class="mobile-tracking-value">
                                    {{ !empty($shipment->tracking_number) ? '...' . substr($shipment->tracking_number, -10) : 'N/A' }}
                                </div>
                            </div>
                            @if(!empty($shipment->tracking_number))
                                <button type="button" class="mobile-copy-btn" onclick="copyTracking('{{ $shipment->tracking_number }}', this)" title="Copy Tracking Number">
                                    <i class="fa fa-clone"></i>
                                </button>
                            @endif
                        </div>

                        <div class="mobile-card-actions">
                            @if($shipment->tracking_url)
                                <a target="_blank" href="{{ $shipment->tracking_url }}" class="mobile-action-btn">
                                    <i class="fa fa-clock-o"></i> View Tracking
                                </a>
                            @else
                                <span class="mobile-action-btn" style="opacity: 0.5; cursor: not-allowed;">
                                    <i class="fa fa-clock-o"></i> View Tracking
                                </span>
                            @endif

                            @if($hasLabel)
                                <a target="_blank" href="{{ $shipment->label_url }}" class="mobile-action-btn">
                                    <i class="fa fa-file-text-o"></i> View Label
                                </a>
                            @else
                                <a class="mobile-action-btn a_tag_onclick"
                                   href="{{ route('usps.create_lable', [
                                        'shipment_id' => $shipment->shipment_id,
                                        'selected_rate' => $shipment->selected_rate ?? ''
                                   ]) }}">
                                    <i class="fa fa-plus-circle"></i> Create Label
                                </a>
                            @endif

                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>

</div>

<script>
    $(document).ready(function(){
        $(".a_tag_onclick").on("click", function(){
            $(".se-pre-con").fadeIn('slow');
        });

        $('#product_report_table').DataTable({
            paging: true,
            lengthMenu: [10, 25, 50, 100],
            pageLength: 10,
            searching: false,
            ordering: false,
            language: {
                search: "",
                searchPlaceholder: "Order search..."
            },
            columnDefs: [
                { targets: 0, className: "text-left" },
                { targets: [1, 2, 3, 4, 5, 6, 7, 8, 9], className: "text-center" }
            ],
        });

        // Search trigger for mobile view
        $('#mobile_search_input').on('keyup', function () {
            applyMobileFilters();
        });
    });

    // =======================
    // MOBILE VIEW FUNCTIONS
    // =======================

    function toggleMobileFilters() {
        let container = $('#mobile_filter_container');
        let chevron = $('#mobile_filter_chevron');
        if (container.is(':visible')) {
            container.slideUp(200);
            chevron.removeClass('fa-chevron-up').addClass('fa-chevron-down');
        } else {
            container.slideDown(200);
            chevron.removeClass('fa-chevron-down').addClass('fa-chevron-up');
        }
    }

    function applyMobileFilters() {
        let searchQuery = $('#mobile_search_input').val().toLowerCase();
        let carrier = $('#mobile_carrier_filter').val();
        let service = $('#mobile_service_filter').val();
        let status = $('#mobile_status_filter').val();
        let startDate = $('#mobile_start_date').val();
        let endDate = $('#mobile_end_date').val();
        let sortBy = $('#mobile_sort_filter').val();

        let activeFiltersCount = 0;
        if (carrier !== 'all') activeFiltersCount++;
        if (service !== 'all') activeFiltersCount++;
        if (status !== 'all') activeFiltersCount++;
        if (startDate) activeFiltersCount++;
        if (endDate) activeFiltersCount++;

        if (activeFiltersCount > 0) {
            $('#mobile_filter_badge').text(activeFiltersCount).show();
        } else {
            $('#mobile_filter_badge').hide();
        }

        let cards = $('.mobile-shipment-card');

        cards.each(function() {
            let card = $(this);
            let cardOrderId = (card.attr('data-order-id') || '').toLowerCase();
            let cardName = (card.attr('data-name') || '').toLowerCase();
            let cardCarrier = card.attr('data-carrier') || '';
            let cardService = card.attr('data-service') || '';
            let cardStatus = card.attr('data-status') || '';
            let cardDate = card.attr('data-date') || '';
            let cardTracking = (card.attr('data-tracking') || '').toLowerCase();

            let matchesSearch = !searchQuery || 
                                cardOrderId.indexOf(searchQuery) > -1 || 
                                cardName.indexOf(searchQuery) > -1 || 
                                cardTracking.indexOf(searchQuery) > -1;

            let matchesCarrier = carrier === 'all' || cardCarrier === carrier;
            let matchesService = service === 'all' || cardService === service;
            let matchesStatus = status === 'all' || cardStatus === status;

            let matchesStartDate = !startDate || cardDate >= startDate;
            let matchesEndDate = !endDate || cardDate <= endDate;

            if (matchesSearch && matchesCarrier && matchesService && matchesStatus && matchesStartDate && matchesEndDate) {
                card.show();
            } else {
                card.hide();
            }
        });

        // Sorting
        let parent = $('#mobile_shipments_list');
        let visibleCards = cards.get();
        visibleCards.sort(function(a, b) {
            let valA, valB;
            if (sortBy === 'order_id') {
                valA = parseInt($(a).attr('data-order-id')) || 0;
                valB = parseInt($(b).attr('data-order-id')) || 0;
                return valA - valB;
            } else if (sortBy === 'name') {
                valA = $(a).attr('data-name') || '';
                valB = $(b).attr('data-name') || '';
                return valA.localeCompare(valB);
            } else if (sortBy === 'date_newest') {
                valA = $(a).attr('data-date') || '';
                valB = $(b).attr('data-date') || '';
                return valB.localeCompare(valA);
            } else if (sortBy === 'date_oldest') {
                valA = $(a).attr('data-date') || '';
                valB = $(b).attr('data-date') || '';
                return valA.localeCompare(valB);
            }
            return 0;
        });

        $.each(visibleCards, function(idx, item) {
            parent.append(item);
        });
    }

    function resetMobileFilters() {
        $('#mobile_search_input').val('');
        $('#mobile_carrier_filter').val('all');
        $('#mobile_service_filter').val('all');
        $('#mobile_status_filter').val('all');
        $('#mobile_start_date').val('');
        $('#mobile_end_date').val('');
        $('#mobile_sort_filter').val('order_id');
        applyMobileFilters();
        toggleMobileFilters();
    }

    function copyTracking(text, btnElement) {
        navigator.clipboard.writeText(text).then(function() {
            let icon = $(btnElement).find('i');
            icon.removeClass('fa-clone').addClass('fa-check text-success');
            setTimeout(function() {
                icon.removeClass('fa-check text-success').addClass('fa-clone');
            }, 1500);
        }).catch(function(err) {
            console.error('Failed to copy text: ', err);
        });
    }

    function shareTracking(url) {
        if (navigator.share) {
            navigator.share({
                title: 'Tracking Link',
                url: url
            }).catch(console.error);
        } else {
            // Fallback: Copy url to clipboard
            navigator.clipboard.writeText(url).then(function() {
                Swal.fire('Link Copied!', 'Tracking link copied to clipboard.', 'success');
            });
        }
    }
</script>

@endsection
@section('content')
    @include('pages.stores.layouts.sidebar', ['sub_content' => 'overview'])
@endsection
