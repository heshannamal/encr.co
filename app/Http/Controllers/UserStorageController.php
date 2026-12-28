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
                $breadcrumbs = $this->breadcrumbs($folder);
            } else {
                $shares = UserStorageShare::with(['item.owner'])
                    ->where('shared_with_user_id', $user->id)
                    ->where('active', true)
                    ->where(function ($query) {
                        $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->orderBy('updated_at', 'desc')
                    ->get()
                    ->filter(function ($share) {
                        return $share->item && !$share->item->trashed_at;
                    });

                $items = $shares->pluck('item')->unique('id')->values();
                $sharesByItem = $shares->keyBy('item_id');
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

        $items = $this->filterAndSort($items, $request);
        $folders = $items->where('is_directory', true)->values();
        $files = $items->where('is_directory', false)->values();
        $ownedItemIds = $items->where('owner_id', $user->id)->pluck('id');

        if ($ownedItemIds->isNotEmpty()) {
            $ownerShares = UserStorageShare::with('recipient')
                ->where('owner_id', $user->id)
                ->whereIn('item_id', $ownedItemIds)
                ->where('active', true)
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

        $shareUsers = User::where('id', '<>', $user->id)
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
        abort_unless($this->drive->canView($user, $item), 403);
        abort_if($item->trashed_at, 404);

        $owner = $this->drive->ownerFor($item);
        $item->update(['last_opened_at' => now()]);
        $this->drive->activity($user, $item, 'downloaded');

        return $this->downloadResponse($item, $owner);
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

        $previewable = $this->isPreviewable($item->mime_type);
        if (!$previewable) {
            return redirect()->route('user-storage.download', $item);
        }

        $item->update(['last_opened_at' => now()]);
        $this->drive->activity($user, $item, 'previewed');

        return response()->file($path, [
            'Content-Type' => $item->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $item->name) . '"',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self' data:; media-src 'self'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function share(Request $request, UserStorageItem $item)
    {
        $this->authorizeStorage();
        $user = auth()->user();
        $this->drive->assertOwner($user, $item);

        $data = $request->validate([
            'share_type' => 'required|in:internal,public',
            'user_id' => 'nullable|integer',
            'permission' => 'required|in:view',
            'password' => 'nullable|string|min:6|max:100',
            'expires_days' => 'nullable|integer|min:1|max:3650',
        ]);

        try {
            if ($data['share_type'] === 'internal') {
                $recipient = User::where('id', $data['user_id'])
                    ->where('id', '<>', $user->id)
                    ->firstOrFail();

                UserStorageShare::updateOrCreate([
                    'item_id' => $item->id,
                    'shared_with_user_id' => $recipient->id,
                ], [
                    'owner_id' => $user->id,
                    'public_token' => null,
                    'permission' => $data['permission'],
                    'password_hash' => null,
                    'expires_at' => !empty($data['expires_days']) ? now()->addDays($data['expires_days']) : null,
                    'active' => true,
                ]);

                $this->drive->activity($user, $item, 'shared', ['recipient_id' => $recipient->id]);
                return redirect()->back()->with('success', 'Item shared with ' . $recipient->name . '.');
            }

            if (!$settings = UserStorageSetting::first()) {
                throw new RuntimeException('Storage settings are unavailable.');
            }
            if (!$settings->allow_public_links) {
                throw new RuntimeException('Public links are disabled by the storage administrator.');
            }

            $share = UserStorageShare::create([
                'item_id' => $item->id,
                'owner_id' => $user->id,
                'shared_with_user_id' => null,
                'public_token' => bin2hex(random_bytes(32)),
                'permission' => 'view',
                'password_hash' => !empty($data['password']) ? Hash::make($data['password']) : null,
                'expires_at' => !empty($data['expires_days']) ? now()->addDays($data['expires_days']) : null,
                'active' => true,
            ]);

            $this->drive->activity($user, $item, 'public_link_created');
            return redirect()->back()
                ->with('success', 'Public link created.')
                ->with('storage_share_url', route('user-storage.public.show', $share->public_token));
        } catch (Throwable $exception) {
            return redirect()->back()->with('error', $exception->getMessage())->withInput();
        }
    }

    public function revokeShare(Request $request, UserStorageShare $share)
    {
        $this->authorizeStorage();
        abort_unless((int) $share->owner_id === (int) auth()->id(), 403);
        $share->update(['active' => false]);
        $this->drive->activity(auth()->user(), $share->item, 'share_revoked');

        return redirect()->back()->with('success', 'Share access revoked.');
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

    public function publicShare(Request $request, $token)
    {
        $share = $this->availablePublicShare($token);
        $unlocked = !$share->password_hash || $request->session()->get('storage_share_' . $share->id) === true;

        return view('pages.user_storage.public_share', [
            'share' => $share,
            'item' => $share->item,
            'unlocked' => $unlocked,
        ]);
    }

    public function unlockPublicShare(Request $request, $token)
    {
        $share = $this->availablePublicShare($token);
        $request->validate(['password' => 'required|string']);

        if (!$share->password_hash || !Hash::check($request->password, $share->password_hash)) {
            return redirect()->back()->withErrors(['password' => 'The share password is incorrect.']);
        }

        $request->session()->put('storage_share_' . $share->id, true);
        return redirect()->route('user-storage.public.show', $token);
    }

    public function publicDownload(Request $request, $token)
    {
        $share = $this->availablePublicShare($token);
        if ($share->password_hash && $request->session()->get('storage_share_' . $share->id) !== true) {
            return redirect()->route('user-storage.public.show', $token);
        }

        $item = $share->item;
        abort_if(!$item || $item->trashed_at, 404);
        $owner = $this->drive->ownerFor($item);

        $share->increment('download_count');
        return $this->downloadResponse($item, $owner);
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
            if ($name === '.' || $name === '..') {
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

    private function availablePublicShare($token)
    {
        return UserStorageShare::with(['item', 'owner'])
            ->where('public_token', $token)
            ->where('active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->firstOrFail();
    }

    private function filterAndSort($items, Request $request)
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

        $people = $request->input('people', 'all');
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
                ->where('active', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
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

        abort_unless($user && ((int) $user->id === 1 || $user->can('view file storage')), 403);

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
