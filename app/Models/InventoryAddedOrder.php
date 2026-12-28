<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class InventoryAddedOrder extends Model implements Auditable
{
    use AuditableTrait;
    use HasFactory;

    public const STATUS_CANCELED = 0;
    public const STATUS_SENT = 1;
    public const STATUS_ADDED = 2;
    public const STATUS_REJECTED = 3;
    public const STATUS_PARTIALLY_SENT = 4;

    protected $fillable = [
        'order_id',
        'inventory_type_id',
        'status',
        'sent_by',
        'responded_by',
        'inventory_id',
    ];

    public function sentBy()
    {
        return $this->belongsTo('App\Models\User', 'sent_by', 'id');
    }

    public function items()
    {
        return $this->hasMany(InventoryAddedOrderItem::class, 'inventory_added_order_id', 'id');
    }
}
