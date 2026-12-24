<style>
    #notification_body + .Editor-container .Editor-editor {
        height: 500px !important;
    }
    .shipping-group-text {
        width: 80px !important;
    }
    #shipping_notification .select2.select2-container.select2-container--default{
        width: 100%;
    }
    #shipping_notification .input-group {
        flex-direction: row;
        flex-wrap: nowrap !important;
    }
    .Editor-editor b,
    .Editor-editor strong {
        font-weight: bold;
    }
    .Editor-editor p {
        margin-bottom: 0rem;
    }
    .th{
        font-weight: 100 important!;
    }

    #shipping_items_table {
        width: 150%;
    }
    .emergency-edit-3 {
        opacity: 0.5; /* You can adjust the opacity to visually indicate it's disabled */
        pointer-events: none; /* Disable pointer events to prevent further clicks */
    }
    .remake-edit-3{
        background-color: #f789d85d !important;
    }
    .select2-selection__rendered{
        background-color: rgb(246, 246, 246) !important;
        color: black !important;
    }
    .select2-container--default .select2-selection--single{
        background-color: unset !important;
    }
    .notify-status {
        width: 70px;
        padding: 0.2rem 0rem;
        margin-bottom: 0rem;
        color: #ffffff;
        text-transform: uppercase;
        font-size: 10px;
        text-align: center;
        border-radius: 12px;
        margin-right: auto;
        margin-left: auto;
    }
    .notify-not-sent {
        background-color: #f5365c;
    }
    .notify-remake{
        background-color: #b536f5;
    }
    .notify-user {
        margin-bottom: 0rem;
        font-size: 14px;
    }
    .table-card-body{
        position: relative;
        top: -57px;
        left: -70px;
        width: 109.5%;
    }
    .parent-table-header{
        height: 36px;
        text-align: center;
        border-bottom: 2px solid #d7d7d7;
    }
    .expand-button{
        background-color: transparent;
        border: none;

    }
    .select2-container--default .select2-selection--single {
        text-align: center;
    }
    .btn-div {
        width: 118%;
        position: relative;
        left: -60px;
        top: -50px;
    }
    .status-span{
        background-color: red;
        position: relative;
        border-radius: 5px;
        left: 18px;
        height: 23px;
        width: 151px;
        top: 15px;
        font-size: 13px;
        color: white;
        vertical-align: middle;
    }
    .select2-selection__rendered{
        text-align: left;
    }
    .remake_items_bg{
        background-color: #f8ff90
    }

    /* .select2-selection__rendered{
        background-color: rgb(62, 167, 121);
        border-radius: 1rem;
        width: 63%;
        position: relative;
        left: 37px;
        color: white !important;
    } */

    input[type="number"] {
        background-color: transparent;
    }
    input[type="text"] {
        background-color: transparent;
    }
    <style>
    .select2-container {
        display: none !important;
    }
    .table-card-body{
        min-height: 18rem !important;
    }
    .product_details{
        min-height: 7rem !important;
    }
    .notify-sent {
        background-color: #2dce89;
    }

    .empty-notice {
        background-color: #ffff00 !important;
    }
    .swal2-styled.swal2-cancel{
        padding: .25rem 2.5rem;
    }
    .swal2-confirm{
        padding-left:  2em !important;
        padding-right:  2em !important;
    }


    @media only screen and (width: 1920px)   {

    .btn0 {
        display: none;
    }
    .btn1 {
        left: 25.5%;

    }
    .btn2 {

        left: 25%;
    }
    .btn3 {

        left: 16.5%;
    }
    .btn4 {

        left: 15%;
    }
    .btn5 {

        left: 12%;
    }
}

    @media only screen and (min-width: 1174px)  and (max-width: 1500px) {

    .btn0 {
    display: none;
    }
    .btn1 {
    left: 11%;

    }
    .btn2 {

    left: 11%;
    }
    .btn3 {

    left: 14%;
    }
    .btn4 {

    left: 17%;
    }
    .btn5 {

    left: 18% !important;
    }

}
@media only screen and (min-device-width : 768px) and (max-device-width : 1024px) {
    .btngroup{
        flex-wrap: wrap;
    }
}
body {
        font-family: 'Open Sans', 'sans-serif' !important;
    }
.header-style{
    color: black;
    font-size: 1rem;
    font-weight: 600;
}

</style>



