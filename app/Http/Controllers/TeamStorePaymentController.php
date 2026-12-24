<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Crypt;
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;
use Carbon\Carbon;
use App\Models\StoreOrder;
use App\Models\StoreCardPayment;
use App\Models\Store;
use App\Models\StoreCustomer;
use Illuminate\Support\Facades\Mail;
use App\Models\StoreOrderReceipt;
use App\Models\StoreCoupon;

class TeamStorePaymentController extends Controller
{
    private $smptEncryption = 'SSL';
    private $smptPort = '465';
    private $smptHost = 'mail.encr.co';
    private $mailUsername = 'info@encr.co';
    private $mailPassword = 'Encr.co@ec123';

    public function CustomerOnlinePayment($payment_details)
    {
        // Fetch store order with related details
        $store_order = StoreOrder::where('id', $payment_details['store_order_id'])
            ->with('playerDetails', 'CustomerDetails')
            ->first();

        if (!$store_order || !$store_order->CustomerDetails) {
            return redirect()->back()->with('error', 'Order or Customer details not found.');
        }

        $store_payment = new StoreCardPayment();

        // if payment amount is zero or less, skip payment gateway and directly mark as paid with zero amount

        if ($payment_details['total_amount'] <= 0 && $store_order->store_id == 105) {
            $store_payment->store_id = $store_order->store_id;
            $store_payment->store_order_no = $store_order->order_no;
            $store_payment->card_owner = $store_order->CustomerDetails->first_name . ' ' . $store_order->CustomerDetails->last_name;
            $store_payment->payment_amount = 0;
            $store_payment->processing_fee = 0;
            $store_payment->total_amount = 0;
            $store_payment->is_success = 1;
            $store_payment->transaction_id = 'ZERO_PAYMENT';
            $store_payment->save();

            StoreOrder::where('id', $store_order->id)->update([
                'paid_invoice_amount' => 0,
                'paid_processing_fee' => 0,
                'paid_amount' => 0,
                'is_payment_success' => 1,
                'active' => 1,
            ]);

            $message_text = "Order updated successfully with zero payment.";
            return response()->json(['message' => $message_text, 'status' => 'success']);
        }

        $gateway = getPaymentGatewayConfig();

        $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $merchantAuthentication->setName($gateway['login_id']);
        $merchantAuthentication->setTransactionKey($gateway['transaction_key']);

        /* Sandbox Payment Gateway Credentials (Commented out)
        $merchantAuthentication->setName('8pB92xhZck');
        $merchantAuthentication->setTransactionKey('3473R69RQj3f3UnV');
*/
        /* Live Payment Gateway Credentials (Commented out) */
        // $merchantAuthentication->setName('2gEXK4Vvt54');
        // $merchantAuthentication->setTransactionKey('9X8bxT5z9U45uDCT');


        // Set transaction reference ID
        $refId = 'ref' . time();
        $cardNumber = preg_replace('/\s+/', '', $payment_details['card_number']);

        // Create the payment data for a credit card
        $creditCard = new AnetAPI\CreditCardType();
        $creditCard->setCardNumber($cardNumber);
        $creditCard->setExpirationDate($payment_details['expiration']['year'] . "-" . $payment_details['expiration']['month']);
        $creditCard->setCardCode($payment_details['cvv']);

        // Add the payment data to a paymentType object
        $paymentOne = new AnetAPI\PaymentType();
        $paymentOne->setCreditCard($creditCard);

        // Fetch customer details
        $customer = $store_order->CustomerDetails;

        // Create order information
        $order = new AnetAPI\OrderType();
        $order->setInvoiceNumber($store_order->id);
        $order->setDescription("Store Order ".$store_order->order_no." Payment");

        // Set Billing Address
        $customerAddress = new AnetAPI\CustomerAddressType();
        $customerAddress->setFirstName($customer->first_name);
        $customerAddress->setLastName($customer->last_name);
        $customerAddress->setAddress($customer->street);
        $customerAddress->setCity($customer->city);
        $customerAddress->setState($customer->state);
        $customerAddress->setZip($customer->postal_code);
        $customerAddress->setCountry($customer->country);
        $customerAddress->setPhoneNumber($customer->phone_number);

        // Set Shipping Address (using same as billing in this case)
        $customerShipping = new AnetAPI\CustomerAddressType();
        $customerShipping->setFirstName($customer->first_name);
        $customerShipping->setLastName($customer->last_name);
        $customerShipping->setAddress($customer->street);
        $customerShipping->setCity($customer->city);
        $customerShipping->setState($customer->state);
        $customerShipping->setZip($customer->postal_code);
        $customerShipping->setCountry($customer->country);

        // Customer Data
        $customerData = new AnetAPI\CustomerDataType();
        $customerData->setType("individual");
        $customerData->setId($customer->id);
        $customerData->setEmail($customer->email);

        // Create Transaction Request
        $transactionRequestType = new AnetAPI\TransactionRequestType();
        $transactionRequestType->setTransactionType("authCaptureTransaction");
        $transactionRequestType->setAmount($payment_details['total_amount']);
        $transactionRequestType->setOrder($order);
        $transactionRequestType->setPayment($paymentOne);
        $transactionRequestType->setBillTo($customerAddress);
        $transactionRequestType->setShipTo($customerShipping);
        $transactionRequestType->setCustomer($customerData);

        // Assemble Transaction Request
        $requests = new AnetAPI\CreateTransactionRequest();
        $requests->setMerchantAuthentication($merchantAuthentication);
        $requests->setRefId($refId);
        $requests->setTransactionRequest($transactionRequestType);

        // Execute API Call
        $controller = new AnetController\CreateTransactionController($requests);
        $response = $controller->executeWithApiResponse($gateway['environment']); // SANDBOX PRODUCTION

        // Save initial payment record with pending status

        $store_payment->store_id = $store_order->store_id;
        $store_payment->store_order_no = $store_order->order_no;
        $store_payment->card_owner = $payment_details['owner'];
        $store_payment->payment_amount = $payment_details['order_total'];
        $store_payment->processing_fee = $payment_details['card_processing_fee'];
        $store_payment->total_amount = $payment_details['total_amount'];
        $store_payment->is_success = 0;
        $store_payment->save();

        $paymentReceiptData = [
            'order_id' => $store_order->id,
            'store_id' => $store_order->store_id,
            'customer_id' => $customer->id,
            'transaction_record_id' => $store_payment->id,
        ];


        if ($response != null) {
            $tresponse = $response->getTransactionResponse();

            /*
            * IMPORTANT:
            * Authorize.Net can sometimes return top-level resultCode = Error,
            * but transactionResponse.responseCode = 1 means the payment is approved.
            * So always check transaction response first.
            */
            if (
                $tresponse != null &&
                $tresponse->getResponseCode() == '1' &&
                $tresponse->getMessages() != null
            ) {
                // Payment Success
                $message_text = $tresponse->getMessages()[0]->getDescription() . " Order #: " . $store_order->order_no;

                $store_payment->transaction_id = $tresponse->getTransId();
                $store_payment->is_success = 1;
                $store_payment->save();

                $baseQuery = StoreCardPayment::where('store_order_no', $store_order->order_no)
                    ->where('is_success', 1);

                $paidAmount = (clone $baseQuery)
                    ->where('is_refund', 0)
                    ->sum('payment_amount');

                $refundAmount = (clone $baseQuery)
                    ->where('is_refund', 1)
                    ->sum('payment_amount');

                $paidTotal = $paidAmount - $refundAmount;

                StoreOrder::where('id', $store_order->id)->update([
                    'paid_invoice_amount' => $paidTotal,
                    'paid_processing_fee' => $payment_details['card_processing_fee'],
                    'paid_amount' => $paidTotal + $payment_details['card_processing_fee'],
                    'is_payment_success' => 1,
                    'active' => 1,
                ]);

                $this->emailPaymentReceipt($paymentReceiptData);

                return response()->json([
                    'message' => $message_text,
                    'status' => 'success'
                ]);
            }

            /*
            * Transaction-level error.
            * Example: card declined, invalid card number, CVV issue, etc.
            */
            if ($tresponse != null && $tresponse->getErrors() != null) {
                $message_text = $tresponse->getErrors()[0]->getErrorText();

                return response()->json([
                    'message' => $message_text,
                    'status' => 'error'
                ]);
            }

            /*
            * API-level error.
            * Example: invalid field, authentication issue, invalid request format, etc.
            */
            if ($response->getMessages() != null && $response->getMessages()->getMessage() != null) {
                $message_text = $response->getMessages()->getMessage()[0]->getText();

                return response()->json([
                    'message' => $message_text,
                    'status' => 'error'
                ]);
            }

            /*
            * Fallback error.
            */
            return response()->json([
                'message' => 'Payment failed. Please try again.',
                'status' => 'error'
            ]);
        } else {
            // No Response from API
            return response()->json([
                'message' => 'No response from payment gateway.',
                'status' => 'error'
            ]);
        }
    }

