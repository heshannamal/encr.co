<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNativeWebDiskCredentialsToStorageProfiles extends Migration
{
    public function up()
    {
        Schema::table('user_storage_profiles', function (Blueprint $table) {
            // Only provisioned native accounts claim a login key. Old cPanel
            // usernames may be duplicated and are deliberately not backfilled.
            $table->string('web_disk_login_key', 64)->nullable()->unique();
            $table->string('web_disk_password_hash', 255)->nullable();
            $table->timestamp('web_disk_created_at')->nullable();
            $table->timestamp('web_disk_last_connected_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('user_storage_profiles', function (Blueprint $table) {
            $table->dropUnique('user_storage_profiles_web_disk_login_key_unique');
        });
        Schema::table('user_storage_profiles', function (Blueprint $table) {
            $table->dropColumn(['web_disk_login_key', 'web_disk_password_hash',
                'web_disk_created_at', 'web_disk_last_connected_at']);
        });
    }
}