{{-- {{dd($orderItem->orderItemDetails )}} --}}
{{-- <form action="{{ route('orders.update') }}" method="post" id="shipping_frm"> --}}
    <form action="" method="post" id="shipping_frm">
    @csrf

    @php
        $seqData = [];
        $seqArr = [];
    @endphp


    @foreach ($orders as $order)
        <input type="hidden" id="notify_order_id" name="order_id" value="{{ $order->id }}" />
        <div class="card mb-3 table-card-body"  style="overflow: hidden;">
            <div class="card-body" style="margin-top: -1rem;">
                <div class="row mt-1">

                    <div class="col-md-12" style="overflow-x: auto;padding-left: 0px;">
                        <table class="table-stripped" id="shipping_items_table" style="margin: 2px; border: unset;">
                            <thead class="table-header parent-table-header" style="background-color: rgba(22, 22, 23, 1) !important; color: white;">
                                <th style="width: 3%;" class="text-center"><input type="checkbox" name="maincheckbox" id="maincheckbox" onchange="mainCheckboxes(this)"></th>
                                <th class="text-center" style="width: 2%; font-weight: 500;"></th>
                                <th class="text-left" style="width: 20%; font-weight: 500;" colspan="3">&nbsp;&nbsp;Item&nbsp;({{count($order->orderItems)}})</th>
                                <th class="text-center" style="width: 6%; font-weight: 500;">Order Qty</th>
                                <th class="text-center" style="width: 6%; font-weight: 500;">Shipped Qty</th>
                                <th class="text-center" style="width: 10%; font-weight: 500;">Backordered Qty</th>
                                <th class="text-center" style="width: 9%; font-weight: 500;">Est Delivery Date</th>
                                <th class="text-center" style="width: 9%; font-weight: 500;">Courier Service</th>
                                <th class="text-center" style="width: 9%; font-weight: 500;">Tracking #</th>
                                <th class="text-center" style="width: 15%; font-weight: 500;">Tracking Link</th>
                                <th class="text-center" style="width: 10%; font-weight: 500;">Notify</th>
                                <th class="text-center" style="width: 10%; font-weight: 500;">Notified by</th>
                            </thead>

                            <tbody id="product_table_body">
                                <tr><input type="hidden" id="row_no" /></tr>
                                @php $loopCount = 0; @endphp
                                @php
                                $remakeDetected = false;
                                $emptyRowNotAdded = true;
                                @endphp
                                @foreach ($order->orderItems as $orderItem)

                                    @php
                                        $Order_item_product = $subProducts->where('sub_product_no', $orderItem->sub_product_no)->first();
                                    @endphp

                                    @php $loopCount++; @endphp
                                    @php
                                    $product_name = empty($orderItem->display_name) ?
                                        ($Order_item_product ? $Order_item_product->product_name : $orderItem->productDetails['product_name']) :
                                        $orderItem->display_name;
                                    @endphp

                                    @php
                                        $class_remake = str_ends_with($product_name, '- Remake') ? 'remake_items_bg' : '';
                                    @endphp
                                    @if (Str::endsWith($product_name, ' - Remake') && $emptyRowNotAdded)
                                        @php $emptyRowNotAdded = false; @endphp
                                        <tr style="border-bottom: 2px solid #d7d7d7">
                                            <td colspan="14" style="height: 20px;text-align:center;background-color:black;color:#ffff"><strong>Remake Items </strong></td>
                                        </tr>
                                    @endif
                                    <tr class="row-item-{{ $orderItem->id }} {{$class_remake}}" style="border-bottom: 2px solid #d7d7d7; @if($orderItem->order_status_id == 4) background-color:#d0d0d0 @endif">

                                        <td style="text-align: center; vertical-align: middle;">
                                            <input data-itemNumber="{{ $orderItem->id }}" class="chkItem" type="checkbox" id="parentcheckbox" value="{{ $orderItem->id }}" onchange="toggleCheckboxes(this, 'subcheckbox<?php echo $orderItem->id; ?>')">
                                        </td>

                                        <td style="text-align: center; vertical-align: middle;">
                                            <button class="expand-button parent-expand-button" style="outline: unset !important;" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?php echo $orderItem->id; ?>" data-target-child=".collapse-child-{{ $orderItem->id }}" aria-expanded="false" aria-controls="collapse_<?php echo $orderItem->id; ?>" onclick="sub_row_hide_by_script({{$orderItem->id}})">
                                                <i class="fas fa-angle-right"></i>
                                            </button>
                                        </td>

                                        @php
                                        if(!empty($orderItem->item_description)){

                                            $item_description_for_display = ' - '.$orderItem->item_description;
                                        }else{
                                            $item_description_for_display = '';
                                        }
                                        @endphp


                                        <td  colspan="3">
                                            <input type="text" class="invoice-inputs" value="@if(empty($orderItem->display_name)) @if($Order_item_product) {{$Order_item_product->product_name.$item_description_for_display}} @else {{$orderItem->productDetails['product_name'].$item_description_for_display}} @endif @else {{$orderItem->display_name.$item_description_for_display}} @endif " style="outline: unset" readonly />
                                        </td>

                                        <td>
                                            <input type="text" class="invoice-inputs text-center item-qty"
                                            value="{{ $orderItem->qty }}"
                                            style="outline: unset" readonly />
                                        </td>
                                            @php
                                                if(isset($orderItem->shipped_qty)){
                                                    $mainShipedQty = $orderItem->shipped_qty;
                                                } else {
                                                    $mainShipedQty = $shipTrait->getMainShipQty($order->id, $orderItem->id);
                                                }
                                            @endphp
                                        <td>
                                            <input type="number" class="invoice-inputs text-center shipping-input item-main-shipped-{{ $orderItem->id }}"
                                            value="{{ $mainShipedQty }}"
                                            style="outline: unset" onchange="updateBackorderedQty1(this)" id="sum" readonly/>
                                        </td>

                                        <td>
                                            <input type="number" class="invoice-inputs text-center shipping-input item-main-backed-{{ $orderItem->id }}"
                                            value="@if(isset($orderItem->backordered_qty)) {{ $orderItem->backordered_qty }} @endif"
                                            style="outline: unset" readonly/>
                                        </td>

                                        <td>
                                            <input type="text" class="invoice-inputs text-center datepicker shipping-input"
                                            value="@if(isset($orderItem->est_shipping_delivery_date))@php echo date_format(date_create($orderItem->est_shipping_delivery_date),"m/d/Y"); @endphp @endif"
                                            style="outline: unset" disabled/>
                                        </td>

                                        <td style="text-align: left">
                                            <input
                                                type="text"
                                                class="invoice-inputs text-center shipping-input"
                                                data-itemNumber="{{ $orderItem->id }}"
                                                id="CourierService{{ $orderItem->id  }}"
                                                value="@if(isset($orderItem->CourierService)){{ $orderItem->CourierService }}@endif"
                                                style="outline: unset"
                                                readonly
                                            />
                                        </td>
                                        <td style="text-align: left">
                                            <input
                                                type="text"
                                                class="invoice-inputs text-center shipping-input"
                                                data-itemNumber="{{ $orderItem->id }}"
                                                id="txtTrackNo{{ $orderItem->id  }}"
                                                value="@if(isset($orderItem->tracking_no)){{ $orderItem->tracking_no }}@endif"
                                                style="outline: unset"
                                                readonly
                                            />
                                        </td>

                                        <td style="text-align: left">
                                            <input
                                                type="text"
                                                class="invoice-inputs text-center shipping-input"
                                                data-itemNumber="{{ $orderItem->id }}"
                                                id="txtTrackLink{{ $orderItem->id  }}"
                                                value="@if(isset($orderItem->tracking_link)){{ $orderItem->tracking_link }}@endif"
                                                style="outline: unset"
                                                readonly
                                            />
                                        </td>

                                        <td style="vertical-align: middle;">
                                            @if ($orderItem->notify_status == 1)
                                                <p class="notify-status notify-sent">Sent</p>
                                            @endif
                                        </td>

                                        <td style="vertical-align: middle;" class="text-center">
                                            @if ($orderItem->notified_user_id)
                                                <p class="notify-user">{{$orderItem->notifiedUser->name}}</p>
                                            @endif
                                        </td>
                                    </tr>

                                    {{-- sub table data --}}

                                    <tr class="table-header parent-table-header collapse row-item-{{ $orderItem->id }}" style="rgba(22, 22, 23, 1) !important;color: white;background-color: rgb(22 22 23 / 60%) !important" id="collapse_<?php echo $orderItem->id; ?>">
                                        <th style="background-color: white"></th>
                                        <th style="background-color: white"></th>
                                        <th style="width: 7.5%; font-weight: 500;">Size</th>
                                        <th style="width: 7.5%; font-weight: 500;">Player Name</th>
                                        <th style="width: 6%; font-weight: 500;">Player Number</th>
                                        <th style="font-weight: 500;">Qty</th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="font-weight: 500;"></th>
                                        <th style="width: 10%; font-weight: 500;"></th>
                                        <th style="width: 10%; font-weight: 500;"></th>
                                    </tr>

                                    @foreach ($orderItem->orderItemDetails as $orderItemDetail)

                                    @php
                                        $playerNameArrayPosition = '';
                                        if (array_search("$orderItemDetail->id", $arrayPlayerNamesPattern) !== false) {
                                            $playerNameArrayPosition = array_search("$orderItemDetail->id", $arrayPlayerNamesPattern);
                                        } else {
                                            $playerNameArrayPosition = '';
                                        }
                                    @endphp



                                    @if ( $orderItemDetail->blanks > 0 && ($orderItemDetail->qty == null || $orderItemDetail->qty == '' || $orderItemDetail->qty == 0) )
                                        @php
                                            $backOrderedShippings = [];
                                            $fullBackOrderedQty = 0;
                                            $getBackOrdered = $shipTrait->getBackOrderedShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'yes', null);
                                            if( count($getBackOrdered) > 0){
                                                $backOrderedShippings = $getBackOrdered;
                                                $fullBackOrderedQty = $getBackOrdered->sum('order_qty');
                                            }
                                        @endphp
                                        @php
                                            $blankPlayerNamesArr = json_decode($orderItemDetail->playerDetails['blank_player_names'] ?? '');
                                            $blankPlayerNameCount = 0;
                                            if($blankPlayerNamesArr){
                                                if(count($blankPlayerNamesArr) > 0){
                                                    $blankPlayerNullCount = count(array_filter($blankPlayerNamesArr, function($value) { return $value == null;  }));
                                                    $blankPlayerNames = $blankPlayerNamesArr;
                                                } else {
                                                    $blankPlayerNullCount = 0;
                                                    $blankPlayerNames = [];
                                                }
                                            } else {
                                                $blankPlayerNullCount = 0;
                                                $blankPlayerNames = [];
                                            }
                                        @endphp
                                        @if ($blankPlayerNullCount == count($blankPlayerNames) && count($blankPlayerNames) > 0)
                                            @if (count($backOrderedShippings) > 0)
                                                @include('pages.order_management.orders.partials.order_item_detal_main_row')
                                                @php
                                                    // $itemDetailOrderQty = $blankPlayerNameCount;
                                                    $orderQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'yes', 'no', null, null, 'order_qty');
                                                    $playerName = null;
                                                    $hasPlayerName = 'no';
                                                    $seqName = null;
                                                    $blankPlNameIndex = 'blks';
                                                    $indexKey = 0;
                                                @endphp
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                                @foreach ($backOrderedShippings as $key=>$backOrderedShipping)
                                                    @include('pages.order_management.orders.partials.order_item_detal_blank_child_backordered_row')
                                                @endforeach
                                            @else
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_row')
                                            @endif
                                        @elseif (count($blankPlayerNames) == 0)

                                            @if (count($backOrderedShippings) > 0)
                                                @include('pages.order_management.orders.partials.order_item_detal_main_row')
                                                @php
                                                    // $itemDetailOrderQty = $blankPlayerNameCount;
                                                    $orderQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'yes', 'no', null, null, 'order_qty');
                                                    $playerName = null;
                                                    $hasPlayerName = 'no';
                                                    $seqName = null;
                                                    $blankPlNameIndex = 'blks';
                                                    $indexKey = 0;
                                                @endphp
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                                @foreach ($backOrderedShippings as $key=>$backOrderedShipping)
                                                    @include('pages.order_management.orders.partials.order_item_detal_blank_child_backordered_row')
                                                @endforeach
                                            @else
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_row')
                                            @endif

                                        @else
                                            @include('pages.order_management.orders.partials.order_item_detal_main_row')

                                            @foreach ($blankPlayerNames as $key=>$blankPlayerName)
                                                @if ($blankPlayerName != null)
                                                    @php
                                                        // $itemDetailOrderQty = 1;
                                                        $orderQty = 1;
                                                        $playerName = $blankPlayerName;
                                                        $hasPlayerName = 'yes';
                                                        $seqName = 'blank_player_'.((int)$key + 1);
                                                        $blankPlNameIndex = 'blkc';
                                                        $indexKey = $key;
                                                    @endphp
                                                    @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                                @else
                                                    @php
                                                        $blankPlayerNameCount++;
                                                    @endphp
                                                @endif
                                            @endforeach
                                            @if ($blankPlayerNameCount > 0)
                                                @php
                                                    // $itemDetailOrderQty = $blankPlayerNameCount;
                                                    $orderQty = $blankPlayerNameCount - $fullBackOrderedQty;
                                                    $playerName = null;
                                                    $hasPlayerName = 'no';
                                                    $seqName = null;
                                                    $blankPlNameIndex = 'blks';
                                                    $indexKey = 0;
                                                @endphp
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                            @endif

                                            @foreach ($backOrderedShippings as $key=>$backOrderedShipping)

                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_backordered_row')

                                            @endforeach
                                        @endif


                                        @php $DisplayStatus = "display: none;"; @endphp
                                        @elseif ($orderItemDetail->qty > 0)
                                        {{-- <input type="hidden" name="items[{{ $orderItem->id }}][{{ $orderItemDetail->id }}][item_detail_id]" value="{{ $orderItemDetail->id }}"> --}}
                                        @include('pages.order_management.orders.partials.order_item_detal_main_row')

                                        @php
                                            $backOrderedShippings = [];
                                            $fullBackOrderedQty = 0;
                                            $getBackOrdered = $shipTrait->getBackOrderedShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'yes', null);
                                            if( count($getBackOrdered) > 0){
                                                $backOrderedShippings = $getBackOrdered;
                                                $fullBackOrderedQty = $getBackOrdered->sum('order_qty');
                                            }
                                        @endphp

                                        @if ($orderItemDetail->blanks > 0)
                                            @php
                                                $blankPlayerNameArr = json_decode($orderItemDetail->playerDetails['blank_player_names']);
                                                if ($blankPlayerNameArr) {
                                                    if(count($blankPlayerNameArr) > 0){
                                                        $blankPlayerNames = $blankPlayerNameArr;
                                                    } else {
                                                        $blankPlayerNames = [];
                                                    }
                                                } else {
                                                    $blankPlayerNames = [];
                                                }
                                                $blankPlayerNameCount = 0;
                                            @endphp
                                            @if (count($blankPlayerNames) == 0)
                                                @php
                                                    // $itemDetailOrderQty = 1;
                                                    // $orderQty = $orderItemDetail->blanks;
                                                    $orderQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'yes', 'no', null, null, 'order_qty');
                                                    $playerName = null;
                                                    $hasPlayerName = 'no';
                                                    $seqName = null;
                                                    $blankPlNameIndex = 'blks';
                                                    $indexKey = 0;
                                                @endphp
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                            @endif
                                            @foreach ($blankPlayerNames as $key=>$blankPlayerName)
                                                @if ($blankPlayerName != null)
                                                    @php
                                                        // $itemDetailOrderQty = 1;
                                                        $orderQty = 1;
                                                        $playerName = $blankPlayerName;
                                                        $hasPlayerName = 'yes';
                                                        $seqName = 'blank_player_'.((int)$key + 1);
                                                        $blankPlNameIndex = 'blkc';
                                                        $indexKey = $key;
                                                    @endphp
                                                    @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                                @else
                                                    @php
                                                        $blankPlayerNameCount++;
                                                    @endphp
                                                @endif
                                            @endforeach
                                            @if ($blankPlayerNameCount > 0)
                                                @php
                                                    // $itemDetailOrderQty = $blankPlayerNameCount;
                                                    $orderQty = $blankPlayerNameCount - $fullBackOrderedQty;
                                                    $playerName = null;
                                                    $hasPlayerName = 'no';
                                                    $seqName = null;
                                                    $blankPlNameIndex = 'blks';
                                                    $indexKey = 0;
                                                @endphp
                                                @include('pages.order_management.orders.partials.order_item_detal_blank_child_row')
                                            @endif
                                        @endif


                                        @foreach ($backOrderedShippings as $key=>$backOrderedShipping)
                                            @include('pages.order_management.orders.partials.order_item_detal_blank_child_backordered_row')
                                        @endforeach

                                        @php
                                            $seqArr = [

                                                        'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty', 'twenty_one', 'twenty_two', 'twenty_three', 'twenty_four', 'twenty_five',
                                                        'twenty_six', 'twenty_seven', 'twenty_eight', 'twenty_nine', 'thirty', 'thirty_one', 'thirty_two', 'thirty_three', 'thirty_four', 'thirty_five', 'thirty_six', 'thirty_seven', 'thirty_eight', 'thirty_nine', 'forty', 'forty_one', 'forty_two', 'forty_three', 'forty_four', 'forty_five', 'forty_six', 'forty_seven', 'forty_eight', 'forty_nine', 'fifty',
                                                        'fifty_one', 'fifty_two', 'fifty_three', 'fifty_four', 'fifty_five', 'fifty_six', 'fifty_seven', 'fifty_eight', 'fifty_nine', 'sixty', 'sixty_one', 'sixty_two', 'sixty_three', 'sixty_four', 'sixty_five', 'sixty_six', 'sixty_seven', 'sixty_eight', 'sixty_nine', 'seventy', 'seventy_one', 'seventy_two', 'seventy_three', 'seventy_four', 'seventy_five',
                                                        'seventy_six', 'seventy_seven', 'seventy_eight', 'seventy_nine', 'eighty', 'eighty_one', 'eighty_two', 'eighty_three', 'eighty_four', 'eighty_five', 'eighty_six', 'eighty_seven', 'eighty_eight', 'eighty_nine', 'ninety', 'ninety_one', 'ninety_two', 'ninety_three', 'ninety_four', 'ninety_five', 'ninety_six', 'ninety_seven', 'ninety_eight', 'ninety_nine',
                                                        'hundred', 'hundred_one', 'hundred_two', 'hundred_three', 'hundred_four', 'hundred_five', 'hundred_six', 'hundred_seven', 'hundred_eight', 'hundred_nine', 'hundred_ten', 'hundred_eleven', 'hundred_twelve', 'hundred_thirteen', 'hundred_fourteen', 'hundred_fifteen', 'hundred_sixteen', 'hundred_seventeen', 'hundred_eighteen', 'hundred_nineteen', 'hundred_twenty', 'hundred_twenty_one', 'hundred_twenty_two', 'hundred_twenty_three', 'hundred_twenty_four', 'hundred_twenty_five',
                                                        'hundred_twenty_six', 'hundred_twenty_seven', 'hundred_twenty_eight', 'hundred_twenty_nine', 'hundred_thirty', 'hundred_thirty_one', 'hundred_thirty_two', 'hundred_thirty_three', 'hundred_thirty_four', 'hundred_thirty_five', 'hundred_thirty_six', 'hundred_thirty_seven', 'hundred_thirty_eight', 'hundred_thirty_nine', 'hundred_forty', 'hundred_forty_one', 'hundred_forty_two', 'hundred_forty_three', 'hundred_forty_four', 'hundred_forty_five', 'hundred_forty_six', 'hundred_forty_seven', 'hundred_forty_eight', 'hundred_forty_nine', 'hundred_fifty'
                                                        ];
                                        @endphp
                                        @foreach ( $seqArr as $key=>$seq )
                                            @php
                                            if( isset($orderItemDetail['numseq_'.$seq])  && $orderItemDetail['numseq_'.$seq] != '' ){
                                                $shippedQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'shipped_qty');
                                                $backOrderedQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'back_ordered_qty');
                                                if($shippedQty != '' && ($backOrderedQty == null || $backOrderedQty == '')){
                                                    $backOrderedQty = 1 - $shippedQty;
                                                } elseif($shippedQty === 0) {
                                                    $backOrderedQty = 1;
                                                }

                                                $rowSizeName = '';
                                                if ($orderItemDetail->sizeDetails['size_name'] == 'Extra Size One'){
                                                    if ($orderItem->extra_size == '1'){ $rowSizeName = 'Extra Size One'; }else{ $rowSizeName = $orderItem->extra_size; }
                                                }elseif ($orderItemDetail->sizeDetails['size_name'] == 'Extra Size Two'){
                                                    if ($orderItem->extra_size_two == '1'){ $rowSizeName = 'Extra Size Two'; }else{ $rowSizeName = $orderItem->extra_size_two; }
                                                }elseif ($orderItemDetail->sizeDetails['size_name'] == 'Extra Size Three'){
                                                    if ($orderItem->extra_size_three == '1'){ $rowSizeName = 'Extra Size Three'; }else{ $rowSizeName = $orderItem->extra_size_three; }
                                                }else{
                                                    $rowSizeName = $orderItemDetail->sizeDetails['size_name'];
                                                }

                                                $orderQty = 0;
                                                $itemDetailOrderQty = 1;
                                                $shippingDetailOrderQty = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'order_qty');
                                                if($shippingDetailOrderQty){
                                                    $orderQty = $shippingDetailOrderQty;
                                                } else {
                                                    $orderQty = $itemDetailOrderQty;
                                                }

                                                $Notify_value = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'notify_status');
                                                $CourierService_value = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'CourierService');
                                                $tracking_link_value = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'tracking_link');
                                                $tracking_no_value = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'tracking_no');
                                                $sub_checkbox_value = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'id');
                                                $notified_by_value = $shipTrait->getNotifiedBy($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null);
                                                $est_delivery_date = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'est_delivery_date');
                                                $is_saved = $shipTrait->getShipping($order->id, $orderItem->id, $orderItemDetail->id, $orderItemDetail->size_id, 'no', 'no', 'numseq_'.$seq, null, 'is_saved');

                                                $seqData[$orderItem->id][$orderItemDetail->id][$seq] = [
                                                    'backOrderedQty' => $backOrderedQty,
                                                    'rowSizeName' => $rowSizeName,
                                                    'orderQty' => $orderQty,
                                                    'Notify_value' => $Notify_value,
                                                    'CourierService_value' => $CourierService_value,
                                                    'tracking_link_value' => $tracking_link_value,
                                                    'tracking_no_value' => $tracking_no_value,
                                                    'sub_checkbox_value' => $sub_checkbox_value,
                                                    'notified_by_value' => $notified_by_value,
                                                    'shippedQty' => $shippedQty,
                                                    'est_delivery_date' => $est_delivery_date,
                                                    'is_saved' => $is_saved
                                                ];
                                            }
                                            @endphp
                                        @endforeach

                                        {{-- @foreach ($seqArr as $key=>$seq)
                                            @if( isset($orderItemDetail['numseq_'.$seq])  && $orderItemDetail['numseq_'.$seq] != '' )
                                                @include('pages.order_management.orders.partials.order_item_detal_child_row')
                                            @endif
                                        @endforeach --}}

                                    @endif

                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                {{-- <tr style="background-color: rgb(108, 108, 108); color: white;">
                                    <th colspan="5"></th>
                                    <th class="text-center" style="width: 6%; font-weight: 500;"> Total Order Qty</th>
                                    <th class="text-center" style="width: 6%; font-weight: 500;">Total Shipped Qty</th>
                                    <th colspan="6"></th>
                                </tr> --}}
                                <tr style="color: rgba(22, 22, 23, 1) !important;font-size: 15px;background-color: #f0f0f0;">
                                    <td colspan="5" class="text-center">TOTAL QUANTITIES</td>
                                    <th class="text-center" style="font-weight: 500;">
                                        {{-- <span id="total_order_qty">12</span> --}}
                                        <input type="number" class="invoice-inputs text-center" value="" id="total_order_qty" readonly/>
                                    </th>
                                    <th class="text-center" style="font-weight: 500;">
                                        {{-- <span id="total_shipped_qty">5</span> --}}
                                        <input type="number" class="invoice-inputs text-center" value="" id="total_shipped_qty" readonly/>
                                    </th>
                                    <td colspan="7"></td>
                                </tr>
                            </tfoot>

                        </table>
                    </div>

                </div>
            </div>
            <div class="col-lg-12 mt-3 mb-5 no-print text-right">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="row">
                            <div class="col-lg-9 ml-auto">
                                {{-- @can('') --}}
                                    <button type="button" class="btn btn-custom" style="display:none;font-size: 0.7rem; border: 1px solid transparent;border-radius: 1rem !important;" id="fulfillButton" disabled>Order has been  fullfilled</button>
                                {{-- @endcan --}}
                                {{-- @can('') --}}
                                    {{-- <button type="button" class="btn btn-custom btn-success shipment-btn" id="shipment_summery">Shipment Summery</button> --}}
                                {{-- @endcan --}}
                                {{-- @can('') --}}
                                    <button  type="button" class="btn btn-custom remake_item_modal_btn" style="color: white; background-color:grey"  >BACK-ORDER / REMAKE <span class="badge badge-pill badge-danger remakecount">0</span></button>
                                {{-- @endcan --}}
                                {{-- @can('save shipping')
                                    <button id="updateShippingOrder" type="button" class="btn btn-custom"
                                    style="background-color: unset;
                                    border: 1px solid #0bd700;
                                    color: #0bd700;">SAVE ONLY</button>
                                @endcan --}}
                                @can('save shipping')
                                    <button
                                    type="button"
                                    class="btn btn-custom"
                                    id="updateShippingOrderToNotify"
                                    style="background-color: unset;
                                    border: 1px solid #0bd700;
                                    color: #0bd700;">SAVE
                                </button>
                                @endcan
                                @can('notify shipping')
                                    <button
                                    type="button"
                                    class="btn btn-custom btn-danger"
                                    id="notify_shipping"
                                    style="background-color: #0bd700;
                                    border: 1px solid #0bd700;
                                    color: #white;">NOTIFY
                                </button>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</form>

