@extends('pages.customer_portal.layouts.sidebar', ['sub_active' => 'orders'])

@section('sub-sidebar-content')
<style>
    .no-spinner::-webkit-inner-spin-button,
    .no-spinner::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
    }

    .no-spinner {
    -moz-appearance: textfield;
    }
    @media (max-width: 768px) {
        #pay-selected-btn{
            width:100%;
        }
    }
</style>

<div class="row">
    <!--breadcrumb-->
    <div class="col page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="breadcrumb-title pe-3"><a href="{{ route('customer_portal.dashboard') }}" class="text-decoration-none" style="color: unset;"> HOME</a></div>
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">INDIVIDUAL PAYMENTS</li>
                </ol>
            </nav>
        </div>
    </div>
     @if(session('error'))
        <div class="alert alert-danger border-0 bg-grd-danger alert-dismissible fade show">
            <div class="d-flex align-items-center">
                <div class="font-35 text-white"><span class="material-icons-outlined fs-2">report_gmailerrorred</span>
                </div>
                <div class="ms-3">
                    <h6 class="mb-0 text-white">Error</h6>
                    <div class="text-white"> {{ session('error') }}</div>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    <!--end breadcrumb-->
    <div class="col d-md-flex d-grid align-items-center gap-3 justify-content-end mb-3">
        <button type="button" id="pay-selected-btn" class="btn btn-success px-4">Pay All Orders</button>
    </div>
