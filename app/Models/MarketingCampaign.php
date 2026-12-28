<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketingCampaign extends Model
{
    protected $fillable = [
        'mailchimp_campaign_id',
        'title',
        'subject_line',
        'audience_id',
        'segment_id',
        'template_id',
        'status',
        'send_time',
        'emails_sent',
        'open_rate',
        'click_rate',
        'mailchimp_data',
        'last_synced_at',
    ];

    protected $casts = [
        'send_time' => 'datetime',
        'mailchimp_data' => 'array',
        'last_synced_at' => 'datetime',
        'open_rate' => 'float',
        'click_rate' => 'float',
    ];
}