<div class="modal fade" id="shipping_summery_modal" tabindex="-1" role="dialog" aria-labelledby="modal-default" aria-hidden="true">
    <div class="modal-dialog modal- modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title-default" style="color: black;font-size: 25px;">Shipment Summary</h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body" style="border-top: 2px solid #efefef;margin-left: 2%;margin-right: 2%;">
                <div class="col-md-12 mt-2" id="summery_body">
                </div>
            </div>
        </div>

            {{-- <div class="modal-footer">
                <button type="button" class="btn btn-success btn-custom close" data-dismiss="modal"> Colse</button>
            </div> --}}
        </div>
    </div>
</div>

{{-- invoice example --}}

                {{-- <div class="row">
                    <div id="invoice_body" style="padding: 3%;background-color: white;padding-top: 5%;">
                        <div class="row">
                            <div class="col-lg-12">
                                <img style="width: 100%;" src="{{asset('public/images/Headerbanner.png')}}" alt="invoice header">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12" style="color: black; margin-top:2%;margin-bottom:1%;margin-left: 3px;">
                                <span style="font-size: 17px">Hi Prasad,</span>
                            </div>
                            <div class="col-lg-12" style="margin-left: 3px;">
                                <span style="color: black;font-size:17px">
                                    We are pleased to announce that your order for Test Organization is on its way to you from our factory.
                                    Please let us know how your items sre once you receive them.
                                </span>
                            </div>
                        </div>
                        <div class="row mt-2" style="margin:.6%">
                            <table>
                                <tr style="height: 35px;">
                                    <td style="color: grey;font-size: 17px;"> Tracking Link</td>
                                    <td style="font-size: 17px;color: lightseagreen;cursor:pointer" onclick="clickhereFunc()">CLICK HERE</td>
                                </tr>
                                <tr style="height: 35px;">
                                    <td style="color: grey;font-size: 17px;">Tracking ID</td>
                                    <td style="color: black;font-size: 17px;">Test 1 - 123456</td>
                                </tr>
                                <tr style="height: 35px;">
                                    <td style="color: grey;font-size: 17px;">EST. Shipping Date&nbsp;&nbsp;</td>
                                    <td style="color: black;font-size: 17px;">11 Aug 2023</td>
                                </tr>
                            </table>
                        </div>
                        <div class="row" style="margin:.6%">
                            <span style="margin-top: 3%;color: black;font-size: 17px;font-weight: 700;">ITEMS IN THIS SHIPMENT</span>
                        </div>
                        <div class="row" style=" margin:.3%">

                            <table style="width: 100%;margin-top: 2%;">
                                <thead class="table-bordered" style="background-color: grey;color: white;font-size: 16px;height: 45px;">
                                    <th>&nbsp;&nbsp;ITEM</th>
                                    <th>&nbsp;&nbsp;SIZE</th>
                                    <th class="text-right">ORDERED QTY&nbsp;&nbsp;</th>
                                    <th class="text-right">SHIPPED QTY&nbsp;&nbsp;</th>
                                </thead>
                                <tbody>

                                    <tr style="height: 45px;background-color: #c7c7c7;color: black;font-size: 16px">
                                        <td>&nbsp;&nbsp;Men's Pro Lacrosse Shooter Shirt</td>
                                        <td class="text-center">Adult Medium</td>
                                        <td class="text-right">10&nbsp;&nbsp;</td>
                                        <td class="text-right">10&nbsp;&nbsp;</td>
                                    </tr>

                                    <tr style="color: black;font-size: 16px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                                        <td></td>
                                        <td class="text-right">Adult Large</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                    </tr>
                                    <tr style="color: black;font-size: 16px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                                        <td></td>
                                        <td class="text-right">Adult Large</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                    </tr>
                                    <tr style="color: black;font-size: 16px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                                        <td></td>
                                        <td class="text-right">Adult Large</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                        <td class="text-right">5&nbsp;&nbsp;</td>
                                    </tr>
                                    <tr style="height: 45px;color: black;font-size: 16px;font-weight: 700;background-color: #e2e2e2;">
                                        <td class="text-right">TOTAL</td>
                                        <td></td>
                                        <td class="text-right">15&nbsp;&nbsp;</td>
                                        <td class="text-right">15&nbsp;&nbsp;</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div> --}}


<div class="modal fade" id="shipping_notification" tabindex="-1" role="dialog" aria-labelledby="modal-default" aria-hidden="true">
    <div class="modal-dialog modal- modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modal-title-default">Notification Body</h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" id="close-button">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="order_item_array" name="order_item_array" />
                <input type="hidden" id="mistaken_order_item_array" name="mistaken_order_item_array" />
                <input type="hidden" id="shipment_editing_details" name="shipment_editing_details" />

                <div class="col-md-12">
                    <div class="input-group shipping-form-field">
                        <div class="input-group-prepend">
                            <span class="input-group-text shipping-group-text" id="basic-addon1">To: </span>
                        </div>
                        <select name="to_email[]" class="select2 form-control pl-1" id="to_email" multiple></select>
                    </div>
                </div>

                <div class="col-md-12 mt-1">
                    <div class="input-group shipping-form-field">
                        <div class="input-group-prepend">
                            <span class="input-group-text shipping-group-text" id="basic-addon1">CC: </span>
                        </div>
                        <input type="text" class="form-control pl-1" id="cc_email" readonly />
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="change_cc">Change</button>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mt-1">
                    <div class="input-group shipping-form-field">
                        <div class="input-group-prepend">
                            <span class="input-group-text shipping-group-text" id="basic-addon1">Subject: </span>
                        </div>
                        <input type="text" class="form-control pl-1" id="subject_email" />
                    </div>
                </div>

                <div class="col-md-12 mt-2">
                    <textarea type="text" class="form-control discussion-control" name="notification_body" id="notification_body" rows="10"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-custom" id="saveToDraft"> Save to Draft</button>
                <button type="button" class="btn btn-success btn-custom" id="sendNotification"><i class="fab fa-telegram-plane"></i> Send</button>
            </div>
        </div>
    </div>
</div>


@include('pages.order_management.orders.edit_members')
@include('pages.order_management.orders.modal_view_remakeitems')
@include('pages.order_management.orders.partials.order_item_detal_child_row')


{{-- script for checkboxes --}}

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
    $('.new-dropdown-style').select2();
</script>

<script>

    document.addEventListener("DOMContentLoaded", function() {
        var buttons = document.querySelectorAll('.ForClickFunc');

        buttons.forEach(function(button) {
            button.click();
        });
        buttons.forEach(function(button) {
            button.click();
        });
        Cal_remake_list();
        updateShippingOrderDetail([]);

    });
    function setInputValue(orderItemDetailId) {
        var selectId = '#CourierServiceSelect' + orderItemDetailId;
        var inputId = '#CourierService' + orderItemDetailId;
        var selectedValue = $(selectId).val();
        console.log(inputId);
        console.log(selectedValue);
        $(inputId).val(selectedValue);
    }
</script>
<script>
    function auto_fullfill() {

        var orderID = $("#notify_order_id").val();

        var checkboxes = $('#shipping_items_table input[type="checkbox"].chkItemChild');
        var shippingRecords = {};

        checkboxes.each(function() {
            var itemNumber = $(this).data('itemnumber');

            var tr = $(this).closest('tr');

            var itemEstDiliveryDate = tr.find('.itemEstDiliveryDate').val();
            var txtTrackingNo = tr.find('.txtTrackingNo').val();
            var txtTrackingLink = tr.find('.txtTrackingLink').val();
            var orderQty = tr.find('.order-qty').val();
            var notifyStatus = tr.find('.notified-row').length > 0 ? 1 : 0;

            var record = {
                itemEstDiliveryDate: itemEstDiliveryDate,
                txtTrackingNo: txtTrackingNo,
                txtTrackingLink: txtTrackingLink,
                orderQty: orderQty,
                notifyStatus: notifyStatus
            };

            if (!shippingRecords[itemNumber]) {
                shippingRecords[itemNumber] = [];
            }

            shippingRecords[itemNumber].push(record);
        });

        console.log(shippingRecords);

        $.ajax({
            url: "{{ route('auto_update_fullfill_status')}}",
            type: "post",
            dataType:'json',
            data: {
                '_token': '{{ csrf_token() }}',
                'shipping_records': shippingRecords,
                'orderID' : orderID
            },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {
                console.log('Data is : '+response.message);
            },

            });
    }



    $(document).ready(function() {
        auto_fullfill();
    });
</script>

<script>
    // Sent shipment editing Scripts
    //emergency-edit
    $(document).ready(function() {
        $('.CourierService-select').select2();
        $('#edit_sent_shipments').change(function() {
            if ($(this).is(':checked')) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'Do you want to edit shipment details which have been successfully sent?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, edit it!'
                }).then((result) => {
                    if (result.value) {
                        $('#edit_sent_shipments_icon').removeClass('fa-square-o').addClass('fa-check-square-o');
                        $('.emergency-edit-1').prop('disabled', false);
                    }else{
                        location.reload();
                    }
                });
            } else {
                Swal.fire({
                    title: 'Do you want to continue?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes',
                    cancelButtonText: 'No'
                }).then((result) => {
                    console.log(result);
                    if (result.value) {
                        location.reload();
                    } else {
                        $('#edit_sent_shipments').prop('checked', true);
                    }
                });
            }
        });
    });
</script>


