<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageShare extends Model
{
    protected $fillable = [
        'item_id',
        'owner_id',
        'shared_with_user_id',
        'public_token',
        'permission',
        'password_hash',
        'expires_at',
        'download_count',
        'active',
        'share_type',
        'recipient_email',
        'allow_download',
        'access_version',
        'last_accessed_at',
        'email_verified_at',
        'invitation_sent_at',
    ];

    protected $hidden = ['public_token', 'password_hash'];

    protected $casts = [
        'expires_at' => 'datetime',
        'download_count' => 'integer',
        'active' => 'boolean',
        'allow_download' => 'boolean',
        'access_version' => 'integer',
        'last_accessed_at' => 'datetime',
        'email_verified_at' => 'datetime',
        'invitation_sent_at' => 'datetime',
    ];

    public function item()
    {
        return $this->belongsTo(UserStorageItem::class, 'item_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'shared_with_user_id');
    }

    public function scopeAvailable($query)
    {
        return $query->where('active', true)
            ->where(function ($expiry) {
                $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isAvailable()
    {
        return $this->active && (!$this->expires_at || $this->expires_at->isFuture());
    }
}
