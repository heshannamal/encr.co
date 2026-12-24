<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'item_id',
        'action',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function item()
    {
        return $this->belongsTo(UserStorageItem::class, 'item_id');
    }
}
