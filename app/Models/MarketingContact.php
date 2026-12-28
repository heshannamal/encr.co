<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingContact extends Model
{
    protected $fillable = [
        'audience_id',
        'mailchimp_member_id',
        'subscriber_hash',
        'email',
        'first_name',
        'last_name',
        'contact_type',
        'platform',
        'status',
        'tags',
        'mailchimp_data',
        'last_synced_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'mailchimp_data' => 'array',
        'last_synced_at' => 'datetime',
    ];
}
