<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RetireNativeWebDiskCredentials extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('user_storage_profiles', 'encoredisk_account')) {
            throw new RuntimeException('Apply the Encoredisk account migration before retiring native credentials.');
        }

        // Legacy native/cPanel flags are not proof that Webuzo provisioned a login.
        // Do not modify the username, directory, quota, storage status or bound Webuzo records.
        DB::table('user_storage_profiles')->whereNull('encoredisk_account')->update([
            'web_disk_enabled' => false,
            'encoredisk_error' => null,
        ]);
        DB::table('user_storage_profiles')->whereNotNull('encoredisk_account')->where('encoredisk_state', 'active')
            ->update(['web_disk_enabled' => true]);

        // The original unique key is dropped automatically with its column on MySQL.
        // SQLite requires the explicit index drop first (used by isolated tests).
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS user_storage_profiles_web_disk_login_key_unique');
        }
        foreach (['web_disk_login_key', 'web_disk_password_hash', 'web_disk_created_at',
            'web_disk_last_connected_at', 'cpanel_synced_at'] as $column) {
            if (Schema::hasColumn('user_storage_profiles', $column)) {
                DB::statement('ALTER TABLE `user_storage_profiles` DROP COLUMN `' . $column . '`');
            }
        }
    }

    public function down()
    {
        throw new RuntimeException('Retired password hashes cannot be recovered. Restore a verified database backup if rollback is required.');
    }
}
