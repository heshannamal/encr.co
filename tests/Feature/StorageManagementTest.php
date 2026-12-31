<?php

namespace Tests\Feature;

use App\Models\EncoreMediaPermission;
use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Models\UserStorageShare;
use App\Models\UserStorageVersion;
use App\Services\EncoreMediaService;
use App\Services\EncorediskAccountService;
use App\Services\EncorediskService;
use App\Services\UserDriveService;
use App\Services\StorageShareService;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Illuminate\Config\Repository as Configuration;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

/** Isolated SQLite + temporary files only; never boots the application's live database. */
class StorageManagementTest extends TestCase
{
    private $app;
    private $database;
    private $temporary;
    private $user;
    private $drive;
    private $mediaRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporary = sys_get_temp_dir() . '/encore-storage-test-' . bin2hex(random_bytes(8));
        mkdir($this->temporary, 0700, true);
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->useStoragePath($this->temporary . '/runtime');
        $this->app->instance('env', 'testing');
        $configuration = require dirname(__DIR__, 2) . '/config/user_storage.php';
        $configuration['driver'] = 'native';
        $configuration['base_directory'] = 'enco-cloud';
        $configuration['personal_directory'] = null;
        $configuration['local_root_path'] = $this->temporary;
        $configuration['encore_media_directory'] = 'media';
        $configuration['encore_media_admin_user_id'] = 99;
        $configuration['encoredisk']['enabled'] = false;
        $configuration['encoredisk']['username'] = 'encrec';
        $configuration['encoredisk']['application_database'] = ':memory:';
        $this->app->instance('config', new Configuration(['user_storage' => $configuration, 'app' => ['key' => 'test-only-verification-key']]));
        $this->app->instance('events', new Dispatcher($this->app));
        // Live Webuzo diagnostics log rejection categories through Laravel.
        $this->app->instance('log', new \Psr\Log\NullLogger());
        $this->database = new Manager($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->database->setAsGlobal();
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        $this->app->bind('db.schema', function () { return $this->database->schema(); });
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->app->instance('hash', new BcryptHasher(['rounds' => 4]));
        $this->app->instance(RateLimiter::class, new RateLimiter(new Repository(new ArrayStore())));
        $this->app->bind(\Illuminate\Contracts\Routing\ResponseFactory::class, function () {
            return new class {
                public function make($content = '', $status = 200, array $headers = []) {
                    return new \Illuminate\Http\Response($content, $status, $headers);
                }
                public function json($data = [], $status = 200, array $headers = []) {
                    return new \Illuminate\Http\JsonResponse($data, $status, $headers);
                }
                public function file($file, array $headers = []) {
                    return new \Symfony\Component\HttpFoundation\BinaryFileResponse($file, 200, $headers);
                }
            };
        });
        foreach ([
            '2026_09_02_000000_create_user_storage_management_tables.php' => 'CreateUserStorageManagementTables',
            '2026_09_02_010000_create_user_storage_file_tables.php' => 'CreateUserStorageFileTables',
            '2026_09_16_000000_create_encore_media_permissions_table.php' => 'CreateEncoreMediaPermissionsTable',
            '2026_12_28_200000_add_native_web_disk_credentials_to_storage_profiles.php' => 'AddNativeWebDiskCredentialsToStorageProfiles',
            '2026_12_30_210000_add_encoredisk_accounts_to_user_storage_profiles.php' => 'AddEncorediskAccountsToUserStorageProfiles',
            '2026_12_30_220000_retire_native_web_disk_credentials.php' => 'RetireNativeWebDiskCredentials',
            '2026_12_29_090000_extend_user_storage_sharing.php' => 'ExtendUserStorageSharing',
        ] as $file => $class) {
            require_once dirname(__DIR__, 2) . '/database/migrations/' . $file;
            (new $class())->up();
        }
        $this->database->schema()->create('users', function ($table) {
            $table->increments('id'); $table->string('email'); $table->string('password'); $table->boolean('active');
        });
        $this->user = new User();
        $this->user->id = 1;
        $this->user->active = 1;
        $this->drive = new UserDriveService();
        $this->drive->root($this->user);
        $this->mediaRoot = $this->temporary . '/media';
        mkdir($this->mediaRoot . '/Design/Approved', 0700, true);
        mkdir($this->mediaRoot . '/Private', 0700, true);
        file_put_contents($this->mediaRoot . '/Design/Approved/logo.txt', 'shared logo');
        file_put_contents($this->mediaRoot . '/Private/secret.txt', 'private');
    }

    protected function tearDown(): void
    {
        $this->database->getDatabaseManager()->disconnect();
        $this->removeFixture($this->temporary);
        Facade::clearResolvedInstances();
        parent::tearDown();
    }

    private function removeFixture($path)
    {
        // Only this test's random, verified temporary directory is removed.
        if (strpos($path, $this->temporary) !== 0) { throw new \RuntimeException('Invalid fixture path'); }
        if (is_link($path) || is_file($path)) { unlink($path); return; }
        foreach (scandir($path) as $name) {
            if ($name !== '.' && $name !== '..') { $this->removeFixture($path . '/' . $name); }
        }
        rmdir($path);
    }

    private function uploadFixture()
    {
        return \App\Models\UserStorageUpload::create([
            'uuid' => 'resume-test', 'user_id' => 1, 'original_name' => 'test.bin',
            'temporary_path' => '.uploads/resume-test', 'total_size' => 10,
            'chunk_size' => 4, 'total_chunks' => 3, 'status' => 'pending',
            'expires_at' => '2099-01-01 00:00:00',
        ]);
    }

    public function test_upload_status_reports_only_complete_chunks_and_enforces_owner()
    {
        $upload = $this->uploadFixture();
        $directory = $this->drive->absolutePath($this->user, $upload->temporary_path);
        mkdir($directory, 0700, true);
        file_put_contents($directory . '/00000000.part', 'abcd');
        file_put_contents($directory . '/00000001.part', 'x'); // Interrupted/incomplete write.
        file_put_contents($directory . '/00000002.part', 'yz'); // Short final chunk is valid.
        $this->assertSame([0, 2], $this->drive->uploadStatus($this->user, $upload)['received_chunks']);
        $status = $this->drive->uploadStatus($this->user, $upload, true);
        $this->assertSame([0 => hash('sha256', 'abcd'), 2 => hash('sha256', 'yz')], (array) $status['chunk_hashes']);
        $this->assertSame(10, $status['total_size']);
        $other = new User();
        $other->id = 2;
        $this->expectException(\RuntimeException::class);
        $this->drive->uploadStatus($other, $upload);
    }

    public function test_completed_upload_status_survives_temporary_file_cleanup()
    {
        $upload = $this->uploadFixture();
        $upload->update(['status' => 'completed', 'expires_at' => '2000-01-01 00:00:00']);
        $this->assertSame('completed', $this->drive->uploadStatus($this->user, $upload)['status']);
    }

    public function test_expired_upload_cannot_be_resumed()
    {
        $upload = $this->uploadFixture();
        $upload->update(['expires_at' => '2000-01-01 00:00:00']);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('expired');
        $this->drive->uploadStatus($this->user, $upload);
    }

    public function test_shared_entries_include_outgoing_and_incoming_without_exposing_other_grants()
    {
        $sender = new User();
        $sender->id = 2;
        $recipient = new User();
        $recipient->id = 3;

        $makeItem = function ($ownerId, $name, array $attributes = []) {
            return UserStorageItem::create(array_merge([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'owner_id' => $ownerId, 'name' => $name, 'relative_path' => $name,
                'is_directory' => false,
            ], $attributes));
        };
        $grant = function ($item, $recipientId, array $attributes = []) {
            return UserStorageShare::create(array_merge([
                'item_id' => $item->id, 'owner_id' => $item->owner_id,
                'shared_with_user_id' => $recipientId, 'active' => true,
            ], $attributes));
        };

        $folder = $makeItem(2, 'Developments', ['is_directory' => true]);
        $child = $makeItem(2, 'logo.jpg', ['parent_id' => $folder->id, 'relative_path' => 'Developments/logo.jpg']);
        $public = $makeItem(2, 'public.pdf');
        $incoming = $makeItem(3, 'incoming.pdf');
        $unrelated = $makeItem(4, 'unrelated.pdf');
        $expired = $makeItem(2, 'expired.pdf');
        $revoked = $makeItem(2, 'revoked.pdf');
        $trashed = $makeItem(2, 'trashed.pdf', ['trashed_at' => now()]);
        $mismatched = $makeItem(4, 'invalid.pdf');

        $grant($folder, 3);
        $grant($folder, 4);
        $grant($public, null, ['public_token' => 'public-test']);
        $grant($incoming, 2, ['expires_at' => now()->addDay()]);
        $grant($unrelated, 3);
        $grant($expired, 3, ['expires_at' => now()->subDay()]);
        $grant($revoked, 3, ['active' => false]);
        $grant($trashed, 3);
        $grant($mismatched, 3, ['owner_id' => 2]);

        $itemIds = function ($entries) {
            return $entries->pluck('item_id')->unique()->sort()->values()->all();
        };
        $outgoing = $this->drive->sharedEntries($sender, 'shared-by-me');
        $this->assertSame([$folder->id, $public->id], $itemIds($outgoing));
        $this->assertCount(3, $outgoing); // Two recipients, one folder card.
        $this->assertSame([$incoming->id], $itemIds($this->drive->sharedEntries($sender, 'shared-with-me')));
        $this->assertSame([$folder->id, $public->id, $incoming->id], $itemIds($this->drive->sharedEntries($sender)));
        $this->assertSame([$folder->id, $unrelated->id], $itemIds($this->drive->sharedEntries($recipient, 'shared-with-me')));
        $this->assertSame([$incoming->id], $itemIds($this->drive->sharedEntries($recipient, 'shared-by-me')));
        $this->assertTrue($this->drive->canView($recipient, $child));
        $this->assertFalse($this->drive->canView($recipient, $public));
        $this->assertFalse($this->drive->canView($this->user, $folder));
    }

