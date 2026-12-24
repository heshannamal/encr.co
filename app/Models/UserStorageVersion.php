<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'created_by',
        'version_number',
        'relative_path',
        'size',
        'checksum',
        'mime_type',
        'created_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'size' => 'integer',
        'created_at' => 'datetime',
    ];

    public function item()
    {
        return $this->belongsTo(UserStorageItem::class, 'item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
