<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Encore Cloud | Secure file sharing</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f2f5fa;color:#20243b;font:15px Arial,sans-serif}a{color:#5144df;text-decoration:none}button,input{font:inherit}header{background:#20242a;color:white;padding:22px 5%;display:flex;justify-content:space-between;align-items:center}header strong{font-size:19px;letter-spacing:.6px}header span{font-size:12px;color:#c7c9d0}main{max-width:1100px;margin:36px auto;padding:0 20px}.panel{background:#fff;border:1px solid #e0e5ef;border-radius:18px;box-shadow:0 10px 35px #1d254b0b;padding:28px}.locked{max-width:470px;margin:70px auto;text-align:center}.symbol{display:inline-grid;place-items:center;width:62px;height:62px;background:#efedff;color:#5144df;font-size:32px;border-radius:16px;margin:0 0 12px}h1{font-size:27px;margin:10px 0;overflow-wrap:anywhere}p,.muted{color:#667087;line-height:1.55}.control{display:inline-flex;align-items:center;justify-content:center;padding:11px 17px;border:1px solid #dfe4ef;border-radius:9px;background:#fff;color:#323955;font-weight:700;cursor:pointer}.primary{background:#5144df;border-color:#5144df;color:white}.full{width:100%}input{width:100%;padding:14px;border:1px solid #dfe4ef;border-radius:9px;margin:8px 0 14px;color:#20243b}.code{font-size:24px;text-align:center;letter-spacing:8px}.error,.success{padding:12px;background:#fff1f2;color:#a62738;border-radius:10px;margin:12px 0}.success{background:#eff9f2;color:#216b42}.toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:16px 0}.breadcrumbs{display:flex;gap:8px;flex-wrap:wrap;font-size:13px;overflow-wrap:anywhere}.entries{display:grid;grid-template-columns:repeat(auto-fill,minmax(215px,1fr));gap:13px}.entries.list{display:flex;flex-direction:column}.entry{border:1px solid #e0e5ef;border-radius:12px;padding:15px;display:flex;gap:10px;align-items:center;min-width:0}.entry .symbol{width:40px;height:40px;font-size:20px;margin:0;flex:none}.entry-content{flex:1;min-width:0;overflow-wrap:anywhere}.entry-content small{display:block;color:#667087;margin-top:5px}.entry-action{font-size:12px;padding:8px}.preview{display:block;width:100%;height:68vh;border:1px solid #e0e5ef;border-radius:12px;margin-top:15px}.media{display:block;max-width:100%;max-height:68vh;margin:16px auto;border-radius:10px}footer{text-align:center;font-size:12px;color:#667087;margin:28px 0}form{margin:14px 0}button:focus-visible,a:focus-visible,input:focus-visible{outline:3px solid #b7aefa;outline-offset:2px}@media(max-width:600px){main{margin:16px auto;padding:0 12px}.panel{padding:19px}.locked{margin:28px auto}.entries{grid-template-columns:1fr}.preview{height:60vh}}
        .share-history{margin-top:20px}
        .history-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:16px}
        .history-heading h2{font-size:20px;margin:0 0 5px}
        .history-heading p{margin:0;font-size:13px}
        .history-count{background:#efedff;color:#5144df;border-radius:20px;padding:6px 11px;font-size:12px;font-weight:700}
        .history-list{display:grid;gap:9px}
        .history-item{display:flex;align-items:center;gap:12px;border:1px solid #e0e5ef;border-radius:11px;padding:13px;min-width:0}
        .history-item.current{background:#f7f6ff;border-color:#d5d0ff}
        .history-item .symbol{width:40px;height:40px;font-size:20px;margin:0;flex:none}
        .history-info{flex:1;min-width:0;overflow-wrap:anywhere}
        .history-info strong{font-size:14px;display:block}
        .history-info small{font-size:12px;color:#667087;display:block;line-height:1.5;margin-top:3px}
        .history-item .control{flex:none;font-size:12px;padding:9px 12px}
        .history-current{font-size:11px;color:#5144df;font-weight:700}
        @media(max-width:600px){.history-item{flex-wrap:wrap;gap:8px;padding:11px}.history-info{flex:1 1 150px}.history-item .control{margin-left:auto}}
    </style>
</head>
<body>
<header><strong>ENCORE CLOUD</strong><span>Secure file sharing</span></header>
<main>
@if (!$unlocked)
    <section class="panel locked">
        <div class="symbol" aria-hidden="true">&#128274;</div>
        <h1>{{ $emailReady ? 'Password protected' : 'Verify your email' }}</h1>
        @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
        @if (session('success'))<div class="success" role="status">{{ session('success') }}</div>@endif
        @if (!$emailReady)
            <p>This item is restricted to {{ $maskedEmail }}. Request a verification code sent to that address.</p>
            @if ($challenge)
                <form method="POST" action="{{ $baseUrl }}/verify">
                    @csrf
                    <label for="otp">Enter the six-digit code</label>
                    <input class="code" id="otp" name="otp_code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required autofocus>
                    <button class="control primary full" type="submit">Verify and continue</button>
                </form>
            @endif
            <form method="POST" action="{{ $baseUrl }}/send-code">
                @csrf
                <button class="control {{ $challenge ? '' : 'primary' }} full" type="submit">{{ $challenge ? 'Resend code' : 'Send verification code' }}</button>
            </form>
        @else
            <p>Enter the password provided by the file owner.</p>
            <form method="POST" action="{{ $baseUrl }}/unlock">
                @csrf
                <label for="password">Share password</label>
                <input id="password" type="password" name="password" autocomplete="off" required>
                <button class="control primary full" type="submit">Unlock shared item</button>
            </form>
        @endif
        <p class="muted">No Encore Cloud account required.</p>
    </section>
@else
    <section class="panel">
        <div class="muted">Shared by {{ $share->owner->name }}</div>
        <h1>{{ $item->name }}</h1>
        <div class="breadcrumbs">
            @foreach ($breadcrumbs as $crumb)
                @if (!$loop->first)<span>/</span>@endif
                @if ($loop->last)<strong>{{ $crumb->name }}</strong>
                @else<a href="{{ $baseUrl }}?item={{ $crumb->id }}">{{ $crumb->name }}</a>@endif
            @endforeach
        </div>
        <div class="toolbar">
            <span class="muted">{{ $share->allow_download ? 'View and download' : 'Preview only' }} &middot; {{ $share->expires_at ? 'Expires ' . $share->expires_at->format('M j, Y') : 'No expiry' }}</span>
            <div>
                @if ($item->is_directory)
                    <button type="button" class="control" id="toggleView" aria-pressed="false">List view</button>
                @endif
                @if ($share->allow_download && (!$item->is_directory || $allowFolderDownload))
                    <a class="control primary" href="{{ $baseUrl }}/download/{{ $item->id }}">{{ $item->is_directory ? 'Download ZIP' : 'Download file' }}</a>
                @endif
            </div>
        </div>
        @if ($item->is_directory)
            <div class="entries" id="entries">
                @forelse ($children as $child)
                    <div class="entry">
                        <span class="symbol" aria-hidden="true">{{ $child->is_directory ? '▣' : '▤' }}</span>
                        <a class="entry-content" href="{{ $baseUrl }}?item={{ $child->id }}">
                            <strong>{{ $child->name }}</strong>
                            <small>{{ $child->is_directory ? 'Folder' : strtoupper($child->extension ?: 'File') . ' · ' . number_format($child->size / 1024, 1) . ' KB' }}</small>
                        </a>
                        @if ($share->allow_download && (!$child->is_directory || $allowFolderDownload))
                            <a class="control entry-action" href="{{ $baseUrl }}/download/{{ $child->id }}" aria-label="Download {{ $child->name }}">↓</a>
                        @endif
                    </div>
                @empty
                    <p>This folder is empty.</p>
                @endforelse
            </div>
        @elseif ($previewable)
            @if (in_array($previewMime, ['image/jpeg','image/png','image/gif','image/webp','image/bmp']))
                <img class="media" src="{{ $baseUrl }}/preview/{{ $item->id }}" alt="{{ $item->name }}">
            @elseif (in_array($previewMime, ['video/mp4','video/webm']))
                <video class="media" controls preload="metadata" src="{{ $baseUrl }}/preview/{{ $item->id }}"></video>
            @elseif (in_array($previewMime, ['audio/mpeg','audio/ogg','audio/wav']))
                <audio class="media" controls preload="metadata" src="{{ $baseUrl }}/preview/{{ $item->id }}"></audio>
            @else
                <iframe class="preview" sandbox src="{{ $baseUrl }}/preview/{{ $item->id }}" title="File preview"></iframe>
                <p><a href="{{ $baseUrl }}/preview/{{ $item->id }}" target="_blank" rel="noopener noreferrer">Open preview in a new tab</a></p>
            @endif
        @else
            <p>Preview is not available for this file type. {{ $share->allow_download ? 'Use Download file to open it on your device.' : 'Ask the sender for download access.' }}</p>
        @endif
    </section>
    @if ($share->share_type === 'email')
        <section class="panel share-history" aria-labelledby="sharedHistoryTitle">
            <div class="history-heading">
                <div>
                    <h2 id="sharedHistoryTitle">Shared with you</h2>
                    <p>All available files and folders shared with {{ $maskedEmail }}.</p>
                </div>
                <span class="history-count">{{ $history->count() }} {{ $history->count() === 1 ? 'item' : 'items' }}</span>
            </div>
            <div class="history-list">
                @forelse ($history as $entry)
                    <div class="history-item {{ $entry['current'] ? 'current' : '' }}">
                        <span class="symbol" aria-hidden="true">{{ $entry['locked'] ? '🔒' : ($entry['type'] === 'Folder' ? '▣' : '▤') }}</span>
                        <div class="history-info">
                            <strong>{{ $entry['name'] }}</strong>
                            <small>{{ $entry['type'] }} &middot; Shared by {{ $entry['owner'] }}{{ $entry['date'] ? ' · ' . $entry['date'] : '' }}</small>
                            <small>{{ $entry['locked'] ? 'Password required' : ($entry['allow_download'] ? 'View and download' : 'Preview only') }} &middot; {{ $entry['expires'] ? 'Expires ' . $entry['expires'] : 'No expiry' }}</small>
                            @if ($entry['current'])<span class="history-current">Currently viewing</span>@endif
                        </div>
                        <a class="control {{ $entry['current'] ? '' : 'primary' }}" href="{{ $entry['url'] }}">{{ $entry['locked'] ? 'Unlock' : 'Open' }}</a>
                    </div>
                @empty
                    <p class="muted">No currently available items.</p>
                @endforelse
            </div>
        </section>
    @endif
@endif
<footer>Encore Custom &middot; Encore Cloud</footer>
</main>
<script>
    var toggle = document.getElementById('toggleView');
    if (toggle) toggle.addEventListener('click', function () {
        var list = document.getElementById('entries').classList.toggle('list');
        toggle.textContent = list ? 'Grid view' : 'List view';
        toggle.setAttribute('aria-pressed', list ? 'true' : 'false');
    });
</script>
</body>
</html>
