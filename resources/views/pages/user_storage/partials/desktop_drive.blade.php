@if (config('user_storage.driver') === 'native')
<div class="modal fade cloud-modal encore-storage-modal" id="desktopDriveModal" tabindex="-1" role="dialog" aria-labelledby="desktopDriveTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="desktopDriveTitle"><i class="fas fa-desktop mr-2" aria-hidden="true"></i>{{ __('Connect Desktop Drive') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <div class="modal-body">
                @if (!config('user_storage.dav.enabled') || !class_exists(\Sabre\DAV\Server::class))
                    <div class="alert alert-warning">{{ __('Web Disk is unavailable. Contact your storage administrator.') }}</div>
                @elseif (!$profile->hasNativeWebDiskAccount())
                    <div class="alert alert-info">{{ __('Your Web Disk account has not been created or has been revoked. Ask your storage administrator to create dedicated desktop credentials.') }}</div>
                @elseif ($profile->status !== 'enabled')
                    <div class="alert alert-warning">{{ __('Your storage profile is not enabled. Contact your administrator.') }}</div>
                @else
                    <p class="mb-3">{{ __('Open your personal drive and authorized Encore Media folders directly from your computer. Use your Web Disk password, not your website password.') }}</p>
                    <div class="cloud-field">
                        <label for="desktopDriveUrl">{{ __('Server address') }}</label>
                        <input id="desktopDriveUrl" type="text" value="{{ rtrim(url('/dav'), '/') . '/' }}" readonly>
                        <button type="button" class="cloud-secondary mt-2" id="copyDesktopDriveUrl"><i class="fas fa-copy mr-1" aria-hidden="true"></i>{{ __('Copy address') }}</button>
                    </div>
                    <div class="cloud-field">
                        <label for="desktopDriveUsername">{{ __('Web Disk username') }}</label>
                        <input id="desktopDriveUsername" type="text" value="{{ $profile->web_disk_username }}" readonly>
                    </div>
                    @php
                        $encorediskDesktopUrl = null;
                        if ($profile->hasManagedEncorediskAccount() && $profile->encoredisk_state === 'active') {
                            try {
                                $encorediskService = app(\App\Services\EncorediskService::class);
                                if ($encorediskService->selected() && hash_equals((string) $profile->encoredisk_fingerprint, $encorediskService->fingerprint())) {
                                    $encorediskDesktopUrl = $encorediskService->connectionUrl();
                                }
                            } catch (\Throwable $exception) {}
                        }
                    @endphp
                    @if ($encorediskDesktopUrl)
                        <hr>
                        <h6>{{ __('Encoredisk direct connection (personal drive only)') }}</h6>
                        <div class="cloud-field"><label for="encorediskDesktopUrl">{{ __('Alternative server address') }}</label><input id="encorediskDesktopUrl" type="text" value="{{ $encorediskDesktopUrl }}" readonly></div>
                        <div class="cloud-field"><label for="encorediskDesktopUsername">{{ __('Encoredisk username') }}</label><input id="encorediskDesktopUsername" type="text" value="{{ $profile->encoredisk_account }}" readonly></div>
                        <p class="small text-muted">{{ __('Use the same Web Disk password. This endpoint does not include Encore Media or EC sharing permissions.') }} {{ $profile->encoredisk_access === 'read_only' ? __('Read only') : __('Read & write') }}</p>
                    @endif
                    <p class="text-muted small">{{ __('Your administrator provides the Web Disk password. If you forget it, request a reset. It cannot be retrieved.') }}</p>
                    <p class="mb-2"><strong>{{ __('Access') }}:</strong> {{ $profile->web_disk_access === 'read_only' ? __('Read only') : __('Read & write') }}</p>
                    <hr>
                    <h6><i class="fab fa-windows mr-1" aria-hidden="true"></i>{{ __('Windows — This PC') }}</h6>
                    <ol class="pl-3 mb-3">
                        <li>{{ __('Open File Explorer, right-click This PC and select Map network drive.') }}</li>
                        <li>{{ __('Choose an unused drive letter (for example Z:) and paste the server address.') }}</li>
                        <li>{{ __('Select Reconnect at sign-in, then Finish. Use your Web Disk username and password when prompted.') }}</li>
                    </ol>
                    <p class="small text-muted">{{ __('If the WebClient service is unavailable or large transfers fail, use a compatible WebDAV drive client such as Rclone with WinFsp. Server upload limits and quotas still apply.') }}</p>
                    <h6><i class="fab fa-apple mr-1" aria-hidden="true"></i>{{ __('macOS — Finder') }}</h6>
                    <ol class="pl-3 mb-0">
                        <li>{{ __('Open Finder and press Command + K.') }}</li>
                        <li>{{ __('Paste the server address and click Connect.') }}</li>
                        <li>{{ __('Select Registered User and enter your Web Disk credentials.') }}</li>
                    </ol>
                    @if (!request()->isSecure() && !config('user_storage.dav.allow_http'))
                        <p class="text-danger small mt-3 mb-0">{{ __('Use the HTTPS deployment address for desktop access. WebDAV rejects unencrypted requests.') }}</p>
                    @endif
                @endif
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Close') }}</button></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('copyDesktopDriveUrl');
    if (!button) return;
    button.addEventListener('click', function () {
        var input = document.getElementById('desktopDriveUrl');
        input.select();
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(function () {
                button.textContent = @json(__('Copied'));
            }).catch(function () { input.focus(); input.select(); });
        }
    });
});
</script>
@endif
