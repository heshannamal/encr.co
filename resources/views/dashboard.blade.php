@extends('layouts.app', ['activePage' => 'home', 'titlePage' => __('Dashboard')])

@section('content')
    <style>
        .dropdown-content {
            display: none;
            position: absolute;
            top: 31px;
            left: 128px;
            background-color: #ffffff;
            min-width: 125px;
            overflow: auto;
            box-shadow: 0px 3px 5px 0px rgba(0,0,0,0.1);
            z-index: 1;
            padding: 10px 10px;
        }
        .dropdown-content button {
            padding: 5px 5px;
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 1px solid #eeeeee;
            border-radius: 3px;
        }
        .dropdown-content button:focus {
            outline: none;
        }
        .se-pre-con {
            position: fixed;
            left: 0px;
            top: 0px;
            width: 100%;
            height: 100%;
            z-index: 9999;
            background: url("{{ asset('argon') }}/img/loader/Spinner-1s-200px.gif") center no-repeat #ffffff99;
        }
        .total_sales {
            margin: 9px;
        }
        .total_sale_p1 {
            margin: unset;
            font-size: 12px;
            font-weight: 400;
        }
        .total_sale_b {
            font-size: 17px;
        }
        .difference_div {
            background-color: #E0F9D4;
            color: #55A630;
            margin-left: 12px;
            width: 45px;
            font-size: 10px;
            text-align: center;
            margin-top: 5px;
            margin-bottom: 4px;
            border-radius: 10px;
        }
        .difference_div2 {
            background-color: #FFEDEE;
            color: #D00000;
            margin-left: 12px;
            width: 45px;
            font-size: 10px;
            text-align: center;
            margin-top: 5px;
            margin-bottom: 4px;
            border-radius: 10px;
        }
        .total_sale_img_size {
            width: 40px;
        }
        .total_sale_p2 {
            margin: unset;
            font-size: 12px;
            font-weight: 500;
            color: #B3B3B3;
        }
        .detail_card_padding {
            padding-left: 5px;
            padding-right: 5px;
            padding-right: 5px;
            padding-bottom: 5px;
        }
        .main-content {
            background-color: #f5f5f5 !important;
        }
        .content_position {
            top: -20px;
            position: relative;
        }
        .month_selection {
            text-align: right;
            padding-bottom: 25px;
        }
        .select_month1 {
            background-color: transparent;
            border: unset;
            height: 21px;
            color: #B3B3B3;
        }
        .select_year {
            background-color: transparent;
            border: unset;
            height: 21px;
            color: #B3B3B3;
        }
        .select_month {
            background-color: transparent;
            border: unset;
            height: 21px;
            color: #B3B3B3;
        }
        .sales_rep_sales {
            background-color: transparent;
            border: unset;
            height: 21px;
            color: #B3B3B3;
        }
        .table_header_text {
            color: white;
            height: 40px;
            font-size: 10px !important;
            padding-right: unset !important;
            padding-left: 10px !important;
        }
        .table_body_text {
            height: 40px;
            font-size: 11px !important;
            padding-right: unset !important;
            padding-left: 10px !important;
            text-align: center;
        }
        .recent_order {
            padding-bottom: 30px;
        }
        .select_year:focus {
            outline: none;
        }

        body {
    font-family: Arial, sans-serif;
}

.calendar {
    margin: 20px 20px;
    padding: 10px;
    height: 335px;
}

.calendar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 5px;
}

.calendar-day {
    padding: 10px;
    border: 1px solid #ccc;
    text-align: center;
}

#event-details {
    margin-top: 20px;
}
.canvasjs-chart-credit {
    display: none;
}
.hide {
        display: none;
    }
    .tab-topic.active {
        background-color: transparent;
        border-color: transparent;
    }
    .tab-topic.active {
        color: black !important;
        font-weight: 600;
        border-bottom: 1px solid;
        padding-bottom: 1px;
    }
    .date_p {
        margin: unset;
        font-size: 11px;
        color: #B3B3B3;
        font-weight: 600;
    }
    .date_selection {
        background-color: transparent;
        padding: unset;
        border: unset;
        color: #47D6B6;
        font-size: 12px;
        font-weight: 600;
    }
    .date_p:hover {
        color: #B3B3B3 !important;
    }
    .date_div {
        margin-left: -5px;
        margin-top: 5px;
        width: 98%;
    }
    .result_input {
        background-color: transparent;
        border: transparent;
        width: 35px;
        color: white;
        text-align: center;
    }
    .payment_result_input {
        background-color: transparent;
        border: transparent;
        width: 65px;
        color: white;
        text-align: center;
    }
    .invoice_result_input {
        background-color: transparent;
        border: transparent;
        width: 35px;
        color: white;
        text-align: center;
    }
    .order_result {
        background-color: #068267;
        border-radius: 3px;
        margin-left: 5px;
    }
    .quote_result {
        background-color: #FFB916;
        border-radius: 3px;
        margin-left: 5px;
    }
    .production_result {
        background-color: #023E8A;
        border-radius: 3px;
        margin-left: 5px;
    }
    .fulfil_result {
        background-color: #55A630;
        border-radius: 3px;
        margin-left: 5px;
    }
    .calcel_result {
        background-color: #D00000;
        border-radius: 3px;
        margin-left: 5px;
    }
    .result_p {
        margin-bottom: unset;
        font-size: 12px;
        margin-left: 5px;
        color: gray;
    }
    .filter_row {
        margin-left: unset;
        padding-left: 8px;
        padding-right: 9px;
        background-color: #F8F8F8;
        border: 1px solid#DEDEDE;
        border-radius: 16px;
        padding-top: 2px;
    }
    .search_class {
        border: unset;
        border-radius: 2px;
        padding: 2px;
        border-bottom: 1px solid lightgray;
    }
    .total_amount {
        background-color: #068267;
        border-radius: 3px;
        margin-left: 5px;
    }
    .paid_result {
        background-color: #55A630;
        border-radius: 3px;
        margin-left: 5px;
    }
    .partial_result {
        background-color: #023E8A;
        border-radius: 3px;
        margin-left: 5px;
    }
    .pending_result {
        background-color: #FFB916;
        border-radius: 3px;
        margin-left: 5px;
    }
    .background-date {
            position: absolute;
            font-size: 245px;
            color: rgba(0, 0, 0, 0.1);
            pointer-events: none; /* Allow interactions to pass through */
        }
        .note_p p {
            margin: unset;
            font-size: 13px;
            color: #525f7f;
        }
        .pagination_btn {
            width: 36px;
            height: 36px;
            margin: 0 3px;
            padding: 0;
            border-radius: unset;
            color: #8898aa;
            border: 1px solid #dee2e6;
            background-color: #fff;
        }
        .pagination_btn_active {
            width: 36px;
            height: 36px;
            margin: 0 3px;
            padding: 0;
            border-radius: unset;
            border: 1px solid #dee2e6;
            color: grey;
            border-color: #cccccc;
            background-color: #e9e9e9;
            box-shadow: none;
        }
    </style>

