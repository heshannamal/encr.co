<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddStorageShareEmailTemplates extends Migration
{
    public function up()
    {
        $templates = [
            'key_email_storage_share_invitation' => [
                'name' => 'Encore Cloud - Share Invitation',
                'function_name' => 'Storage Share Invitation',
                'subject' => '{{ $sender_name }} shared an item with you',
                'file' => 'storage_share_invitation.blade.php',
                'description' => 'Invitation to a shared Encore Cloud item.',
            ],
            'key_email_storage_share_otp' => [
                'name' => 'Encore Cloud - Email Verification',
                'function_name' => 'Storage Share OTP Verification',
                'subject' => 'Encore Cloud - Your verification code',
                'file' => 'storage_share_otp.blade.php',
                'description' => 'One-time code sent only to the authorized recipient.',
            ],
        ];
        foreach ($templates as $key => $entry) {
            // Preserve existing admin-customized templates.
            if (DB::table('email_notifications')->where('template_key', $key)->exists()) continue;
            DB::table('email_notifications')->insert([
                'template_key' => $key,
                'name' => $entry['name'],
                'function_name' => $entry['function_name'],
                'controller' => 'StorageSharePortalController',
                'subject' => $entry['subject'],
                'body' => file_get_contents(resource_path('views/emails/' . $entry['file'])),
                'description' => $entry['description'],
                'active' => 1,
                'environment' => 1,
                'custom_email' => json_encode(['to' => ['custom_email' => 1]]),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        // Leave admin-customized templates intact. No secrets or OTPs are
        // stored in the templates, and no old code calls these new keys.
    }
}
