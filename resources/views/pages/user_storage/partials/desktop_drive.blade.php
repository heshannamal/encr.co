@if (config('user_storage.driver') === 'native')
<div class="modal fade cloud-modal encore-storage-modal" id="desktopDriveModal" tabindex="-1" role="dialog" aria-labelledby="desktopDriveTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="desktopDriveTitle"><i class="fas fa-desktop mr-2" aria-hidden="true"></i>{{ __('Connect Desktop Drive') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <div class="modal-body">
                @php
                    $desktopUrl = null;
                    if ($profile->hasManagedEncorediskAccount() && $profile->encoredisk_state === 'active' && $profile->web_disk_enabled) {
                        try {
                            $provider = app(\App\Services\EncorediskService::class);
                            if (hash_equals((string) $profile->encoredisk_fingerprint, $provider->fingerprint())
                                && \Illuminate\Support\Facades\DB::connection()->getDatabaseName() === config('user_storage.encoredisk.database_name')) {
                                $desktopUrl = $provider->connectionUrl();
                            }
                        } catch (\Throwable $exception) {}
                    }
                @endphp
                @if ($profile->status !== 'enabled')
                    <div class="alert alert-warning">{{ __('Your storage profile is not enabled. Contact your administrator.') }}</div>
                @elseif (!$desktopUrl)
                    <div class="alert alert-info">{{ __('Your Webuzo Web Disk account is not ready. Ask your storage administrator to create or verify it.') }}</div>
                @else
                    <p class="mb-3">{{ __('Connect your personal drive from your computer using your Webuzo Web Disk username and password, not your EC website password.') }}</p>
                    <div class="cloud-field">
                        <label for="desktopDriveUrl">{{ __('Server address') }}</label>
                        <input id="desktopDriveUrl" type="text" value="{{ $desktopUrl }}" readonly>
                        <button type="button" class="cloud-secondary mt-2" id="copyDesktopDriveUrl"><i class="fas fa-copy mr-1" aria-hidden="true"></i>{{ __('Copy address') }}</button>
                    </div>
                    <div class="cloud-field">
                        <label for="desktopDriveUsername">{{ __('Web Disk username') }}</label>
                        <input id="desktopDriveUsername" type="text" value="{{ $profile->encoredisk_account }}" readonly>
                    </div>
                    <p class="text-muted small">{{ __('Your administrator provides the Web Disk password. If you forget it, request a reset. It cannot be retrieved.') }}</p>
                    <p class="mb-2"><strong>{{ __('Access') }}:</strong> {{ $profile->encoredisk_access === 'read_write' ? __('Read & write') : __('Read only') }}</p>
                    <p class="small text-muted">{{ __('Encore Media and shared items remain available through Encore Cloud website. Direct desktop access is personal storage only.') }}</p>
                    <hr>
                    <h6><i class="fab fa-windows mr-1" aria-hidden="true"></i>{{ __('Windows — This PC') }}</h6>
                    <ol class="pl-3 mb-3">
                        <li>{{ __('Open File Explorer, right-click This PC and select Map network drive.') }}</li>
                        <li>{{ __('Choose an unused drive letter (for example Z:) and paste the server address.') }}</li>
                        <li>{{ __('Select Reconnect at sign-in, then Finish. Use your Web Disk username and password when prompted.') }}</li>
                    </ol>
                    <p class="small text-muted">{{ __('If the WebClient service is unavailable or large transfers fail, use a compatible WebDAV drive client such as Rclone with WinFsp. Webuzo server limits and permissions apply.') }}</p>
                    <h6><i class="fab fa-apple mr-1" aria-hidden="true"></i>{{ __('macOS — Finder') }}</h6>
                    <ol class="pl-3 mb-0">
                        <li>{{ __('Open Finder and press Command + K.') }}</li>
                        <li>{{ __('Paste the server address and click Connect.') }}</li>
                        <li>{{ __('Select Registered User and enter your Web Disk credentials.') }}</li>
                    </ol>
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
