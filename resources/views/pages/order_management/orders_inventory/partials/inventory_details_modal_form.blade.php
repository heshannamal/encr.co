@php
    $addedItems = $addedItems ?? [];
    $pendingItems = $pendingItems ?? [];
    $addedCount = count($addedItems);
    $pendingCount = count($pendingItems);
    $totalItemsCount = $addedCount + $pendingCount;
    $isSplitView = $addedCount > 0 && $pendingCount > 0;
    $isPartiallySent = isset($inventory) && (int) $inventory->status === 4;
    $canAddMore = $pendingCount > 0 && (!isset($inventory) || !in_array((int) $inventory->status, [1, 2], true));
@endphp

<form action="{{ route('inventory_orders.add_to_inventory') }}" method="POST" id="inventory_detail_form" data-order-no="{{ $order->order_no }}" novalidate>
    @csrf
    <input type="hidden" id="order_id" name="order_id" value="{{ $order->id }}">

    <div id="inventory_modal_feedback_alert" class="inventory-feedback-alert d-none">
        <i class="fas fa-check-circle"></i>
        <span class="inventory-alert-text"></span>
    </div>

    <div id="inventory_modal_validation_alert" class="inventory-validation-alert d-none">
        <i class="fas fa-exclamation-circle"></i>
        <span class="inventory-alert-text"></span>
    </div>

    @if ($addedCount > 0)
        <div class="inventory-section-block">
            <div class="inventory-section-header {{ $isPartiallySent ? 'inventory-collapsible-header' : '' }}"
                 @if ($isPartiallySent)
                     role="button"
                     tabindex="0"
                     aria-expanded="false"
                     aria-controls="inventory_added_items_collapse"
                     data-target="#inventory_added_items_collapse"
                     title="Click to show or hide added items"
                 @endif>
                <span class="inventory-section-title">
                    @if ($isPartiallySent)
                        <i class="fas fa-chevron-right inventory-collapse-chevron"></i>
                    @endif
                    <i class="fas fa-check-circle text-success"></i>
                    Added Items
                </span>
                <span class="d-inline-flex align-items-center" style="gap: 0.45rem;">
                    <span class="inventory-section-count is-added">{{ $addedCount }} of {{ $totalItemsCount }} added</span>
                </span>
            </div>
            <div id="inventory_added_items_collapse"
                 class="inventory-items-table-wrap table-responsive {{ $isSplitView ? 'is-split' : '' }}"
                 @if ($isPartiallySent) style="display: none;" @endif>
                <table class="table inventory-items-table">
                    <thead>
                        <tr>
                            <th style="width: 68px;">SI No</th>
                            <th>Item</th>
                            <th class="text-center" style="width: 80px;">Qty</th>
                            <th class="text-right" style="width: 125px;">Unit Price ($)</th>
                            <th class="text-center" style="width: 155px;">Inventory</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($addedItems as $idx => $addedItem)
                            @php
                                $orderItem = $addedItem['order_item'];
                            @endphp
                            <tr class="is-added-row">
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $orderItem->subProduct->product_name ?? '' }}</td>
                                <td class="text-center">{{ $orderItem->qty }}</td>
                                <td class="text-right">{{ number_format($orderItem->unit_price, 2) }}</td>
                                <td class="text-center">
                                    <span class="inventory-type-pill">{{ $addedItem['inventory_type_name'] ?? 'N/A' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($pendingCount > 0)
        <div class="inventory-section-block {{ $addedCount > 0 ? 'mt-3' : '' }}">
            @if ($addedCount > 0)
                <div class="inventory-section-header">
                    <span class="inventory-section-title">
                        <i class="fas fa-list-ul text-warning"></i>
                        Items Yet to Be Added
                    </span>
                    <span class="inventory-section-count is-pending">{{ $pendingCount }} remaining</span>
                </div>
            @endif
            <div class="inventory-items-table-wrap table-responsive {{ $isSplitView ? 'is-split' : '' }}">
                <table class="table inventory-items-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 48px;">
                                <input type="checkbox" id="select_all_inventory_items" class="pointer" title="Select All">
                            </th>
                            <th style="width: 72px;">SI No</th>
                            <th>Item</th>
                            <th class="text-center" style="width: 85px;">Qty</th>
                            <th class="text-right" style="width: 135px;">Unit Price ($)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingItems as $key => $orderItem)
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="inventory-item-checkbox pointer" name="order_item_ids[]" value="{{ $orderItem->id }}">
                                </td>
                                <td>{{ $key + 1 }}</td>
                                <td>{{ $orderItem->subProduct->product_name ?? '' }}</td>
                                <td class="text-center">{{ $orderItem->qty }}</td>
                                <td class="text-right">{{ number_format($orderItem->unit_price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($addedCount === 0)
        <div class="inventory-items-table-wrap table-responsive">
            <table class="table inventory-items-table">
                <thead>
                    <tr>
                        <th style="width: 72px;">SI No</th>
                        <th>Item</th>
                        <th class="text-center" style="width: 85px;">Qty</th>
                        <th class="text-right" style="width: 135px;">Unit Price ($)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No items found for this order.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif

    @if (isset($inventory))
        @if ((int) $inventory->status === 4)
            <div class="inventory-status-banner status-partial">
                <i class="fas fa-clock"></i>
                <span>Partially Sent — {{ $addedCount }} of {{ $totalItemsCount }} items added. Add remaining items to send this order to inventory.</span>
            </div>
        @elseif ((int) $inventory->status === 1)
            <div class="inventory-status-banner status-sent">
                <i class="fas fa-check-circle"></i>
                <span>Order is sent to the Inventory by {{ $inventory->sentBy->name ?? '' }}</span>
            </div>
        @elseif ((int) $inventory->status === 2)
            <div class="inventory-status-banner status-added">
                <i class="fas fa-box"></i>
                <span>This Order is added in the Inventory</span>
            </div>
        @elseif ((int) $inventory->status === 3)
            <div class="inventory-status-banner status-rejected">
                <i class="fas fa-times-circle"></i>
                <span>This Order is rejected by the Inventory</span>
            </div>
        @endif
    @endif

    <div class="inventory-modal-footer-bar">
        <span id="selected_inventory_items_label" class="inventory-selected-pill d-none">
            <i class="fas fa-check-circle"></i>
            <span class="selected-count-text">0 items selected</span>
        </span>

        <div class="inventory-footer-controls">
            @if ($canAddMore)
                <div class="inventory-type-group">
                    <label class="inventory-type-label" for="inventory_type_id">Inventory Type</label>
                    <div class="inventory-type-select-wrap">
                        <select class="form-control select2-inventory-type" name="inventory_type_id" id="inventory_type_id">
                            <option value="">Select an Inventory Type</option>
                            @foreach ($inventoryTypes ?? [] as $inventoryType)
                                <option value="{{ $inventoryType['id'] }}">{{ trim($inventoryType['name']) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div class="inventory-action-btns">
                @if ($canAddMore)
                    <button type="submit" class="btn btn-inventory-primary" id="btn_add_to_inventory">Add to Inventory</button>
                @elseif (isset($inventory) && (int) $inventory->status === 1)
                    <button type="button" class="btn btn-outline-warning cancel-add-inventory" value="{{ $inventory->id }}">Start Over</button>
                @endif

                @if (isset($inventory) && (int) $inventory->status === 1)
                    <button type="button" class="btn btn-inventory-primary" data-dismiss="modal">Done</button>
                @else
                    <button type="button" class="btn btn-inventory-cancel" data-dismiss="modal">Cancel</button>
                @endif
            </div>
        </div>
    </div>
</form>

