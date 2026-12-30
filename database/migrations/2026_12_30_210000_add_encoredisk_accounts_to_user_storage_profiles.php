<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEncorediskAccountsToUserStorageProfiles extends Migration
{
    public function up()
    {
        Schema::table('user_storage_profiles', function (Blueprint $table) {
            $table->string('encoredisk_account', 190)->nullable()->unique();
            $table->string('encoredisk_fingerprint', 64)->nullable();
            $table->string('encoredisk_home', 1024)->nullable();
            $table->string('encoredisk_access', 20)->nullable();
            $table->string('encoredisk_state', 24)->nullable();
            $table->timestamp('encoredisk_synced_at')->nullable();
            $table->string('encoredisk_error', 255)->nullable();
        });
    }

    public function down()
    {
        // Dropping the binding metadata while remote accounts exist would orphan them.
        if (\Illuminate\Support\Facades\DB::table('user_storage_profiles')->whereNotNull('encoredisk_account')->exists()) {
            throw new \RuntimeException('Revoke and verify Encoredisk accounts before rolling back this migration.');
        }
        Schema::table('user_storage_profiles', function (Blueprint $table) {
            $table->dropUnique('user_storage_profiles_encoredisk_account_unique');
            $table->dropColumn(['encoredisk_account', 'encoredisk_fingerprint', 'encoredisk_home',
                'encoredisk_access', 'encoredisk_state', 'encoredisk_synced_at', 'encoredisk_error']);
        });
    }
}
