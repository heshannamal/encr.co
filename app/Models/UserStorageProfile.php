<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageProfile extends Model
{
    protected $fillable = [
        'user_id',
        'quota_bytes',
        'used_bytes',
        'status',
        'web_disk_enabled',
        'web_disk_username',
        'web_disk_login_key',
        'web_disk_password_hash',
        'web_disk_created_at',
        'web_disk_last_connected_at',
        'encoredisk_account',
        'encoredisk_fingerprint',
        'encoredisk_home',
        'encoredisk_access',
        'encoredisk_state',
        'encoredisk_synced_at',
        'encoredisk_error',
        'web_disk_directory',
        'web_disk_access',
        'cpanel_synced_at',
        'last_usage_scan_at',
        'last_error',
    ];

    protected $hidden = ['web_disk_password_hash'];

    protected $casts = [
        'quota_bytes' => 'integer',
        'used_bytes' => 'integer',
        'web_disk_enabled' => 'boolean',
        'web_disk_created_at' => 'datetime',
        'web_disk_last_connected_at' => 'datetime',
        'encoredisk_synced_at' => 'datetime',
        'cpanel_synced_at' => 'datetime',
        'last_usage_scan_at' => 'datetime',
    ];

    public function hasNativeWebDiskAccount(): bool
    {
        return (bool) ($this->web_disk_login_key && $this->web_disk_password_hash && $this->web_disk_enabled);
    }

    public function hasManagedEncorediskAccount(): bool
    {
        return (bool) $this->encoredisk_account;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getUsagePercentAttribute()
    {
        if ($this->quota_bytes <= 0) {
            return 0;
        }

        return min(100, round(($this->used_bytes / $this->quota_bytes) * 100, 1));
    }
}
