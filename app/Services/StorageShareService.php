<?php

namespace App\Services;

use App\Models\UserStorageItem;
use App\Models\UserStorageProfile;
use App\Models\UserStorageSetting;
use App\Models\UserStorageShare;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Throwable;

class StorageShareService
{
    const INVITATION = 'key_email_storage_share_invitation';
    const OTP = 'key_email_storage_share_otp';

    public function settings(): UserStorageSetting
    {
        return UserStorageSetting::firstOrFail();
    }

    public function url(UserStorageShare $share): string
    {
        if ($share->share_type === 'internal') {
            return rtrim(config('app.url'), '/') . '/user-storage/shared';
        }
        return rtrim(config('user_storage.share_url') ?: config('app.url'), '/') . '/s/' . $share->public_token;
    }

    public function assertPortalDatabase(): void
    {
        // The external portal does not use the global browser DB selector.
        // Refuse external shares from a different selected database.
        $current = DB::connection();
        $default = DB::connection(config('user_storage.portal_database_connection', config('database.default')));
        if ($current->getDatabaseName() !== $default->getDatabaseName()
            || $current->getConfig('host') !== $default->getConfig('host')
            || (string) $current->getConfig('port') !== (string) $default->getConfig('port')) {
            throw new RuntimeException('Select the database configured for this storage portal before sharing externally.');
        }
    }

    public function available(string $token): UserStorageShare
    {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/D', $token), 404);
        $share = $this->portalShares()->where('public_token', $token)->firstOrFail();
        abort_unless($this->portalShareAvailable($share, $this->settings()), 404);
        return $share;
    }

    private function portalShares()
    {
        return UserStorageShare::with(['item', 'owner'])->available()
            ->whereIn('share_type', ['public', 'email'])
            ->whereIn('owner_id', UserStorageProfile::query()->select('user_id')->where('status', 'enabled'));
    }

    private function portalShareAvailable(UserStorageShare $share, UserStorageSetting $settings): bool
    {
        return $share->isAvailable() && $share->item && $share->owner && $share->owner->active
            && (int) $share->item->owner_id === (int) $share->owner_id
            && self::activeItem($share->item)
            && preg_match('/\A[a-f0-9]{64}\z/D', (string) $share->public_token)
            && ($share->share_type === 'email'
                ? $settings->allow_external_sharing && self::recipientEmail($share) !== null
                : $settings->allow_public_links && !($settings->require_public_share_password && !$share->password_hash));
    }

