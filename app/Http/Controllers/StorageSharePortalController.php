<?php

namespace App\Http\Controllers;

use App\Models\UserStorageItem;
use App\Models\UserStorageShare;
use App\Services\StorageShareService;
use App\Services\UserDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use ZipArchive;

class StorageSharePortalController extends Controller
{
    private $shares;
    private $drive;

    public function __construct(StorageShareService $shares, UserDriveService $drive)
    {
        $this->shares = $shares;
        $this->drive = $drive;
    }

    private function key(UserStorageShare $share, string $suffix): string
    {
        return 'encore_share.' . $share->id . '.' . $suffix;
    }

    private function grant(Request $request, UserStorageShare $share, string $type): bool
    {
        $grant = $request->session()->get($this->key($share, $type));
        return is_array($grant) && ($grant['version'] ?? null) === $share->access_version
            && ($grant['until'] ?? 0) > now()->timestamp;
    }

    private function setGrant(Request $request, UserStorageShare $share, string $type): void
    {
        $until = now()->addHours(max(1, min(168, $this->shares->settings()->share_session_hours)))->timestamp;
        if ($share->expires_at) $until = min($until, $share->expires_at->timestamp);
        $request->session()->put($this->key($share, $type), ['version' => $share->access_version, 'until' => $until]);
    }

    private function emailReady(Request $request, UserStorageShare $share): bool
    {
        if ($share->share_type !== 'email') return true;
        if ($this->shares->emailSessionReady($request, $share)) return true;

        // Upgrade a still-valid per-link OTP session without extending it.
        if ($this->grant($request, $share, 'email')) {
            $grant = $request->session()->get($this->key($share, 'email'));
            $this->shares->rememberVerifiedEmail($request, $share, (int) $grant['until']);
            return true;
        }
        return false;
    }

    private function unlocked(Request $request, UserStorageShare $share): bool
    {
        return $this->emailReady($request, $share)
            && (!$share->password_hash || $this->grant($request, $share, 'password'));
    }

    private function link(UserStorageShare $share, string $suffix = ''): string
    {
        // Use the request base path to support a WAMP subdirectory and legacy URL.
        return rtrim(request()->getBaseUrl(), '/') . '/s/' . $share->public_token . $suffix;
    }

    public function show(Request $request, string $token)
    {
        $share = $this->shares->available($token);
        $emailReady = $this->emailReady($request, $share);
        $unlocked = $emailReady && (!$share->password_hash || $this->grant($request, $share, 'password'));
        $item = null;
        $children = collect();
        $breadcrumbs = collect();
        $previewable = false;
        $previewMime = null;
        $history = collect();
        if ($unlocked) {
            $item = $share->item;
            if ($request->filled('item')) {
                abort_unless(ctype_digit((string) $request->query('item')), 404);
                $item = UserStorageItem::findOrFail($request->query('item'));
                abort_unless($this->shares->contains($share, $item), 404);
            }
            $path = $this->physical($share, $item);
            if ($item->is_directory) {
                $children = $this->drive->syncDirectory($share->owner, $item)->filter(function ($child) use ($share) {
                    if (!$this->shares->contains($share, $child)) return false;
                    try { $this->physical($share, $child); return true; }
                    catch (\Throwable $exception) { return false; }
                })->values();
            } else {
                $previewMime = $this->safeMime($path);
                $previewable = $previewMime !== null;
            }
            for ($cursor = $item; $cursor; $cursor = $cursor->parent) {
                $breadcrumbs->prepend($cursor);
                if ((int) $cursor->id === (int) $share->item_id) break;
            }
            $this->shares->accessed($share, $item, 'viewed');
            if ($share->share_type === 'email') {
                $history = $this->shares->recipientHistory($request, $share)->filter(function ($entry) {
                    try {
                        $this->physical($entry, $entry->item);
                        return true;
                    } catch (\Throwable $exception) {
                        return false;
                    }
                })->map(function ($entry) use ($request, $share) {
                    $locked = $entry->password_hash && !$this->grant($request, $entry, 'password');
                    return [
                        'name' => $locked ? 'Password-protected item' : $entry->item->name,
                        'owner' => $entry->owner->name,
                        'type' => $locked ? 'Protected' : ($entry->item->is_directory ? 'Folder' : 'File'),
                        'date' => $entry->created_at ? $entry->created_at->format('M j, Y') : null,
                        'expires' => $entry->expires_at ? $entry->expires_at->format('M j, Y') : null,
                        'allow_download' => $entry->allow_download,
                        'locked' => $locked,
                        'current' => (int) $entry->id === (int) $share->id,
                        'url' => $this->link($entry),
                    ];
                })->values();
            }
        }
        $maskedEmail = null;
        if ($share->recipient_email) {
            [$local, $domain] = explode('@', $share->recipient_email, 2) + [1 => ''];
            $maskedEmail = substr($local, 0, 1) . '***@' . $domain;
        }
        return view('pages.user_storage.share_portal', [
            'share' => $share, 'item' => $item, 'children' => $children, 'breadcrumbs' => $breadcrumbs,
            'emailReady' => $emailReady, 'unlocked' => $unlocked, 'maskedEmail' => $maskedEmail,
            'challenge' => $request->session()->has($this->key($share, 'challenge')),
            'baseUrl' => $this->link($share), 'previewable' => $previewable, 'previewMime' => $previewMime,
            'allowFolderDownload' => $this->shares->settings()->allow_share_folder_download,
            'history' => $history,
        ]);
    }

