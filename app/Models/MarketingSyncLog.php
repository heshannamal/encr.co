<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingSyncLog extends Model
{
    protected $fillable = [
        'resource_type',
        'status',
        'processed',
        'failed',
        'message',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];
}
