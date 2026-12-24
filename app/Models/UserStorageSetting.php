<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserStorageSetting extends Model
{
    protected $fillable = [
        'default_quota_bytes',
        'max_upload_bytes',
        'blocked_extensions',
        'trash_retention_days',
        'default_share_expiry_days',
        'warning_threshold_one',
        'warning_threshold_two',
        'warning_threshold_three',
        'allow_external_sharing',
        'allow_public_links',
        'versioning_enabled',
        'base_directory',
    ];

    protected $casts = [
        'default_quota_bytes' => 'integer',
        'max_upload_bytes' => 'integer',
        'trash_retention_days' => 'integer',
        'default_share_expiry_days' => 'integer',
        'warning_threshold_one' => 'integer',
        'warning_threshold_two' => 'integer',
        'warning_threshold_three' => 'integer',
        'allow_external_sharing' => 'boolean',
        'allow_public_links' => 'boolean',
        'versioning_enabled' => 'boolean',
    ];
}
