<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageUpload extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'parent_id',
        'replace_item_id',
        'original_name',
        'temporary_path',
        'total_size',
        'chunk_size',
        'total_chunks',
        'uploaded_chunks',
        'expected_checksum',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'total_size' => 'integer',
        'chunk_size' => 'integer',
        'total_chunks' => 'integer',
        'uploaded_chunks' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(UserStorageItem::class, 'parent_id');
    }

    public function replacement()
    {
        return $this->belongsTo(UserStorageItem::class, 'replace_item_id');
    }
}
