<?php

namespace Tests\Feature;

use App\Http\Controllers\StorageDavController;
use App\Http\Middleware\AuthenticateStorageDav;
use App\Models\EncoreMediaPermission;
use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Models\UserStorageShare;
use App\Models\UserStorageVersion;
use App\Services\EncoreMediaService;
use App\Services\NativeWebDiskService;
use App\Services\DualWebDiskService;
use App\Services\EncorediskService;
use App\Services\UserDriveService;
use App\Services\StorageShareService;
use App\Services\WebDav\Storage;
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
use Sabre\DAV\Exception;

/** Isolated SQLite + temporary files only; never boots the application's live database. */
class StorageDavTest extends TestCase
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
        $this->temporary = sys_get_temp_dir() . '/encore-dav-test-' . bin2hex(random_bytes(8));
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
        $configuration['dav'] = ['enabled' => true, 'allow_http' => false];
        $this->app->instance('config', new Configuration(['user_storage' => $configuration, 'app' => ['key' => 'test-only-verification-key']]));
        $this->app->instance('events', new Dispatcher($this->app));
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

    private function storage()
    {
        return new Storage($this->user, $this->drive, new EncoreMediaService());
    }

    private function grant($edit = false, $delete = false)
    {
        return EncoreMediaPermission::create(['user_id' => 1, 'relative_path' => 'Design/Approved',
            'path_hash' => hash('sha256', 'Design/Approved'), 'can_view' => true,
            'can_edit' => $edit, 'can_delete' => $delete, 'granted_by' => 99, 'active' => true]);
    }

    private function dav($method, $path = '', $body = '', $headers = [])
    {
        $request = Request::create('https://storage.example/dav/' . $path, $method, [], [], [], [], $body);
        $request->headers->add($headers);
        $request->setUserResolver(function () { return $this->user; });
        $response = (new StorageDavController())->handle($request, $this->drive, new EncoreMediaService());
        return new \Illuminate\Http\Response($this->body($response), $response->getStatusCode(), $response->headers->all());
    }

    private function body($response)
    {
        if ($response instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            ob_start(); $response->sendContent(); return ob_get_clean();
        }
        return $response->getContent();
    }

    public function test_propfind_shows_only_granted_media_and_ancestor_folders()
    {
        $this->grant();
        $response = $this->dav('PROPFIND', '', '', ['Depth' => '1']);
        $this->assertSame(207, $response->getStatusCode());
        $xml = $this->body($response);
        $this->assertStringContainsString('My%20Drive', $xml);
        $this->assertStringContainsString('Encore%20Media', $xml);
        $response = $this->dav('PROPFIND', 'Encore%20Media/', '', ['Depth' => '1']);
        $xml = $this->body($response);
        $this->assertStringContainsString('Design', $xml);
        $this->assertStringNotContainsString('Private', $xml);
        $this->assertSame(403, $this->dav('GET', 'Encore%20Media/Private/secret.txt')->getStatusCode());
    }

    public function test_revocation_and_expiry_apply_on_next_request()
    {
        $grant = $this->grant();
        $this->assertSame(200, $this->dav('GET', 'Encore%20Media/Design/Approved/logo.txt')->getStatusCode());
        $grant->update(['active' => false]);
        $this->assertSame(403, $this->dav('GET', 'Encore%20Media/Design/Approved/logo.txt')->getStatusCode());
        $grant->update(['active' => true, 'expires_at' => now()->subMinute()]);
        $this->assertSame(403, $this->dav('GET', 'Encore%20Media/Design/Approved/logo.txt')->getStatusCode());
    }

    public function test_read_only_share_cannot_upload_delete_or_lock()
    {
        $this->grant();
        $path = 'Encore%20Media/Design/Approved/logo.txt';
        foreach (['PUT', 'DELETE', 'LOCK'] as $method) {
            $this->assertSame(403, $this->dav($method, $path, 'changed')->getStatusCode(), $method);
        }
        $this->assertSame('shared logo', file_get_contents($this->mediaRoot . '/Design/Approved/logo.txt'));
    }

    public function test_media_write_and_delete_follow_separate_permissions()
    {
        $grant = $this->grant(true, false);
        $path = 'Encore%20Media/Design/Approved/new.txt';
        $this->assertSame(201, $this->dav('PUT', $path, 'new content')->getStatusCode());
        $this->assertSame(403, $this->dav('DELETE', $path)->getStatusCode());
        $grant->update(['can_delete' => true]);
        $this->assertSame(204, $this->dav('DELETE', $path)->getStatusCode());
        $this->assertFileDoesNotExist($this->mediaRoot . '/Design/Approved/new.txt');
        $this->assertCount(1, glob($this->mediaRoot . '/.trash/*new.txt'));
    }

    public function test_personal_put_versions_quota_and_trash()
    {
        $path = 'My%20Drive/report.txt';
        $this->assertSame(201, $this->dav('PUT', $path, 'first')->getStatusCode());
        $this->assertSame(204, $this->dav('PUT', $path, 'second')->getStatusCode());
        $this->assertSame(1, UserStorageVersion::count());
        $this->drive->profile($this->user)->update(['quota_bytes' => 12]);
        $this->assertSame(507, $this->dav('PUT', 'My%20Drive/too-big.txt', 'more data')->getStatusCode());
        $this->assertSame('second', $this->body($this->dav('GET', $path)));
        $this->assertSame(204, $this->dav('DELETE', $path)->getStatusCode());
        $this->assertNotNull(UserStorageItem::where('name', 'report.txt')->first()->trashed_at);
    }

    public function test_hidden_paths_roots_and_traversal_are_rejected()
    {
        foreach (['My Drive/.versions/secret', 'My Drive/../media', 'My Drive/a\\b', 'My Drive/C:secret'] as $path) {
            try { $this->storage()->readPath($path); $this->fail('Allowed invalid path: ' . $path); }
            catch (Exception\Forbidden $expected) { $this->assertTrue(true); }
        }
        $this->assertSame(403, $this->dav('DELETE', 'My%20Drive')->getStatusCode());
        $this->assertSame(404, $this->dav('MKCOL', 'Other')->getStatusCode());
    }

    public function test_move_preserves_personal_metadata_and_rejects_overwrites()
    {
        $this->dav('PUT', 'My%20Drive/a.txt', 'A');
        $originalId = UserStorageItem::where('name', 'a.txt')->value('id');
        $response = $this->dav('MOVE', 'My%20Drive/a.txt', '', ['Destination' => 'https://storage.example/dav/My%20Drive/b.txt']);
        $this->assertSame(201, $response->getStatusCode(), $this->body($response));
        $this->assertSame($originalId, UserStorageItem::where('name', 'b.txt')->value('id'));
        $this->dav('PUT', 'My%20Drive/c.txt', 'C');
        $response = $this->dav('MOVE', 'My%20Drive/b.txt', '', ['Destination' => 'https://storage.example/dav/My%20Drive/c.txt']);
        $this->assertSame(412, $response->getStatusCode());
        $this->assertSame('C', $this->body($this->dav('GET', 'My%20Drive/c.txt')));
    }

    public function test_lock_blocks_put_until_token_is_supplied()
    {
        $this->dav('PUT', 'My%20Drive/locked.txt', 'original');
        $xml = '<d:lockinfo xmlns:d="DAV:"><d:lockscope><d:exclusive/></d:lockscope><d:locktype><d:write/></d:locktype><d:owner>test</d:owner></d:lockinfo>';
        $response = $this->dav('LOCK', 'My%20Drive/locked.txt', $xml, ['Content-Type' => 'application/xml', 'Depth' => '0']);
        $this->assertSame(200, $response->getStatusCode(), $this->body($response));
        $token = $response->headers->get('Lock-Token');
        $this->assertNotEmpty($token);
        $this->assertSame(423, $this->dav('PUT', 'My%20Drive/locked.txt', 'denied')->getStatusCode());
        $this->assertSame(204, $this->dav('PUT', 'My%20Drive/locked.txt', 'allowed', ['If' => '(' . $token . ')'])->getStatusCode());
        $this->assertSame(204, $this->dav('UNLOCK', 'My%20Drive/locked.txt', '', ['Lock-Token' => $token])->getStatusCode());
    }

    public function test_conditional_get_and_range_do_not_send_output_early()
    {
        $this->dav('PUT', 'My%20Drive/file.txt', '0123456789');
        $response = $this->dav('GET', 'My%20Drive/file.txt');
        $etag = $response->headers->get('ETag');
        ob_start();
        $conditional = $this->dav('GET', 'My%20Drive/file.txt', '', ['If-None-Match' => $etag]);
        $this->assertSame('', ob_get_clean());
        $this->assertSame(304, $conditional->getStatusCode());
        $range = $this->dav('GET', 'My%20Drive/file.txt', '', ['Range' => 'bytes=2-4']);
        $this->assertSame(206, $range->getStatusCode());
        $this->assertSame('234', $this->body($range));
    }

    public function test_native_storage_does_not_use_cpanel_even_with_old_credentials()
    {
        $this->app['config']->set('user_storage.cpanel.host', 'https://old.example.test');
        $this->app['config']->set('user_storage.cpanel.username', 'old-user');
        $this->app['config']->set('user_storage.cpanel.api_token', 'unused-test-token');
        $this->app['config']->set('user_storage.cpanel.domain', 'example.test');
        $cpanel = new \App\Services\CpanelWebDiskService();
        $this->assertFalse($cpanel->isConfigured());
        $this->app['config']->set('user_storage.driver', 'cpanel');
        $this->assertTrue($cpanel->isConfigured());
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

    public function test_auto_initialization_leaves_cpanel_profiles_unchanged()
    {
        $this->app['config']->set('user_storage.driver', 'cpanel');
        $other = new User();
        $other->id = 46;
        $other->name = 'Legacy User';
        $this->assertNull($this->drive->ensurePersonalFolderOnAccess($other));
        $this->assertFalse(\App\Models\UserStorageProfile::where('user_id', 46)->exists());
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
        $this->assertSame(403, $this->dav('GET', 'Encore%20Media/user/Heshan-1/secret.txt')->getStatusCode());
        $this->assertSame(403, $this->dav('DELETE', 'Encore%20Media/user')->getStatusCode());
        $this->assertSame(403, $this->dav('MKCOL', 'Encore%20Media/enco-cloud/new')->getStatusCode());
        $this->assertSame(200, $this->dav('GET', 'My%20Drive/secret.txt')->getStatusCode());
        $this->expectException(\RuntimeException::class);
        $media->grant($admin, $this->user, 'user', ['edit' => true, 'delete' => true]);
    }

    public function test_folder_copy_through_dav_preserves_nested_files_and_empty_folders()
    {
        $this->assertSame(201, $this->dav('MKCOL', 'My%20Drive/source')->getStatusCode());
        $this->assertSame(201, $this->dav('MKCOL', 'My%20Drive/source/empty')->getStatusCode());
        $this->assertSame(201, $this->dav('PUT', 'My%20Drive/source/child.txt', 'child')->getStatusCode());
        $response = $this->dav('COPY', 'My%20Drive/source', '', [
            'Destination' => 'https://storage.example/dav/My%20Drive/duplicate', 'Depth' => 'infinity',
        ]);
        $this->assertSame(201, $response->getStatusCode(), $this->body($response));
        $root = $this->drive->root($this->user);
        $this->assertSame('child', file_get_contents($root . '/duplicate/child.txt'));
        $this->assertDirectoryExists($root . '/duplicate/empty');
        $this->assertSame('child', file_get_contents($root . '/source/child.txt'));
        $this->assertTrue(UserStorageItem::where('owner_id', 1)->where('relative_path', 'duplicate/child.txt')->exists());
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

    private function nativeWebDisk(): NativeWebDiskService
    {
        return new NativeWebDiskService($this->drive);
    }

    private function webDiskRequest(string $username, string $password, string $scheme = 'https')
    {
        // Each request is fresh, as it would be from Windows or macOS.
        $request = Request::create($scheme . '://example.test/dav/', 'PROPFIND');
        $request->headers->set('Authorization', 'Basic ' . base64_encode($username . ':' . $password));
        return (new AuthenticateStorageDav())->handle($request, function ($request) {
            return response((string) $request->user()->id);
        });
    }

    private function nativeLoginUser()
    {
        $this->database->table('users')->insert(['id' => 1, 'email' => 'user@example.test',
            'password' => $this->app['hash']->make('website-password'), 'active' => 1]);
        return $this->user;
    }

    public function test_encoredisk_disabled_preserves_native_credentials_and_files()
    {
        $this->app['config']->set('user_storage.webdisk_provider', 'encoredisk');
        $this->app['config']->set('user_storage.encoredisk.enabled', false);
        $user = $this->nativeLoginUser();
        $service = new DualWebDiskService($this->nativeWebDisk(), new EncorediskService(), $this->drive);
        $result = $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_write');
        $this->assertTrue($result['profile']->hasNativeWebDiskAccount());
        $this->assertFalse($result['profile']->hasManagedEncorediskAccount());
        $this->assertSame(200, $this->webDiskRequest('ecuser1', $result['password'])->getStatusCode());
        $service->reset($user, 'desktop-password-two');
        $this->assertSame(200, $this->webDiskRequest('ecuser1', 'desktop-password-two')->getStatusCode());
        $service->revoke($user);
        $this->assertFalse($result['profile']->fresh()->hasNativeWebDiskAccount());
    }

    public function test_encoredisk_requires_verified_mappings_and_defaults_to_read_only()
    {
        $this->app['config']->set('user_storage.webdisk_provider', 'encoredisk');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.api_key', 'test-key-not-live');
        $this->app['config']->set('user_storage.encoredisk.host', 'https://server.encr.co');
        $this->app['config']->set('user_storage.encoredisk.port', 2006);
        $this->app['config']->set('user_storage.encoredisk.database_name', ':memory:');
        $this->app['config']->set('user_storage.encoredisk.isolation_verified', true);
        $this->app['config']->set('user_storage.encoredisk.allow_write', false);
        $this->app['config']->set('user_storage.encoredisk.operations', []);
        $service = new EncorediskService();
        $this->assertFalse($service->ready());
        $this->assertSame('read_only', $service->usableAccess('read_write'));
        $this->assertSame('https://server.encr.co:2006/', $service->connectionUrl());
        $this->app['config']->set('user_storage.encoredisk.allow_write', true);
        $this->assertSame('read_write', $service->usableAccess('read_write'));
        $this->assertSame('read_only', $service->usableAccess('read_only'));
    }

    public function test_dual_provision_confirms_same_password_and_revokes_without_removing_files()
    {
        $user = $this->nativeLoginUser();
        $this->app['config']->set('user_storage.webdisk_provider', 'encoredisk');
        $this->app['config']->set('user_storage.encoredisk.enabled', true);
        $this->app['config']->set('user_storage.encoredisk.username_format', 'qualified');
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->app['config']->set('user_storage.encoredisk.allow_write', false);
        $this->app->instance('cache', new Repository(new ArrayStore()));
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $remote = $this->getMockBuilder(EncorediskService::class)->onlyMethods(['assertReady', 'fingerprint', 'homeDirectory', 'findAccount', 'createAccount', 'assertAccount', 'verifyLogin', 'deleteAccount'])->getMock();
        $remote->method('fingerprint')->willReturn(str_repeat('a', 64));
        $remote->method('homeDirectory')->willReturn('Encore_Storage/user/Kasun-1');
        $account = ['account' => 'ecuser1@encr.co', 'homedir' => 'Encore_Storage/user/Kasun-1', 'permission' => 'read_only'];
        $remote->method('findAccount')->willReturnOnConsecutiveCalls(null, null, $account, $account, null);
        $remote->expects($this->once())->method('createAccount')->with('ecuser1', 'desktop-password-one', $account['homedir'], 'read_only');
        $remote->expects($this->once())->method('verifyLogin')->with('ecuser1@encr.co', 'desktop-password-one');
        $remote->expects($this->once())->method('deleteAccount')->with('ecuser1@encr.co');
        $this->app['config']->set('user_storage.encoredisk.domain', 'encr.co');
        $service = new DualWebDiskService($this->nativeWebDisk(), $remote, $this->drive);
        $result = $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_write');
        $this->assertTrue($result['remote_ready']);
        $this->assertSame('active', $result['profile']->encoredisk_state);
        $this->assertSame('read_only', $result['profile']->encoredisk_access);
        $this->assertSame(200, $this->webDiskRequest('ecuser1', $result['password'])->getStatusCode());
        $path = $this->temporary . '/user/Kasun-1/keep.txt';
        file_put_contents($path, 'keep');
        $revoked = $service->revoke($user);
        $this->assertFalse($revoked['profile']->hasManagedEncorediskAccount());
        $this->assertFalse($revoked['profile']->hasNativeWebDiskAccount());
        $this->assertSame('keep', file_get_contents($path));
    }

    public function test_encoredisk_api_test_uses_https_and_does_not_call_account_operations()
    {
        $this->app['config']->set('user_storage.webdisk_provider', 'encoredisk');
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

    public function test_web_disk_provision_initializes_missing_personal_folder_and_keeps_existing_files()
    {
        $user = $this->nativeLoginUser();
        $this->app['config']->set('user_storage.personal_directory', 'user');
        $this->app['config']->set('user_storage.encore_media_directory', '.');
        $this->drive->profile($user)->update(['web_disk_directory' => 'user/Kasun-1']);
        $path = $this->temporary . '/user/Kasun-1';
        $this->assertSame(401, $this->webDiskRequest('user@example.test', 'website-password')->getStatusCode());
        $this->assertFileDoesNotExist($path);

        $result = $this->nativeWebDisk()->provision($user, 'Kasun-1', null, 'read_write');
        $this->assertDirectoryExists($path . '/.uploads');
        $this->assertSame('kasun-1', $result['profile']->web_disk_username);
        $this->assertNotSame($result['password'], $result['profile']->web_disk_password_hash);
        $this->assertArrayNotHasKey('web_disk_password_hash', $result['profile']->toArray());
        $this->assertSame(200, $this->webDiskRequest('KASUN-1', $result['password'])->getStatusCode());
        $this->assertNotNull($result['profile']->fresh()->web_disk_last_connected_at);
        file_put_contents($path . '/keep.txt', 'keep');
        $this->nativeWebDisk()->revoke($user);
        $this->assertSame('keep', file_get_contents($path . '/keep.txt'));
        $this->assertSame('enabled', $result['profile']->fresh()->status);
        $this->assertSame('user/Kasun-1', $result['profile']->fresh()->web_disk_directory);
    }

    public function test_authentication_requires_https_active_user_and_enabled_profile()
    {
        $user = $this->nativeLoginUser();
        $service = $this->nativeWebDisk();
        $result = $service->provision($user, 'ecuser1', 'desktop-strong-password', 'read_write');
        $middleware = new AuthenticateStorageDav();
        $request = Request::create('https://example.test/dav/', 'PROPFIND');
        $this->assertSame(401, $middleware->handle($request, function () { return response('ok'); })->getStatusCode());
        $this->assertSame(401, $this->webDiskRequest('user@example.test', 'website-password')->getStatusCode());
        $this->assertSame(200, $this->webDiskRequest('ecuser1', $result['password'])->getStatusCode());
        $this->assertSame(403, $this->webDiskRequest('ecuser1', $result['password'], 'http')->getStatusCode());
        $result['profile']->update(['status' => 'suspended']);
        $this->assertSame(403, $this->webDiskRequest('ecuser1', $result['password'])->getStatusCode());
        $result['profile']->update(['status' => 'enabled']);
        $this->database->table('users')->where('id', 1)->update(['active' => false]);
        $this->assertSame(401, $this->webDiskRequest('ecuser1', $result['password'])->getStatusCode());
    }

    public function test_reset_and_revocation_do_not_allow_website_password_fallback()
    {
        $user = $this->nativeLoginUser();
        $service = $this->nativeWebDisk();
        $account = $service->provision($user, 'ecuser1', 'desktop-password-one', 'read_write');
        $profile = $account['profile'];
        $this->assertSame(200, $this->webDiskRequest('ecuser1', 'desktop-password-one')->getStatusCode());
        $service->reset($user, 'desktop-password-two');
        $this->assertSame(401, $this->webDiskRequest('ecuser1', 'desktop-password-one')->getStatusCode());
        $this->assertSame(200, $this->webDiskRequest('ecuser1', 'desktop-password-two')->getStatusCode());
        $service->revoke($user);
        $this->assertSame(401, $this->webDiskRequest('ecuser1', 'desktop-password-two')->getStatusCode());
        $this->assertSame(401, $this->webDiskRequest('user@example.test', 'website-password')->getStatusCode());
        $this->assertTrue($this->app['hash']->check('website-password', User::find(1)->getAuthPassword()));
        $this->assertSame('enabled', $profile->fresh()->status);
        $this->assertNull($profile->fresh()->web_disk_password_hash);
        $this->assertFalse($profile->fresh()->web_disk_enabled);
        $this->assertSame('ecuser1', $profile->fresh()->web_disk_login_key);
        $replacement = $service->provision($user, 'ecuser1', null, 'read_only');
        $this->assertSame(200, $this->webDiskRequest('ecuser1', $replacement['password'])->getStatusCode());
        $this->assertSame('read_only', $profile->fresh()->web_disk_access);
    }

    public function test_duplicate_native_usernames_are_rejected_even_after_revocation()
    {
        $user = $this->nativeLoginUser();
        $service = $this->nativeWebDisk();
        $service->provision($user, 'Unique-Name', null, 'read_write');
        $service->revoke($user);
        $other = new User();
        $other->id = 2;
        $other->active = 1;
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('already in use');
        $service->provision($other, 'UNIQUE-NAME', null, 'read_write');
    }

    public function test_legacy_cpanel_flag_does_not_grant_native_access()
    {
        $user = $this->nativeLoginUser();
        $this->drive->profile($user)->update(['web_disk_enabled' => true, 'web_disk_username' => 'legacy']);
        $this->assertSame(401, $this->webDiskRequest('legacy', 'website-password')->getStatusCode());
        $this->assertSame(401, $this->webDiskRequest('user@example.test', 'website-password')->getStatusCode());
        $this->assertFalse($this->drive->profile($user)->hasNativeWebDiskAccount());
    }

    public function test_native_read_only_disk_cannot_write_to_media_even_with_edit_grant()
    {
        $this->grant(true, true);
        $this->drive->profile($this->user)->update(['web_disk_access' => 'read_only']);
        $path = 'Encore%20Media/Design/Approved/logo.txt';
        $this->assertSame(200, $this->dav('GET', $path)->getStatusCode());
        foreach (['PUT', 'DELETE', 'LOCK'] as $method) {
            $this->assertSame(403, $this->dav($method, $path, 'denied')->getStatusCode(), $method);
        }
        $this->assertSame('shared logo', file_get_contents($this->mediaRoot . '/Design/Approved/logo.txt'));
    }

    public function test_personal_storage_and_locks_are_isolated_between_users()
    {
        $this->dav('PUT', 'My%20Drive/private.txt', 'user one');
        $xml = '<d:lockinfo xmlns:d="DAV:"><d:lockscope><d:exclusive/></d:lockscope><d:locktype><d:write/></d:locktype></d:lockinfo>';
        $this->assertSame(200, $this->dav('LOCK', 'My%20Drive/private.txt', $xml)->getStatusCode());
        $this->user = new User();
        $this->user->id = 2;
        $this->assertSame(404, $this->dav('GET', 'My%20Drive/private.txt')->getStatusCode());
        $this->assertSame(201, $this->dav('PUT', 'My%20Drive/private.txt', 'user two')->getStatusCode());
        $this->assertSame('user two', $this->body($this->dav('GET', 'My%20Drive/private.txt')));
    }

    public function test_shared_media_locks_apply_across_users()
    {
        $grant = $this->grant(true, true);
        $copy = $grant->replicate(); $copy->user_id = 2; $copy->save();
        $xml = '<d:lockinfo xmlns:d="DAV:"><d:lockscope><d:exclusive/></d:lockscope><d:locktype><d:write/></d:locktype></d:lockinfo>';
        $this->assertSame(200, $this->dav('LOCK', 'Encore%20Media/Design/Approved/logo.txt', $xml)->getStatusCode());
        $this->user = new User(); $this->user->id = 2;
        $this->assertSame(423, $this->dav('PUT', 'Encore%20Media/Design/Approved/logo.txt', 'conflict')->getStatusCode());
    }

    public function test_read_only_personal_storage_and_copy_limits()
    {
        $this->dav('PUT', 'My%20Drive/source.txt', 'source');
        $this->assertSame(201, $this->dav('COPY', 'My%20Drive/source.txt', '',
            ['Destination' => 'https://storage.example/dav/My%20Drive/copy.txt'])->getStatusCode());
        $this->assertSame('source', $this->body($this->dav('GET', 'My%20Drive/copy.txt')));
        $this->drive->profile($this->user)->update(['web_disk_access' => 'read_only']);
        foreach (['PUT', 'DELETE', 'LOCK'] as $method) {
            $this->assertSame(403, $this->dav($method, 'My%20Drive/source.txt', 'denied')->getStatusCode());
        }
    }

    public function test_media_folder_move_updates_existing_share_paths()
    {
        $this->grant(true, true)->update(['relative_path' => 'Design', 'path_hash' => hash('sha256', 'Design')]);
        $other = EncoreMediaPermission::create(['user_id' => 2, 'relative_path' => 'Design/Approved',
            'path_hash' => hash('sha256', 'Design/Approved'), 'can_view' => true, 'granted_by' => 99, 'active' => true]);
        $response = $this->dav('MOVE', 'Encore%20Media/Design/Approved', '',
            ['Destination' => 'https://storage.example/dav/Encore%20Media/Design/Released']);
        $this->assertSame(201, $response->getStatusCode(), $this->body($response));
        $this->assertSame('Design/Released', $other->fresh()->relative_path);
        $this->user = new User(); $this->user->id = 2;
        $this->assertSame(200, $this->dav('GET', 'Encore%20Media/Design/Released/logo.txt')->getStatusCode());
    }

    public function test_nested_personal_folder_rename_preserves_descendant_ids()
    {
        $this->assertSame(201, $this->dav('MKCOL', 'My%20Drive/folder')->getStatusCode());
        $this->dav('PUT', 'My%20Drive/folder/file.txt', 'child');
        $id = UserStorageItem::where('relative_path', 'folder/file.txt')->value('id');
        $this->assertSame(201, $this->dav('MOVE', 'My%20Drive/folder', '',
            ['Destination' => 'https://storage.example/dav/My%20Drive/renamed'])->getStatusCode());
        $this->assertSame('renamed/file.txt', UserStorageItem::find($id)->relative_path);
        $this->assertSame(409, $this->dav('MOVE', 'My%20Drive/renamed', '',
            ['Destination' => 'https://storage.example/dav/My%20Drive/renamed/child'])->getStatusCode());
    }

    public function test_personal_root_cannot_overlap_shared_media_or_escape_base()
    {
        $this->drive->profile($this->user)->update(['web_disk_directory' => 'media']);
        $this->assertSame(403, $this->dav('GET', 'My%20Drive/Private/secret.txt')->getStatusCode());
        $this->drive->profile($this->user)->update(['web_disk_directory' => '../outside']);
        $this->assertSame(403, $this->dav('PROPFIND', 'My%20Drive/', '', ['Depth' => '1'])->getStatusCode());
    }

    public function test_media_delete_does_not_revoke_similarly_named_sibling_grants()
    {
        mkdir($this->mediaRoot . '/Design/Approved/a_b');
        mkdir($this->mediaRoot . '/Design/Approved/aXb');
        mkdir($this->mediaRoot . '/Design/Approved/aXb/child');
        $this->grant(true, true);
        $path = 'Design/Approved/aXb/child';
        $other = EncoreMediaPermission::create(['user_id' => 2, 'relative_path' => $path,
            'path_hash' => hash('sha256', $path), 'can_view' => true, 'granted_by' => 99, 'active' => true]);
        $this->assertSame(204, $this->dav('DELETE', 'Encore%20Media/Design/Approved/a_b')->getStatusCode());
        $this->assertTrue($other->fresh()->active);
    }

    public function test_blocked_extension_and_oversize_upload_do_not_leave_files()
    {
        $this->assertSame(403, $this->dav('PUT', 'My%20Drive/bad.exe', 'bad')->getStatusCode());
        UserStorageSetting::first()->update(['max_upload_bytes' => 3]);
        $this->assertSame(507, $this->dav('PUT', 'My%20Drive/big.txt', 'large')->getStatusCode());
        $root = $this->drive->root($this->user);
        $this->assertFileDoesNotExist($root . '/big.txt');
        $this->assertCount(0, glob($root . '/.uploads/dav-*'));
    }

    public function test_disabled_endpoint_and_failed_login_throttle()
    {
        $middleware = new AuthenticateStorageDav();
        $next = function () { return response('ok'); };
        $request = Request::create('https://example.test/dav/', 'PROPFIND');
        $request->headers->set('Authorization', 'Basic ' . base64_encode('unknown@example.test:wrong'));
        for ($i = 0; $i < 10; $i++) {
            $this->assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        }
        $this->assertSame(429, $middleware->handle($request, $next)->getStatusCode());
        $this->app['config']->set('user_storage.dav.enabled', false);
        $this->assertSame(404, $middleware->handle($request, $next)->getStatusCode());
    }

    public function test_subdirectory_deployment_returns_correct_dav_hrefs()
    {
        $request = Request::create('https://example.test/ec/Encore-Cloud/dav/', 'PROPFIND', [], [], [], [
            'SCRIPT_NAME' => '/ec/Encore-Cloud/index.php', 'SCRIPT_FILENAME' => '/var/www/ec/Encore-Cloud/index.php',
            'PHP_SELF' => '/ec/Encore-Cloud/index.php',
        ]);
        $request->headers->set('Depth', '1');
        $request->setUserResolver(function () { return $this->user; });
        $response = (new StorageDavController())->handle($request, $this->drive, new EncoreMediaService());
        $this->assertSame(207, $response->getStatusCode());
        $this->assertStringContainsString('/ec/Encore-Cloud/dav/My%20Drive/', $this->body($response));
    }

    public function test_dav_routes_match_unusual_verbs_without_browser_session_middleware()
    {
        $router = new \Illuminate\Routing\Router($this->app['events'], $this->app);
        $this->app->instance('router', $router);
        Facade::clearResolvedInstance('router');
        require dirname(__DIR__, 2) . '/routes/dav.php';
        foreach (['PROPFIND', 'PUT', 'MOVE', 'LOCK', 'UNLOCK', 'OPTIONS'] as $verb) {
            $route = $router->getRoutes()->match(Request::create('/dav/Encore%20Media/file.txt', $verb));
            $this->assertSame('storage.dav', $route->getName());
            $this->assertContains(AuthenticateStorageDav::class, $route->middleware());
            $this->assertNotContains('web', $route->middleware());
        }
    }

    public function test_dav_reports_personal_quota_at_root_and_my_drive_only()
    {
        $this->grant();
        $this->drive->profile($this->user)->update(['quota_bytes' => 15000, 'used_bytes' => 4000]);
        $xml = '<d:propfind xmlns:d="DAV:"><d:prop><d:quota-used-bytes/><d:quota-available-bytes/></d:prop></d:propfind>';
        foreach (['', 'My%20Drive/'] as $path) {
            $response = $this->dav('PROPFIND', $path, $xml, ['Depth' => '0', 'Content-Type' => 'application/xml']);
            $this->assertSame(207, $response->getStatusCode());
            $body = $this->body($response);
            $this->assertStringContainsString('<d:quota-used-bytes>4000</d:quota-used-bytes>', $body);
            $this->assertStringContainsString('<d:quota-available-bytes>11000</d:quota-available-bytes>', $body);
        }
        $response = $this->dav('PROPFIND', 'Encore%20Media/', $xml, ['Depth' => '0', 'Content-Type' => 'application/xml']);
        $this->assertStringContainsString('404 Not Found', $this->body($response));
        $this->drive->profile($this->user)->update(['quota_bytes' => 1000]);
        $this->assertSame([4000, 0], $this->storage()->personalQuota());
        $this->user = new User(); $this->user->id = 2;
        $this->drive->profile($this->user)->update(['quota_bytes' => 8000, 'used_bytes' => 2000]);
        $this->assertSame([2000, 6000], $this->storage()->personalQuota());
    }

    public function test_browser_navigation_redirects_to_regular_cloud_only_for_html_dav_root()
    {
        $middleware = new AuthenticateStorageDav();
        $next = function () { return response('ok'); };
        $headers = ['HTTP_SEC_FETCH_MODE' => 'navigate', 'HTTP_ACCEPT' => 'text/html'];
        $request = Request::create('https://example.test/dav/', 'GET', [], [], [], $headers);
        $response = $middleware->handle($request, $next);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/user-storage', $response->headers->get('Location'));
        foreach ([
            Request::create('https://example.test/dav/', 'PROPFIND', [], [], [], $headers),
            Request::create('https://example.test/dav/My%20Drive/file.pdf', 'GET', [], [], [], $headers),
            Request::create('https://example.test/dav/', 'GET'),
        ] as $request) {
            $this->assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        }
    }

    public function test_legacy_web_disk_browser_routes_no_longer_accept_credentials_or_file_operations()
    {
        $router = new \Illuminate\Routing\Router($this->app['events'], $this->app);
        $this->app->instance('router', $router);
        Facade::clearResolvedInstance('router');
        require dirname(__DIR__, 2) . '/routes/web-disk.php';
        $routes = $router->getRoutes();
        $this->assertSame('web-disk.index', $routes->match(Request::create('/web-disk', 'GET'))->getName());
        foreach (['login', 'logout', 'listing', 'action', 'upload', 'download', 'preview'] as $name) {
            $this->assertNull($routes->getByName('web-disk.' . $name));
        }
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
