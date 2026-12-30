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
        'encoredisk_account',
        'encoredisk_fingerprint',
        'encoredisk_home',
        'encoredisk_access',
        'encoredisk_state',
        'encoredisk_synced_at',
        'encoredisk_error',
        'web_disk_directory',
        'web_disk_access',
        'last_usage_scan_at',
        'last_error',
    ];

    // Old deployments may still contain the retired credential until the SQL upgrade.
    protected $hidden = ['web_disk_password_hash'];

    protected $casts = [
        'quota_bytes' => 'integer',
        'used_bytes' => 'integer',
        'web_disk_enabled' => 'boolean',
        'encoredisk_synced_at' => 'datetime',
        'last_usage_scan_at' => 'datetime',
    ];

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