    public function getTransactionDetails($transactionID)
    {
        $transaction_details = StoreCardPayment::where('transaction_id', $transactionID)->first();
        // Set up merchant authentication
        $gateway = getPaymentGatewayConfig();

        $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $merchantAuthentication->setName($gateway['login_id']);
        $merchantAuthentication->setTransactionKey($gateway['transaction_key']);

        /* Sandbox Payment Gateway Credentials (Commented out)
        $merchantAuthentication->setName('8pB92xhZck');
        $merchantAuthentication->setTransactionKey('3473R69RQj3f3UnV');
*/
        /* Live Payment Gateway Credentials (Commented out) */
        // $merchantAuthentication->setName('2gEXK4Vvt54');
        // $merchantAuthentication->setTransactionKey('9X8bxT5z9U45uDCT');

        // Create the request object
        $request = new AnetAPI\GetTransactionDetailsRequest();
        $request->setMerchantAuthentication($merchantAuthentication);
        $request->setTransId($transactionID); // Set the Transaction ID

        // Create the controller and get the response
        $controller = new AnetController\GetTransactionDetailsController($request);
        $response = $controller->executeWithApiResponse($gateway['environment']); // SANDBOX PRODUCTION

        // Handle response
        if ($response != null && $response->getMessages() && $response->getMessages()->getResultCode() == "Ok") {
            $transaction = $response->getTransaction();

            return response()->json([
                'success' => true,
                'data' => $transaction,
                'transaction_details' => $transaction_details,
            ]);

        } else {
            $errorMessage = $response && $response->getMessages()
                ? $response->getMessages()->getMessage()[0]->getText()
                : 'Failed to retrieve transaction details.';

            return response()->json([
                'error' => true,
                'message' => $errorMessage,
            ]);
        }
    }

