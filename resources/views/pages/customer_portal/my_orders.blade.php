@extends('pages.customer_portal.layouts.sidebar', ['sub_active' => 'orders'])

@section('sub-sidebar-content')

    <style>
        .btn{
            --bs-btn-padding-x: 0.45rem;
            --bs-btn-padding-y: 0.075rem;
            margin: 4px;
        }
        /* MOBILE STYLING */
@media (max-width: 768px) {
    /* Stack table elements */
    #shipmentModalBody table,
    #shipmentModalBody thead,
    #shipmentModalBody tbody,
    #shipmentModalBody tfoot,
    #shipmentModalBody tr,
    #shipmentModalBody td {
        display: block;
        width: 100%;
    }

    #shipmentModalBody thead {
        display: none; /* Hide headers on mobile */
    }

    #shipmentModalBody tr {
        border-bottom: 2px solid #dee2e6;
        padding-bottom: 10px;
        margin-bottom: 10px;
    }

    /* Standard cell layout: Label on left, Value on right */
    #shipmentModalBody td {
        text-align: right;
        padding-left: 50% !important;
        position: relative;
        border: none !important;
    }

    #shipmentModalBody td::before {
        content: attr(data-label);
        position: absolute;
        left: 10px;
        width: 45%;
        text-align: left;
        font-weight: 700;
        color: #666;
    }

    /* FIX: FULL WIDTH TOTAL ROW */
    #shipmentModalBody tfoot tr.total-row td.desktop-td {
        display: none !important;
    }

    #shipmentModalBody tfoot tr.total-row td.mobile-td {
        display: block !important;
        width: 100% !important;
        padding-left: 0 !important; /* Remove the 50% gap */
        text-align: center !important; /* Center the text */
        background-color: #f8f9fa;
        border-top: 1px solid #dee2e6 !important;
        padding: 15px 0 !important;
    }

    /* Ensure no label appears before the Total text */
    #shipmentModalBody tfoot tr.total-row td.mobile-td::before {
        content: none !important;
    }
}
    </style>
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3"><a href="{{ route('customer_portal.dashboard') }}" class="text-decoration-none" style="color: unset;"> HOME</a></div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">My Orders</li>
            </ol>
        </nav>
    </div>
