<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class OrganizationEmail extends Model implements Auditable
{
    use AuditableTrait;
    use HasFactory;

    protected $fillable = [
        'user_id',
        'organization_id',
        'message_no',
        'conversation_id',
        'internetmessage_id',
        'subject',
        'sender_email',
        'sender',
        'body',
        'date',
        'ccRecipients',
        'bccRecipients',
        'toRecipients',
        'active',
    ];

    public function getAuditEvents(): array
    {
        return [
            'created',
            'updated',
            'deleted',
        ];
    }

    public function transformAudit(array $data): array
    {
        $organizationDetail = $this->organizationDetail;

        if ($organizationDetail) {
            $data['source'] = json_encode([
                'Organization' => $organizationDetail->id,
            ]);
        }

        return $data;
    }

    public function organizationDetail()
    {
        return $this->belongsTo(
            'App\Models\Organization',
            'organization_id'
        );
    }
}