    public function sendCode(Request $request, string $token)
    {
        $share = $this->shares->available($token);
        abort_unless($share->share_type === 'email', 404);
        if ($this->emailReady($request, $share)) return redirect()->away($this->link($share));
        $challenge = $this->shares->sendCode($share, $request->session()->getId(), $request->ip() ?: '');
        if (!$challenge) {
            return redirect()->away($this->link($share))->withErrors(['verification' => 'Unable to send a code. Please wait and try again, or contact the sender.']);
        }
        $request->session()->put($this->key($share, 'challenge'), $challenge);
        return redirect()->away($this->link($share))->with('success', 'Verification code sent.');
    }

    public function verify(Request $request, string $token)
    {
        $share = $this->shares->available($token);
        abort_unless($share->share_type === 'email', 404);
        if ($this->emailReady($request, $share)) return redirect()->away($this->link($share));
        $request->validate(['otp_code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']]);
        $challenge = $request->session()->get($this->key($share, 'challenge'), '');
        if (!$this->shares->verifyCode($share, $request->session()->getId(), $challenge, $request->otp_code)) {
            return redirect()->away($this->link($share))->withErrors(['verification' => 'Incorrect or expired code. Request a new code if necessary.']);
        }
        $request->session()->forget($this->key($share, 'challenge'));
        $request->session()->regenerate();
        $this->setGrant($request, $share, 'email');
        $grant = $request->session()->get($this->key($share, 'email'));
        $this->shares->rememberVerifiedEmail($request, $share, (int) $grant['until']);
        return redirect()->away($this->link($share));
    }

    public function unlock(Request $request, string $token)
    {
        $share = $this->shares->available($token);
        abort_unless($this->emailReady($request, $share), 403);
        $request->validate(['password' => 'required|string|max:100']);
        $key = 'storage-share-password:' . $share->id . ':' . hash('sha256', $request->ip() ?: '');
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return redirect()->away($this->link($share))->withErrors(['password' => 'Too many attempts. Please try again later.']);
        }
        RateLimiter::hit($key, 300);
        if (!$this->shares->passwordMatches($share, $request->password)) {
            return redirect()->away($this->link($share))->withErrors(['password' => 'Incorrect password.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $this->setGrant($request, $share, 'password');
        return redirect()->away($this->link($share));
    }

    private function authorizedItem(Request $request, string $token, $id = null): array
    {
        $share = $this->shares->available($token);
        abort_unless($this->unlocked($request, $share), 403);
        $item = $id === null ? $share->item : UserStorageItem::findOrFail($id);
        abort_unless($this->shares->contains($share, $item), 404);
        return [$share, $item, $this->physical($share, $item)];
    }

    private function physical(UserStorageShare $share, UserStorageItem $item): string
    {
        abort_unless(StorageShareService::safeRelative($item->relative_path), 404);
        // Check every component, including on legacy filesystem deployments.
        $root = realpath($this->drive->root($share->owner));
        abort_unless($root !== false, 404);
        $candidate = $root;
        foreach (explode('/', $item->relative_path) as $part) {
            $candidate .= DIRECTORY_SEPARATOR . $part;
            abort_if(is_link($candidate), 404);
        }
        $resolved = realpath($candidate);
        abort_unless($resolved !== false && strpos($resolved, $root . DIRECTORY_SEPARATOR) === 0
            && ($item->is_directory ? is_dir($resolved) : is_file($resolved)) && is_readable($resolved), 404);
        return $resolved;
    }

    private function safeMime(string $path): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $safe = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp',
            'application/pdf', 'text/plain', 'video/mp4', 'video/webm', 'audio/mpeg', 'audio/ogg', 'audio/wav'];
        return in_array($mime, $safe, true) ? $mime : null;
    }

    public function preview(Request $request, string $token, $item = null)
    {
        [$share, $entry, $path] = $this->authorizedItem($request, $token, $item);
        abort_if($entry->is_directory, 404);
        $mime = $this->safeMime($path);
        abort_unless($mime, 415);
        $this->shares->accessed($share, $entry, 'previewed');
        $response = response()->file($path, [
            'Content-Type' => $mime,
            'Content-Security-Policy' => "sandbox; frame-ancestors 'self'; default-src 'none'; img-src 'self' data:; media-src 'self'",
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $entry->name, 'preview');
        return $response;
    }

    public function download(Request $request, string $token, $item = null)
    {
        [$share, $entry, $path] = $this->authorizedItem($request, $token, $item);
        abort_unless($share->allow_download, 403);
        if (!$entry->is_directory) {
            $this->shares->accessed($share, $entry, 'downloaded');
            return response()->download($path, $entry->name, ['Content-Type' => 'application/octet-stream']);
        }
        abort_unless($this->shares->settings()->allow_share_folder_download, 403);
        abort_unless(class_exists(ZipArchive::class), 503);
        $free = @disk_free_space($path);
        abort_if($free !== false && $free <= (int) $entry->size, 503, 'Insufficient free space for temporary folder archive.');
        $archive = $this->drive->absolutePath($share->owner, '.uploads/share-download-' . Str::uuid() . '.zip');
        $zip = new ZipArchive();
        abort_unless($zip->open($archive, ZipArchive::CREATE | ZipArchive::EXCL) === true, 503);
        try {
            $this->zipDirectory($zip, $path, '', 0);
            if (!$zip->close()) throw new \RuntimeException('Unable to finish archive.');
            $this->shares->accessed($share, $entry, 'downloaded');
            return response()->download($archive, $entry->name . '.zip')->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            // Only this request's generated temporary archive is removed.
            if (is_file($archive)) @unlink($archive);
            abort(503, 'Unable to prepare folder download.');
        }
    }

    private function zipDirectory(ZipArchive $zip, string $directory, string $prefix, int $depth): void
    {
        if ($depth > 100) throw new \RuntimeException('Folder nesting limit exceeded.');
        $entries = scandir($directory);
        if ($entries === false) throw new \RuntimeException('Folder is unreadable.');
        foreach ($entries as $name) {
            if (!StorageShareService::safeRelative($name)) continue;
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            if (is_link($path)) continue;
            $relative = $prefix . $name;
            if (is_dir($path)) {
                $zip->addEmptyDir($relative);
                $this->zipDirectory($zip, $path, $relative . '/', $depth + 1);
            } elseif (is_file($path)) {
                if (!$zip->addFile($path, $relative)) throw new \RuntimeException('Unable to add file.');
            }
        }
    }
}