    public function refundTransaction(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:store_orders,id',
            'transaction_id' => 'required',
            'amount' => 'required|numeric|min:0.01'
        ]);

        $storeOrder = StoreOrder::with('CustomerDetails')->findOrFail($request->order_id);
        $customer = $storeOrder->CustomerDetails;

        if (!$customer) {
            return response()->json(['message' => 'Customer not found.'], 404);
        }

        $cardPaymentRecord = StoreCardPayment::where('transaction_id', $request->transaction_id)->first();
        if (!$cardPaymentRecord) {
            return response()->json(['message' => 'Transaction not found.'], 404);
        }

        $gateway = getPaymentGatewayConfig();

        $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
        $merchantAuthentication->setName($gateway['login_id']);
        $merchantAuthentication->setTransactionKey($gateway['transaction_key']);

        /* Sandbox Payment Gateway Credentials (Commented out)
        $merchantAuthentication->setName('8pB92xhZck');
        $merchantAuthentication->setTransactionKey('3473R69RQj3f3UnV');
*/
        /* Live Payment Gateway Credentials (Commented out) */
        // $merchantAuthentication->setName('2gEXK4Vvt54');
        // $merchantAuthentication->setTransactionKey('9X8bxT5z9U45uDCT');

        // Step 1: Check transaction status
        $transDetailsRequest = new AnetAPI\GetTransactionDetailsRequest();
        $transDetailsRequest->setMerchantAuthentication($merchantAuthentication);
        $transDetailsRequest->setTransId($request->transaction_id);

        $transDetailsController = new AnetController\GetTransactionDetailsController($transDetailsRequest);
        $transDetailsResponse = $transDetailsController->executeWithApiResponse($gateway['environment']); // SANDBOX PRODUCTION

        if (!$transDetailsResponse || $transDetailsResponse->getMessages()->getResultCode() !== 'Ok') {
            return response()->json(['status' => 'error', 'message' => 'Failed to retrieve transaction status.'], 400);
        }

        // $transactionStatus = $transDetailsResponse->getTransaction()->getTransactionStatus();
        $transaction = $transDetailsResponse->getTransaction();
        $transactionStatus = $transaction->getTransactionStatus();
        $last4 = $transaction->getPayment()->getCreditCard()->getCardNumber();

        $transactionRequest = new AnetAPI\TransactionRequestType();
        $transactionRequest->setRefTransId($request->transaction_id);

        // $transactionRequest = new AnetAPI\TransactionRequestType();

        // Step 2: Decide refund or void
        if ($transactionStatus === 'settledSuccessfully') {

            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($last4);
            $creditCard->setExpirationDate("XXXX");

            $paymentType = new AnetAPI\PaymentType();
            $paymentType->setCreditCard($creditCard);

            $transactionRequest->setTransactionType("refundTransaction");
            $transactionRequest->setAmount($request->amount);
            $transactionRequest->setPayment($paymentType);

        } else {
            $transactionRequest->setTransactionType("voidTransaction");
        }

        $requestObj = new AnetAPI\CreateTransactionRequest();
        $requestObj->setMerchantAuthentication($merchantAuthentication);
        $requestObj->setRefId('ref' . time());
        $requestObj->setTransactionRequest($transactionRequest);

        $controller = new AnetController\CreateTransactionController($requestObj);
        $response = $controller->executeWithApiResponse($gateway['environment']); // SANDBOX PRODUCTION

        if ($response && $response->getMessages()->getResultCode() === 'Ok') {
            $transactionResponse = $response->getTransactionResponse();
            if ($transactionResponse && $transactionResponse->getResponseCode() === '1') {
                // Save refund/void record
                $refundRecord = new StoreCardPayment();
                $refundRecord->store_id = $storeOrder->store_id;
                $refundRecord->store_order_no = $storeOrder->order_no;
                $refundRecord->card_owner = $customer->first_name . ' ' . $customer->last_name;
                $refundRecord->payment_amount = $request->amount;
                $refundRecord->processing_fee = $request->amount * 3 / 100;
                $refundRecord->total_amount = $request->amount * 103/100;
                $refundRecord->transaction_id = $transactionResponse->getTransId();
                $refundRecord->is_refund = 1;
                $refundRecord->is_success = 1;
                $refundRecord->save();

                // Update order payment summary
                $baseQuery = StoreCardPayment::where('store_order_no', $storeOrder->order_no)->where('is_success', 1);
                $paidAmount = (clone $baseQuery)->where('is_refund', 0)->sum('payment_amount');
                $refundAmount = (clone $baseQuery)->where('is_refund', 1)->sum('payment_amount');
                $paidTotal = $paidAmount - $refundAmount;

                StoreOrder::where('id', $storeOrder->id)->update([
                    'paid_invoice_amount' => $paidTotal,
                    'paid_processing_fee' => round($paidTotal * 3/100, 2),
                    'paid_amount' => round($paidTotal * 103 / 100, 2),
                ]);

                $paymentReceiptData = [
                    'order_id' => $storeOrder->id,
                    'store_id' => $storeOrder->store_id,
                    'customer_id' => $customer->id,
                    'transaction_record_id' => $refundRecord->id,
                ];

                $controllerObject = new StoreController();
                $controllerObject->update_store_payment_record($storeOrder->store_id);

                $this->emailRefundReceipt($paymentReceiptData);

                $this->createOrderReceipt($storeOrder->order_no, $refundRecord->id);

                return response()->json([
                    'status' => 'success',
                    'message' => ($transactionStatus === 'settledSuccessfully' ? 'Refund' : 'Void') . ' successful. Transaction ID: ' . $transactionResponse->getTransId(),
                ]);
            }

            // Handle specific error
            $error = 'Unknown transaction error.';
            if ($transactionResponse && $transactionResponse->getErrors()) {
                foreach ($transactionResponse->getErrors() as $e) {
                    $error = $e->getErrorText();
                }
            }

            return response()->json(['status' => 'error', 'message' => $error], 400);
        }

        // General failure
        $message = 'Transaction failed.';
        if ($response && $response->getMessages() && $response->getMessages()->getMessage()) {
            foreach ($response->getMessages()->getMessage() as $msg) {
                $message = $msg->getText();
            }
        }

        return response()->json(['status' => 'error', 'message' => $message], 400);
    }

    public function emailPaymentReceipt($receiptData)
    {
        $storeOrder = StoreOrder::find($receiptData['order_id']);
        $store = Store::with('themeDetails')->find($receiptData['store_id']);
        $customer = StoreCustomer::find($receiptData['customer_id']);
        $transactionRecord = StoreCardPayment::find($receiptData['transaction_record_id']);

        if (!$storeOrder || !$store || !$customer || !$transactionRecord) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Dynamic SMTP Configuration
        |--------------------------------------------------------------------------
        */
        config(['mail.host' => $this->smptHost]);
        config(['mail.port' => $this->smptPort]);
        config(['mail.encryption' => $this->smptEncryption]);
        config(['mail.username' => $this->mailUsername]);
        config(['mail.password' => $this->mailPassword]);

        config(['mail.from' => [
            'address' => $this->mailUsername,
            'name' => 'Encore Custom',
        ]]);

        /*
        |--------------------------------------------------------------------------
        | Email Data
        |--------------------------------------------------------------------------
        */
        $data = [
            'store' => $store,
            'storeOrder' => $storeOrder,
            'customer' => $customer,
            'transactionRecord' => $transactionRecord,
            'subject' => 'Payment Receipt – ' . ($transactionRecord->transaction_id ?? ''),
        ];

        /*
        |--------------------------------------------------------------------------
        | Send Email
        |--------------------------------------------------------------------------
        */
        Mail::send(
            'pages.stores.email_customer.payment_receipt',
            $data,
            function ($message) use ($customer, $data) {
                $message->to($customer->email, $customer->customer_name)
                        ->subject($data['subject']);
            }
        );

        return true;
    }
    public function emailRefundReceipt($receiptData)
    {
        $storeOrder = StoreOrder::find($receiptData['order_id']);
        $store = Store::with('themeDetails')->find($receiptData['store_id']);
        $customer = StoreCustomer::find($receiptData['customer_id']);
        $transactionRecord = StoreCardPayment::find($receiptData['transaction_record_id']);

        if (!$storeOrder || !$store || !$customer || !$transactionRecord) {
            return false;
        }

        /*
        |--------------------------------------------------------------------------
        | Dynamic SMTP Configuration
        |--------------------------------------------------------------------------
        */
        config(['mail.host' => $this->smptHost]);
        config(['mail.port' => $this->smptPort]);
        config(['mail.encryption' => $this->smptEncryption]);
        config(['mail.username' => $this->mailUsername]);
        config(['mail.password' => $this->mailPassword]);

        config(['mail.from' => [
            'address' => $this->mailUsername,
            'name' => 'Encore Custom',
        ]]);

        /*
        |--------------------------------------------------------------------------
        | Email Data
        |--------------------------------------------------------------------------
        */
        $data = [
            'store' => $store,
            'storeOrder' => $storeOrder,
            'customer' => $customer,
            'transactionRecord' => $transactionRecord,
            'subject' => 'Refund Receipt – ' . ($transactionRecord->transaction_id ?? ''),
        ];

        /*
        |--------------------------------------------------------------------------
        | Send Email
        |--------------------------------------------------------------------------
        */
        Mail::send(
            'pages.stores.email_customer.refund_receipt',
            $data,
            function ($message) use ($customer, $data) {
                $message->to($customer->email, $customer->customer_name)
                        ->subject($data['subject']);
            }
        );

        return true;
    }
    public function createOrderReceipt($orderId, $refundRecordID){

        $order = StoreOrder::with('OrderItems', 'CustomerDetails', 'paymentDetails', 'shippingMethodDetails')->where('order_no',$orderId)->first();
        $refundRecord = StoreCardPayment::find($refundRecordID);

        $orderData = [];

        if($order->OrderItems->isEmpty()){
            $orderData['order_items'] = [];
        }else{
            foreach ($order->OrderItems as $orderItem) {
                $product = $orderItem->productDetails;

                $qty = $orderItem->qty;
                $price = $product->default_price + $product->priceAdditions->sum('addition_amount');
                $total_price = $qty * $price;

                $image_url = $product->images->first()
                    ? asset($product->images->first()->url)
                    : asset('public/images/default.png');

                $orderData['order_items'][] = [
                    'qty' => $qty,
                    'product_name' => $product->product_name,
                    'image_url' => $image_url,
                    'price' => $price,
                    'total_price' => $total_price,
                ];
            }
        }


        $orderData['order_details'] = [
                'sub_total' => $order->sub_total,
                'shipping' => $order->shipping,
                'handling_fee' => $order->handling_fee,
                'sales_tax' => $order->sales_tax,
                'total' => $order->total,
                'notes' => $order->notes,
                'tracking_no' => $order->tracking_no,
                'tracking_link' => $order->tracking_link,
                'order_discount' => $order->discount,
                'coupon_code' => $order->coupon_code,
                'coupon_details' => $order->coupon_code ? StoreCoupon::where('store_id', $order->store_id)->where('coupon_code', $order->coupon_code)->first() : null,
                'refund_details' => $refundRecord ? [
                    'refund_amount' => $refundRecord->payment_amount,
                    'refund_transaction_id' => $refundRecord->transaction_id,
                    'is_success' => $refundRecord->is_success ? true : false,
                ] : null,
            ];

        $orderData['shipping_details'] = [
                'first_name' => $order->first_name,
                'last_name' => $order->last_name,
                'street' => $order->street,
                'city' => $order->city,
                'state' => $order->state,
                'postal_code' => $order->postal_code,
                'country' => $order->country,
                'phone' => $order->phone,
                'email' => $order->email,
                'shipping_method' => $order->shippingMethodDetails ? $order->shippingMethodDetails->shipping_method_name : 'Direct Ship to Customers',
            ];

        if(!empty($order->CustomerDetails)){

            $orderData['customer_details'] = [
                    'first_name' => $order->CustomerDetails->first_name,
                    'last_name' => $order->CustomerDetails->last_name,
                    'street' => $order->CustomerDetails->street,
                    'city' => $order->CustomerDetails->city,
                    'state' => $order->CustomerDetails->state,
                    'postal_code' => $order->CustomerDetails->postal_code,
                    'country' => $order->CustomerDetails->country,
                    'phone' => $order->CustomerDetails->phone_number,
                    'email' => $order->CustomerDetails->email,
                ];

        }

        $receipt = new StoreOrderReceipt();
        $receipt->store_id = $order->store_id;
        $receipt->store_order_no = $order->order_no;
        $receipt->order_items = isset($orderData['order_items']) ? json_encode($orderData['order_items']) : null;
        $receipt->order_details = json_encode($orderData['order_details']);
        $receipt->shipping_details = json_encode($orderData['shipping_details']);
        $receipt->customer_details = isset($orderData['customer_details']) ? json_encode($orderData['customer_details']) : null;
        $receipt->save();

    }


}
