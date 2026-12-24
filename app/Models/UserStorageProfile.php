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
        'web_disk_directory',
        'web_disk_access',
        'cpanel_synced_at',
        'last_usage_scan_at',
        'last_error',
    ];

    protected $casts = [
        'quota_bytes' => 'integer',
        'used_bytes' => 'integer',
        'web_disk_enabled' => 'boolean',
        'cpanel_synced_at' => 'datetime',
        'last_usage_scan_at' => 'datetime',
    ];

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