<script>
    var shipping_order_detail_tbl_status = <?php echo json_encode($shippingTblStatus); ?>;


    $(document).ready(function() {

        $('.shipping-datepicker').datepicker({ minDate: 0});

        // Add a click event listener to the close button
        $('.modal .close').on('click', function() {
            // Programmatically close the modal
            $('#shipping_notification').modal('hide');
        });

        $('.notified-row').each(function(){
            $(this).closest("tr").find("input").prop("disabled", true);
        });


        $('#shipment_status').on('change', function() {
            var selectedOption = $(this).val();
            console.log(selectedOption);
            if (selectedOption === 'Pending shipment') {
                showDataAll();
                checkNotifiedAll();
            }else if (selectedOption === 'Data Added') {
                showDataAdded();
            }else if (selectedOption === 'Data Pending') {
                showDataPending();
            } else {
                // window.location.reload();
                var currentUrl = new URL(window.location.href);
                currentUrl.search = '';
                currentUrl.searchParams.append('flt', 'all');
                window.location.href = currentUrl;
            }
        });

        // $('#shipping_pending').click(function(){
        //     checkNotifiedAll();
        // });

        calSumShippedQtyAll();
        calSumOrderQty();
        calSumShippedQty();
        pendingShipmentCheck();

        $('.parent-expand-button').click(function() {
            var targetRows = $(this).data('target-child');
            $(targetRows).collapse('hide');
        });

        if(shipping_order_detail_tbl_status == 'no'){
            // Swal.fire(
            //     'Almost Closer!',
            //     'Please Wait untill it is being ready for the shipment',
            //     'info'
            // )
            updateShippingOrderDetail([]);
        } else {
            $(".se-pre-con").fadeOut('slow');
        }
    });

    function calSumOrderQty() {
        var sumOrderQty = 0
        $('.order-qty').each(function(){
            if($(this).val() != ''){
                sumOrderQty += parseFloat($(this).val());
            }
        });
        $('#total_order_qty').val(sumOrderQty);
    }

    function calSumShippedQty() {
        var sumShippedQty = 0
        $('.shipping-qty').each(function(){
            if($(this).val() != ''){
                sumShippedQty += parseFloat($(this).val());
            }
        });
        $('#total_shipped_qty').val(sumShippedQty);
    }

    function pendingShipmentCheck(){
        var unshippedRows = $('.unnotified-row');
        var totalOrderQty = $('#total_order_qty').val();
        if(unshippedRows.length == 0){
            if(totalOrderQty > 0){
                $('#shipping_pending').toggleClass('btn-danger btn-success');
                $('#shipping_pending').text('Shipment Completed');
            } else {
                $('#shipping_pending').text('Invalid Quantity');
            }
            $('#shipping_pending').prop('disabled', true);
        }
    }

    function calSumShippedQtyAll(){
        $('.chkItemMainChild').each(function(){
            calSumShippedQtyItemDetail($(this).val());
        });

        $('.chkItem').each(function(){
            calSumShippedQtyItem($(this).val());
        });
    }

    function calSumShippedQtyItemDetail(itemDetailId) {
        // Shipped Qty
        var sumShippedQty = 0
        $('.item-detail-shipped-qty-'+itemDetailId+'').each(function(){
            if($(this).val() != ''){
                sumShippedQty += parseFloat($(this).val());
            }
        });
        $('.item-detail-main-shipped-'+itemDetailId).val(sumShippedQty);

        // Backed Qty
        var sumBackedQty = 0
        $('.item-detail-backed-qty-'+itemDetailId+'').each(function(){
            if($(this).val() != ''){
                sumBackedQty += parseFloat($(this).val());
            }
        });
        $('.item-detail-main-backed-'+itemDetailId).val(sumBackedQty);
    }

    function calSumShippedQtyItem(itemId) {
        // Shipped Qty
        var sumShippedQty = 0
        $('.item-shipped-qty-'+itemId+'').each(function(){
            if($(this).val() != ''){
                sumShippedQty += parseFloat($(this).val());
            }
        });
        $('.item-main-shipped-'+itemId).val(sumShippedQty);

        // Backed Qty
        var sumBackedQty = 0
        $('.item-backed-qty-'+itemId+'').each(function(){
            if($(this).val() != ''){
                sumBackedQty += parseFloat($(this).val());
            }
        });
        $('.item-main-backed-'+itemId).val(sumBackedQty);
    }

    function checkNotifiedAll(){
        $('.notified-row').closest("tr").remove();

        $('.chkItemMainChild').each(function(){
            checkNotifiedItemDetail($(this).val());
        });

        $('.chkItem').each(function(){
            checkNotifiedItem($(this).val());
        });

        calSumShippedQtyAll();
        calSumOrderQty();
        calSumShippedQty();
    }

    function checkNotifiedItemDetail(itemId){
        var unNotifiedCount =  $('.unnotified-item-detail-'+itemId).length;
        if(unNotifiedCount == 0){
            $('.row-item-detail-'+itemId).remove();
        }
    }

    function checkNotifiedItem(itemId){
        var unNotifiedCount =  $('.unnotified-item-'+itemId).length;
        if(unNotifiedCount == 0){
            $('.row-item-'+itemId).remove();
        }
    }

    function showDataAll(){
        checkNotifiedAll();
        $('.unsaved-row').addClass("show");
        $('.saved-row').addClass("show");

        $('.unsaved-row').siblings('input.chkItemChild').addClass("show");
        $('.saved-row').siblings('input.chkItemChild').addClass("show");

        $('.unsaved-row').closest("tr").show(100);
        $('.saved-row').closest("tr").show(100);

        $('.chkItemMainChild').each(function(){
            showDataAllItemDetail($(this).val());
        });

        $('.chkItem').each(function(){
            showDataAllItem($(this).val());
        });
    }

    function showDataAllItemDetail(itemId){
            $('.row-item-detail-'+itemId).show(100);
    }

    function showDataAllItem(itemId){
            $('.row-item-'+itemId).show(100);
    }

    function showDataAdded(){
        checkNotifiedAll();

        $('.unsaved-row').removeClass("show");
        $('.saved-row').addClass("show");

        $('.unsaved-row').siblings('input.chkItemChild').removeClass("show");
        $('.saved-row').siblings('input.chkItemChild').addClass("show");

        $('.unsaved-row').closest("tr").hide(100);
        $('.saved-row').closest("tr").show(100);

        $('.chkItemMainChild').each(function(){
            showDataAddedItemDetail($(this).val());
        });

        $('.chkItem').each(function(){
            showDataAddedItem($(this).val());
        });
    }

    function showDataAddedItemDetail(itemId){
        var dataSavedCount =  $('.saved-item-detail-'+itemId).length;
        if(dataSavedCount > 0){
            $('.row-item-detail-'+itemId).show(100);
        } else {
            $('.row-item-detail-'+itemId).hide(100);
        }
    }

    function showDataAddedItem(itemId){
        var dataSavedCount =  $('.saved-item-'+itemId).length;
        if(dataSavedCount > 0){
            $('.row-item-'+itemId).show(100);
        } else {
            $('.row-item-'+itemId).hide(100);
        }
    }

    function showDataPending(){
        checkNotifiedAll();
        $('.saved-row').removeClass("show");
        $('.unsaved-row').addClass("show");

        $('.saved-row').siblings('input.chkItemChild').removeClass("show");
        $('.unsaved-row').siblings('input.chkItemChild').addClass("show");

        $('.saved-row').closest("tr").hide(100);
        $('.unsaved-row').closest("tr").show(100);

        $('.chkItemMainChild').each(function(){
            showDataPendingItemDetail($(this).val());
        });

        $('.chkItem').each(function(){
            showDataPendingItem($(this).val());
        });
    }

    function showDataPendingItemDetail(itemId){
        var dataSavedCount =  $('.unsaved-item-detail-'+itemId).length;
        if(dataSavedCount > 0){
            $('.row-item-detail-'+itemId).show(100);
        } else {
            $('.row-item-detail-'+itemId).hide(100);
        }
    }

    function showDataPendingItem(itemId){
        var dataSavedCount =  $('.unsaved-item-'+itemId).length;
        if(dataSavedCount > 0){
            $('.row-item-'+itemId).show(100);
        } else {
            $('.row-item-'+itemId).hide(100);
        }
    }

    function toggleCheckboxes(checkbox, targetCheckboxName) {
        var checkboxes = document.getElementsByName(targetCheckboxName);
        var fltType = $('#shipment_status').val();
            $.each(checkboxes, function(index, value){
                if(!$(this).prop('disabled')){
                    if(checkbox.checked == true){
                        if(fltType == 'Data Added' || fltType == 'Data Pending'){
                            if ($(this).hasClass('show')) {
                                $(this).prop('checked', true);
                                if($(this).attr('data-saved-status') == 0){
                                    autofillQtys($(this));
                                }
                            }
                        } else {
                            $(this).prop('checked', true);
                            if($(this).attr('data-saved-status') == 0){
                                autofillQtys($(this));
                            }
                        }
                    } else {
                        $(this).prop('checked', false);
                        if($(this).attr('data-saved-status') == 0){
                            autofillRemoveQtys($(this));
                        }
                    }

                }
            });
    }

    function mainCheckboxes(checkbox) {
        var checkboxes = document.querySelectorAll('input[type="checkbox"]:not(:disabled)');
        checkboxes.forEach(function(parentCheckbox) {
            // Only toggle if the parent checkbox is not disabled
            if (!parentCheckbox.disabled) {
                parentCheckbox.checked = checkbox.checked;
                // Trigger the change event to check/uncheck sub-checkboxes
                toggleCheckboxes(parentCheckbox, 'subcheckbox' + parentCheckbox.getAttribute('data-itemnumber'));
            }
        });
        var fltType = $('#shipment_status').val();
        $.each(checkboxes, function(index, value){
                if(checkbox.checked == true){
                    if(fltType == 'Data Added' || fltType == 'Data Pending'){
                        if ($(this).hasClass('show')) {
                            $(this).prop('checked', true);
                            if($(this).attr('data-saved-status') == 0){
                                autofillQtys($(this));
                            }
                        } else {
                            $(this).prop('checked', true);
                            if($(this).attr('data-saved-status') == 0){
                                autofillQtys($(this));
                            }
                        }
                    }
                } else {
                    $(this).prop('checked', false);
                    if($(this).attr('data-saved-status') == 0){
                        autofillRemoveQtys($(this));
                    }
                }
        });
    }

    function toggleSeqCheckboxes(checkbox, targetCheckboxName) {
        var checkboxes = document.getElementsByClassName(targetCheckboxName);
        var fltType = $('#shipment_status').val();
        $.each(checkboxes, function(index, value){
            if(!$(this).prop('disabled')){
                if(checkbox.checked == true){
                    if(fltType == 'Data Added' || fltType == 'Data Pending'){
                        if ($(this).hasClass('show')) {
                            $(this).prop('checked', true);
                            if($(this).attr('data-saved-status') == 0){
                                autofillQtys($(this));
                            }
                        }
                    } else {
                        $(this).prop('checked', true);
                        if($(this).attr('data-saved-status') == 0){
                            autofillQtys($(this));
                        }
                    }
                } else {
                    $(this).prop('checked', false);
                    if($(this).attr('data-saved-status') == 0){
                        autofillRemoveQtys($(this));
                    }
                }
            }
        });
    }

    $('body').on('click', '.chkItemChild', function(){
        if($(this).attr('data-saved-status') == 0){
            if( $(this).prop('checked') ){
                autofillQtys($(this));
            } else {
                autofillRemoveQtys($(this));
            }
        }
    });

    function autofillQtys(selectedCheckbox){
        var selectedOrderQtyInput = selectedCheckbox.closest('tr').find('.order-qty');
        if(selectedOrderQtyInput.length > 0){
            var shippinQtyInput = selectedCheckbox.closest('tr').find('.shipping-qty');
            shippinQtyInput.val(selectedOrderQtyInput.val());
            shippinInputFinalCal(shippinQtyInput, 0);
        }
    }

    function autofillRemoveQtys(selectedCheckbox){
        var shippinQtyInput = selectedCheckbox.closest('tr').find('.shipping-qty');
        shippinQtyInput.val(0);
        shippinInputFinalCal(shippinQtyInput, 0);
    }

    const expandButtons = document.querySelectorAll('.expand-button');

    expandButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const icon = button.querySelector('i');
            const isExpanded = button.getAttribute('aria-expanded') === 'true';

            if (isExpanded) {
            icon.classList.replace('fa-angle-right', 'fa-angle-down');

            } else {
            icon.classList.replace('fa-angle-down', 'fa-angle-right');
            }
        });
    });

    // auto set backordered qty
    function updateBackorderedQty1(input) {
        var shippedQty = parseFloat(input.value);
        var orderQty = parseFloat(input.parentNode.previousElementSibling.firstElementChild.value);
        var backorderedQtyInput = input.parentNode.nextElementSibling.firstElementChild;

        var backorderedQty = orderQty - shippedQty;
        backorderedQtyInput.value = backorderedQty;
    }

    function updateBackorderedQty(input) {
        // var shippedQty = parseFloat(input.value);
        // var totalQty = parseFloat(input.parentNode.previousElementSibling.innerText);
        // var backorderedQtyInput = input.parentNode.nextElementSibling.firstElementChild;

        // var backorderedQty = totalQty - shippedQty;
        // backorderedQtyInput.value = backorderedQty;
    }

    $(document).ready(function(){
        $("#notification_body").Editor({
            'block_quote':false,
            'undo':false,
            'redo':false,
            'unlink':false,
            'insert_img':false,
            'insert_table':false,
            'splchars':false,
            'hr_line':false,
            'print':false,
            'rm_format':false,
            'select_all':false,
            'source':false,
            'togglescreen':false,
        });

        $("#to_email").select2({
            dropdownParent: $("#shipping_notification"),
            tags: true,
            tokenSeparators: [',', ' '],
            width: 'resolve'
        });
    });


    $('html').bind('paste', function(e) {
        if(e.originalEvent.clipboardData){
            var text = e.originalEvent.clipboardData.getData("text/plain");

            if(text.indexOf("http") >= 0){
                text="<a href="+text+">"+text+"</a>";
            }

            document.execCommand("insertHTML", false, text);
            e.preventDefault();
        }
    });


    var shippingInputFilled = [];
    $('body').on('input', '.shipping-input', function(){
        var inputName = $(this).attr("name");
        shippingInputFilled.push(inputName);
    });

    $('body').on('input', '.shipping-qty', function(){
        var shippinQtyInput = $(this);
        var shippingQtyMin = parseInt( shippinQtyInput.attr("min") );
        var shippingQtyMax = parseInt( shippinQtyInput.attr("max") );
        var shippingQtyVal = parseInt( shippinQtyInput.val() );

        if(shippingQtyVal >= shippingQtyMax) {
            shippingQtyVal = shippingQtyMax;
        } else if(shippingQtyVal <= shippingQtyMin) {
            shippingQtyVal = shippingQtyMin;
        }

        shippinQtyInput.val(shippingQtyVal);
        var backorderedQty = shippingQtyMax - shippingQtyVal;
        shippinInputFinalCal(shippinQtyInput, backorderedQty)
    });

    function shippinInputFinalCal(shippinQtyInput, backorderedQty)
    {
        shippinQtyInput.closest('tr').find('.backed-qty').val(backorderedQty);


        if(shippinQtyInput.attr('data-item-detail-id')){
            calSumShippedQtyItemDetail(shippinQtyInput.attr('data-item-detail-id'));
        }
        if(shippinQtyInput.attr('data-item-id')){
            calSumShippedQtyItem(shippinQtyInput.attr('data-item-id'));
        }
        calSumShippedQty();
    }

    // Apply Est Delivery Date.
    $('body').on('change', '.itemEstDiliveryDate', function() {
        var delDate = $(this).val();
        if(delDate && delDate != ''){
            var thisCheckBox = $(this).closest('tr').find('.chkItemChild:checkbox:checked');
            if(thisCheckBox.length > 0){
                var checkBoxes = $('.chkItemChild:checkbox:checked');
                checkBoxes.each(function(){
                    $(this).closest('tr').find('.itemEstDiliveryDate').val(delDate);
                    shippingInputFilled.push( $(this).closest('tr').find('.itemEstDiliveryDate').attr("name") );
                });
            }
        }
    });

    // Apply CourierService.
    $('body').on('change', '.CourierService', function() {
    var CourierService = $(this).val();
    var checkBoxes = $(this).closest('table').find('.chkItemChild:checkbox:checked');

    if (checkBoxes.length > 0) {
        checkBoxes.each(function() {
            var courierServiceInput = $(this).closest('tr').find('.CourierService');
            courierServiceInput.val(CourierService).trigger('change.select2');

            // Store the corresponding itemEstDiliveryDate name in the array
            shippingInputFilled.push(courierServiceInput.closest('tr').find('.itemEstDiliveryDate').attr("name"));
        });
    }
});

    // Apply Tracking No.
    $('body').on('focusout', '.txtTrackingNo', function() {
        var trakingNo = $(this).val();
        var thisCheckBox = $(this).closest('tr').find('.chkItemChild:checkbox:checked');
        if(thisCheckBox.length > 0){
            var checkBoxes = $('.chkItemChild:checkbox:checked');
            checkBoxes.each(function(){
                $(this).closest('tr').find('.txtTrackingNo').val(trakingNo);
                shippingInputFilled.push( $(this).closest('tr').find('.itemEstDiliveryDate').attr("name") );
            });
        }
    });

    // Apply Tracking No.
    $('body').on('focusout', '.txtTrackingLink', function() {
        var trakingLink = $(this).val();
        var thisCheckBox = $(this).closest('tr').find('.chkItemChild:checkbox:checked');
        if(thisCheckBox.length > 0){
            var checkBoxes = $('.chkItemChild:checkbox:checked');
            checkBoxes.each(function(){
                $(this).closest('tr').find('.txtTrackingLink').val(trakingLink);
                shippingInputFilled.push( $(this).closest('tr').find('.itemEstDiliveryDate').attr("name") );
            });
        }
    });

    function update_resent(){

        var shipment_editing_details_value = JSON.parse($('#shipment_editing_details').val());

        if(shipment_editing_details_value.length > 0){

            $.ajax({
                url: "{{ url('order/mistaken_shipping_updates')}}",
                type: "post",
                dataType:'json',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'shipment_editing_details': shipment_editing_details_value,
                    'status':2
                },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {
                    $('#mistaken_order_item_array').val('');
                    $('#shipment_editing_details').val('');
                },

            });
        }
    }


    $('#notify_shipping').on('click', function(event){
        $('.shipping-qty').removeClass('empty-notice');
        $('.txtTrackingNo').removeClass('empty-notice');
        $('.txtTrackingLink').removeClass('empty-notice');
        var checkBoxes = $('.chkItemChild:checkbox:checked');

        var count_of_resent = 0;

        checkBoxes.each(function() {
            var tr = $(this).closest('tr');
            var notifyStatus = tr.find('.notify-status');
            if (notifyStatus.text() == 'Sent') {
                count_of_resent++;
            }
        });

        $('#mistaken_order_item_array').val('');
        $('#shipment_editing_details').val('');

        if(checkBoxes.length > 0){
            var shipment_editing_details = [];
            var mistaken_order_item_array = [];

            checkBoxes.each(function() {
                var tr = $(this).closest('tr');
                var notifyStatus = tr.find('.notify-status');

                if (notifyStatus.text() == 'Sent') {
                    var shipping_qty = tr.find('.shipping-qty').val();
                    var backordered_qty = tr.find('.backed-qty').val();
                    var est_delivery_date = tr.find('.itemEstDiliveryDate').val();
                    var tracking_no = tr.find('.txtTrackingNo').val();
                    var tracking_link = tr.find('.txtTrackingLink').val();
                    var checkbox_value = $(this).val();

                    shipment_editing_details.push({
                        shipping_qty: shipping_qty,
                        backordered_qty: backordered_qty,
                        est_delivery_date: est_delivery_date,
                        tracking_no: tracking_no,
                        tracking_link: tracking_link,
                        checkbox_value: checkbox_value
                    });
                    mistaken_order_item_array.push(checkbox_value);
                }
            });

            $('#mistaken_order_item_array').val(mistaken_order_item_array);
            $('#shipment_editing_details').val(JSON.stringify(shipment_editing_details));

            // update_resent();

        }

        var orderItemArr = [];
        var orderNoShipItemArr = [];
        var orderNoTrackinNoArr = [];
        var orderNoTrackinLinkArr = [];

        $.each(checkBoxes, function(index, value){

        var tr_next = $(this).closest('tr');
            var notifyStatus_next = tr_next.find('.notify-status');

            if (notifyStatus_next.text() != 'Sent'){

                var orderItem = $(this).val();
                orderItemArr.push(orderItem);
                if ($(this).closest('tr').find('.shipping-qty').val() == '' || $(this).closest('tr').find('.shipping-qty').val() == 0) {
                    orderNoShipItemArr.push($(this));
                }
                if ($(this).closest('tr').find('.txtTrackingNo').val() == '') {
                    orderNoTrackinNoArr.push($(this));
                }
                if ($(this).closest('tr').find('.txtTrackingLink').val() == '') {
                    orderNoTrackinLinkArr.push($(this));
                }
            }

        });

        if (orderItemArr.length === 0) {

            if ($('#mistaken_order_item_array').val() != '') {
                displayMistakenNotification(true);
            }else{
                Swal.fire(
                    'Error!',
                    'Please select an item!',
                    'warning'
                )
            }
        } else {
            if(orderNoShipItemArr.length > 0){
                Swal.fire(
                    'Error!',
                    'Please Enter Shipped Quantity!',
                    'warning'
                );
                for(i=0; i < orderNoShipItemArr.length; i++){
                    orderNoShipItemArr[i].closest('tr').find('.shipping-qty').addClass('empty-notice');
                };
            } else if(orderNoTrackinNoArr.length > 0){
                Swal.fire(
                    'Error!',
                    'Please Enter Tracking Number!',
                    'warning'
                );
                for(i=0; i < orderNoTrackinNoArr.length; i++){
                    orderNoTrackinNoArr[i].closest('tr').find('.txtTrackingNo').addClass('empty-notice');
                };
            } else if(orderNoTrackinLinkArr.length > 0){
                Swal.fire(
                    'Error!',
                    'Please Enter Tracking Link!',
                    'warning'
                );
                for(i=0; i < orderNoTrackinLinkArr.length; i++){
                    orderNoTrackinLinkArr[i].closest('tr').find('.txtTrackingLink').addClass('empty-notice');
                };
            } else {
                if(shippingInputFilled.length >= 1){
                    Swal.fire(
                        'Error!',
                        'You Have Unsaved Data. Please Save Data First!',
                        'warning'
                    );
                    // var formData = $("#shipping_frm").serializeArray();
                    // var orderID = $("#notify_order_id").val();

                    // $.ajax({
                    //     url: "{{ url('order/shippingupdate')}}",
                    //     type: "post",
                    //     dataType:'json',
                    //     data: formData,
                    //     beforeSend: function () {
                    //         $(".se-pre-con").fadeIn('slow');
                    //     },
                    //     success: function (response) {
                    //         if(response[1] == "Shipping Details Updated") {
                    //             if(response[0] == 'yes'){
                    //                 location.reload();
                    //             } else {
                    //                 $('#order_item_array').val(orderItemArr);
                    //                 if($('#mistaken_order_item_array').val() != ''){
                    //                     displayMistakenNotification(false);
                    //                     displayNewNotification();
                    //                 }else{
                    //                     displayNewNotification();
                    //                 }
                    //             }
                    //         } else {
                    //             Swal.fire(
                    //                 'Error!',
                    //                 'Something Went Wrong!',
                    //                 'warning'
                    //             )
                    //         }


                    //     },
                    //     complete: function () {
                    //         shippingInputFilled = [];
                    //         $(".se-pre-con").fadeOut('slow');
                    //     }
                    // });
                } else {
                    $('#order_item_array').val(orderItemArr);

                    if($('#mistaken_order_item_array').val() != ''){
                        displayMistakenNotification(false);
                        displayNewNotification();
                    }else{
                        displayNewNotification();
                    }

                }
            }
        }

        return false;

    });

    function displayNewNotification(){
        $('#shipping_notification').modal('show');
        var order_id = $('#notify_order_id').val();
        var order_item_array = $('#order_item_array').val();
        var order_id_formatted = ("000000" + order_id).slice(-6);

        console.log("Original :"+order_item_array);

        $.ajax({
            url: '{{ url("order_details/shipping_details") }}',
            type: "POST",
            dataType: 'json',
            data: {
                'order_id':order_id, 'order_item_array':order_item_array, '_token':'{{csrf_token()}}'
            },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function(data) {
                var organizationName = data.order.organization_details.organization_name;
                var contactPerson = data.order.contact_details.first_name;
                var orderItems = data.orderItems;
                var orderEmail = data.order.email;
                var sub_products = data.sub_products;
                var destinationAddress = data.destination;
                var toEmail = data.to;
                $("#to_email").html('');
                var toEmailArr = [];
                for (var l = 0; l < toEmail.length; l++) {
                    if (toEmail[l] == orderEmail) {
                        var selectedText = 'selected';
                    } else {
                        var selectedText = '';
                    }
                    toEmailArr += '<option value="' + toEmail[l] + '" '+ selectedText +'>' + toEmail[l] + '</option>';
                }
                $("#to_email").append(toEmailArr);


                $("#subject_email").val('Tracking # - '+organizationName+' (Order #'+order_id_formatted+')');


                var ccEmail = data.cc;

                var uniqueCcEmailArr = [];
                for (let n = 0; n < ccEmail.length; n++) {
                    if (uniqueCcEmailArr.indexOf(ccEmail[n]) === -1 && ccEmail[n] !== '') {
                        uniqueCcEmailArr.push(ccEmail[n]);
                    }
                }

                var ccEmailArr = [];
                for (let m = 0; m < uniqueCcEmailArr.length; m++) {
                    if (m == (uniqueCcEmailArr.length - 1)) {
                        ccEmailArr += uniqueCcEmailArr[m];
                    } else {
                        ccEmailArr += uniqueCcEmailArr[m]+', ';
                    }
                }
                $('#cc_email').val(ccEmailArr);
                $('#cc_email').attr('data-cc_emails', uniqueCcEmailArr);


                if (orderItems) {
                    var shippingItems = '';
                    for (var i = 0; i < orderItems.length; i++) {

                        //new UI

                        var detailUI ='<div class="row mt-2" style="margin: .3%;">' +
                                    '<table>' +
                                    // '<tr style="height: 35px;">' +
                                    // '<td style="color: grey; font-size: 15px;"> Order Number</td>' +

                                    // '<td><a href="https://encr.co/customer_portal/order_view/'+order_id+'" style="font-size: 15px; color: lightseagreen !important;" target="_blank">'+ order_id_formatted+'</a></td>' +

                                    // '</tr>' +

                                    '<tr style="height: 35px;">' +
                                        '<td style="color: grey; font-size: 15px;">Destination</td>' +
                                        '<td style="color: black; font-size: 15px;">' + destinationAddress +'</td>' +

                                    '</tr>' +

                                    '<tr style="height: 35px;">' +
                                        '<td style="color: grey; font-size: 15px;">Logistic Carrier</td>' +
                                        '<td style="color: black; font-size: 15px;">' + orderItems[i].CourierService +'</td>' +

                                    '</tr>' +
                                        '<tr style="height: 35px;">' +
                                        '<td style="color: grey; font-size: 15px;">Tracking #</td>' +
                                        '<td style="color: black; font-size: 15px;">' + orderItems[i].tracking_no + '</td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Tracking Link</td>' +

                                    '<td><a href="' + orderItems[i].tracking_link + '" style="font-size: 15px; color: lightseagreen !important; cursor: pointer;" target="_blank">CLICK HERE</a></td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">Est. Delivery Date&nbsp;&nbsp;</td>' +
                                    '<td style="color: black; font-size: 15px;">' + orderItems[i].display_est_delivery_date + '</td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Shipment Summary</td>' +

                                    '<td><a href="https://encr.co/customer_portal/shipment_summary_view/'+order_id+'" style="font-size: 15px; color: lightseagreen !important; cursor: pointer;" target="_blank">CLICK HERE</a></td>' +
                                    '</tr>' +

                                    '</table>' +
                                    '</div>'+
                                    '<div class="row" style="margin: .3%;">'+
                                    '<span style="margin-top: 3%;color: black;font-size: 15px;font-weight: 700;">Items in this shipment</span>'+
                                    '</div>';


                        var shippingItemContent = '';

                        if (orderItems[i].products) {
                            var tableStart ='<div class="row" style="margin: .3%;"><table style="width: 100%;margin-top: 2%;">';
                            var tableEnd ='</table></div>';
                            var tableRowData = '';
                            var Headingrow = '<thead class="table-bordered" style="background-color: grey; color: white; font-size: 14px; height: 45px;">' +
                                            '<tr>' +
                                            '<th>&nbsp;&nbsp;ITEM</th>' +
                                            '<th>&nbsp;&nbsp;SIZE</th>' +
                                            '<th class="text-right">ORDERED QTY&nbsp;&nbsp;</th>' +
                                            '<th class="text-right">SHIPPED QTY&nbsp;&nbsp;</th>' +
                                            '</tr>' +
                                            '</thead>';
                            var products = orderItems[i].products;
                            var totalCountTotal = 0;
                            var totalCountShipped = 0;

                            products.sort(function(a, b) {
                                var productA = a.order_items.product_details.product_name.toUpperCase();
                                var productB = b.order_items.product_details.product_name.toUpperCase();
                                if (productA < productB) {
                                    return -1;
                                }
                                if (productA > productB) {
                                    return 1;
                                }
                                return 0;
                            });

                            var productNameReminder = null;

                            for (var j = 0; j < products.length; j++) {
                                var fullOrderQty = 0;

                                if(products[j].order_item_detail_qtys){
                                    if(products[j].order_item_detail_qtys.blanks){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.blanks);
                                    }
                                    if(products[j].order_item_detail_qtys.qty){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.qty);
                                    }
                                }

                                totalCountTotal += fullOrderQty;

                                totalCountShipped += parseInt(products[j].shipped_qty);


                                if(productNameReminder !== products[j].order_items.product_details.product_name){

                                    var foundSubProduct = sub_products.find(function(subProduct) {
                                        return subProduct.sub_product_no == products[j].order_items.sub_product_no;
                                    });

                                    var name_for_display = '';

                                    if (!products[j].order_items.display_name) {
                                        name_for_display = foundSubProduct.product_name;
                                    } else {
                                        name_for_display = products[j].order_items.display_name;
                                    }

                                    var MainDatarow = '<tr style="height: 45px; background-color: #c7c7c7; color: black; font-size: 14px; border-bottom: 1px solid #e4e4e4;">' +
                                        '<td>&nbsp;&nbsp;' + name_for_display + '</td>' +
                                        '<td class="text-center">' + products[j].size_name + '</td>' +
                                        '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                        '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                        '</tr>';

                                    tableRowData = tableRowData + MainDatarow;

                                    productNameReminder = products[j].order_items.product_details.product_name;

                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                }else{

                                    var tableDatarow = '<tr style="color: black; font-size: 14px; height: 45px; background-color: #fcfcfc; border-bottom: 1px solid #e4e4e4;">' +
                                            '<td>&nbsp;</td>' +
                                            '<td class="text-center">' + products[j].size_name + '</td>' +
                                            '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                            '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                            '</tr>';


                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                tableRowData = tableRowData + tableDatarow;

                                }
                            }
                            var TotalCountRow = '<tr style="height: 45px; color: black; font-size: 14px; font-weight: 700; background-color: #e2e2e2;">' +
                                                '<td class="text-right">TOTAL</td>' +
                                                '<td></td>' +
                                                '<td class="text-right">' + totalCountTotal + '&nbsp;&nbsp;</td>' +
                                                '<td class="text-right">' + totalCountShipped + '&nbsp;&nbsp;</td>' +
                                                '</tr>';

                            shippingItemContent =tableStart + Headingrow + tableRowData + TotalCountRow + tableEnd;

                        }


                        shippingItems = shippingItemContent;
                        break;

                    }
                }

                var emailBody = '<div class="row">' +
                    '<div id="invoice_body" style="padding: 3%; background-color: white; padding-top: 5%;">' +
                    '<div class="row mb-2">' +
                    '<div class="col-lg-12" style="color: black; margin-top: 2%; margin-bottom: 1%; margin-left: 3px;">' +

                    '<span style="font-size: 17px">Hi '+contactPerson+',</span>' +
                    '</div>' +
                    '<div class="col-lg-12" style="margin-left: 3px;">' +
                    '<span style="color: black; font-size: 17px;">' +
                    'We are pleased to announce that your order  <a href="https://encr.co/customer_portal/order_view/'+order_id+'" style="font-size: 15px; color: lightseagreen !important;" target="_blank">(<b>' + order_id_formatted + '</b>)</a> for <b>'+organizationName+'</b> is on its way to you from our factory.<br><br>' +

                    'Please let us know how your items are once you receive them.' +
                    '</span>' +
                    '</div>' +
                    '</div>' +

                    detailUI +
                    shippingItems+
                    '<div class="row mb-2 mt-4" style="color:black;margin: .3%;margin-top:2%"><p style="text-align: left; max-width: 600px; margin: 0rem;">' +

                    'Thank you for your order!<br><br>' +
                    'Encore Team<br><br>' +
                    '<img style="max-width: 250px;" src="https://encr.co/public/images/signature.png" /><br>' +
                    '</p></div>' +
                    '</div>' +
                    '</div>';

                var emailBodyNew = '<div class="ml-2">'+
                    detailUI +
                    shippingItems+
                    '<div class="row mb-2 mt-4" style="color:black;margin: .3%;margin-top:2%"><p style="text-align: left; max-width: 600px; margin: 0rem;">' +

                    'Thank you for your order!<br><br>' +
                    'Encore Team<br><br>' +
                    '<img style="max-width: 250px;" src="https://encr.co/public/images/signature.png" /><br>' +
                    '</p></div>' +
                    '</div>' +
                    '</div>';


                if($('#mistaken_order_item_array').val() != ''){

                    console.log('worked 1');

                    $('#tempory_footer').remove();
                    $('#notification_body + .Editor-container .Editor-editor').append(emailBodyNew);

                }else{
                    console.log('worked 2');
                    $('#notification_body + .Editor-container .Editor-editor').html(emailBody);
                }

            },
            complete: function () {
                $(".se-pre-con").fadeOut('slow');
            }
        });
    };
    function displayMistakenNotification(modal_display){

        if(modal_display){
            $('#shipping_notification').modal('show');
        }
        var order_id = $('#notify_order_id').val();
        var mistaken_order_item_array = $('#mistaken_order_item_array').val();
        var order_id_formatted = ("000000" + order_id).slice(-6);

        console.log("mistaken function :"+mistaken_order_item_array);

        $.ajax({
            url: '{{ url("order_details/shipping_details") }}',
            type: "POST",
            dataType: 'json',
            data: {
                'order_id':order_id, 'order_item_array':mistaken_order_item_array, '_token':'{{csrf_token()}}'
            },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function(data) {
                var organizationName = data.order.organization_details.organization_name;
                var contactPerson = data.order.contact_details.first_name;
                var orderItems = data.orderItems;
                var orderEmail = data.order.email;
                var sub_products = data.sub_products;
                var destinationAddress = data.destination;

                var toEmail = data.to;
                $("#to_email").html('');
                var toEmailArr = [];
                for (var l = 0; l < toEmail.length; l++) {
                    if (toEmail[l] == orderEmail) {
                        var selectedText = 'selected';
                    } else {
                        var selectedText = '';
                    }
                    toEmailArr += '<option value="' + toEmail[l] + '" '+ selectedText +'>' + toEmail[l] + '</option>';
                }
                $("#to_email").append(toEmailArr);

                $("#subject_email").val('Tracking # - '+organizationName+' (Order #'+order_id_formatted+')');

                var ccEmail = data.cc;

                var uniqueCcEmailArr = [];
                for (let n = 0; n < ccEmail.length; n++) {
                    if (uniqueCcEmailArr.indexOf(ccEmail[n]) === -1 && ccEmail[n] !== '') {
                        uniqueCcEmailArr.push(ccEmail[n]);
                    }
                }

                var ccEmailArr = [];
                for (let m = 0; m < uniqueCcEmailArr.length; m++) {
                    if (m == (uniqueCcEmailArr.length - 1)) {
                        ccEmailArr += uniqueCcEmailArr[m];
                    } else {
                        ccEmailArr += uniqueCcEmailArr[m]+', ';
                    }
                }
                $('#cc_email').val(ccEmailArr);
                $('#cc_email').attr('data-cc_emails', uniqueCcEmailArr);

                console.log("Mistaken "+orderItems);

                if (orderItems) {
                    var shippingItems = '';
                    for (var i = 0; i < orderItems.length; i++) {

                        //new UI

                        var detailUI ='<div class="row mt-2" style="margin: .3%;">' +
                                    '<table>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Order Number</td>' +

                                    '<td><a href="https://encr.co/customer_portal/order_view/'+order_id+'" style="font-size: 15px; color: lightseagreen !important;" target="_blank">'+ order_id_formatted+'</a></td>' +

                                    '</tr>' +

                                    '<tr style="height: 35px;">' +
                                        '<td style="color: grey; font-size: 15px;">Destination</td>' +
                                        '<td style="color: black; font-size: 15px;">' + destinationAddress +'</td>' +

                                    '</tr>' +

                                    '<tr style="height: 35px;">' +
                                        '<td style="color: grey; font-size: 15px;">Logistic Carrier</td>' +
                                        '<td style="color: black; font-size: 15px;">' + orderItems[i].CourierService +'</td>' +

                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Tracking Link</td>' +

                                    '<td><a href="' + orderItems[i].tracking_link + '" style="font-size: 15px; color: lightseagreen !important; cursor: pointer;" target="_blank">CLICK HERE</a></td>' +

                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">Tracking #</td>' +
                                    '<td style="color: black; font-size: 15px;">' + orderItems[i].tracking_no + '</td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">Est. Delivery Date&nbsp;&nbsp;</td>' +
                                    '<td style="color: black; font-size: 15px;">' + orderItems[i].display_est_delivery_date + '</td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Shipment Summary</td>' +

                                    '<td><a href="https://encr.co/customer_portal/shipment_summary_view/'+order_id+'" style="font-size: 15px; color: lightseagreen !important; cursor: pointer;" target="_blank">CLICK HERE</a></td>' +
                                    '</tr>' +
                                    '</table>' +
                                    '</div>'+
                                    '<div class="row" style="margin: .3%;">'+
                                    '<span style="margin-top: 3%;color: black;font-size: 15px;font-weight: 700;">Items in this shipment</span>'+
                                    '</div>';


                        var shippingItemContent = '';

                        if (orderItems[i].products) {
                            var tableStart ='<div class="row" style="margin: .3%;"><table style="width: 100%;margin-top: 2%;">';
                            var tableEnd ='</table></div>';
                            var tableRowData = '';
                            var Headingrow = '<thead class="table-bordered" style="background-color: grey; color: white; font-size: 14px; height: 45px;">' +
                                            '<tr>' +
                                            '<th>&nbsp;&nbsp;ITEM</th>' +
                                            '<th>&nbsp;&nbsp;SIZE</th>' +
                                            '<th class="text-right">ORDERED QTY&nbsp;&nbsp;</th>' +
                                            '<th class="text-right">SHIPPED QTY&nbsp;&nbsp;</th>' +
                                            '</tr>' +
                                            '</thead>';
                            var products = orderItems[i].products;
                            var totalCountTotal = 0;
                            var totalCountShipped = 0;

                            products.sort(function(a, b) {
                                var productA = a.order_items.product_details.product_name.toUpperCase();
                                var productB = b.order_items.product_details.product_name.toUpperCase();
                                if (productA < productB) {
                                    return -1;
                                }
                                if (productA > productB) {
                                    return 1;
                                }
                                return 0;
                            });

                            var productNameReminder = null;

                            for (var j = 0; j < products.length; j++) {
                                var fullOrderQty = 0;

                                if(products[j].order_item_detail_qtys){
                                    if(products[j].order_item_detail_qtys.blanks){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.blanks);
                                    }
                                    if(products[j].order_item_detail_qtys.qty){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.qty);
                                    }
                                }

                                totalCountTotal += fullOrderQty;

                                totalCountShipped += parseInt(products[j].shipped_qty);


                                if(productNameReminder !== products[j].order_items.product_details.product_name){

                                    var foundSubProduct = sub_products.find(function(subProduct) {
                                        return subProduct.sub_product_no == products[j].order_items.sub_product_no;
                                    });

                                    var name_for_display = '';

                                    if (!products[j].order_items.display_name) {
                                        name_for_display = foundSubProduct.product_name;
                                    } else {
                                        name_for_display = products[j].order_items.display_name;
                                    }

                                    var MainDatarow = '<tr style="height: 45px; background-color: #c7c7c7; color: black; font-size: 14px; border-bottom: 1px solid #e4e4e4;">' +
                                        '<td>&nbsp;&nbsp;' + name_for_display + '</td>' +
                                        '<td class="text-center">' + products[j].size_name + '</td>' +
                                        '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                        '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                        '</tr>';

                                    tableRowData = tableRowData + MainDatarow;

                                    productNameReminder = products[j].order_items.product_details.product_name;

                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                }else{

                                    var tableDatarow = '<tr style="color: black; font-size: 14px; height: 45px; background-color: #fcfcfc; border-bottom: 1px solid #e4e4e4;">' +
                                            '<td>&nbsp;</td>' +
                                            '<td class="text-center">' + products[j].size_name + '</td>' +
                                            '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                            '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                            '</tr>';


                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                tableRowData = tableRowData + tableDatarow;

                                }
                            }
                            var TotalCountRow = '<tr style="height: 45px; color: black; font-size: 14px; font-weight: 700; background-color: #e2e2e2;">' +
                                                '<td class="text-right">TOTAL</td>' +
                                                '<td></td>' +
                                                '<td class="text-right">' + totalCountTotal + '&nbsp;&nbsp;</td>' +
                                                '<td class="text-right">' + totalCountShipped + '&nbsp;&nbsp;</td>' +
                                                '</tr>';

                            shippingItemContent =tableStart + Headingrow + tableRowData + TotalCountRow + tableEnd;

                        }


                        shippingItems = shippingItemContent;
                        break;

                    }
                }

                var emailBody = '<div class="row">' +
                    '<div id="invoice_body" style="padding: 3%; background-color: white; padding-top: 5%;">' +
                    '<div class="row mb-2">' +
                    '<div class="col-lg-12" style="color: black; margin-top: 2%; margin-bottom: 1%; margin-left: 3px;">' +

                    '<span style="font-size: 17px">Hi '+contactPerson+',</span>' +
                    '</div>' +
                    '<div class="col-lg-12" style="margin-left: 3px;">' +
                    '<span style="color: black; font-size: 17px;">' +
                    'We sincerely apologize for any confusion caused by our previous email. <br> Please disregard the previous message.<br>'+
                    'We are pleased to announce that your order for <b>'+organizationName+'</b> is now on its way to you from our factory. <br>Thank you for choosing us, and we appreciate your patience.<br>' +

                    'Please let us know how your items are once you receive them.' +
                    '</span>' +
                    '</div>' +
                    '</div>' +

                    detailUI +
                    shippingItems+
                    '<div class="row mb-2 mt-4" id="tempory_footer" style="color:black;margin: .3%;margin-top:2%"><p style="text-align: left; max-width: 600px; margin: 0rem;">' +

                    'Thank you for your order!<br><br>' +
                    'Encore Team<br><br>' +
                    '<img style="max-width: 250px;" src="https://encr.co/public/images/signature.png" /><br>' +
                    '</p></div>' +
                    '</div>' +
                    '</div>';


                $('#notification_body + .Editor-container .Editor-editor').html(emailBody);

            },
            complete: function () {
                $(".se-pre-con").fadeOut('slow');
            }
        });
    };
    function formatDateTime(dateStr) {
        if (!dateStr) return '';
        return new Intl.DateTimeFormat('en-US', {
            year: 'numeric',
            month: 'short',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        }).format(new Date(dateStr));
    }


    $('#shipment_summery').on('click', function(){
        $('#shipping_summery_modal').modal('show');
        var order_id = $('#notify_order_id').val();
        // var order_item_array = $('#order_item_array').val();

        $.ajax({
            url:'{{ url("order_details/shipping_summery") }}',
            type:"POST",
            dataType:'json',
            data: {
                'order_id':order_id, '_token':'{{csrf_token()}}'
            },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function(data) {
                var orderItems = data.orderItems;
                var sub_products = data.sub_products;


                console.log(orderItems);

                // var trackingNoArr = [];
                // var trackingNoDetails = [];
                // for (let k = 0; k < orderItems.length; k++) {
                //     if (orderItems[k].tracking_no) {
                //         var trackingNo = orderItems[k].tracking_no;

                //         if (orderItems[k].est_delivery_date) {
                //             var estShippingDate = orderItems[k].est_delivery_date;
                //             var estDate = new Date(estShippingDate);
                //             var etaDate = estDate.getDate();
                //             var etaMonth =  estDate.getMonth()+1;
                //             var etaYear = estDate.getFullYear().toString().substring(2);

                //             var etaShippingDate = etaMonth + '/' + + etaDate + '/' + etaYear;
                //         } else {
                //             var etaShippingDate = 'unavailable';
                //         }

                //         if(trackingNoArr.indexOf(trackingNo) === -1) {
                //             if (orderItems[k].tracking_link) {
                //                 var trackingLink = orderItems[k].tracking_link;
                //             } else {
                //                 var trackingLink = '#';
                //             }

                //             trackingNoArr.push(trackingNo);

                //             trackingNoDetails.push({
                //                 trackingNo: trackingNo,
                //                 trackingLink: trackingLink,
                //                 etaShippingDate: etaShippingDate
                //             });
                //         }
                //     }
                // }

                // if (trackingNoDetails) {
                //     var shippingItems = [];
                //     for (let j = 0; j < trackingNoDetails.length; j++) {

                //         var row = [];
                //         var productName = '';
                //         var sizeName = '';
                //         var orderQty = 0;
                //         var shippedQty = 0;

                //         var shippedItems = orderItems.filter(function (item) {
                //             return item.tracking_no == trackingNoDetails[j].trackingNo;
                //         });

                //         for (let i = 0; i < shippedItems.length; i++) {
                //             if (shippedItems[i].tracking_no == trackingNoDetails[j].trackingNo) {
                //                 if(i == 0){
                //                     sizeName = shippedItems[i].size_name;
                //                     productName = shippedItems[i].order_items.product_details.product_name;
                //                 }

                //                 if(sizeName == shippedItems[i].size_name && productName == shippedItems[i].order_items.product_details.product_name){
                //                     orderQty += parseInt(shippedItems[i].order_qty);
                //                     shippedQty += parseInt(shippedItems[i].shipped_qty);
                //                 } else {
                //                     row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+productName+'</p>';
                //                     row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+sizeName+' | Ordered Qty - '+orderQty+' | Shipped Qty - '+shippedQty+'</p>';

                //                     sizeName = shippedItems[i].size_name;
                //                     productName = shippedItems[i].order_items.product_details.product_name;

                //                     if(shippedItems[i].order_qty) {
                //                         orderQty = parseInt(shippedItems[i].order_qty);
                //                     } else {
                //                         orderQty = 0;
                //                     }

                //                     if(shippedItems[i].shipped_qty) {
                //                         shippedQty = parseInt(shippedItems[i].shipped_qty);
                //                     } else {
                //                         shippedQty = 0;
                //                     }

                //                 }

                //                 if(i == shippedItems.length-1){
                //                     row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+productName+'</p>';
                //                     row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+sizeName+' | Ordered Qty - '+orderQty+' | Shipped Qty - '+shippedQty+'</p>';
                //                 }

                //             }
                //         }

                //         if (trackingNoDetails[j].etaShippingDate == 'unavailable') {
                //             var eta = '';
                //         } else {
                //             var eta = '<p style="text-align: left; max-width: 600px; margin: 0rem;"> ETA '+trackingNoDetails[j].etaShippingDate+'</p>';
                //         }

                //         var trackingLink = '<p style="text-align: left; max-width: 600px; margin: 0rem;">Tracking Link - <a target="_blank" href="'+trackingNoDetails[j].trackingLink+'">Click Here</a></p>';
                //         var trackingNo = '<p style="text-align: left; max-width: 600px; margin: 0rem;">Tracking #: <a target="_blank" href="'+trackingNoDetails[j].trackingLink+'">'+trackingNoDetails[j].trackingNo+'</a></p>';
                //         // var shippingItemsTitle = '<p style="text-align: left; max-width: 600px; margin: 0rem;"><b>Items in this shipment: </b></p>';

                //         // shippingItems += trackingLink + trackingNo + eta + shippingItemsTitle + row + '<br>';
                //         shippingItems += trackingLink + trackingNo + eta + row + '<br>';
                //     }
                // }

                // <div class="row">
                //             <i class="fa fa-ship" aria-hidden="true" style="background-color: lightseagreen;border-radius: 50%;padding: 1%;color:white"></i><span style="color: black;font-size: 20px;font-weight: 600;">&nbsp;Shipment 1</span>
                //         </div>
                //         <div class="row mt-2">
                //             <table>
                //                 <tr style="height: 35px;">
                //                     <td style="color: grey;font-size: 15px;"> Tracking Link</td>
                //                     <td style="font-size: 15px;color: lightseagreen;cursor:pointer" onclick="clickhereFunc()">CLICK HERE</td>
                //                 </tr>
                //                 <tr style="height: 35px;">
                //                     <td style="color: grey;font-size: 15px;">Tracking ID</td>
                //                     <td style="color: black;font-size: 15px;">Test 1 - 123456</td>
                //                 </tr>
                //                 <tr style="height: 35px;">
                //                     <td style="color: grey;font-size: 15px;">EST. Shipping Date&nbsp;&nbsp;</td>
                //                     <td style="color: black;font-size: 15px;">11 Aug 2023</td>
                //                 </tr>
                //             </table>
                //         </div>
                //         <div class="row">
                //             <span style="margin-top: 3%;color: black;font-size: 15px;font-weight: 700;">ITEM LIST</span>
                //         </div>
                //         <div class="row">

                //             <table style="width: 100%;margin-top: 2%;">
                //                 <thead class="table-bordered" style="background-color: grey;color: white;font-size: 14px;height: 45px;">
                //                     <th>&nbsp;&nbsp;ITEM</th>
                //                     <th>&nbsp;&nbsp;SIZE</th>
                //                     <th class="text-right">ORDERED QTY&nbsp;&nbsp;</th>
                //                     <th class="text-right">SHIPPED QTY&nbsp;&nbsp;</th>
                //                 </thead>

                //                     <tr style="height: 45px;background-color: #c7c7c7;color: black;font-size: 14px">
                //                         <td>&nbsp;&nbsp;Men's Pro Lacrosse Shooter Shirt</td>
                //                         <td class="text-center">Adult Medium</td>
                //                         <td class="text-right">10&nbsp;&nbsp;</td>
                //                         <td class="text-right">10&nbsp;&nbsp;</td>
                //                     </tr>

                //                     <tr style="color: black;font-size: 14px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                //                         <td></td>
                //                         <td class="text-center">Adult Large</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                     </tr>
                //                     <tr style="color: black;font-size: 14px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                //                         <td></td>
                //                         <td class="text-center">Adult Large</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                     </tr>
                //                     <tr style="color: black;font-size: 14px;height: 45px;background-color: #fcfcfc;    border-bottom: 1px solid #e4e4e4;">
                //                         <td></td>
                //                         <td>&nbsp;&nbsp;Adult Large</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                         <td class="text-right">5&nbsp;&nbsp;</td>
                //                     </tr>
                //                     <tr style="height: 45px;color: black;font-size: 14px;font-weight: 700;background-color: #e2e2e2;">
                //                         <td class="text-right">TOTAL</td>
                //                         <td></td>
                //                         <td class="text-right">15&nbsp;&nbsp;</td>
                //                         <td class="text-right">15&nbsp;&nbsp;</td>
                //                     </tr>
                //         </table>
                //     </div>

                if (orderItems) {
                    var shippingItems = '';
                    for (var i = 0; i < orderItems.length; i++) {

                        //new UI

                        var receivedRow = '';

                        if (orderItems[i].customer_received) {
                            receivedRow =
                                '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">Status</td>' +
                                    '<td>' +
                                        '<span style="background-color: #e6f7f1; color: #198754; ' +
                                        'padding: 5px 10px; border-radius: 20px; font-size: 13px; font-weight: 600;">' +
                                        '✔ Received on ' + formatDateTime(orderItems[i].customer_received) +
                                        '</span>' +
                                    '</td>' +
                                '</tr>';
                        }

                        var detailUI = '<div class="row" style="margin: .4%;">' +
                                    '<i class="fa fa-ship" aria-hidden="true" style="background-color: lightseagreen; border-radius: 50%; padding: 1%; color: white;"></i>' +
                                    '<span style="color: black; font-size: 20px; font-weight: 600;">&nbsp;Shipment '+ (i + 1) +'</span>' +
                                    '</div>' +
                                    '<div class="row mt-4" style="margin: .4%;">' +
                                    '<table>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">Tracking ID</td>' +
                                    '<td style="color: black; font-size: 15px;">' + orderItems[i].tracking_no + '</td>' +
                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;"> Tracking Link</td>' +
                                    '<td><a href="' + orderItems[i].tracking_link + '" style="font-size: 15px; color: lightseagreen !important; cursor: pointer;" target="_blank">CLICK HERE</a></td>' +

                                    '</tr>' +
                                    '<tr style="height: 35px;">' +
                                    '<td style="color: grey; font-size: 15px;">EST. Shipping Date&nbsp;&nbsp;</td>' +
                                    '<td style="color: black; font-size: 15px;">' + orderItems[i].display_est_delivery_date + '</td>' +
                                    '</tr>' +
                                    receivedRow +
                                    '</table>' +
                                    '</div>'+

                                    '<div class="row" style="margin: .4%;">'+

                                    '<span style="margin-top: 3%;color: black;font-size: 15px;font-weight: 700;">ITEM LIST</span>'+
                                    '</div>';


                        var shippingItemContent = '';

                        if (orderItems[i].products) {

                            var tableStart ='<div class="row" style="margin: .4%;"><table style="width: 100%;margin-top: 2%;">';

                            var tableEnd ='</table></div>';
                            var tableRowData = '';
                            var Headingrow = '<thead class="table-bordered" style="background-color: grey; color: white; font-size: 14px; height: 45px;">' +
                                            '<tr>' +
                                            '<th>&nbsp;&nbsp;ITEM</th>' +
                                            '<th>&nbsp;&nbsp;SIZE</th>' +
                                            '<th class="text-right">ORDERED QTY&nbsp;&nbsp;</th>' +
                                            '<th class="text-right">SHIPPED QTY&nbsp;&nbsp;</th>' +
                                            '</tr>' +
                                            '</thead>';
                            var products = orderItems[i].products;
                            var totalCountTotal = 0;
                            var totalCountShipped = 0;

                            products.sort(function(a, b) {
                                var productA = a.order_items.product_details.product_name.toUpperCase();
                                var productB = b.order_items.product_details.product_name.toUpperCase();
                                if (productA < productB) {
                                    return -1;
                                }
                                if (productA > productB) {
                                    return 1;
                                }
                                return 0;
                            });

                            var productNameReminder = null;

                            for (var j = 0; j < products.length; j++) {
                                var fullOrderQty = 0;

                                if(products[j].order_item_detail_qtys){
                                    if(products[j].order_item_detail_qtys.blanks){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.blanks);
                                    }
                                    if(products[j].order_item_detail_qtys.qty){
                                        fullOrderQty += parseInt(products[j].order_item_detail_qtys.qty);
                                    }
                                }

                                totalCountTotal += fullOrderQty;

                                totalCountShipped += parseInt(products[j].shipped_qty);


                                if(productNameReminder !== products[j].order_items.product_details.product_name){

                                    var foundSubProduct = sub_products.find(function(subProduct) {
                                        return subProduct.sub_product_no == products[j].order_items.sub_product_no;
                                    });

                                    var name_for_display = '';

                                    if (!products[j].order_items.display_name) {
                                        name_for_display = foundSubProduct.product_name;
                                    } else {
                                        name_for_display = products[j].order_items.display_name;
                                    }

                                    var MainDatarow = '<tr style="height: 45px; background-color: #c7c7c7; color: black; font-size: 14px; border-bottom: 1px solid #e4e4e4;">' +
                                        '<td>&nbsp;&nbsp;' + name_for_display + '</td>' +
                                        '<td class="text-center">' + products[j].size_name + '</td>' +
                                        '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                        '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                        '</tr>';

                                    tableRowData = tableRowData + MainDatarow;

                                    productNameReminder = products[j].order_items.product_details.product_name;

                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                }else{

                                    var tableDatarow = '<tr style="color: black; font-size: 14px; height: 45px; background-color: #fcfcfc; border-bottom: 1px solid #e4e4e4;">' +
                                            '<td>&nbsp;</td>' +
                                            '<td class="text-center">' + products[j].size_name + '</td>' +
                                            '<td class="text-right">' + fullOrderQty + '&nbsp;&nbsp;</td>' +
                                            '<td class="text-right">' + products[j].shipped_qty + '&nbsp;&nbsp;</td>' +
                                            '</tr>';


                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem;">'+products[j].order_items.product_details.product_name+'</p>';
                                //row += '<p style="text-align: left; max-width: 600px; margin: 0rem; padding-bottom: 10px;">Size - '+products[j].size_name+' | Ordered Qty - '+fullOrderQty+' | Shipped Qty - '+products[j].shipped_qty+'</p>';

                                tableRowData = tableRowData + tableDatarow;

                                }
                            }
                            var TotalCountRow = '<tr style="height: 45px; color: black; font-size: 14px; font-weight: 700; background-color: #e2e2e2;">' +
                                                '<td class="text-right">TOTAL</td>' +
                                                '<td></td>' +
                                                '<td class="text-right">' + totalCountTotal + '&nbsp;&nbsp;</td>' +
                                                '<td class="text-right">' + totalCountShipped + '&nbsp;&nbsp;</td>' +
                                                '</tr>';

                            shippingItemContent =tableStart + Headingrow + tableRowData + TotalCountRow + tableEnd;

                        }


                        shippingItems += detailUI + shippingItemContent + '<div class="row mt-5 mb-3" style="width:104%; border-bottom:1px solid #dbdbdb"></div>';

                    }
                }

                $('#summery_body').html(shippingItems);
            },
            complete: function () {
                $(".se-pre-con").fadeOut('slow');
            }
        });
    });

    $('.close').on('click', function() {
        $('.modal').modal('hide');
    });

    $('#showDrafts').on('click', function(){
        displayDraftNotification();
    });

    function displayDraftNotification(){
        var order_id = $('#notify_order_id').val();
        $.ajax({
            url: '{{ url("order_details/drafted_shipping_details") }}/'+order_id,
            type: "GET",
            dataType: 'json',
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function(data) {
                if (data != null) {
                    $('#shipping_notification').modal('show');
                    $("#to_email").html('');
                    if(data.send_to != null){
                        var sendToArray = JSON.parse(data.send_to);
                        for (let i = 0; i < sendToArray.length; i++) {
                            $("#to_email").append("<option value=" + sendToArray[i] + " selected>" + sendToArray[i] + "</option>");
                        }
                    }
                    if(data.copy_to != null){
                        var copyTo = JSON.parse(data.copy_to);
                        var copyToArray = copyTo.split(',');

                        var ccEmailArr = [];
                        for (let m = 0; m < copyToArray.length; m++) {
                            if (m == (copyToArray.length - 1)) {
                                ccEmailArr += copyToArray[m];
                            } else {
                                ccEmailArr += copyToArray[m]+', ';
                            }
                        }
                        $('#cc_email').val(ccEmailArr);
                        $('#cc_email').attr('data-cc_emails', copyToArray);
                    }

                    if(data.items != null){
                        var items = JSON.parse(data.items);
                        var itemArray = items.split(',');
                        $('#order_item_array').val(itemArray);
                    }

                    $("#subject_email").val(data.subject);
                    $('#notification_body + .Editor-container .Editor-editor').html(data.message);
                } else {
                    Swal.fire(
                        'Error!',
                        'Please select an item!',
                        'warning'
                    );
                }
            },
            complete: function () {
                $(".se-pre-con").fadeOut('slow');
            }
        });
    }

    $("#sendNotification").click(function(){

        update_resent();

        var orderID = $("#notify_order_id").val();
        var notifyBody = $('#notification_body + .Editor-container .Editor-editor').html();
        var cc_emails = $('#cc_email').data('cc_emails');
        var to_emails = $('#to_email').val();
        var subject_email = $('#subject_email').val();
        var order_item_array = $('#order_item_array').val();

        $.ajax({
            url: "{{ url('order/shippingnotification')}}",
            type: "post",
            data:{ 'orderID': orderID, 'notifyBody': notifyBody, 'to_emails': to_emails, 'cc_emails': cc_emails, 'subject_email':subject_email, 'order_item_array':order_item_array,  "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {
                if(response == "Mail Sent Successfully") {
                    Swal.fire({
                        title: "Done!",
                        text: "Shipping Notification Email Sent Successfully!",
                        type: "success",
                        buttons: true,
                        dangerMode: true,
                        showCancelButton: false,
                        confirmButtonColor: '#2dce89',
                        closeOnConfirm: false,
                        allowOutsideClick: false

                    }).then(function(isConfirm) {
                        window.location.reload(true);
                    });

                } else {
                    Swal.fire(
                        'Error!',
                        'Something Went Wrong!',
                        'warning'
                    )
                }
            },
            complete: function () {
                $('#shipping_notification').modal('hide');
                $('#notification_body + .Editor-container .Editor-editor').html('');
                $(".se-pre-con").fadeOut('slow');
            }
        });
    });

    $("#saveToDraft").click(function(){
        var orderID = $("#notify_order_id").val();
        var notifyBody = $('#notification_body + .Editor-container .Editor-editor').html();
        var cc_emails = $('#cc_email').data('cc_emails');
        var to_emails = $('#to_email').val();
        var subject_email = $('#subject_email').val();
        var order_item_array = $('#order_item_array').val();

        $.ajax({
            url: "{{ url('order/shippingnotification_saveDraft')}}",
            type: "post",
            data:{ 'orderID': orderID, 'notifyBody': notifyBody, 'to_emails': to_emails, 'cc_emails': cc_emails, 'subject_email':subject_email, 'order_item_array':order_item_array,  "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {
                if(response == "Mail Drafted Successfully") {
                    Swal.fire({
                        title: "Done!",
                        text: "Shipping Notification Email Saved To Draft Successfully!",
                        type: "success",
                        buttons: true,
                        dangerMode: true,
                        showCancelButton: false,
                        confirmButtonColor: '#2dce89',
                        closeOnConfirm: false,
                        allowOutsideClick: false

                    });
                } else {
                    Swal.fire(
                        'Error!',
                        'Something Went Wrong!',
                        'warning'
                    )
                }
            },
            complete: function () {
                $('#shipping_notification').modal('hide');
                $('#notification_body + .Editor-container .Editor-editor').html('');
                $('#showDrafts').show(500);
                $(".se-pre-con").fadeOut('slow');
            }
        });
    });

    // function addTrackingNo(itemNo) {
    //     var itemVal = $(itemNo).val();
    //     $('.chkItem:checkbox:checked').each(function () {
    //         var itemNo = $(this).attr("data-itemNumber");
    //        document.getElementById("txtTrackNo"+itemNo).value = itemVal;
    //     });
    // }

    // function addTrackingLink(itemNo) {
    //     var itemVal = $(itemNo).val();
    //     $('.chkItem:checkbox:checked').each(function () {
    //         var itemNo = $(this).attr("data-itemNumber");
    //        document.getElementById("txtTrackLink"+itemNo).value = itemVal;
    //     });
    // }
    $("#updateShippingOrder").click(function(){
        $('#shipping_frm').submit();
    });


    // $("#updateShippingOrder").click(function(){
    $("#shipping_frm").on('submit',function(e){
        e.preventDefault();
        updateShippingOrderDetail([]);
    });


    function updateShippingOrderDetail(shipDetailIdArr, saveType = 'save'){

        var formData = $("#shipping_frm").serializeArray();
        var orderID = $("#notify_order_id").val();

        var shipDetailIds = JSON.stringify(shipDetailIdArr);
        console.log(shipDetailIds);

        // add checked items to formData
        formData.push({'name':'selected_ship_ids', 'value':shipDetailIds});
        formData.push({'name':'save_type', 'value':saveType});

        $.ajax({
            url: "{{ url('order/shippingupdate')}}",
            type: "post",
            dataType:'json',
            data: formData,
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {
                console.log(response);
                $(".se-pre-con").fadeOut('slow');
                if(response[1] == "Shipping Details Updated") {
                    // Swal.fire(
                    //     'Done!',
                    //     'Shipping Details Updated!',
                    //     'success'
                    // )
                } else {
                    Swal.fire(
                        'Error!',
                        'Something Went Wrong!',
                        'warning'
                    )
                }

                if(response[0] == 'yes'){
                    $(".se-pre-con").fadeIn();
                    location.reload();
                }
            },
            complete: function () {
                shippingInputFilled = [];
            }
        });
    }

    $("#updateShippingOrderToNotify").click(function(){
        var checkBoxes = $('.chkItemChild:checkbox:checked');

        // get checked items
        var shipDetailIdArr = [];
        if(checkBoxes.length > 0){
            checkBoxes.each(function() {
                shipDetailIdArr.push($(this).val());
            });
        }

        var orderItemArr = [];
        // var orderNoShipItemArr = [];
        // var orderNoTrackinNoArr = [];
        // var orderNoTrackinLinkArr = [];

        $.each(checkBoxes, function(index, value){

        var tr_next = $(this).closest('tr');
            var orderItem = $(this).val();
            orderItemArr.push(orderItem);
            // if ($(this).closest('tr').find('.shipping-qty').val() == '' || $(this).closest('tr').find('.shipping-qty').val() == 0) {
            //     orderNoShipItemArr.push($(this));
            // }
            // if ($(this).closest('tr').find('.txtTrackingNo').val() == '') {
            //     orderNoTrackinNoArr.push($(this));
            // }
            // if ($(this).closest('tr').find('.txtTrackingLink').val() == '') {
            //     orderNoTrackinLinkArr.push($(this));
            // }

        });

        if (orderItemArr.length === 0) {
            Swal.fire(
                'Error!',
                'Please select an item!',
                'warning'
            )
        } else {
            // if(orderNoShipItemArr.length > 0){
            //     Swal.fire(
            //         'Error!',
            //         'Please Enter Shipped Quantity!',
            //         'warning'
            //     );
            //     for(i=0; i < orderNoShipItemArr.length; i++){
            //         orderNoShipItemArr[i].closest('tr').find('.shipping-qty').addClass('empty-notice');
            //     };
            // }
            // else if(orderNoTrackinNoArr.length > 0){
            //     Swal.fire(
            //         'Error!',
            //         'Please Enter Tracking Number!',
            //         'warning'
            //     );
            //     for(i=0; i < orderNoTrackinNoArr.length; i++){
            //         orderNoTrackinNoArr[i].closest('tr').find('.txtTrackingNo').addClass('empty-notice');
            //     };
            // }
            // else if(orderNoTrackinLinkArr.length > 0){
            //     Swal.fire(
            //         'Error!',
            //         'Please Enter Tracking Link!',
            //         'warning'
            //     );
            //     for(i=0; i < orderNoTrackinLinkArr.length; i++){
            //         orderNoTrackinLinkArr[i].closest('tr').find('.txtTrackingLink').addClass('empty-notice');
            //     };
            // }
            // else {
                updateShippingOrderDetail(shipDetailIdArr, 'notify_save');
            // }
        }

    });

    $('#change_cc').on('click', function(){
        $('#usergroup_members_modal').modal('show');
    });

    $('body').on('click', function(){
        var dropOn = $('body ul.dropdown-menu.on');
        if(dropOn.length > 0){
            dropOn.removeClass('on');
        }
    });