<script src="https://cdn.jsdelivr.net/npm/echarts@5.2.2/dist/echarts.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/echarts@5.2.0/dist/echarts.min.js"></script>



    <div class="container-fluid mb-5 content_position">
        <div class="se-pre-con"></div>

        <div class="col-md-12" style="padding: unset; padding-left: 10px; padding-right: 10px;">
            {{-- <div class="ml-auto month_selection">
                <select name="Month" id="Month" class="select_month1">
                </select>
            </div> --}}
            <div class="row" id="dataContainer">
                <div class="col-lg-3 col-md-6 col-sm-12 detail_card_padding">
                    <div class="card" style="border: unset;">
                        <div class="row total_sales">
                            <div style="display: flex; justify-content: center; align-items: center;;">
                                <img src="{{ asset('assets') }}/img/dashboard/sales.png" class="total_sale_img_size" alt="image">
                            </div>
                            <div style="padding-left: 10px;">
                                <div class="row" style="padding-left: 15px;"><p class="total_sale_p1" >This Month Sales - </p><b style="padding-left: 5px;">{{ $currentMonthOrderCount }}</b></div>
                                <div class="row" style="margin: unset;">
                                    <b class="total_sale_b">$ {{ number_format($currentMonthTotal, 2) }}</b>
                                    @if ($changeType == "in")
                                        <div class="difference_div">
                                            <i class="fa fa-arrow-up"></i>  {{ $newPercentageChange }}
                                        </div>
                                    @elseif ($changeType == "de")
                                        <div class="difference_div2">
                                            <i class="fa fa-arrow-down"></i>  {{ $newPercentageChange }}
                                        </div>
                                    @endif

                                </div>
                                <div>
                                    <p class="total_sale_p2">last year this month : $ {{ number_format($lastYearLastMonthTotal, 2) }} </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 detail_card_padding">
                    <div class="card" style="border: unset;">
                        <div class="row total_sales">
                            <div style="display: flex; justify-content: center; align-items: center;;">
                                <img src="{{ asset('assets') }}/img/dashboard/cart.png" class="total_sale_img_size" alt="image">
                            </div>
                            <div style="padding-left: 10px;">
                                <div class="row" style="padding-left: 15px;"><p class="total_sale_p1" >This Month Quotes - </p><b style="padding-left: 5px;">{{ $currentMonthQuoteCount }}</b></div>
                                <div class="row" style="margin: unset;">
                                    <b class="total_sale_b">$ {{ number_format($currentMonthQuote, 2) }}</b>
                                    @if ($changeQuoteType == "in")
                                        <div class="difference_div">
                                            <i class="fa fa-arrow-up"></i>  {{ $newpercentageQuote }}
                                        </div>
                                    @elseif ($changeQuoteType == "de")
                                        <div class="difference_div2">
                                            <i class="fa fa-arrow-down"></i>  {{ $newpercentageQuote }}
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <p class="total_sale_p2">last year this month : $ {{ number_format($lastYearLastMonthQuote, 2) }} </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 detail_card_padding">
                    <div class="card" style="border: unset; height: 100%;">
                        <div class="row total_sales">
                            <div style="display: flex; justify-content: center; align-items: center;;">
                                <img src="{{ asset('assets') }}/img/dashboard/production.png" class="total_sale_img_size" alt="image">
                            </div>
                            <div style="padding-left: 10px;">
                                <div class="row" style="padding-left: 15px;"><p class="total_sale_p1" >Orders in Production - </p><b style="padding-left: 5px;">{{ $currentMonthProductionCount }}</b></div>
                                <div class="row" style="margin: unset;">
                                    <b class="total_sale_b">$ {{ number_format($currentMonthProduction, 2) }}</b>
                                    {{-- @if ($changeProductionType == "in")
                                        <div class="difference_div">
                                            <i class="fa fa-arrow-up"></i>  {{ $newpercentageProduction }}
                                        </div>
                                    @elseif ($changeProductionType == "de")
                                        <div class="difference_div2">
                                            <i class="fa fa-arrow-down"></i>  {{ $newpercentageProduction }}
                                        </div>
                                    @endif --}}
                                </div>
                                <div>
                                    {{-- <p class="total_sale_p2">Vs last month : $ {{ $lastMonthProduction }}  </p> --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 detail_card_padding">
                    <div class="card" style="border: unset;">
                        <div class="row total_sales">
                            <div style="display: flex; justify-content: center; align-items: center;;">
                                {{-- <img src="{{ asset('assets') }}/img/dashboard/shipping.png" class="total_sale_img_size" alt="image"> --}}
                            </div>
                            <div style="padding-left: 10px;">
                                <div class="row" style="padding-left: 15px;"><p class="total_sale_p1" >This Month Fulfilled - </p><b style="padding-left: 5px;">{{ $currentMonthShippingCount }}</b></div>
                                <div class="row" style="margin: unset;">
                                    <b class="total_sale_b">$ {{ number_format($currentMonthShipping, 2) }}</b>
                                    @if ($changeShippingType == "in")
                                        <div class="difference_div">
                                            <i class="fa fa-arrow-up"></i>  {{ $newpercentageShipping }}
                                        </div>
                                    @elseif ($changeShippingType == "de")
                                        <div class="difference_div2">
                                            <i class="fa fa-arrow-down"></i>  {{ $newpercentageShipping }}
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <p class="total_sale_p2">last year this month : $ {{ number_format($lastYearLastMonthShipping, 2) }}  </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>



            </div>
        </div>

        <div class="col-lg-12" style="padding: unset; padding-top: 15px;">
            <div class="row" style="margin: unset;">
                <div class="col-lg-6 col-md-12 mb-3 mb-lg-0" style="padding: unset; padding-right: 5px;">
                    <div class="card" style="border: unset; height: 100%; max-height: 407px;">
                        <div class="row" style="padding-left: 10px; padding-top: 10px; margin:unset;">
                            <b style="font-size: 16px;">Today Activities</b>
                            <div>
                                <select class="form-control ml-2" id="selected_user_id" style="height: 25px; margin-left: 25px !important;">
                                    @foreach ($users as $user)
                                    <option value="{{$user->id}}" @if ($user->id == auth()->user()->id) selected @endif>{{$user->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- <div class="background-date" id="backgroundDate"></div> --}}
                        <div class="row" style="margin-left: 20px; padding-top: 20px; width: 90%; max-width: 90%; overflow-y: auto;">
                            <table class="table align-items-center" id="activity_dashboard_table" style="min-width: 100%;">
                                <tbody id="activity_table_dashboard">
                                    <!-- Data will be populated here -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>


                <div class="col-lg-6 col-md-12 mb-3 mb-lg-0" style="padding: unset; padding-left: 5px;">
                    <div class="card" style="border: unset;">
                        <div class="row" style="padding-left: 10px; padding-top: 10px; margin:unset;">
                            <b style="font-size: 16px;">Sales Last Month</b>
                        </div>
                        <div class="card-body" style="padding-top: unset;">
                            <div class="chart-container">
                                <div class="chart has-fixed-height" id="line_stacked"></div>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </div>

        @include('pages.settings.activity.add_new_activity')

        <div class="col-lg-12" style="padding: unset; padding-top: 15px;">
            <div class="card" style="border: unset;">
                <div class="row" style="padding-left: 10px; padding-top: 10px; margin:unset;">
                    <b style="font-size: 16px;">Monthly Sales</b>
                    <div class="" style="padding-left: 10px;">
                        <select name="Year" id="Year" class="select_year" >
                        </select>
                    </div>

                    <div class="" style="padding-left: 10px;">
                        <select name="sales_rep_sales" id="sales_rep_sales" class="sales_rep_sales" >
                            <option value="" selected>All</option>
                            @foreach ($salesUsers as $salesUser)
                                <option value="{{$salesUser->id}}">{{$salesUser->name}}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="" style="padding-left: 10px;">
                        <a href="#" class="date_p" id="filter-lineChart" title="Filter">
                            <i class="fa fa-filter " style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                            Filter
                        </a>
                    </div>
                </div>
                <div class="card-body" style="padding-top: unset;">
                    <span class="loader hide"></span>
                    <div class="chart-container" style="padding-top: 20px;">
                        {{-- <canvas id="chartRepContainer" style="height: 400px; width: 100%;"></canvas> --}}
                        <div id="userLegend" style="margin-bottom: 10px;"></div>
                        <canvas id="chartRepContainer" style="height: 400px; width: 100%; max-height: 400px; height: 400px;"></canvas>

                    </div>
                </div>
                {{-- <div class="card-body" style="padding-top: unset;">
                    <span class="loader hide"></span>
                    <div class="chart-container">
                        <div id="chartContainer" style="height: 300px; width: 100%;"></div>
                    </div>
                </div> --}}
            </div>
        </div>

        <div class="col-lg-12" style="padding: unset; padding-top: 20px;">
            <div class="row" style="margin: unset;">
                <div class="card" style="border: unset; width: 100%; padding: 10px;">
                    <ul class="nav nav-tabs" id="myTab" role="tablist" style="border-bottom: 1px solid lightgray; margin-bottom: 5px;">
                        <li class="nav-item">
                            <a class="nav-link tab-topic active" style="color: black !important; background-color: transparent; border-color: transparent;" id="tab1-tab" data-toggle="tab" href="#tab1" role="tab" aria-controls="tab1" aria-selected="true">RECEIVED PAYMENTS</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link tab-topic"  style="color: black !important; background-color: transparent; border-color: transparent;" id="payment_tab" data-toggle="tab" href="#tab2" role="tab" aria-controls="tab2" aria-selected="false">PENDING PAYMENTS </a>
                        </li>
                    </ul>
                    <div class="tab-content" id="myTabContent">

                        <div class="tab-pane fade show active" id="tab1" role="tabpanel" aria-labelledby="tab1-tab">
                            <!-- Content for Tab 1 -->
                            <div class="row date_div">
                                <div>
                                    <i class="fa fa-calendar date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="start-date-received" name="start-date-received" max="" value="">
                                    <i class="fa fa-arrow-right date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="end-date-received" name="end-date-received" max="" value="">
                                </div>

                            </div>

                            <div class="row"  style="margin-left: 0px; padding-top: 25px; width: 100%; padding-bottom: 5px; border-bottom: 1px solid lightgray;">

                                <div style="margin-right: 20px;">
                                    <div class="row filter_row" style="padding-bottom: 2px;">
                                        <p class="font_color date_p">Payment Type |  </p>
                                        <div class="paymen_type_div date_selection">
                                            <select id="paymentType" class="date_selection">
                                                <option value="all">All</option>
                                                <option value="Card">Card</option>
                                                <option value="Check">Check</option>
                                                <option value="Venmo">Venmo</option>
                                                <option value="Paypal">Paypal</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div style="margin-right: 20px;">
                                    <div class="row filter_row" style="padding-bottom: 2px;">
                                        <p class="font_color date_p">Payment Status |  </p>
                                        <div class="paymen_type_div date_selection">
                                            <div class="paymen_type_div date_selection">
                                                <select id="paymentStatus" class="date_selection">
                                                    <option value="all">All</option>
                                                    <option value="Paid">Paid</option>
                                                    <option value="Partial">Partial</option>
                                                    <option value="Pending">Pending</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div style="margin-left: 20px; padding-top: 4px;">
                                    <div class="row" style="padding-bottom: 2px;">
                                        <a href="#" class="date_p" id="pin-filter" title="Filter">
                                            <i class="fa fa-filter " style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                            Filter
                                        </a>
                                    </div>
                                </div>

                                <div class="ml-auto print_btn">
                                    <input class="search_class" id="searchOrder" type="text" placeholder="Organization or Order">
                                </div>

                            </div>

                            <div class="recent_order" style=" padding-top: 20px; overflow-x: auto;">
                                <div style="margin-bottom:10px;">
                                    Show
                                    <select id="rowsPerPage">
                                        <option value="5">5</option>
                                        <option value="10" selected>10</option>
                                        <option value="20">20</option>
                                        <option value="50">50</option>
                                    </select> entries
                                </div>
                                <table class="table align-items-center" id="recent_order_table" style="min-width: 100%;">
                                    <thead style="background-color: #717070;">
                                        <th scope="col" class="table_header_text" style="">PAYMENT ID </th>
                                        <th scope="col" class="table_header_text" style="">ORDER ID  </th>
                                        <th scope="col" class="table_header_text" style="text-align: right;">AMOUNT </th>
                                        <th scope="col" class="table_header_text" style="text-align: center;">ORDER PAYMENT STATUS </th>
                                        <th scope="col" class="table_header_text" style="">TEAM NAME</th>
                                    </thead>

                                    <tbody id="total_orders_body">

                                    </tbody>

                                </table>

                                <div id="pagination" style="margin-top:10px; text-align: right;"></div>
                            </div>

                        </div>

                        <div class="tab-pane fade" id="tab2" role="tabpanel" aria-labelledby="payment_tab">
                            <div class="row date_div">
                                <div>
                                    <i class="fa fa-calendar date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="start-date-pending" name="start-date-pending" max="" value="">
                                    <i class="fa fa-arrow-right date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="end-date-pending" name="end-date-pending" max="" value="">
                                </div>

                                <div class="row"  style="margin-left: 0px; padding-top: 25px; width: 100%; padding-bottom: 5px; border-bottom: 1px solid lightgray;">


                                    <div class="ml-auto print_btn">
                                        <input class="search_class" id="searchPayment" type="text" placeholder=" Search">
                                    </div>

                                </div>

                                <div class="recent_order" style=" padding-top: 20px; overflow-x: auto; width: 100%;">
                                    <table class="table align-items-center" id="recent_pending_table" style="min-width: 100%;">
                                        <thead style="background-color: #717070;">
                                            <th scope="col" class="table_header_text">ORDER ID</th>
                                            <th scope="col" class="table_header_text">ORGANIZATION NAME</th>
                                            <th scope="col" class="table_header_text" style="text-align: right;">ORDER AMOUNT</th>
                                            <th scope="col" class="table_header_text" style="text-align: right;">PENDING AMOUNT</th>
                                            <th scope="col" class="table_header_text" style="text-align: center;">PHONE NUMBER </th>
                                        </thead>

                                        <tbody id="pending_orders">

                                        </tbody>

                                    </table>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="tab-pane fade" id="tab3" role="tabpanel" aria-labelledby="invoice_tab">
                            <div class="row date_div">
                                <div>
                                    <i class="fa fa-calendar date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="start-date-invoice" name="start-date-invoice" max="" value="">
                                    <i class="fa fa-arrow-right date_p" style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                    <input class="date_selection" type="date" id="end-date-invoice" name="end-date-invoice" max="" value="">
                                </div>

                                <div class="ml-auto row">
                                    <b class="" style="color: gray;"> Results: </b>
                                    <div class="total_amount">
                                        <input type="text" class="invoice_result_input" id="total_invoice">
                                    </div>
                                    <p class="result_p">Total Invoices</p>
                                    <div class="paid_result">
                                        <input type="text" class="invoice_result_input" id="paid_invoice">
                                    </div>
                                    <p class="result_p">Paid </p>
                                    <div class="partial_result">
                                        <input type="text" class="invoice_result_input" id="partial_invoice">
                                    </div>
                                    <p class="result_p">Partial </p>
                                    <div class="pending_result">
                                        <input type="text" class="invoice_result_input" id="pending_invoice">
                                    </div>
                                    <p class="result_p" style="margin-right: 5px;">Pending</p>
                                </div>

                                <div class="row"  style="margin-left: 0px; padding-top: 25px; width: 100%; padding-bottom: 5px; border-bottom: 1px solid lightgray;">

                                    <div style="margin-right: 20px;">
                                        <div class="row filter_row" style="padding-bottom: 2px;">
                                            <p class="font_color date_p">Payment Type |  </p>
                                            <div class="paymen_type_div date_selection">
                                                <select id="invoicePaymentType" class="date_selection">
                                                    <option value="all">All</option>
                                                    <option value="Online">Card</option>
                                                    <option value="Check">Check</option>
                                                    <option value="Venmo">Venmo</option>
                                                    <option value="Paypal">Paypal</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div style="margin-right: 20px;">
                                        <div class="row filter_row" style="padding-bottom: 2px;">
                                            <p class="font_color date_p">Payment Status |  </p>
                                            <div class="paymen_type_div date_selection">
                                                <select id="invoicePaymentStatus" class="date_selection">
                                                    <option value="all">All</option>
                                                    <option value="Paid">Paid</option>
                                                    <option value="Partial">Partial</option>
                                                    <option value="Pending">Pending</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div style="margin-left: 20px; padding-top: 4px;">
                                        <div class="row" style="padding-bottom: 2px;">
                                            <a href="#" class="date_p" id="pin-filter-invoice" title="Filter">
                                                <i class="fa fa-filter " style="padding-left: 5px; padding-top: 4px; padding-right: 5px;"></i>
                                                Filter
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="recent_order" style=" padding-top: 20px; overflow-x: auto; width: 100%;">
                                    <table class="table align-items-center" id="recent_invoice_table" style="min-width: 100%;">
                                        <thead style="background-color: #717070;">
                                            <th scope="col" class="table_header_text">ORDER ID</th>
                                            <th scope="col" class="table_header_text">ORGANIZATION </th>
                                            <th scope="col" class="table_header_text">TOTAL ($)  </th>
                                            <th scope="col" class="table_header_text">PAID ($)</th>
                                            <th scope="col" class="table_header_text">PAYMENT STATUS </th>
                                            <th scope="col" class="table_header_text">PAYMENT APPROVAL </th>
                                            <th scope="col" class="table_header_text">PAYMENT TYPE </th>
                                            <th scope="col" class="table_header_text">CREATED DATE </th>
                                            <th scope="col" class="table_header_text">IN HAND DUE DATE </th>
                                        </thead>

                                        <tbody id="invoice_body">

                                        </tbody>

                                    </table>
                                </div>
                            </div>

                        </div> --}}
                    </div>
                </div>
            </div>
        </div>


    </div>

    <div class="modal fade" id="transactionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Transaction Details</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="transactionModalBody">
                Loading...
            </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="chartDataModal" tabindex="-1" aria-labelledby="chartDataModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chartDataModalLabel">
                        Orders on <span id="modal-date"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <!-- AJAX-loaded content will appear here -->
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="text/javascript" src="https://cdn.canvasjs.com/canvasjs.min.js"></script>


   <script>
