<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserStorageProfile;
use App\Services\EncoreMediaService;
use App\Services\NativeWebDiskService;
use App\Services\UserDriveService;
use App\Services\WebDav\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Sabre\DAV;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WebDiskBrowserController extends Controller
{
    private const SESSION_KEY = 'encore_web_disk_account';

    private $disk;
    private $drive;
    private $media;

    public function __construct(NativeWebDiskService $disk, UserDriveService $drive, EncoreMediaService $media)
    {
        $this->disk = $disk;
        $this->drive = $drive;
        $this->media = $media;
    }

    public function index(Request $request)
    {
        $account = $this->account($request);
        if (!$account) {
            return view('pages.web_disk.login', ['nonce' => $request->attributes->get('web_disk_nonce')]);
        }
        [$profile, $user] = $account;
        return view('pages.web_disk.index', [
            'nonce' => $request->attributes->get('web_disk_nonce'),
            'username' => $profile->web_disk_username,
            'name' => $user->name ?: $profile->web_disk_username,
            'readOnly' => $profile->web_disk_access !== 'read_write',
        ]);
    }

    public function login(Request $request)
    {
        $username = $request->input('username');
        $password = $request->input('password');
        $key = 'storage-dav-login:' . hash('sha256', $request->ip());
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return $this->loginView($request, 'Too many failed attempts. Please try again in a minute.', 429);
        }

        $profile = is_string($username) && is_string($password)
            ? $this->disk->authenticate($username, $password) : null;
        $user = $profile ? $this->authorizedUser($profile) : null;
        if (!$user) {
            RateLimiter::hit($key, 60);
            return $this->loginView($request, 'Invalid Web Disk credentials or storage access is unavailable.', 401);
        }

        RateLimiter::clear($key);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::SESSION_KEY, [
            'id' => $profile->id,
            'fingerprint' => $this->fingerprint($profile),
            'expires' => time() + 8 * 3600,
        ]);
        $this->disk->recordConnection($profile);
        $this->drive->ensurePersonalFolderOnAccess($user);
        return new \Illuminate\Http\RedirectResponse(rtrim($request->getBaseUrl(), '/') . '/web-disk');
    }

    private function loginView(Request $request, $error, $status)
    {
        // Never flash the submitted password or username into the session.
        return response()->view('pages.web_disk.login', [
            'nonce' => $request->attributes->get('web_disk_nonce'), 'error' => $error,
        ], $status);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return new \Illuminate\Http\RedirectResponse(rtrim($request->getBaseUrl(), '/') . '/web-disk');
    }

    private function fingerprint(UserStorageProfile $profile): string
    {
        // Password reset, username change, or account revocation invalidates browser sessions.
        return hash_hmac('sha256', $profile->id . ':' . $profile->user_id . ':'
            . $profile->web_disk_login_key . ':' . $profile->web_disk_password_hash, (string) config('app.key'));
    }

    private function authorizedUser(UserStorageProfile $profile): ?User
    {
        if ($profile->status !== 'enabled' || !$profile->hasNativeWebDiskAccount()) {
            return null;
        }
        $user = User::whereKey($profile->user_id)->where('active', 1)->first();
        return $user && ((int) $user->id === 1 || $user->can('view file storage')) ? $user : null;
    }

    private function account(Request $request): ?array
    {
        $session = $request->session()->get(self::SESSION_KEY);
        if (!is_array($session) || empty($session['id']) || !is_string($session['fingerprint'] ?? null)
            || ($session['expires'] ?? 0) < time()) {
            $request->session()->forget(self::SESSION_KEY);
            return null;
        }
        $profile = UserStorageProfile::find($session['id']);
        $user = $profile ? $this->authorizedUser($profile) : null;
        if (!$user || !hash_equals($this->fingerprint($profile), $session['fingerprint'])) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return null;
        }
        return [$profile, $user];
    }

    private function requireAccount(Request $request): array
    {
        $account = $this->account($request);
        if (!$account) {
            throw new HttpException(401, 'Your Web Disk session has expired. Sign in again.');
        }
        $this->disk->recordConnection($account[0]);
        return $account;
    }

    private function storage(User $user): Storage
    {
        return new Storage($user, $this->drive, $this->media);
    }

    private function checkedPath(Storage $storage, $path, $allowRoot = false): string
    {
        if (!is_string($path) || strlen($path) > 4096 || (!$allowRoot && $path === '')
            || $path !== trim($path, '/')) {
            throw new HttpException(422, 'Choose a valid storage path.');
        }
        if ($path !== '') {
            $storage->split($path);
        }
        return $path;
    }

    private function join($parent, $name): string
    {
        return $parent === '' ? $name : $parent . '/' . $name;
    }

    private function permissions(Storage $storage, UserStorageProfile $profile, User $user, $path, $directory): array
    {
        [$mount, $relative] = $storage->split($path);
        $writable = $profile->web_disk_access === 'read_write';
        $edit = $writable && ($mount === 'My Drive' || $this->media->can($user, $relative, 'edit'));
        $delete = $writable && ($mount === 'My Drive' || $this->media->can($user, $relative, 'delete'));
        $fullView = $mount === 'My Drive' || $this->media->can($user, $relative, 'view');
        return [
            'write' => $directory && $edit,
            'move' => $relative !== '' && $edit && $delete,
            'copy' => $relative !== '' && $writable && $fullView,
            'delete' => $relative !== '' && $delete,
        ];
    }

    public function listing(Request $request)
    {
        return $this->jsonOperation(function () use ($request) {
            [$profile, $user] = $this->requireAccount($request);
            $storage = $this->storage($user);
            $path = $this->checkedPath($storage, $request->query('path') ?? '', true);
            $items = [];
            $writable = false;
            if ($path === '') {
                $children = $storage->children('');
                foreach ($children as $child) {
                    $name = $child->getName();
                    $items[] = ['name' => $name, 'path' => $name, 'directory' => true,
                        'size' => null, 'modified' => null, 'preview' => false,
                        'permissions' => $this->permissions($storage, $profile, $user, $name, true)];
                }
            } else {
                $physical = $storage->readPath($path);
                if (!is_dir($physical)) {
                    throw new HttpException(409, 'Choose a folder.');
                }
                $writable = $this->permissions($storage, $profile, $user, $path, true)['write'];
                foreach ($storage->children($path) as $child) {
                    $name = $child->getName();
                    $childPath = $this->join($path, $name);
                    $directory = $child instanceof DAV\ICollection;
                    // Use the same permission-filtered virtual nodes, never expose physical paths.
                    $items[] = [
                        'name' => $name, 'path' => $childPath, 'directory' => $directory,
                        'size' => $directory ? null : $child->getSize(),
                        'modified' => $directory ? null : $child->getLastModified(),
                        'preview' => !$directory && $this->previewExtension($name),
                        'permissions' => $this->permissions($storage, $profile, $user, $childPath, $directory),
                    ];
                }
            }
            usort($items, function ($a, $b) {
                return ($b['directory'] <=> $a['directory']) ?: strnatcasecmp($a['name'], $b['name']);
            });
            return response()->json([
                'path' => $path, 'items' => $items, 'writable' => $writable,
                'read_only' => $profile->web_disk_access !== 'read_write',
                'quota' => ['used' => (int) $profile->used_bytes, 'total' => (int) $profile->quota_bytes],
            ]);
        });
    }

    public function action(Request $request)
    {
        return $this->jsonOperation(function () use ($request) {
            [$profile, $user] = $this->requireAccount($request);
            if ($profile->web_disk_access !== 'read_write') { throw new HttpException(403, 'Web Disk access is read-only.'); }
            $storage = $this->storage($user);
            $operation = $request->input('operation');
            $source = $this->checkedPath($storage, $request->input('path'));
            $destination = null;
            $headers = [];
            if ($operation === 'mkdir') {
                $name = $request->input('name');
                if (!is_string($name)) { throw new HttpException(422, 'Enter a folder name.'); }
                $storage->validateName($name);
                $source = $this->join($source, $name);
                $method = 'MKCOL';
            } elseif ($operation === 'rename') {
                $name = $request->input('name');
                if (!is_string($name)) { throw new HttpException(422, 'Enter a new name.'); }
                $storage->validateName($name);
                $destination = $storage->sibling($source, $name);
                $method = 'MOVE';
            } elseif ($operation === 'move' || $operation === 'copy') {
                $parent = $this->checkedPath($storage, $request->input('destination'));
                $name = $request->input('name');
                if (!is_string($name)) { throw new HttpException(422, 'Enter a destination name.'); }
                $storage->validateName($name);
                $destination = $this->join($parent, $name);
                $method = $operation === 'move' ? 'MOVE' : 'COPY';
                if ($method === 'COPY') { $headers['Depth'] = 'infinity'; }
            } elseif ($operation === 'delete') {
                $method = 'DELETE';
            } else {
                throw new HttpException(422, 'Unsupported operation.');
            }
            if ($destination !== null) {
                $this->checkedPath($storage, $destination);
                $headers['Destination'] = $this->davUrl($request, $destination);
                $headers['Overwrite'] = 'F';
            }
            return $this->runDav($request, $user, $method, $source, $headers);
        });
    }

    public function upload(Request $request)
    {
        return $this->jsonOperation(function () use ($request) {
            [$profile, $user] = $this->requireAccount($request);
            if ($profile->web_disk_access !== 'read_write') { throw new HttpException(403, 'Web Disk access is read-only.'); }
            $storage = $this->storage($user);
            $path = $this->checkedPath($storage, $request->query('path'));
            $name = $request->query('name');
            if (!is_string($name)) { throw new HttpException(422, 'Select a file.'); }
            $storage->validateName($name);
            $target = $this->join($path, $name);
            $headers = ['Content-Type' => 'application/octet-stream'];
            if ($request->headers->has('Content-Length')) {
                $headers['Content-Length'] = $request->header('Content-Length');
            }
            // Only create new files unless a separate, explicit replacement request was made.
            if ($request->query('replace') !== '1') {
                $headers['If-None-Match'] = '*';
            }
            $stream = $request->getContent(true);
            try {
                return $this->runDav($request, $user, 'PUT', $target, $headers, $stream);
            } finally {
                if (is_resource($stream)) { fclose($stream); }
            }
        });
    }

    private function davUrl(Request $request, string $path): string
    {
        return $request->getSchemeAndHttpHost() . rtrim($request->getBaseUrl(), '/') . '/dav/'
            . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    private function runDav(Request $request, User $user, string $method, string $path, array $headers = [], $body = '')
    {
        // Internal dispatch, not an HTTP loopback. All writes use the same DAV
        // lock plugin, transfer checks, collision rules, quotas and activity logs.
        $server = [
            'SCRIPT_NAME' => $request->server->get('SCRIPT_NAME', '/index.php'),
            'SCRIPT_FILENAME' => $request->server->get('SCRIPT_FILENAME', public_path('index.php')),
            'PHP_SELF' => $request->server->get('PHP_SELF', '/index.php'),
        ];
        $davRequest = Request::create($this->davUrl($request, $path), $method, [], [], [], $server, $body);
        $davRequest->headers->add($headers);
        $davRequest->setUserResolver(function () use ($user) { return $user; });
        // Internal requests use the exact deployment base URI, even when the app
        // is hosted beneath a WAMP subdirectory.
        $davRequest->attributes->set('web_disk_internal_base_uri', rtrim($request->getBaseUrl(), '/') . '/dav/');
        $response = (new StorageDavController())->handle($davRequest, $this->drive, $this->media);
        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 300) {
            return response()->json(['success' => true]);
        }
        return response()->json(['message' => $this->statusMessage($status)], $status >= 400 ? $status : 409)
            ->withHeaders($status === 503 ? ['Retry-After' => '1'] : []);
    }

    private function statusMessage($status): string
    {
        return [
            400 => 'Invalid storage request.',
            401 => 'Your session has expired. Sign in again.',
            403 => 'You do not have permission, or the name or file type is blocked.',
            404 => 'The selected item no longer exists.',
            409 => 'The destination is invalid, missing, or already exists.',
            412 => 'A file or folder with this name already exists.',
            413 => 'The upload exceeds the server request-size limit.',
            415 => 'This type of file cannot be previewed.',
            422 => 'Check the entered name or destination.',
            423 => 'This item is locked by another application. Close it and try again.',
            429 => 'Too many requests. Please try again shortly.',
            503 => 'Storage is busy or unavailable. Please try again.',
            507 => 'Storage quota or file-size limit exceeded.',
        ][$status] ?? 'The storage operation could not be completed.';
    }

    private function jsonOperation(callable $callback)
    {
        try {
            return $callback();
        } catch (DAV\Exception $exception) {
            $status = $exception->getHTTPCode();
            return response()->json(['message' => $this->statusMessage($status)], $status);
        } catch (HttpException $exception) {
            return response()->json(['message' => $exception->getMessage() ?: $this->statusMessage($exception->getStatusCode())], $exception->getStatusCode());
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Storage is unavailable or the operation failed.'], 500);
        }
    }

    private function previewExtension(string $name): bool
    {
        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'], true);
    }

    public function download(Request $request)
    {
        return $this->file($request, false);
    }

    public function preview(Request $request)
    {
        return $this->file($request, true);
    }

    private function file(Request $request, bool $preview)
    {
        return $this->jsonOperation(function () use ($request, $preview) {
            [, $user] = $this->requireAccount($request);
            $storage = $this->storage($user);
            $path = $this->checkedPath($storage, $request->query('path'));
            $physical = $storage->readPath($path);
            if (!is_file($physical) || !is_readable($physical)) {
                throw new HttpException(404, 'File not found.');
            }
            $name = basename($path);
            $mime = 'application/octet-stream';
            if ($preview) {
                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                    'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
                $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($physical);
                if (!isset($types[$extension]) || $detected !== $types[$extension]) {
                    throw new HttpException(415, 'This file cannot be safely previewed. Download it instead.');
                }
                $mime = $detected;
            }
            // Never inline HTML, SVG, scripts, or other active user-supplied content.
            $headers = [
                'Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'; base-uri 'none'",
            ];
            $response = response()->file($physical, $headers);
            $fallback = preg_replace('/[^a-zA-Z0-9._ -]/', '_', $name) ?: 'download';
            $response->setContentDisposition($preview ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name, $fallback);
            return $response;
        });
    }
}
