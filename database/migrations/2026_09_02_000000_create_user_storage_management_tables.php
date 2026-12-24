<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserStorageManagementTables extends Migration
{
    public function up()
    {
        Schema::create('user_storage_profiles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->unique();
            $table->unsignedBigInteger('quota_bytes')->default(16106127360);
            $table->unsignedBigInteger('used_bytes')->default(0);
            $table->string('status', 20)->default('enabled')->index();
            $table->boolean('web_disk_enabled')->default(false);
            $table->string('web_disk_username')->nullable();
            $table->string('web_disk_directory')->nullable();
            $table->string('web_disk_access', 20)->default('read_write');
            $table->timestamp('cpanel_synced_at')->nullable();
            $table->timestamp('last_usage_scan_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('user_storage_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('default_quota_bytes')->default(16106127360);
            $table->unsignedBigInteger('max_upload_bytes')->default(5368709120);
            $table->text('blocked_extensions')->nullable();
            $table->unsignedInteger('trash_retention_days')->default(30);
            $table->unsignedInteger('default_share_expiry_days')->default(30);
            $table->unsignedTinyInteger('warning_threshold_one')->default(80);
            $table->unsignedTinyInteger('warning_threshold_two')->default(90);
            $table->unsignedTinyInteger('warning_threshold_three')->default(100);
            $table->boolean('allow_external_sharing')->default(false);
            $table->boolean('allow_public_links')->default(false);
            $table->boolean('versioning_enabled')->default(true);
            $table->string('base_directory')->default('enco-cloud');
            $table->timestamps();
        });

        Schema::create('user_storage_admin_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('admin_user_id');
            $table->unsignedInteger('target_user_id')->nullable();
            $table->string('action', 80)->index();
            $table->text('description');
            $table->longText('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['target_user_id', 'created_at']);
            $table->index(['admin_user_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_storage_admin_logs');
        Schema::dropIfExists('user_storage_settings');
        Schema::dropIfExists('user_storage_profiles');
    }
}
