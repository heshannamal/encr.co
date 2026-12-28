<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryAddedOrderItem extends Model
{
    use HasFactory;

    protected $table = 'inventory_added_order_items';

    protected $fillable = [
        'inventory_added_order_id',
        'order_id',
        'order_item_id',
        'inventory_type_id',
        'inventory_type_name',
        'sent_by',
    ];

    public function inventoryAddedOrder()
    {
        return $this->belongsTo(InventoryAddedOrder::class, 'inventory_added_order_id', 'id');
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id', 'id');
    }

    public function sentBy()
    {
        return $this->belongsTo(User::class, 'sent_by', 'id');
    }
}
