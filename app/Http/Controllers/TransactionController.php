<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CheckPayment;
use App\Models\Order;
use App\Models\PaymentLog;
use App\Models\User;
use App\Models\VenmoPayment;
use App\Models\PaypalPayment;
use App\Models\PurchaseorderReceipt;
use App\Models\OtherPayment;
use App\Models\StoreCardPayment;
use App\Services\PaymentService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Carbon\Carbon;

class TransactionController extends Controller
{
    protected $PaymentService;

    public function __construct(PaymentService $PaymentService)
    {
        $this->PaymentService = $PaymentService;
    }

    public function getAllPaymentsByOrderId($orderID){

        $cardPaymentRecords = PaymentLog::where('order_id', $orderID)->where('response_code','1')->get();
        $checkPaymentRecords = CheckPayment::where('order_id', $orderID)->get();
        $venmoPaymentRecords = VenmoPayment::where('order_id', $orderID)->get();
        $paypalPaymentRecords = PaypalPayment::where('order_id', $orderID)->get();
        $otherPaymentRecords = OtherPayment::where('order_id', $orderID)->get();
        $PoPaymentRecords = PurchaseorderReceipt::where('order_id', $orderID)->get();

        foreach($cardPaymentRecords as $cardPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($cardPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $orderPaymentsArray[] = array('Method'=>'Card', 'id'=>$cardPaymentRecord->id,'NameonCard'=>$cardPaymentRecord->name_on_card, 'paymentStatus'=>$paymentStatus, 'is_approve'=>1, 'TransactionId'=>$cardPaymentRecord->transaction_id, 'Amount'=>$cardPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$cardPaymentRecord->created_at);
        }
        foreach($checkPaymentRecords as $checkPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($checkPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $checkPaymentId = 'CHQ'.str_pad(($checkPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Check', 'id'=>$checkPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$checkPaymentRecord->is_approved, 'TransactionId'=>$checkPaymentId, 'Amount'=>$checkPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$checkPaymentRecord->created_at);
        }
        foreach($venmoPaymentRecords as $venmoPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($venmoPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $venmoPaymentId = 'VNM'.str_pad(($venmoPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Venmo', 'id'=>$venmoPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$venmoPaymentRecord->is_approved, 'TransactionId'=>$venmoPaymentId, 'Amount'=>$venmoPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$venmoPaymentRecord->created_at);
        }
        foreach($paypalPaymentRecords as $paypalPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($paypalPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $paypalPaymentId = 'PAYPAL'.str_pad(($paypalPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Paypal', 'id'=>$paypalPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$paypalPaymentRecord->is_approved, 'TransactionId'=>$paypalPaymentId, 'Amount'=>$paypalPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$paypalPaymentRecord->created_at);
        }
        foreach($otherPaymentRecords as $otherPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($otherPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $otherPaymentId = 'OTH'.str_pad(($otherPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Other', 'id'=>$otherPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$otherPaymentRecord->is_approved, 'TransactionId'=>$otherPaymentId, 'Amount'=>$otherPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$otherPaymentRecord->created_at);
        }
        foreach($PoPaymentRecords as $PoPaymentRecord){

            $payment_status = $this->PaymentService->getPaymentStatus($PoPaymentRecord->order_id);

            if ($payment_status['payment_status'] == 0) {
                $paymentStatus = "Pending";
            } else if ($payment_status['payment_status'] == 1) {
                $paymentStatus = "Partial";
            }else if ($payment_status['payment_status'] == 2) {
                $paymentStatus = "Paid";
            } else {
                $paymentStatus = "N/A";
            }

            $ProcessingFee = $payment_status['processing_fee'];
            $total_payment = $payment_status['total_payment'];
            $balance_to_be_paid = $payment_status['balance_to_be_paid'];

            $poPaymentId = 'PO'.str_pad(($PoPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'PO', 'id'=>$PoPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$PoPaymentRecord->is_approved, 'TransactionId'=>$poPaymentId, 'Amount'=>$PoPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$PoPaymentRecord->created_at);
        }

        return $orderPaymentsArray;

    }

    public function get_order_payments(request $request){

        $order_payments = $this->getAllPaymentsByOrderId($request->orderID);

        return response()->json([
            'order_payments' => $order_payments,
        ]);
    }
    public function get_payment_receipt_data(request $request){

        $payment_status = $this->PaymentService->getPaymentStatus($request->orderID);

        if ($payment_status['payment_status'] == 0) {
            $paymentStatus = "Pending";
        } else if ($payment_status['payment_status'] == 1) {
            $paymentStatus = "Partial";
        }else if ($payment_status['payment_status'] == 2) {
            $paymentStatus = "Paid";
        } else {
            $paymentStatus = "N/A";
        }

        $ProcessingFee = $payment_status['processing_fee'];
        $total_payment = $payment_status['total_payment'];
        $balance_to_be_paid = $payment_status['balance_to_be_paid'];

        if($request->transactionMethod == 'Card') {
            $cardPaymentRecord = PaymentLog::where('id', $request->transactionID)->first();
            $orderPaymentsArray[] = array('Method'=>'Card', 'id'=>$cardPaymentRecord->id,'NameonCard'=>$cardPaymentRecord->name_on_card, 'paymentStatus'=>$paymentStatus, 'is_approve'=>1, 'TransactionId'=>$cardPaymentRecord->transaction_id, 'Amount'=>$cardPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$cardPaymentRecord->created_at);
        } else if ($request->transactionMethod == 'Check') {
            $checkPaymentRecord = CheckPayment::where('id', $request->transactionID)->first();
            $checkPaymentId = 'CHQ'.str_pad(($checkPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Check', 'id'=>$checkPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$checkPaymentRecord->is_approved, 'TransactionId'=>$checkPaymentId, 'Amount'=>$checkPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$checkPaymentRecord->created_at);
        } else if ($request->transactionMethod == 'Venmo') {
            $venmoPaymentRecord = VenmoPayment::where('id', $request->transactionID)->first();
            $venmoPaymentId = 'VNM'.str_pad(($venmoPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Venmo', 'id'=>$venmoPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$venmoPaymentRecord->is_approved, 'TransactionId'=>$venmoPaymentId, 'Amount'=>$venmoPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$venmoPaymentRecord->created_at);
        } else if ($request->transactionMethod == 'Paypal') {
            $paypalPaymentRecord = PaypalPayment::where('id', $request->transactionID)->first();
            $paypalPaymentId = 'PAYPAL'.str_pad(($paypalPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Paypal', 'id'=>$paypalPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$paypalPaymentRecord->is_approved, 'TransactionId'=>$paypalPaymentId, 'Amount'=>$paypalPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$paypalPaymentRecord->created_at);
        } else if ($request->transactionMethod == 'Other') {
            $otherPaymentRecord = OtherPayment::where('id', $request->transactionID)->first();
            $otherPaymentId = 'OTH'.str_pad(($otherPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'Other', 'id'=>$otherPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$otherPaymentRecord->is_approved, 'TransactionId'=>$otherPaymentId, 'Amount'=>$otherPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$otherPaymentRecord->created_at);
        } else if ($request->transactionMethod == 'PO') {
            $PoPaymentRecord = PurchaseorderReceipt::where('id', $request->transactionID)->first();
            $poPaymentId = 'PO'.str_pad(($PoPaymentRecord->id), 6, "0", STR_PAD_LEFT);
            $orderPaymentsArray[] = array('Method'=>'PO', 'id'=>$PoPaymentRecord->id, 'NameonCard'=>'N/A', 'paymentStatus'=>$paymentStatus, 'is_approve'=>$PoPaymentRecord->is_approved, 'TransactionId'=>$poPaymentId, 'Amount'=>$PoPaymentRecord->amount, 'ProcessingFee'=>$ProcessingFee, 'total_payment'=>$total_payment, 'balance_to_be_paid'=>$balance_to_be_paid, 'PaymentDate'=>$PoPaymentRecord->created_at);
        }

        $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$request->orderID)->with(['organizationDetails:id,organization_name,sales_tax'])->first();

        return response()->json([
            'payment_receipt' => $orderPaymentsArray,
            'orderDetails' => $orderDetails,
        ]);
    }

    public function get_store_payment_log_details(request $request){

        $logID = $request->paymentLogId;

        $record = PaymentLog::find($logID);

        if(!$record || !$record->store_id){
            return response()->json(['error' => 'Payment log not found.'], 404);
        }

        $paymentLogDetails = StoreCardPayment::where('store_id', $record->store_id)->where('is_success', 1)->get();

        return response()->json($paymentLogDetails);
    }

    public function allTransactionPayments(Request $request){
        if(auth()->user()->can('manage transaction')){
            $onlinePayments = PaymentLog::where('response_code','1')->orderBy('created_at', 'DESC')->get();

            $checkPayments = CheckPayment::orderBy('created_at', 'DESC')->get();

            $venmoPayments = VenmoPayment::orderBy('created_at', 'DESC')->get();

            $paypalPayments = PaypalPayment::orderBy('created_at', 'DESC')->get();

            $PoReceipts = PurchaseorderReceipt::orderBy('created_at', 'DESC')->get();

            $otherPayments = OtherPayment::orderBy('created_at', 'DESC')->get();

            $TrasnsactionsArray = [];
            foreach($otherPayments as $otherPayment)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$otherPayment->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];


                $order_payment_status = $this->PaymentService->getPaymentStatus($otherPayment->order_id)['payment_status'];
                $approval = $otherPayment->is_approved == 1 ? 'Approved' : 'Not Approved';
                $PaymentIdUnique = 'OTH'.str_pad(($otherPayment->id), 6, "0", STR_PAD_LEFT);

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($otherPayment->order_id);


                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);

                $TrasnsactionsArray[] = array('ID'=>$otherPayment->id, 'Order'=> $otherPayment->order_id, 'OrderNo'=>$orderDetails[0]->order_no,'PaymentType'=>'Other', 'TeamName'=> $organization_name, 'NameonCard'=> 'N/A', 'checkStatus'=> $approval, 'Amount'=> $otherPayment->amount, 'ProcessingFee'=> 0, 'OrderStatus'=> $order_payment_status, 'TransactionID'=> $PaymentIdUnique, 'PaymentDate'=> $otherPayment->created_at, 'checkFImage'=>$otherPayment->document_url, 'checkBImage'=>$otherPayment->document_url_back, 'OrderPayments'=>json_encode($orderPaymentsArray) ,'auto_generated'=>false);

            }
            foreach($PoReceipts as $PoReceipt)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$PoReceipt->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];

                $order_payment_status = $this->PaymentService->getPaymentStatus($PoReceipt->order_id)['payment_status'];
                $approval = $PoReceipt->is_approved == 1 ? 'Approved' : 'Not Approved';
                $PaymentIdUnique = 'PO'.str_pad(($PoReceipt->id), 6, "0", STR_PAD_LEFT);

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($PoReceipt->order_id);

                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);

                $TrasnsactionsArray[] = array('ID'=>$PoReceipt->id, 'Order'=> $PoReceipt->order_id, 'OrderNo'=>$orderDetails[0]->order_no, 'PaymentType'=>'PO', 'TeamName'=> $organization_name, 'NameonCard'=> 'N/A', 'checkStatus'=> $approval, 'Amount'=> $PoReceipt->amount, 'ProcessingFee'=> 0, 'OrderStatus'=> $order_payment_status, 'TransactionID'=> $PaymentIdUnique, 'PaymentDate'=> $PoReceipt->created_at,'checkFImage'=>$PoReceipt->receipt, 'OrderPayments'=>json_encode($orderPaymentsArray) ,'auto_generated'=>false);

            }

            foreach($onlinePayments as $onlinePayment)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$onlinePayment->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];

                $order_payment_status = $this->PaymentService->getPaymentStatus($onlinePayment->order_id)['payment_status'];

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($onlinePayment->order_id);

                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);
                $ProcessingFee = $onlinePayment->amount * 100 / 103;

                $TrasnsactionsArray[] = array('ID'=>$onlinePayment->id, 'Order'=> $onlinePayment->order_id,'OrderNo'=>$orderDetails[0]->order_no,'PaymentType'=>'Card','TeamName'=> $organization_name,'NameonCard'=> $onlinePayment->name_on_card,'checkStatus'=> 'Approved','Amount'=> $onlinePayment->amount,'ProcessingFee'=> $ProcessingFee,'OrderStatus'=> $order_payment_status,'TransactionID'=> $onlinePayment->transaction_id,'PaymentDate'=> $onlinePayment->created_at,'OrderPayments'=>json_encode($orderPaymentsArray),'auto_generated'=>$onlinePayment->auto_generated == 1 ? true : false);

            }

            foreach($checkPayments as $checkPayment)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$checkPayment->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];

                $order_payment_status = $this->PaymentService->getPaymentStatus($checkPayment->order_id)['payment_status'];
                // $approval = $checkPayment->is_approved == 1 ? 'Approved' : 'Not Approved';
                if (!$checkPayment) {
                    $approval = 'Not Approved';
                } elseif ($checkPayment->is_approved == 1) {
                    $approval = 'Approved';
                } elseif ($checkPayment->is_approved == 3) {
                    $approval = 'Rejected';
                } elseif ($checkPayment->is_approved == 0) {
                    $approval = 'Pending Approval';
                } else {
                    $approval = 'Not Approved';
                }
                $PaymentIdUnique = 'CHQ'.str_pad(($checkPayment->id), 6, "0", STR_PAD_LEFT);

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($checkPayment->order_id);

                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);

                $TrasnsactionsArray[] = array('ID'=>$checkPayment->id, 'Order'=> $checkPayment->order_id, 'OrderNo'=>$orderDetails[0]->order_no,'PaymentType'=>'Check', 'TeamName'=> $organization_name, 'NameonCard'=> 'N/A', 'checkStatus'=> $approval, 'Amount'=> $checkPayment->amount, 'ProcessingFee'=> 0, 'OrderStatus'=> $order_payment_status, 'TransactionID'=> $PaymentIdUnique, 'PaymentDate'=> $checkPayment->created_at, 'checkFImage'=>$checkPayment->check_front, 'checkBImage'=>$checkPayment->check_back, 'OrderPayments'=>json_encode($orderPaymentsArray) ,'auto_generated'=>false);

            }

            foreach($venmoPayments as $venmoPayment)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$venmoPayment->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];

                $order_payment_status = $this->PaymentService->getPaymentStatus($venmoPayment->order_id)['payment_status'];
                $approval = $venmoPayment->is_approved == 1 ? 'Approved' : 'Not Approved';
                $PaymentIdUnique = 'VNM'.str_pad(($venmoPayment->id), 6, "0", STR_PAD_LEFT);

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($venmoPayment->order_id);

                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);

                $TrasnsactionsArray[] = array('ID'=>$venmoPayment->id, 'Order'=> $venmoPayment->order_id, 'OrderNo'=>$orderDetails[0]->order_no,'PaymentType'=>'Venmo', 'TeamName'=> $organization_name, 'NameonCard'=> 'N/A', 'checkStatus'=> $approval, 'Amount'=> $venmoPayment->amount, 'ProcessingFee'=> 0, 'OrderStatus'=> $order_payment_status, 'TransactionID'=> $PaymentIdUnique, 'PaymentDate'=> $venmoPayment->created_at, 'checkFImage'=>$venmoPayment->venmo_receipt, 'OrderPayments'=>json_encode($orderPaymentsArray) ,'auto_generated'=>false);

            }

            foreach($paypalPayments as $paypalPayment)
            {
                $orderPaymentsArray = [];
                $orderDetails = Order::select('order_no', 'sub_total', 'artwork', 'discount_hidation', 'discountType', 'discount', 'sales_tax', 'shipping', 'order_total', 'organization_id')->where('id',$paypalPayment->order_id)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
                $organization_name =  $orderDetails[0]->organizationDetails['organization_name'];

                $order_payment_status = $this->PaymentService->getPaymentStatus($paypalPayment->order_id)['payment_status'];
                $approval = $paypalPayment->is_approved == 1 ? 'Approved' : 'Not Approved';
                $PaymentIdUnique = 'PAYPAL'.str_pad(($paypalPayment->id), 6, "0", STR_PAD_LEFT);

                $orderPaymentsArray = $this->getAllPaymentsByOrderId($paypalPayment->order_id);

                $PaidDate  = array_column($orderPaymentsArray, 'PaymentDate');
                array_multisort($PaidDate, SORT_ASC,  $orderPaymentsArray);
                $ProcessingFee = $paypalPayment->amount * 100 / 103;

                $TrasnsactionsArray[] = array('ID'=>$paypalPayment->id, 'Order'=> $paypalPayment->order_id, 'OrderNo'=>$orderDetails[0]->order_no, 'PaymentType'=>'Paypal', 'TeamName'=> $organization_name, 'NameonCard'=> 'N/A', 'checkStatus'=> $approval, 'Amount'=> $paypalPayment->amount, 'ProcessingFee'=> $ProcessingFee, 'OrderStatus'=> $order_payment_status, 'TransactionID'=> $PaymentIdUnique, 'PaymentDate'=> $paypalPayment->created_at, 'checkFImage'=>$paypalPayment->paypal_receipt, 'OrderPayments'=>json_encode($orderPaymentsArray) ,'auto_generated'=>false);

            }


            $filtered = collect($TrasnsactionsArray);

            // -----------------------------------------------------------
            // 1. FILTER BY DATE RANGE (support missing start or end)
            // -----------------------------------------------------------

            if ($request->start_date || $request->end_date) {

                // Start date (Y-m-d)
                $start = $request->start_date
                    ? Carbon::parse($request->start_date)->toDateString()
                    : null;

                // End date (Y-m-d)
                $end = $request->end_date
                    ? Carbon::parse($request->end_date)->toDateString()
                    : null;

                $filtered = $filtered->filter(function ($item) use ($start, $end) {

                    // PaymentDate from array
                    $paymentDate = $item['PaymentDate'] instanceof \Carbon\Carbon
                        ? $item['PaymentDate']->toDateString()
                        : Carbon::parse($item['PaymentDate'])->toDateString();

                    // Only start_date
                    if ($start && !$end) {
                        return $paymentDate >= $start;
                    }

                    // Only end_date
                    if (!$start && $end) {
                        return $paymentDate <= $end;
                    }

                    // Both
                    if ($start && $end) {
                        return ($paymentDate >= $start && $paymentDate <= $end);
                    }

                    return true;
                });
            }



            // -----------------------------------------------------------
            // 2. FILTER BY PAYMENT TYPE
            // -----------------------------------------------------------

            if ($request->payment_type && $request->payment_type !== 'all') {
                $filtered = $filtered->filter(function ($item) use ($request) {
                    return trim($item['PaymentType']) === trim($request->payment_type);
                });
            }

            // -----------------------------------------------------------
            // 3. FILTER BY PAYMENT STATUS
            // -----------------------------------------------------------

            if ($request->payment_status && $request->payment_status !== 'all') {

                $status = (int) $request->payment_status;

                $filtered = $filtered->filter(function ($item) use ($status) {

                    $orderStatus = isset($item['OrderStatus']) ? (int) $item['OrderStatus'] : null;

                    if ($status === 1) {
                        return $orderStatus === 1;
                    }
                    else if ($status === 2) {
                        return $orderStatus === 2;
                    }
                    else {
                        return ($orderStatus !== 1 && $orderStatus !== 2);
                    }
                });
            }


            // -----------------------------------------------------------
            // 4. SORT FINAL RESULTS BY PaymentDate DESC
            // -----------------------------------------------------------

            $TransactionsArray = $filtered->values()->toArray();

            usort($TransactionsArray, function ($a, $b) {
                return strtotime($b['PaymentDate']) <=> strtotime($a['PaymentDate']);
            });

            if ($request->order_type && $request->order_type != 'all') {
                $type = $request->order_type;

                $TransactionsArray = array_filter($TransactionsArray, function ($order) use ($type) {
                    if ($type == 'TSR' && strpos($order['OrderNo'], 'TSR') !== false) {
                        return true;
                    }
                    if ($type == 'Wl' && strpos($order['OrderNo'], 'WL') !== false) {
                        return true;
                    }
                    return false;
                });
            }

            return view('transactions.all-transactions',['TrasnsactionsArray'=>$TransactionsArray]);
        } else {
            return redirect()->back()->withError('Permission Not Granted!');
        }
    }
    public function tax_report(Request $request)
    {
        if (auth()->user()->can('view tax report')) {

            $orderType = $request->has('order_type') ? $request->order_type : 'all';

            $from_date = $request->start_date ? date('Y-m-d', strtotime($request->start_date)) : null;
            $to_date   = $request->end_date ? date('Y-m-d', strtotime($request->end_date)) : null;

            $ordersQuery = Order::with(['organizationDetails', 'userDetails', 'statusDetails'])
                        ->where('active', 1)->where('sales_tax', '>', 0)
                        ->whereNotIn('order_status_id', [1, 7])
                        ->whereHas('organizationDetails', function ($q) {
                            $q->where('sales_tax_active', 1);
                        });

            if ($orderType && $orderType != 'all') {
                if ($orderType == 'tsr') {
                    $ordersQuery->where('order_no', 'LIKE', 'TSR%');
                } else{
                    $ordersQuery->where('order_no', 'NOT LIKE', 'TSR%');
                }
            }

            if ($from_date && $to_date) {
                $ordersQuery->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
            } elseif ($from_date) {
                $ordersQuery->whereDate('created_at', '>=', $from_date);
            } elseif ($to_date) {
                $ordersQuery->whereDate('created_at', '<=', $to_date);
            }

            $orders = $ordersQuery->orderBy('created_at', 'desc')->get();

            return view('pages.accounting.tax_report.index', [
                'orders'     => $orders
            ]);

        } else {
            return redirect()->back()->withError('Permission Not Granted!');
        }
    }
    public function export(Request $request)
    {
        $orderType = $request->has('order_type') ? $request->order_type : 'all';

        $from_date = $request->start_date ? date('Y-m-d', strtotime($request->start_date)) : null;
        $to_date   = $request->end_date ? date('Y-m-d', strtotime($request->end_date)) : null;

        $ordersQuery = Order::with(['organizationDetails', 'userDetails', 'statusDetails'])
                    ->where('active', 1)->where('sales_tax', '>', 0)
                    ->whereNotIn('order_status_id', [1, 7])
                    ->whereHas('organizationDetails', function ($q) {
                        $q->where('sales_tax_active', 1);
                    });

        if ($orderType && $orderType != 'all') {
            if ($orderType == 'tsr') {
                $ordersQuery->where('order_no', 'LIKE', 'TSR%');
            } else{
                $ordersQuery->where('order_no', 'NOT LIKE', 'TSR%');
            }
        }

        if ($from_date && $to_date) {
            $ordersQuery->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
        } elseif ($from_date) {
            $ordersQuery->whereDate('created_at', '>=', $from_date);
        } elseif ($to_date) {
            $ordersQuery->whereDate('created_at', '<=', $to_date);
        }

        $orders = $ordersQuery->orderBy('created_at', 'desc')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tax Report');

        $headers = [
            'Order #', 'Organization Name', 'State', 'Sales Person',
            'Production Date', 'Order Status', 'Order Total', 'Sales Tax Rate(%)', 'Sales Tax ($)'
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        $totalTax = 0;

        foreach ($orders as $order) {
            $orderTotal = $order->sub_total;
            $taxRate = $order->organizationDetails->sales_tax ?? 0;
            $salesTax = $order->sales_tax;

            $sheet->setCellValue("A{$row}", $order->order_no);
            $sheet->setCellValue("B{$row}", $order->organizationDetails->organization_name ?? 'N/A');
            $sheet->setCellValue("C{$row}", $order->organizationDetails->shipping_state ?? 'N/A');
            $sheet->setCellValue("D{$row}", $order->userDetails->name ?? 'N/A');
            $sheet->setCellValue("E{$row}", $order->production_date ? \Carbon\Carbon::parse($order->production_date)->format('m/d/Y') : 'N/A');
            $sheet->setCellValue("F{$row}", $order->statusDetails->status_name ?? 'N/A');
            $sheet->setCellValue("G{$row}", $orderTotal);
            $sheet->setCellValue("H{$row}", $taxRate);
            $sheet->setCellValue("I{$row}", $salesTax);

            $totalTax += $salesTax;
            $row++;
        }

        // Add total row for Sales Tax
        $sheet->setCellValue("H{$row}", "Total Sales Tax");
        $sheet->setCellValue("I{$row}", $totalTax);

        $sheet->getStyle("H{$row}:I{$row}")->getFont()->setBold(true);
        $sheet->getStyle("H{$row}:I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getStyle('A1:I'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $writer = new Xlsx($spreadsheet);
        $fileName = 'tax_report_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ]);
    }


    public function getOrderOrganization()
    {
        $orderDetails = Order::where('id',1)->with(['organizationDetails:id,organization_name,sales_tax'])->get();
        return $orderDetails;
    }

    public function checkPayments(){
        $checkPayments = CheckPayment::orderBy('created_at', 'DESC')->get();

        return view('transactions.check-transactions',['checkPayments'=>$checkPayments]);
    }
}
