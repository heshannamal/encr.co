<?php

namespace App\Http\Controllers;

use App\Models\EncoreMediaPermission;
use App\Models\User;
use App\Models\UserStorageProfile;
use App\Services\EncoreMediaService;
use Illuminate\Http\Request;
use RuntimeException;

class EncoreMediaController extends Controller
{
    private $media;

    public function __construct(EncoreMediaService $media)
    {
        $this->media = $media;
    }

    public function index(Request $request)
    {
        $this->authorizeStorage();

        $user = auth()->user();
        abort_unless($this->media->isAvailableTo($user), 403);

        $path = $this->requestPath($request->input('path', ''));
        $personalStorageError = app(\App\Services\UserDriveService::class)->ensurePersonalFolderOnAccess($user);
        $storageError = null;

        try {
            $items = $this->media->listDirectory($user, $path, $request->input('search'));
        } catch (RuntimeException $exception) {
            $items = collect();
            $storageError = $exception->getMessage();
        }

        $folders = $items->where('is_directory', true)->values();
        $files = $items->where('is_directory', false)->values();
        $breadcrumbs = $this->media->breadcrumbs($user, $path);
        $abilities = $this->media->abilities($user, $path);
        $isMediaAdmin = $this->media->isAdmin($user);
        $shareUsers = collect();
        $folderPermissions = collect();

        if ($isMediaAdmin) {
            $shareUsers = User::where('id', '<>', $user->id)
                ->orderBy('name')
                ->get(['id', 'name', 'email']);

            $folderPermissions = EncoreMediaPermission::with('user')
                ->where('path_hash', hash('sha256', $path))
                ->where('active', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->orderBy('updated_at', 'desc')
                ->get();
        }

        return view('pages.user_storage.encore_media', [
            'activePage' => 'user_storage',
            'path' => $path,
            'folders' => $folders,
            'files' => $files,
            'breadcrumbs' => $breadcrumbs,
            'abilities' => $abilities,
            'isMediaAdmin' => $isMediaAdmin,
            'shareUsers' => $shareUsers,
            'folderPermissions' => $folderPermissions,
            'storageError' => $storageError,
            'personalStorageError' => $personalStorageError,
        ]);
    }

    public function createFolder(Request $request)
    {
        $this->authorizeStorage();

        $data = $request->validate([
            'path' => 'nullable|string|max:2000',
            'name' => 'required|string|max:240',
        ]);

        return $this->redirectAction($data['path'] ?? '', function () use ($data) {
            $this->media->createFolder(auth()->user(), $data['path'] ?? '', $data['name']);
        }, 'Folder created in Encore Media.');
    }

    public function upload(Request $request)
    {
        $this->authorizeStorage();

        $data = $request->validate([
            'path' => 'nullable|string|max:2000',
            'files' => 'required|array|min:1|max:20',
            'files.*' => 'required|file',
        ]);

        $path = $data['path'] ?? '';
        $uploaded = 0;

        try {
            foreach ($request->file('files', []) as $file) {
                $this->media->upload(auth()->user(), $path, $file);
                $uploaded++;
            }

            return $this->redirectTo($path)->with('success', $uploaded . ' file(s) uploaded to Encore Media.');
        } catch (RuntimeException $exception) {
            return $this->redirectTo($path)->with('error', $exception->getMessage());
        }
    }

    public function rename(Request $request)
    {
        $this->authorizeStorage();

        $data = $request->validate([
            'path' => 'required|string|max:2000',
            'current_path' => 'nullable|string|max:2000',
            'name' => 'required|string|max:240',
        ]);

        return $this->redirectAction($data['current_path'] ?? '', function () use ($data) {
            $this->media->rename(auth()->user(), $data['path'], $data['name']);
        }, 'Encore Media item renamed.');
    }

    public function destroy(Request $request)
    {
        $this->authorizeStorage();

        $data = $request->validate([
            'path' => 'required|string|max:2000',
            'current_path' => 'nullable|string|max:2000',
        ]);

        return $this->redirectAction($data['current_path'] ?? '', function () use ($data) {
            $this->media->delete(auth()->user(), $data['path']);
        }, 'Item moved to the Encore Media trash.');
    }

    public function download(Request $request)
    {
        $this->authorizeStorage();

        $path = $this->requestPath($request->query('path'));
        abort_unless($this->media->can(auth()->user(), $path, 'view'), 403);

        $absolute = $this->media->existingPath($path);
        abort_if(is_dir($absolute), 422, 'Folders cannot be downloaded from this action.');

        return response()->download($absolute, basename($absolute), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Request $request)
    {
        $this->authorizeStorage();

        $path = $this->requestPath($request->query('path'));
        abort_unless($this->media->can(auth()->user(), $path, 'view'), 403);

        $absolute = $this->media->existingPath($path);
        abort_if(is_dir($absolute), 422);

        $mime = $this->media->mimeType($absolute);
        abort_unless($this->media->isPreviewable($mime), 415);

        $filename = str_replace(["\r", "\n", '"'], '', basename($absolute));

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function grant(Request $request)
    {
        $this->authorizeStorage();
        abort_unless($this->media->isAdmin(auth()->user()), 403);

        $data = $request->validate([
            'path' => 'nullable|string|max:2000',
            'user_id' => 'required|integer|exists:users,id',
            'can_edit' => 'nullable|boolean',
            'can_delete' => 'nullable|boolean',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $recipient = User::findOrFail($data['user_id']);

        return $this->redirectAction($data['path'] ?? '', function () use ($recipient, $data) {
            $this->media->grant(
                auth()->user(),
                $recipient,
                $data['path'] ?? '',
                [
                    'edit' => !empty($data['can_edit']),
                    'delete' => !empty($data['can_delete']),
                ],
                !empty($data['expires_at']) ? $data['expires_at'] : null
            );
        }, 'Encore Media access updated for ' . $recipient->name . '.');
    }

    public function revoke(Request $request, EncoreMediaPermission $permission)
    {
        $this->authorizeStorage();
        abort_unless($this->media->isAdmin(auth()->user()), 403);

        $path = $this->requestPath($request->input('path', $permission->relative_path));

        return $this->redirectAction($path, function () use ($permission) {
            $this->media->revoke(auth()->user(), $permission);
        }, 'Encore Media access revoked.');
    }

    private function requestPath($path)
    {
        try {
            return $this->media->normaliseRelativePath($path);
        } catch (RuntimeException $exception) {
            abort(403, $exception->getMessage());
        }
    }

    private function authorizeStorage()
    {
        $user = auth()->user();
        abort_unless($user && ((int) $user->id === 1 || $user->can('view file storage')), 403);
        $profile = UserStorageProfile::where('user_id', $user->id)->first();
        abort_if($profile && $profile->status !== 'enabled', 403, 'Your Encore Cloud storage access is disabled.');
    }

    private function redirectAction($path, $callback, $success)
    {
        try {
            $callback();

            return $this->redirectTo($path)->with('success', $success);
        } catch (RuntimeException $exception) {
            return $this->redirectTo($path)->with('error', $exception->getMessage());
        }
    }

    private function redirectTo($path)
    {
        $path = $this->requestPath($path);

        return redirect()->route('user-storage.encore-media.index', $path ? ['path' => $path] : []);
    }
}
