<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QuickBooks – Sales Receipt</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>



    <style>
        body {
            background: #f3f4f6;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            font-size: 13px;
            color: #2d2d2d;
        }
        .qb-page {
            background: #ffffff;
            padding: 18px 24px;
        }
        /* Header */
        .qb-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .qb-title {
            font-size: 18px;
            font-weight: 600;
        }
        .qb-amount {
            text-align: right;
        }
        .qb-amount small {
            display: block;
            color: #6b7280;
        }
        .qb-amount strong {
            font-size: 26px;
            font-weight: 700;
        }
        /* Labels & fields */
        .qb-label {
            font-size: 11px;
            color: #6b7280;
            margin-bottom: 2px;
        }
        .qb-field {
            width: 100%;
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            border-radius: 4px;
            background: #ffffff;
            font-size: 13px;
        }
        .qb-field.readonly {
            background: #f9fafb;
        }
        textarea.qb-field {
            resize: none;
            line-height: 1.4;
        }
        /* Line items table */
        .qb-table th {
            font-size: 11px;
            color: #6b7280;
            background: #f9fafb;
            font-weight: 600;
        }
        .qb-table td {
            padding: 6px;
            vertical-align: middle;
        }
        /* Footer */
        .qb-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            margin-top: 16px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .qb-btn {
            padding: 6px 16px;
            font-size: 13px;
        }
        .form-control-customized {
            border: none;
            background: #ffffff;
            font-size: 13px;
        }
        .bottom-grey-border {
            border-bottom: 1px solid #e5e7eb;
        }
        .se-pre-con {
            position: fixed;
            left: 0px;
            top: 0px;
            width: 100%;
            height: 100%;
            z-index: 9999;
            display: none;
            background: url("{{ asset('argon') }}/img/loader/Spinner-1s-200px.gif") center no-repeat #ffffff99;
        }
    </style>
</head>