let salesChartInstance = null;

const colors = [
    'red','blue','green','orange','purple','brown','teal','pink','gray','black'
];

function renderSalesChart(labels, chartData, stopAtCurrentMonth = true) {
    const currentMonth = new Date().getMonth();

    const datasets = chartData.map((user, index) => {
        let data = [...user.data];

        if (stopAtCurrentMonth) {
            for (let i = currentMonth + 1; i < data.length; i++) {
                data[i] = null;
            }
        }

        return {
            label: user.label,
            data: data,
            borderColor: colors[index % colors.length],
            backgroundColor: colors[index % colors.length],
            fill: false,
            tension: 0
        };
    });

    if (salesChartInstance) {
        salesChartInstance.data.labels = labels;
        salesChartInstance.data.datasets = datasets;
        salesChartInstance.update();
    } else {
        const ctx = document.getElementById('chartRepContainer').getContext('2d');
        salesChartInstance = new Chart(ctx, {
            type: 'line',
            data: { labels: labels, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'nearest', intersect: true },
                plugins: {
                    tooltip: {
                        enabled: true,
                        mode: 'nearest',
                        intersect: true
                    }
                },
                scales: {
                    x: { title: { display: true, text: 'Months' } },
                    y: { title: { display: true, text: 'Sales Total' }, beginAtZero: true }
                },
                onClick: function(evt, activeEls) {
                    if (activeEls.length > 0) {
                        const chart = activeEls[0].element.$context.chart;
                        const datasetIndex = activeEls[0].datasetIndex;
                        const dataIndex = activeEls[0].index;

                        const selectedLabel = chart.data.labels[dataIndex]; // e.g. "Sep"
                        const selectedUser = chart.data.datasets[datasetIndex].label; // e.g. "John Doe"

                        const year = document.getElementById('Year').value || new Date().getFullYear();
console.log(year, selectedLabel, selectedUser);
                        fetchMonthSalesData(year, selectedLabel, selectedUser);
                    }
                }
            }
        });
    }
}

// Function to fetch data for clicked point
function fetchMonthSalesData(year, month, userName) {
    $.ajax({
        url: "{{ route('sales.month.details') }}",
        method: 'GET',
        data: { year: year, month: month, user_name: userName },
        success: function(response) {
            $('#chartDataModal .modal-body').html(response.html);
            $('#chartDataModal').modal('show');
        },
        error: function(xhr) {
            console.error('Error:', xhr.responseText);
        }
    });
}

// Filter button click
document.getElementById('filter-lineChart').addEventListener('click', function(e) {
    e.preventDefault();

    const year = document.getElementById('Year').value;
    const userId = document.getElementById('sales_rep_sales').value;

    document.querySelector('.loader').classList.remove('hide');

    $.ajax({
        url: '{{ route('chart.data') }}',
        method: 'GET',
        data: { year: year, user_id: userId },
        success: function(data) {
            renderSalesChart(data.labels, data.chartData, false);
        },
        error: function(error) {
            console.log('Error fetching data:', error);
        },
        complete: function() {
            document.querySelector('.loader').classList.add('hide');
        }
    });
});

// Initial load
renderSalesChart(@json($labels), @json($chartData), true);
</script>




    <script>
        // Get the current date
        const currentDate = new Date();
        const day = String(currentDate.getDate()).padStart(2, '0');
        const month = String(currentDate.getMonth() + 1).padStart(2, '0'); // Months are zero-indexed
        const year = currentDate.getFullYear();

        // Format the date as desired (e.g., "YYYY-MM-DD")
        const formattedDate = `${day}`;
