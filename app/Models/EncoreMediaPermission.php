<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EncoreMediaPermission extends Model
{
    protected $fillable = [
        'user_id',
        'relative_path',
        'path_hash',
        'can_view',
        'can_edit',
        'can_delete',
        'granted_by',
        'expires_at',
        'active',
    ];

    protected $casts = [
        'can_view' => 'boolean',
        'can_edit' => 'boolean',
        'can_delete' => 'boolean',
        'expires_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantor()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function isAvailable()
    {
        return $this->active && (!$this->expires_at || $this->expires_at->isFuture());
    }
}