</div>
    <!--breadcrumb-->
    {{-- <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
					<div class="breadcrumb-title pe-3">Components</div>
					<div class="ps-3">
						<nav aria-label="breadcrumb">
							<ol class="breadcrumb mb-0 p-0">
								<li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
								</li>
								<li class="breadcrumb-item active" aria-current="page">Products</li>
							</ol>
						</nav>
					</div>
					<div class="ms-auto">
						<div class="btn-group">
							<button type="button" class="btn btn-primary">Settings</button>
							<button type="button" class="btn btn-primary split-bg-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown">	<span class="visually-hidden">Toggle Dropdown</span>
							</button>
							<div class="dropdown-menu dropdown-menu-right dropdown-menu-lg-end">	<a class="dropdown-item" href="javascript:;">Action</a>
								<a class="dropdown-item" href="javascript:;">Another action</a>
								<a class="dropdown-item" href="javascript:;">Something else here</a>
								<div class="dropdown-divider"></div>	<a class="dropdown-item" href="javascript:;">Separated link</a>
							</div>
						</div>
					</div>
				</div>
				<!--end breadcrumb--> --}}



    <div class="row g-3">
        <div class="col-12 col-lg-4 col-xxl-5">
            <div class="position-relative">
                <input class="form-control px-5" type="search" placeholder="Search Orders" id="orderSearch">
                <span
                    class="material-icons-outlined position-absolute ms-3 translate-middle-y start-0 top-50 fs-5">search</span>
            </div>
        </div>
        <div class="col-auto product-count d-flex align-items-center gap-3 gap-lg-4 fw-medium flex-wrap font-text1 justify-content-end ms-auto">
        {{-- <a href="javascript:;"><span class="me-1">All</span><span class="text-secondary">({{ $statusCounts['all'] }})</span></a>
        <a href="javascript:;"><span class="me-1">Pending Payment</span><span class="text-secondary">({{ $paymentCounts['pending'] }})</span></a>
        <a href="javascript:;"><span class="me-1">Quote</span><span class="text-secondary">({{ $statusCounts['quote'] }})</span></a>
        <a href="javascript:;"><span class="me-1">Production</span><span class="text-secondary">({{ $statusCounts['production'] }})</span></a>
        <a href="javascript:;"><span class="me-1">Fulfilled</span><span class="text-secondary">({{ $statusCounts['fulfilled'] }})</span></a> --}}

        <a href="javascript:;" class="order-filter" data-filter="all"><span class="me-1">All</span><span class="text-secondary">({{ $statusCounts['all'] }})</span></a>
        <a href="javascript:;" class="order-filter" data-filter="pending_payment"><span class="me-1">Pending Payment</span><span class="text-secondary">({{ $paymentCounts['pending'] }})</span></a>
        <a href="javascript:;" class="order-filter" data-filter="QUOTE"><span class="me-1">Quote</span><span class="text-secondary">({{ $statusCounts['quote'] }})</span></a>
        <a href="javascript:;" class="order-filter" data-filter="PRODUCTION"><span class="me-1">Production</span><span class="text-secondary">({{ $statusCounts['production'] }})</span></a>
        <a href="javascript:;" class="order-filter" data-filter="FULFILLED"><span class="me-1">Fulfilled</span><span class="text-secondary">({{ $statusCounts['fulfilled'] }})</span></a>
        {{-- <a href="javascript:;"><span class="me-1">Failed</span><span class="text-secondary">(42)</span></a> --}}
    </div>
    </div><!--end row-->

    <div class="card mt-4">
        <div class="card-body">
            <div class="customer-table">
                <div class="table-responsive white-space-nowrap">
                    <table class="table align-middle table-responsive" style="white-space: nowrap;">
                        <thead class="table-light">
                            <tr>
                                <th>
                                    <input class="form-check-input" type="checkbox">
                                </th>
                                <th>Order#</th>
                                <th>Status</th>
                                <th>Open Date</th>
                                <th>Est Date</th>
                                <th>Sales Rep</th>
                                <th>Total $</th>
                                <th>Payment Status</th>
                                <th>Description</th>
                                <th>Shipping Info</th>
                            </tr>
                        </thead>
                        <tbody id="orderTableBody">
                            @foreach ($orders as $order)
                                @php
                                    if ($order->order_status_id == 1) {
                                        $order_status = 'QUOTE';
                                        $bg_color = 'bg-warning-subtle text-warning';
                                        $icon = 'bi-info-circle';
                                    } elseif ($order->order_status_id == 2) {
                                        $order_status = 'INVOICE';
                                        $bg_color = '#0f9f00';
                                        $color = '#b0ffc4';
                                        $icon = 'bi-info-circle';
                                    } elseif ($order->order_status_id == 3) {
                                        $order_status = 'PRODUCTION';
                                        $bg_color = 'bg-primary-subtle text-primary';
                                        $icon = 'bi-check2';
                                    } elseif ($order->order_status_id == 4) {
                                        $order_status = 'FULFILLED';
                                        $bg_color = 'bg-success-subtle text-success';
                                        $icon = 'bi-check2';
                                    } elseif ($order->order_status_id == 5) {
                                        $order_status = 'SHIPPED';
                                        $bg_color = '#0f9f00';
                                        $color = '#b0ffc4';
                                        $icon = 'bi-info-circle';
                                    } elseif ($order->order_status_id == 6) {
                                        $order_status = 'DELIVERED';
                                        $bg_color = '#0f9f00';
                                        $color = '#b0ffc4';
                                        $icon = 'bi-info-circle';
                                    } else {
                                        $order_status = 'CANCELED';
                                        $bg_color = '#0f9f00';
                                        $color = '#b0ffc4';
                                        $icon = 'bi-info-circle';
                                    }
                                @endphp
                                @php
                            if ($payments[$order->id]['paymentStatus'] == 0) {
                                $payment_status = "PENDING";
                                $payment_bg_color = 'bg-danger-subtle text-danger border-danger-subtle';
                            } elseif ($payments[$order->id]['paymentStatus'] == 1) {
                                $payment_status = "PARTIAL";
                                $payment_bg_color = 'bg-warning-subtle text-warning border-warning-subtle';
                            }  elseif ($payments[$order->id]['paymentStatus'] == 2)  {
                                $payment_status = "PAID";
                                $payment_bg_color = 'bg-success-subtle text-success border-success-subtle';
                            } else {
                                $payment_status = "PENDING";
                                $payment_bg_color = 'bg-danger-subtle text-danger border-danger-subtle';
                            }
                        @endphp
                                <tr data-status="{{ $order_status }}" data-payment="{{ in_array($payment_status, ['PENDING', 'PARTIAL']) ? 'pending_payment' : 'paid' }}">
                                    <td style="padding:2px">
                                        <input class="form-check-input" type="checkbox">
                                    </td>
                                    <td style="padding:2px">
                                        <a href="{{ route('customer_portal.order_view', ['id' => $order->id]) }}">{{ $order->order_no }}</a>
                                    </td>
                                    <td style="padding:2px"><span class="lable-table {{ $bg_color }} rounded border border-success-subtle font-text2 fw-bold">{{ $order_status }}</span>
                                    </td>
                                    <td style="padding:2px">{{$order->open_date ?? ''}}</td>
                                    <td style="padding:2px">{{ $order->est_delivery_date ?? '' }}</td>
                                    <td style="padding:2px">{{ $users->where('id', $order->user_id)->first()->name ?? ''}}</td>
                                    <td style="padding:2px">{{ number_format($order->order_total, 2) }}</td>
                                    <td style="padding:2px"><span
                                        class="lable-table {{$payment_bg_color}} rounded border  font-text2 fw-bold">{{$payment_status}}</span></td>
                                    <td style="padding:2px">{{ strlen($order->order_description) > 30 ? substr($order->order_description, 0, 30) . '...' : $order->order_description }}</td>
                                    <td style="padding:2px"><button type="button" class="btn btn-inverse-info px-5" onclick="redirectToSummary('{{$order->id}}')">View</button></td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="shipmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Shipment Summary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body" id="shipmentModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border"></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function redirectToSummary(orderId) {
       $('#shipmentModal').modal('show');
    $('#shipmentModalBody').html(`
        <div class="text-center py-5">
            <div class="spinner-border"></div>
        </div>
    `);


    $.ajax({
         url: "{{ route('customer_portal.shipment_summary_view_ajax', ':id') }}".replace(':id', orderId),
        type: 'GET',
        success: function (res) {
            $('#shipmentModalBody').html(buildShipmentHTML(res.shipments));
        },
        error: function () {
            $('#shipmentModalBody').html(`
                <div class="alert alert-danger">No shipment found</div>
            `);
        }
    });
    }

