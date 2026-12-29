<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExtendUserStorageSharing extends Migration
{
    public function up()
    {
        Schema::table('user_storage_shares', function (Blueprint $table) {
            $table->string('share_type', 16)->default('internal')->index();
            $table->string('recipient_email', 254)->nullable();
            $table->boolean('allow_download')->default(true);
            $table->unsignedInteger('access_version')->default(1);
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('invitation_sent_at')->nullable();
        });
        DB::table('user_storage_shares')->whereNotNull('public_token')
            ->whereNull('shared_with_user_id')->update(['share_type' => 'public']);

        Schema::table('user_storage_settings', function (Blueprint $table) {
            $table->boolean('allow_internal_sharing')->default(true);
            $table->boolean('require_public_share_password')->default(false);
            $table->boolean('allow_share_folder_download')->default(true);
            $table->unsignedInteger('max_share_expiry_days')->default(3650);
            $table->unsignedSmallInteger('share_otp_minutes')->default(10);
            $table->unsignedTinyInteger('share_otp_attempts')->default(5);
            $table->unsignedSmallInteger('share_session_hours')->default(24);
        });

        Schema::create('user_storage_share_verifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('share_id')->index();
            $table->string('challenge_id', 64)->unique();
            $table->string('session_binding', 64);
            $table->string('otp_hash', 64);
            $table->unsignedInteger('access_version');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_storage_share_access_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('share_id')->index();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedInteger('owner_id')->index();
            $table->string('action', 40);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['owner_id', 'created_at'], 'storage_share_log_owner_date');
        });
    }

    public function down()
    {
        // Old code treats every token as a public link. Revoke email-only
        // shares BEFORE removing their type so rollback cannot expose them.
        DB::table('user_storage_shares')->where('share_type', 'email')->update([
            'active' => false, 'public_token' => null,
        ]);
        DB::table('user_storage_shares')->where('allow_download', false)->update(['active' => false]);
        Schema::dropIfExists('user_storage_share_verifications');
        Schema::dropIfExists('user_storage_share_access_logs');
        Schema::table('user_storage_shares', function (Blueprint $table) {
            $table->dropIndex(['share_type']);
        });
        Schema::table('user_storage_shares', function (Blueprint $table) {
            $table->dropColumn(['share_type', 'recipient_email', 'allow_download', 'access_version',
                'last_accessed_at', 'email_verified_at', 'invitation_sent_at']);
        });
        Schema::table('user_storage_settings', function (Blueprint $table) {
            $table->dropColumn(['allow_internal_sharing', 'require_public_share_password',
                'allow_share_folder_download', 'max_share_expiry_days', 'share_otp_minutes',
                'share_otp_attempts', 'share_session_hours']);
        });
    }
}
