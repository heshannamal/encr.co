<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserStorageAdminLog;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Services\UserStorageUsageService;
use App\Services\UserDriveService;
use App\Services\StorageConnectionService;
use App\Services\EncorediskAccountService;
use App\Services\EncorediskService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Throwable;

class UserStorageAdminController extends Controller
{
    private $usage;

    public function __construct(UserStorageUsageService $usage)
    {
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
            'provisioned' => (clone $profileQuery)->whereNotNull('encoredisk_account')->where('encoredisk_state', 'active')->count(),
            'enabled' => (clone $profileQuery)->where('status', 'enabled')->count(),
            'used_bytes' => (int) UserStorageProfile::sum('used_bytes'),
            'quota_bytes' => (int) UserStorageProfile::sum('quota_bytes'),
        ];

        $logs = UserStorageAdminLog::with(['admin', 'targetUser'])
            ->orderBy('created_at', 'desc')
            ->limit(40)
            ->get();

        // The generated Webuzo password is encrypted in flash storage, consumed
        // once here, and never placed in a model, audit log or browser cache.
        $webDiskCredentials = null;
        if ($encrypted = $request->session()->pull('encoredisk_credentials')) {
            try {
                $webDiskCredentials = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable $exception) {
                // An expired or invalid flash value must not prevent administration.
                $webDiskCredentials = null;
            }
        }

        $encoredisk = app(EncorediskService::class);
        $encorediskUrl = null;
        try { $encorediskUrl = $encoredisk->connectionUrl(); } catch (Throwable $exception) {}
        $webuzoTab = $request->query('tab') === 'webuzo';
        $serviceCompatible = $this->webDiskServiceCompatibilityError($encoredisk) === null;
        $webuzoInventory = $webuzoTab ? $this->webuzoInventory($encoredisk, $serviceCompatible) : null;
        $encorediskBlocker = $this->webDiskProvisioningBlocker($encoredisk);
        return response()->view('pages.user_storage.admin.index', [
            'webuzoTab' => $webuzoTab,
            'webuzoInventory' => $webuzoInventory,
            'encorediskEnabled' => (bool) config('user_storage.encoredisk.enabled'),
            'encorediskReady' => $encorediskBlocker === null,
            'encorediskServiceCompatible' => $serviceCompatible,
            'encorediskBlocker' => $encorediskBlocker,
            'encorediskUrl' => $encorediskUrl,
            'webDiskCredentials' => $webDiskCredentials,
            'users' => $users,
            'profiles' => $profiles,
            'settings' => $settings,
            'stats' => $stats,
            'logs' => $logs,
            'shareLogs' => DB::table('user_storage_share_access_logs')->orderByDesc('id')->limit(50)->get(),
            'nativeStorage' => $nativeStorage,
            'ownPersonalFolder' => $ownPersonalFolder,
            'localStorageReady' => is_dir(config('user_storage.local_root_path'))
                && is_writable(config('user_storage.local_root_path')),
            'serverCapacity' => $this->usage->serverCapacity(),
            'profilesWithErrors' => UserStorageProfile::where(function ($query) { $query->whereNotNull('last_error')->orWhereNotNull('encoredisk_error'); })->count(),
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
            $blocker = $this->webDiskProvisioningBlocker($encoredisk);
            $listing = $this->webDiskAccountListDiagnostic($encoredisk);
            $operations = [];
            foreach (['create', 'password', 'permissions', 'delete'] as $operation) {
                try {
                    $encoredisk->assertReady($operation === 'create', [$operation]);
                    $operations[$operation] = true;
                } catch (Throwable $exception) {
                    $operations[$operation] = false;
                }
            }
            return response()->json(array_merge(['connected' => true, 'provisioning_ready' => $blocker === null,
                'operation_mappings_ready' => $operations,
                'provisioning_blocker' => $blocker,
                'message' => 'End-user API connection verified. This does not verify Web Disk account creation or the configured desktop endpoint.'], $listing))
                ->header('Cache-Control', 'private, no-store');
        } catch (Throwable $exception) {
            return response()->json(['connected' => false, 'provisioning_ready' => false,
                'message' => 'Unable to verify the Web Disk API. Check the HTTPS endpoint, end-user API key, permissions and firewall.'], 502)
                ->header('Cache-Control', 'private, no-store');
        }
    }

    /**
     * The domain API test and account inventory are independent. Never return
     * raw API payloads, credentials or unexpected infrastructure exceptions.
     */
    private function webDiskAccountListDiagnostic(EncorediskService $remote): array
    {
        try {
            return ['account_list_ready' => true, 'account_count' => count($remote->accountInventory()),
                'account_list_error' => null];
        } catch (Throwable $exception) {
            return ['account_list_ready' => false, 'account_count' => null,
                'account_list_error' => $this->webDiskInventoryError($exception)];
        }
    }

