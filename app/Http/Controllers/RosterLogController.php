<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;

class RosterLogController extends Controller
{
    protected function rosterAuditableTypes(): array
    {
        return [
            \App\Models\OrderItem::class,
            \App\Models\OrderItemsDetail::class,
            \App\Models\OrderItemsDetailPlayerName::class,
            \App\Models\ShippingOrderDetails::class,
            \App\Models\StoreOrderPlayerDetail::class,
        ];
    }

    public function roster_log(Request $request)
    {
        if (!auth()->user()->can('view roster logs')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $orders = Order::select('id', 'order_no', 'organization_id')
            ->with('organizationDetails:id,organization_name')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        $selectedOrderId = $request->input('order_id');
        $selectedItemId = $request->input('item_id');
        $selectedOrder = null;
        $selectedItem = null;
        $orderItems = collect();

        if (!empty($selectedOrderId)) {
            $selectedOrder = Order::with('organizationDetails')->find($selectedOrderId);

            if ($selectedOrder) {
                $orderItems = OrderItem::with([
                        'statusDetails',
                        'factoryDetails',
                        'fabricDetails',
                        'productDetails',
                    ])
                    ->where('order_id', $selectedOrder->id)
                    ->ordered()
                    ->get();

                if (!empty($selectedItemId)) {
                    $selectedItem = OrderItem::with([
                            'productDetails',
                            'statusDetails',
                            'orderItemAttributes.attribute',
                            'orderItemDetails.sizeDetails',
                            'orderItemDetails.playerDetails',
                        ])
                        ->where('order_id', $selectedOrder->id)
                        ->find($selectedItemId);
                }
            }
        }

        $squareMeta = [];
        if ($selectedItem) {
            $detailIds = $selectedItem->orderItemDetails->pluck('id');

            Audit::where('auditable_type', \App\Models\OrderItemsDetail::class)
                ->whereIn('auditable_id', $detailIds)
                ->where(function ($q) {
                    $q->where('new_values', 'like', '%"numseq_%')
                    ->orWhere('old_values', 'like', '%"numseq_%');
                })
                ->orderBy('created_at') // oldest first, so the latest overwrites
                ->get(['auditable_id', 'old_values', 'new_values', 'created_at'])
                ->each(function ($a) use (&$squareMeta) {
                    $old = is_string($a->old_values) ? json_decode($a->old_values, true) : (array) $a->old_values;
                    $new = is_string($a->new_values) ? json_decode($a->new_values, true) : (array) $a->new_values;
                    foreach (array_unique(array_merge(array_keys((array) $old), array_keys((array) $new))) as $k) {
                        if (strpos($k, 'numseq_') === 0) {
                            $squareMeta[$a->auditable_id][substr($k, 7)] = $a->created_at;
                        }
                    }
                });
        }

        // dd(
        //     Audit::where('new_values', 'like', '%numseq_%')->latest()->first()->getAttributes()
        // );

        return view('pages.roster_log.index', compact(
            'orders',
            'selectedOrderId',
            'selectedItemId',
            'selectedOrder',
            'selectedItem',
            'orderItems',
            'squareMeta'
        ));
    }

    public function getLogDetail(Request $request, $id, $type)
    {
        if (!auth()->user()->can('view roster logs')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response('<div class="text-danger p-3">Permission Not Granted!</div>', 403);
            }
            return redirect()->back()->withError('Permission Not Granted!');
        }

        if ($type === 'square') {
            $sequenceArrs = [
                'one','two','three','four','five','six','seven','eight','nine','ten',
                'eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen','twenty',
                'twenty_one','twenty_two','twenty_three','twenty_four','twenty_five',
                'twenty_six','twenty_seven','twenty_eight','twenty_nine','thirty',
                'thirty_one','thirty_two','thirty_three','thirty_four','thirty_five','thirty_six','thirty_seven','thirty_eight','thirty_nine','forty',
                'forty_one','forty_two','forty_three','forty_four','forty_five','forty_six','forty_seven','forty_eight','forty_nine','fifty',
                'fifty_one','fifty_two','fifty_three','fifty_four','fifty_five','fifty_six','fifty_seven','fifty_eight','fifty_nine','sixty',
                'sixty_one','sixty_two','sixty_three','sixty_four','sixty_five','sixty_six','sixty_seven','sixty_eight','sixty_nine','seventy',
                'seventy_one','seventy_two','seventy_three','seventy_four','seventy_five',
                'seventy_six','seventy_seven','seventy_eight','seventy_nine','eighty',
                'eighty_one','eighty_two','eighty_three','eighty_four','eighty_five','eighty_six','eighty_seven','eighty_eight','eighty_nine','ninety',
                'ninety_one','ninety_two','ninety_three','ninety_four','ninety_five','ninety_six','ninety_seven','ninety_eight','ninety_nine','hundred',
                'hundred_one','hundred_two','hundred_three','hundred_four','hundred_five','hundred_six','hundred_seven','hundred_eight','hundred_nine','hundred_ten',
                'hundred_eleven','hundred_twelve','hundred_thirteen','hundred_fourteen','hundred_fifteen','hundred_sixteen','hundred_seventeen','hundred_eighteen','hundred_nineteen','hundred_twenty',
                'hundred_twenty_one','hundred_twenty_two','hundred_twenty_three','hundred_twenty_four','hundred_twenty_five',
                'hundred_twenty_six','hundred_twenty_seven','hundred_twenty_eight','hundred_twenty_nine','hundred_thirty',
                'hundred_thirty_one','hundred_thirty_two','hundred_thirty_three','hundred_thirty_four','hundred_thirty_five','hundred_thirty_six','hundred_thirty_seven','hundred_thirty_eight','hundred_thirty_nine','hundred_forty',
                'hundred_forty_one','hundred_forty_two','hundred_forty_three','hundred_forty_four','hundred_forty_five','hundred_forty_six','hundred_forty_seven','hundred_forty_eight','hundred_forty_nine','hundred_fifty',
            ];

            $seq = $request->query('seq');
            $sizeName = $request->query('size', '');
            $currentValue = $request->query('current', '');

            // if (!in_array($seq, $sequenceArrs, true)) {
            $extraFields = ['qty', 'blanks'];

            if (!in_array($seq, array_merge($sequenceArrs, $extraFields), true)) {
                return response('<div class="text-danger p-3">Invalid roster slot.</div>', 422);
            }

            // $field = 'numseq_' . $seq;
            $field = in_array($seq, $extraFields, true) ? $seq : 'numseq_' . $seq;

            $audits = Audit::with('user:id,name')
                ->where('auditable_type', \App\Models\OrderItemsDetail::class)
                ->where('auditable_id', $id)
                ->where(function ($q) use ($field) {
                    $q->where('old_values', 'like', '%"' . $field . '"%')
                    ->orWhere('new_values', 'like', '%"' . $field . '"%');
                })
                ->orderByDesc('created_at')
                ->limit(50)
                ->get()
                ->filter(function ($audit) use ($field) {
                    $old = $audit->old_values ?? [];
                    $new = $audit->new_values ?? [];
                    if (is_string($old)) {
                        $old = json_decode($old, true) ?: [];
                    }
                    if (is_string($new)) {
                        $new = json_decode($new, true) ?: [];
                    }
                    return array_key_exists($field, (array) $old) || array_key_exists($field, (array) $new);
                })
                ->values();

            return view('pages.roster_log.partials.square_history', [
                'audits' => $audits,
                'field' => $field,
                'sizeName' => $sizeName,
                'currentValue' => $currentValue,
            ]);
        }

        $audit = Audit::whereIn('auditable_type', $this->rosterAuditableTypes())->findOrFail($id);
        $audits = $audit->getModified();

        return view('pages.roster_log.partials.view', compact('audits', 'type'));
    }

    public function roster_log_export(Request $request)
    {
        return redirect()->route('roster_log.index');
    }

    public function deleteLogDetail(Request $request)
    {
        return response()->json([
            'response' => 'error',
            'title' => 'Error!',
            'message' => 'Not available.',
        ]);
    }
}