<body>

    <div class="se-pre-con"></div>

    <div class="container-fluid mt-3">
        <div class="d-flex justify-content-between align-items-center bottom-grey-border mb-3 p-3">
            <button class="btn btn-outline-secondary" onclick="window.location.href='{{ route('allTransactions') }}'"><i class="bi bi-arrow-left"></i> Back</button>
            <button class="btn btn-primary save-all-records">Save all</button>
            <button class="btn btn-primary export-all-records">Export all to QuickBooks</button>
        </div>
    </div>

    @foreach ($salesReceiptDataList as $key => $salesReceiptData)

        <div class="container-fluid mt-3">
            <div class="qb-page shadow-sm" style="border: 10px solid {{ $salesReceiptData['is_refund'] == 1 ? '#0072ff63' : '#10ff0063' }}">

                <form id="quickbook_data_form_{{ $salesReceiptData['order_id'] }}">
                    @csrf
                    <input type="hidden" name="order_id" value="{{ $salesReceiptData['order_id'] }}">
                    <input type="hidden" name="amount" value="{{ $salesReceiptData['amount'] }}">
                    <input type="hidden" name="record_id" value="{{ $salesReceiptData['record_id'] }}">
                    <input type="hidden" name="payment_type" value="{{ $salesReceiptData['payment_type'] }}">
                    <input type="hidden" name="transaction_created_at" value="{{ $salesReceiptData['transaction_created_at'] }}">
                    <input type="hidden" name="from_tsr_module" value="{{ $salesReceiptData['from_tsr_module'] }}">
                    <input type="hidden" name="is_refund" value="{{ $salesReceiptData['is_refund'] ?? 0 }}">

                <!-- Header -->
                <div class="qb-header">
                    <div class="qb-title">
                        <i class="bi bi-receipt"></i>

                        {{ $salesReceiptData['is_refund'] == 1 ? 'Refund Receipt #'.($refund_receipt_no + $key) : 'Sales Receipt #'.($receipt_no + $key) }}
                    </div>
                    <div class="qb-amount">
                        <small>AMOUNT</small>
                        <strong>
                            ${{ $salesReceiptData['amount'] ?? 0.00 }}
                        </strong>
                        <small class="text-success">{{ $salesReceiptData['is_refund'] == 1 ? '1 linked refund' : '1 linked deposit' }}</small>
                    </div>
                </div>

                <!-- Customer row -->
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <div class="qb-label">Customer</div>
                        <select name="customer_id" class="qb-field qb-select" required>
                            <option value="">-- Select Customer --</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}"
                                    {{ ($salesReceiptData['customer_id'] ?? null) == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <div class="qb-label">Email</div>
                        <input class="qb-field" name="email"
                            value="{{ $salesReceiptData['email'] ?? '' }}">
                    </div>

                    <div class="col-md-5 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" name="send_later" type="checkbox" {{ $salesReceiptData['send_later'] == 1 ? 'checked' : '' }}>
                            <label class="form-check-label small">Send later</label>
                        </div>
                    </div>
                </div>

                <div class="small text-muted mb-2">
                    @if($salesReceiptData['is_refund'] == 1)
                        Refund amount of {{ $salesReceiptData['amount'] ?? 0.00 }} was processed on
                        {{ date('Y-m-d', strtotime($salesReceiptData['transaction_created_at'])) }}<br>
                    @else
                        Deposit amount of {{ $salesReceiptData['amount'] ?? 0.00 }} was deposited on
                        {{ date('Y-m-d', strtotime($salesReceiptData['transaction_created_at'])) }}<br>
                    @endif
                    <span class="text-info">Customer is not tax exempt</span>
                </div>

                <!-- Address & metadata -->
                <div class="row g-3 mb-3">

                    <div class="col-md-4">
                        <div class="qb-label">Billing Address</div>
                        <textarea class="qb-field" name="billing_address" rows="4">{{ $salesReceiptData['billing_address'] ?? '' }}</textarea>

                        <div class="qb-label mt-2">Shipping To</div>
                        <textarea class="qb-field" name="shipping_address" rows="4">{{ $salesReceiptData['shipping_address'] ?? '' }}</textarea>
                    </div>

                    <!-- Right-side fields -->
                    <div class="col-md-8">

                        <div class="row g-2 mt-2">
                            <div class="col-2">
                                <div class="qb-label">{{ $salesReceiptData['is_refund'] == 1 ? 'Refund' : 'Sales' }} Receipt Date</div>
                                <input type="date" name="receipt_date" class="qb-field"
                                    value="{{ $salesReceiptData['receipt_date'] ?? '' }}">
                            </div>

                            <div class="col-md-6"></div>

                            <div class="col-4">
                                <div class="qb-label"> {{ $salesReceiptData['is_refund'] == 1 ? 'Refund' : 'Sales' }} Receipt No.</div>
                                <input class="qb-field w-50"
                                    value="{{ ($salesReceiptData['is_refund'] == 1 ? $refund_receipt_no : $receipt_no) + $key }}"
                                    readonly>
                            </div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-2">
                                <div class="qb-label">Ship Via</div>
                                <input name="ship_via" class="qb-field"
                                    value="{{ $salesReceiptData['ship_via'] ?? '' }}">
                            </div>

                            <div class="col-2">
                                <div class="qb-label">Shipping Date</div>
                                <input type="date" name="shipping_date" class="qb-field date-field"
                                    value="{{ $salesReceiptData['shipping_date'] ?? '' }}">
                            </div>

                            <div class="col-2">
                                <div class="qb-label">Tracking No.</div>
                                <input name="tracking_no" class="qb-field"
                                    value="{{ $salesReceiptData['tracking_no'] ?? '' }}">
                            </div>

                            <div class="col-md-2"></div>

                            <div class="col-4">
                                <div class="qb-label">Location</div>
                                <select name="location" class="qb-field qb-select">
                                    <option value="">-- Select Location --</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}"
                                            {{ ($salesReceiptData['location'] ?? null) == $location->id ? 'selected' : '' }}>
                                            {{ $location->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mt-2">
                            <div class="col-2">
                                <div class="qb-label">PO Number</div>
                                <input name="po_number" class="qb-field"
                                    value="{{ $salesReceiptData['po_number'] ?? '' }}">
                            </div>

                            <div class="col-2">
                                <div class="qb-label">Sales Rep</div>
                                <input name="sales_rep" class="qb-field"
                                    value="{{ $salesReceiptData['sales_rep'] ?? '' }}">
                            </div>

                            <div class="col-md-4"></div>

                            <div class="col-4">
                                <div class="qb-label">Shipping From</div>
                                <input class="qb-field" name="shipping_from"
                                    value="{{ $salesReceiptData['shipping_from'] ?? '891 4th St, San Rafael, CA 94901-3242' }}">
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Payment row -->
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="qb-label">Payment Method</div>
                        <select name="payment_method_id" class="qb-field qb-select">
                            <option value="">-- Select Payment Method --</option>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method->id }}"
                                    {{ ($salesReceiptData['payment_method_id'] ?? null) == $method->id ? 'selected' : '' }}>
                                    {{ $method->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <div class="qb-label">Reference No.</div>
                        <input class="qb-field" name="reference_no"
                            value="{{ $salesReceiptData['reference_no'] ?? '' }}">
                    </div>

                    @if($salesReceiptData['is_refund'] == 1)

                     <div class="col-md-4">
                        <div class="qb-label">Refund From Account</div>
                        <select name="refund_from_account_id" class="qb-field qb-select">
                            <option value="">-- Select Refund From Account --</option>
                            @foreach ($refundFromAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ ($salesReceiptData['deposit_account_id'] ?? null) == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @else

                    <div class="col-md-4">
                        <div class="qb-label">Deposit To</div>
                        <select name="deposit_account_id" class="qb-field qb-select">
                            <option value="">-- Select Deposit Account --</option>
                            @foreach ($depositAccounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ ($salesReceiptData['deposit_account_id'] ?? null) == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @endif

                </div>

                <button type="button" class="btn btn-success mb-2 add-qb-row">
                    <i class="bi bi-plus"></i> Add Item
                </button>

                <!-- Line items -->
                <table class="table table-bordered qb-table">
                    <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>PRODUCT / SERVICE</th>
                        <th>SKU</th>
                        <th>DESCRIPTION</th>
                        <th class="text-center">QTY</th>
                        <th class="text-end">RATE</th>
                        <th class="text-end">AMOUNT</th>
                        <th class="text-center">TAX</th>
                        <th>CLASS</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody class="qb-tbody">
                    @foreach($salesReceiptData['line_items'] as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>

                        <td>
                            <select name="items[{{ $index }}][product]" class="form-control-customized qb-select">
                                <option value="">-- Select Product --</option>
                                @foreach ($lines as $line)
                                    <option value="{{ $line['Name'] }}"
                                        {{ ($line['Name'] ?? '') == ($item['product'] ?? '') ? 'selected' : '' }}>
                                        {{ $line['Name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </td>

                        <td>
                            <input type="text" name="items[{{ $index }}][sku]"
                                class="form-control-customized"
                                value="{{ $item['sku'] }}">
                        </td>

                        <td>
                            <input type="text" name="items[{{ $index }}][description]"
                                class="form-control-customized"
                                value="{{ $item['description'] }}">
                        </td>

                        <td class="text-center">
                            <input type="number" name="items[{{ $index }}][qty]"
                                class="form-control-customized text-center"
                                value="{{ $item['qty'] }}">
                        </td>

                        <td class="text-end">
                            <input type="text" name="items[{{ $index }}][rate]"
                                class="form-control-customized text-end"
                                value="{{ $item['rate'] }}">
                        </td>

                        <td class="text-end">
                            <input type="text" name="items[{{ $index }}][amount]"
                                class="form-control-customized text-end"
                                value="{{ $item['amount'] }}">
                        </td>

                        <td class="text-center">
                            <input type="checkbox"
                                name="items[{{ $index }}][tax]"
                                class="form-check-input"
                                {{ !empty($item['tax']) ? 'checked' : '' }}>
                        </td>

                        <td>
                            <input type="text" name="items[{{ $index }}][class]"
                                class="form-control-customized"
                                value="{{ $item['class'] }}">
                        </td>

                        <td class="text-center">
                            <i class="bi bi-trash text-danger delete-row" style="cursor:pointer"></i>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>

                <div class="qb-footer">
                    {{-- <button type="button" class="btn btn-outline-secondary qb-btn print-quickbook-data" data-order-id="{{ $salesReceiptData['order_id'] }}">Print or Preview</button> --}}
                    <button type="button" class="btn btn-success qb-btn save-quickbook-data" data-order-id="{{ $salesReceiptData['order_id'] }}">Save</button>
                    <button type="button" class="btn btn-primary export-to-quickbooks" data-order-id="{{ $salesReceiptData['order_id'] }}" {{ $salesReceiptData['export_status'] == 1 ? 'disabled' : '' }}>Export to QuickBooks</button>
                </div>

                </form>

            </div>
        </div>
    @endforeach

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function fadeIn(element, duration = 400) {
    element.style.opacity = 0;
    element.style.display = 'block';

    let start = null;

    function animate(timestamp) {
        if (!start) start = timestamp;
        let progress = timestamp - start;
        let opacity = Math.min(progress / duration, 1);

        element.style.opacity = opacity;

        if (progress < duration) {
            requestAnimationFrame(animate);
        }
    }

    requestAnimationFrame(animate);
}
function fadeOut(element, duration = 400) {
    element.style.opacity = 1;

    let start = null;

    function animate(timestamp) {
        if (!start) start = timestamp;
        let progress = timestamp - start;
        let opacity = Math.max(1 - progress / duration, 0);

        element.style.opacity = opacity;

        if (progress < duration) {
            requestAnimationFrame(animate);
        } else {
            element.style.display = 'none';
        }
    }

    requestAnimationFrame(animate);
}
const loader = document.querySelector('.se-pre-con');
document.querySelectorAll('.qb-select').forEach(function (el) {
    if (!el.tomselect) {
        new TomSelect(el, {
            maxOptions: 500,
            create: false
        });
    }
});
document.querySelectorAll('.export-to-quickbooks').forEach(function(button) {
    button.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order-id');

        // Ask user before exporting
        Swal.fire({
            title: 'Export to QuickBooks?',
            text: "Do you want to export this sales receipt to QuickBooks?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, export it!',
            cancelButtonText: 'No, cancel',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {

                fadeIn(loader, 800);
                // User confirmed, proceed to export
                const form = document.getElementById('quickbook_data_form_' + orderId);
                const formData = new FormData(form);

                formData.append('export_status', 1);

                fetch('{{ route('quickbooks.import_sales_receipt') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    fadeOut(loader, 800);
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Export Successful',
                            text: 'Sales receipt exported to QuickBooks successfully!',
                            confirmButtonColor: '#3085d6',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Export Failed',
                            text: data.error ? data.error : 'Failed to export sales receipt to QuickBooks.',
                            confirmButtonColor: '#d33',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    fadeOut(loader, 800);
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Unexpected Error',
                        text: 'An error occurred while exporting to QuickBooks.',
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'OK'
                    });
                });
            }
        });
    });
});
document.querySelectorAll('.save-quickbook-data').forEach(function(button) {
    button.addEventListener('click', function() {
        const orderId = this.getAttribute('data-order-id');
        const form = document.getElementById('quickbook_data_form_' + orderId);
        const formData = new FormData(form);

        fadeIn(loader, 800);

        formData.append('export_status', 0); // 1= save and export, 0 = save only

        fetch('{{ route('quickbooks.import_sales_receipt') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            fadeOut(loader, 800);
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Saved Successfully',
                    text: 'Sales receipt data saved successfully!',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Save Failed',
                    text: data.error ? data.error : 'Failed to save sales receipt data.',
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'OK'
                });
            }
        })
        .catch(error => {
            fadeOut(loader, 800);
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Unexpected Error',
                text: 'An error occurred while saving sales receipt data.',
                confirmButtonColor: '#d33',
                confirmButtonText: 'OK'
            });
        });
    });
});
document.querySelectorAll('.save-all-records').forEach(function(button) {
    button.addEventListener('click', function() {
        const forms = document.querySelectorAll('form[id^="quickbook_data_form_"]');
        let completedRequests = 0;
        let hasError = false;

        fadeIn(loader, 800);

        forms.forEach(function(form) {
            const formData = new FormData(form);
            formData.append('export_status', 0); // Save only

            fetch('{{ route('quickbooks.import_sales_receipt') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                completedRequests++;
                if (!data.success) {
                    hasError = true;
                }
                if (completedRequests === forms.length) {
                    fadeOut(loader, 800);
                    Swal.fire({
                        icon: hasError ? 'error' : 'success',
                        title: hasError ? 'Some Saves Failed' : 'All Saved Successfully',
                        text: hasError ? 'Some sales receipt data failed to save. Please check and try again.' : 'All sales receipt data saved successfully!',
                        confirmButtonColor: hasError ? '#d33' : '#3085d6',
                        confirmButtonText: 'OK'
                    });
                }
            })
            .catch(error => {
                fadeOut(loader, 800);
                console.error('Error:', error);
                completedRequests++;
                hasError = true;
                if (completedRequests === forms.length) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Unexpected Error',
                        text: 'An error occurred while saving sales receipt data.',
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });
    });
});
document.querySelectorAll('.export-all-records').forEach(function(button) {
    button.addEventListener('click', function() {

        // Ask user before exporting all
        Swal.fire({
            title: 'Export All Sales Receipts?',
            text: "Do you want to export all sales receipts to QuickBooks?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, export all!',
            cancelButtonText: 'No, cancel',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {

                fadeIn(loader, 800);
                // User confirmed, proceed to export all
                const forms = document.querySelectorAll('form[id^="quickbook_data_form_"]');
                let completedRequests = 0;
                let hasError = false;

                forms.forEach(function(form) {
                    const formData = new FormData(form);
                    formData.append('export_status', 1); // Save and export

                    fetch('{{ route('quickbooks.import_sales_receipt') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        completedRequests++;
                        var ErrorText = '';
                        if (data.error) {
                            hasError = true;
                            ErrorText = data.error;
                        }
                        if (completedRequests === forms.length) {
                            fadeOut(loader, 800);
                            Swal.fire({
                                icon: hasError ? 'error' : 'success',
                                title: hasError ? 'Some Exports Failed' : 'All Exported Successfully',
                                text: hasError ? (ErrorText ? ErrorText : 'Some sales receipts failed to export. Please check and try again.') : 'All sales receipts exported to QuickBooks successfully!',
                                confirmButtonColor: hasError ? '#d33' : '#3085d6',
                                confirmButtonText: 'OK'
                            });
                        }
                    })
                    .catch(error => {
                        fadeOut(loader, 800);
                        console.error('Error:', error);
                        completedRequests++;
                        hasError = true;
                        if (completedRequests === forms.length) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Unexpected Error',
                                text: 'An error occurred while exporting to QuickBooks.',
                                confirmButtonColor: '#d33',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                });
            }
        });

    });
});
document.addEventListener('DOMContentLoaded', function () {

    const lines = @json($lines);

    function updateRowNumbers(tbody) {
        const rows = tbody.querySelectorAll('tr');

        rows.forEach((row, index) => {
            row.querySelector('td:first-child').textContent = index + 1;

            row.querySelectorAll('input, select').forEach(input => {
                let name = input.getAttribute('name');
                if (name) {
                    name = name.replace(/items\[\d+\]/, `items[${index}]`);
                    input.setAttribute('name', name);
                }
            });
        });
    }

    // ✅ ADD ROW
    document.addEventListener('click', function (e) {

        const addBtn = e.target.closest('.add-qb-row');
        if (!addBtn) return;

        // Your button is inside form
        const form = addBtn.closest('form');
        if (!form) return;

        const tbody = form.querySelector('.qb-tbody');
        if (!tbody) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Table body not found!'
            });
            return;
        }

        fadeIn(loader, 800);

        const rowCount = tbody.querySelectorAll('tr').length;

        let maxIndex = -1;

        tbody.querySelectorAll('input[name^="items["], select[name^="items["]').forEach(el => {
            const match = el.name.match(/items\[(\d+)\]/);
            if (match) {
                const index = parseInt(match[1]);
                if (index > maxIndex) {
                    maxIndex = index;
                }
            }
        });

        const newIndex = maxIndex + 1;

        const tr = document.createElement('tr');

        tr.innerHTML = `
            <td class="text-center">${rowCount + 1}</td>
            <td>
                <select name="items[${newIndex}][product]" class="form-control-customized">
                    <option value="">-- Select Product --</option>
                    ${lines.map(line => `<option value="${line.Name}">${line.Name}</option>`).join('')}
                </select>
            </td>
            <td><input type="text" name="items[${newIndex}][sku]" class="form-control-customized"></td>
            <td><input type="text" name="items[${newIndex}][description]" class="form-control-customized"></td>
            <td class="text-center">
                <input type="number" name="items[${newIndex}][qty]"
                class="form-control-customized text-center" value="1">
            </td>
            <td class="text-end">
                <input type="text" name="items[${newIndex}][rate]"
                class="form-control-customized text-end">
            </td>
            <td class="text-end">
                <input type="text" name="items[${newIndex}][amount]"
                class="form-control-customized text-end">
            </td>
            <td class="text-center">
                <input type="checkbox" name="items[${newIndex}][tax]"
                class="form-check-input">
            </td>
            <td>
                <input type="text" name="items[${newIndex}][class]"
                class="form-control-customized">
            </td>
            <td class="text-center">
                <i class="bi bi-trash text-danger delete-row"
                style="cursor:pointer"></i>
            </td>
        `;

        tbody.appendChild(tr);
        updateRowNumbers(tbody);

        fadeOut(loader, 800);

    });

    // ✅ DELETE ROW WITH CONFIRM
    document.addEventListener('click', function (e) {

        if (!e.target.classList.contains('delete-row')) return;

        const tbody = e.target.closest('tbody');
        const row = e.target.closest('tr');
        const rows = tbody.querySelectorAll('tr');

        if (rows.length <= 1) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: 'At least one row is required.'
            });
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: "This item will be removed.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                row.remove();
                updateRowNumbers(tbody);

                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: 'Item removed successfully.',
                    timer: 1200,
                    showConfirmButton: false
                });
            }
        });

    });

});
</script>
</body>
</html>
