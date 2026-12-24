<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StoreOrder;
use App\Models\StoreCart;
use App\Models\Store;
use App\Models\StoreCustomer;
use App\Services\USPSService;
use App\Models\StoreShipment;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class USPSController extends Controller
{
    protected $uspsService;

    protected $mailClass = 'USPS_GROUND_ADVANTAGE';

    public function __construct(USPSService $uspsService)
    {
        $this->uspsService = $uspsService;
    }

    public function get_order_shipping_fee(Request $request)
    {
        $storeOrder = StoreOrder::with('ShipmentDetails', 'OrderItems')
            ->where('order_no', $request->order_no)
            ->first();

        if (!$storeOrder) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.'
            ], 404);
        }

        if ($storeOrder->shipping_method == 3 || $storeOrder->shipping_method == 2) {
            return $this->freeShippingResponse();
        }

        $storeCustomer = StoreCustomer::where('id', $storeOrder->store_customer_id)->first();

        if (!$storeCustomer) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found.'
            ], 404);
        }

        $totalWeightOz = (float) ($request->total_weight ?? 0);
        $totalAmount = (float) ($request->total_price ?? 0);

        if ($totalWeightOz <= 0 || $totalAmount <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid weight or amount for shipping fee calculation.'
            ], 400);
        }

        if (empty($storeOrder->postal_code)) {
            return response()->json([
                'success' => false,
                'message' => 'Destination ZIP code is required.'
            ], 400);
        }

        try {
            $totalWeightLb = $this->convertOzToLb($totalWeightOz);

            $payload = $this->buildUspsPayload(
                $storeOrder->postal_code,
                $totalWeightLb
            );

            $result = $this->uspsService->getDomesticRates($payload);

            $rates = $this->formatUspsRates($result, $this->mailClass);

            if ($rates->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No USPS shipping rates available.',
                    'details' => $result,
                ], 400);
            }

            $cheapestRate = $rates->first();

            return response()->json([
                'success' => true,
                'rate' => $cheapestRate,
                'weight_oz' => $totalWeightOz,
                'weight_lb' => $totalWeightLb,
                'usps_payload' => $payload,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function get_shipping_fee(Request $request)
    {
        $uniqueSessionId = session()->get('unique_session_id');

        $storeCartItems = StoreCart::where('store_id', $request->store_id)
            ->where('session_id', $uniqueSessionId)
            ->with('StoreCartItems', 'storeProduct.priceAdditions')
            ->get();

        $store = Store::with('contactCoachesDetails')->find($request->store_id);

        if (!$store) {
            return response()->json([
                'success' => false,
                'message' => 'Store not found.'
            ]);
        }

        $shippingMethod = $request->shipping_method ?? 1;

        $storeCustomer = StoreCustomer::where('store_id', $request->store_id)
            ->where('session_id', $uniqueSessionId)
            ->first();

        if (!$storeCustomer) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill your details for shipping.'
            ]);
        }

        if ($storeCartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Cart is empty.'
            ]);
        }

        if ($shippingMethod != 1) {
            return $this->freeShippingResponse();
        }

        $totalWeightOz = 0;
        $totalAmount = 0;
        $totalQty = 0;

        foreach ($storeCartItems as $cart) {
            if (!$cart->storeProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found in cart.'
                ]);
            }

            $product = $cart->storeProduct;

            // shipping_weight is stored as OZ
            $productWeightOz = (float) ($product->shipping_weight ?: 5);

            $productPrice = (float) (
                $product->default_price + $product->priceAdditions->sum('addition_amount')
            );

            $totalWeightOz += $productWeightOz * $cart->qty;
            $totalAmount += $productPrice * $cart->qty;
            $totalQty += $cart->qty;
        }

        $totalAmount += $totalAmount * $store->sales_tax / 100;
        $totalAmount = round($totalAmount, 2);
        $totalWeightOz = round($totalWeightOz > 0 ? $totalWeightOz : 1, 2);

        if (
            empty($storeCustomer->street) ||
            empty($storeCustomer->city) ||
            empty($storeCustomer->state) ||
            empty($storeCustomer->postal_code) ||
            empty($storeCustomer->country)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Incomplete shipping address — please provide full address details.'
            ]);
        }

        try {
            $totalWeightLb = $this->convertOzToLb($totalWeightOz);

            $payload = $this->buildUspsPayload(
                $storeCustomer->postal_code,
                $totalWeightLb
            );

            $result = $this->uspsService->getDomesticRates($payload);

            $rates = $this->formatUspsRates($result, $this->mailClass);

            if ($rates->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No USPS shipping rates available.',
                    'details' => $result,
                ]);
            }

            $cheapestRate = $rates->first();

            return response()->json([
                'success' => true,
                'rate' => [
                    'amount' => $cheapestRate['amount'],
                    'currency' => $cheapestRate['currency'],
                    'provider' => $cheapestRate['provider'],
                    'service' => $cheapestRate['service'],
                    'estimated_days' => $cheapestRate['estimated_days'],
                ],
                'customsItem' => null,
                'weight_oz' => $totalWeightOz,
                'weight_lb' => $totalWeightLb,
                'rates' => $rates,
                'usps_payload' => $payload,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function buildUspsPayload($destinationZip, $weightLb)
    {
        return [
            'originZIPCode' => config('services.usps.origin_zip', '94901'),
            'destinationZIPCode' => substr(
                preg_replace('/\D/', '', (string) $destinationZip),
                0,
                5
            ),

            'weight' => round((float) $weightLb, 4),
            'length' => 14,
            'width' => 12,
            'height' => 4,

            'mailClass' => $this->mailClass,
            'processingCategory' => 'MACHINABLE',
            'destinationEntryFacilityType' => 'NONE',
            'rateIndicator' => 'SP',
            'priceType' => 'COMMERCIAL',

            'accountType' => config('services.usps.account_type', 'EPS'),
            'accountNumber' => config('services.usps.account_number'),
            'mailingDate' => now()->format('Y-m-d'),
        ];
    }

    private function formatUspsRates($result, $defaultMailClass)
    {
        return collect($result['rates'] ?? $result['rateOptions'] ?? $result ?? [])
            ->filter(function ($rate) {
                return isset($rate['price']) || isset($rate['totalBasePrice']) || isset($rate['amount']);
            })
            ->map(function ($rate) use ($defaultMailClass) {
                $mailClass = $rate['mailClass'] ?? $defaultMailClass;

                return [
                    'amount' => (float) ($rate['price'] ?? $rate['totalBasePrice'] ?? $rate['amount']),
                    'currency' => 'USD',
                    'provider' => 'USPS',
                    'service' => $rate['productName'] ?? $rate['description'] ?? $mailClass,
                    'mailClass' => $mailClass,
                    'estimated_days' => $this->getUspsEstimatedDays($mailClass),
                ];
            })
            ->sortBy('amount')
            ->values();
    }

    private function convertOzToLb($weightOz)
    {
        $weightLb = round($weightOz / 16, 2);

        if ($weightLb <= 0) {
            return 1;
        }

        return $weightLb;
    }

    private function freeShippingResponse()
    {
        return response()->json([
            'success' => true,
            'rate' => [
                'amount' => 0.00,
                'currency' => 'USD',
                'provider' => 'USPS',
                'service' => 'N/A',
                'estimated_days' => 'N/A',
            ]
        ]);
    }

    private function getUspsEstimatedDays($mailClass)
    {
        switch ($mailClass) {
            case 'PRIORITY_MAIL_EXPRESS':
                return '1-2 Days';

            case 'PRIORITY_MAIL':
                return '1-3 Days';

            case 'USPS_GROUND_ADVANTAGE':
                return '2-5 Days';

            default:
                return 'N/A';
        }
    }
    public function createShipment($order_no)
    {
        $order = StoreOrder::with('OrderItems', 'ShipmentDetails')
            ->where('order_no', $order_no)
            ->first();

        if (!$order) {
            return redirect()->back()->with('error', 'Order not found.');
        }

        $store = Store::with('contactCoachesDetails')->find($order->store_id);

        if (!$store) {
            return redirect()->back()->with('error', 'Store not found.');
        }

        if (StoreShipment::where('store_order_no', $order_no)->exists()) {
            return redirect()->back()->with('error', 'Shipment already exists for this order.');
        }

        $lineItems = [];
        $totalPrice = 0;
        $totalWeightOz = 0;

        foreach ($order->OrderItems as $item) {
            $product = $item->productDetails;

            if (!$product) {
                return redirect()->back()->with('error', 'Incomplete product or item details found.');
            }

            $itemQty = (int) $item->qty ?: 1;
            $itemWeightOz = (float) ($product->shipping_weight ?: 5);

            $unitPrice = (float) (
                $product->default_price + $product->priceAdditions->sum('addition_amount')
            );

            $itemTotalPrice = $unitPrice * $itemQty;

            $totalWeightOz += $itemWeightOz * $itemQty;
            $totalPrice += $itemTotalPrice;

            $lineItems[] = [
                'title' => $product->product_name ?? 'Product',
                'quantity' => $itemQty,
                'weight' => $itemWeightOz,
                'weight_unit' => 'oz',
                'sku' => $product->sku ?? '',
                'value' => $unitPrice,
                'total_price' => $itemTotalPrice,
                'currency' => 'USD',
            ];
        }

        $totalWeightOz = round($totalWeightOz > 0 ? $totalWeightOz : 1, 2);
        $totalWeightLb = round($totalWeightOz / 16, 2);

        if ($totalWeightLb <= 0) {
            $totalWeightLb = 1;
        }

        if ($order->shipping_method == 1) {
            $shippingName = $order->first_name . ' ' . $order->last_name;
            $destinationZip = $order->postal_code;
        } else {
            $shippingName = 'Encore Custom';
            $destinationZip = '94901';
        }

        if (empty($destinationZip)) {
            return redirect()->back()->with('error', 'Destination ZIP code is required.');
        }

        try {
            $payload = [
                'originZIPCode' => config('services.usps.origin_zip', '94901'),
                'destinationZIPCode' => $destinationZip,
                'weight' => $totalWeightLb,
                'length' => 14,
                'width' => 12,
                'height' => 4,
                'mailClass' => $this->mailClass,
                'processingCategory' => 'MACHINABLE',
                'destinationEntryFacilityType' => 'NONE',
                'rateIndicator' => 'SP',
                'priceType' => 'COMMERCIAL',
            ];

            $result = $this->uspsService->getDomesticRates($payload);

            $rates = $this->formatUspsRates($result, $this->mailClass);

            if ($rates->isEmpty()) {
                return redirect()->back()->with('error', 'No USPS shipping rates available.');
            }

            $selectedRate = $rates->first();

            $shipmentId = 'USPS-' . $order_no . '-' . time();

            $storeShipment = new StoreShipment();
            $storeShipment->store_order_no = $order_no;
            $storeShipment->store_id = $order->store_id;
            $storeShipment->shipping_name = $shippingName;
            $storeShipment->carrier = 'USPS';
            $storeShipment->shipment_id = $shipmentId;
            $storeShipment->selected_rate = $selectedRate['mailClass'];
            $storeShipment->rate = $selectedRate['amount'];
            $storeShipment->service = $selectedRate['service'];
            $storeShipment->estimated_days = $selectedRate['estimated_days'];
            $storeShipment->is_shipping_removed = $order->is_shipping_removed ?? 0;
            $storeShipment->save();

            return redirect()->back()->with('success', 'USPS shipment record created successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
    public function createShipmentsBulk(Request $request)
    {
        $order_nos = $request->order_nos;

        if (empty($order_nos)) {
            return redirect()->back()->with('error', 'No orders selected for shipment creation.');
        }

        $successCount = 0;
        $errors = [];

        foreach ($order_nos as $order_no) {
            try {
                $order = StoreOrder::with('OrderItems', 'ShipmentDetails')
                    ->where('order_no', $order_no)
                    ->first();

                if (!$order) {
                    $errors[] = "Order {$order_no}: Order not found.";
                    continue;
                }

                $store = Store::with('contactCoachesDetails')->find($order->store_id);

                if (!$store) {
                    $errors[] = "Order {$order_no}: Store not found.";
                    continue;
                }

                if (StoreShipment::where('store_order_no', $order_no)->exists()) {
                    $errors[] = "Order {$order_no}: Shipment already created.";
                    continue;
                }

                $totalPrice = 0;
                $totalWeightOz = 0;

                foreach ($order->OrderItems as $item) {
                    $product = $item->productDetails;

                    if (!$product) {
                        throw new \Exception('Incomplete product or item details found.');
                    }

                    $itemQty = (int) $item->qty ?: 1;
                    $itemWeightOz = (float) ($product->shipping_weight ?: 5);

                    $unitPrice = (float) (
                        $product->default_price + $product->priceAdditions->sum('addition_amount')
                    );

                    $itemTotalPrice = $unitPrice * $itemQty;

                    $totalWeightOz += $itemWeightOz * $itemQty;
                    $totalPrice += $itemTotalPrice;
                }

                $totalWeightOz = round($totalWeightOz > 0 ? $totalWeightOz : 1, 2);
                $totalWeightLb = round($totalWeightOz / 16, 2);

                if ($totalWeightLb <= 0) {
                    $totalWeightLb = 1;
                }

                if ($order->shipping_method == 1) {
                    $shippingName = $order->first_name . ' ' . $order->last_name;
                    $destinationZip = $order->postal_code;
                } else {
                    $shippingName = 'Encore Custom';
                    $destinationZip = '94901';
                }

                if (empty($destinationZip)) {
                    throw new \Exception('Destination ZIP code is required.');
                }

                $payload = [
                    'originZIPCode' => config('services.usps.origin_zip', '94901'),
                    'destinationZIPCode' => $destinationZip,
                    'weight' => $totalWeightLb,
                    'length' => 14,
                    'width' => 12,
                    'height' => 4,
                    'mailClass' => $this->mailClass,
                    'processingCategory' => 'MACHINABLE',
                    'destinationEntryFacilityType' => 'NONE',
                    'rateIndicator' => 'SP',
                    'priceType' => 'COMMERCIAL',
                ];

                $result = $this->uspsService->getDomesticRates($payload);

                $rates = $this->formatUspsRates($result, $this->mailClass);

                if ($rates->isEmpty()) {
                    throw new \Exception('No USPS shipping rates available.');
                }

                $selectedRate = $rates->first();

                $shipmentId = 'USPS-' . $order_no . '-' . time();

                $store_shipment = new StoreShipment();
                $store_shipment->store_order_no = $order_no;
                $store_shipment->store_id = $order->store_id;
                $store_shipment->shipping_name = $shippingName;
                $store_shipment->carrier = 'USPS';
                $store_shipment->shipment_id = $shipmentId;
                $store_shipment->selected_rate = $selectedRate['mailClass'];
                $store_shipment->rate = $selectedRate['amount'];
                $store_shipment->service = $selectedRate['service'];
                $store_shipment->estimated_days = $selectedRate['estimated_days'];
                $store_shipment->is_shipping_removed = $order->is_shipping_removed ?? 0;
                $store_shipment->save();

                $successCount++;

            } catch (\Throwable $e) {
                $errors[] = "Order {$order_no}: {$e->getMessage()}";
            }
        }

        if (!empty($errors)) {
            return redirect()->back()->with(
                'error',
                "{$successCount} shipments created successfully. Errors: " . implode(' | ', $errors)
            );
        }

        return redirect()->back()->with(
            'success',
            "{$successCount} shipments created successfully."
        );
    }
    public function create_lable(Request $request)
    {
        $shipment_id = $request->shipment_id;
        $selectedRate = $request->selected_rate;

        if (empty($shipment_id) || empty($selectedRate)) {
            return redirect()->back()->with('error', 'Shipment ID or Selected Rate is missing.');
        }

        $store_shipment = StoreShipment::where('shipment_id', $shipment_id)->first();

        if (!$store_shipment) {
            return redirect()->back()->with('error', 'Store shipment record not found.');
        }

        $order = StoreOrder::with('OrderItems')
            ->where('order_no', $store_shipment->store_order_no)
            ->first();

        if (!$order) {
            return redirect()->back()->with('error', 'Order not found.');
        }

        $totalWeightOz = 0;

        foreach ($order->OrderItems as $item) {
            $product = $item->productDetails;

            if (!$product) {
                return redirect()->back()->with('error', 'Incomplete product details found.');
            }

            $qty = (int) $item->qty ?: 1;
            $itemWeightOz = (float) ($product->shipping_weight ?: 5);

            $totalWeightOz += $itemWeightOz * $qty;
        }

        $totalWeightLb = round($totalWeightOz / 16, 2);

        if ($totalWeightLb <= 0) {
            $totalWeightLb = 1;
        }

        try {
            $labelPayload = [
                'imageInfo' => [
                    'imageType' => 'PDF',
                ],

                'fromAddress' => [
                    'firstName' => 'Encore',
                    'lastName' => 'Custom',
                    'firm' => 'Encore Custom',
                    'streetAddress' => '891 4th St.',
                    'city' => 'San Rafael',
                    'state' => 'CA',
                    'ZIPCode' => '94901',
                    'country' => 'US',
                    'phone' => '+18885014999',
                    'email' => 'info@encorecustom.com',
                ],

                'toAddress' => [
                    'firstName' => $order->first_name,
                    'lastName' => $order->last_name,
                    'streetAddress' => $order->street,
                    'city' => $order->city,
                    'state' => $order->state,
                    'ZIPCode' => $order->postal_code,
                    'country' => $order->country ?: 'US',
                    'phone' => $order->phone,
                    'email' => $order->email,
                ],

                'packageDescription' => [
                    'mailClass' => $selectedRate ?: $this->mailClass,
                    'rateIndicator' => 'SP',
                    'processingCategory' => 'MACHINABLE',
                    'weightUOM' => 'lb',
                    'weight' => $totalWeightLb,
                    'dimensionsUOM' => 'in',
                    'length' => 14,
                    'width' => 12,
                    'height' => 4,
                    'customerReference' => $order->order_no,
                    'mailingDate' => date('Y-m-d'),
                    'contentType' => 'MERCHANDISE',
                ],
            ];

            $transaction = $this->uspsService->createDomesticLabel($labelPayload);

            $labelUrl = $transaction['labelUrl'] ?? null;
            $trackingNumber = $transaction['trackingNumber'] ?? null;

            // Return USPS error details
            if (($transaction['status'] ?? '') === 'error') {
                return redirect()->back()->with('error', $transaction['body'] ? 'USPS API Error: ' . json_encode($transaction['body']) : 'USPS label creation failed with unknown error.' );
            }

            if (empty($labelUrl)) {
                return redirect()->back()->with('error', 'Label PDF not found in USPS response.');
            }

            if (empty($trackingNumber)) {
                return redirect()->back()->with('error', 'Tracking number not found in USPS response.');
            }

            $store_shipment->tracking_object_id = $transaction['trackingNumber'] ?? $shipment_id;
            $store_shipment->tracking_number = $trackingNumber;
            $store_shipment->tracking_url = 'https://tools.usps.com/go/TrackConfirmAction?tLabels=' . $trackingNumber;
            $store_shipment->label_url = $labelUrl;
            $store_shipment->save();

            $controller = new StoreController();
            $controller->send_store_tracking_email($store_shipment->store_order_no);

            return redirect()->back()->with('success', 'USPS shipping label created successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
    public function showImportForm()
    {
        return view('pages.stores.usps_labels.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'xlsx_file' => ['required'],
        ]);

        $errors = [];
        $successCount = 0;
        $skippedCount = 0;
        $updatedCount = 0;

        try {
            $spreadsheet = IOFactory::load($request->file('xlsx_file')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (count($rows) < 2) {
                return back()->with('error', 'Excel file is empty.');
            }

            $headerRow = array_shift($rows);

            $map = [];
            foreach ($headerRow as $column => $heading) {
                $heading = trim((string) $heading);
                if ($heading !== '') {
                    $map[$heading] = $column;
                }
            }

            $requiredColumns = [
                'Reference Number',
                'Tracking Number',
                'Service Type',
                'Cost',
                'Date',
            ];

            foreach ($requiredColumns as $columnName) {
                if (!isset($map[$columnName])) {
                    return back()->with('error', "Missing required column: {$columnName}");
                }
            }

            DB::beginTransaction();

            foreach ($rows as $excelRowNumber => $row) {
                $rowNumber = $excelRowNumber + 1;

                $referenceNumber = trim((string) ($row[$map['Reference Number']] ?? ''));

                // Import only rows where Reference Number is not empty
                if ($referenceNumber == '') {
                    $skippedCount++;
                    continue;
                }

                $trackingNumber = trim((string) ($row[$map['Tracking Number']] ?? ''));
                $serviceType = trim((string) ($row[$map['Service Type']] ?? ''));
                $cost = trim((string) ($row[$map['Cost']] ?? ''));
                $shipmentID = 'USPS-' . $referenceNumber . '-' . time();

                if ($trackingNumber == '') {
                    $errors[] = "Row {$rowNumber}: Tracking Number is empty for order {$referenceNumber}.";
                    continue;
                }

                $trackingUrl = 'https://tools.usps.com/go/TrackConfirmAction?tLabels=' . urlencode($trackingNumber);

                $storeOrder = StoreOrder::with('storeDetails','storeCustomer')->where('order_no', $referenceNumber)->first();

                if (!$storeOrder) {
                    $errors[] = "Row {$rowNumber}: Order with Reference Number {$referenceNumber} not found.";
                    continue;
                }

                $shipment = StoreShipment::where('store_order_no', $storeOrder->order_no)->first();

                if ($shipment) {
                    $shipment->carrier = 'USPS';
                    $shipment->shipment_id = $shipmentID;
                    $shipment->estimated_days = '1-3 Days';
                    $shipment->selected_rate = $serviceType;
                    $shipment->service = $serviceType;
                    $shipment->rate = is_numeric($cost) ? $cost : 0;
                    $shipment->tracking_number = $trackingNumber;
                    $shipment->tracking_url = $trackingUrl;
                    if(empty($shipment->label_url)) {
                        $shipment->label_url = $trackingUrl;
                    }
                    $shipment->save();

                    $updatedCount++;
                } else {
                    $newShipment = new StoreShipment();
                    $newShipment->store_order_no = $storeOrder->order_no;
                    $newShipment->store_id = $storeOrder->store_id;
                    $newShipment->shipping_name = $storeOrder->first_name . ' ' . $storeOrder->last_name;
                    $newShipment->carrier = 'USPS';
                    $newShipment->shipment_id = $shipmentID;
                    $newShipment->estimated_days = '1-3 Days';
                    $newShipment->selected_rate = $serviceType;
                    $newShipment->service = $serviceType;
                    $newShipment->rate = is_numeric($cost) ? $cost : 0;
                    $newShipment->tracking_number = $trackingNumber;
                    $newShipment->tracking_url = $trackingUrl;
                    $newShipment->label_url = $trackingUrl; // because USPS old label PDF URL is unavailable
                    $newShipment->save();

                    $successCount++;
                }
            }

            DB::commit();

            $message = "{$successCount} created, {$updatedCount} updated, {$skippedCount} skipped because Reference Number was empty.";

            if (!empty($errors)) {
                return back()
                    ->with('warning', $message)
                    ->with('import_errors', $errors);
            }

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    private function parseUspsDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
