@if (config('user_storage.dav.enabled'))
    <details class="alert alert-info mb-3">
        <summary class="font-weight-bold">{{ __('Connect from your PC') }}</summary>
        <p class="mt-2 mb-1">{{ __('Add this WebDAV address in your desktop file client to access My Drive and the Encore Media folders shared with you.') }}</p>
        <p class="mb-1"><strong>{{ __('Server') }}:</strong> <code>{{ url('/dav') }}/</code></p>
        <p class="mb-1"><strong>{{ __('Username') }}:</strong> {{ auth()->user()->email }}</p>
        <p class="mb-1">{{ __('Use your Encore Cloud password. This connection uses your website sharing permissions. It is separate from the cPanel Web Disk connection.') }}</p>
        <p class="mb-0">{{ __('Choose WebDAV over HTTPS in your client. In Windows File Explorer, use This PC → Add a network location. If Windows cannot connect, use a WebDAV client. Keep your existing personal Web Disk connection until the new connection has been verified.') }}</p>
    </details>
@endif
