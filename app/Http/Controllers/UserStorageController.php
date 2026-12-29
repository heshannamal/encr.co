<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageShare;
use App\Models\UserStorageUpload;
use App\Models\UserStorageVersion;
use App\Models\UserStorageSetting;
use App\Services\EncoreMediaService;
use App\Services\UserDriveService;
use App\Services\StorageShareService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class UserStorageController extends Controller
{
    private $drive;
    private $encoreMedia;

    public function __construct(UserDriveService $drive, EncoreMediaService $encoreMedia)
    {
        $this->drive = $drive;
        $this->encoreMedia = $encoreMedia;
    }

    public function index(Request $request, $section = 'my-drive')
    {
        $this->authorizeStorage();
        $sections = ['my-drive', 'shared', 'recent', 'starred', 'trash'];
        abort_unless(in_array($section, $sections, true), 404);

        $user = auth()->user();
        $storageError = $this->drive->ensurePersonalFolderOnAccess($user);
        $profile = $this->drive->profile($user);
        $settings = UserStorageSetting::first();
        $folder = null;
        $breadcrumbs = collect();
        $sharesByItem = collect();
        $encoreMediaAvailable = $section === 'my-drive'
            && $this->encoreMedia->isAvailableTo($user);

        if ($section === 'my-drive') {
            if ($request->filled('folder')) {
                $folder = UserStorageItem::where('owner_id', $user->id)
                    ->whereNull('trashed_at')
                    ->where('is_directory', true)
                    ->findOrFail($request->folder);
            }

            if ($storageError !== null) {
                $items = collect();
            } elseif (!$request->filled('search')) {
                try {
                    $items = $this->drive->syncDirectory($user, $folder);
                } catch (RuntimeException $exception) {
                    $items = collect();
                    $storageError = $exception->getMessage();
                }
            } else {
                $items = UserStorageItem::where('owner_id', $user->id)
                    ->whereNull('trashed_at')
                    ->get();
            }

            $breadcrumbs = $this->breadcrumbs($folder);
        } elseif ($section === 'shared') {
            if ($request->filled('folder')) {
                $folder = UserStorageItem::with('parent')
                    ->whereNull('trashed_at')
                    ->where('is_directory', true)
                    ->findOrFail($request->folder);
                abort_unless($this->drive->canView($user, $folder), 403);

                $owner = $this->drive->ownerFor($folder);
                $items = $this->drive->syncDirectory($owner, $folder)
                    ->filter(function ($item) use ($user) {
                        return $this->drive->canView($user, $item);
                    })
                    ->values();
                // A recipient may have access to a nested folder but not its private ancestors.
                $breadcrumbs = $this->breadcrumbs($folder)->filter(function ($crumb) use ($user) {
                    return $this->drive->canView($user, $crumb);
                })->values();
            } else {
                $shares = $this->drive->sharedEntries($user, $request->input('people', 'all'));

                $items = $shares->pluck('item')->filter()->unique('id')->values();
                $sharesByItem = $shares->groupBy('item_id');
            }
        } elseif ($section === 'recent') {
            $items = UserStorageItem::where('owner_id', $user->id)
                ->whereNull('trashed_at')
                ->orderByRaw('COALESCE(last_opened_at, updated_at) DESC')
                ->limit(100)
                ->get();
        } elseif ($section === 'starred') {
            $items = UserStorageItem::where('owner_id', $user->id)
                ->whereNull('trashed_at')
                ->where('is_starred', true)
                ->orderBy('name')
                ->get();
        } else {
            $items = UserStorageItem::where('owner_id', $user->id)
                ->whereNotNull('trashed_at')
                ->with('parent')
                ->orderBy('trashed_at', 'desc')
                ->get()
                ->filter(function ($item) {
                    return !$item->parent || !$item->parent->trashed_at;
                })
                ->values();
        }

        // The shared landing query already applies direction. Inside a shared
        // folder, inherited access applies to children even without direct shares.
        $items = $this->filterAndSort($items, $request, $section !== 'shared');
        $folders = $items->where('is_directory', true)->values();
        $files = $items->where('is_directory', false)->values();
        $downloadableItemIds = $items->filter(function ($item) use ($user) { return $this->drive->canDownload($user, $item); })->pluck('id');
        $ownedItemIds = $items->where('owner_id', $user->id)->pluck('id');

        if ($ownedItemIds->isNotEmpty()) {
            $ownerShares = UserStorageShare::with('recipient')
                ->where('owner_id', $user->id)
                ->whereIn('item_id', $ownedItemIds)
                ->available()
                ->get()
                ->groupBy('item_id');

            foreach ($ownerShares as $itemId => $itemShares) {
                $sharesByItem->put($itemId, $itemShares);
            }
        }

        $allFolders = UserStorageItem::where('owner_id', $user->id)
            ->whereNull('trashed_at')
            ->where('is_directory', true)
            ->orderBy('name')
            ->get();

        $shareUsers = User::where('id', '<>', $user->id)->where('active', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $activePage = [
            'my-drive' => 'user_storage',
            'shared' => 'user_storage_shared',
            'recent' => 'user_storage_recent',
            'starred' => 'user_storage_starred',
            'trash' => 'user_storage_trash',
        ][$section];

        $usagePercent = $profile->quota_bytes > 0
            ? min(100, round(($profile->used_bytes / $profile->quota_bytes) * 100, 1))
            : 0;

        $pendingUploads = $section === 'my-drive'
            ? UserStorageUpload::where('user_id', $user->id)->where('status', 'pending')
                ->where('expires_at', '>', \Illuminate\Support\Facades\DB::raw('CURRENT_TIMESTAMP'))
                ->orderByDesc('updated_at')->get()
            : collect();

        return view('pages.user_storage.index', compact(
            'pendingUploads',
            'section',
            'activePage',
            'profile',
            'settings',
            'folder',
            'breadcrumbs',
            'folders',
            'files',
            'allFolders',
            'shareUsers',
            'downloadableItemIds',
            'sharesByItem',
            'usagePercent',
            'storageError',
            'encoreMediaAvailable'
        ));
    }

    public function fileManagement(Request $request)
    {
        $this->authorizeStorage();

        $user = auth()->user();
        $storageError = $this->drive->ensurePersonalFolderOnAccess($user);
        $profile = $this->drive->profile($user);
        $mode = in_array($request->input('mode'), ['large', 'duplicates', 'stale'], true)
            ? $request->input('mode')
            : 'large';

        $baseQuery = UserStorageItem::where('owner_id', $user->id)
            ->whereNull('trashed_at')
            ->where('is_directory', false);

        $stats = (clone $baseQuery)
            ->selectRaw("COUNT(*) AS file_count")
            ->selectRaw("COALESCE(SUM(size), 0) AS total_bytes")
            ->selectRaw("COALESCE(SUM(CASE WHEN mime_type LIKE 'image/%' THEN size ELSE 0 END), 0) AS image_bytes")
            ->selectRaw("COALESCE(SUM(CASE WHEN mime_type LIKE 'video/%' THEN size ELSE 0 END), 0) AS video_bytes")
            ->selectRaw("COALESCE(SUM(CASE WHEN mime_type LIKE 'text/%' OR extension IN ('pdf','doc','docx','xls','xlsx','ppt','pptx','csv') THEN size ELSE 0 END), 0) AS document_bytes")
            ->selectRaw("COALESCE(SUM(CASE WHEN extension IN ('zip','rar','7z','tar','gz') THEN size ELSE 0 END), 0) AS archive_bytes")
            ->first();

        $trashBytes = (int) UserStorageItem::where('owner_id', $user->id)
            ->whereNotNull('trashed_at')
            ->where('is_directory', false)
            ->sum('size');

        $staleBefore = now()->subDays(180);
        $staleQuery = function ($query) use ($staleBefore) {
            $query->where(function ($dateQuery) use ($staleBefore) {
                $dateQuery->where('last_opened_at', '<=', $staleBefore)
                    ->orWhere(function ($neverOpened) use ($staleBefore) {
                        $neverOpened->whereNull('last_opened_at')
                            ->where('updated_at', '<=', $staleBefore);
                    });
            });
        };

        $staleBytes = (int) (clone $baseQuery)->where($staleQuery)->sum('size');
        $staleCount = (int) (clone $baseQuery)->where($staleQuery)->count();

        $duplicateGroups = (clone $baseQuery)
            ->whereNotNull('checksum')
            ->where('checksum', '<>', '')
            ->selectRaw('checksum, COUNT(*) AS copies, MIN(size) AS item_size')
            ->groupBy('checksum')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $duplicateFileCount = (int) $duplicateGroups->sum('copies');
        $duplicateBytes = (int) $duplicateGroups->sum(function ($group) {
            return max(0, ((int) $group->copies - 1) * (int) $group->item_size);
        });

        $query = (clone $baseQuery)->withCount([
            'shares as active_shares_count' => function ($shareQuery) {
                $shareQuery->where('active', true)
                    ->where(function ($expiryQuery) {
                        $expiryQuery->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            },
        ]);

        if ($mode === 'duplicates') {
            $checksums = $duplicateGroups->pluck('checksum')->filter()->values()->all();
            $checksums ? $query->whereIn('checksum', $checksums) : $query->whereRaw('1 = 0');
        } elseif ($mode === 'stale') {
            $query->where($staleQuery);
        }

        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $sizeOptions = [
            '0' => 0,
            '104857600' => 100 * 1024 * 1024,
            '524288000' => 500 * 1024 * 1024,
            '1073741824' => 1024 * 1024 * 1024,
        ];
        $selectedSize = (string) $request->input('min_size', '0');
        $minimumSize = isset($sizeOptions[$selectedSize]) ? $sizeOptions[$selectedSize] : 0;
        if ($minimumSize > 0) {
            $query->where('size', '>', $minimumSize);
        }

        $type = (string) $request->input('type', 'all');
        if ($type === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($type === 'video') {
            $query->where('mime_type', 'like', 'video/%');
        } elseif ($type === 'document') {
            $query->where(function ($typeQuery) {
                $typeQuery->where('mime_type', 'like', 'text/%')
                    ->orWhereIn('extension', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv']);
            });
        } elseif ($type === 'archive') {
            $query->whereIn('extension', ['zip', 'rar', '7z', 'tar', 'gz']);
        }

        $age = (int) $request->input('age', 0);
        if (in_array($age, [30, 90, 180, 365], true)) {
            $query->where('updated_at', '<=', now()->subDays($age));
        }

        $sortColumns = ['name' => 'name', 'modified' => 'updated_at', 'size' => 'size'];
        $sort = isset($sortColumns[$request->input('sort')]) ? $request->input('sort') : 'size';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $files = $query->orderBy($sortColumns[$sort], $direction)
            ->paginate(50)
            ->appends($request->query());

        $knownBytes = (int) $stats->image_bytes
            + (int) $stats->video_bytes
            + (int) $stats->document_bytes
            + (int) $stats->archive_bytes;

        $categoryTotals = [
            'images' => (int) $stats->image_bytes,
            'videos' => (int) $stats->video_bytes,
            'documents' => (int) $stats->document_bytes,
            'archives' => (int) $stats->archive_bytes,
            'other' => max(0, (int) $profile->used_bytes - $knownBytes),
        ];

        $usagePercent = $profile->quota_bytes > 0
            ? min(100, round(($profile->used_bytes / $profile->quota_bytes) * 100, 1))
            : 0;

        return view('pages.user_storage.file_management', compact(
            'profile',
            'files',
            'mode',
            'sort',
            'direction',
            'selectedSize',
            'type',
            'age',
            'stats',
            'categoryTotals',
            'usagePercent',
            'trashBytes',
            'staleBytes',
            'staleCount',
            'duplicateBytes',
            'duplicateFileCount',
            'storageError'
        ));
    }

    public function bulkTrash(Request $request)
    {
        $this->authorizeStorage();

        $data = $request->validate([
            'item_ids' => 'required|array|min:1|max:100',
            'item_ids.*' => 'required|integer|distinct',
        ]);

        $items = UserStorageItem::where('owner_id', auth()->id())
            ->whereNull('trashed_at')
            ->where('is_directory', false)
            ->whereIn('id', $data['item_ids'])
            ->get();

        if ($items->isEmpty()) {
            return redirect()->back()->with('error', 'No available files were selected.');
        }

        $moved = 0;
        $failed = [];

        foreach ($items as $item) {
            try {
                $this->drive->trash(auth()->user(), $item);
                $moved++;
            } catch (Throwable $exception) {
                $failed[] = $item->name;
            }
        }

        $response = redirect()->back();
        if ($moved > 0) {
            $response->with('success', $moved . ' file(s) moved to Trash.');
        }
        if ($failed) {
            $response->with('error', 'Some files could not be moved: ' . implode(', ', array_slice($failed, 0, 5)));
        }

        return $response;
    }

    public function createFolder(Request $request)
    {
        $this->authorizeStorage();
        $data = $request->validate([
            'name' => 'required|string|max:240',
            'parent_id' => 'nullable|integer',
        ]);

        return $this->redirectAction($request, function () use ($data) {
            $parent = !empty($data['parent_id']) ? UserStorageItem::findOrFail($data['parent_id']) : null;
            $this->drive->createFolder(auth()->user(), $data['name'], $parent);
        }, 'Folder created.');
    }

    public function rename(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();
        $data = $request->validate(['name' => 'required|string|max:240']);

        return $this->redirectAction($request, function () use ($item, $data) {
            $this->drive->rename(auth()->user(), $item, $data['name']);
        }, 'Item renamed.');
    }

    public function move(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();
        $data = $request->validate(['destination_id' => 'nullable|integer']);

        return $this->redirectAction($request, function () use ($item, $data) {
            $destination = !empty($data['destination_id'])
                ? UserStorageItem::findOrFail($data['destination_id'])
                : null;
            $this->drive->move(auth()->user(), $item, $destination);
        }, 'Item moved.');
    }

    public function copy(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();
        $data = $request->validate(['destination_id' => 'nullable|integer']);

        return $this->redirectAction($request, function () use ($item, $data) {
            $destination = !empty($data['destination_id'])
                ? UserStorageItem::findOrFail($data['destination_id'])
                : null;
            $this->drive->copy(auth()->user(), $item, $destination);
        }, 'Item copied.');
    }

    public function toggleStar(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();

        return $this->redirectAction($request, function () use ($item) {
            $this->drive->toggleStar(auth()->user(), $item);
        }, $item->is_starred ? 'Removed from Starred.' : 'Added to Starred.');
    }

    public function trash(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();

        return $this->redirectAction($request, function () use ($item) {
            $this->drive->trash(auth()->user(), $item);
        }, 'Item moved to Trash.');
    }

    public function restore(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();

        return $this->redirectAction($request, function () use ($item) {
            $this->drive->restore(auth()->user(), $item);
        }, 'Item restored.');
    }

    public function destroy(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();

        return $this->redirectAction($request, function () use ($item) {
            $this->drive->deletePermanently(auth()->user(), $item);
        }, 'Item permanently deleted.');
    }

    public function emptyTrash(Request $request)
    {
        $this->authorizeStorage();

        return $this->redirectAction($request, function () {
            $this->drive->emptyTrash(auth()->user());
        }, 'Trash emptied.');
    }

    public function download(UserStorageItem $item)
    {
        $this->authorizeStorage();
        $user = auth()->user();
        abort_unless($this->drive->canView($user, $item) && $this->drive->canDownload($user, $item), 403);
        abort_if($item->trashed_at, 404);

        $owner = $this->drive->ownerFor($item);
        $item->update(['last_opened_at' => now()]);
        $this->drive->activity($user, $item, 'downloaded');

        $response = $this->downloadResponse($item, $owner);
        $this->drive->recordSharedAccess($user, $item, 'downloaded');
        return $response;
    }

    public function preview(UserStorageItem $item)
    {
        $this->authorizeStorage();
        $user = auth()->user();
        abort_unless($this->drive->canView($user, $item), 403);
        abort_if($item->is_directory || $item->trashed_at, 404);

        $owner = $this->drive->ownerFor($item);
        $path = $this->drive->absolutePath($owner, $item->relative_path);
        abort_unless(is_file($path), 404);

        $actualMime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $previewable = $this->isPreviewable($actualMime);
        if (!$previewable) {
            abort_unless($this->drive->canDownload($user, $item), 403);
            return redirect()->route('user-storage.download', $item);
        }

        $item->update(['last_opened_at' => now()]);
        $this->drive->activity($user, $item, 'previewed');
        $this->drive->recordSharedAccess($user, $item, 'previewed');

        return response()->file($path, [
            'Content-Type' => $actualMime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $item->name) . '"',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self' data:; media-src 'self'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function share(Request $request, UserStorageItem $item, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        $user = auth()->user();
        abort_unless((int) $item->owner_id === (int) $user->id && StorageShareService::activeItem($item), 403);
        $settings = $sharing->settings();
        $data = $request->validate([
            'share_type' => 'required|in:internal,email,public',
            'user_ids' => 'nullable|array|max:30',
            'user_ids.*' => 'integer|distinct',
            'user_id' => 'nullable|integer',
            'recipient_emails' => 'nullable|string|max:8000',
            'permission' => 'required|in:view,preview',
            'password' => 'nullable|string|min:6|max:72',
            'expires_days' => 'nullable|integer|min:1|max:' . max(1, min(3650, $settings->max_share_expiry_days)),
        ]);
        $type = $data['share_type'];
        if (($type === 'internal' && !$settings->allow_internal_sharing)
            || ($type === 'email' && !$settings->allow_external_sharing)
            || ($type === 'public' && !$settings->allow_public_links)) {
            return back()->with('error', 'This sharing method is disabled by the storage administrator.');
        }
        if ($type === 'public' && $settings->require_public_share_password && empty($data['password'])) {
            return back()->with('error', 'The administrator requires a password for public links.');
        }
        if (!empty($data['password']) && strlen($data['password']) > 72) {
            return back()->with('error', 'Share passwords must be at most 72 bytes.');
        }
        try {
            if ($type !== 'internal') $sharing->assertPortalDatabase();
            $recipients = [];
            if ($type === 'internal') {
                $ids = $data['user_ids'] ?? (isset($data['user_id']) ? [$data['user_id']] : []);
                if (!$ids) throw new RuntimeException('Select at least one system user.');
                $users = User::whereIn('id', $ids)->where('id', '<>', $user->id)->where('active', 1)->get();
                if ($users->count() !== count($ids)) throw new RuntimeException('One or more system users are unavailable.');
                foreach ($users as $recipient) $recipients[] = ['shared_with_user_id' => $recipient->id];
            } elseif ($type === 'email') {
                $emails = array_values(array_unique(array_filter(array_map(function ($email) {
                    return strtolower(trim($email));
                }, preg_split('/[\s,;]+/', $data['recipient_emails'] ?? '')))));
                if (count($emails) < 1 || count($emails) > 30) throw new RuntimeException('Enter between 1 and 30 email addresses.');
                foreach ($emails as $email) {
                    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException('One or more email addresses are invalid.');
                    }
                    $recipients[] = ['recipient_email' => $email];
                }
            } else {
                $recipients[] = [];
            }

            $expires = !empty($data['expires_days']) ? now()->addDays($data['expires_days']) : null;
            // A finite administrator maximum also caps indefinite grants.
            if (!$expires && $settings->max_share_expiry_days < 3650) {
                $expires = now()->addDays($settings->max_share_expiry_days);
            }
            $hash = $type !== 'internal' && !empty($data['password']) ? Hash::make($data['password']) : null;
            $created = DB::transaction(function () use ($item, $user, $type, $data, $recipients, $expires, $hash, $sharing) {
                $locked = UserStorageItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
                if (!StorageShareService::activeItem($locked) || (int) $locked->owner_id !== (int) $user->id) {
                    throw new RuntimeException('This item is no longer available.');
                }
                $result = [];
                foreach ($recipients as $recipient) {
                    $query = UserStorageShare::where('item_id', $item->id)->where('owner_id', $user->id)->where('share_type', $type);
                    $share = $type === 'public' ? new UserStorageShare() : $query->where($recipient)->lockForUpdate()->first();
                    if (!$share) $share = new UserStorageShare();
                    $share->fill([
                        'item_id' => $item->id, 'owner_id' => $user->id, 'share_type' => $type,
                        'shared_with_user_id' => $recipient['shared_with_user_id'] ?? null,
                        'recipient_email' => $recipient['recipient_email'] ?? null,
                        'public_token' => $type === 'internal' ? null : bin2hex(random_bytes(32)),
                        'permission' => 'view', 'allow_download' => $data['permission'] === 'view',
                        'password_hash' => $hash, 'expires_at' => $expires, 'active' => true,
                        'access_version' => ($share->access_version ?? 0) + 1,
                        'email_verified_at' => null, 'invitation_sent_at' => null,
                    ]);
                    $share->save();
                    $sharing->log($share, 'share_created');
                    $result[] = $share;
                }
                return $result;
            });
            $failed = 0;
            foreach ($created as $share) {
                if ($type === 'internal') {
                    try {
                        $notification = new \App\Models\Notification();
                        $notification->user_id = $share->shared_with_user_id;
                        $notification->notification_title = 'Encore Cloud — New shared item';
                        $notification->modal_title = 'New shared item';
                        $notification->notification_message = 'An item was shared with you. Open Storage → Shared → Shared with me.';
                        $notification->is_read = 0;
                        $notification->active = 1;
                        $notification->new_notification = 1;
                        $notification->save();
                    } catch (Throwable $exception) {
                        $sharing->log($share, 'notification_failed');
                    }
                }
                if ($type === 'email' || ($type === 'internal' && $request->boolean('send_invitation'))) {
                    if (!$sharing->invitation($share)) $failed++;
                }
            }
            $this->drive->activity($user, $item, 'shared', ['type' => $type, 'recipients' => count($created)]);
            $redirect = back()->with('success', 'Sharing access saved for ' . count($created) . ' recipient(s) or link(s).');
            if ($failed) $redirect->with('error', $failed . ' invitation(s) could not be sent. Use Manage access to resend.');
            if ($type === 'public' || count($created) === 1 && $type === 'email') {
                $redirect->with('storage_share_url', $sharing->url($created[0]));
            }
            return $redirect;
        } catch (\Illuminate\Database\QueryException $exception) {
            return back()->with('error', 'Unable to save sharing access. Check the storage migrations.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            return back()->with('error', 'Unable to complete the sharing request.');
        }
    }

    public function manageShares(UserStorageItem $item, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        abort_unless((int) $item->owner_id === (int) auth()->id(), 403);
        $shares = UserStorageShare::with('recipient')->where('item_id', $item->id)
            ->where('owner_id', auth()->id())->latest('updated_at')->get();
        return response()->json($shares->map(function ($share) use ($sharing) {
            return [
                'id' => $share->id, 'type' => $share->share_type,
                'recipient' => $share->recipient_email ?: (optional($share->recipient)->name ?: 'Anyone with the link'),
                'allow_download' => $share->allow_download, 'password_protected' => (bool) $share->password_hash,
                'state' => !$share->active ? 'Revoked' : ($share->isAvailable() ? 'Active' : 'Expired'),
                'expires_at' => optional($share->expires_at)->format('Y-m-d'),
                'downloads' => $share->download_count, 'last_access' => optional($share->last_accessed_at)->format('Y-m-d H:i'),
                'verified_at' => optional($share->email_verified_at)->format('Y-m-d H:i'),
                'invitation_sent' => optional($share->invitation_sent_at)->format('Y-m-d H:i'),
                'url' => $share->isAvailable() && $share->share_type !== 'internal' ? $sharing->url($share) : null,
                'update_url' => route('user-storage.shares.update', $share),
                'revoke_url' => route('user-storage.shares.revoke', $share),
                'remove_url' => route('user-storage.shares.remove', $share),
                'resend_url' => route('user-storage.shares.resend', $share),
            ];
        }))->header('Cache-Control', 'private, no-store');
    }

    public function updateShare(Request $request, UserStorageShare $share, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        abort_unless((int) $share->owner_id === (int) auth()->id() && $share->active, 403);
        $settings = $sharing->settings();
        $data = $request->validate([
            'permission' => 'required|in:view,preview',
            'expires_days' => 'nullable|integer|min:1|max:' . max(1, min(3650, $settings->max_share_expiry_days)),
        ]);
        DB::transaction(function () use ($share, $data, $settings, $sharing) {
            $fresh = UserStorageShare::whereKey($share->id)->lockForUpdate()->firstOrFail();
            abort_unless($fresh->active && (int) $fresh->owner_id === (int) auth()->id(), 403);
            $expires = !empty($data['expires_days']) ? now()->addDays($data['expires_days'])
                : ($settings->max_share_expiry_days < 3650 ? now()->addDays($settings->max_share_expiry_days) : null);
            $fresh->update(['allow_download' => $data['permission'] === 'view', 'expires_at' => $expires,
                'access_version' => $fresh->access_version + 1]);
            $sharing->log($fresh, 'share_updated');
        });
        return response()->json(['success' => true]);
    }

    public function resendShare(UserStorageShare $share, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        abort_unless((int) $share->owner_id === (int) auth()->id() && $share->isAvailable()
            && in_array($share->share_type, ['email', 'internal'], true), 403);
        $key = 'storage-share-resend:' . $share->id;
        abort_if(RateLimiter::tooManyAttempts($key, 1), 429);
        RateLimiter::hit($key, 60);
        $sent = $sharing->invitation($share);
        return response()->json(['success' => $sent], $sent ? 200 : 503);
    }

    public function revokeShare(Request $request, UserStorageShare $share, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        abort_unless((int) $share->owner_id === (int) auth()->id(), 403);
        DB::transaction(function () use ($share, $sharing) {
            $fresh = UserStorageShare::whereKey($share->id)->lockForUpdate()->firstOrFail();
            $fresh->update(['active' => false, 'access_version' => $fresh->access_version + 1]);
            $sharing->log($fresh, 'share_revoked');
        });
        return $request->expectsJson() ? response()->json(['success' => true])
            : back()->with('success', 'Share access revoked.');
    }

    public function removeShare(Request $request, UserStorageShare $share, StorageShareService $sharing)
    {
        $this->authorizeStorage();
        abort_unless((int) $share->owner_id === (int) auth()->id(), 403);

        DB::transaction(function () use ($share, $sharing) {
            $fresh = UserStorageShare::whereKey($share->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $fresh->owner_id === (int) auth()->id(), 403);

            // Delete only the grant and its verification challenges, never the item.
            // The independent access log retains the history of the removed share.
            $sharing->log($fresh, 'share_removed');
            DB::table('user_storage_share_verifications')->where('share_id', $fresh->id)->delete();
            $fresh->delete();
        });

        return $request->expectsJson() ? response()->json(['success' => true])
            : back()->with('success', 'Share access removed.');
    }

    public function versions(UserStorageItem $item)
    {
        $this->authorizeStorage();
        abort_unless($this->drive->canView(auth()->user(), $item), 403);

        return response()->json([
            'item' => ['id' => $item->id, 'name' => $item->name],
            'versions' => $item->versions->map(function ($version) use ($item) {
                return [
                    'id' => $version->id,
                    'version' => $version->version_number,
                    'size' => $version->size,
                    'created_at' => optional($version->created_at)->format('m/d/Y h:i A'),
                    'restore_url' => route('user-storage.versions.restore', [$item, $version]),
                ];
            })->values(),
        ]);
    }

    public function restoreVersion(Request $request, UserStorageItem $item, UserStorageVersion $version)
    {
        $this->authorizeStorage();
        abort_unless((int) $version->item_id === (int) $item->id, 404);

        return $this->redirectAction($request, function () use ($version) {
            $this->drive->restoreVersion(auth()->user(), $version);
        }, 'File version restored.');
    }

    public function startUpload(Request $request)
    {
        $this->authorizeStorage();
        $data = $request->validate([
            'name' => 'required|string|max:240',
            'size' => 'required|integer|min:1',
            'checksum' => 'nullable|string|size:64',
            'parent_id' => 'nullable|integer',
            'replace_item_id' => 'nullable|integer',
            'relative_directory' => 'nullable|string|max:1000',
        ]);

        try {
            $upload = $this->drive->startUpload(auth()->user(), $data);

            return response()->json([
                'success' => true,
                'upload_id' => $upload->id,
                'chunk_size' => $upload->chunk_size,
                'total_chunks' => $upload->total_chunks,
            ]);
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function uploadStatus(Request $request, UserStorageUpload $upload)
    {
        $this->authorizeStorage();
        abort_unless((int) $upload->user_id === (int) auth()->id(), 403);
        try {
            return response()->json($this->drive->uploadStatus(auth()->user(), $upload, $request->boolean('verify')))
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function uploadChunk(Request $request, UserStorageUpload $upload)
    {
        $this->authorizeStorage();
        $request->validate([
            'index' => 'required|integer|min:0',
            'chunk' => 'required|file|max:6144',
        ]);

        try {
            $upload = $this->drive->storeChunk(auth()->user(), $upload, $request->index, $request->file('chunk'));

            return response()->json([
                'success' => true,
                'uploaded_chunks' => $upload->uploaded_chunks,
                'total_chunks' => $upload->total_chunks,
            ]);
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function completeUpload(UserStorageUpload $upload)
    {
        $this->authorizeStorage();

        try {
            $item = $this->drive->completeUpload(auth()->user(), $upload);

            return response()->json([
                'success' => true,
                'message' => 'Upload completed.',
                'item_id' => $item->id,
            ]);
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    private function downloadResponse(UserStorageItem $item, User $owner)
    {
        $path = $this->drive->absolutePath($owner, $item->relative_path);

        if (!$item->is_directory) {
            abort_unless(is_file($path), 404);
            return response()->download($path, $item->name);
        }

        abort_unless(is_dir($path), 404);
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The server ZIP extension is required to download folders.');
        }

        $archiveName = pathinfo($item->name, PATHINFO_FILENAME) . '.zip';
        $archivePath = $this->drive->absolutePath(
            $owner,
            '.uploads/download-' . Str::uuid() . '.zip'
        );
        $zip = new ZipArchive();
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the folder download.');
        }

        $this->addDirectoryToZip($zip, $path, '');
        $zip->close();

        return response()->download($archivePath, $archiveName)->deleteFileAfterSend(true);
    }

    private function addDirectoryToZip(ZipArchive $zip, $directory, $inside)
    {
        foreach (scandir($directory) as $name) {
            if (!StorageShareService::safeRelative($name)) {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $name;
            if (is_link($path)) {
                continue;
            }

            $archivePath = ltrim($inside . '/' . $name, '/');
            if (is_dir($path)) {
                $zip->addEmptyDir($archivePath);
                $this->addDirectoryToZip($zip, $path, $archivePath);
            } else {
                $zip->addFile($path, $archivePath);
            }
        }
    }

    private function filterAndSort($items, Request $request, $filterPeople = true)
    {
        $search = strtolower(trim((string) $request->input('search')));
        $type = $request->input('type', 'all');

        if ($search !== '') {
            $items = $items->filter(function ($item) use ($search) {
                return strpos(strtolower($item->name), $search) !== false;
            });
        }

        if ($type !== 'all') {
            $items = $items->filter(function ($item) use ($type) {
                if ($type === 'folder') {
                    return $item->is_directory;
                }

                $mime = strtolower((string) $item->mime_type);
                if (in_array($type, ['image', 'video', 'audio'], true)) {
                    return strpos($mime, $type . '/') === 0;
                }
                if ($type === 'document') {
                    return strpos($mime, 'text/') === 0
                        || in_array($item->extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv'], true);
                }
                if ($type === 'archive') {
                    return in_array($item->extension, ['zip', 'rar', '7z', 'tar', 'gz'], true);
                }

                return true;
            });
        }

        $people = $filterPeople ? $request->input('people', 'all') : 'all';
        if ($people === 'owned-by-me') {
            $items = $items->filter(function ($item) {
                return (int) $item->owner_id === (int) auth()->id();
            });
        } elseif ($people === 'shared-with-me') {
            $items = $items->filter(function ($item) {
                return (int) $item->owner_id !== (int) auth()->id();
            });
        } elseif ($people === 'shared-by-me') {
            $sharedItemIds = UserStorageShare::where('owner_id', auth()->id())
                ->available()
                ->pluck('item_id')
                ->all();

            $items = $items->filter(function ($item) use ($sharedItemIds) {
                return in_array((int) $item->id, array_map('intval', $sharedItemIds), true);
            });
        }

        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc') === 'desc' ? 'desc' : 'asc';

        $items = $items->sort(function ($a, $b) use ($sort, $direction) {
            if ($sort === 'size') {
                $comparison = $a->size <=> $b->size;
            } elseif ($sort === 'modified') {
                $comparison = strcmp((string) $a->updated_at, (string) $b->updated_at);
            } else {
                $comparison = strcasecmp($a->name, $b->name);
            }

            return $direction === 'desc' ? -$comparison : $comparison;
        });

        return $items->values();
    }

    private function breadcrumbs(UserStorageItem $folder = null)
    {
        $breadcrumbs = collect();

        while ($folder) {
            $breadcrumbs->prepend($folder);
            $folder = $folder->parent;
        }

        return $breadcrumbs;
    }

    private function isPreviewable($mime)
    {
        $mime = strtolower((string) $mime);

        $safeImages = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        $safeText = ['text/plain', 'text/csv'];

        return in_array($mime, $safeImages, true)
            || in_array($mime, $safeText, true)
            || strpos($mime, 'audio/') === 0
            || strpos($mime, 'video/') === 0
            || $mime === 'application/pdf';
    }

    private function authorizeStorage()
    {
        $user = auth()->user();

        abort_unless($user && $user->active && ((int) $user->id === 1 || $user->can('view file storage')), 403);

        $profile = UserStorageProfile::where('user_id', $user->id)->first();

        abort_if(
            $profile && $profile->status !== 'enabled',
            403,
            'Your Encore Cloud storage access is disabled.'
        );
    }

    private function redirectAction(Request $request, $callback, $successMessage)
    {
        try {
            $callback();

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $successMessage]);
            }

            return redirect()->back()->with('success', $successMessage);
        } catch (Throwable $exception) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->with('error', $exception->getMessage())->withInput();
        }
    }
}