    public function test_share_grants_do_not_allow_trash_or_unrelated_paths_and_preview_cannot_download()
    {
        $folder = $this->drive->createFolder($this->user, 'Shared');
        $child = $this->drive->createFolder($this->user, 'Child', $folder);
        $outside = $this->drive->createFolder($this->user, 'Outside');
        $recipient = new User();
        $recipient->id = 2;
        $share = UserStorageShare::create([
            'owner_id' => 1, 'item_id' => $folder->id,
            'shared_with_user_id' => 2, 'share_type' => 'internal', 'active' => true,
            'allow_download' => false, 'access_version' => 1,
        ]);
        $this->assertTrue($this->drive->canView($recipient, $child));
        $this->assertFalse($this->drive->canDownload($recipient, $child));
        $this->assertFalse($this->drive->canView($recipient, $outside));
        $this->assertTrue((new StorageShareService())->contains($share, $child));
        $this->assertFalse((new StorageShareService())->contains($share, $outside));
        $share->update(['allow_download' => true]);
        $this->assertTrue($this->drive->canDownload($recipient, $child));
        $folder->update(['trashed_at' => now()]);
        $this->assertFalse($this->drive->canView($recipient, $child->fresh()));
        $this->assertFalse(StorageShareService::safeRelative('../secret'));
        $this->assertFalse(StorageShareService::safeRelative('foo\bar'));
    }

    public function test_email_otp_is_session_bound_single_use_and_versioned()
    {
        $folder = $this->drive->createFolder($this->user, 'Email share');
        $share = UserStorageShare::create([
            'item_id' => $folder->id, 'owner_id' => 1, 'share_type' => 'email',
            'recipient_email' => 'recipient@example.test', 'public_token' => str_repeat('f', 64),
            'active' => true, 'access_version' => 1,
        ]);
        $challenge = str_repeat('a', 64);
        $key = $this->app['config']->get('app.key');
        $this->database->table('user_storage_share_verifications')->insert([
            'share_id' => $share->id, 'challenge_id' => $challenge,
            'session_binding' => hash_hmac('sha256', 'correct-session', $key),
            'otp_hash' => hash_hmac('sha256', $challenge . ':012345', $key),
            'access_version' => 1, 'attempts' => 0, 'expires_at' => now()->addMinutes(10),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $service = new StorageShareService();
        $this->assertFalse($service->verifyCode($share, 'other-session', $challenge, '012345'));
        $this->assertFalse($service->verifyCode($share, 'correct-session', $challenge, '111111'));
        $this->assertTrue($service->verifyCode($share, 'correct-session', $challenge, '012345'));
        $this->assertFalse($service->verifyCode($share, 'correct-session', $challenge, '012345'));
        $this->assertNotNull($share->fresh()->email_verified_at);
        $share->update(['active' => false, 'access_version' => 2]);
        $this->assertFalse($service->verifyCode($share, 'correct-session', $challenge, '012345'));
    }

    public function test_native_profiles_keep_existing_paths()
    {
        $this->assertSame('enco-cloud/users/user-1', $this->drive->profile($this->user)->web_disk_directory);
        $this->app['config']->set('user_storage.base_directory', 'different');
        $this->assertSame(realpath($this->temporary) . DIRECTORY_SEPARATOR . 'enco-cloud' . DIRECTORY_SEPARATOR . 'users'
            . DIRECTORY_SEPARATOR . 'user-1', $this->drive->root($this->user));
    }

    public function test_native_new_profiles_receive_configured_defaults()
    {
        UserStorageSetting::where('id', 1)->delete();
        $this->app['config']->set('user_storage.default_quota_bytes', 16106127360);
        $this->app['config']->set('user_storage.max_upload_bytes', 5368709120);
        $this->app['config']->set('user_storage.base_directory', 'dedicated-storage');
        $newUser = new User();
        $newUser->id = 2;
        $profile = $this->drive->profile($newUser);
        $this->assertSame(16106127360, $profile->quota_bytes);
        $this->assertSame(5368709120, UserStorageSetting::first()->max_upload_bytes);
        $this->assertSame('dedicated-storage/users/user-2', $profile->web_disk_directory);
    }


    public function test_connection_diagnostic_checks_filesystem_without_provisioning()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $other = new User();
        $other->id = 70;
        $other->name = 'Prasad Gunasekara';
        $before = scandir($this->temporary);

        $diagnostic = (new \App\Services\StorageConnectionService())->check($other);
        $this->assertTrue($diagnostic['filesystem_connected']);
        $this->assertTrue($diagnostic['filesystem_writable']);
        $this->assertNull($diagnostic['write_verified']);
        $this->assertSame('user/Prasad-70', $diagnostic['personal_folder']['expected_directory']);
        $this->assertFalse($diagnostic['personal_folder_ready']);
        $this->assertFalse($diagnostic['personal_folder']['expected_directory_exists']);
        $this->assertFalse(\App\Models\UserStorageProfile::where('user_id', 70)->exists());
        $this->assertSame($before, scandir($this->temporary));
    }

    public function test_connection_write_test_verifies_and_removes_only_its_probe()
    {
        $before = scandir($this->temporary);
        $diagnostic = (new \App\Services\StorageConnectionService())->check($this->user, true);

        $this->assertTrue($diagnostic['filesystem_connected']);
        $this->assertTrue($diagnostic['write_verified']);
        $this->assertSame($before, scandir($this->temporary));
        $this->assertSame('shared logo', file_get_contents($this->mediaRoot . '/Design/Approved/logo.txt'));
    }

    public function test_connection_diagnostic_distinguishes_missing_mount_from_legacy_mapping()
    {
        $this->user->name = 'Prasad Gunasekara';
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $missing = $this->temporary . '/missing-mount';
        $this->app['config']->set('user_storage.local_root_path', $missing);

        $diagnostic = (new \App\Services\StorageConnectionService())->check($this->user, true);

        $this->assertFalse($diagnostic['filesystem_connected']);
        $this->assertFalse($diagnostic['write_verified']);
        $this->assertNull($diagnostic['resolved_root']);
        $this->assertTrue($diagnostic['personal_folder']['needs_relocation']);
        $this->assertSame('enco-cloud/users/user-1', $diagnostic['personal_folder']['saved_directory']);
        $this->assertSame('user/Prasad-1', $diagnostic['personal_folder']['expected_directory']);
        $this->assertNull($diagnostic['personal_folder']['saved_directory_exists']);
        $this->assertFileDoesNotExist($missing);
    }

    public function test_connection_diagnostic_flags_path_for_wrong_operating_system()
    {
        $wrongPath = DIRECTORY_SEPARATOR === '\\' ? '/home/encrec/Encore_Storage' : 'Z:/Encore_Storage';
        $this->app['config']->set('user_storage.local_root_path', $wrongPath);
        $diagnostic = (new \App\Services\StorageConnectionService())->check($this->user);

        $checks = collect($diagnostic['checks'])->keyBy('key');
        $this->assertSame('fail', $checks['platform_path']['state']);
        $this->assertFalse($diagnostic['filesystem_connected']);
        $this->assertNull($diagnostic['resolved_root']);
    }

    public function test_authorized_access_creates_named_folder_and_keeps_existing_content()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $user = new User();
        $user->id = 42;
        $user->name = 'Kasun Prabhath';

        $path = $this->temporary . '/user/Kasun-42';
        $this->assertFileDoesNotExist($path);
        $this->assertNull($this->drive->ensurePersonalFolderOnAccess($user));
        $this->assertDirectoryExists($path . '/.uploads');
        $this->assertDirectoryExists($path . '/.versions');
        $this->assertDirectoryExists($path . '/.trash');
        file_put_contents($path . '/keep.txt', 'keep');

        $user->name = 'Changed Name';
        $this->assertNull($this->drive->ensurePersonalFolderOnAccess($user));
        $this->assertSame('keep', file_get_contents($path . '/keep.txt'));
        $this->assertSame('user/Kasun-42', $this->drive->profile($user)->web_disk_directory);
        $this->assertFileDoesNotExist($this->temporary . '/user/Changed-42');
    }