function buildShipmentHTML(shipments) {

    let html = '';

    shipments.forEach((data, shipmentIndex) => {

        let lastProduct = null;
        let rows = '';
        let totalOrdered = 0;
        let totalShipped = 0;

        // 🔹 Build item rows per shipment
        data.items.forEach(item => {
            const showProduct = item.name !== lastProduct;
            lastProduct = item.name;

            rows += `
                <tr>
                    <td data-label="ITEM">
                        ${showProduct ? item.name : `<span class="d-md-none text-muted">${item.name}</span>`}
                    </td>
                    <td data-label="SIZE">${item.size}</td>
                    <td data-label="ORDERED QTY" class="text-end">${item.ordered_qty}</td>
                    <td data-label="SHIPPED QTY" class="text-end">${item.shipped_qty}</td>
                </tr>
            `;

            totalOrdered += item.ordered_qty;
            totalShipped += item.shipped_qty;
        });

        // 🔹 Received badge
        let receivedRow = '';
        if (data.received_at) {
            receivedRow = `
                <div class="row mb-2">
                    <div class="col-4 text-muted">Status</div>
                    <div class="col-8">
                        <span class="badge bg-success">
                            ✓ Received on ${data.received_at}
                        </span>
                    </div>
                </div>
            `;
        }

        // 🔹 Shipment block
        html += `
            <div class="shipment-block mb-4">
                <h6 class="fw-bold mb-3">
                    Shipment ${shipmentIndex + 1}
                </h6>

                <div class="row mb-2">
                    <div class="col-4 text-muted">Tracking ID</div>
                    <div class="col-8">${data.tracking_no}</div>
                </div>

                <div class="row mb-2">
                    <div class="col-4 text-muted">Tracking Link</div>
                    <div class="col-8">
                        <a href="${data.tracking_link}" target="_blank" class="text-success fw-bold">
                            CLICK HERE
                        </a>
                    </div>
                </div>

                <div class="row mb-2">
                    <div class="col-4 text-muted">Courier Service</div>
                    <div class="col-8">${data.Courier_Service}</div>
                </div>

                ${receivedRow}

                <h6 class="fw-bold mt-4">ITEM LIST</h6>

                <table class="table table-bordered mt-2">
                    <thead class="table-secondary">
                        <tr>
                            <th>ITEM</th>
                            <th>SIZE</th>
                            <th class="text-end">ORDERED QTY</th>
                            <th class="text-end">SHIPPED QTY</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows}
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold bg-light total-row">
                            <td class="desktop-td"></td>
                            <td class="desktop-td"></td>
                            <td class="text-end desktop-td">
                                TOTAL Ordered: ${totalOrdered}
                            </td>
                            <td class="text-end desktop-td">
                                TOTAL Shipped: ${totalShipped}
                            </td>

                            <td class="mobile-td" colspan="4" style="display:none;">
                                TOTAL Ordered: ${totalOrdered} | Shipped: ${totalShipped}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            ${shipmentIndex < shipments.length - 1 ? '<hr>' : ''}
        `;
    });

    return html;
}



document.getElementById('orderSearch').addEventListener('keyup', function() {
    let searchText = this.value.toLowerCase();
    let rows = document.querySelectorAll('#orderTableBody tr');

    rows.forEach(row => {
        let rowText = row.innerText.toLowerCase();

        if (rowText.includes(searchText)) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
});
document.querySelectorAll('.order-filter').forEach(filter => {
    filter.addEventListener('click', function () {

        let filterType = this.dataset.filter;
        let rows = document.querySelectorAll('#orderTableBody tr');

        rows.forEach(row => {

            let status = row.dataset.status;
            let payment = row.dataset.payment;

            if (filterType === 'all') {
                row.style.display = "";
            }
            else if (filterType === 'pending_payment') {
                row.style.display = payment === 'pending_payment' ? "" : "none";
            }
            else {
                row.style.display = status === filterType ? "" : "none";
            }

        });
    });
});
</script>

@endsection
