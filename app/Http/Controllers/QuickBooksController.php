<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\Order;
use App\Models\PaymentLog;
use App\Models\CheckPayment;
use App\Models\VenmoPayment;
use App\Models\PaypalPayment;
use App\Models\OtherPayment;
use App\Models\StoreCardPayment;
use App\Models\StoreOrder;
use App\Models\QuickbookRecord;
use App\Services\QuickBooksService;
use Illuminate\Support\Facades\Cache;
use App\Models\QuickbooksToken;

class QuickBooksController extends Controller
{
    /* ======================================
       CONNECT TO QUICKBOOKS
    ====================================== */
    public function connect()
    {
        $state = Str::random(40);
        session(['qb_state' => $state]);

        $query = http_build_query([
            'client_id'     => config('services.qbo.client_id'),
            'response_type' => 'code',
            'scope'         => 'com.intuit.quickbooks.accounting',
            'redirect_uri'  => config('services.qbo.redirect_uri'),
            'state'         => $state,
        ]);

        return redirect("https://appcenter.intuit.com/connect/oauth2?$query");
    }

    /* ======================================
       CALLBACK
    ====================================== */
    public function callback(Request $request)
    {
        if ($request->state !== session('qb_state')) {
            return "Invalid state — possible CSRF attack";
        }

        $response = Http::asForm()
            ->withHeaders([
                'Authorization' => 'Basic ' . base64_encode(
                    config('services.qbo.client_id') . ':' .
                    config('services.qbo.client_secret')
                ),
                'Accept' => 'application/json'
            ])
            ->post('https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer', [
                'grant_type' => 'authorization_code',
                'code' => $request->code,
                'redirect_uri' => config('services.qbo.redirect_uri'),
            ]);

        $data = $response->json();

        if (!isset($data['access_token'])) {
            \Log::error('QuickBooks token error', [
                'response' => $data,
            ]);

            return "Failed to get access token";
        }

        /*
        |--------------------------------------------------------------------------
        | Save QuickBooks Credentials in Session
        |--------------------------------------------------------------------------
        */

        session([
            'quickbooks.access_token' => $data['access_token'],
            'quickbooks.refresh_token' => $data['refresh_token'],
            'quickbooks.realm_id' => $request->realmId,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Save QuickBooks Credentials in Database
        |--------------------------------------------------------------------------
        */

        QuickbooksToken::updateOrCreate(
            [
                'id' => 1,
            ],
            [
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'realm_id' => $request->realmId,
                'access_token_expires_at' => now()->addSeconds(
                    $data['expires_in'] ?? 3600
                ),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Save QuickBooks Credentials in Cache
        |--------------------------------------------------------------------------
        */

        Cache::forever(
            'quickbooks.access_token',
            $data['access_token']
        );

        Cache::forever(
            'quickbooks.refresh_token',
            $data['refresh_token']
        );

        Cache::forever(
            'quickbooks.realm_id',
            $request->realmId
        );

        return redirect()->route('allTransactions');
    }

    /* ======================================
       LOAD IMPORT PAGE
    ====================================== */
    public function importToQuickBooks(Request $request)
    {
        if (!session()->has('quickbooks.access_token')) {
            return redirect('/quickbooks/connect');
        }

        $transactions = json_decode($request->input('transactions', '[]'), true);
        $store_transactions = json_decode($request->input('store_transactions', '[]'), true);
        $salesReceiptDataList = collect();

        $customers = collect(QuickBooksService::getCustomers());
        $paymentMethods = collect(QuickBooksService::getPaymentMethods());
        $depositAccounts = collect(QuickBooksService::getDepositAccounts());
        $refundFromAccounts = collect(QuickBooksService::getRefundAccounts());
        $locations = collect(QuickBooksService::getLocations());
        $lines = collect(QuickBooksService::getItems());

        foreach ($transactions as $transaction) {

            $transactionRecord = null;

            if($transaction['auto_generated'] == 0){

                switch ($transaction['type']) {
                    case 'Card':
                        $transactionRecord = PaymentLog::find($transaction['id']);
                        break;

                    case 'Check':
                        $transactionRecord = CheckPayment::find($transaction['id']);
                        break;

                    case 'Venmo':
                        $transactionRecord = VenmoPayment::find($transaction['id']);
                        break;

                    case 'Paypal':
                        $transactionRecord = PaypalPayment::find($transaction['id']);
                        break;

                    case 'Other':
                        $transactionRecord = OtherPayment::find($transaction['id']);
                        break;
                }

                if (!$transactionRecord) continue;

                $order = Order::with('organizationDetails', 'contactDetails', 'userDetails')->find($transactionRecord->order_id);

                if (!$order) continue;

                $order->paymentData = $transactionRecord;

                $existingRecord = QuickbookRecord::where('order_id', $order->id)->first();

                /*
                |--------------------------------------------------------------------------
                | Prepare Sales Receipt Data
                |--------------------------------------------------------------------------
                */

                if ($existingRecord) {

                    $salesReceiptData = $existingRecord->toArray();
                    $salesReceiptData['line_items'] = json_decode($existingRecord->line_items, true) ?? [];

                } else {

                    $orgName = strtolower(trim($order->organizationDetails->organization_name ?? ''));

                    $customer = $customers->first(function ($customer) use ($orgName) {
                        return strtolower(trim($customer->name)) === $orgName;
                    });

                    $customerID = $customer->id ?? null;

                    $type = strtolower(trim($transaction['type'] ?? ''));

                    $paymentMethod = $paymentMethods->first(function ($method) use ($type) {
                        return strtolower(trim($method->name)) == $type;
                    });

                    $payment_method_id = $paymentMethod->id ?? 43;

                    $depositAccount = $depositAccounts->firstWhere('name', '12000 Undiposited Funds');
                    $deposit_account_id = $depositAccount->id ?? null;
                    $sales_rep = $order->userDetails->name ?? '';

                    $salesReceiptData = [
                        'payment_type'      => $transaction['type'],
                        'record_id'         => $transactionRecord->id,
                        'order_id'          => $order->id,
                        'customer_id'       => $customerID,
                        'email'             => $order->contactDetails->email ?? '',
                        'send_later'        => 1,
                        'receipt_date'      => date('Y-m-d', strtotime($transactionRecord->created_at)),
                        'billing_address'   => $this->formatBillingAddress($order),
                        'shipping_address'  => $this->formatShippingAddress($order),
                        'ship_via'          => '',
                        'shipping_date'     => null,
                        'tracking_no'       => '',
                        'location'          => '',
                        'po_number'         => '',
                        'sales_rep'         => $sales_rep,
                        'shipping_from'     => '891 4th St, San Rafael, CA 94901-3242',
                        'payment_method_id' => $payment_method_id,
                        'reference_no'      => $order->order_no,
                        'deposit_account_id'=> $deposit_account_id,
                        'from_tsr_module'   => 0,
                        'line_items'        => $this->generateDefaultLineItems($order, $transactionRecord, $transaction['type']),
                        'amount'            => $transactionRecord->amount,
                        'export_status'     => 0,
                        'is_refund'           => 0,
                        'transaction_created_at' => $transactionRecord->created_at
                    ];
                }

                $salesReceiptDataList->push($salesReceiptData);

            }else if($transaction['auto_generated'] == 1){
                $storeRecordIDs = [];

                foreach ($store_transactions as $store) {
                    if ($store['parentId'] == $transaction['id']) {
                        $storeRecordIDs[] = $store['id'];
                    }
                }

                $storeCardPayments = StoreCardPayment::whereIn('id', $storeRecordIDs)->get();

                foreach ($storeCardPayments as $storeCardPayment){

                    $storeOrder = StoreOrder::with('storeDetails', 'storeCustomer')->where('order_no', $storeCardPayment->store_order_no)->first();

                    $existingRecordStore = QuickbookRecord::where('order_id', $storeOrder->id)->where('from_tsr_module', 1)->first();

                    if ($existingRecordStore) {

                        $existingRecordStore->is_refund = $storeCardPayment->is_refund ?? 0;

                        $salesReceiptData = $existingRecordStore->toArray();
                        $salesReceiptData['line_items'] = json_decode($existingRecordStore->line_items, true) ?? [];

                    } else {

                        $orgName = strtolower(trim($storeOrder->storeDetails->organizationDetails->organization_name ?? ''));

                        $customer = $customers->first(function ($customer) use ($orgName) {
                            return strtolower(trim($customer->name)) === $orgName;
                        });

                        $customerID = $customer->id ?? null;

                        $payment_method_id = 43;

                        $refund_from_account_id = null;
                        $deposit_account_id = null;

                        if ($storeCardPayment->is_refund == 1) {
                            $refundFromAccount = $refundFromAccounts->firstWhere('name', '12000 Undiposited Funds');
                            $refund_from_account_id = $refundFromAccount->id ?? null;
                        }else{
                            $depositAccount = $depositAccounts->firstWhere('name', '12000 Undiposited Funds');
                            $deposit_account_id = $depositAccount->id ?? null;
                        }

                        $sales_rep = $storeOrder->storeDetails->userDetails->name ?? '';

                        $salesReceiptData = [
                            'payment_type'      => 'Card',
                            'record_id'         => $storeCardPayment->id,
                            'order_id'          => $storeOrder->id,
                            'customer_id'       => $customerID,
                            'email'             => $storeOrder->storeCustomer->email ?? '',
                            'send_later'        => 1,
                            'receipt_date'      => date('Y-m-d', strtotime($storeCardPayment->created_at)),
                            'billing_address'   => $this->formatStoreBillingAddress($storeOrder),
                            'shipping_address'  => $this->formatStoreShippingAddress($storeOrder),
                            'ship_via'          => '',
                            'shipping_date'     => null,
                            'tracking_no'       => '',
                            'location'          => '',
                            'po_number'         => '',
                            'sales_rep'         => $sales_rep,
                            'shipping_from'     => '891 4th St, San Rafael, CA 94901-3242',
                            'payment_method_id' => $payment_method_id,
                            'reference_no'      => $storeOrder->order_no,
                            'deposit_account_id'=> $deposit_account_id,
                            'refund_from_account_id' => $refund_from_account_id,
                            'from_tsr_module'   => 1,
                            'line_items'        => $storeCardPayment->is_refund == 1 ? $this->generateStoreRefundDefaultLineItems($storeOrder, $storeCardPayment) : $this->generateStoreDefaultLineItems($storeOrder, $storeCardPayment),
                            'amount'            => $storeCardPayment->total_amount,
                            'export_status'     => 0,
                            'is_refund'           => $storeCardPayment->is_refund ?? 0,
                            'transaction_created_at' => $storeCardPayment->created_at
                        ];
                    }

                    $salesReceiptDataList->push($salesReceiptData);

                }

            }

        }

        return view('pages.accounting.quickbooks.index', [
            'salesReceiptDataList' => $salesReceiptDataList,
            'customers'            => $customers,
            'paymentMethods'       => $paymentMethods,
            'depositAccounts'      => $depositAccounts,
            'refundFromAccounts'   => $refundFromAccounts,
            'locations'            => $locations,
            'lines'                => $lines,
            'receipt_no'           => QuickBooksService::generateReceiptNo(),
            'refund_receipt_no'    => QuickBooksService::generateRefundReceiptNo(),
        ]);
    }
    private function generateDefaultLineItems($order, $transaction, $type)
    {

        $returnArray = [];

        $el1 = [
                'product' => 'Team Sales Item',
                'sku' => '',
                'description' => $order->id,
                'qty' => 1,
                'rate' => $order->sub_total,
                'amount' => $order->sub_total,
                'tax' => 1,
                'class' => 'Encore Clothing:Team Sales',
            ];

        $el3 = [
                'product' => 'Shipping',
                'sku' => '',
                'description' => 'Shipping',
                'qty' => 1,
                'rate' => $order->shipping,
                'amount' => $order->shipping,
                'tax' => 0,
                'class' => 'Encore Clothing:Team Sales',
            ];

        $returnArray[] = $el1;

        if($order->artwork && (float) $order->artwork > 0){
            $el2 = [
                    'product' => 'Artwork',
                    'sku' => '',
                    'description' => 'Artwork',
                    'qty' => 1,
                    'rate' => $order->artwork,
                    'amount' => $order->artwork,
                    'tax' => 0,
                    'class' => 'Encore Clothing:Team Sales',
                ];

            $returnArray[] = $el2;
        }

        $returnArray[] = $el3;

        if($type == 'Card'){
            $el4 = [
                    'product' => 'Credit Card Processing Fee',
                    'sku' => '',
                    'description' => 'PLEASE DISREGARD AND PAY ONLY IF PAYING BY CASH OR CHECK',
                    'qty' => 1,
                    'rate' => $transaction->amount * 3 / 103,
                    'amount' => $transaction->amount * 3 / 103,
                    'tax' => 0,
                    'class' => 'Encore Clothing:Team Sales',
                ];

            $el5 = [
                    'product' => 'Authorize.Net Fee',
                    'sku' => '',
                    'description' => 'Authorize.Net Fee',
                    'qty' => 1,
                    'rate' => -($transaction->amount * 3 / 103),
                    'amount' => -($transaction->amount * 3 / 103),
                    'tax' => 0,
                    'class' => 'Encore Clothing:Team Sales',
                ];

            $returnArray[] = $el4;
            $returnArray[] = $el5;

        }else if($type == 'Paypal'){
            $el4 = [
                    'product' => 'Paypal fee',
                    'sku' => '',
                    'description' => 'PLEASE DISREGARD AND PAY ONLY IF PAYING BY CASH OR CHECK',
                    'qty' => 1,
                    'rate' => $order->processing_fee,
                    'amount' => $order->processing_fee,
                    'tax' => 0,
                    'class' => 'Encore Clothing:Team Sales',
                ];

            $el5 = [
                    'product' => 'Authorize.Net Fee',
                    'sku' => '',
                    'description' => 'Authorize.Net Fee',
                    'qty' => 1,
                    'rate' => -($order->processing_fee),
                    'amount' => -($order->processing_fee),
                    'tax' => 0,
                    'class' => 'Encore Clothing:Team Sales',
                ];

            $returnArray[] = $el4;
            $returnArray[] = $el5;

        }

        return $returnArray;

    }
    private function generateStoreDefaultLineItems($order, $transaction)
    {
        $returnArray = [];

        $returnArray[] = [
            'product' => 'Team Sales Item',
            'sku' => '',
            'description' => $order->id,
            'qty' => 1,
            'rate' => $order->sub_total,
            'amount' => $order->sub_total,
            'tax' => 1,
            'class' => 'Encore Clothing:Team Sales',
        ];

        if (!empty($order->handling_fee) && (float) $order->handling_fee > 0) {
            $returnArray[] = [
                'product' => 'Artwork',
                'sku' => '',
                'description' => 'Artwork',
                'qty' => 1,
                'rate' => $order->handling_fee,
                'amount' => $order->handling_fee,
                'tax' => 0,
                'class' => 'Encore Clothing:Team Sales',
            ];
        }

        $returnArray[] = [
            'product' => 'Shipping',
            'sku' => '',
            'description' => 'Shipping',
            'qty' => 1,
            'rate' => $order->shipping,
            'amount' => $order->shipping,
            'tax' => 0,
            'class' => 'Encore Clothing:Team Sales',
        ];

        $returnArray[] = [
            'product' => 'Credit Card Processing Fee',
            'sku' => '',
            'description' => 'PLEASE DISREGARD AND PAY ONLY IF PAYING BY CASH OR CHECK',
            'qty' => 1,
            'rate' => $transaction->processing_fee,
            'amount' => $transaction->processing_fee,
            'tax' => 0,
            'class' => 'Encore Clothing:Team Sales',
        ];

        $returnArray[] = [
            'product' => 'Authorize.Net Fee',
            'sku' => '',
            'description' => 'Authorize.Net Fee',
            'qty' => 1,
            'rate' => -((float) $transaction->processing_fee),
            'amount' => -((float) $transaction->processing_fee),
            'tax' => 0,
            'class' => 'Encore Clothing:Team Sales',
        ];

        return $returnArray;
    }
    private function generateStoreRefundDefaultLineItems($order, $transaction)
    {
        return [
            [
                'product' => 'Team Sales Item',
                'sku' => '',
                'description' => $order->order_no . ' - REFUND ($' . number_format($transaction->payment_amount, 2) . ')',
                'qty' => 1,
                'rate' => $transaction->payment_amount,
                'amount' => $transaction->payment_amount,
                'tax' => 1,
                'class' => 'Encore Clothing:Team Sales',
            ],
            [
                'product' => 'Authorize.Net Fee',
                'sku' => '',
                'description' => 'Authorize.Net Fee',
                'qty' => 1,
                'rate' => ($transaction->processing_fee),
                'amount' => ($transaction->processing_fee),
                'tax' => 0,
                'class' => 'Encore Clothing:Team Sales',
            ]
        ];
    }

    private function formatBillingAddress($order)
    {
        $c = $order->contactDetails;

        return implode("\n", array_filter([
            trim($c->first_name . ' ' . $c->last_name),
            $c->shipping_street,
            trim($c->shipping_city . ', ' . $c->shipping_state . ' ' . $c->shipping_zip),
            $c->shipping_country,
        ]));
    }

    private function formatShippingAddress($order)
    {
        $c = $order->contactDetails;

        return implode("\n", array_filter([
            trim($c->first_name . ' ' . $c->last_name),
            $order->street,
            trim($order->city . ', ' . $order->state . ' ' . $order->postal_code),
            $order->country,
        ]));
    }

    private function formatStoreBillingAddress($order)
    {
        $c = $order->storeCustomer;

        return implode("\n", array_filter([
            trim($c->first_name . ' ' . $c->last_name),
            $c->street,
            trim($c->city . ', ' . $c->state . ' ' . $c->postal_code),
            $c->country,
        ]));
    }

    private function formatStoreShippingAddress($order)
    {
        return implode("\n", array_filter([
            trim($order->first_name . ' ' . $order->last_name),
            $order->street,
            trim($order->city . ', ' . $order->state . ' ' . $order->postal_code),
            $order->country,
        ]));
    }

    /* ======================================
       EXPORT SALES RECEIPT
    ====================================== */

    public function importSalesReceipt(Request $request)
    {
        $data = $request->all();

        $exportStatus = (int) ($data['export_status'] ?? 0);
        $isRefund     = (int) ($data['is_refund'] ?? 0);

        $accountId = $isRefund === 1
            ? ($data['refund_from_account_id'] ?? null)
            : ($data['deposit_account_id'] ?? null);

        $quickbookRecord = QuickbookRecord::updateOrCreate(
            [
                'order_id'  => $data['order_id'],
                'record_id' => $data['record_id'],
            ],
            [
                'payment_type'           => $data['payment_type'] ?? null,
                'record_id'              => $data['record_id'],
                'is_refund'              => $isRefund,
                'transaction_created_at' => $data['transaction_created_at'] ?? null,
                'customer_id'            => $data['customer_id'] ?? null,
                'email'                  => $data['email'] ?? null,
                'send_later'             => $data['send_later'] ?? 1,
                'receipt_date'           => $data['receipt_date'] ?? null,
                'billing_address'        => $data['billing_address'] ?? null,
                'shipping_address'       => $data['shipping_address'] ?? null,
                'ship_via'               => $data['ship_via'] ?? null,
                'shipping_date'          => $data['shipping_date'] ?? null,
                'tracking_no'            => $data['tracking_no'] ?? null,
                'location'               => $data['location'] ?? null,
                'po_number'              => $data['po_number'] ?? null,
                'sales_rep'              => $data['sales_rep'] ?? null,
                'shipping_from'          => $data['shipping_from'] ?? null,
                'payment_method_id'      => $data['payment_method_id'] ?? null,
                'from_tsr_module'        => $data['from_tsr_module'] ?? null,
                'reference_no'           => $data['reference_no'] ?? null,
                'deposit_account_id'     => $accountId,
                'line_items'             => json_encode($data['items'] ?? []),
                'amount'                 => $data['amount'] ?? 0,
                'export_status'          => $exportStatus,
            ]
        );

        if ($exportStatus === 0) {
            return response()->json([
                'success' => true,
                'message' => $isRefund === 1
                    ? 'Refund receipt data saved successfully'
                    : 'Sales receipt data saved successfully',
            ]);
        }

        try {
            if (empty($data['items']) || !is_array($data['items'])) {
                throw new \Exception('No line items found.');
            }

            if (empty($data['customer_id'])) {
                throw new \Exception('Customer ID is required.');
            }

            if (empty($accountId)) {
                throw new \Exception(
                    $isRefund === 1
                        ? 'Refund From Account ID is required.'
                        : 'Deposit Account ID is required.'
                );
            }

            $qbItems   = QuickBooksService::getItems();
            $qbClasses = QuickBooksService::getLocations();

            $lineItems = [];

            foreach ($data['items'] as $item) {
                $productName = trim(strtolower($item['product'] ?? ''));

                if ($productName === '') {
                    throw new \Exception('Product name is required for each line item.');
                }

                $itemId = null;

                foreach ($qbItems as $qbItem) {
                    if (trim(strtolower($qbItem['Name'] ?? '')) === $productName) {
                        $itemId = $qbItem['Id'];
                        break;
                    }
                }

                if (!$itemId) {
                    throw new \Exception("Item '{$item['product']}' not found in QuickBooks.");
                }

                $classId = null;

                if (!empty($item['class'])) {
                    foreach ($qbClasses as $class) {
                        if (stripos($item['class'], $class->name) !== false) {
                            $classId = $class->id;
                            break;
                        }
                    }
                }

                $qty    = (float) ($item['qty'] ?? 1);
                $amount = (float) ($item['amount'] ?? 0);
                $rate   = isset($item['rate']) && $item['rate'] !== ''
                    ? (float) $item['rate']
                    : $amount;

                if ($qty <= 0) {
                    $qty = 1;
                }

                $detail = [
                    'ItemRef' => [
                        'value' => $itemId,
                    ],
                    'UnitPrice' => $rate,
                    'Qty' => $qty,
                    'TaxCodeRef' => isset($item['tax']) && $item['tax'] === 'on'
                        ? ['value' => 'TAX']
                        : ['value' => 'NON'],
                ];

                if ($classId) {
                    $detail['ClassRef'] = [
                        'value' => $classId,
                    ];
                }

                $lineItem = [
                    'DetailType' => 'SalesItemLineDetail',
                    'Amount' => $amount,
                    'SalesItemLineDetail' => $detail,
                ];

                if (!empty($item['description'])) {
                    $lineItem['Description'] = $item['description'];
                }

                $lineItems[] = $lineItem;
            }

            $commonPayload = [
                'CustomerRef' => [
                    'value' => $data['customer_id'],
                ],
                'TxnDate' => $data['receipt_date'],
                'Line' => $lineItems,
                'PrivateNote' => "Order ID: {$data['order_id']}, Email: {$data['email']}",
            ];

            if (!empty($data['reference_no'])) {
                $commonPayload['PaymentRefNum'] = $data['reference_no'];
            }

            if ($isRefund === 1) {
                $receiptPayload = [
                    'CustomerRef' => [
                        'value' => (string) $data['customer_id'],
                    ],
                    'TxnDate' => $data['receipt_date'],
                    'Line' => $lineItems,

                    // IMPORTANT: RefundReceipt uses DepositToAccountRef
                    // Do not use RefundFromAccountRef
                    'DepositToAccountRef' => [
                        'value' => (string) $data['refund_from_account_id'],
                    ],

                    'PaymentMethodRef' => [
                        'value' => (string) $data['payment_method_id'],
                    ],

                    'PrivateNote' => "Order ID: {$data['order_id']}, Email: {$data['email']}",
                    'DocNumber' => (string) QuickBooksService::generateRefundReceiptNo(),
                ];

                \Log::info('QBO RefundReceipt Payload', $receiptPayload);

                $receipt = QuickBooksService::createRefundReceipt($receiptPayload);
                $qbTxn   = $receipt['RefundReceipt'] ?? [];

                $successMessage = 'Refund receipt imported successfully';
            } else {
                $receiptPayload = array_merge($commonPayload, [
                    'DepositToAccountRef' => [
                        'value' => $accountId,
                    ],
                    'PaymentMethodRef' => [
                        'value' => $data['payment_method_id'],
                    ],
                    'DocNumber' => QuickBooksService::generateReceiptNo(),
                ]);

                $receipt = QuickBooksService::createSalesReceipt($receiptPayload);
                $qbTxn   = $receipt['SalesReceipt'] ?? [];

                $successMessage = 'Sales receipt imported successfully';
            }

            $quickbookRecord->update([
                'export_status'    => 1,
                'sales_receipt_id' => $qbTxn['Id'] ?? null,
                'qb_doc_number'    => $qbTxn['DocNumber'] ?? null,
                'qb_sync_token'    => $qbTxn['SyncToken'] ?? null,
                'qb_raw_response'  => json_encode($receipt),
                'error_message'    => null,
            ]);

            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'receipt' => $receipt,
            ]);
        } catch (\Exception $e) {
            $quickbookRecord->update([
                'export_status' => 2,
                'error_message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }
    public function AutoSyncToQuickbook()
    {
        $fromDate = '2026-01-01 00:00:00';

        $transactions = [];
        $exportedRecords = [];
        $emailSent = false;

        $scanned = 0;
        $imported = 0;
        $skipped = 0;
        $failed = 0;

        /*
        |--------------------------------------------------------------------------
        | Load Card Payments
        |--------------------------------------------------------------------------
        */

        $cardPayments = PaymentLog::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($cardPayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Card',
                'auto_generated' => 0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load Check Payments
        |--------------------------------------------------------------------------
        */

        $checkPayments = CheckPayment::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($checkPayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Check',
                'auto_generated' => 0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load Venmo Payments
        |--------------------------------------------------------------------------
        */

        $venmoPayments = VenmoPayment::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($venmoPayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Venmo',
                'auto_generated' => 0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load Paypal Payments
        |--------------------------------------------------------------------------
        */

        $paypalPayments = PaypalPayment::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($paypalPayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Paypal',
                'auto_generated' => 0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load Other Payments
        |--------------------------------------------------------------------------
        */

        $otherPayments = OtherPayment::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($otherPayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Other',
                'auto_generated' => 0,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load Store Card Payments and Refunds
        |--------------------------------------------------------------------------
        */

        $storePayments = StoreCardPayment::where(
            'created_at',
            '>=',
            $fromDate
        )->get();

        foreach ($storePayments as $payment) {
            $transactions[] = [
                'id' => $payment->id,
                'type' => 'Card',
                'auto_generated' => 1,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Load QuickBooks Data
        |--------------------------------------------------------------------------
        */

        $customers = collect(QuickBooksService::getCustomers());

        $paymentMethods = collect(
            QuickBooksService::getPaymentMethods()
        );

        /*
        |--------------------------------------------------------------------------
        | Process Transactions
        |--------------------------------------------------------------------------
        */

        foreach ($transactions as $transaction) {

            $scanned++;

            try {

                /*
                |--------------------------------------------------------------------------
                | Normal Payments
                |--------------------------------------------------------------------------
                */

                if ($transaction['auto_generated'] == 0) {

                    $transactionRecord = null;

                    switch ($transaction['type']) {
                        case 'Card':
                            $transactionRecord = PaymentLog::find(
                                $transaction['id']
                            );
                            break;

                        case 'Check':
                            $transactionRecord = CheckPayment::find(
                                $transaction['id']
                            );
                            break;

                        case 'Venmo':
                            $transactionRecord = VenmoPayment::find(
                                $transaction['id']
                            );
                            break;

                        case 'Paypal':
                            $transactionRecord = PaypalPayment::find(
                                $transaction['id']
                            );
                            break;

                        case 'Other':
                            $transactionRecord = OtherPayment::find(
                                $transaction['id']
                            );
                            break;
                    }

                    if (!$transactionRecord) {
                        $failed++;

                        \Log::warning(
                            'QuickBooks payment record not found',
                            [
                                'type' => $transaction['type'],
                                'record_id' => $transaction['id'],
                            ]
                        );

                        continue;
                    }

                    $order = Order::with(
                        'organizationDetails',
                        'contactDetails',
                        'userDetails'
                    )->find($transactionRecord->order_id);

                    if (!$order) {
                        $failed++;

                        \Log::warning(
                            'QuickBooks order not found',
                            [
                                'type' => $transaction['type'],
                                'record_id' => $transactionRecord->id,
                                'order_id' => $transactionRecord->order_id,
                            ]
                        );

                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Find Existing QuickBooks Record
                    |--------------------------------------------------------------------------
                    */

                    $existingRecord = QuickbookRecord::where(
                        'order_id',
                        $order->id
                    )
                        ->where(
                            'record_id',
                            $transactionRecord->id
                        )
                        ->where(
                            'payment_type',
                            $transaction['type']
                        )
                        ->where('from_tsr_module', 0)
                        ->where('is_refund', 0)
                        ->first();

                    /*
                    |--------------------------------------------------------------------------
                    | Skip Already Exported Record
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $existingRecord &&
                        $existingRecord->export_status == 1
                    ) {
                        $skipped++;
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Use Saved QuickBooks Record
                    |--------------------------------------------------------------------------
                    |
                    | This includes:
                    | export_status = 0 : saved only
                    | export_status = 2 : previous export failed
                    |
                    */

                    if ($existingRecord) {

                        $items = json_decode(
                            $existingRecord->line_items,
                            true
                        ) ?? [];

                        foreach ($items as $key => $item) {
                            if (!empty($item['tax'])) {
                                $items[$key]['tax'] = 'on';
                            } else {
                                unset($items[$key]['tax']);
                            }
                        }

                        $data = [
                            'payment_type' =>
                                $existingRecord->payment_type
                                ?: $transaction['type'],

                            'record_id' =>
                                $existingRecord->record_id,

                            'order_id' =>
                                $existingRecord->order_id,

                            'customer_id' =>
                                $existingRecord->customer_id ?: 8853,

                            'email' =>
                                $existingRecord->email ?? '',

                            'send_later' =>
                                $existingRecord->send_later ?? 1,

                            'receipt_date' =>
                                $existingRecord->receipt_date
                                ?: date(
                                    'Y-m-d',
                                    strtotime(
                                        $transactionRecord->created_at
                                    )
                                ),

                            'billing_address' =>
                                $existingRecord->billing_address,

                            'shipping_address' =>
                                $existingRecord->shipping_address,

                            'ship_via' =>
                                $existingRecord->ship_via ?? '',

                            'shipping_date' =>
                                $existingRecord->shipping_date,

                            'tracking_no' =>
                                $existingRecord->tracking_no ?? '',

                            'location' =>
                                $existingRecord->location ?? '',

                            'po_number' =>
                                $existingRecord->po_number ?? '',

                            'sales_rep' =>
                                $existingRecord->sales_rep ?? '',

                            'shipping_from' =>
                                $existingRecord->shipping_from
                                ?: '891 4th St, San Rafael, CA 94901-3242',

                            'payment_method_id' =>
                                $existingRecord->payment_method_id
                                ?: 43,

                            'reference_no' =>
                                $existingRecord->reference_no
                                ?: $order->order_no,

                            'deposit_account_id' =>
                                $existingRecord->deposit_account_id
                                ?: 148,

                            'from_tsr_module' => 0,

                            'items' => $items,

                            'amount' =>
                                $existingRecord->amount
                                ?? $transactionRecord->amount,

                            'export_status' => 1,

                            'is_refund' => 0,

                            'transaction_created_at' =>
                                $existingRecord
                                    ->transaction_created_at
                                ?: $transactionRecord->created_at,
                        ];

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | Generate New QuickBooks Record
                        |--------------------------------------------------------------------------
                        */

                        $orgName = strtolower(trim(
                            $order
                                ->organizationDetails
                                ->organization_name ?? ''
                        ));

                        $customer = $customers->first(
                            function ($customer) use ($orgName) {
                                return strtolower(trim(
                                    $customer->name ?? ''
                                )) === $orgName;
                            }
                        );

                        // Default QuickBooks customer ID.
                        $customerID = $customer->id ?? 8853;

                        $type = strtolower(trim(
                            $transaction['type']
                        ));

                        $paymentMethod = $paymentMethods->first(
                            function ($method) use ($type) {
                                return strtolower(trim(
                                    $method->name ?? ''
                                )) == $type;
                            }
                        );

                        $paymentMethodID =
                            $paymentMethod->id ?? 43;

                        $items = $this->generateDefaultLineItems(
                            $order,
                            $transactionRecord,
                            $transaction['type']
                        );

                        foreach ($items as $key => $item) {
                            if (!empty($item['tax'])) {
                                $items[$key]['tax'] = 'on';
                            } else {
                                unset($items[$key]['tax']);
                            }
                        }

                        $data = [
                            'payment_type' =>
                                $transaction['type'],

                            'record_id' =>
                                $transactionRecord->id,

                            'order_id' =>
                                $order->id,

                            'customer_id' =>
                                $customerID,

                            'email' =>
                                $order->contactDetails->email ?? '',

                            'send_later' => 1,

                            'receipt_date' => date(
                                'Y-m-d',
                                strtotime(
                                    $transactionRecord->created_at
                                )
                            ),

                            'billing_address' =>
                                $this->formatBillingAddress($order),

                            'shipping_address' =>
                                $this->formatShippingAddress($order),

                            'ship_via' => '',
                            'shipping_date' => null,
                            'tracking_no' => '',
                            'location' => '',
                            'po_number' => '',

                            'sales_rep' =>
                                $order->userDetails->name ?? '',

                            'shipping_from' =>
                                '891 4th St, San Rafael, CA 94901-3242',

                            'payment_method_id' =>
                                $paymentMethodID,

                            'reference_no' =>
                                $order->order_no,

                            // QuickBooks Deposit To account.
                            'deposit_account_id' => 148,

                            'from_tsr_module' => 0,

                            'items' => $items,

                            'amount' =>
                                $transactionRecord->amount,

                            'export_status' => 1,

                            'is_refund' => 0,

                            'transaction_created_at' =>
                                $transactionRecord->created_at,
                        ];
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Save and Export Using Existing Function
                    |--------------------------------------------------------------------------
                    */

                    $request = Request::create(
                        '/quickbooks/import-sales-receipt',
                        'POST',
                        $data
                    );

                    $response = $this->importSalesReceipt(
                        $request
                    );

                    $result = $response->getData(true);

                    if ($result['success'] ?? false) {

                        $imported++;

                        /*
                        |--------------------------------------------------------------------------
                        | Get Exported QuickBooks Record
                        |--------------------------------------------------------------------------
                        */

                        $quickbookRecord = QuickbookRecord::where(
                            'order_id',
                            $order->id
                        )
                            ->where(
                                'record_id',
                                $transactionRecord->id
                            )
                            ->where(
                                'payment_type',
                                $transaction['type']
                            )
                            ->where('from_tsr_module', 0)
                            ->where('is_refund', 0)
                            ->first();

                        /*
                        |--------------------------------------------------------------------------
                        | Generate Receipt View Link
                        |--------------------------------------------------------------------------
                        */

                        $viewTransactions = [
                            [
                                'id' => $transactionRecord->id,
                                'type' => $transaction['type'],
                                'auto_generated' => 0,
                            ],
                        ];

                        $viewLink = url('/import-to-quickbooks')
                            . '?'
                            . http_build_query([
                                'transactions' => json_encode(
                                    $viewTransactions
                                ),
                                'store_transactions' => json_encode([]),
                            ]);

                        /*
                        |--------------------------------------------------------------------------
                        | Add Exported Details for Email
                        |--------------------------------------------------------------------------
                        */

                        $exportedRecords[] = [
                            'order_id' => $order->id,
                            'order_no' => $order->order_no,
                            'organization_name' =>
                                $order
                                    ->organizationDetails
                                    ->organization_name
                                ?? '-',

                            'record_id' => $transactionRecord->id,
                            'payment_type' => $transaction['type'],
                            'receipt_type' => 'Sales Receipt',
                            'amount' => $data['amount'] ?? 0,
                            'receipt_date' => $data['receipt_date'] ?? '',
                            'qb_doc_number' =>
                                $quickbookRecord->qb_doc_number ?? '-',

                            'qb_transaction_id' =>
                                $quickbookRecord->sales_receipt_id ?? '-',

                            'view_link' => $viewLink,
                        ];

                    } else {

                        $failed++;

                        \Log::error(
                            'QuickBooks automatic import failed',
                            [
                                'type' => $transaction['type'],
                                'record_id' =>
                                    $transactionRecord->id,
                                'order_id' => $order->id,
                                'error' =>
                                    $result['error']
                                    ?? 'Unknown error',
                            ]
                        );
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | Store Payments and Refunds
                |--------------------------------------------------------------------------
                */

                if ($transaction['auto_generated'] == 1) {

                    $storeCardPayment = StoreCardPayment::find(
                        $transaction['id']
                    );

                    if (!$storeCardPayment) {
                        $failed++;

                        \Log::warning(
                            'QuickBooks store payment not found',
                            [
                                'record_id' =>
                                    $transaction['id'],
                            ]
                        );

                        continue;
                    }

                    $storeOrder = StoreOrder::with(
                        'storeDetails.organizationDetails',
                        'storeDetails.userDetails',
                        'storeCustomer'
                    )
                        ->where(
                            'order_no',
                            $storeCardPayment->store_order_no
                        )
                        ->first();

                    if (!$storeOrder) {
                        $failed++;

                        \Log::warning(
                            'QuickBooks store order not found',
                            [
                                'record_id' =>
                                    $storeCardPayment->id,

                                'store_order_no' =>
                                    $storeCardPayment
                                        ->store_order_no,
                            ]
                        );

                        continue;
                    }

                    $isRefund =
                        $storeCardPayment->is_refund ?? 0;

                    /*
                    |--------------------------------------------------------------------------
                    | Find Existing Store QuickBooks Record
                    |--------------------------------------------------------------------------
                    */

                    $existingRecord = QuickbookRecord::where(
                        'order_id',
                        $storeOrder->id
                    )
                        ->where(
                            'record_id',
                            $storeCardPayment->id
                        )
                        ->where(
                            'payment_type',
                            $transaction['type']
                        )
                        ->where('from_tsr_module', 1)
                        ->where('is_refund', $isRefund)
                        ->first();

                    /*
                    |--------------------------------------------------------------------------
                    | Skip Already Exported Store Record
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $existingRecord &&
                        $existingRecord->export_status == 1
                    ) {
                        $skipped++;
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Use Saved Store QuickBooks Record
                    |--------------------------------------------------------------------------
                    */

                    if ($existingRecord) {

                        $items = json_decode(
                            $existingRecord->line_items,
                            true
                        ) ?? [];

                        foreach ($items as $key => $item) {
                            if (!empty($item['tax'])) {
                                $items[$key]['tax'] = 'on';
                            } else {
                                unset($items[$key]['tax']);
                            }
                        }

                        $data = [
                            'payment_type' =>
                                $existingRecord->payment_type
                                ?: $transaction['type'],

                            'record_id' =>
                                $existingRecord->record_id,

                            'order_id' =>
                                $existingRecord->order_id,

                            'customer_id' =>
                                $existingRecord->customer_id  ?? 8853,

                            'email' =>
                                $existingRecord->email ?? '',

                            'send_later' =>
                                $existingRecord->send_later ?? 1,

                            'receipt_date' =>
                                $existingRecord->receipt_date
                                ?: date(
                                    'Y-m-d',
                                    strtotime(
                                        $storeCardPayment->created_at
                                    )
                                ),

                            'billing_address' =>
                                $existingRecord->billing_address,

                            'shipping_address' =>
                                $existingRecord->shipping_address,

                            'ship_via' =>
                                $existingRecord->ship_via ?? '',

                            'shipping_date' =>
                                $existingRecord->shipping_date,

                            'tracking_no' =>
                                $existingRecord->tracking_no ?? '',

                            'location' =>
                                $existingRecord->location ?? '',

                            'po_number' =>
                                $existingRecord->po_number ?? '',

                            'sales_rep' =>
                                $existingRecord->sales_rep ?? '',

                            'shipping_from' =>
                                $existingRecord->shipping_from
                                ?: '891 4th St, San Rafael, CA 94901-3242',

                            'payment_method_id' =>
                                $existingRecord->payment_method_id
                                ?: 43,

                            'reference_no' =>
                                $existingRecord->reference_no
                                ?: $storeOrder->order_no,

                            /*
                            * importSalesReceipt stores both sales and
                            * refund account values in deposit_account_id.
                            */
                            'deposit_account_id' =>
                                $existingRecord->deposit_account_id
                                ?: 148,

                            'refund_from_account_id' =>
                                $existingRecord->deposit_account_id
                                ?: 148,

                            'from_tsr_module' => 1,

                            'items' => $items,

                            'amount' =>
                                $existingRecord->amount
                                ?? $storeCardPayment->total_amount,

                            'export_status' => 1,

                            'is_refund' => $isRefund,

                            'transaction_created_at' =>
                                $existingRecord
                                    ->transaction_created_at
                                ?: $storeCardPayment->created_at,
                        ];

                    } else {

                        /*
                        |--------------------------------------------------------------------------
                        | Generate New Store QuickBooks Record
                        |--------------------------------------------------------------------------
                        */

                        $orgName = strtolower(trim(
                            $storeOrder
                                ->storeDetails
                                ->organizationDetails
                                ->organization_name ?? ''
                        ));

                        $customer = $customers->first(
                            function ($customer) use ($orgName) {
                                return strtolower(trim(
                                    $customer->name ?? ''
                                )) === $orgName;
                            }
                        );

                        // Default QuickBooks customer ID.
                        $customerID = $customer->id  ?? 8853;

                        $type = strtolower(trim(
                            $transaction['type']
                        ));

                        $paymentMethod = $paymentMethods->first(
                            function ($method) use ($type) {
                                return strtolower(trim(
                                    $method->name ?? ''
                                )) == $type;
                            }
                        );

                        $paymentMethodID =
                            $paymentMethod->id ?? 43;

                        if ($isRefund == 1) {
                            $items = $this
                                ->generateStoreRefundDefaultLineItems(
                                    $storeOrder,
                                    $storeCardPayment
                                );
                        } else {
                            $items = $this
                                ->generateStoreDefaultLineItems(
                                    $storeOrder,
                                    $storeCardPayment
                                );
                        }

                        foreach ($items as $key => $item) {
                            if (!empty($item['tax'])) {
                                $items[$key]['tax'] = 'on';
                            } else {
                                unset($items[$key]['tax']);
                            }
                        }

                        $data = [
                            'payment_type' =>
                                $transaction['type'],

                            'record_id' =>
                                $storeCardPayment->id,

                            'order_id' =>
                                $storeOrder->id,

                            'customer_id' =>
                                $customerID,

                            'email' =>
                                $storeOrder
                                    ->storeCustomer
                                    ->email ?? '',

                            'send_later' => 1,

                            'receipt_date' => date(
                                'Y-m-d',
                                strtotime(
                                    $storeCardPayment->created_at
                                )
                            ),

                            'billing_address' =>
                                $this->formatStoreBillingAddress(
                                    $storeOrder
                                ),

                            'shipping_address' =>
                                $this->formatStoreShippingAddress(
                                    $storeOrder
                                ),

                            'ship_via' => '',
                            'shipping_date' => null,
                            'tracking_no' => '',
                            'location' => '',
                            'po_number' => '',

                            'sales_rep' =>
                                $storeOrder
                                    ->storeDetails
                                    ->userDetails
                                    ->name ?? '',

                            'shipping_from' =>
                                '891 4th St, San Rafael, CA 94901-3242',

                            'payment_method_id' =>
                                $paymentMethodID,

                            'reference_no' =>
                                $storeOrder->order_no,

                            // Account ID 148 for sales.
                            'deposit_account_id' => 148,

                            // Account ID 148 for refunds.
                            'refund_from_account_id' => 148,

                            'from_tsr_module' => 1,

                            'items' => $items,

                            'amount' =>
                                $storeCardPayment->total_amount,

                            'export_status' => 1,

                            'is_refund' => $isRefund,

                            'transaction_created_at' =>
                                $storeCardPayment->created_at,
                        ];
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Save and Export Store Record
                    |--------------------------------------------------------------------------
                    */

                    $request = Request::create(
                        '/quickbooks/import-sales-receipt',
                        'POST',
                        $data
                    );

                    $response = $this->importSalesReceipt(
                        $request
                    );

                    $result = $response->getData(true);

                    if ($result['success'] ?? false) {

                        $imported++;

                        /*
                        |--------------------------------------------------------------------------
                        | Get Exported Store QuickBooks Record
                        |--------------------------------------------------------------------------
                        */

                        $quickbookRecord = QuickbookRecord::where(
                            'order_id',
                            $storeOrder->id
                        )
                            ->where(
                                'record_id',
                                $storeCardPayment->id
                            )
                            ->where('payment_type', 'Card')
                            ->where('from_tsr_module', 1)
                            ->where('is_refund', $isRefund)
                            ->first();

                        /*
                        |--------------------------------------------------------------------------
                        | Generate Store Receipt View Link
                        |--------------------------------------------------------------------------
                        |
                        | For a single store record, the payment ID is used as both the
                        | transaction ID and parent ID.
                        |
                        */

                        $viewTransactions = [
                            [
                                'id' => $storeCardPayment->id,
                                'type' => 'Card',
                                'auto_generated' => 1,
                            ],
                        ];

                        $viewStoreTransactions = [
                            [
                                'id' => $storeCardPayment->id,
                                'parentId' => $storeCardPayment->id,
                            ],
                        ];

                        $viewLink = url('/import-to-quickbooks')
                            . '?'
                            . http_build_query([
                                'transactions' => json_encode(
                                    $viewTransactions
                                ),
                                'store_transactions' => json_encode(
                                    $viewStoreTransactions
                                ),
                            ]);

                        /*
                        |--------------------------------------------------------------------------
                        | Add Exported Details for Email
                        |--------------------------------------------------------------------------
                        */

                        $exportedRecords[] = [
                            'order_id' => $storeOrder->id,
                            'order_no' => $storeOrder->order_no,

                            'organization_name' =>
                                $storeOrder
                                    ->storeDetails
                                    ->organizationDetails
                                    ->organization_name
                                ?? '-',

                            'record_id' => $storeCardPayment->id,
                            'payment_type' => 'Card',

                            'receipt_type' => $isRefund == 1
                                ? 'Refund Receipt'
                                : 'Sales Receipt',

                            'amount' => $data['amount'] ?? 0,
                            'receipt_date' => $data['receipt_date'] ?? '',

                            'qb_doc_number' =>
                                $quickbookRecord->qb_doc_number ?? '-',

                            'qb_transaction_id' =>
                                $quickbookRecord->sales_receipt_id ?? '-',

                            'view_link' => $viewLink,
                        ];

                    } else {

                        $failed++;

                        \Log::error(
                            'QuickBooks store automatic import failed',
                            [
                                'type' => $transaction['type'],
                                'record_id' =>
                                    $storeCardPayment->id,
                                'order_id' =>
                                    $storeOrder->id,
                                'is_refund' => $isRefund,
                                'error' =>
                                    $result['error']
                                    ?? 'Unknown error',
                            ]
                        );
                    }
                }

            } catch (\Throwable $exception) {

                $failed++;

                report($exception);

                \Log::error(
                    'QuickBooks automatic sync exception',
                    [
                        'transaction' => $transaction,
                        'error' => $exception->getMessage(),
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Send QuickBooks Export Summary Email
        |--------------------------------------------------------------------------
        */

        if (count($exportedRecords) > 0) {

            try {

                email_Notify()->sendEmailFromTemplate(
                    'key_email_quickbooks_auto_sync_report',
                    [
                        'sync_date' => now()->format('m/d/Y h:i A'),
                        'scanned_count' => $scanned,
                        'exported_count' => count($exportedRecords),
                        'imported_count' => $imported,
                        'skipped_count' => $skipped,
                        'failed_count' => $failed,

                        // Send only the array.
                        'exported_records' => $exportedRecords,
                    ]
                );

                $emailSent = true;

            } catch (\Throwable $exception) {

                report($exception);

                \Log::error(
                    'QuickBooks auto-sync report email failed',
                    [
                        'error' => $exception->getMessage(),
                    ]
                );
            }
        }

        return [
            'scanned' => $scanned,
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }
}