// console.log(day);
        // Set the formatted date as the background text
        // document.getElementById('backgroundDate').textContent = day;
    </script>

    {{-- Activities table  --}}
    <script>

        var activities = @json($activities);
        // console.log(activities);

        var tableBody = document.getElementById('activity_table_dashboard');

        // Function to truncate text
        function truncateText(text, maxLength) {
            if (typeof text !== 'string') {
                if (text === null || text === undefined) {
                    return '';
                }

                return text;
            }
            if (text.length > maxLength) {
                return text.substring(0, maxLength) + '...';
            } else {
                return text;
            }
        }

        activities.forEach(transaction => {
            var row = tableBody.insertRow();

            // Truncate activity_subject and activity_note
            var truncatedSubject = truncateText(transaction.activity_subject, 30);
            var truncatedNote = truncateText(transaction.activity_note, 25);
            var truncatedOrganization = truncateText(transaction.organization_details.organization_name, 25);

            row.innerHTML = `
            <th style="width: 45px; border: unset; padding: 0.4rem;"><a href="#" class="activity-edit" data-activiy_id="${transaction.id}"><i class="fa fa-eye"></i></a></th>
                <th style="width: 30%; border: unset; padding: 0.4rem;">
                    <a href="#" class="activity-edit" data-activiy_id="${transaction.id}">${truncatedSubject}</a>
                </th>
                <td style="border: unset; padding: 0.4rem;" class="note_p">
                    ${truncatedOrganization}
                </td>
            `;
        });

        function fetchDataFromController() {
            var userId = document.getElementById('selected_user_id').value;

            $.ajax({
                url: '{{ route('filterActivities') }}',
                method: 'GET',
                data: {
                    userId: userId
                },
                beforeSend: function () {

                },
                success: function (data) {
                    // console.log(data);

                    if (!Array.isArray(data.activity)) {
                        return;
                    }

                    var activities = data.activity;
                    var tableBody = document.getElementById('activity_table_dashboard');
                    tableBody.innerHTML = '';

                    function truncateText1(text, maxLength) {
                        if (typeof text !== 'string') {
                            if (text === null || text === undefined) {
                                return '';
                            }

                            return text;
                        }
                        if (text.length > maxLength) {
                            return text.substring(0, maxLength) + '...';
                        } else {
                            return text;
                        }
                    }

                    activities.forEach(transaction => {
                        var row = tableBody.insertRow();

                        var truncatedSubject = truncateText1(transaction.activity_subject, 30);
                        var truncatedNote = truncateText1(transaction.activity_note, 25);
                        var truncatedOrganization = truncateText1(transaction.organization_details.organization_name, 25);

                        row.innerHTML = `
                            <th style="width: 45px; border: unset; padding: 0.4rem;"><a href="#" class="activity-edit" data-activiy_id="${transaction.id}"><i class="fa fa-eye"></i></a></th>
                            <th style="width: 30%; border: unset; padding: 0.4rem;">
                                <a href="#" class="activity-edit" data-activiy_id="${transaction.id}">${truncatedSubject}</a>
                            </th>
                            <td style="border: unset; padding: 0.4rem;" class="note_p">
                                ${truncatedOrganization}
                            </td>
                        `;
                    });

                },
                error: function (error) {
                    console.log('Error fetching data:', error);
                },
                complete: function() {

                }
            });
        }

        // Add change event listeners to select box
        document.getElementById('selected_user_id').addEventListener('change', fetchDataFromController);


        $(document).ready( function () {
                // var now_date = moment().format('L');
                // duDatepicker('.date-picker', 'setValue', now_date, { format: 'dd mmm, yyyy' });

                // var layout_id = $('#layout_id').val();
                // if (layout_id == 0) {
                //     $.ajax({
                //         url: "{{ url('activities/column_layout') }}",
                //         type: "POST",
                //         data: { '_token':'{{csrf_token()}}' },
                //         success: function (data) {
                //             console.log(data);
                //         },
                //     });
                // }
                $('.date-picker').datepicker({
                    dateFormat: 'mm/dd/yy', // Date picker format
                    showAnim: 'slideDown',
                    changeMonth: true,
                    changeYear: true,
                    onSelect: function(dateText) {
                        $(this).trigger('change');
                    }
                });

                var activityTable = $('#activity_table').DataTable({
                    colReorder: true,
                    stateSave: true,
                    "autoWidth": false,
                    "pageLength": 50,
                    "columnDefs": [
                        { "type": "date", "targets": 1 }
                    ],
                    "drawCallback": function(settings) {
                        // displayTable();
                    }
                });

                // save column order when move
                activityTable.on('column-reorder', function (e, settings, details) {
                    var column_reorder = $('#column_reorder').val();

                    if (column_reorder == 0) {
                        var column_order = '[0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10]';

                    } else {
                        var columnStr = localStorage.getItem("DataTables_activity_table_/activities");
                        var columnObj = JSON.parse(columnStr);
                        var colReorder = new $.fn.dataTable.ColReorder( activityTable );
                        var curr = colReorder.fnOrder();
                        var column_order = JSON.stringify(curr);
                    }

                    console.log(column_order);

                    var interface_name = 'Activity';
                    var interface_id = 14;

                    $.ajax({
                        url: '{{ route("datatable.column_order") }}',
                        type: "POST",
                        data: {
                            'interface_name': interface_name, 'interface_id': interface_id, 'column_order':column_order, '_token':'{{csrf_token()}}'
                        },
                        beforeSend: function () {
                            $(".se-pre-con").fadeIn('slow');
                        },
                        success: function(data) {
                            console.log(data);
                            $('#column_reorder').val(column_order);
                        },
                        complete: function () {
                            // displayTable();
                            $(".se-pre-con").fadeOut('slow');
                        }
                    });
                });

                var user_id = $('#loggedin_user_id').val();
                var filter = $('input:radio.activity-filter:checked').val();
                var from_date = '01-01-2000';
                var to_date = '01-01-2050';
                getActivities(user_id, filter, from_date, to_date);

                // $(document).on('click', function(event) {
                //     if (!$(event.target).closest('#search_input_text').length) {
                //         searchActivities();
                //     }
                // });

                // $('#search_input_text').keypress(function(event) {
                //     if (event.which === 13) {
                //         searchActivities();
                //     }
                // });

                // function searchActivities() {
                //     var search_input_text = $('#search_input_text').val().trim();
                //     if (search_input_text !== '') {
                //         var user_id = $('#loggedin_user_id').val();
                //         var filter = $('input:radio.activity-filter:checked').val();
                //         var from_date = 0;
                //         var to_date = search_input_text;
                //         getActivities(user_id, filter, from_date, to_date);
                //     }
                // }

                function getActivities(user_id, filter, from_date, to_date) {
                    console.log(user_id, filter, from_date, to_date);
                    $.ajax({
                        url: '{{ url("activities/get_activities") }}/'+user_id+'/'+filter+'/'+from_date+'/'+to_date,
                        type: "GET",
                        dataType: 'json',
                        beforeSend: function () {
                            $(".se-pre-con").fadeIn('slow');
                        },
                        success: function (data) {
                            if (data[1] < 10) {
                                var activity_count = '0'+data[1];
                            } else {
                                var activity_count = data[1];
                            }
                            $('#activity_count').html(activity_count);

                            // makeTable(data[0]);
                            $('#search_input_text').val('');
                        },
                        complete: function () {
                            // displayTable();
                            $(".se-pre-con").fadeOut('slow');
                        }
                    });
                }



                $('#loggedin_user_id').on('change', function() {
                    var user_id = $(this).val();
                    var filter = $('.active .activity-filter').val();
                    var from_date = '01-01-2000';
                    var to_date = '01-01-2050';

                    getActivities(user_id, filter, from_date, to_date);
                });

                $('input:radio.activity-filter').on('change', function() {
                    var user_id = $('#loggedin_user_id').val();
                    var filter = $(this).val();
                    var from_date = '01-01-2000';
                    var to_date = '01-01-2050';

                    if (filter == 3) {
                        $('#select_date_range').modal('show');
                    } else {
                        getActivities(user_id, filter, from_date, to_date);
                    }
                });

                $('#activity_select_period').on('focus', function() {
                    $('#select_date_range').modal('show');
                });

                $('#filter_data').on('click', function() {
                    var user_id = $('#loggedin_user_id').val();
                    var filter = 3;
                    var from_date = '01-01-2000';
                    var to_date = '01-01-2050';

                    $('#select_date_range').modal('hide');

                    getActivities(user_id, filter, from_date, to_date);
                });

                $('body').on('click', '.activity-edit', function(e){
                    e.preventDefault();
                    var activity_id = $(this).data('activiy_id');
                    $('#activity_delete_button').show();

                    $.ajax({
                        url:"{{ url('activities/get_organizations') }}",
                        method:'GET',
                        dataType:'json',
                        beforeSend: function () {
                            $(".se-pre-con").fadeIn('slow');
                        },
                        success: function (data){
                            var organizations = data;

                            var org_options = '<option value="">Select an Organization</option>';
                            for (let i = 0; i < organizations.length; i++) {
                                org_options += '<option value="'+organizations[i].id+'">'+organizations[i].organization_name+'</option>';
                            }
                            $('#activity_organization_id').html(org_options);
                        },
                        complete: function () {
                            $.ajax({
                                url:"{{ url('activities/get_activity_by_id') }}/"+activity_id,
                                method:'GET',
                                dataType:'json',
                                success: function (data){
                                    console.log(data);
                                    var start_date = moment(data.start_date).format('L');
                                    var start_time = moment(data.start_date).format('LT');
                                    var due_date = moment(data.due_date).format('L');

                                    var today_day = moment().format('dddd, MMMM Do');
                                    var today_date = moment().format('L');
                                    $('#selected_day').html(today_day);
                                    $('#selected_date').val(today_date);

                                    var today_date = today_date.replace(/\//g, '-');
                                    getActivitiesByDate(today_date);

                                    $('#activity_note').val('');
                                    $('#activity_order_id').val('').trigger('change');
                                    $('#activity_organization_id').val('').trigger('change');
                                    $('#activity_contact_id').val('').trigger('change');

                                    $('#activity_id').val(activity_id);
                                    $('#activity_subject').val(data.activity_subject);
                                    $('#activity_note').val(data.activity_note);
                                    quill.clipboard.dangerouslyPasteHTML(data.activity_note);
                                    $('#activity_priority').val(data.priority).trigger('change');
                                    $('#start_date').val(start_date);
                                    if(moment(data.start_date).format('HH:mm:ss') !== '00:00:00'){
                                        $('#start_time').val(start_time);
                                    }else{
                                        $('#start_time').val('');
                                    }
                                    $('#due_date').val(due_date);
                                    $('#activity_user_id').val(data.assigned_to).trigger('change');

                                    $('#activity_organization_id').val(data.organization_id).trigger('change');
                                    activity_order_id = data.order_id;
                                    activity_contact_id = data.contact_id;

                                    $('#submit_btn_text').html('Update');
                                    $('#new_activity_form_title').html('Edit Activity');
                                    $('#is_done_div').removeAttr('hidden');
                                    $('#add_activity_form').attr('action', '{{ route("activities.update") }}');


                                    var assignedUserName = '';
                                    var modifiedUserName = '';


                                    var all_users = @json($users);
                                    var auth_user = @json(auth()->user()->id);

                                    if(data.created_by !== null){
                                        var assignedUser = all_users.find(user => user.id == data.created_by);
                                    }else{
                                        var assignedUser = all_users.find(user => user.id == data.assigned_to);
                                    }
                                    if(assignedUser){
                                        if(assignedUser.id == auth_user){
                                            assignedUserName = assignedUser.name + ' (You)'
                                        }else{
                                            assignedUserName = assignedUser.name
                                        }
                                    }else{
                                        assignedUserName = '';
                                    }
                                    if(data.modified_by !== null){
                                        var modifiedUser = all_users.find(user => user.id == data.modified_by);
                                        if(modifiedUser){
                                            if(modifiedUser.id == auth_user){
                                                modifiedUserName = modifiedUser.name + ' (You)'
                                            }else{
                                                modifiedUserName = modifiedUser.name
                                            }
                                        }else{
                                            modifiedUserName = '';
                                        }
                                    }

                                    $('#created_at_tr').html(`<td style="color: grey;padding-top: .5rem;">Created : ${formatDate(data.created_at)}  ${assignedUserName} </td>`);
                                    $('#modified_at_tr').html(`<td style="color: grey;">Last Modified : ${formatDate(data.updated_at)}  ${modifiedUserName} </td>`);


                                },
                                complete: function () {
                                    // $('#activity_popup').show(700);
                                    $('#activity_modal_new').modal('show');
                                    $(".se-pre-con").fadeOut('slow');
                                }
                            });

                        }
                    });


                });

                $('body').on('click', '.activity-chechbox', function() {
                    var activity_array = [];
                    $('.activity-chechbox:checked').each(function () {
                        activity_array.push($(this).val());
                    });

                    if (activity_array.length > 0) {
                        $('#mark_as_done_activites').val(activity_array);
                        $('#mark_to_delete_activites').val(activity_array);
                        $('.activity-top-controls').show(700);
                    } else {
                        $('#mark_as_done_activites').val('');
                        $('#mark_to_delete_activites').val('');
                        $('.activity-top-controls').hide(700);
                    }
                });
            });

            function formatDate(dateString) {
                // Create a new Date object from the dateString
                var date = new Date(dateString);

                // Extract the day, month, and year
                var day = String(date.getDate()).padStart(2, '0');
                var month = String(date.getMonth() + 1).padStart(2, '0'); // Months are zero-based
                var year = date.getFullYear();

                // Format the date as DD/MM/YYYY
                return `${day}/${month}/${year}`;
            }

    </script>
    {{--End Activities table  --}}

    {{-- Total order table --}}
    <script>

        document.addEventListener("DOMContentLoaded", function () {
            // ====== Transactions Table ======
            const trx_startDate = document.getElementById('start-date-received');
            const trx_endDate = document.getElementById('end-date-received');
            const today = new Date();

            const endYear = today.getFullYear();
            const endMonth = ('0' + (today.getMonth() + 1)).slice(-2);
            const endDay = ('0' + today.getDate()).slice(-2);
            const formattedEndDate = `${endYear}-${endMonth}-${endDay}`;
            trx_startDate.max = formattedEndDate;
            trx_endDate.max = formattedEndDate;

            trx_startDate.addEventListener('input', () => trx_startDate.blur());
            trx_endDate.addEventListener('input', () => trx_endDate.blur());

            var TransactionsArray = @json($TrasnsactionsArray);

            let trx_tableBody = document.getElementById('total_orders_body');
            let trx_pagination = document.getElementById('pagination');
            let trx_rowsPerPageSelect = document.getElementById('rowsPerPage');
            let trx_searchInput = document.getElementById('searchOrder');
            let trx_currentPage = 1;
            let trx_rowsPerPage = parseInt(trx_rowsPerPageSelect.value);

            function trx_applyFilters() {
                const startDate = trx_startDate.value;
                const endDate = trx_endDate.value;
                const paymentType = document.getElementById('paymentType').value;
                const paymentStatus = document.getElementById('paymentStatus').value;
                const searchValue = trx_searchInput.value.toLowerCase();

                return TransactionsArray.filter(transaction => {
                    let isValid = true;

                    if (startDate && endDate) {
                        let paymentDateObj = new Date(transaction.PaymentDate);
                        let startDateObj = new Date(startDate);
                        let endDateObj = new Date(endDate);
                        if (paymentDateObj < startDateObj || paymentDateObj > endDateObj) isValid = false;
                    }

                    if (paymentType !== 'all' && transaction.PaymentType !== paymentType) isValid = false;

                    if (paymentStatus !== 'all') {
                        if (paymentStatus === 'Paid' && transaction.OrderStatus != 2) isValid = false;
                        if (paymentStatus === 'Partial' && transaction.OrderStatus != 1) isValid = false;
                        if (paymentStatus === 'Pending' && transaction.OrderStatus == 2) isValid = false;
                    }

                    if (searchValue) {
                        let combined = `${transaction.TransactionID} ${transaction.Order} ${transaction.TeamName}`.toLowerCase();
                        if (!combined.includes(searchValue)) isValid = false;
                    }

                    return isValid;
                });
            }

            function trx_renderTable() {
                let filteredData = trx_applyFilters();
                trx_tableBody.innerHTML = "";
                if (filteredData.length === 0) return;

                let start = (trx_currentPage - 1) * trx_rowsPerPage;
                let end = start + trx_rowsPerPage;
                let paginatedItems = filteredData.slice(start, end);

                paginatedItems.forEach(transaction => {
                    let statusHtml = '';
                    if (transaction.OrderStatus == 2) statusHtml = `<span class="badge badge-pill" style="color:#47D6B6;background-color:#d7ffcc;width:100%">Paid</span>`;
                    else if (transaction.OrderStatus == 1) statusHtml = `<span class="badge badge-pill" style="color:#d65a47;background-color:#ffcccc;width:100%">Partial</span>`;
                    else statusHtml = `<span class="badge badge-pill" style="color:#FFB916;background-color:#ffffcc;width:100%">Pending</span>`;

                    let row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="font_color row_padding">
                            <a href="#" class="edit-order received_payment" id="" data-value="${transaction.TransactionID}">
                                ${transaction.TransactionID}
                            </a>
                        </td>
                        <td class="font_color row_padding">${transaction.Order}</td>
                        <td class="font_color row_padding" style="text-align: right;">
                            ${parseFloat(transaction.Amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </td>
                        <td class="font_color row_padding">${statusHtml}</td>
                        <td class="font_color row_padding">${transaction.TeamName}</td>
                    `;

                    trx_tableBody.appendChild(row);
                });
            }

            function trx_renderPagination() {
                let filteredData = trx_applyFilters();
                trx_pagination.innerHTML = "";
                let totalPages = Math.ceil(filteredData.length / trx_rowsPerPage);
                if (totalPages <= 1) return;

                let prevBtn = document.createElement('button');
                prevBtn.innerText = '<';
                prevBtn.classList.add("pagination_btn")
                prevBtn.disabled = trx_currentPage === 1;
                prevBtn.addEventListener('click', () => { if (trx_currentPage > 1) trx_currentPage--; trx_renderTable(); trx_renderPagination(); });
                trx_pagination.appendChild(prevBtn);

                let startPage = Math.max(1, trx_currentPage - 1);
                let endPage = Math.min(totalPages, trx_currentPage + 1);

                if (startPage > 1) { addPageBtn(1); if (startPage > 2) addDots(); }
                for (let i = startPage; i <= endPage; i++) addPageBtn(i);
                if (endPage < totalPages) { if (endPage < totalPages - 1) addDots(); addPageBtn(totalPages); }

                let nextBtn = document.createElement('button');
                nextBtn.innerText = '>';
                nextBtn.classList.add("pagination_btn")
                nextBtn.disabled = trx_currentPage === totalPages;
                nextBtn.addEventListener('click', () => { if (trx_currentPage < totalPages) trx_currentPage++; trx_renderTable(); trx_renderPagination(); });
                trx_pagination.appendChild(nextBtn);

                function addPageBtn(page) {
                    let btn = document.createElement('button');
                    btn.innerText = page;
                    btn.classList.add((page === trx_currentPage ? "pagination_btn_active" : "pagination_btn"));
                    btn.addEventListener('click', () => { trx_currentPage = page; trx_renderTable(); trx_renderPagination(); });
                    trx_pagination.appendChild(btn);
                }
                function addDots() {
                    let span = document.createElement('span'); span.innerText = "..."; trx_pagination.appendChild(span);
                }
            }

            trx_rowsPerPageSelect.addEventListener('change', () => { trx_rowsPerPage = parseInt(trx_rowsPerPageSelect.value); trx_currentPage = 1; trx_renderTable(); trx_renderPagination(); });
            trx_searchInput.addEventListener('keyup', () => { trx_currentPage = 1; trx_renderTable(); trx_renderPagination(); });
            document.getElementById('pin-filter').addEventListener('click', e => { e.preventDefault(); trx_currentPage = 1; trx_renderTable(); trx_renderPagination(); });

            trx_renderTable(); trx_renderPagination();


            // ====== Pending Orders Table ======
            const pending_startDate = document.getElementById('start-date-pending');
            const pending_endDate = document.getElementById('end-date-pending');
            pending_startDate.max = formattedEndDate;
            pending_endDate.max = formattedEndDate;
            pending_startDate.addEventListener('input', () => pending_startDate.blur());
            pending_endDate.addEventListener('input', () => pending_endDate.blur());

            var PendingOrders = @json($pendingOrders);
            let pending_tableBody = document.getElementById('pending_orders');
            let pending_searchInput = document.getElementById('searchPayment');
            let pending_currentPage = 1;
            let pending_rowsPerPage = 10;
            let pending_pagination = document.createElement('div');
            pending_pagination.id = "pending_pagination";
            pending_tableBody.parentNode.appendChild(pending_pagination);

            function pending_applyFilters() {
                const startDate = pending_startDate.value;
                const endDate = pending_endDate.value;
                const searchValue = pending_searchInput.value.toLowerCase();

                return PendingOrders.filter(order => {
                    let isValid = true;
                    if (startDate && endDate && order.created_at) {
                        let orderDate = new Date(order.created_at);
                        let startObj = new Date(startDate);
                        let endObj = new Date(endDate);
                        if (orderDate < startObj || orderDate > endObj) isValid = false;
                    }
                    if (searchValue) {
                        let combined = `${order.id} ${order.order_total} ${order.pending_amount} ${order.phone ?? ''}`.toLowerCase();
                        if (!combined.includes(searchValue)) isValid = false;
                    }
                    return isValid;
                });
            }

            function pending_renderTable() {
                let filteredData = pending_applyFilters();
                pending_tableBody.innerHTML = "";
                if (filteredData.length === 0) return;

                let start = (pending_currentPage - 1) * pending_rowsPerPage;
                let end = start + pending_rowsPerPage;
                let paginatedItems = filteredData.slice(start, end);

                paginatedItems.forEach(order => {
                    let row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="font_color row_padding">
                            <a href="#" class="edit-order orderDetails" data-value="${order.id}">
                                ${order.id}
                            </a>
                        </td>
                        <td style="">${order.organization_details.organization_name}</td>
                        <td style="text-align: right;">${(order.order_total ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                        <td style="text-align: right;">${(order.pending_amount ?? 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                        <td style="text-align: center;">${order.phone_no ?? '-'}</td>
                    `;
                    pending_tableBody.appendChild(row);
                });

            }

            function pending_renderPagination() {
                let filteredData = pending_applyFilters();
                pending_pagination.innerHTML = "";
                let totalPages = Math.ceil(filteredData.length / pending_rowsPerPage);
                if (totalPages <= 1) return;

                let prevBtn = document.createElement('button');
                prevBtn.innerText = '<';
                prevBtn.classList.add("pagination_btn")
                prevBtn.disabled = pending_currentPage === 1;
                prevBtn.addEventListener('click', () => { if (pending_currentPage > 1) pending_currentPage--; pending_renderTable(); pending_renderPagination(); });
                pending_pagination.appendChild(prevBtn);

                let startPage = Math.max(1, pending_currentPage - 1);
                let endPage = Math.min(totalPages, pending_currentPage + 1);

                if (startPage > 1) { addPageBtn(1); if (startPage > 2) addDots(); }
                for (let i = startPage; i <= endPage; i++) addPageBtn(i);
                if (endPage < totalPages) { if (endPage < totalPages - 1) addDots(); addPageBtn(totalPages); }

                let nextBtn = document.createElement('button');
                nextBtn.innerText = '>';
                nextBtn.classList.add("pagination_btn")
                nextBtn.disabled = pending_currentPage === totalPages;
                nextBtn.addEventListener('click', () => { if (pending_currentPage < totalPages) pending_currentPage++; pending_renderTable(); pending_renderPagination(); });
                pending_pagination.appendChild(nextBtn);

                function addPageBtn(page) {
                    let btn = document.createElement('button');
                    btn.innerText = page;
                    btn.classList.add((page === pending_currentPage ? "pagination_btn_active" : "pagination_btn"));
                    btn.addEventListener('click', () => { pending_currentPage = page; pending_renderTable(); pending_renderPagination(); });
                    pending_pagination.appendChild(btn);
                }
                function addDots() {
                    let span = document.createElement('span'); span.innerText = "..."; pending_pagination.appendChild(span);
                }
            }

            pending_searchInput.addEventListener('keyup', () => { pending_currentPage = 1; pending_renderTable(); pending_renderPagination(); });
            pending_startDate.addEventListener('change', () => { pending_currentPage = 1; pending_renderTable(); pending_renderPagination(); });
            pending_endDate.addEventListener('change', () => { pending_currentPage = 1; pending_renderTable(); pending_renderPagination(); });

            pending_renderTable(); pending_renderPagination();
        });


        // Search order

        // $(document).ready(function() {
        //     var searchValue = null; // Initialize searchValue as null

        //     $('#searchOrder').on('keyup', function(e) {
        //         if (e.key === 'Enter') {
        //             if ($('#searchOrder').val().trim() === '') {
        //             location.reload();
        //         } else {
        //             performSearch();
        //         }
        //         }
        //     });

        //     $('#searchOrder').on('blur', function() {
        //         if ($('#searchOrder').val().trim() === '') {
        //             location.reload();
        //         } else {
        //             performSearch();
        //         }
        //     });

        //     function performSearch() {
        //         var inputValue = $('#searchOrder').val().trim();
        //         if (inputValue !== searchValue) { // Check if the input value has changed
        //             searchValue = inputValue; // Update searchValue
        //             $.ajax({
        //                 url: "{{ route('orderSearchOrder') }}",
        //                 type: 'POST',
        //                 data: {
        //                     _token: '{{ csrf_token() }}',
        //                     searchValue: searchValue
        //                 },
        //                 success: function(response) {
        //                     // Update your UI with the retrieved data
        //                     console.log(response);
        //                     searchTable(response);
        //                 },
        //                 error: function(xhr) {
        //                     console.error(xhr.responseText);
        //                 }
        //             });
        //         }
        //     }
        // });

        // function searchTable(response) {

        //     var ordersData = response.orders;

        //     var orderTotalCount = response.orderTotalCount;
        //     var orderStatusId1Count = response.orderStatusId1Count;
        //     var orderStatusId3Count = response.orderStatusId3Count;
        //     var orderStatusId4Count = response.orderStatusId4Count;
        //     var orderStatusId7Count = response.orderStatusId7Count;

        //     var tableBody = document.getElementById('total_orders_body');
        //     tableBody.innerHTML = '';

        //     var totalAmount = 0; // Initialize total amount variable


        //     ordersData.forEach(transaction => {

        //         var uniqueFactories = Array.from(new Set(transaction.order_items.map(item => {
        //             return item.factory_details ? item.factory_details.factory_code : null;
        //         }).filter(factoryCode => factoryCode !== null)));

        //         var factories = uniqueFactories.join(', ');

        //         var testPrintNeeded = transaction.order_items.some(item => item.test_print_needed === 1) ? 'Yes' : 'No';

        //         var orderType;

        //         if (transaction.is_urgent == 1){
        //             orderType = 'Urgent Order'
        //         } else if (transaction.order_type == 0 && transaction.is_reordered == 0) {
        //             orderType = 'Bulk New Order'
        //         } else if (transaction.order_type == 1 && transaction.is_reordered == 0) {
        //             orderType = 'TS Order'
        //         } else if (transaction.is_reordered == 1) {
        //             orderType = 'Reorder'
        //         } else {
        //             orderType = 'New Order'
        //         }

        //         var row = tableBody.insertRow();

        //         var date = new Date(transaction.created_at);
        //         var formattedCreatedDate = ('0' + (date.getMonth() + 1)).slice(-2) + '/' + ('0' + date.getDate()).slice(-2) + '/' + date.getFullYear();

        //         var productionDate = transaction.production_date ? transaction.production_date : '';
        //         var exFactoryDate = transaction.ex_factory_date ? transaction.ex_factory_date : '';
        //         var dueDate = transaction.due_date ? transaction.due_date : '';


        //         row.innerHTML = `
        //             <td class="table_body_text"><i class="fa fa-star" style="color: ${transaction.flag}"></i></td>
        //             <td class="font_color row_padding"><a href="#" class="edit-order" data-value="${transaction.id}">${transaction.order_no}</a></td>
        //             <td class="font_color row_padding">${transaction.organization_details.organization_name}</td>
        //             <td class="font_color row_padding">${factories}</td>
        //             <td class="font_color row_padding">${dueDate}</td>
        //             <td class="font_color row_padding">${formattedCreatedDate}</td>
        //             <td class="font_color row_padding">${exFactoryDate}</td>
        //             <td class="font_color row_padding">${transaction.user_details.name}</td>
        //         `;
        //     });

        //     if (orderTotalCount === null) {
        //         orderTotalCount = 0;
        //     }
        //     if (orderStatusId1Count === null) {
        //         orderStatusId1Count = 0;
        //     }
        //     if (orderStatusId3Count === null) {
        //         orderStatusId3Count = 0;
        //     }
        //     if (orderStatusId4Count === null) {
        //         orderStatusId4Count = 0;
        //     }
        //     if (orderStatusId7Count === null) {
        //         orderStatusId7Count = 0;
        //     }

        //     document.getElementById('result_input').value = orderTotalCount;
        //     document.getElementById('quote_input').value = orderStatusId1Count;
        //     document.getElementById('production_input').value = orderStatusId3Count;
        //     document.getElementById('fulfil_input').value = orderStatusId4Count;
        //     document.getElementById('calcel_input').value = orderStatusId7Count;

        // }

        $("body").on("click", ".orderDetails", function(){
            // $(".se-pre-con").fadeIn('slow');
            var orderId = $(this).data('value');
            // window.location.replace('order_details/edit/'+orderId+'/order?active_tab=order');
            window.open('order_details/edit/'+orderId+'/order?active_tab=order', '_blank');
        });


        $(document).on("click", ".received_payment", function (e) {
            e.preventDefault();
            let transactionId = $(this).data("value");

            // Show modal first
            $("#transactionModal").modal("show");
            $("#transactionModalBody").html("Loading...");

            $.ajax({
                url: "{{ route('transactionsDetails', ['id' => '__ID__']) }}".replace('__ID__', transactionId),
                type: "GET",
                dataType: "json",
                success: function (data) {
                    console.log(data);
                    let html = `
                        <p><strong>Transaction ID:</strong> ${data.TransactionId}</p>
                        <p><strong>Method:</strong> ${data.Method}</p>
                        <p><strong>Amount:</strong> ${parseFloat(data.Amount).toLocaleString('en-US', { minimumFractionDigits: 2 })}</p>
                    `;
                    if (data.image) {
                        html += `
                            <p><strong>Receipt:</strong></p>
                            <a href="${data.image}" target="_blank">
                                <img src="${data.image}" alt="Receipt Image" style="max-width:100%; height:auto; border:1px solid #ccc; padding:5px; border-radius:6px;" />
                            </a>
                        `;
                    }
                    $("#transactionModalBody").html(html);
                },
                error: function (xhr) {
                    $("#transactionModalBody").html("Failed to load data.");
                }
            });

        });

    </script>
    {{-- End Total order table --}}

    {{-- Payment table  --}}
    {{-- <script>
        document.addEventListener("DOMContentLoaded", function() {
            const dateInput = document.getElementById('start-date-payment');
            const dateEnd = document.getElementById('end-date-payment');
            const today = new Date();
            const tenDaysAgo = new Date(today);
            tenDaysAgo.setDate(today.getDate() - 50);

            const startYear = tenDaysAgo.getFullYear();
            const startMonth = ('0' + (tenDaysAgo.getMonth() + 1)).slice(-2);
            const startDay = ('0' + tenDaysAgo.getDate()).slice(-2);

            const endYear = today.getFullYear();
            const endMonth = ('0' + (today.getMonth() + 1)).slice(-2);
            const endDay = ('0' + today.getDate()).slice(-2);

            const formattedStartDate = `${startYear}-${startMonth}-${startDay}`;
            const formattedEndDate = `${endYear}-${endMonth}-${endDay}`;

            dateInput.value = formattedStartDate;
            dateEnd.value = formattedEndDate;

            dateInput.addEventListener('input', () => {
                dateInput.blur();
            });

            dateEnd.addEventListener('input', () => {
                dateEnd.blur();
            });

            function filterPayments(event) {
                event.preventDefault();

                const startDatePayment = document.getElementById('start-date-payment').value;
                const endDatePayment = document.getElementById('end-date-payment').value;
                const paymentType = document.getElementById('paymentType').value;
                const paymentStatus = document.getElementById('paymentStatus').value;

                $.ajax({
                    url: '{{ route('dashboardPayment') }}',
                    method: 'GET',
                    data: {
                        startDatePayment: startDatePayment,
                        endDatePayment: endDatePayment,
                        paymentType: paymentType,
                        paymentStatus: paymentStatus
                    },
                    beforeSend: function () {
                        // Show loader if needed
                        $(".se-pre-con").fadeIn('slow');
                    },
                    success: function (data) {
                        console.log(data);
                        updatePaymentTable(data);
                    },
                    error: function (error) {
                        console.log('Error fetching data:', error);
                    },
                    complete: function () {
                        // Hide loader if needed
                        $(".se-pre-con").fadeOut('slow');
                    }
                });
            }
            document.getElementById('payment_tab').addEventListener('click', filterPayments);
            document.getElementById('pin-filter-payment').addEventListener('click', filterPayments);

        });


        function updatePaymentTable(data) {
            var transactionsArray = data.TrasnsactionsArray;

            console.log(transactionsArray);

            var tableBody = document.getElementById('payment_body');
            tableBody.innerHTML = '';

            var totalAmount = 0;
            var paidTotalAmount = 0;
            var pendingTotalAmount = 0;

            transactionsArray.forEach(transaction => {
                var row = tableBody.insertRow();
                var amount = transaction.Amount !== null ? parseFloat(transaction.Amount) : 0; // Convert amount to float
                totalAmount += transaction.OrderTotal;
                var orderStatusBadge;
                if (transaction.OrderStatus === 'Paid') {
                    paidTotalAmount += amount;
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#47D6B6;background-color:#d7ffcc;width:100%">Paid</span>';
                } else if (transaction.OrderStatus === 'Partial') {
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#023E8A;background-color:#D4E6FD; width:100%">Partial</span>';
                } else {
                    pendingTotalAmount += transaction.OrderTotal;
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#FFB916;background-color:#FFF6CC;width:100%">Pending</span>';
                }

                var checkStatusBadge;

                if (transaction.checkStatus === 'Not Approved') {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#d381ff;background-color:#f9dfff;width:100%">Not Approved</span>';
                } else if (transaction.checkStatus === 'Approved') {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#47D6B6;background-color:#d7ffcc;width:100%">Approved</span>';
                } else if (transaction.checkStatus === 'Rejected') {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#d65a47;background-color:#ffcccc;width:100%">Rejected</span>';
                } else {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#FFB916;background-color:#ffffcc;width:100%">Payed</span>';
                }

                var paymentDate = new Date(transaction.PaymentDate);
                var formattedPaymentDate = paymentDate.toISOString().split('T')[0];

                row.innerHTML = `
                    <td class="font_color row_padding"><a href="#" class="edit-order" data-value="${transaction.Order}">${transaction.OrderNo}</a></td>
                    <td class="font_color row_padding">${transaction.TransactionID}</td>
                    <td class="font_color row_padding">${formattedPaymentDate}</td>
                    <td class="font_color row_padding">${orderStatusBadge}</td>
                    <td class="font_color row_padding">${transaction.TeamName}</td>
                    <td class="font_color row_padding">${transaction.PaymentType}</td>
                    <td class="font_color row_padding">${transaction.NameonCard}</td>
                    <td class="font_color row_padding">${checkStatusBadge}</td>
                `;
            });

            // var formattedAmount = totalAmount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
            // document.getElementById('total_amount').value = formattedAmount;

            // var formattedPaidAmount = paidTotalAmount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
            // document.getElementById('paid_amount').value = formattedPaidAmount;

            // var formattedPendingAmount = pendingTotalAmount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
            // document.getElementById('pending_amount').value = formattedPendingAmount;

        }


    </script> --}}
    {{-- Payment table  --}}


    {{-- Invoice table  --}}
    {{-- <script>
        document.addEventListener("DOMContentLoaded", function() {
            const dateInput = document.getElementById('start-date-invoice');
            const dateEnd = document.getElementById('end-date-invoice');
            const today = new Date();
            const tenDaysAgo = new Date(today);
            tenDaysAgo.setDate(today.getDate() - 50);

            const startYear = tenDaysAgo.getFullYear();
            const startMonth = ('0' + (tenDaysAgo.getMonth() + 1)).slice(-2);
            const startDay = ('0' + tenDaysAgo.getDate()).slice(-2);

            const endYear = today.getFullYear();
            const endMonth = ('0' + (today.getMonth() + 1)).slice(-2);
            const endDay = ('0' + today.getDate()).slice(-2);

            const formattedStartDate = `${startYear}-${startMonth}-${startDay}`;
            const formattedEndDate = `${endYear}-${endMonth}-${endDay}`;

            dateInput.value = formattedStartDate;
            dateEnd.value = formattedEndDate;

            dateInput.addEventListener('input', () => {
                dateInput.blur();
            });

            dateEnd.addEventListener('input', () => {
                dateEnd.blur();
            });

            function filterInvoice(event) {
                event.preventDefault();

                const startDateInvoice = document.getElementById('start-date-invoice').value;
                const endDateInvoice = document.getElementById('end-date-invoice').value;
                const invoicePaymentType = document.getElementById('invoicePaymentType').value;
                const invoicePaymentStatus = document.getElementById('invoicePaymentStatus').value;

                $.ajax({
                    url: '{{ route('dashboardInvoice') }}',
                    method: 'GET',
                    data: {
                        startDateInvoice: startDateInvoice,
                        endDateInvoice: endDateInvoice,
                        invoicePaymentType: invoicePaymentType,
                        invoicePaymentStatus: invoicePaymentStatus
                    },
                    beforeSend: function () {
                        // Show loader if needed
                        $(".se-pre-con").fadeIn('slow');
                    },
                    success: function (data) {
                        console.log(data);
                        updateInvoiceTable(data);
                    },
                    error: function (error) {
                        console.log('Error fetching data:', error);
                    },
                    complete: function () {
                        // Hide loader if needed
                        $(".se-pre-con").fadeOut('slow');
                    }
                });
            }
            document.getElementById('invoice_tab').addEventListener('click', filterInvoice);
            document.getElementById('pin-filter-invoice').addEventListener('click', filterInvoice);

        });
        function updateInvoiceTable(data) {

            var transactionsArray = data.combinedDetails;

            console.log(transactionsArray);

            var tableBody = document.getElementById('invoice_body');
            tableBody.innerHTML = '';
            var totalAmount = 0;
            var orderTotalAmount = 0;

            transactionsArray.forEach(transaction => {
                var row = tableBody.insertRow();

                var paymentTypesHtml = transaction.details.paymentTypes.map(type => `<span class="badge badge-pill">${type}</span>`).join(' ');

                var orderStatusBadge;
                if (transaction.details.paymentStatus === 'Paid') {
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#47D6B6;background-color:#d7ffcc;width:100%">Paid</span>';
                } else if (transaction.details.paymentStatus === 'Partial') {
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#023E8A;background-color:#D4E6FD; width:100%">Partial</span>';
                } else {
                    orderStatusBadge = '<span class="badge badge-pill" style="color:#FFB916;background-color:#FFF6CC;width:100%">Pending</span>';
                }

                var checkStatusBadge;

                if (transaction.details.paymentApproval === 'Approved') {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#47D6B6;background-color:#d7ffcc;width:100%">Approved</span>';
                } else if (transaction.details.paymentApproval === 'Rejected') {
                    checkStatusBadge = '<span class="badge badge-pill" style="color:#d65a47;background-color:#ffcccc;width:100%">Rejected</span>';
                } else {
                    checkStatusBadge ='<span class="badge badge-pill" style="color:#d381ff;background-color:#f9dfff;width:100%">Not Approved</span>';
                }


                row.innerHTML = `
                    <td class="font_color row_padding"><a href="#" class="edit-order" data-value="${transaction.order_id}">${transaction.details.order.order_no}</a></td>
                    <td class="font_color row_padding">${transaction.details.organization.organization_name}</td>
                    <td class="font_color row_padding" style="text-align: right;">${transaction.details.order.order_total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
                    <td class="font_color row_padding" style="text-align: right;">${transaction.details.payedAmount}</td>
                    <td class="font_color row_padding">${orderStatusBadge}</td>
                    <td class="font_color row_padding">${checkStatusBadge}</td>
                    <td class="font_color row_padding">${paymentTypesHtml}</td>
                    <td class="font_color row_padding">${transaction.details.order.open_date}</td>
                    <td class="font_color row_padding">${transaction.details.order.due_date}</td>
                `;

                totalAmount += parseFloat(transaction.details.paymentCal);
                orderTotalAmount += parseFloat(transaction.details.order.order_total);

            });

        }



    </script> --}}
    {{-- End Invoice table  --}}

    <script>
        var selectYear = document.getElementById("Year");

        var currentYear = new Date().getFullYear();

        for (var i = 0; i < 5; i++) {
            var option = document.createElement("option");
            option.value = currentYear - i;

                option.text = (currentYear - i);

            selectYear.appendChild(option);
        }

        // const monthSelect = document.getElementById("Month_sales");

        // // Month names (ඔයාට Sinhala / English එකෙන් දාගන්න පුළුවන්)
        // const months = [
        //     "January", "February", "March", "April", "May", "June",
        //     "July", "August", "September", "October", "November", "December"
        // ];

        // // Current month (0-based: 0 = January, 11 = December)
        // const currentMonth = new Date().getMonth();

        // // Options generate කරන්න
        // months.forEach((month, index) => {
        //     const option = document.createElement("option");
        //     option.value = index + 1; // month number (1-12)
        //     option.text = month;

        //     if (index === currentMonth) {
        //         option.selected = true; // Default select current month
        //     }

        //     monthSelect.appendChild(option);
        // });

    </script>

    {{-- <script>
        document.addEventListener('DOMContentLoaded', () => {
        const calendarGrid = document.getElementById('calendar-grid');
        const monthYearDisplay = document.getElementById('month-year');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');
        const eventDetails = document.getElementById('event-details');
        // const yearSelect = document.getElementById('year-select');

        let currentDate = new Date();
        let currentMonth = currentDate.getMonth();
        let currentYear = currentDate.getFullYear();

        function generateCalendar(month, year) {
            calendarGrid.innerHTML = ''; // Clear previous calendar

            const daysInMonth = new Date(year, month + 1, 0).getDate();

            monthYearDisplay.textContent = `${new Date(year, month).toLocaleString('default', { month: 'long' })} ${year}`;

            for (let day = 1; day <= daysInMonth; day++) {
                const date = new Date(year, month, day);
                const dayOfWeek = date.getDay();
                const dayCell = document.createElement('div');
                dayCell.textContent = day;
                dayCell.classList.add('calendar-day');
                dayCell.addEventListener('click', () => showEventDetails(date));
                calendarGrid.appendChild(dayCell);
            }
        }

        function showEventDetails(date) {
            const eventDate = date.toLocaleDateString('en-US');
            eventDetails.textContent = `Events on ${eventDate}: Sample Event 1, Sample Event 2`;
        }

        prevBtn.addEventListener('click', () => {
            currentMonth--;
            if (currentMonth < 0) {
                currentYear--;
                currentMonth = 11;
            }
            generateCalendar(currentMonth, currentYear);
        });

        nextBtn.addEventListener('click', () => {
            currentMonth++;
            if (currentMonth > 11) {
                currentYear++;
                currentMonth = 0;
            }
            generateCalendar(currentMonth, currentYear);
        });

        // populateYearSelect(yearSelect);

        // yearSelect.addEventListener('change', (event) => {
        //     currentYear = parseInt(event.target.value);
        //     generateCalendar(currentMonth, currentYear);
        // });

        generateCalendar(currentMonth, currentYear);
    });

    // function populateYearSelect(selectElement) {
    //     const startYear = 2020; // Change this to your desired start year
    //     const endYear = new Date().getFullYear();
    //     for (let year = startYear; year <= endYear; year++) {
    //         const option = document.createElement('option');
    //         option.value = year;
    //         option.textContent = year;
    //         selectElement.appendChild(option);
    //     }
    // }

    </script> --}}

    <script>
        // Function to generate options for the select element
        function generateMonthOptions() {
            var select = document.getElementById("Month");
            var currentMonth = new Date().getMonth();
            var currentYear = new Date().getFullYear();
            var monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

            // Add "This month" option
            select.options[select.options.length] = new Option("This month", currentMonth + 1 + "-" + currentYear);

            // Add "Last month" option
            var lastMonth = currentMonth === 0 ? 11 : currentMonth - 1;
            var lastYear = currentMonth === 0 ? currentYear - 1 : currentYear;
            select.options[select.options.length] = new Option("Last month", lastMonth + 1 + "-" + lastYear);

            // Add past months
            for (var i = 2; i <= 12; i++) {
                var month = currentMonth - i;
                var year = currentYear;
                if (month < 0) {
                    month += 12;
                    year -= 1;
                }
                select.options[select.options.length] = new Option(monthNames[month] + " " + year, month + 1 + "-" + year);
            }
        }

        // Call the function to generate options
        generateMonthOptions();
    </script>

    {{-- <script type="text/javascript">
        var fruitData = {!! json_encode($total2024) !!};
        var months = {!! json_encode(range(1, 12)) !!}; // Assuming you want to display months from 1 to 12
        var monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        var bars_basic_element = document.getElementById('bars_basic');
        var bars_basic;

        if (bars_basic_element) {
            bars_basic = echarts.init(bars_basic_element);

            // Function to resize the chart
            function resizeChart() {
                bars_basic.resize(); // Resize the chart
            }

            // Call resizeChart() when the window is resized
            window.addEventListener('resize', resizeChart);

            // Set chart options
            function setChartOptions(data) {
                bars_basic.setOption({
                    color: ['#47D6B6'],
                    tooltip: {
                        trigger: 'axis',
                        axisPointer: {
                            type: 'shadow'
                        }
                    },
                    grid: {
                        left: '3%',
                        right: '4%',
                        bottom: '3%',
                        containLabel: true
                    },
                    xAxis: [
                        {
                            axisLabel: {
                                color: '#B3B3B3'
                            },
                            axisLine: {
                                lineStyle: {
                                    color: '#EAEAEA'
                                }
                            },
                            splitLine: {
                                lineStyle: {
                                    color: ['#EAEAEA']
                                }
                            },
                            type: 'category',
                            data: months.map(function(month) {
                                return monthNames[month - 1]; // Subtract 1 because month numbers are 1-based
                            }),
                            axisTick: {
                                alignWithLabel: true
                            }
                        }
                    ],
                    yAxis: [
                        {
                            axisLabel: {
                                color: '#B3B3B3'
                            },
                            type: 'value'
                        }
                    ],
                    series: [
                        {
                            name: '',
                            type: 'bar',
                            barWidth: '90%',
                            data: data
                        }
                    ]
                });
            }

            // Initialize the chart with 2024 data
            setChartOptions(fruitData);

            // Resize the chart initially
            resizeChart();
        }

        // Function to update the chart with new data based on the selected year
        function updateChart(selectedYear) {
            // Here you can make an AJAX request to fetch data for the selected year
            // For demonstration purposes, I'll assume you already have the data for other years

            // Replace this with your actual AJAX request
            var newData;

            if (selectedYear === "2024") {
                newData = {!! json_encode($total2024) !!};
            } else if (selectedYear === "2023") {
                newData = {!! json_encode($total2023) !!};
            } else if (selectedYear === "2022") {
                newData = {!! json_encode($total2022) !!};
            }
            else if (selectedYear === "2021") {
                newData = {!! json_encode($total2021) !!};
            }
            else {
                // You should fetch data for other years dynamically
                // For now, let's assume you have an empty array for demonstration
                newData = [];
            }

            // Update the chart with new data
            setChartOptions(newData);
        }
    </script> --}}

    {{-- <script type="text/javascript">
        window.onload = function () {
            var currentDate = new Date();
            var currentMonth = currentDate.getMonth();

            const selectedYear = document.getElementById('Year').value;
            const previousYear = selectedYear - 1;

            console.log(previousYear);

            var orderEmailSumJan = {!! json_encode($orderEmailSumJanu) !!};
            var orderwalkingSumJan = {!! json_encode($orderwalkingSumJanu) !!};
            var orderonlineSumJan = {!! json_encode($orderonlineSumJanu) !!};
            var orderreferralSumJan = {!! json_encode($orderreferralSumJanu) !!};
            var orderreotherSumJan = {!! json_encode($orderreotherSumJanu) !!};

            var orderEmailSumFeb = {!! json_encode($orderEmailSumFebu) !!};
            var orderwalkingSumFeb = {!! json_encode($orderwalkingSumFebu) !!};
            var orderonlineSumFeb = {!! json_encode($orderonlineSumFebu) !!};
            var orderreferralSumFeb = {!! json_encode($orderreferralSumFebu) !!};
            var orderreotherSumFeb = {!! json_encode($orderreotherSumFebu) !!};

            var orderEmailSumMarch = {!! json_encode($orderEmailSumMarchu) !!};
            var orderwalkingSumMarch = {!! json_encode($orderwalkingSumMarchu) !!};
            var orderonlineSumMarch = {!! json_encode($orderonlineSumMarchu) !!};
            var orderreferralSumMarch = {!! json_encode($orderreferralSumMarchu) !!};
            var orderreotherSumMarch = {!! json_encode($orderreotherSumMarchu) !!};

            var orderEmailSumApr = {!! json_encode($orderEmailSumApru) !!};
            var orderwalkingSumApr = {!! json_encode($orderwalkingSumApru) !!};
            var orderonlineSumApr = {!! json_encode($orderonlineSumApru) !!};
            var orderreferralSumApr = {!! json_encode($orderreferralSumApru) !!};
            var orderreotherSumApr = {!! json_encode($orderreotherSumApru) !!};

            var orderEmailSumMay = {!! json_encode($orderEmailSumMayu) !!};
            var orderwalkingSumMay = {!! json_encode($orderwalkingSumMayu) !!};
            var orderonlineSumMay = {!! json_encode($orderonlineSumMayu) !!};
            var orderreferralSumMay = {!! json_encode($orderreferralSumMayu) !!};
            var orderreotherSumMay = {!! json_encode($orderreotherSumMayu) !!};

            var orderEmailSumJun = {!! json_encode($orderEmailSumJunu) !!};
            var orderwalkingSumJun = {!! json_encode($orderwalkingSumJunu) !!};
            var orderonlineSumJun = {!! json_encode($orderonlineSumJunu) !!};
            var orderreferralSumJun = {!! json_encode($orderreferralSumJunu) !!};
            var orderreotherSumJun = {!! json_encode($orderreotherSumJunu) !!};

            var orderEmailSumJul = {!! json_encode($orderEmailSumJulu) !!};
            var orderwalkingSumJul = {!! json_encode($orderwalkingSumJulu) !!};
            var orderonlineSumJul = {!! json_encode($orderonlineSumJulu) !!};
            var orderreferralSumJul = {!! json_encode($orderreferralSumJulu) !!};
            var orderreotherSumJul = {!! json_encode($orderreotherSumJulu) !!};

            var orderEmailSumAug = {!! json_encode($orderEmailSumAugu) !!};
            var orderwalkingSumAug = {!! json_encode($orderwalkingSumAugu) !!};
            var orderonlineSumAug = {!! json_encode($orderonlineSumAugu) !!};
            var orderreferralSumAug = {!! json_encode($orderreferralSumAugu) !!};
            var orderreotherSumAug = {!! json_encode($orderreotherSumAugu) !!};

            var orderEmailSumSep = {!! json_encode($orderEmailSumSepu) !!};
            var orderwalkingSumSep = {!! json_encode($orderwalkingSumSepu) !!};
            var orderonlineSumSep = {!! json_encode($orderonlineSumSepu) !!};
            var orderreferralSumSep = {!! json_encode($orderreferralSumSepu) !!};
            var orderreotherSumSep = {!! json_encode($orderreotherSumSepu) !!};

            var orderEmailSumOct = {!! json_encode($orderEmailSumOctu) !!};
            var orderwalkingSumOct = {!! json_encode($orderwalkingSumOctu) !!};
            var orderonlineSumOct = {!! json_encode($orderonlineSumOctu) !!};
            var orderreferralSumOct = {!! json_encode($orderreferralSumOctu) !!};
            var orderreotherSumOct = {!! json_encode($orderreotherSumOctu) !!};

            var orderEmailSumNov = {!! json_encode($orderEmailSumNovu) !!};
            var orderwalkingSumNov = {!! json_encode($orderwalkingSumNovu) !!};
            var orderonlineSumNov = {!! json_encode($orderonlineSumNovu) !!};
            var orderreferralSumNov = {!! json_encode($orderreferralSumNovu) !!};
            var orderreotherSumNov = {!! json_encode($orderreotherSumNovu) !!};

            var orderEmailSumDec = {!! json_encode($orderEmailSumDecu) !!};
            var orderwalkingSumDec = {!! json_encode($orderwalkingSumDecu) !!};
            var orderonlineSumDec = {!! json_encode($orderonlineSumDecu) !!};
            var orderreferralSumDec = {!! json_encode($orderreferralSumDecu) !!};
            var orderreotherSumDec = {!! json_encode($orderreotherSumDecu) !!};

            var chart = new CanvasJS.Chart("chartContainer", {
                title: {},
                axisY: {
                    gridColor: "lightgray"
                },
                axisX: {
                    gridColor: "lightgray"
                },
                legend: {
                    horizontalAlign: "center",
                    verticalAlign: "top",
                    fontSize: 12,
                    itemWrap: true
                },
                data: [
                    {
                        type: "column",
                        showInLegend: true,
                        legendText: `${selectedYear} Email Campaign`,
                        color: "#47D6B6",
                        dataPoints: [
                            { y: orderEmailSumJan, label: "Jan" },
                            { y: orderEmailSumFeb, label: "Feb" },
                            { y: orderEmailSumMarch, label: "Mar" },
                            { y: orderEmailSumApr, label: "Apr" },
                            { y: orderEmailSumMay, label: "May" },
                            { y: orderEmailSumJun, label: "Jun" },
                            { y: orderEmailSumJul, label: "Jul" },
                            { y: orderEmailSumAug, label: "Aug" },
                            { y: orderEmailSumSep, label: "Sep" },
                            { y: orderEmailSumOct, label: "Oct" },
                            { y: orderEmailSumNov, label: "Nov" },
                            { y: orderEmailSumDec, label: "Dec" }
                        ]
                    },
                    {
                        type: "column",
                        showInLegend: true,
                        legendText: `${selectedYear} Store Walking`,
                        color: "#47a3d6",
                        dataPoints: [
                            { y: orderwalkingSumJan, label: "Jan" },
                            { y: orderwalkingSumFeb, label: "Feb" },
                            { y: orderwalkingSumMarch, label: "Mar" },
                            { y: orderwalkingSumApr, label: "Apr" },
                            { y: orderwalkingSumMay, label: "May" },
                            { y: orderwalkingSumJun, label: "Jun" },
                            { y: orderwalkingSumJul, label: "Jul" },
                            { y: orderwalkingSumAug, label: "Aug" },
                            { y: orderwalkingSumSep, label: "Sep" },
                            { y: orderwalkingSumOct, label: "Oct" },
                            { y: orderwalkingSumNov, label: "Nov" },
                            { y: orderwalkingSumDec, label: "Dec" }
                        ]
                    },
                    {
                        type: "column",
                        showInLegend: true,
                        legendText: `${selectedYear} Online Inquiry`,
                        color: "#f6ac62",
                        dataPoints: [
                            { y: orderonlineSumJan, label: "Jan" },
                            { y: orderonlineSumFeb, label: "Feb" },
                            { y: orderonlineSumMarch, label: "Mar" },
                            { y: orderonlineSumApr, label: "Apr" },
                            { y: orderonlineSumMay, label: "May" },
                            { y: orderonlineSumJun, label: "Jun" },
                            { y: orderonlineSumJul, label: "Jul" },
                            { y: orderonlineSumAug, label: "Aug" },
                            { y: orderonlineSumSep, label: "Sep" },
                            { y: orderonlineSumOct, label: "Oct" },
                            { y: orderonlineSumNov, label: "Nov" },
                            { y: orderonlineSumDec, label: "Dec" }
                        ]
                    },
                    {
                        type: "column",
                        showInLegend: true,
                        legendText: `${selectedYear} Referral`,
                        color: "#9bf662",
                        dataPoints: [
                            { y: orderreferralSumJan, label: "Jan" },
                            { y: orderreferralSumFeb, label: "Feb" },
                            { y: orderreferralSumMarch, label: "Mar" },
                            { y: orderreferralSumApr, label: "Apr" },
                            { y: orderreferralSumMay, label: "May" },
                            { y: orderreferralSumJun, label: "Jun" },
                            { y: orderreferralSumJul, label: "Jul" },
                            { y: orderreferralSumAug, label: "Aug" },
                            { y: orderreferralSumSep, label: "Sep" },
                            { y: orderreferralSumOct, label: "Oct" },
                            { y: orderreferralSumNov, label: "Nov" },
                            { y: orderreferralSumDec, label: "Dec" }
                        ]
                    },
                    {
                        type: "column",
                        showInLegend: true,
                        legendText: `${selectedYear} Others`,
                        color: "#80E0FF",
                        dataPoints: [
                            { y: orderreotherSumJan, label: "Jan" },
                            { y: orderreotherSumFeb, label: "Feb" },
                            { y: orderreotherSumMarch, label: "Mar" },
                            { y: orderreotherSumApr, label: "Apr" },
                            { y: orderreotherSumMay, label: "May" },
                            { y: orderreotherSumJun, label: "Jun" },
                            { y: orderreotherSumJul, label: "Jul" },
                            { y: orderreotherSumAug, label: "Aug" },
                            { y: orderreotherSumSep, label: "Sep" },
                            { y: orderreotherSumOct, label: "Oct" },
                            { y: orderreotherSumNov, label: "Nov" },
                            { y: orderreotherSumDec, label: "Dec" }
                        ]
                    }
                ]
            });

            // Limit data points for the current year up to the current month
            chart.options.data[2].dataPoints = chart.options.data[2].dataPoints.slice(0, currentMonth + 1);

            // Change the color of negative values
            chart.options.data.forEach(function (dataSeries) {
                dataSeries.dataPoints.forEach(function (dataPoint) {
                    if (dataPoint.y < 0) {
                        dataPoint.y = Math.abs(dataPoint.y);
                        dataPoint.color = "#D00000";
                    }
                });
            });

            chart.render();
        }

        // Bar graph year selection

        document.addEventListener('DOMContentLoaded', function() {
            const loader = document.querySelector('.loader');
            const chartContainer = document.querySelector('.chartContainer');
            const yearSelect = document.getElementById('Year');

            // yearSelect.addEventListener('change', function() {
            //     loader.classList.remove('hide');
            //     barChart();
            // });

            function barChart() {
                var selectedYear = yearSelect.value;
                $.ajax({
                    url: '{{ url('/barChartUpdateDashboard/') }}/' + selectedYear,
                    method: 'GET',
                    cache: false,
                    beforeSend: function () {
                        // Show loader if needed
                        $(".se-pre-con").fadeIn('slow');
                    },
                    success: function (data) {
                        // console.log(data);
                        updateChart(data);
                    },
                    error: function (error) {
                        console.log('Error fetching data:', error);
                    },
                    complete: function () {
                        // Hide loader if needed
                        $(".se-pre-con").fadeOut('slow');
                    }
                });
            }

            function updateChart(data) {

                // console.log(data.orderEmailSumJanu);
                const selectedYear = document.getElementById('Year').value;
                const previousYear = selectedYear - 1;

                var chart = new CanvasJS.Chart("chartContainer", {
                    title: {},
                    axisY: {
                        gridColor: "lightgray"
                    },
                    axisX: {
                        gridColor: "lightgray"
                    },
                    legend: {
                        horizontalAlign: "center",
                        verticalAlign: "top",
                        fontSize: 12,
                        itemWrap: true
                    },
                    data: [
                        {
                            type: "column",
                            showInLegend: true,
                            legendText: `${selectedYear} Email Campaign`,
                            color: "#47D6B6",
                            dataPoints: [
                                { y: data.orderEmailSumJanu, label: "Jan" },
                                { y: data.orderEmailSumFebu, label: "Feb" },
                                { y: data.orderEmailSumMarchu, label: "Mar" },
                                { y: data.orderEmailSumApru, label: "Apr" },
                                { y: data.orderEmailSumMayu, label: "May" },
                                { y: data.orderEmailSumJunu, label: "Jun" },
                                { y: data.orderEmailSumJulu, label: "Jul" },
                                { y: data.orderEmailSumAugu, label: "Aug" },
                                { y: data.orderEmailSumSepu, label: "Sep" },
                                { y: data.orderEmailSumOctu, label: "Oct" },
                                { y: data.orderEmailSumNovu, label: "Nov" },
                                { y: data.orderEmailSumDecu, label: "Dec" }
                            ]
                        },
                        {
                            type: "column",
                            showInLegend: true,
                            legendText: `${selectedYear} Store Walking`,
                            color: "#47a3d6",
                            dataPoints: [
                                { y: data.orderwalkingSumJanu, label: "Jan" },
                                { y: data.orderwalkingSumFebu, label: "Feb" },
                                { y: data.orderwalkingSumMarchu, label: "Mar" },
                                { y: data.orderwalkingSumApru, label: "Apr" },
                                { y: data.orderwalkingSumMayu, label: "May" },
                                { y: data.orderwalkingSumJunu, label: "Jun" },
                                { y: data.orderwalkingSumJulu, label: "Jul" },
                                { y: data.orderwalkingSumAugu, label: "Aug" },
                                { y: data.orderwalkingSumSepu, label: "Sep" },
                                { y: data.orderwalkingSumOctu, label: "Oct" },
                                { y: data.orderwalkingSumNovu, label: "Nov" },
                                { y: data.orderwalkingSumDecu, label: "Dec" }
                            ]
                        },
                        {
                            type: "column",
                            showInLegend: true,
                            legendText: `${selectedYear} Online Inquiry`,
                            color: "#f6ac62",
                            dataPoints: [
                                { y: data.orderonlineSumJanu, label: "Jan" },
                                { y: data.orderonlineSumFebu, label: "Feb" },
                                { y: data.orderonlineSumMarchu, label: "Mar" },
                                { y: data.orderonlineSumApru, label: "Apr" },
                                { y: data.orderonlineSumMayu, label: "May" },
                                { y: data.orderonlineSumJunu, label: "Jun" },
                                { y: data.orderonlineSumJulu, label: "Jul" },
                                { y: data.orderonlineSumAugu, label: "Aug" },
                                { y: data.orderonlineSumSepu, label: "Sep" },
                                { y: data.orderonlineSumOctu, label: "Oct" },
                                { y: data.orderonlineSumNovu, label: "Nov" },
                                { y: data.orderonlineSumDecu, label: "Dec" }
                            ]
                        },
                        {
                            type: "column",
                            showInLegend: true,
                            legendText: `${selectedYear} Referral`,
                            color: "#9bf662",
                            dataPoints: [
                                { y: data.orderreferralSumJanu, label: "Jan" },
                                { y: data.orderreferralSumFebu, label: "Feb" },
                                { y: data.orderreferralSumMarchu, label: "Mar" },
                                { y: data.orderreferralSumApru, label: "Apr" },
                                { y: data.orderreferralSumMayu, label: "May" },
                                { y: data.orderreferralSumJunu, label: "Jun" },
                                { y: data.orderreferralSumJulu, label: "Jul" },
                                { y: data.orderreferralSumAugu, label: "Aug" },
                                { y: data.orderreferralSumSepu, label: "Sep" },
                                { y: data.orderreferralSumOctu, label: "Oct" },
                                { y: data.orderreferralSumNovu, label: "Nov" },
                                { y: data.orderreferralSumDecu, label: "Dec" }
                            ]
                        },
                        {
                            type: "column",
                            showInLegend: true,
                            legendText: `${selectedYear} Others`,
                            color: "#80E0FF",
                            dataPoints: [
                                { y: data.orderreotherSumJanu, label: "Jan" },
                                { y: data.orderreotherSumFebu, label: "Feb" },
                                { y: data.orderreotherSumMarchu, label: "Mar" },
                                { y: data.orderreotherSumApru, label: "Apr" },
                                { y: data.orderreotherSumMayu, label: "May" },
                                { y: data.orderreotherSumJunu, label: "Jun" },
                                { y: data.orderreotherSumJulu, label: "Jul" },
                                { y: data.orderreotherSumAugu, label: "Aug" },
                                { y: data.orderreotherSumSepu, label: "Sep" },
                                { y: data.orderreotherSumOctu, label: "Oct" },
                                { y: data.orderreotherSumNovu, label: "Nov" },
                                { y: data.orderreotherSumDecu, label: "Dec" }
                            ]
                        }
                    ]
                });



                chart.render();

            }

        });
    </script> --}}



    <script type="text/javascript">
        var line_stacked_element = document.getElementById('line_stacked');
        if (line_stacked_element) {
            var line_stacked = echarts.init(line_stacked_element);
            var resizeTimeout;

            function resizeChart() {
                if (resizeTimeout) {
                    clearTimeout(resizeTimeout);
                }
                resizeTimeout = setTimeout(function () {
                    line_stacked.resize();
                }, 200);
            }

            window.addEventListener('resize', resizeChart);
            var categoryData = <?php echo json_encode($categoryTotals); ?>;

            line_stacked.setOption({
                animationDuration: 750,
                grid: {
                    left: 0,
                    right: 20,
                    top: 35,
                    bottom: 0,
                    containLabel: true
                },

                tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                        type: 'line',
                        label: {
                            backgroundColor: 'white',
                            borderColor: '#999',
                            borderWidth: 1,
                            borderRadius: 4,
                            textStyle: {
                                color: '#333',
                                fontSize: 12,
                                fontFamily: 'Arial, sans-serif',
                                fontWeight: 'bold'
                            },
                            shadowColor: 'rgba(0, 0, 0, 0.3)',
                            shadowBlur: 5,
                            shadowOffsetX: 3,
                            shadowOffsetY: 3
                        }
                    },
                    formatter: function (params) {
                        let index = params[0].dataIndex;
                        let day = params[0].axisValue;
                        let cats = categoryData[index];

                        let html = `<strong>${day}</strong><br/>`;
                        html += `Bulk: $${cats.Bulk.toLocaleString()}<br/>`;
                        html += `TSR: $${cats.TSR.toLocaleString()}<br/>`;
                        html += `WL: $${cats.WL.toLocaleString()}<br/>`;
                        html += `IO: $${cats.ITO.toLocaleString()}<br/>`;
                        html += `<b>Total: $${cats.Total.toLocaleString()}</b>`;
                        return html;
                    }
                },


                xAxis: [{
                    type: 'category',
                    boundaryGap: false,
                    data: <?php echo json_encode($days); ?>,
                    axisLabel: {
                        color: '#B3B3B3'
                    },
                    axisLine: {
                        lineStyle: {
                            color: '#EAEAEA'
                        }
                    },
                    splitLine: {
                        lineStyle: {
                            color: ['#EAEAEA']
                        }
                    }
                }],
                yAxis: [{
                    type: 'value',
                    axisLabel: {
                        color: '#B3B3B3'
                    },
                    axisLine: {
                        lineStyle: {
                            color: '#999'
                        }
                    },
                    splitLine: {
                        lineStyle: {
                            color: ['#EAEAEA']
                        }
                    },
                    splitArea: {
                        show: true,
                        areaStyle: {
                            color: ['rgba(250,250,250,0.1)', 'rgba(0,0,0,0.01)']
                        }
                    }
                }],
                series: [{
                    name: '',
                    type: 'line',
                    stack: 'Total',
                    smooth: true,
                    symbolSize: 5,
                    data: <?php echo json_encode($totals); ?>,
                    itemStyle: {
                        normal: {
                            color: '#47D6B6',
                            borderWidth: 0.5,
                            lineStyle: {
                                color: '#47D6B6'
                            },
                            areaStyle: {
                                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [{
                                    offset: 0,
                                    color: 'rgba(71, 214, 182, 1)'
                                }, {
                                    offset: 1,
                                    color: 'rgba(255, 255, 255, 0.48)'
                                }]),
                                opacity: 0.5
                            }
                        },
                        emphasis: {
                            color: 'white',
                            borderColor: '#47D6B6',
                            borderWidth: 2,
                            shadowColor: 'rgba(0, 0, 0, 0.3)',
                            shadowBlur: 5,
                            shadowOffsetX: 0,
                            shadowOffsetY: 0
                        }
                    }
                }]
            });

            resizeChart();
        }

        line_stacked.on('click', function (params) {
            let selectedDate = params.name; // x-axis label (date)
            console.log(selectedDate);
            fetchChartData(selectedDate);
        });

        function fetchChartData(selectedDate) {
        $.ajax({
            url: "{{ route('lineChartData') }}",
            type: 'GET',
            data: { date: selectedDate },
            success: function(response) {
                // console.log(response);
                // Inject response data into modal
                $('#chartDataModal .modal-body').html(response.html);
                $('#chartDataModal').modal('show');
            },
            error: function(xhr) {
                console.error('Error:', xhr.responseText);
            }
        });
    }



        $(document).ready(function(){
            $(".se-pre-con").fadeOut('slow');
            $('.panel').css('display', 'block');
        });

        $('.accordion').on('click', function(){
            if($(this).parent().next('.panel').css('display') == 'block'){
                $(this).parent().next('.panel').css('display', 'none');
                $(this).children().removeClass('fa-caret-down');
                $(this).children().addClass('fa-caret-right');

            } else {
                $(this).parent().next('.panel').css('display', 'block');
                $(this).children().addClass('fa-caret-down');
                $(this).children().removeClass('fa-caret-right');
            }
        });

        // Toggle color palette
        $('.tile-menu').on('click', function(){
            $('.color-palette').hide();
            var orderId = $(this).val();
            $('.color-palette.'+orderId).show();
        });

        $(document).mouseup(function(e){
            if (!$('.color-palette').is(e.target) && $('.color-palette').has(e.target).length === 0) {
                $('.color-palette').hide();
                $('.color-palette').unbind('click');
            }
        });

        // Change order flag
        $('.color-pick').on('click', function(){
            var orderId = $(this).val();
            var color_code = $(this).data('color');

            $.ajax({
                url: "{{ url('change_flag') }}",
                type: "POST",
                data: {
                    'orderId':orderId, 'color_code':color_code, '_token':'{{csrf_token()}}'
                },
                success: function (data) {
                    console.log(data);
                    $('.tile-card.'+orderId).css('background-color', '#'+color_code)
                }
            });
        });

        let header = "Dashboard";
        document.getElementById("header").innerHTML = header;
    </script>
@endsection

@push('js')
    <script src="{{ asset('argon') }}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{ asset('argon') }}/vendor/chart.js/dist/Chart.extension.js"></script>
@endpush
