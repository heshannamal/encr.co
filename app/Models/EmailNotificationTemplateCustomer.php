<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailNotificationTemplateCustomer extends Model
{
    public const TYPE_TO = 0;
    public const TYPE_CC = 1;
    public const TYPE_BCC = 2;

    protected $table = 'email_notification_template_customers';

    protected $fillable = [
        'template_id',
        'organization_id',
        'type',
        'contact_id',
    ];

    protected $casts = [
        'template_id' => 'integer',
        'organization_id' => 'integer',
        'type' => 'integer',
        'contact_id' => 'integer',
    ];

    public function template()
    {
        return $this->belongsTo(
            EmailNotification::class,
            'template_id'
        );
    }

    public function organization()
    {
        return $this->belongsTo(
            Organization::class,
            'organization_id'
        );
    }

    public function contact()
    {
        return $this->belongsTo(
            Contact::class,
            'contact_id'
        );
    }
     public static function getEmailsByType($templateId, $type)
    {
        return self::query()
            ->join(
                'contacts',
                'contacts.id',
                '=',
                'email_notification_template_customers.contact_id'
            )
            ->where(
                'email_notification_template_customers.template_id',
                $templateId
            )
            ->where(
                'email_notification_template_customers.type',
                $type
            )
            ->whereNotNull('contacts.email')
            ->where('contacts.email', '!=', '')
            ->distinct()
            ->pluck('contacts.email')
            ->filter()
            ->values()
            ->toArray();
    }
}