    public function test_authorized_access_creates_empty_missing_folder_for_existing_profile()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $user = new User();
        $user->id = 43;
        $user->name = 'Dilan Test';
        $profile = $this->drive->profile($user);
        $profile->update(['quota_bytes' => 123456789]);
        $path = $this->temporary . '/user/Dilan-43';

        $this->assertFileDoesNotExist($path);
        $this->assertNull($this->drive->ensurePersonalFolderOnAccess($user));
        $this->assertDirectoryExists($path);
        $this->assertSame(123456789, $profile->fresh()->quota_bytes);
    }

    public function test_auto_initialization_respects_disabled_profiles_and_missing_mounts()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $user = new User();
        $user->id = 44;
        $user->name = 'Disabled Test';
        $profile = $this->drive->profile($user);
        $profile->update(['status' => 'disabled']);

        $this->assertStringContainsString('disabled', $this->drive->ensurePersonalFolderOnAccess($user));
        $this->assertFileDoesNotExist($this->temporary . '/user/Disabled-44');

        $profile->update(['status' => 'enabled']);
        $missing = $this->temporary . '/missing-mount';
        $this->app['config']->set('user_storage.local_root_path', $missing);
        $this->assertStringContainsString('does not exist', $this->drive->ensurePersonalFolderOnAccess($user));
        $this->assertFileDoesNotExist($missing);
    }

    public function test_auto_initialization_refuses_legacy_paths_and_missing_indexed_data()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->assertStringContainsString('relocation', $this->drive->ensurePersonalFolderOnAccess($this->user));

        $other = new User();
        $other->id = 45;
        $other->name = 'Existing User';
        $folder = $this->drive->createFolder($other, 'Keep');
        $path = $this->drive->root($other);
        $offline = $path . '-offline';
        rename($path, $offline);

        $this->assertStringContainsString('saved personal directory is missing', $this->drive->ensurePersonalFolderOnAccess($other));
        $this->assertFileDoesNotExist($path);
        $this->assertTrue(UserStorageItem::whereKey($folder->id)->exists());
        $this->assertDirectoryExists($offline . '/Keep');
    }

    public function test_own_folder_status_does_not_create_and_initialization_is_idempotent()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $user = new User();
        $user->id = 42;
        $user->name = 'Kasun Prabhath';

        $status = $this->drive->personalFolderStatus($user);
        $this->assertSame('user/Kasun-42', $status['directory']);
        $this->assertSame('not_created', $status['state']);
        $this->assertTrue($status['can_create']);
        $this->assertFileDoesNotExist($this->temporary . '/user');
        $this->assertFalse(\App\Models\UserStorageProfile::where('user_id', 42)->exists());

        $this->assertSame('user/Kasun-42', $this->drive->initializePersonalFolder($user));
        $path = $this->temporary . '/user/Kasun-42';
        $this->assertDirectoryExists($path . '/.uploads');
        file_put_contents($path . '/existing.txt', 'keep');
        $this->assertSame('user/Kasun-42', $this->drive->initializePersonalFolder($user));
        $this->assertSame('keep', file_get_contents($path . '/existing.txt'));
        $this->assertSame('ready', $this->drive->personalFolderStatus($user)['state']);
    }

    public function test_own_folder_creation_stops_when_storage_mount_is_missing()
    {
        $missing = $this->temporary . '/not-mounted';
        $this->app['config']->set('user_storage.local_root_path', $missing);
        $status = $this->drive->personalFolderStatus($this->user);
        $this->assertFalse($status['can_create']);
        $this->assertSame('unavailable', $status['state']);
        $this->assertFileDoesNotExist($missing);

        $this->expectException(\RuntimeException::class);
        $this->drive->initializePersonalFolder($this->user);
    }

    public function test_own_folder_creation_does_not_replace_legacy_profile()
    {
        $existing = $this->drive->profile($this->user)->web_disk_directory;
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');

        $status = $this->drive->personalFolderStatus($this->user);
        $this->assertSame($existing, $status['directory']);
        $this->assertFalse($status['can_create']);
        $this->assertStringContainsString('relocation', $status['message']);
        $this->expectException(\RuntimeException::class);
        $this->drive->initializePersonalFolder($this->user);
    }

    public function test_named_personal_folders_are_stable_and_isolated()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $other = new User(); $other->id = 2; $other->name = 'Kasun Perera';
        $this->assertSame('user/Kasun-2', $this->drive->profile($other)->web_disk_directory);
        $root = $this->drive->root($other);
        $this->assertSame(realpath($this->temporary) . DIRECTORY_SEPARATOR . 'user' . DIRECTORY_SEPARATOR . 'Kasun-2', $root);
        $other->name = 'Different Name';
        $this->assertSame($root, $this->drive->root($other));
        $third = new User(); $third->id = 3; $third->name = 'Kasun';
        $this->assertSame('user/Kasun-3', $this->drive->profile($third)->web_disk_directory);
        $this->drive->profile($third)->update(['web_disk_directory' => 'user/Kasun-2']);
        $this->expectException(\RuntimeException::class);
        $this->drive->root($third);
    }

    public function test_legacy_storage_is_not_silently_reassigned()
    {
        $root = $this->drive->root($this->user);
        file_put_contents($root . '/keep.txt', 'keep');
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        try {
            $this->drive->root($this->user);
            $this->fail('An unmigrated legacy account must not be opened.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('relocation', $exception->getMessage());
        }
        $this->assertSame('enco-cloud/users/user-1', $this->drive->profile($this->user)->web_disk_directory);
        $this->assertSame('keep', file_get_contents($root . '/keep.txt'));
    }

    public function test_shared_root_never_exposes_private_folders_even_to_media_admin()
    {
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        mkdir($this->temporary . '/user/Heshan-1', 0700, true);
        file_put_contents($this->temporary . '/user/Heshan-1/secret.txt', 'private');
        mkdir($this->temporary . '/Apparel');
        $this->drive->profile($this->user)->update(['web_disk_directory' => 'user/Heshan-1']);
        $admin = new User(); $admin->id = 99;
        $media = new EncoreMediaService();
        $names = $media->listDirectory($admin)->pluck('name')->all();
        $this->assertContains('Apparel', $names);
        $this->assertNotContains('user', $names);
        $this->assertNotContains('enco-cloud', $names);
        $this->assertFalse($media->can($admin, 'user/Heshan-1/secret.txt', 'view'));
        $media->grant($admin, $this->user, '', ['edit' => true, 'delete' => true]);
        $this->assertFalse($media->can($this->user, 'user/Heshan-1/secret.txt', 'view'));
        $this->assertFileExists($this->drive->root($this->user) . '/secret.txt');
        $this->expectException(\RuntimeException::class);
        $media->grant($admin, $this->user, 'user', ['edit' => true, 'delete' => true]);
    }

    public function test_personal_folder_lifecycle_preserves_nested_content()
    {
        $folder = $this->drive->createFolder($this->user, 'Original');
        $child = $this->drive->createFolder($this->user, 'Nested', $folder);
        file_put_contents($this->drive->absolutePath($this->user, 'Original/Nested/file.txt'), 'hello');
        $this->drive->syncTree($this->user);
        $folder = $this->drive->rename($this->user, $folder, 'Renamed');
        $destination = $this->drive->createFolder($this->user, 'Destination');
        $folder = $this->drive->move($this->user, $folder, $destination);
        $copy = $this->drive->copy($this->user, $folder);
        $this->assertSame('hello', file_get_contents($this->drive->absolutePath($this->user, 'Renamed/Nested/file.txt')));
        $copy = $this->drive->trash($this->user, $copy);
        $this->assertFileDoesNotExist($this->drive->absolutePath($this->user, 'Renamed/Nested/file.txt'));
        $copy = $this->drive->restore($this->user, $copy);
        $this->assertSame('hello', file_get_contents($this->drive->absolutePath($this->user, 'Renamed/Nested/file.txt')));
        $copy = $this->drive->trash($this->user, $copy);
        $path = $this->drive->absolutePath($this->user, $copy->relative_path);
        $this->drive->deletePermanently($this->user, $copy);
        $this->assertFileDoesNotExist($path);
        $this->assertSame('hello', file_get_contents($this->drive->absolutePath($this->user, 'Destination/Renamed/Nested/file.txt')));
    }


    public function test_individually_trashed_child_remains_in_trash_after_parent_restore()
    {
        $parent = $this->drive->createFolder($this->user, 'Parent');
        $child = $this->drive->createFolder($this->user, 'Child', $parent);
        $child = $this->drive->trash($this->user, $child);
        $parent = $this->drive->trash($this->user, $parent);
        $this->drive->restore($this->user, $parent);
        $this->assertNotNull($child->fresh()->trashed_at);
        $this->assertFileDoesNotExist($this->drive->absolutePath($this->user, 'Parent/Child'));
        $this->drive->restore($this->user, $child->fresh());
        $this->assertDirectoryExists($this->drive->absolutePath($this->user, 'Parent/Child'));
    }


    public function test_browser_folder_upload_creates_nested_personal_directories()
    {
        $upload = $this->drive->startUpload($this->user, [
            'name' => 'file.txt', 'size' => 5, 'relative_directory' => 'Folder/Subfolder',
        ]);
        $path = $this->temporary . '/test-upload.txt';
        file_put_contents($path, 'hello');
        $chunk = new \Illuminate\Http\UploadedFile($path, 'file.txt', 'text/plain', null, true);
        $upload = $this->drive->storeChunk($this->user, $upload, 0, $chunk);
        $item = $this->drive->completeUpload($this->user, $upload);
        $this->assertSame('Folder/Subfolder/file.txt', $item->relative_path);
        $this->assertSame('hello', file_get_contents($this->drive->absolutePath($this->user, $item->relative_path)));
    }

    public function test_native_storage_does_not_create_missing_root()
    {
        $missing = $this->temporary . '/missing-volume';
        $this->app['config']->set('user_storage.local_root_path', $missing);
        try {
            $this->drive->root($this->user);
            $this->fail('Missing storage root accepted.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('configured storage root does not exist', $exception->getMessage());
            $this->assertDirectoryDoesNotExist($missing);
        }
    }

    public function test_native_personal_root_rejects_shared_media()
    {
        $this->drive->profile($this->user)->update(['web_disk_directory' => 'media']);
        $this->expectExceptionMessage('must have separate directories');
        $this->drive->root($this->user);
    }

    public function test_native_profile_disabling_preserves_files_and_blocks_root()
    {
        $file = $this->drive->root($this->user) . DIRECTORY_SEPARATOR . 'retained.txt';
        file_put_contents($file, 'retained file');
        $profile = $this->drive->profile($this->user);
        $profile->update(['status' => 'disabled']);
        try {
            $this->drive->root($this->user);
            $this->fail('Disabled storage accepted.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('not enabled', $exception->getMessage());
        }
        $this->assertSame('retained file', file_get_contents($file));
        $profile->update(['status' => 'enabled']);
        $this->assertSame($file, $this->drive->absolutePath($this->user, 'retained.txt'));
    }

    private function webDiskTestUser()
    {
        $this->database->table('users')->insert(['id' => 1, 'email' => 'user@example.test',
            'password' => $this->app['hash']->make('website-password'), 'active' => 1]);
        return $this->user;
    }

    public function test_disabled_webuzo_provider_does_not_create_a_local_account()
    {
        $user = $this->webDiskTestUser();
        $service = new EncorediskAccountService(new EncorediskService(), $this->drive);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('disabled');
        $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_write');
    }

    public function test_webuzo_only_provision_and_revoke_without_local_credentials_or_file_loss()
    {
        $user = $this->webDiskTestUser();
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.domain', 'encr.co');
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'fingerprint', 'homeDirectory', 'findAccount', 'createAccount', 'assertAccount', 'verifyLogin', 'deleteAccount'])->getMock();
        $remote->method('fingerprint')->willReturn(str_repeat('a', 64));
        $remote->method('homeDirectory')->willReturn('Encore_Storage/user/Kasun-1');
        $account = ['account' => 'ecuser1@encr.co', 'homedir' => 'Encore_Storage/user/Kasun-1', 'permission' => 'read_write'];
        $remote->method('findAccount')->willReturnOnConsecutiveCalls(null, null, $account, $account, null);
        $remote->expects($this->once())->method('createAccount')->with('ecuser1', 'desktop-password-one', $account['homedir'], 'read_write');
        $remote->expects($this->once())->method('verifyLogin')->with('ecuser1@encr.co', 'desktop-password-one');
        $remote->expects($this->once())->method('deleteAccount')->with('ecuser1@encr.co');
        $service = new EncorediskAccountService($remote, $this->drive);
        $result = $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_write');
        $this->assertTrue($result['remote_ready']);
        $this->assertTrue($result['profile']->web_disk_enabled);
        $this->assertSame('active', $result['profile']->encoredisk_state);
        $this->assertSame('read_write', $result['profile']->encoredisk_access);
        $this->assertFalse($this->database->schema()->hasColumn('user_storage_profiles', 'web_disk_password_hash'));
        $path = $this->temporary . '/user/Kasun-1/keep.txt';
        file_put_contents($path, 'keep');
        $revoked = $service->revoke($user);
        $this->assertFalse($revoked['profile']->hasManagedEncorediskAccount());
        $this->assertFalse($revoked['profile']->web_disk_enabled);
        $this->assertSame('keep', file_get_contents($path));
        $this->assertSame('enabled', $revoked['profile']->status);
        $this->assertTrue($this->app['hash']->check('website-password', User::find(1)->getAuthPassword()));
    }

    public function test_webuzo_inventory_lists_only_safe_metadata_without_enabling_provisioning()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', false);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.account_fields', ['account' => 'login', 'homedir' => 'path', 'permissions' => 'mode']);
        $this->app['config']->set('user_storage.encoredisk.operations.list', [
            'act' => 'test_list', 'parameters' => [], 'success_path' => 'ok', 'success_value' => true, 'data_path' => 'accounts',
        ]);
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $http->fake(function ($request) use ($http) {
            $this->assertSame('https://server.encr.co:2003/index.php?api=json&act=test_list', $request->url());
            return $http->response(['ok' => true, 'accounts' => [
                ['login' => 'ecuser1@encr.co', 'path' => 'Encore_Storage/user/Kasun-1', 'mode' => 'ro', 'password' => 'secret-not-returned'],
                ['login' => 'encrec@encr.co', 'path' => '/', 'mode' => 'rw'],
                ['login' => 'ecuser2@other.test', 'path' => '/other', 'mode' => 'ro'],
            ]], 200);
        });
        $remote = new EncorediskService();
        $accounts = $remote->accountInventory();
        $this->assertCount(3, $accounts);
        $this->assertSame(['account' => 'ecuser1@encr.co', 'homedir' => 'Encore_Storage/user/Kasun-1', 'permission' => 'ro'], $accounts[0]);
        $this->assertTrue($remote->isLinkableAccount($accounts[0]['account']));
        $this->assertFalse($remote->isLinkableAccount($accounts[1]['account']));
        $this->assertFalse($remote->isLinkableAccount($accounts[2]['account']));
        $this->assertTrue($remote->isHostingAccount('encrec'));
        $this->assertTrue($remote->isHostingAccount('ENCREC@encr.co'));
        $this->assertFalse($remote->isHostingAccount($accounts[0]['account']));
        $this->assertFalse($remote->ready());
        $this->assertStringContainsString('disabled', $remote->provisioningBlocker());
        $http->assertSentCount(1);
    }

    public function test_webuzo_home_comparison_accepts_only_equivalent_safe_paths()
    {
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.permissions', ['read_only' => 'r', 'read_write' => '']);
        $relative = 'Encore_Storage/user/Kasun-106';
        $absolute = '/home/encrec/' . $relative;
        $service = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['homeDirectory'])->getMock();
        $service->expects($this->exactly(2))->method('homeDirectory')->with($absolute)->willReturn($relative);

        $this->assertTrue($service->homesMatch($absolute, $relative));
        $this->assertTrue($service->homesMatch($relative, $absolute));
        $this->assertTrue($service->homesMatch($absolute . '/', $absolute));
        $this->assertFalse($service->homesMatch('/home/encrec', '/home/encrec'));
        $this->assertFalse($service->homesMatch('/home/encrec/../other', '/home/encrec/../other'));
        $this->assertFalse($service->homesMatch('/home/other/' . $relative, '/home/other/' . $relative));
        $this->assertFalse($service->homesMatch('/home/encrec/Encore_Storage/user/Prasad-1', $relative));
        $this->assertFalse($service->homesMatch('/home/encrec/Encore_Storage/user/Kasun-106-other', $relative));
        $this->assertFalse($service->homesMatch('Encore_Storage//user/Kasun-106', $relative));
        $this->assertFalse($service->homesMatch('C:\wamp64\www\encr.co', 'C:\wamp64\www\encr.co'));

        $service->assertAccount(['homedir' => $absolute, 'permission' => ''], $relative, 'read_write');
        $service->assertAccount(['homedir' => $relative, 'permission' => 'r'], $absolute, 'read_only');

        foreach ([
            ['homedir' => '/home/encrec/Encore_Storage/user/Prasad-1', 'permission' => ''],
            ['homedir' => $absolute, 'permission' => null],
            ['homedir' => $absolute, 'permission' => 'r'],
        ] as $invalid) {
            try {
                $service->assertAccount($invalid, $relative, 'read_write');
                $this->fail('An incorrect directory or permission must be rejected.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('directory or permissions', $exception->getMessage());
            }
        }
    }

    public function test_webuzo_inventory_recognizes_existing_links_without_rewriting_records()
    {
        // The inventory reads name along with the minimal user fixture fields.
        $this->database->schema()->table('users', function ($table) { $table->string('name')->nullable(); });
        $this->webDiskTestUser();
        $this->database->table('users')->where('id', 1)->update(['name' => 'Prasad']);
        $this->database->table('users')->insert(['id' => 106, 'name' => 'Kasun',
            'email' => 'kasun@example.test', 'password' => 'fixture', 'active' => 1]);
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.home_format', 'home_relative');
        $this->app['config']->set('user_storage.encoredisk.permissions', ['read_only' => 'r', 'read_write' => '']);

        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['accountInventory'])->getMock();
        $fingerprint = $remote->fingerprint();
        $rows = [
            ['account' => 'encrec', 'homedir' => '/home/encrec', 'permission' => null],
            ['account' => 'prasaddisk@encr.co', 'homedir' => '/home/encrec/Encore_Storage/user/Prasad-1', 'permission' => ''],
            ['account' => 'kasun@encr.co', 'homedir' => '/home/encrec/Encore_Storage/user/Kasun-106', 'permission' => ''],
        ];
        $remote->method('accountInventory')->willReturnCallback(function () use (&$rows) { return $rows; });
        $attributes = ['status' => 'enabled', 'web_disk_enabled' => true,
            'encoredisk_fingerprint' => $fingerprint, 'encoredisk_state' => 'active',
            'encoredisk_synced_at' => now(), 'encoredisk_access' => 'read_write', 'web_disk_access' => 'read_write'];
        $this->drive->profile($this->user)->update($attributes + ['web_disk_username' => 'prasaddisk',
            'encoredisk_account' => 'prasaddisk@encr.co', 'encoredisk_home' => 'Encore_Storage/user/Prasad-1']);
        $kasun = UserStorageProfile::create($attributes + ['user_id' => 106, 'web_disk_username' => 'kasun',
            'encoredisk_account' => 'kasun@encr.co', 'encoredisk_home' => 'Encore_Storage/user/Kasun-106']);

        $controller = new \App\Http\Controllers\UserStorageAdminController(new \App\Services\UserStorageUsageService());
        $inventory = new \ReflectionMethod($controller, 'webuzoInventory');
        $inventory->setAccessible(true);
        $read = function ($compatible = true) use ($inventory, $controller, $remote) {
            $result = $inventory->invoke($controller, $remote, $compatible);
            $this->assertTrue($result['verified'], (string) $result['error']);
            $this->assertSame(3, $result['remote_count']);
            $this->assertSame(2, $result['linked_count']);
            return collect($result['rows'])->keyBy('account');
        };

        $result = $read();
        $this->assertSame('linked', $result['kasun@encr.co']['state']);
        $this->assertSame('linked', $result['prasaddisk@encr.co']['state']);
        $this->assertTrue($result['kasun@encr.co']['manageable']);
        $this->assertFalse($result['encrec']['manageable']);
        $this->assertSame('Encore_Storage/user/Kasun-106', $kasun->fresh()->encoredisk_home);
        $this->assertSame($fingerprint, $kasun->fresh()->encoredisk_fingerprint);

        $this->assertSame('unverified', $read(false)['kasun@encr.co']['state']);
        $rows[2]['homedir'] = '/home/encrec/Encore_Storage/user/Prasad-1';
        $result = $read();
        $this->assertSame('mismatch', $result['kasun@encr.co']['state']);
        $this->assertSame('directory', $result['kasun@encr.co']['mismatch_reason']);
        $this->assertFalse($result['kasun@encr.co']['manageable']);

        $rows[2]['homedir'] = '/home/encrec/Encore_Storage/user/Kasun-106';
        $kasun->update(['encoredisk_fingerprint' => str_repeat('b', 64)]);
        $result = $read();
        $this->assertSame('mismatch', $result['kasun@encr.co']['state']);
        $this->assertSame('provider', $result['kasun@encr.co']['mismatch_reason']);
        $this->assertFalse($result['kasun@encr.co']['manageable']);

        $kasun->update(['encoredisk_fingerprint' => $fingerprint, 'encoredisk_state' => 'create_error',
            'encoredisk_synced_at' => null, 'web_disk_enabled' => false]);
        $result = $read();
        $this->assertSame('attention', $result['kasun@encr.co']['state']);
        $this->assertFalse($kasun->fresh()->web_disk_enabled);
    }

    public function test_webuzo_primary_hosting_account_without_permissions_is_listed_but_protected()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', false);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $rows = [['username' => 'encrec', 'homedir' => '/home/encrec', 'password' => 'never-return']];
        $http->fake(function ($request) use ($http, &$rows) {
            $this->assertSame('https://server.encr.co:2003/index.php?api=json&act=webdisk', $request->url());
            return $http->response(['title' => 'Webuzo - Admin Panel', 'users' => $rows], 200);
        });
        $remote = new EncorediskService();
        $this->assertSame([['account' => 'encrec', 'homedir' => '/home/encrec', 'permission' => null]],
            $remote->accountInventory());
        $this->assertSame('unknown', $remote->accessLabel(null));
        $this->assertFalse($remote->isLinkableAccount('encrec'));
        $this->assertFalse($remote->ready());
        $rows[] = ['username' => 'ecuser2@encr.co', 'homedir' => '/home/encrec/Encore_Storage/user/EC-2'];
        $this->expectExceptionMessage('missing a valid permissions field');
        $remote->accountInventory();
    }

    public function test_webuzo_link_relink_and_unlink_keep_remote_account_and_files()
    {
        $user = $this->webDiskTestUser();
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.permissions', ['read_only' => 'r', 'read_write' => '']);
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $account = ['account' => 'ecuser1@encr.co', 'homedir' => '/home/encrec/Encore_Storage/user/Kasun-1', 'permission' => 'r'];
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'fingerprint', 'homeDirectory', 'findAccount', 'createAccount', 'setPassword', 'setPermissions', 'verifyLogin', 'deleteAccount'])->getMock();
        $remote->method('fingerprint')->willReturn(str_repeat('a', 64));
        $remote->method('homeDirectory')->willReturn('Encore_Storage/user/Kasun-1');
        $remote->method('findAccount')->willReturnCallback(function () use (&$account) { return $account; });
        $remote->expects($this->never())->method('createAccount');
        $remote->expects($this->never())->method('deleteAccount');
        $passwords = [];
        $remote->expects($this->exactly(3))->method('setPassword')->willReturnCallback(function ($login, $password) use (&$passwords, $account) {
            $this->assertSame($account['account'], $login);
            $passwords[] = $password;
            return [];
        });
        $accessChanges = [];
        $remote->expects($this->exactly(3))->method('setPermissions')->willReturnCallback(function ($login, $access) use (&$account, &$accessChanges) {
            $this->assertSame($account['account'], $login);
            $accessChanges[] = $access;
            $account['permission'] = $access === 'read_write' ? '' : 'r';
            return [];
        });
        $remote->expects($this->exactly(3))->method('verifyLogin')->willReturnCallback(function ($login, $password) use (&$passwords, $account) {
            $this->assertSame($account['account'], $login);
            $this->assertSame(end($passwords), $password);
        });
        $service = new EncorediskAccountService($remote, $this->drive);
        $linked = $service->linkExisting($user, $account['account'], 'first-desktop-password', 'read_write');
        $this->assertTrue($linked['remote_ready']);
        $this->assertSame($account['account'], $linked['profile']->encoredisk_account);
        $this->assertSame('read_write', $linked['profile']->encoredisk_access);
        $path = $this->temporary . '/user/Kasun-1/keep.txt';
        file_put_contents($path, 'keep');
        $relinked = $service->linkExisting($user, $account['account'], 'second-desktop-password', 'read_only');
        $this->assertTrue($relinked['remote_ready']);
        $unlinked = $service->unlink($user, $account['account']);
        $this->assertFalse($unlinked['profile']->hasManagedEncorediskAccount());
        $this->assertFalse($unlinked['profile']->web_disk_enabled);
        $this->assertArrayNotHasKey('password', $unlinked);
        $this->assertNotSame($passwords[1], $passwords[2]);
        $this->assertSame(['read_write', 'read_only', 'read_only'], $accessChanges);
        $this->assertSame('keep', file_get_contents($path));
        $this->assertSame('enabled', $unlinked['profile']->status);
    }

    public function test_webuzo_link_rejects_a_different_personal_home_without_remote_changes()
    {
        $user = $this->webDiskTestUser();
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'homeDirectory', 'findAccount', 'setPassword', 'setPermissions'])->getMock();
        $remote->method('homeDirectory')->willReturn('Encore_Storage/user/Kasun-1');
        $remote->method('findAccount')->willReturn(['account' => 'ecuser1@encr.co', 'homedir' => 'Encore_Storage/user/Other-2', 'permission' => 'ro']);
        $remote->expects($this->never())->method('setPassword');
        $remote->expects($this->never())->method('setPermissions');
        try {
            (new EncorediskAccountService($remote, $this->drive))->linkExisting($user, 'ecuser1@encr.co', 'desktop-password-one', 'read_only');
            $this->fail('A mismatched directory must not link.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('directory', $exception->getMessage());
        }
        $this->assertFalse($this->drive->profile($user)->hasManagedEncorediskAccount());
    }

    public function test_failed_webuzo_unlink_keeps_binding_and_never_deletes_login()
    {
        $user = $this->webDiskTestUser();
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $home = 'Encore_Storage/user/Kasun-1';
        $account = 'ecuser1@encr.co';
        $this->drive->profile($user)->update(['web_disk_enabled' => true, 'web_disk_username' => 'ecuser1',
            'encoredisk_account' => $account, 'encoredisk_fingerprint' => str_repeat('a', 64),
            'encoredisk_home' => $home, 'encoredisk_state' => 'active', 'encoredisk_access' => 'read_only']);
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'fingerprint', 'homeDirectory', 'findAccount', 'setPassword', 'setPermissions', 'deleteAccount'])->getMock();
        $remote->method('fingerprint')->willReturn(str_repeat('a', 64));
        $remote->method('homeDirectory')->willReturn($home);
        $remote->method('findAccount')->willReturn(['account' => $account, 'homedir' => '/home/encrec/' . $home, 'permission' => 'r']);
        $remote->expects($this->once())->method('setPassword')->willThrowException(new \RuntimeException('Test remote failure'));
        $remote->expects($this->never())->method('setPermissions');
        $remote->expects($this->never())->method('deleteAccount');
        $service = new EncorediskAccountService($remote, $this->drive);
        $result = $service->unlink($user, $account);
        $this->assertArrayHasKey('remote_warning', $result);
        $this->assertSame($account, $result['profile']->encoredisk_account);
        $this->assertSame('unlink_error', $result['profile']->encoredisk_state);
        $this->assertFalse($result['profile']->web_disk_enabled);
        $this->assertArrayHasKey('remote_warning', $service->syncAccess($user));
    }

    public function test_failed_remote_creation_never_issues_credentials_or_enables_login()
    {
        $user = $this->webDiskTestUser();
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.domain', 'encr.co');
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'fingerprint', 'homeDirectory', 'findAccount', 'createAccount'])->getMock();
        $remote->method('fingerprint')->willReturn(str_repeat('a', 64));
        $remote->method('homeDirectory')->willReturn('Encore_Storage/user/Kasun-1');
        $remote->method('findAccount')->willReturn(null);
        $remote->expects($this->once())->method('createAccount')->willThrowException(new \RuntimeException('Test remote timeout'));
        $service = new EncorediskAccountService($remote, $this->drive);
        $result = $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_only');
        $this->assertArrayHasKey('remote_warning', $result);
        $this->assertArrayNotHasKey('password', $result);
        $this->assertFalse($result['profile']->web_disk_enabled);
        $this->assertSame('create_error', $result['profile']->encoredisk_state);
        $this->assertTrue($result['profile']->hasManagedEncorediskAccount());
        $this->assertSame('enabled', $result['profile']->status);
    }

    public function test_web_disk_local_contract_survives_deployment_and_cannot_override_identity()
    {
        $path = storage_path('app/private/encoredisk-contract.json');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
        file_put_contents($path, json_encode([
            'host' => 'https://wrong.example.test',
            'api_key' => 'not-an-api-key-source',
            'application_database' => 'wrong-db',
            'operations' => ['create' => ['act' => 'test_create']],
            'permissions' => ['read_only' => 'test-ro', 'read_write' => 'test-rw'],
            'username_format' => 'qualified', 'home_format' => 'absolute',
            'isolation_verified' => false, 'delete_preserves_files' => false, 'allow_write' => false,
        ]));
        $base = require dirname(__DIR__, 2) . '/config/user_storage.php';
        $contract = $base['encoredisk'];
        $this->assertNotSame('https://wrong.example.test', $contract['host']);
        $this->assertNotSame('not-an-api-key-source', $contract['api_key']);
        $this->assertNotSame('wrong-db', $contract['application_database']);
        $this->assertSame('webdisk', $contract['operations']['list']['act']);
        $this->assertSame(['act' => 'test_create'], $contract['operations']['create']);
        $this->assertSame('test-ro', $contract['permissions']['read_only']);
        $this->assertArrayNotHasKey('isolation_verified', $contract);
        $this->assertArrayNotHasKey('allow_write', $contract);
        $this->assertArrayNotHasKey('delete_preserves_files', $contract);
        $this->assertFalse($contract['contract_error']);

        file_put_contents($path, '{"operations":true}');
        $invalid = (require dirname(__DIR__, 2) . '/config/user_storage.php')['encoredisk'];
        $this->assertTrue($invalid['contract_error']);
        $this->assertSame('webdisk', $invalid['operations']['list']['act']);
        $this->assertSame('webdisk_account', $invalid['operations']['create']['act']);
        file_put_contents($path, '{invalid json');
        $invalid = (require dirname(__DIR__, 2) . '/config/user_storage.php')['encoredisk'];
        $this->assertTrue($invalid['contract_error']);
        $this->assertArrayNotHasKey('delete_preserves_files', $invalid);
    }

    public function test_encoredisk_only_reads_four_environment_variables()
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/config/user_storage.php');
        preg_match_all("/env\('((?:ENCOREDISK_)[A-Z_]+)'/", $source, $matches);
        $this->assertSame(['ENCOREDISK_HOST', 'ENCOREDISK_USERNAME', 'ENCOREDISK_API_KEY', 'ENCOREDISK_ENABLED'], $matches[1]);
        $this->assertSame(2006, config('user_storage.encoredisk.port'));
        $this->assertSame(2003, config('user_storage.encoredisk.api_port'));
        $this->assertSame('encr.co', config('user_storage.encoredisk.domain'));
        $this->assertArrayNotHasKey('allow_write', config('user_storage.encoredisk'));
    }

    public function test_encoredisk_account_management_is_restricted_to_canonical_production()
    {
        $service = new EncorediskService();
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->assertFalse($service->canManageAccounts());

        $this->app->instance('env', 'production');
        foreach (['https://dev.encr.co', 'https://test.encr.co', 'http://encr.co', 'http://localhost', 'https://encr.co.example.com'] as $url) {
            $this->app['config']->set('app.url', $url);
            $this->assertFalse($service->canManageAccounts());
        }
        $this->app['config']->set('app.url', 'https://encr.co/');
        $this->assertTrue($service->canManageAccounts());
        $this->app['config']->set('user_storage.encoredisk.application_database', 'different_test_database');
        $this->assertFalse($service->canManageAccounts());
        $this->app['config']->set('user_storage.encoredisk.application_database', ':memory:');
        $this->app['config']->set('user_storage.encoredisk.enabled', false);
        // Existing account reconciliation is still possible in production.
        $this->assertTrue($service->canManageAccounts());
        $this->assertFalse($service->ready());

        $this->app->instance('env', 'local');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.permissions', ['read_only' => 'test-ro', 'read_write' => 'test-rw']);
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $http->fake();
        try {
            $service->createAccount('ecuser1', 'test-password-not-live', '/home/encrec/Encore_Storage/user/Kasun-1', 'read_only');
            $this->fail('A non-production deployment must not create Webuzo accounts.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('canonical production', $exception->getMessage());
        }
        $http->assertSentCount(0);
    }

    public function test_web_disk_admin_handles_mixed_service_deployment_without_enabling_provisioning()
    {
        $controller = new \App\Http\Controllers\UserStorageAdminController(new \App\Services\UserStorageUsageService());
        $blocker = new \ReflectionMethod($controller, 'webDiskProvisioningBlocker');
        $blocker->setAccessible(true);
        $legacy = new class {
            public function ready(): bool { return true; }
        };
        $this->assertStringContainsString('out of date', $blocker->invoke($controller, $legacy));

        $incomplete = new class {
            public function provisioningBlocker(): ?string { return null; }
        };
        $this->assertStringContainsString('out of date', $blocker->invoke($controller, $incomplete));

        $previous = new class {
            public function provisioningBlocker(): ?string { return null; }
            public function isHostingAccount(string $account): bool { return false; }
        };
        $this->assertStringContainsString('out of date', $blocker->invoke($controller, $previous));

        $current = new class {
            public function provisioningBlocker(): ?string { return 'Directory isolation is not verified.'; }
            public function isHostingAccount(string $account): bool { return false; }
            public function homesMatch(string $actual, string $expected): bool { return false; }
        };
        $this->assertSame('Directory isolation is not verified.', $blocker->invoke($controller, $current));

        $ready = new class {
            public function provisioningBlocker(): ?string { return null; }
            public function isHostingAccount(string $account): bool { return false; }
            public function homesMatch(string $actual, string $expected): bool { return false; }
        };
        $this->assertNull($blocker->invoke($controller, $ready));

        $hosting = new \ReflectionMethod($controller, 'hostingAccountForInventory');
        $hosting->setAccessible(true);
        $this->assertTrue($hosting->invoke($controller, 'encrec'));
        $this->assertTrue($hosting->invoke($controller, 'ENCREC@encr.co'));
        $this->assertFalse($hosting->invoke($controller, 'ecuser1@encr.co'));
    }

    public function test_web_disk_list_diagnostic_reports_safe_errors_independently_of_provisioning()
    {
        $controller = new \App\Http\Controllers\UserStorageAdminController(new \App\Services\UserStorageUsageService());
        $diagnostic = new \ReflectionMethod($controller, 'webDiskAccountListDiagnostic');
        $diagnostic->setAccessible(true);
        $remote = new class extends EncorediskService {
            public $failure;
            public $accounts = [];
            public function accountInventory(): array
            {
                if ($this->failure) {
                    throw $this->failure;
                }
                return $this->accounts;
            }
        };

        $remote->accounts = [['account' => 'encrec', 'homedir' => '/home/encrec', 'permission' => '']];
        $this->assertSame(['account_list_ready' => true, 'account_count' => 1, 'account_list_error' => null],
            $diagnostic->invoke($controller, $remote));
        $remote->accounts = [];
        $this->assertSame(['account_list_ready' => true, 'account_count' => 0, 'account_list_error' => null],
            $diagnostic->invoke($controller, $remote));

        foreach (['Web Disk API returned HTTP 403.', 'Web Disk account listing is missing a valid permissions field.',
            'Web Disk account management is restricted to the canonical production database. Select the primary Encore Cloud database.'] as $message) {
            $remote->failure = new \RuntimeException($message);
            $this->assertSame(['account_list_ready' => false, 'account_count' => null, 'account_list_error' => $message],
                $diagnostic->invoke($controller, $remote));
        }
        $remote->failure = new \RuntimeException('apikey=secret-not-returned');
        $result = $diagnostic->invoke($controller, $remote);
        $this->assertFalse($result['account_list_ready']);
        $this->assertNull($result['account_count']);
        $this->assertStringNotContainsString('secret-not-returned', $result['account_list_error']);
        $remote->failure = new \Error('unexpected secret-not-returned');
        $this->assertStringNotContainsString('secret-not-returned', $diagnostic->invoke($controller, $remote)['account_list_error']);
    }

    public function test_encoredisk_checks_only_requested_operation_and_honors_selected_access()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.home_format', 'absolute');
        $this->app['config']->set('user_storage.encoredisk.permissions', ['read_only' => 'r', 'read_write' => '']);
        $this->app['config']->set('user_storage.encoredisk.operations', [
            'list' => ['act' => 'webdisk', 'parameters' => [], 'success_path' => 'title', 'success_value' => 'Webuzo - Admin Panel', 'data_path' => 'users'],
        ]);
        // Legacy settings must not prevent provisioning or downgrade access.
        foreach (['isolation_verified', 'delete_preserves_files', 'allow_write'] as $flag) {
            $this->app['config']->set('user_storage.encoredisk.' . $flag, false);
        }
        $service = new EncorediskService();
        $this->assertTrue($service->canManageAccounts());
        $this->assertFalse($service->ready());
        $this->assertStringContainsString('operation "create"', $service->provisioningBlocker());

        // Illustrative mock contract, not the production Webuzo API mapping.
        $this->app['config']->set('user_storage.encoredisk.operations.create', [
            'act' => 'test_create', 'parameters' => ['login' => '$username', 'password' => '$password',
                'path' => '$homedir', 'mode' => '$permissions'], 'success_path' => 'ok', 'success_value' => true,
        ]);
        $this->assertTrue($service->ready());
        $this->assertSame('read_write', $service->usableAccess('read_write'));
        $this->assertSame('read_only', $service->usableAccess('read_only'));
        $this->assertSame('https://server.encr.co:2006/', $service->connectionUrl());
        $service->assertReady(false, []);

        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $http->fake(function ($request) use ($http) {
            $this->assertStringContainsString('act=test_create', $request->url());
            $this->assertSame('', $request['mode']);
            return $http->response(['ok' => true], 200);
        });
        $service->createAccount('ecuser1', 'test-password-not-live', '/home/encrec/Encore_Storage/user/Kasun-1', 'read_write');
        $http->assertSentCount(1);

        try {
            $service->createAccount('encrec', 'test-password-not-live', '/home/encrec/Encore_Storage/user/Kasun-1', 'read_write');
            $this->fail('The hosting account must remain protected.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('hosting account', $exception->getMessage());
        }
        try {
            $service->deleteAccount('ecuser1');
            $this->fail('Missing delete mapping must not send an API request.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('operation "delete"', $exception->getMessage());
        }
        $http->assertSentCount(1);
    }

    public function test_webuzo_497_creation_form_uses_the_live_success_response()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $remote = new EncorediskService();
        $this->assertTrue($remote->ready(), (string) $remote->provisioningBlocker());

        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $password = 'test-password-not-live';
        $requests = 0;
        $http->fake(function ($request) use ($http, &$requests, $password) {
            $this->assertSame('POST', $request->method());
            $this->assertSame('encrec', $request['apiuser']);
            $this->assertSame('test-key-not-live', $request['apikey']);
            $this->assertSame('https://server.encr.co:2003/index.php?api=json&act=webdisk_account', $request->url());
            $this->assertSame($requests === 0 ? 'ecuser106' : 'ecuser107', $request['username']);
            $this->assertSame('encr.co', $request['domain']);
            $this->assertSame($password, $request['pass']);
            $this->assertSame($password, $request['conf']);
            $this->assertSame('Save Account', $request['wd_create']);
            $this->assertSame('1', (string) $request['add']);
            $this->assertSame('Encore_Storage/user/Kasun-106', $request['dir']);
            $this->assertSame($requests === 0 ? '' : 'r', $request['permissions']);
            $requests++;
            return $http->response(['done' => ['msg' => 'User saved successfully']], 200);
        });

        $remote->createAccount('ecuser106', $password, 'Encore_Storage/user/Kasun-106', 'read_write');
        $remote->createAccount('ecuser107', $password, 'Encore_Storage/user/Kasun-106', 'read_only');
        $this->assertSame(2, $requests);
        $http->assertSentCount(2);
    }

    public function test_webuzo_creation_does_not_accept_a_page_title_as_success()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $http->fake(function ($request) use ($http) {
            $this->assertSame('POST', $request->method());
            return $http->response(['title' => 'Webuzo - Admin Panel'], 200);
        });

        try {
            (new EncorediskService())->createAccount('ecuser106', 'test-password-not-live',
                'Encore_Storage/user/Kasun-106', 'read_write');
            $this->fail('A title alone must not confirm creation.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('did not confirm success for "create"', $exception->getMessage());
        }
        $http->assertSentCount(1);
    }

    public function test_webuzo_custom_password_permission_and_delete_mappings_are_independent()
    {
        $this->app->instance('env', 'production');
        $this->app['config']->set('app.url', 'https://encr.co');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        // These fixture actions are deliberately NOT real Webuzo API mappings.
        foreach ([
            'password' => ['login' => '$account', 'new_password' => '$password'],
            'permissions' => ['login' => '$account', 'mode' => '$permissions'],
            'delete' => ['login' => '$account'],
        ] as $operation => $parameters) {
            $this->app['config']->set('user_storage.encoredisk.operations.' . $operation, [
                'act' => 'fixture_' . $operation, 'parameters' => $parameters,
                'success_path' => 'done', 'success_value' => true,
            ]);
        }
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $seen = [];
        $http->fake(function ($request) use ($http, &$seen) {
            $this->assertSame('ecuser106@encr.co', $request['login']);
            $action = explode('act=', $request->url())[1];
            $seen[] = $action;
            if ($action === 'fixture_password') {
                $this->assertSame('test-password-not-live', $request['new_password']);
            } elseif ($action === 'fixture_permissions') {
                $this->assertSame('', $request['mode']);
            }
            return $http->response(['done' => true], 200);
        });
        $remote = new EncorediskService();
        $remote->setPassword('ecuser106', 'test-password-not-live');
        $remote->setPermissions('ecuser106', 'read_write');
        $remote->deleteAccount('ecuser106');
        $this->assertSame(['fixture_password', 'fixture_permissions', 'fixture_delete'], $seen);
        $http->assertSentCount(3);
    }

    public function test_encoredisk_fingerprint_keeps_existing_database_bound_identity()
    {
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.encoredisk.home_format', 'home_relative');
        $this->assertSame(hash('sha256', 'https://server.encr.co:2003|encrec|encr.co|:memory:|https://server.encr.co:2006/|qualified|home_relative'), (new EncorediskService())->fingerprint());
    }

    public function test_encoredisk_api_test_uses_https_and_does_not_call_account_operations()
    {
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.api_port', 2003);
        $this->app['config']->set('user_storage.encoredisk.username', 'encrec');
        $this->app['config']->set('user_storage.encoredisk.domain', 'encr.co');
        $http = new \Illuminate\Http\Client\Factory();
        $this->app->instance(\Illuminate\Http\Client\Factory::class, $http);
        $http->fake(function ($request) use ($http) {
            $this->assertSame('https://server.encr.co:2003/index.php?api=json&act=domainmanage', $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertSame('encrec', $request['apiuser']);
            $this->assertSame('test-key-not-live', $request['apikey']);
            return $http->response(['domains_list' => []], 200);
        });
        $this->assertTrue((new EncorediskService())->checkConnection());
        $http->assertSentCount(1);
    }

    public function test_nested_personal_folder_rename_preserves_descendant_ids()
    {
        $folder = $this->drive->createFolder($this->user, 'folder');
        $child = $this->drive->createFolder($this->user, 'child', $folder);
        file_put_contents($this->drive->absolutePath($this->user, 'folder/file.txt'), 'child');
        $this->drive->syncTree($this->user);
        $id = UserStorageItem::where('relative_path', 'folder/file.txt')->value('id');
        $renamed = $this->drive->rename($this->user, $folder, 'renamed');
        $this->assertSame('renamed/file.txt', UserStorageItem::find($id)->relative_path);
        $this->expectException(\RuntimeException::class);
        $this->drive->move($this->user, $renamed, $child->fresh());
    }

    private function recipientHistoryRequest(): Request
    {
        $request = Request::create('https://example.test/s/' . str_repeat('a', 64));
        $session = new \Illuminate\Session\Store('storage-share-test', new \Illuminate\Session\ArraySessionHandler(60));
        $session->start();
        $request->setLaravelSession($session);
        return $request;
    }

    private function emailShareFixture($ownerId, $name, array $attributes = []): UserStorageShare
    {
        $item = UserStorageItem::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'owner_id' => $ownerId, 'name' => $name, 'relative_path' => $name, 'is_directory' => false,
        ]);
        return UserStorageShare::create(array_merge([
            'owner_id' => $ownerId, 'item_id' => $item->id, 'share_type' => 'email',
            'recipient_email' => 'recipient@example.test', 'public_token' => bin2hex(random_bytes(32)),
            'active' => true, 'access_version' => 1, 'allow_download' => true,
        ], $attributes));
    }

    private function historyOwner(int $id, bool $active = true, string $status = 'enabled'): void
    {
        $this->database->table('users')->insert(['id' => $id, 'email' => 'owner' . $id . '@example.test',
            'password' => 'not-used', 'active' => $active]);
        $owner = new User(); $owner->id = $id;
        $this->drive->profile($owner)->update(['status' => $status]);
    }

    public function test_verified_email_history_includes_only_live_grants_to_the_same_recipient()
    {
        UserStorageSetting::first()->update(['allow_external_sharing' => true, 'allow_public_links' => true]);
        $this->historyOwner(1);
        $this->historyOwner(2);
        $this->historyOwner(3, false);
        $this->historyOwner(4, true, 'disabled');

        $current = $this->emailShareFixture(1, 'current.pdf');
        $older = $this->emailShareFixture(2, 'older.pdf', ['allow_download' => false,
            'recipient_email' => ' Recipient@EXAMPLE.TEST ']);
        $older->created_at = now()->subDays(10);
        $older->save();
        $locked = $this->emailShareFixture(2, 'locked.pdf', ['password_hash' => $this->app['hash']->make('another-password')]);
        $other = $this->emailShareFixture(1, 'other.pdf', ['recipient_email' => 'other@example.test']);
        $public = $this->emailShareFixture(1, 'public.pdf', ['share_type' => 'public']);
        $this->emailShareFixture(1, 'revoked.pdf', ['active' => false]);
        $this->emailShareFixture(1, 'expired.pdf', ['expires_at' => now()->subDay()]);
        $this->emailShareFixture(3, 'inactive-owner.pdf');
        $this->emailShareFixture(4, 'disabled-owner.pdf');
        $trashed = $this->emailShareFixture(1, 'trashed.pdf');
        $trashed->item->update(['trashed_at' => now()]);
        $mismatched = $this->emailShareFixture(1, 'mismatched.pdf');
        $mismatched->item->update(['owner_id' => 2]);

        $service = new StorageShareService();
        $request = $this->recipientHistoryRequest();
        $current->update(['email_verified_at' => now()]);
        $this->assertCount(0, $service->recipientHistory($request, $current)); // DB timestamp is not a session grant.
        $service->rememberVerifiedEmail($request, $current, now()->addHour()->timestamp);
        $this->assertTrue($service->emailSessionReady($request, $older));
        $this->assertTrue($service->emailSessionReady($request, $locked));
        $this->assertFalse($service->emailSessionReady($request, $other));
        $this->assertFalse($service->emailSessionReady($request, $public));
        $this->assertFalse($service->emailSessionReady($this->recipientHistoryRequest(), $older));

        $history = $service->recipientHistory($request, $current);
        $this->assertEqualsCanonicalizing([$current->id, $older->id, $locked->id], $history->pluck('id')->all());
        $this->assertFalse($history->firstWhere('id', $older->id)->allow_download);
        $this->assertNotNull($history->firstWhere('id', $locked->id)->password_hash);
        $this->assertCount(0, $service->recipientHistory($request, $public));
        $this->assertCount(0, $service->recipientHistory($request, $other));

        // Even a verified same-email session cannot bypass an individual link password.
        $controller = new \App\Http\Controllers\StorageSharePortalController($service, $this->drive);
        $unlocked = new \ReflectionMethod($controller, 'unlocked');
        $unlocked->setAccessible(true);
        $this->assertTrue($unlocked->invoke($controller, $request, $older));
        $this->assertFalse($unlocked->invoke($controller, $request, $locked));
        $request->session()->put('encore_share.' . $current->id . '.password', ['version' => 1, 'until' => now()->addHour()->timestamp]);
        $this->assertFalse($unlocked->invoke($controller, $request, $locked));

        // Existing destination authorization still reflects live expiry and revocation.
        $older->update(['active' => false]);
        $this->assertEqualsCanonicalizing([$current->id, $locked->id], $service->recipientHistory($request, $current)->pluck('id')->all());
        UserStorageSetting::first()->update(['allow_external_sharing' => false]);
        $this->assertCount(0, $service->recipientHistory($request, $current));
    }

    public function test_recipient_session_expires_and_originating_grant_changes_invalidate_proof()
    {
        UserStorageSetting::first()->update(['allow_external_sharing' => true]);
        $this->historyOwner(1);
        $source = $this->emailShareFixture(1, 'source.pdf');
        $other = $this->emailShareFixture(1, 'other.pdf');
        $service = new StorageShareService();
        $request = $this->recipientHistoryRequest();
        $service->rememberVerifiedEmail($request, $source, now()->subSecond()->timestamp);
        $this->assertFalse($service->emailSessionReady($request, $other));
        $service->rememberVerifiedEmail($request, $source, now()->addHour()->timestamp);
        $this->assertTrue($service->emailSessionReady($request, $other));
        $source->update(['access_version' => 2]);
        $this->assertFalse($service->emailSessionReady($request, $other));
        $service->rememberVerifiedEmail($request, $source, now()->addHour()->timestamp);
        $source->update(['active' => false]);
        $this->assertFalse($service->emailSessionReady($request, $other));
    }
}