//     #notify_status_select.select2 {
//     /* Remove styles applied by the select2 class */
//     all: initial;
//   }



  </script>

  <script>
    //remake order scripts Developer - Heshan Namal

    function addToRemake(shipping_order_details_id){
        console.log(shipping_order_details_id);
        Swal.fire({
        title: "Are you sure?",
        text: "This item will be added to remake list!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes"
        }).then((result) => {

            if (result.value) {

                $.ajax({
                    url: "{{ url('order/add_to_remake_list')}}",
                    type: "post",
                    data:{ 'shipping_order_details_id': shipping_order_details_id,  "_token": "{{ csrf_token() }}" },
                    beforeSend: function () {
                        $(".se-pre-con").fadeIn('slow');
                    },
                    success: function (response) {
                        console.log(response);
                        if(response) {
                            var element = document.getElementById('remake_item_'+shipping_order_details_id);

                            // Check if the element with the given ID was found
                            if (element) {
                                // Update the inner text of the element
                                element.innerText = 'RE-MAKE';
                                element.style.backgroundColor = '#b536f5';
                            } else {
                                console.error("No element found with the ID: " + elementId);
                            }
                            Swal.fire({
                                title: "Done!",
                                text: "Order item added to remake list Successfully!",
                                type: "success",
                                buttons: true,
                                dangerMode: true,
                                showCancelButton: false,
                                confirmButtonColor: '#2dce89',
                                closeOnConfirm: false,
                                allowOutsideClick: false

                            });
                        } else {
                            Swal.fire(
                                'Error!',
                                'Something Went Wrong1! shipping order details not updated yet',
                                'warning'
                            )
                        }
                    },
                    complete: function () {

                        $(".se-pre-con").fadeOut('slow');
                        Cal_remake_list();

                    }
                });
            }
        });

    }
    $(document).ready(function () {
        $('.remake_item_modal_btn').click(function(){
            var order_id = $('#notify_order_id').val();
            $.ajax({
                url: '{{ url("order/view_remake_list") }}/'+order_id,
                type: "GET",
                dataType: 'json',
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function(data) {
                    console.log(data);
                    var tableHTML = '<table class="table table-responsive remakelisttable"><thead><tr><th class="text-center">#</th><th>Item Name</th><th>Player Number</th><th>Size</th><th>Qty</th><th class="text-center" style="width: 100%;">Reason</th><th class="text-right remake_datepicker">Est Delivery Date</th><th class="text-right remake_datepicker">Ex Factory Date</th><th class="text-right">Actions</th></tr></thead><tbody>';

                        for (var i = 0; i < data.length; i++) {
                            var status = data[i]['status'];
                            console.log(status);
                            var opacityStyle = (status == 0) ? 'opacity: 0.5;' : '';
                            var disabledAttribute = (status == 0) ? 'disabled' : '';
                            tableHTML += '<tr id="'+data[i]['id']+'" style="'+opacityStyle+'"">';
                            tableHTML += '<td class="text-center">'+(i+1)+'</td>';
                            tableHTML += '<td>'+data[i]['product_name']+'</td>';
                            tableHTML += '<td>' + (data[i]['player_nunmber'] !== null ? data[i]['player_nunmber'] : 'no') + '</td>';
                            tableHTML += '<td>'+data[i]['size_name']+'</td>';
                            tableHTML += '<td class="text-center"><input '+disabledAttribute+' class="form-control" style="width:35px" onchange="updateRemakeorderQty(this)" type="number" value="'+data[i]['qty']+'"></td>';
                            tableHTML += '<td class="text-right"><select '+disabledAttribute+' class="form-control select2_remake" onchange="updateRemakeorderReason(this)">';

                            // Conditionally add the selected option
                            if (data[i]['reason'] !== null) {
                                tableHTML += '<option selected="selected">'+data[i]['reason']+'</option>';
                            }

                            tableHTML += '</select></td>';
                            tableHTML += '<td class="text-right"><input '+disabledAttribute+' class="form-control datepicker estDelivarydate datepickerremake" onchange="updateRemakeorderDate(this)" id="datepicker_'+data[i]['id']+'" placeholder="Select date" type="text" value="'+data[i]['est_delivery_date']+'"></td>';
                            tableHTML += '<td class="text-right"><input '+disabledAttribute+' class="form-control exFactoryDate datepicker datepickerremake" onchange="updateExFactoryDate(this)" id="exFactoryDate_'+data[i]['id']+'" placeholder="Select date" type="text" value="'+data[i]['ex_factory_date']+'"></td>';
                            tableHTML += '<td class="td-actions text-right"><button '+disabledAttribute+' type="button" class="btn btn-danger btn-icon btn-sm btn-simple" onclick="remove_remake_item(this)"><i class="ni ni-fat-remove pt-1"></i></button></td>';
                            tableHTML += '</tr>';
                        }

                tableHTML += '</tbody></table>';
                $("#remake_item_modal .modal-body").html(tableHTML);
                $(document).ready(function () {
                    $(".select2_remake").select2({
                    tags: true,
                    dropdownParent: $('#remake_item_modal'),
                });

                    // Example array of options to add
                    var optionsArray = [
                        { id: 'Size need to be change', text: 'Size need to be change' },
                        { id: 'Item damaged', text: 'Item damaged' },
                        { id: 'item not sent', text: 'item not sent' },
                        { id: 'Color change required', text: 'Color change required' },
                        { id: 'Incorrect fabric', text: 'Incorrect fabric' },
                    ];

                    // Function to add options to Select2
                    function addOptionsToSelect2(optionsArray) {
                        // Loop through the array and add each option
                        for (var i = 0; i < optionsArray.length; i++) {
                            var option = optionsArray[i];
                            var newOption = new Option(option.text, option.id, false, false);
                            $('.select2_remake').append(newOption).trigger('change');
                        }
                    }

                    // Add options to Select2
                    addOptionsToSelect2(optionsArray);
                    $(function() {
                        $( ".datepickerremake" ).datepicker({
                            format: 'yyyy-mm-dd', // Format to match MySQL date format
                            autoclose: true
                        });
                    });
                });
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                    $('#remake_item_modal').modal('show');
                }
            });

        });

    });

    function Cal_remake_list(){
        var orderID = $("#notify_order_id").val();
        console.log(orderID);
        $.ajax({
            url: '{{ url("order/count_remake_items")}}/'+orderID,
            type: "GET",
            dataType: 'json',
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (data) {
                console.log(data);
                $('.remakecount').text(data);
            },
            complete: function () {

                $(".se-pre-con").fadeOut('slow');
            }
        });
}



