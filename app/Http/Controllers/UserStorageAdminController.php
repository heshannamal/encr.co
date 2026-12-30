<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserStorageAdminLog;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Services\CpanelWebDiskService;
use App\Services\UserStorageUsageService;
use App\Services\UserDriveService;
use App\Services\StorageConnectionService;
use App\Services\NativeWebDiskService;
use App\Services\DualWebDiskService;
use App\Services\EncorediskService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class UserStorageAdminController extends Controller
{
    private $cpanel;
    private $usage;

    public function __construct(CpanelWebDiskService $cpanel, UserStorageUsageService $usage)
    {
        $this->cpanel = $cpanel;
        $this->usage = $usage;
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        $settings = $this->settings();
        $nativeStorage = $this->usesNativeStorage();
        $ownPersonalFolder = null;
        if ($nativeStorage) {
            $drive = app(UserDriveService::class);
            $storageError = $drive->ensurePersonalFolderOnAccess(auth()->user());
            $ownPersonalFolder = $drive->personalFolderStatus(auth()->user());
            if ($storageError !== null && $ownPersonalFolder['state'] !== 'ready') {
                $ownPersonalFolder['message'] = $storageError;
            }
        }

        $usersQuery = User::query()->orderBy('name');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $usersQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status') && in_array($request->status, ['enabled', 'suspended', 'disabled'])) {
            $profileUserIds = UserStorageProfile::where('status', $request->status)->pluck('user_id');
            $usersQuery->whereIn('id', $profileUserIds);
        }

        $users = $usersQuery->paginate(15)->appends($request->only('search', 'status'));
        $profiles = UserStorageProfile::whereIn('user_id', $users->pluck('id'))->get()->keyBy('user_id');

        $profileQuery = UserStorageProfile::query();
        $stats = [
            'users' => User::count(),
            'provisioned' => $nativeStorage
                ? (clone $profileQuery)->where('web_disk_enabled', true)
                    ->whereNotNull('web_disk_login_key')->whereNotNull('web_disk_password_hash')->count()
                : (clone $profileQuery)->where('web_disk_enabled', 1)->count(),
            'enabled' => (clone $profileQuery)->where('status', 'enabled')->count(),
            'used_bytes' => (int) UserStorageProfile::sum('used_bytes'),
            'quota_bytes' => (int) UserStorageProfile::sum('quota_bytes'),
        ];

        $logs = UserStorageAdminLog::with(['admin', 'targetUser'])
            ->orderBy('created_at', 'desc')
            ->limit(40)
            ->get();

        // The generated native password is encrypted in flash storage, consumed
        // once here, and never placed in a model, audit log or browser cache.
        $nativeCredentials = null;
        if ($nativeStorage && ($encrypted = $request->session()->pull('native_web_disk_credentials'))) {
            try {
                $nativeCredentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable $exception) {
                // An expired or invalid flash value must not prevent administration.
                $nativeCredentials = null;
            }
        }

        $encoredisk = app(EncorediskService::class);
        $encorediskUrl = null;
        try { $encorediskUrl = $encoredisk->connectionUrl(); } catch (Throwable $exception) {}
        return response()->view('pages.user_storage.admin.index', [
            'encorediskSelected' => $encoredisk->selected(),
            'encorediskEnabled' => (bool) config('user_storage.encoredisk.enabled'),
            'encorediskReady' => $encoredisk->selected() && $encoredisk->ready(),
            'encorediskUrl' => $encorediskUrl,
            'nativeCredentials' => $nativeCredentials,
            'users' => $users,
            'profiles' => $profiles,
            'settings' => $settings,
            'stats' => $stats,
            'logs' => $logs,
            'shareLogs' => DB::table('user_storage_share_access_logs')->orderByDesc('id')->limit(50)->get(),
            'nativeStorage' => $nativeStorage,
            'ownPersonalFolder' => $ownPersonalFolder,
            'davEnabled' => (bool) config('user_storage.dav.enabled'),
            'davAvailable' => class_exists(\Sabre\DAV\Server::class),
            'localStorageReady' => is_dir(config('user_storage.local_root_path'))
                && is_writable(config('user_storage.local_root_path')),
            'cpanelConfigured' => $this->cpanel->isConfigured(),
            'serverCapacity' => $this->usage->serverCapacity(),
            'profilesWithErrors' => UserStorageProfile::whereNotNull('last_error')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function checkConnection(Request $request, StorageConnectionService $connection)
    {
        $this->authorizeSuperAdmin();
        abort_unless($this->usesNativeStorage(), 404);

        // GET only inspects the configured filesystem. POST explicitly requests
        // an exclusive temporary file test and is protected by web CSRF middleware.
        return response()->json($connection->check(auth()->user(), $request->isMethod('POST')))
            ->header('Cache-Control', 'private, no-store');
    }

    public function checkEncorediskConnection(EncorediskService $encoredisk)
    {
        $this->authorizeSuperAdmin();
        abort_unless($encoredisk->selected(), 404);
        try {
            $encoredisk->checkConnection();
            return response()->json(['connected' => true, 'provisioning_ready' => $encoredisk->ready(),
                'message' => 'End-user API connection verified. This does not verify account creation or port 2006.'])
                ->header('Cache-Control', 'private, no-store');
        } catch (Throwable $exception) {
            return response()->json(['connected' => false, 'provisioning_ready' => false,
                'message' => 'Unable to verify the Encoredisk API. Check the HTTPS endpoint, end-user API key, permissions and firewall.'], 502)
                ->header('Cache-Control', 'private, no-store');
        }
    }

    public function createOwnPersonalFolder(UserDriveService $drive)
    {
        $this->authorizeSuperAdmin();
        abort_unless($this->usesNativeStorage(), 404);

        $redirect = redirect(route('user-storage.admin.index') . '#health');

        try {
            $user = auth()->user();
            $status = $drive->personalFolderStatus($user);
            if (!$status['can_create'] && $status['state'] !== 'ready') {
                return $redirect->with('error', $status['message']);
            }
            $directory = $drive->initializePersonalFolder($user);
            $this->log('native_personal_folder_initialized', $user->id, 'Initialized own personal storage folder.', [
                'directory' => $directory,
            ]);

            return $redirect->with('success', 'Your personal folder is ready: ' . $directory);
        } catch (Throwable $exception) {
            report($exception);
            return $redirect->with('error', 'Unable to initialize your personal folder. Check the storage configuration.');
        }
    }

    public function updateSettings(Request $request)
    {
        $this->authorizeSuperAdmin();

        $data = $request->validate([
            'default_quota_gb' => 'required|numeric|min:0.1|max:10240',
            'max_upload_gb' => 'required|numeric|min:0.01|max:10240',
            'blocked_extensions' => 'nullable|string|max:2000',
            'trash_retention_days' => 'required|integer|min:1|max:3650',
            'default_share_expiry_days' => 'required|integer|min:1|max:3650',
            'max_share_expiry_days' => 'required|integer|min:1|max:3650',
            'share_otp_minutes' => 'required|integer|min:1|max:15',
            'share_otp_attempts' => 'required|integer|min:1|max:10',
            'share_session_hours' => 'required|integer|min:1|max:168',
            'warning_threshold_one' => 'required|integer|min:1|max:100',
            'warning_threshold_two' => 'required|integer|min:1|max:100',
            'warning_threshold_three' => 'required|integer|min:1|max:100',
            'base_directory' => ['required', 'string', 'max:190', 'regex:/^(?!.*\.\.)[A-Za-z0-9_\/-]+$/'],
        ]);

        if (!($data['warning_threshold_one'] < $data['warning_threshold_two']
            && $data['warning_threshold_two'] <= $data['warning_threshold_three'])) {
            return redirect()->back()->withErrors([
                'warning_threshold_one' => 'Warning thresholds must be in ascending order.',
            ])->withInput();
        }

        if ($data['default_share_expiry_days'] > $data['max_share_expiry_days']) {
            return back()->withErrors(['default_share_expiry_days' => 'Default sharing expiry cannot exceed the maximum.'])->withInput();
        }

        $blocked = collect(explode(',', (string) $data['blocked_extensions']))
            ->map(function ($extension) {
                return ltrim(strtolower(trim($extension)), '.');
            })
            ->filter()
            ->unique()
            ->implode(',');

        $settings = $this->settings();
        $settings->update([
            'default_quota_bytes' => $this->gigabytesToBytes($data['default_quota_gb']),
            'max_upload_bytes' => $this->gigabytesToBytes($data['max_upload_gb']),
            'blocked_extensions' => $blocked,
            'trash_retention_days' => $data['trash_retention_days'],
            'default_share_expiry_days' => $data['default_share_expiry_days'],
            'warning_threshold_one' => $data['warning_threshold_one'],
            'warning_threshold_two' => $data['warning_threshold_two'],
            'warning_threshold_three' => $data['warning_threshold_three'],
            'allow_internal_sharing' => $request->has('allow_internal_sharing'),
            'allow_share_folder_download' => $request->has('allow_share_folder_download'),
            'require_public_share_password' => $request->has('require_public_share_password'),
            'max_share_expiry_days' => $data['max_share_expiry_days'],
            'share_otp_minutes' => $data['share_otp_minutes'],
            'share_otp_attempts' => $data['share_otp_attempts'],
            'share_session_hours' => $data['share_session_hours'],
            'allow_external_sharing' => $request->has('allow_external_sharing'),
            'allow_public_links' => $request->has('allow_public_links'),
            'versioning_enabled' => $request->has('versioning_enabled'),
            'base_directory' => trim($data['base_directory'], '/'),
        ]);

        $this->log('settings_updated', null, 'Updated global storage settings.', $settings->toArray());

        return redirect()->back()->with('success', 'Storage settings updated.');
    }

    public function updateUser(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        $settings = $this->settings();
        $native = $this->usesNativeStorage();
        $data = $request->validate([
            'quota_gb' => 'required|numeric|min:0.1|max:10240',
            'status' => 'required|in:enabled,suspended,disabled',
            'web_disk_access' => 'required|in:read_write,read_only',
        ] + ($native ? [] : [
            'web_disk_username' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'web_disk_directory' => ['required', 'string', 'max:190', 'regex:/^(?!.*\.\.)[A-Za-z0-9_\/-]+$/'],
        ]));

        if ($native) {
            if ((int) $user->id === (int) auth()->id() && $data['status'] !== 'enabled') {
                return redirect()->back()->with('error', 'You cannot disable your own storage account.');
            }
            try {
                DB::transaction(function () use ($user, $settings, $data) {
                    $profile = $this->profileFor($user, $settings);
                    $profile->update([
                        'quota_bytes' => $this->gigabytesToBytes($data['quota_gb']),
                        'status' => $data['status'],
                        'web_disk_access' => $data['web_disk_access'],
                        'last_error' => null,
                    ]);
                    if ($data['status'] === 'enabled') {
                        app(UserDriveService::class)->root($user);
                    }
                    $this->log('user_storage_updated', $user->id, 'Updated native storage controls for ' . $user->name . '.', [
                        'quota_bytes' => $profile->quota_bytes,
                        'status' => $profile->status,
                        'web_disk_access' => $profile->web_disk_access,
                    ]);
                });
                try {
                    $result = app(DualWebDiskService::class)->syncAccess($user);
                } catch (Throwable $exception) {
                    return redirect()->back()->with('error', 'Native storage settings saved, but Encoredisk access could not be synchronized. Review or revoke the external account immediately.');
                }
                $response = redirect()->back()->with('success', 'User storage settings updated.');
                return isset($result['remote_warning']) ? $response->with('error', $result['remote_warning']) : $response;
            } catch (Throwable $exception) {
                report($exception);
                return redirect()->back()->with('error', strpos($exception->getMessage(), 'storage path needs relocation') !== false ? $exception->getMessage() : 'Unable to save storage settings. Check the storage root and PHP write permissions.');
            }
        }

        $profile = $this->profileFor($user, $settings);
        $profile->update([
            'quota_bytes' => $this->gigabytesToBytes($data['quota_gb']),
            'status' => $data['status'],
            'web_disk_access' => $data['web_disk_access'],
            'web_disk_enabled' => $request->has('web_disk_enabled'),
            'web_disk_username' => ($data['web_disk_username'] ?? null) ?: $profile->web_disk_username,
            'web_disk_directory' => trim($data['web_disk_directory'], '/'),
            'last_error' => null,
        ]);

        if ($profile->web_disk_enabled && $profile->web_disk_username && $this->cpanel->isConfigured()) {
            try {
                $account = $this->cpanel->accountName($profile->web_disk_username);
                $this->cpanel->setPermissions($account, $profile->web_disk_access);
                $this->cpanel->setHomeDirectory($account, $profile->web_disk_directory);
                $profile->update(['cpanel_synced_at' => now()]);
            } catch (Throwable $exception) {
                $profile->update(['last_error' => $exception->getMessage()]);
            }
        }

        $this->log('user_storage_updated', $user->id, 'Updated storage controls for ' . $user->name . '.', [
            'quota_bytes' => $profile->quota_bytes,
            'status' => $profile->status,
            'web_disk_access' => $profile->web_disk_access,
        ]);

        return redirect()->back()->with('success', 'User storage settings updated.');
    }

    public function provisionWebDisk(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        if ($this->usesNativeStorage()) {
            return $this->provisionNativeWebDisk($request, $user);
        }

        if (!$this->cpanel->isConfigured()) {
            return redirect()->back()->with('error', 'Configure the cPanel API environment values first.');
        }

        $settings = $this->settings();
        $data = $request->validate([
            'username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'directory' => ['required', 'string', 'max:190', 'regex:/^(?!.*\.\.)[A-Za-z0-9_\/-]+$/'],
            'access' => 'required|in:read_write,read_only',
            'password' => 'nullable|string|min:12|max:128',
        ]);

        $password = $data['password'] ?: $this->temporaryPassword();
        $profile = $this->profileFor($user, $settings);

        try {
            $this->cpanel->createAccount(
                $data['username'],
                $password,
                trim($data['directory'], '/'),
                $data['access'],
                $user->name,
                $user->email
            );

            $profile->update([
                'web_disk_enabled' => true,
                'web_disk_username' => $data['username'],
                'web_disk_directory' => trim($data['directory'], '/'),
                'web_disk_access' => $data['access'],
                'status' => 'enabled',
                'cpanel_synced_at' => now(),
                'last_error' => null,
            ]);

            $this->log('web_disk_provisioned', $user->id, 'Created Web Disk account for ' . $user->name . '.', [
                'username' => $data['username'],
                'directory' => trim($data['directory'], '/'),
            ]);

            return redirect()->back()
                ->with('success', 'Web Disk account created.')
                ->with('generated_web_disk_password', $password)
                ->with('generated_web_disk_user', $this->cpanel->accountName($data['username']));
        } catch (Throwable $exception) {
            $profile->update(['last_error' => $exception->getMessage()]);
            $this->log('web_disk_failed', $user->id, 'Web Disk creation failed for ' . $user->name . '.', [
                'error' => $exception->getMessage(),
            ]);

            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function resetWebDiskPassword(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        if ($this->usesNativeStorage()) {
            $data = $request->validate(['password' => NativeWebDiskService::passwordRules()]);
            try {
                $result = app(DualWebDiskService::class)->reset($user, $data['password'] ?? null);
                try {
                    $this->log('native_web_disk_password_reset', $user->id, 'Reset native Web Disk password.', [
                        'username' => $result['profile']->web_disk_username,
                        'encoredisk_state' => $result['profile']->encoredisk_state,
                    ]);
                } catch (Throwable $exception) { /* Never discard newly issued credentials if auditing fails. */ }
                return $this->nativeCredentialsResponse($result, 'Web Disk password reset.');
            } catch (QueryException $exception) {
                return redirect()->back()->with('error', 'Unable to reset the Web Disk password.');
            } catch (\RuntimeException $exception) {
                return redirect()->back()->with('error', $exception->getMessage());
            } catch (Throwable $exception) {
                return redirect()->back()->with('error', 'Unable to reset the Web Disk password.');
            }
        }

        $profile = UserStorageProfile::where('user_id', $user->id)->firstOrFail();
        abort_unless($profile->web_disk_enabled && $profile->web_disk_username, 422);

        $data = $request->validate([
            'password' => 'nullable|string|min:12|max:128',
        ]);
        $password = $data['password'] ?: $this->temporaryPassword();

        try {
            $account = $this->cpanel->accountName($profile->web_disk_username);
            $this->cpanel->setPassword($account, $password);
            $profile->update(['cpanel_synced_at' => now(), 'last_error' => null]);

            $this->log('web_disk_password_reset', $user->id, 'Reset Web Disk password for ' . $user->name . '.');

            return redirect()->back()
                ->with('success', 'Web Disk password reset.')
                ->with('generated_web_disk_password', $password)
                ->with('generated_web_disk_user', $account);
        } catch (Throwable $exception) {
            $profile->update(['last_error' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function revokeWebDisk(User $user)
    {
        $this->authorizeSuperAdmin();

        $profile = UserStorageProfile::where('user_id', $user->id)->firstOrFail();
        if ($this->usesNativeStorage()) {
            try {
                $result = app(DualWebDiskService::class)->revoke($user);
                try {
                    $this->log('native_web_disk_revoked', $user->id, 'Revoked native Web Disk access.', [
                        'username' => $profile->web_disk_username,
                        'encoredisk_state' => $result['profile']->encoredisk_state,
                    ]);
                } catch (Throwable $exception) { /* Preserve the operation outcome. */ }
                if (isset($result['remote_warning'])) {
                    return redirect()->back()->with('error', $result['remote_warning']);
                }
                return redirect()->back()->with('success', 'Web Disk access revoked. Website access and stored files were kept.');
            } catch (QueryException $exception) {
                return redirect()->back()->with('error', 'Unable to revoke Web Disk access.');
            } catch (\RuntimeException $exception) {
                return redirect()->back()->with('error', $exception->getMessage());
            } catch (Throwable $exception) {
                return redirect()->back()->with('error', 'Unable to revoke Web Disk access.');
            }
        }
        abort_unless($profile->web_disk_username, 422);

        try {
            $account = $this->cpanel->accountName($profile->web_disk_username);
            $this->cpanel->deleteAccount($account);
            $profile->update([
                'web_disk_enabled' => false,
                'status' => 'disabled',
                'cpanel_synced_at' => now(),
                'last_error' => null,
            ]);

            $this->log('web_disk_revoked', $user->id, 'Revoked Web Disk and disabled Encore Cloud storage for ' . $user->name . '.', [
                'username' => $account,
                'status' => 'disabled',
            ]);

            return redirect()->back()->with(
                'success',
                'Web Disk and Encore Cloud website access were disabled. Stored files were not deleted.'
            );
        } catch (Throwable $exception) {
            $profile->update(['last_error' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function recalculateUsage(User $user)
    {
        $this->authorizeSuperAdmin();

        $settings = $this->settings();
        $profile = $this->profileFor($user, $settings);

        try {
            $usedBytes = $this->usage->calculate($profile->web_disk_directory, $profile->user_id);
            $profile->update([
                'used_bytes' => $usedBytes,
                'last_usage_scan_at' => now(),
                'last_error' => null,
            ]);

            $this->log('usage_recalculated', $user->id, 'Recalculated storage usage for ' . $user->name . '.', [
                'used_bytes' => $usedBytes,
            ]);

            return redirect()->back()->with('success', 'Storage usage recalculated.');
        } catch (Throwable $exception) {
            $profile->update(['last_error' => $exception->getMessage()]);
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    private function usesNativeStorage()
    {
        return config('user_storage.driver') === 'native';
    }

    private function provisionNativeWebDisk(Request $request, User $user)
    {
        if (!config('user_storage.dav.enabled') || !class_exists(\Sabre\DAV\Server::class)) {
            return redirect()->back()->with('error', 'Enable native WebDAV and install SabreDAV before creating a Web Disk account.');
        }
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]+\z/D'],
            'password' => NativeWebDiskService::passwordRules(),
            'access' => 'required|in:read_write,read_only',
        ]);

        try {
            $result = app(DualWebDiskService::class)->provision($user, $data['username'], $data['password'] ?? null, $data['access']);
            try {
                $profile = $result['profile'];
                $this->log('native_web_disk_provisioned', $user->id, 'Created native Web Disk account.', [
                    'username' => $profile->web_disk_username,
                    'directory' => $profile->web_disk_directory,
                    'access' => $profile->web_disk_access,
                    'encoredisk_state' => $profile->encoredisk_state,
                ]);
            } catch (Throwable $exception) { /* Never discard newly issued credentials if auditing fails. */ }
            return $this->nativeCredentialsResponse($result, 'Web Disk account created.');
        } catch (QueryException $exception) {
            return redirect()->back()->with('error', 'Unable to create Web Disk account. Check the username is unique and the storage migration has been applied.');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return redirect()->back()->with('error', 'Unable to create Web Disk account. Check storage settings and directory permissions.');
        }
    }

    private function nativeCredentialsResponse(array $result, string $message)
    {
        $credentials = [
                'username' => $result['profile']->web_disk_username,
                'password' => $result['password'],
        ];
        if (!empty($result['remote_ready'])) {
            $credentials['encoredisk_username'] = $result['profile']->encoredisk_account;
            $credentials['encoredisk_url'] = app(EncorediskService::class)->connectionUrl();
            $credentials['encoredisk_access'] = $result['profile']->encoredisk_access;
            $message .= ' Both endpoints verified.';
        }
        $response = redirect()->back()->with('success', $message)
            ->with('native_web_disk_credentials', Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)))
            ->header('Cache-Control', 'private, no-store');
        return isset($result['remote_warning']) ? $response->with('error', $result['remote_warning']) : $response;
    }

    private function authorizeSuperAdmin()
    {
        abort_unless((int) auth()->id() === 1, 403);
    }

    private function settings()
    {
        return UserStorageSetting::firstOrCreate(['id' => 1], [
            'default_quota_bytes' => config('user_storage.default_quota_bytes'),
            'max_upload_bytes' => config('user_storage.max_upload_bytes'),
            'blocked_extensions' => 'exe,bat,cmd,com,msi,ps1,sh',
            'trash_retention_days' => 30,
            'default_share_expiry_days' => 30,
            'warning_threshold_one' => 80,
            'warning_threshold_two' => 90,
            'warning_threshold_three' => 100,
            'allow_external_sharing' => false,
            'allow_public_links' => false,
            'versioning_enabled' => true,
            'base_directory' => config('user_storage.base_directory'),
        ]);
    }

    private function profileFor(User $user, UserStorageSetting $settings)
    {
        return UserStorageProfile::firstOrCreate(['user_id' => $user->id], [
            'quota_bytes' => $settings->default_quota_bytes,
            'used_bytes' => 0,
            'status' => 'enabled',
            'web_disk_enabled' => false,
            'web_disk_username' => 'ecuser' . $user->id,
            'web_disk_directory' => \App\Services\StorageLayout::defaultDirectory($user, $settings->base_directory),
            'web_disk_access' => 'read_write',
        ]);
    }

    private function gigabytesToBytes($gigabytes)
    {
        return (int) round(((float) $gigabytes) * 1024 * 1024 * 1024);
    }

    private function temporaryPassword()
    {
        return Str::random(18) . '!9aA';
    }

    private function log($action, $targetUserId, $description, array $metadata = [])
    {
        UserStorageAdminLog::create([
            'admin_user_id' => auth()->id(),
            'target_user_id' => $targetUserId,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