    private function webDiskInventoryError(Throwable $exception): string
    {
        $fallback = 'Unable to verify Web Disk account listing. Check the deployed service, database connection and server logs.';
        // Only pass through known, constant adapter errors (including older
        // deployments); a raw exception might include request data or secrets.
        if (get_class($exception) !== \RuntimeException::class) {
            return $fallback;
        }
        $message = $exception->getMessage();
        if (in_array($message, [
            'Web Disk API is not configured or has not been enabled after verification.',
            'Web Disk account management is restricted to the canonical production Encore Cloud application.',
            'Web Disk account management is restricted to the canonical production Encore Cloud application. Verify APP_ENV and APP_URL.',
            'Web Disk account management is restricted to the canonical production database. Select the primary Encore Cloud database.',
            'Configure the verified Web Disk account listing fields.',
            'The local Web Disk API contract is invalid. Check storage/app/private/encoredisk-contract.json.',
            'The Web Disk service did not confirm success for "list". Verify the result before retrying.',
            'Web Disk API returned unexpected account data.',
            'Web Disk operation "list" has no verified API mapping.',
            'Web Disk list operation requires a verified account data path.',
            'Invalid Web Disk API action.',
            'Invalid or reserved Web Disk API parameter.',
            'Unknown Web Disk API parameter placeholder.',
            'Invalid Web Disk API parameter value.',
            'Verified Web Disk API mapping is missing a required account field.',
            'Invalid Web Disk API timeout.',
            'Unable to reach Web Disk API; check HTTPS, network and API key IP restrictions.',
            'Web Disk API returned invalid JSON.',
            'The Web Disk service reported an API error. Review the operation mapping on the server.',
            'Web Disk API requires an HTTPS host without a port, credentials or path.',
            'Invalid Web Disk API port.',
            'Invalid Web Disk domain.',
            'Web Disk account listing has an unexpected structure.',
            'Web Disk account metadata is missing from its listing.',
            'Web Disk account listing is missing a valid username field.',
            'Web Disk account listing is missing a valid directory field.',
            'Web Disk account listing is missing a valid permissions field.',
            'The Web Disk service returned duplicate Web Disk identities.',
        ], true) || preg_match('/\\AWeb Disk API returned HTTP [1-5][0-9]{2}\\.\\z/D', $message)) {
            return $message;
        }
        return $fallback;
    }

    /**
     * A rolling deployment can load an older service from disk or OPcache.
     * Keep the admin page available, but never enable account changes in that state.
     */
    private function webDiskServiceCompatibilityError(object $remote): ?string
    {
        foreach (['provisioningBlocker', 'isHostingAccount', 'homesMatch'] as $method) {
            if (!method_exists($remote, $method) || !is_callable([$remote, $method])) {
                return 'The Web Disk service is out of date. Deploy the latest service files and reload PHP-FPM before managing accounts.';
            }
        }
        return null;
    }

    private function webDiskProvisioningBlocker(object $remote): ?string
    {
        $compatibilityError = $this->webDiskServiceCompatibilityError($remote);
        if ($compatibilityError !== null) {
            return $compatibilityError;
        }
        try {
            return $remote->provisioningBlocker();
        } catch (Throwable $exception) {
            return 'Unable to verify Web Disk management configuration. Check server logs.';
        }
    }

    private function hostingAccountForInventory(string $account): bool
    {
        // Keep the hosting login protected even when viewing a legacy service's inventory.
        $local = explode('@', trim($account), 2)[0];
        return strcasecmp($local, (string) config('user_storage.encoredisk.username')) === 0;
    }