</script>
<script>
    // Initialize Select2


    function updateRemakeorderQty(input) {
        var trId = $(input).closest('tr').attr('id');
        var qty = parseFloat(input.value);
        console.log("trId:", trId);
        $.ajax({
            url: "{{ url('order/remake/update/order_qty')}}",
            type: "post",
            data:{  'id': trId,
                    'qty' : qty,
                    "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {

            },
            complete: function () {

                $(".se-pre-con").fadeOut('slow');


            }
        });
    }
    function updateRemakeorderDate(input) {
        var trId = $(input).closest('tr').attr('id');
        var date = $.datepicker.formatDate('yy-mm-dd', $.datepicker.parseDate('mm/dd/yy', input.value));
        $.ajax({
            url: "{{ url('order/remake/update/order_est_delivery_date')}}",
            type: "post",
            data:{  'id': trId,
                    'est_delivery_date' : date,
                    "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {

            },
            complete: function () {

                $(".se-pre-con").fadeOut('slow');


            }
        });
    }
    function updateExFactoryDate(input) {
        var trId = $(input).closest('tr').attr('id');
        var date = $.datepicker.formatDate('yy-mm-dd', $.datepicker.parseDate('mm/dd/yy', input.value));
        $.ajax({
            url: "{{ url('order/remake/update/order_ex_factory_date')}}",
            type: "post",
            data:{  'id': trId,
                    'ex_factory_date' : date,
                    "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {

            },
            complete: function () {

                $(".se-pre-con").fadeOut('slow');


            }
        });
    }
    function updateRemakeorderReason(input) {
        var trId = $(input).closest('tr').attr('id');
        var reason = input.value;
        $.ajax({
            url: "{{ url('order/remake/update/order_reason')}}",
            type: "post",
            data:{  'id': trId,
                    'reason' : reason,
                    "_token": "{{ csrf_token() }}" },
            beforeSend: function () {
                $(".se-pre-con").fadeIn('slow');
            },
            success: function (response) {

            },
            complete: function () {

                $(".se-pre-con").fadeOut('slow');


            }
        });
    }
    function remove_remake_item(input) {
        var trId = $(input).closest('tr').attr('id');
        Swal.fire({
        title: "Are you sure?",
        text: "This item will be remove from remake list !",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes"
        }).then((result) => {
            console.log(result.value);
            if (result.value) {
                $.ajax({
                    url: '{{ url("order/remove_remake_items")}}/'+trId,
                    type: "GET",
                    dataType: 'json',
                    beforeSend: function () {
                        $(".se-pre-con").fadeIn('slow');
                    },
                    success: function (data) {
                       if(data){
                            Swal.fire({
                                title: "Done!",
                                text: "Remake item removed Successfully!",
                                type: "success",
                                buttons: true,
                                dangerMode: true,
                                showCancelButton: false,
                                confirmButtonColor: '#2dce89',
                                closeOnConfirm: false,
                                allowOutsideClick: false

                            });
                       }

                    },
                    complete: function () {

                        $(".se-pre-con").fadeOut('slow');
                        $('.remake_item_modal_btn').click();
                    }
                });

            }
        });
    }
    function remake_items() {
        var orderID = $("#notify_order_id").val();
        var allDatesSet = true; // Flag to track if all dates are set

        $('.remakelisttable tbody tr').each(function() {
            var exFactoryDateInput = $(this).find('.exFactoryDate'); // Find the ex_factory_date input field in the current row
            var estDeliveryDateInput = $(this).find('.estDelivarydate'); // Find the est_delivery_date input field in the current row

            if (exFactoryDateInput.length > 0 && estDeliveryDateInput.length > 0) { // Check if both fields exist in the row
                var exFactoryDateValue = exFactoryDateInput.val(); // Get the value of ex_factory_date input field
                var estDeliveryDateValue = estDeliveryDateInput.val(); // Get the value of est_delivery_date input field

                if (exFactoryDateValue === "" || estDeliveryDateValue === "") {
                    // If either ex_factory_date or est_delivery_date is not set for this row
                    allDatesSet = false; // Set the flag to false
                    console.log("Ex-factory date or estimated delivery date is not set for a row.");
                    // Optionally, you can show an alert or highlight the row to notify the user
                }
            }
        });

        // Proceed with the AJAX request only if all dates are set
        if (allDatesSet) {
            $.ajax({
                url: "{{ url('order/remake_items')}}",
                type: "post",
                data:{  'order_id': orderID,
                        "_token": "{{ csrf_token() }}" },
                beforeSend: function () {
                    $(".se-pre-con").fadeIn('slow');
                },
                success: function (response) {
                    console.log(response);
                },
                complete: function () {
                    $(".se-pre-con").fadeOut('slow');
                    // Reload the current page
                    window.location.reload();
                }
            });
        } else {
            // If any date is not set, display an alert or take appropriate action
            alert("Please ensure both ex-factory date and estimated delivery date are set for all rows.");
        }
    }

</script>

@if(auth()->user()->hasRole(['PBS Factory', 'DWC Factory', 'BII Factory', 'UET Factory', 'ZYS Factory', 'Test Factory']) && !request()->get('flt') == 'all')
    <script>
        $(document).ready(function() {
            $('#shipment_status').val('Data Pending').trigger('change');
            // showDataPending();
        });
    </script>
@elseif(auth()->user()->hasRole(['Sales']) && !request()->get('flt') == 'all')
    <script>
        $(document).ready(function() {
            // $('#shipment_status').val('Data Added').trigger('change');
            // showDataAdded();
        });
    </script>
@endif
