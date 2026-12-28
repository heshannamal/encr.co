<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\AttributeGroup;
use App\Models\CheckPayment;
use App\Models\ClouserType;
use App\Models\Contact;
use App\Models\EmbellishmentType;
use App\Models\ExFactory;
use App\Models\Fabric;
use App\Models\Factory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemFile;
use App\Models\OrderItemsDetail;
use App\Models\OrderItemsDetailPlayerName;
use App\Models\OrderStatus;
use App\Models\Organization;
use App\Models\OtherPayment;
use App\Models\PaymentLog;
use App\Models\PaypalPayment;
use App\Models\ShippingOrderDetails;
use App\Models\SubProduct;
use App\Models\User;
use App\Models\VenmoPayment;
use App\Traits\OrderCommenHelper;
use Carbon\Carbon;
use domainencore\Facades\OrdersCommenFacade\OrdersCommenFacade;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;

class OrderLogController extends Controller
{
    use OrderCommenHelper;

    protected $inventoryOrgIds;

    public function __construct()
    {
        $this->inventoryOrgIds = OrdersCommenFacade::getEncoreOrgIds()->toArray();
    }

    public function order_log(Request $request)
    {
        if (!auth()->user()->can('view order logs')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $validated = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        $ordersList = Order::select('id', 'order_no', 'organization_id')
            ->with('organizationDetails:id,organization_name')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        $selectedOrderId = $validated['order_id'] ?? null;
        $order = null;
        $orderDetails = collect();
        $orders = collect();
        $sections = [];

        $organizations = collect();
        $orderStatuses = collect();
        $Sales_rep_users = collect();
        $subProducts = collect();
        $orderTrait = $this;

        $Order_test_print_due_date = 'No available';
        $payment = 0.00;
        $processingFee = 0.00;
        $balnceToBePaid = 0.00;
        $paymentStatus = 0; // 0: Pending, 1: Partial, 2: Paid
        $totalStudioItemQty = 0;
        $totalItemQty = 0;

        if ($selectedOrderId) {
            $order = Order::with([
                'organizationDetails',
                'contactDetails',
                'userDetails',
                'orderProcessingUserDetails',
                'statusDetails',
                'contactOrganizations.contacts',
                'orderItems' => function ($query) {
                    $query->ordered()->with([
                        'productDetails',
                        'statusDetails',
                        'factoryDetails',
                        'fabricDetails',
                        'secFabricDetails',
                        'embellishmentDetails',
                        'orderItemAttributes.attribute',
                        'orderItemDetails.sizeDetails',
                        'orderItemDetails.playerDetails',
                    ]);
                },
            ])->findOrFail($selectedOrderId);

            $selectedOrder = $order;
            $orders = collect([$order]);
            $orderDetails = collect([$order]);

            $orgQuery = Organization::select('id', 'organization_name', 'pl_status')->where('active', 1);
            if ($this->isInventoryOrder($order->organization_id)) {
                $orgQuery->whereIn('id', $this->inventoryOrgIds);
            } else {
                $orgQuery->whereNotIn('id', $this->inventoryOrgIds);
            }
            $organizations = $orgQuery->orderBy('organization_name')->get();

            $orderStatuses = OrderStatus::select('id', 'status_name')
                ->where('active', 1)
                ->orderBy('id')
                ->get();

            $Sales_rep_users = User::select('id', 'name', 'profile_pic', 'user_role_id')
                ->whereJsonContains('role_id', '3')
                ->orderBy('name')
                ->where('active', 1)
                ->get();

            $subProducts = SubProduct::orderBy('product_name')
                ->where('active', 1)
                ->get();

            // Test print due date
            $test_print_due_date_arr = [];
            foreach ($order->orderItems as $item) {
                if ($item->active == 1 && !empty($item->test_print_due_date)) {
                    try {
                        $test_print_due_date_arr[] = Carbon::createFromFormat('m/d/Y', $item->test_print_due_date);
                    } catch (\Exception $e) {
                        try {
                            $test_print_due_date_arr[] = Carbon::parse($item->test_print_due_date);
                        } catch (\Exception $e2) {
                        }
                    }
                }

                if ($item->is_studio_item == 1) {
                    $totalStudioItemQty += (int) $item->qty;
                } else {
                    $totalItemQty += (int) $item->qty;
                }
            }

            if (count($test_print_due_date_arr) > 0) {
                usort($test_print_due_date_arr, function ($a, $b) {
                    return $b <=> $a;
                });
                $Order_test_print_due_date = $test_print_due_date_arr[0]->format('m/d/Y');
            }

            // Payments
            $cardPayment = PaymentLog::where('order_id', $selectedOrderId)->sum('amount');
            $checkPayment = CheckPayment::where('order_id', $selectedOrderId)->where('is_approved', 1)->sum('amount');
            $otherPayment = OtherPayment::where('order_id', $selectedOrderId)->where('is_approved', 1)->sum('amount');
            $paypalPayement = PaypalPayment::where('order_id', $selectedOrderId)->where('is_approved', 1)->sum('amount');
            $venmoPayment = VenmoPayment::where('order_id', $selectedOrderId)->where('is_approved', 1)->sum('amount');

            if ($cardPayment > 0 && $paypalPayement > 0) {
                $payment = round(((($cardPayment + $paypalPayement) * 100) / 103), 2) + $checkPayment + $venmoPayment + $otherPayment;
            } elseif ($cardPayment > 0 && $paypalPayement == 0) {
                $payment = round(($cardPayment * 100) / 103, 2) + $checkPayment + $venmoPayment + $otherPayment;
            } elseif ($cardPayment == 0 && $paypalPayement > 0) {
                $payment = $checkPayment + round((($paypalPayement * 100) / 103), 2) + $venmoPayment + $otherPayment;
            } else {
                $payment = round(($cardPayment + $checkPayment + $paypalPayement + $venmoPayment + $otherPayment), 2);
            }

            $orderTotal = (float) $order->order_total;
            $totalPayment = round($cardPayment, 2) + round($paypalPayement, 2);

            if ($payment == 0 && $orderTotal > 0) {
                $paymentStatus = 0; // Pending
            } elseif ($payment < round($orderTotal, 2) && $payment > 0) {
                $paymentStatus = 1; // Partial
                $balnceToBePaid = $orderTotal - $payment;
                $processingFee = round(($cardPayment + $paypalPayement) * 3 / 103, 2);
            } else {
                $paymentStatus = 2; // Paid
                if ($totalPayment > 0 && $totalPayment > $orderTotal) {
                    $processingFee = round(($cardPayment + $paypalPayement) * 3 / 103, 2);
                }
            }

            if ($orderTotal == 0) {
                $balnceToBePaid = 0;
            }
        }

        return view('pages.order_log.index', [
            'orders' => $orders,
            'ordersList' => $ordersList,
            'selectedOrderId' => $selectedOrderId,
            'selectedOrder' => $order,
            'order' => $order,
            'orderDetails' => $orderDetails,
            'organizations' => $organizations,
            'orderStatuses' => $orderStatuses,
            'Sales_rep_users' => $Sales_rep_users,
            'subProducts' => $subProducts,
            'orderTrait' => $orderTrait,
            'Order_test_print_due_date' => $Order_test_print_due_date,
            'payment' => $payment,
            'processingFee' => $processingFee,
            'balnceToBePaid' => $balnceToBePaid,
            'paymentStatus' => $paymentStatus,
            'totalStudioItemQty' => $totalStudioItemQty,
            'totalItemQty' => $totalItemQty,
        ]);
    }

    public function item_log(Request $request, $orderId, $orderItemId)
    {
        if (!auth()->user()->can('view order logs')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $order = Order::with([
            'organizationDetails.contactOrganizations.contacts',
            'contactDetails',
            'userDetails',
            'statusDetails',
            'contactOrganizations.contacts',
            'orderItems' => function ($query) use ($orderItemId) {
                $query->where('id', $orderItemId);
            },
            'orderItems.orderItemDetails.playerDetails',
            'orderItems.orderItemDetails.sizeDetails',
            'orderItems.productDetails.productFactories.factory',
            'orderItems.embellishmentDetails',
            'orderItems.factoryDetails',
            'orderItems.exFactoryDetails',
            'orderItems.orderItemFiles',
            'orderItems.productAttributes.attributes',
            'orderItems.orderItemAttributes.attribute',
            'orderItems.productFabrics.fabrics',
            'orderItems.subProduct.embellishmentTypes',
            'orderItems.productEmbellishmentTypes.embellishmentTypes',
            'orderItems.statusDetails',
            'orderItems.notifiedUser',
        ])->findOrFail($orderId);

        abort_if($order->orderItems->isEmpty(), 404, 'Order item not found');

        $orderItem = $order->orderItems->first();

        $orgQuery = Organization::select('id', 'organization_name', 'pl_status')->where('active', 1);
        if ($this->isInventoryOrder($order->organization_id)) {
            $orgQuery->whereIn('id', $this->inventoryOrgIds);
        } else {
            $orgQuery->whereNotIn('id', $this->inventoryOrgIds);
        }
        $organizations = $orgQuery->orderBy('organization_name')->get();

        $orderStatuses = OrderStatus::select('id', 'status_name')
            ->where('active', 1)
            ->orderBy('id')
            ->get();

        $subProducts = SubProduct::orderBy('product_name')
            ->where('active', 1)
            ->get();

        $factories = Factory::where('active', 1)->orderBy('factory_name')->get();
        $fabrics = Fabric::where('active', 1)->orderBy('fabric_name')->get();
        $attributes = Attribute::where('active', 1)->where('is_sub_attribute', 0)->orderBy('id')->get();
        $attributeGroups = AttributeGroup::with('groupAttributes')->where('active', 1)->orderBy('id')->get();
        $clouser_types = ClouserType::where('active', 1)->orderBy('clouser_name')->get();
        $embellishmentTypes = EmbellishmentType::where('active', 1)->orderBy('embellishment_name')->get();

        // Contact / ExFactory list
        $results = [];
        if ($order && $order->organizationDetails) {
            foreach ($order->organizationDetails->contactOrganizations as $contactOrganization) {
                foreach ($contactOrganization->contacts as $contact) {
                    $results[] = [
                        'id' => 'con_' . $contact->id,
                        'name' => trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? '')),
                        'type' => 'contact',
                        'table_id' => $contact->id,
                    ];
                }
            }
        }

        $exFactories = ExFactory::where('order_item_id', $orderItemId)
            ->where('active', 1)
            ->orderBy('ex_factory_name')
            ->get(['id', 'contact_id', 'ex_factory_name']);

        foreach ($exFactories as $exFactory) {
            $contactKey = $exFactory->contact_id ?: null;
            $isDuplicate = $contactKey && in_array($contactKey, array_column($results, 'table_id'));

            if ($isDuplicate) {
                $results = array_filter($results, function ($result) use ($contactKey) {
                    return !($result['type'] === 'contact' && $result['table_id'] == $contactKey);
                });
            }

            $results[] = [
                'id' => 'ex_' . $exFactory->id,
                'name' => $exFactory->ex_factory_name,
                'type' => 'exFactory',
                'table_id' => $exFactory->id,
            ];
        }

        $orderTrait = $this;

        return view('pages.order_log.item_log', [
            'order' => $order,
            'orderItem' => $orderItem,
            'organizations' => $organizations,
            'orderStatuses' => $orderStatuses,
            'subProducts' => $subProducts,
            'factories' => $factories,
            'fabrics' => $fabrics,
            'attributes' => $attributes,
            'attributeGroups' => $attributeGroups,
            'clouser_types' => $clouser_types,
            'embellishmentTypes' => $embellishmentTypes,
            'exFactories' => $results,
            'orderTrait' => $orderTrait,
        ]);
    }