    private static function recipientEmail(UserStorageShare $share): ?string
    {
        $email = strtolower(trim((string) $share->recipient_email));
        return $share->share_type === 'email' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function emailSessionKey(string $email): string
    {
        return 'encore_share_recipient.' . hash('sha256', $email);
    }

    /**
     * A successful OTP proves mailbox ownership for this browser session, not
     * possession of a public token. Keep its original deadline and source grant.
     */
    public function rememberVerifiedEmail(Request $request, UserStorageShare $share, int $until): void
    {
        $email = self::recipientEmail($share);
        if ($email === null) return;
        if ($share->expires_at) $until = min($until, $share->expires_at->timestamp);
        if ($until <= now()->timestamp) return;

        $request->session()->put($this->emailSessionKey($email), [
            'share_id' => (int) $share->id,
            'version' => $share->access_version,
            'until' => $until,
        ]);
    }

    public function emailSessionReady(Request $request, UserStorageShare $share): bool
    {
        $email = self::recipientEmail($share);
        if ($email === null) return false;
        $proof = $request->session()->get($this->emailSessionKey($email));
        if (!is_array($proof) || ($proof['until'] ?? 0) <= now()->timestamp
            || empty($proof['share_id'])) return false;

        // A revoked, expired, or replaced originating grant invalidates this
        // proof. Each requested share is also checked independently by available().
        $source = $this->portalShares()->whereKey($proof['share_id'])->first();
        return $source && self::recipientEmail($source) === $email
            && $source->access_version === ($proof['version'] ?? null)
            && $this->portalShareAvailable($source, $this->settings());
    }

    /**
     * Called only for an authenticated email recipient. The recipient comes
     * from the verified share, never from user input or a public link.
     */
    public function recipientHistory(Request $request, UserStorageShare $share)
    {
        $email = self::recipientEmail($share);
        if ($email === null || !$this->emailSessionReady($request, $share)) return collect();

        $settings = $this->settings();
        if (!$settings->allow_external_sharing) return collect();

        return $this->portalShares()->where('share_type', 'email')
            ->whereRaw('LOWER(TRIM(recipient_email)) = ?', [$email])
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->filter(function (UserStorageShare $candidate) use ($email, $settings) {
                // SQL collations can be case/accent insensitive. Require exact
                // normalized mailbox equality in PHP as well.
                return self::recipientEmail($candidate) === $email
                    && $this->portalShareAvailable($candidate, $settings);
            })->values();
    }

    public static function activeItem(UserStorageItem $item): bool
    {
        $owner = (int) $item->owner_id;
        $visited = [];
        for ($cursor = $item; $cursor; $cursor = $cursor->parent) {
            if ((int) $cursor->owner_id !== $owner || $cursor->trashed_at || isset($visited[$cursor->id])
                || !self::safeRelative($cursor->relative_path)) {
                return false;
            }
            $visited[$cursor->id] = true;
            if ($cursor->parent_id && (!$cursor->parent || !$cursor->parent->is_directory
                || $cursor->relative_path !== $cursor->parent->relative_path . '/' . $cursor->name)) {
                return false;
            }
        }
        return true;
    }

    public static function safeRelative(string $path): bool
    {
        if ($path === '' || preg_match('/[\\\\\x00-\x1f:]/', $path)) return false;
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part[0] === '.') return false;
        }
        return true;
    }

    public function contains(UserStorageShare $share, UserStorageItem $item): bool
    {
        if ((int) $item->owner_id !== (int) $share->owner_id || !self::activeItem($item)) return false;
        $root = $share->item;
        if ((int) $root->id === (int) $item->id) return true;
        if (!$root->is_directory || strpos($item->relative_path, $root->relative_path . '/') !== 0) return false;
        for ($cursor = $item->parent; $cursor; $cursor = $cursor->parent) {
            if ((int) $cursor->id === (int) $root->id) return true;
        }
        return false;
    }

    public function invitation(UserStorageShare $share): bool
    {
        $recipient = $share->share_type === 'internal' ? optional($share->recipient)->email : $share->recipient_email;
        $settings = $this->settings();
        if (!$recipient || !$share->isAvailable() || !$share->item || !self::activeItem($share->item)
            || ($share->share_type === 'internal' && (!$settings->allow_internal_sharing || !optional($share->recipient)->active))
            || ($share->share_type === 'email' && !$settings->allow_external_sharing)) return false;
        try {
            $sent = email_Notify()->sendEmailFromTemplate(self::INVITATION, [
                'custom_email' => $recipient,
                'sender_name' => $share->owner->name,
                'item_name' => $share->item->name,
                'item_type' => $share->item->is_directory ? 'Folder' : 'File',
                'share_url' => $this->url($share),
                'expires_at' => $share->expires_at ? $share->expires_at->format('M j, Y H:i') : 'Never',
                'permission' => $share->allow_download ? 'View and download' : 'Preview only',
                'verification_required' => $share->share_type === 'email',
                'logo_url' => rtrim(config('app.url'), '/') . '/argon/img/encore/logo.png',
            ], ['restricted_recipient' => true]);
        } catch (Throwable $exception) {
            $sent = false;
        }
        if ($sent) $share->update(['invitation_sent_at' => now()]);
        $this->log($share, $sent ? 'invitation_sent' : 'invitation_failed');
        return $sent;
    }

    private function binding(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, config('app.key'));
    }

    private function digest(string $challenge, string $otp): string
    {
        // Keyed hashing prevents an offline enumeration of the six-digit
        // space by someone who only obtains the database.
        return hash_hmac('sha256', $challenge . ':' . $otp, config('app.key'));
    }

    public function sendCode(UserStorageShare $share, string $sessionId, string $ip): ?string
    {
        if ($share->share_type !== 'email' || !$share->recipient_email || !$share->isAvailable()) return null;
        $shareKey = 'storage-otp-share:' . $share->id;
        $ipKey = 'storage-otp-ip:' . hash('sha256', $ip);
        if (RateLimiter::tooManyAttempts($shareKey, 5) || RateLimiter::tooManyAttempts($ipKey, 15)) return null;
        $challenge = bin2hex(random_bytes(32));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = max(1, min(15, $this->settings()->share_otp_minutes));
        $created = DB::transaction(function () use ($share, $sessionId, $challenge, $code, $minutes) {
            $fresh = UserStorageShare::whereKey($share->id)->lockForUpdate()->first();
            if (!$fresh || !$fresh->isAvailable() || $fresh->access_version !== $share->access_version) return false;
            if (DB::table('user_storage_share_verifications')->where('share_id', $share->id)
                ->where('created_at', '>', now()->subHour())->count() >= 5) return false;
            $rows = DB::table('user_storage_share_verifications')->where('share_id', $share->id)
                ->where('session_binding', $this->binding($sessionId));
            if ((clone $rows)->where('created_at', '>', now()->subMinute())->exists()) return false;
            $rows->whereNull('consumed_at')->update(['consumed_at' => now()]);
            DB::table('user_storage_share_verifications')->insert([
                'share_id' => $share->id, 'challenge_id' => $challenge,
                'session_binding' => $this->binding($sessionId), 'otp_hash' => $this->digest($challenge, $code),
                'access_version' => $share->access_version, 'attempts' => 0,
                'expires_at' => now()->addMinutes($minutes), 'created_at' => now(), 'updated_at' => now(),
            ]);
            return true;
        });
        if (!$created) return null;
        RateLimiter::hit($shareKey, 3600);
        RateLimiter::hit($ipKey, 3600);
        try {
            $sent = email_Notify()->sendEmailFromTemplate(self::OTP, [
                'custom_email' => $share->recipient_email, 'otp_code' => $code,
                'expires_mins' => $minutes,
                'logo_url' => rtrim(config('app.url'), '/') . '/argon/img/encore/logo.png',
            ], ['restricted_recipient' => true]);
        } catch (Throwable $exception) {
            $sent = false;
        }
        if (!$sent) {
            DB::table('user_storage_share_verifications')->where('challenge_id', $challenge)->update(['consumed_at' => now()]);
        }
        $this->log($share, $sent ? 'otp_sent' : 'otp_delivery_failed');
        return $sent ? $challenge : null;
    }

    public function verifyCode(UserStorageShare $share, string $sessionId, string $challenge, string $code): bool
    {
        if ($share->share_type !== 'email' || !preg_match('/\A[0-9]{6}\z/D', $code)) return false;
        $limit = max(1, min(10, $this->settings()->share_otp_attempts));
        return DB::transaction(function () use ($share, $sessionId, $challenge, $code, $limit) {
            $fresh = UserStorageShare::whereKey($share->id)->lockForUpdate()->first();
            if (!$fresh || !$fresh->isAvailable() || $fresh->access_version !== $share->access_version) return false;
            $query = DB::table('user_storage_share_verifications')->where('share_id', $share->id)
                ->where('session_binding', $this->binding($sessionId))->where('challenge_id', $challenge);
            $row = $query->lockForUpdate()->first();
            if (!$row || $row->consumed_at || $row->attempts >= $limit || (int) $row->access_version !== $share->access_version
                || \Illuminate\Support\Carbon::parse($row->expires_at)->lte(now())) return false;
            $correct = hash_equals($row->otp_hash, $this->digest($challenge, $code));
            $changes = ['attempts' => $row->attempts + 1, 'updated_at' => now()];
            if ($correct || $changes['attempts'] >= $limit) $changes['consumed_at'] = now();
            if ($correct) $changes['verified_at'] = now();
            $query->update($changes);
            if ($correct) {
                $fresh->update(['email_verified_at' => now()]);
                $this->log($fresh, 'email_verified');
            }
            return $correct;
        });
    }

    public function log(UserStorageShare $share, string $action, ?UserStorageItem $item = null): void
    {
        DB::table('user_storage_share_access_logs')->insert([
            'share_id' => $share->id, 'item_id' => $item ? $item->id : $share->item_id,
            'owner_id' => $share->owner_id, 'action' => $action, 'created_at' => now(),
        ]);
    }

    public function accessed(UserStorageShare $share, UserStorageItem $item, string $action): void
    {
        $share->update(['last_accessed_at' => now()]);
        if ($action === 'downloaded') $share->increment('download_count');
        $this->log($share, $action, $item);
    }

    public function passwordMatches(UserStorageShare $share, string $password): bool
    {
        return !$share->password_hash || Hash::check($password, $share->password_hash);
    }
}