</div>
<div class="row">
    <div class="col-12 col-lg-12 d-flex mb-4">
        <div class="card  w-100">
            <div class="card-body">
                <div class="customer-table">
                    <div class="table-responsive white-space-nowrap">
                        <table class="table align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>
                                        <input type="checkbox" id="select-all">
                                    </th>
                                    <th>Order No</th>
                                    <th>Sales Rep</th>
                                    <th>Open Date</th>
                                    <th>Payment Status</th>
                                    <th>Sales Tax $</th>
                                    <th>Total $</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    @php
                                        $status = $order->payment_status['payment_status'] ?? 0;
                                        if ($order->payment_status['payment_status'] == 0) {
                                            $payment_status = "PENDING";
                                            $payment_bg_color = 'bg-danger-subtle text-danger border-danger-subtle';
                                        } elseif ($order->payment_status['payment_status'] == 1) {
                                            $payment_status = "PARTIAL";
                                            $payment_bg_color = 'bg-warning-subtle text-warning border-warning-subtle';
                                        }  elseif ($order->payment_status['payment_status'] == 2)  {
                                            $payment_status = "PAID";
                                            $payment_bg_color = 'bg-success-subtle text-success border-success-subtle';
                                        } else {
                                            $payment_status = "PENDING";
                                            $payment_bg_color = 'bg-danger-subtle text-danger border-danger-subtle';
                                        }
                                    @endphp
                                    <tr>
                                        <td>
                                            <input class="form-check-input order-checkbox" data-amount="{{$order->payment_status['balance_to_be_paid']}}" @if($status == 2) disabled @endif type="checkbox" value="{{ $order->id }}">
                                        </td>
                                        <td>
                                            <a href="{{ route('customer_portal.order_view', ['id' => $order->id]) }}">{{ $order->order_no }}</a>

                                        </td>
                                        <td>{{ $order->userDetails->name ?? ''}}</td>
                                        <td>{{$order->open_date ?? ''}}</td>
                                        <td><span
                                            class="lable-table {{$payment_bg_color}} rounded border  font-text2 fw-bold">{{$payment_status}}</span></td>
                                        <td>{{ number_format($order->sales_tax, 2) }}</td>
                                        <td>{{ number_format($order->order_total, 2) }}</td>
                                        <td>
                                            @if ($status != 2)
                                                <a href="{{ route('customer_portal.payment_edit', ['orderId' => $order->id]) }}" class="btn btn btn-success  btn-sm">Pay</a>
                                            @else
                                            <a href="{{ route('customer_portal.payment_edit', ['orderId' => $order->id]) }}" class="btn btn-secondary btn-sm">Paid</a>
                                            @endif
                                        </td>

                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!--end row-->

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('select-all');
    const checkboxes = document.querySelectorAll('.order-checkbox');
    const payButton = document.getElementById('pay-selected-btn');

    const PAY_ALL_TEXT = 'Pay All Orders';
    let isProcessing = false; // 🔒 Prevent double clicks

    /* =========================
        Helpers
    ========================== */
    function getPayableCheckboxes() {
        return Array.from(checkboxes).filter(cb => !cb.disabled);
    }

    function getCheckedCheckboxes() {
        return Array.from(checkboxes).filter(cb => cb.checked);
    }

    function calculateTotal(list) {
        return list.reduce((sum, cb) => {
            return sum + parseFloat(cb.dataset.amount || 0);
        }, 0).toFixed(2);
    }

    /* =========================
        Button State
    ========================== */
    function updateButtonState() {
        const payableCount = getPayableCheckboxes().length;

        if (payableCount === 0) {
            payButton.disabled = true;
            payButton.textContent = 'Paid in Full';
            payButton.classList.add('disabled');
            return;
        }

        payButton.disabled = false;
        updatePayButtonText();
    }

    function updatePayButtonText() {
        const checkedCount = getCheckedCheckboxes().length;

        if (checkedCount > 1) {
            payButton.textContent = `Pay Selected Orders (${checkedCount})`;
        } else {
            payButton.textContent = PAY_ALL_TEXT;
        }
    }

    /* =========================
        Select All
    ========================== */
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => {
                if (!cb.disabled) cb.checked = this.checked;
            });
            updatePayButtonText();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            updatePayButtonText();
        });
    });

    /* =========================
        Pay Button Click
    ========================== */
    payButton.addEventListener('click', function () {
        if (isProcessing) return;

        const checked = getCheckedCheckboxes();
        const payable = getPayableCheckboxes();

        /* ===== PAY ALL (0 or 1 selected) ===== */
        if (checked.length <= 1) {
            const totalAmount = calculateTotal(payable);

            Swal.fire({
                title: 'Pay all orders?',
                html: `
                    <div style="font-size:15px">
                        <p>This will pay <b>${payable.length}</b> orders.</p>
                        <hr>
                        <p><strong>Total Amount:</strong></p>
                        <h3 style="color:#198754">$ ${totalAmount}</h3>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, Pay All',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            }).then(result => {
                if (!result.isConfirmed) return;

                isProcessing = true;

                Swal.fire({
                    title: 'Processing Payment...',
                    text: 'Please wait',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                payable.forEach(cb => cb.checked = true);

                const ids = payable.map(cb => cb.value);

                window.location.href =
                    `{{ route('customer_portal.pay_multiple_orders') }}?order_ids=${ids.join(',')}`;
            });

            return;
        }

        /* ===== PAY SELECTED (2+) ===== */
        const totalAmount = calculateTotal(checked);

        Swal.fire({
            title: 'Pay selected orders?',
            html: `
                <div style="font-size:15px">
                    <p>You selected <b>${checked.length}</b> orders.</p>
                    <hr>
                    <p><strong>Total Amount:</strong></p>
                    <h3 style="color:#0d6efd">$ ${totalAmount}</h3>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Pay Selected',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            allowOutsideClick: false
        }).then(result => {
            if (!result.isConfirmed) return;

            isProcessing = true;

            Swal.fire({
                title: 'Processing Payment...',
                html: `<strong>Total:</strong> $ ${totalAmount}`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const selectedIds = checked.map(cb => cb.value);

            window.location.href =
                `{{ route('customer_portal.pay_multiple_orders') }}?order_ids=${selectedIds.join(',')}`;
        });
    });

    /* =========================
        Init
    ========================== */
    updateButtonState();
});
</script>






@endsection