    public function history(Request $request, $orderId, $type, $recordId, $field)
    {
        if (!auth()->user()->can('view order logs')) {
            return response(
                '<div class="text-danger p-3">Permission Not Granted!</div>',
                403
            );
        }

        $order = Order::with('orderItems.orderItemDetails.playerDetails')
            ->findOrFail($orderId);

        $itemIds = $order->orderItems->pluck('id')->all();
        $detailIds = [];

        foreach ($order->orderItems as $item) {
            foreach ($item->orderItemDetails as $detail) {
                $detailIds[] = $detail->id;
            }
        }

        $models = [
            'order' => Order::class,
            'item' => OrderItem::class,
            'roster' => OrderItemsDetail::class,
            'player' => OrderItemsDetailPlayerName::class,
            'shipping' => ShippingOrderDetails::class,
            'contact' => Contact::class,
            'item_file' => OrderItemFile::class,
        ];

        abort_unless(isset($models[$type]), 404);

        $modelClass = $models[$type];

        if ($type === 'item_file') {
            $orderItem = OrderItem::where('order_id', $order->id)
                ->findOrFail($recordId);

            $allowedFields = [
                'tech_pack_files',
                'tech_pack_images',
                'test_print_images',
                'product_picture_raw_images',
                'product_picture_edited_images',
            ];
            abort_unless(in_array($field, $allowedFields, true), 404);

            $fileIds = OrderItemFile::where('order_item_id', $orderItem->id)
                ->pluck('id')
                ->all();

            $audits = Audit::with('user')
                ->where('auditable_type', $modelClass)
                ->where(function ($query) use ($fileIds, $orderItem) {
                    if (!empty($fileIds)) {
                        $query->whereIn('auditable_id', $fileIds)
                            ->orWhere('source', 'like', '%"Order Item":' . $orderItem->id . '%');
                    } else {
                        $query->where('source', 'like', '%"Order Item":' . $orderItem->id . '%');
                    }
                })
                ->where(function ($query) use ($field) {
                    $query->where('old_values', 'like', '%"' . $field . '"%')
                        ->orWhere('new_values', 'like', '%"' . $field . '"%');
                })
                ->orderByDesc('created_at')
                ->get()
                ->filter(function ($audit) use ($field) {
                    $oldValues = $audit->old_values ?? [];
                    $newValues = $audit->new_values ?? [];

                    if (is_string($oldValues)) {
                        $oldValues = json_decode($oldValues, true) ?: [];
                    }

                    if (is_string($newValues)) {
                        $newValues = json_decode($newValues, true) ?: [];
                    }

                    return array_key_exists($field, (array) $oldValues)
                        || array_key_exists($field, (array) $newValues);
                })
                ->values();

            return view('pages.order_log.partials.history', [
                'audits' => $audits,
                'field' => $field,
                'label' => ucwords(str_replace('_', ' ', $field)),
            ]);
        }

        if ($type === 'order') {
            abort_unless((int) $recordId === (int) $order->id, 404);
            $record = Order::findOrFail($recordId);
        } elseif ($type === 'item') {
            $record = OrderItem::where('order_id', $order->id)
                ->findOrFail($recordId);
        } elseif ($type === 'roster') {
            $record = OrderItemsDetail::whereIn('order_item_id', $itemIds)
                ->findOrFail($recordId);
        } elseif ($type === 'player') {
            $record = OrderItemsDetailPlayerName::whereIn('order_items_detail_id', $detailIds)
                ->findOrFail($recordId);
        } elseif ($type === 'contact') {
            $record = Contact::findOrFail($recordId);
        } else {
            $record = ShippingOrderDetails::where(function ($query) use ($order, $itemIds, $detailIds) {
                $query->where('order_id', $order->id);

                if (!empty($itemIds)) {
                    $query->orWhereIn('order_item_id', $itemIds);
                }

                if (!empty($detailIds)) {
                    $query->orWhereIn('order_item_detail_id', $detailIds);
                }
            })->findOrFail($recordId);
        }

        abort_unless(array_key_exists($field, $record->getAttributes()), 404);

        $audits = Audit::with('user')
            ->where('auditable_type', $modelClass)
            ->where('auditable_id', $record->getKey())
            ->where(function ($query) use ($field) {
                $query->where('old_values', 'like', '%"' . $field . '"%')
                    ->orWhere('new_values', 'like', '%"' . $field . '"%');
            })
            ->orderByDesc('created_at')
            ->get()
            ->filter(function ($audit) use ($field) {
                $oldValues = $audit->old_values ?? [];
                $newValues = $audit->new_values ?? [];

                if (is_string($oldValues)) {
                    $oldValues = json_decode($oldValues, true) ?: [];
                }

                if (is_string($newValues)) {
                    $newValues = json_decode($newValues, true) ?: [];
                }

                return array_key_exists($field, (array) $oldValues)
                    || array_key_exists($field, (array) $newValues);
            })
            ->values();

        return view('pages.order_log.partials.history', [
            'audits' => $audits,
            'field' => $field,
            'label' => ucwords(str_replace('_', ' ', $field)),
        ]);
    }
}