    private function assertCurrentWebDiskService(): void
    {
        $error = $this->webDiskServiceCompatibilityError(app(EncorediskService::class));
        if ($error !== null) {
            throw new \RuntimeException($error);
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
        $data = $request->validate([
            'quota_gb' => 'required|numeric|min:0.1|max:10240',
            'status' => 'required|in:enabled,suspended,disabled',
            'web_disk_access' => 'required|in:read_write,read_only',
        ]);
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
                $this->log('user_storage_updated', $user->id, 'Updated storage controls for ' . $user->name . '.', [
                    'quota_bytes' => $profile->quota_bytes,
                    'status' => $profile->status,
                    'web_disk_access' => $profile->web_disk_access,
                ]);
            });
        } catch (Throwable $exception) {
            return redirect()->back()->with('error', 'Unable to save storage settings. Check the storage root and PHP write permissions.');
        }
        try {
            if (UserStorageProfile::where('user_id', $user->id)->whereNotNull('encoredisk_account')->exists()) {
                $this->assertCurrentWebDiskService();
            }
            $result = app(EncorediskAccountService::class)->syncAccess($user);
        } catch (Throwable $exception) {
            return redirect()->back()->with('error', 'Storage settings saved, but Web Disk access could not be synchronized. Review the external account immediately.');
        }
        $response = redirect()->back()->with('success', 'User storage settings updated.');
        return isset($result['remote_warning']) ? $response->with('error', $result['remote_warning']) : $response;
    }

    private function webuzoInventory(EncorediskService $remote, bool $serviceCompatible): array
    {
        $profiles = UserStorageProfile::whereNotNull('encoredisk_account')
            ->with('user:id,name,email,active')->get();
        $byAccount = $profiles->keyBy(function ($profile) { return strtolower($profile->encoredisk_account); });
        $rows = [];
        $error = null;
        $verified = false;
        try {
            $accounts = $remote->accountInventory();
            $verified = true;
            foreach ($accounts as $account) {
                $profile = $byAccount->pull(strtolower($account['account']));
                $manageable = $serviceCompatible && !$this->hostingAccountForInventory($account['account'])
                    && $remote->isLinkableAccount($account['account']);
                $state = $profile ? 'linked' : 'unlinked';
                $mismatchReason = null;
                if ($profile) {
                    if (!$profile->encoredisk_fingerprint || !hash_equals($profile->encoredisk_fingerprint, $remote->fingerprint())) {
                        $state = 'mismatch';
                        $mismatchReason = 'provider';
                    } elseif (!$serviceCompatible) {
                        // Avoid reporting a false directory mismatch on a partial deployment.
                        $state = 'unverified';
                    } elseif (!$remote->homesMatch($account['homedir'], (string) $profile->encoredisk_home)) {
                        $state = 'mismatch';
                        $mismatchReason = 'directory';
                    } elseif (!$profile->user || !$profile->user->active || $profile->status !== 'enabled'
                        || $profile->encoredisk_state !== 'active' || !$profile->web_disk_enabled
                        || $profile->encoredisk_access !== $remote->accessLabel($account['permission'])) {
                        $state = 'attention';
                    }
                }
                $rows[] = ['account' => $account['account'], 'home' => $account['homedir'],
                    'access' => $remote->accessLabel($account['permission']), 'profile' => $profile,
                    'state' => $state, 'mismatch_reason' => $mismatchReason,
                    'manageable' => $manageable && !in_array($state, ['mismatch', 'unverified'], true),
                    'hosting_account' => $this->hostingAccountForInventory($account['account']), 'remote' => true];
            }
        } catch (Throwable $exception) {
            // Fail closed: an unavailable or malformed listing is not an empty server.
            $error = 'Unable to load the Web Disk account list. ' . $this->webDiskInventoryError($exception);
            $verified = false;
            $rows = [];
            $byAccount = $profiles->keyBy(function ($profile) { return strtolower($profile->encoredisk_account); });
        }
        foreach ($byAccount as $profile) {
            $rows[] = ['account' => $profile->encoredisk_account, 'home' => $profile->encoredisk_home,
                'access' => $profile->encoredisk_access, 'profile' => $profile,
                'state' => $verified ? 'missing' : 'unverified', 'manageable' => false,
                'hosting_account' => $this->hostingAccountForInventory($profile->encoredisk_account), 'remote' => false];
        }
        usort($rows, function ($a, $b) { return strcasecmp($a['account'], $b['account']); });
        $users = User::query()->where('active', true)->orderBy('name')->get(['id', 'name', 'email']);
        $eligibleProfiles = UserStorageProfile::whereIn('user_id', $users->pluck('id'))->get()->keyBy('user_id');
        $eligible = $users->filter(function ($user) use ($eligibleProfiles) {
            $profile = $eligibleProfiles->get($user->id);
            return !$profile || ($profile->status === 'enabled' && !$profile->hasManagedEncorediskAccount());
        })->values();
        return ['rows' => $rows, 'verified' => $verified, 'error' => $error, 'eligible' => $eligible,
            'remote_count' => count(array_filter($rows, function ($row) { return $row['remote']; })),
            'linked_count' => $profiles->count()];
    }

    public function linkWebuzoAccount(Request $request, EncorediskAccountService $service)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'account' => ['required', 'string', 'max:190'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'password' => EncorediskAccountService::passwordRules(),
            'access' => 'required|in:read_only,read_write',
        ]);
        $user = User::findOrFail($data['user_id']);
        try {
            $this->assertCurrentWebDiskService();
            $result = $service->linkExisting($user, $data['account'], $data['password'] ?? null, $data['access']);
            return $this->webDiskResponse($user, $result, 'web_disk_linked', 'Web Disk account linked and credentials verified.', true);
        } catch (QueryException $exception) {
            return $this->webuzoRedirect()->with('error', 'Unable to save the Web Disk account binding. Check for a duplicate link.');
        } catch (\RuntimeException $exception) {
            return $this->webuzoRedirect()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return $this->webuzoRedirect()->with('error', 'Unable to link the Web Disk account.');
        }
    }

    public function unlinkWebuzoAccount(Request $request, User $user, EncorediskAccountService $service)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate(['account' => ['required', 'string', 'max:190']]);
        try {
            $this->assertCurrentWebDiskService();
            $result = $service->unlink($user, $data['account']);
            return $this->webDiskResponse($user, $result, 'web_disk_unlinked', 'Web Disk account unlinked. The remote account and files were kept.', true);
        } catch (QueryException $exception) {
            return $this->webuzoRedirect()->with('error', 'Unable to save the Web Disk unlink operation.');
        } catch (\RuntimeException $exception) {
            return $this->webuzoRedirect()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return $this->webuzoRedirect()->with('error', 'Unable to unlink the Web Disk account.');
        }
    }

    private function webuzoRedirect()
    {
        return redirect(route('user-storage.admin.index', ['tab' => 'webuzo']) . '#webuzo')
            ->header('Cache-Control', 'private, no-store');
    }

    public function provisionWebDisk(Request $request, User $user, EncorediskAccountService $service)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]+\z/D'],
            'password' => EncorediskAccountService::passwordRules(),
            'access' => 'required|in:read_write,read_only',
        ]);
        try {
            $this->assertCurrentWebDiskService();
            $result = $service->provision($user, $data['username'], $data['password'] ?? null, $data['access']);
            return $this->webDiskResponse($user, $result, 'web_disk_provisioned', 'Web Disk account created and verified.');
        } catch (QueryException $exception) {
            return redirect()->back()->with('error', 'Unable to create Web Disk. Check the database migration and username uniqueness.');
        } catch (\RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return redirect()->back()->with('error', 'Unable to create Web Disk. Check Web Disk configuration and storage permissions.');
        }
    }

    public function resetWebDiskPassword(Request $request, User $user, EncorediskAccountService $service)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate(['password' => EncorediskAccountService::passwordRules(), 'account' => ['nullable', 'string', 'max:190']]);
        try {
            $this->assertCurrentWebDiskService();
            $result = $service->reset($user, $data['password'] ?? null, $data['account'] ?? null);
            return $this->webDiskResponse($user, $result, 'web_disk_password_reset', 'Web Disk password reset and verified.', !empty($data['account']));
        } catch (QueryException $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', 'Unable to reset Web Disk password.');
        } catch (\RuntimeException $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', 'Unable to reset Web Disk password.');
        }
    }

    public function revokeWebDisk(Request $request, User $user, EncorediskAccountService $service)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate(['account' => ['nullable', 'string', 'max:190']]);
        try {
            $this->assertCurrentWebDiskService();
            $result = $service->revoke($user, $data['account'] ?? null);
            return $this->webDiskResponse($user, $result, 'web_disk_revoked', 'Web Disk access revoked. Website access and stored files were kept.', !empty($data['account']));
        } catch (QueryException $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', 'Unable to revoke Web Disk access.');
        } catch (\RuntimeException $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return (!empty($data['account']) ? $this->webuzoRedirect() : redirect()->back())->with('error', 'Unable to revoke Web Disk access.');
        }
    }

    private function webDiskResponse(User $user, array $result, string $action, string $success, bool $webuzoTab = false)
    {
        $profile = $result['profile'];
        $warning = $result['remote_warning'] ?? null;
        try {
            $this->log($warning ? 'web_disk_failed' : $action, $user->id, $warning ?: $success, [
                'username' => $profile->web_disk_username,
                'encoredisk_state' => $profile->encoredisk_state,
            ]);
        } catch (Throwable $exception) { /* Preserve the operation outcome and issued credentials. */ }
        $response = $webuzoTab ? $this->webuzoRedirect() : redirect()->back()->header('Cache-Control', 'private, no-store');
        if ($warning) {
            return $response->with('error', $warning);
        }
        $response->with('success', $success);
        if (!empty($result['remote_ready']) && isset($result['password'])) {
            $credentials = [
                'username' => $profile->encoredisk_account,
                'password' => $result['password'],
                'url' => app(EncorediskService::class)->connectionUrl(),
                'access' => $profile->encoredisk_access,
            ];
            $response->with('encoredisk_credentials', Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)));
        }
        return $response;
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
