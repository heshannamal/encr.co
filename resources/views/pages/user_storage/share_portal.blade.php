@extends('pages.user_storage.partials.share_layout')

@section('status')
    @if ($unlocked && $share->share_type === 'email')
        <span class="pill verified"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg>Email verified</span>
    @elseif ($unlocked)
        <span class="pill neutral"><svg class="icon" aria-hidden="true"><use href="#i-link"/></svg>Shared link</span>
    @else
        <span class="pill neutral"><svg class="icon" aria-hidden="true"><use href="#i-lock"/></svg>Protected access</span>
    @endif
@endsection

@if ($unlocked)
    @section('navigation')
        <div class="nav-label">Shared storage</div>
        <nav class="side-nav" aria-label="Shared storage">
            <a class="side-link active" href="{{ $baseUrl }}" aria-current="page"><svg class="icon" aria-hidden="true"><use href="#i-folder"/></svg>Shared item</a>
            @if ($share->share_type === 'email')
                <a class="side-link" href="#shared-history"><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg>Shared with you <span class="side-count">{{ $history->count() }}</span></a>
            @endif
        </nav>
    @endsection
@endif

@section('content')
@if (!$unlocked)
    <div class="locked-wrap">
        <section class="panel locked" aria-labelledby="verificationTitle">
            <div class="type-icon large folder"><svg class="icon" aria-hidden="true"><use href="{{ $emailReady ? '#i-lock' : '#i-mail' }}"/></svg></div>
            <div class="eyebrow">Secure access</div>
            <h1 id="verificationTitle">{{ $emailReady ? 'Password protected' : 'Verify your email' }}</h1>
            @if (!$emailReady)
                <p>This shared item is restricted to <span class="recipient">{{ $maskedEmail }}</span>. Confirm access with a one-time verification code sent to that address.</p>
            @else
                <p>This shared item is password protected. Enter the password provided by the file owner to continue.</p>
            @endif
            @if ($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
            @if (session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
            @if (!$emailReady)
                @if ($challenge)
                    <form method="POST" action="{{ $baseUrl }}/verify">
                        @csrf
                        <label for="otp">Enter the six-digit code</label>
                        <input class="field code" id="otp" name="otp_code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="000000" required autofocus>
                        <button class="control primary full" type="submit">Verify and continue <svg class="icon" aria-hidden="true"><use href="#i-right"/></svg></button>
                    </form>
                @endif
                <form method="POST" action="{{ $baseUrl }}/send-code">
                    @csrf
                    <button class="control {{ $challenge ? '' : 'primary' }} full" type="submit"><svg class="icon" aria-hidden="true"><use href="#i-mail"/></svg>{{ $challenge ? 'Resend code' : 'Send verification code' }}</button>
                </form>
            @else
                <form method="POST" action="{{ $baseUrl }}/unlock">
                    @csrf
                    <label for="password">Share password</label>
                    <input class="field" id="password" type="password" name="password" autocomplete="off" required autofocus placeholder="Enter shared password">
                    <button class="control primary full" type="submit"><svg class="icon" aria-hidden="true"><use href="#i-lock"/></svg>Unlock shared item</button>
                </form>
            @endif
            <p class="lock-note"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg>No Encore Cloud account required.</p>
        </section>
    </div>
@else
    @php
        $fileType = static function ($entry) {
            if ($entry->is_directory) return 'folder';
            $ext = strtolower((string) $entry->extension);
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','bmp','heic','avif','tif','tiff'], true)) return 'image';
            if ($ext === 'pdf') return 'pdf';
            if (in_array($ext, ['mp4','webm','mov','avi','mkv','m4v'], true)) return 'video';
            if (in_array($ext, ['mp3','wav','ogg','m4a','flac'], true)) return 'audio';
            if (in_array($ext, ['zip','rar','7z','tar','gz'], true)) return 'archive';
            return 'file';
        };
        $formatSize = static function ($bytes) {
            $size = max(0, (float) $bytes);
            $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            $unit = 0;
            while ($size >= 1024 && $unit < count($units) - 1) { $size /= 1024; $unit++; }
            return number_format($size, $unit === 0 ? 0 : 1) . ' ' . $units[$unit];
        };
        $currentType = $fileType($item);
        $folderCount = $children->where('is_directory', true)->count();
        $fileCount = $children->count() - $folderCount;
    @endphp
    <section class="panel hero" aria-labelledby="itemTitle">
        <div class="eyebrow">{{ $item->is_directory ? 'Shared folder' : 'Shared file' }}</div>
        <div class="hero-row">
            <div class="hero-identity">
                <div class="type-icon large {{ $currentType }}"><svg class="icon" aria-hidden="true"><use href="#i-{{ $currentType === 'pdf' ? 'file' : $currentType }}"/></svg></div>
                <div class="hero-text">
                    <h1 id="itemTitle">{{ $item->name }}</h1>
                    <p class="owner-line">Shared by <strong>{{ $share->owner->name }}</strong></p>
                </div>
            </div>
            @if ($share->allow_download && (!$item->is_directory || $allowFolderDownload))
                <a class="control primary" href="{{ $baseUrl }}/download/{{ $item->id }}"><svg class="icon" aria-hidden="true"><use href="#i-download"/></svg>{{ $item->is_directory ? 'Download ZIP' : 'Download file' }}</a>
            @endif
        </div>
        <div class="hero-meta">
            <span class="pill {{ $share->allow_download ? 'verified' : 'neutral' }}"><svg class="icon" aria-hidden="true"><use href="{{ $share->allow_download ? '#i-download' : '#i-eye' }}"/></svg>{{ $share->allow_download ? 'View and download' : 'Preview only' }}</span>
            <span class="meta-part"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>{{ $share->expires_at ? 'Expires ' . $share->expires_at->format('M j, Y') : 'No expiry' }}</span>
            <span class="meta-part"><svg class="icon" aria-hidden="true"><use href="{{ $share->share_type === 'email' ? '#i-lock' : '#i-link' }}"/></svg>{{ $share->share_type === 'email' ? 'Email-restricted access' : 'Anyone with the link' }}</span>
            @if (!$item->is_directory)<span class="meta-part">{{ strtoupper($item->extension ?: 'File') }} &middot; {{ $formatSize($item->size) }}</span>@endif
        </div>
    </section>

    <section class="panel browser" aria-labelledby="browserTitle">
        <div class="browser-top">
            <nav class="breadcrumbs" aria-label="Folder breadcrumb">
                <svg class="icon" aria-hidden="true"><use href="#i-folder"/></svg>
                @foreach ($breadcrumbs as $crumb)
                    @if (!$loop->first)<svg class="icon" aria-hidden="true"><use href="#i-right"/></svg>@endif
                    @if ($loop->last)<strong aria-current="page">{{ $crumb->name }}</strong>
                    @else<a href="{{ $baseUrl }}?item={{ $crumb->id }}">{{ $crumb->name }}</a>@endif
                @endforeach
            </nav>
            @if ($item->is_directory)
                <div class="section-heading">
                    <h2 id="browserTitle">Folder contents</h2>
                    <span class="count-text" id="entryCount" aria-live="polite">{{ $folderCount }} {{ $folderCount === 1 ? 'folder' : 'folders' }} &middot; {{ $fileCount }} {{ $fileCount === 1 ? 'file' : 'files' }}</span>
                </div>
                <div class="toolbar" id="browserTools" hidden>
                    <label class="search"><svg class="icon" aria-hidden="true"><use href="#i-search"/></svg><input id="searchEntries" type="search" autocomplete="off" aria-label="Search this folder" placeholder="Search this folder..."></label>
                    <div class="view-controls" role="group" aria-label="File layout">
                        <button class="view-button" type="button" id="gridView" aria-pressed="true" title="Grid view"><svg class="icon" aria-hidden="true"><use href="#i-grid"/></svg>Grid</button>
                        <button class="view-button" type="button" id="listView" aria-pressed="false" title="List view"><svg class="icon" aria-hidden="true"><use href="#i-list"/></svg>List</button>
                    </div>
                </div>
            @else
                <div class="section-heading">
                    <h2 id="browserTitle">File preview</h2>
                    @if ($previewable)<span class="pill neutral"><svg class="icon" aria-hidden="true"><use href="#i-eye"/></svg>Preview</span>@endif
                </div>
            @endif
        </div>
        @if ($item->is_directory)
            <div class="entries" id="entries">
                @forelse ($children as $child)
                    @php $type = $fileType($child); @endphp
                    <article class="entry" data-entry>
                        <a class="entry-link" href="{{ $baseUrl }}?item={{ $child->id }}">
                            <span class="type-icon {{ $type }}"><svg class="icon" aria-hidden="true"><use href="#i-{{ $type === 'pdf' ? 'file' : $type }}"/></svg></span>
                            <span class="entry-info">
                                <strong class="entry-name">{{ $child->name }}</strong>
                                <span class="entry-detail">{{ $child->is_directory ? 'Folder' : strtoupper($child->extension ?: 'File') . ' · ' . $formatSize($child->size) }}</span>
                            </span>
                        </a>
                        <div class="entry-footer">
                            <span class="modified">{{ $child->filesystem_modified_at ? $child->filesystem_modified_at->format('M j, Y') : '—' }}</span>
                            @if ($share->allow_download && (!$child->is_directory || $allowFolderDownload))
                                <a class="control icon-button" href="{{ $baseUrl }}/download/{{ $child->id }}" aria-label="Download {{ $child->name }}" title="{{ $child->is_directory ? 'Download ZIP' : 'Download file' }}"><svg class="icon" aria-hidden="true"><use href="#i-download"/></svg></a>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="empty"><div class="type-icon large folder"><svg class="icon" aria-hidden="true"><use href="#i-folder"/></svg></div><h3>This folder is empty</h3><p>Newly shared files will appear here when available.</p></div>
                @endforelse
                <div class="empty" id="noMatches" hidden><div class="type-icon large"><svg class="icon" aria-hidden="true"><use href="#i-search"/></svg></div><h3>No matching items</h3><p>Try a different file or folder name.</p></div>
            </div>
        @else
            <div class="preview-body">
                @if ($previewable)
                    <div class="preview-stage">
                        @if (in_array($previewMime, ['image/jpeg','image/png','image/gif','image/webp','image/bmp']))
                            <img class="media" src="{{ $baseUrl }}/preview/{{ $item->id }}" alt="{{ $item->name }}">
                        @elseif (in_array($previewMime, ['video/mp4','video/webm']))
                            <video class="media" controls preload="metadata" src="{{ $baseUrl }}/preview/{{ $item->id }}"></video>
                        @elseif (in_array($previewMime, ['audio/mpeg','audio/ogg','audio/wav']))
                            <audio class="media" controls preload="metadata" src="{{ $baseUrl }}/preview/{{ $item->id }}"></audio>
                        @else
                            <iframe class="preview-frame" sandbox src="{{ $baseUrl }}/preview/{{ $item->id }}" title="File preview"></iframe>
                        @endif
                    </div>
                    <div class="preview-caption">
                        <span>{{ strtoupper($item->extension ?: 'File') }} &middot; {{ $formatSize($item->size) }}</span>
                        <a href="{{ $baseUrl }}/preview/{{ $item->id }}" target="_blank" rel="noopener noreferrer">Open preview in a new tab <svg class="icon" aria-hidden="true"><use href="#i-open"/></svg></a>
                    </div>
                @else
                    <div class="empty"><div class="type-icon large {{ $currentType }}"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg></div><h3>Preview unavailable</h3><p>{{ $share->allow_download ? 'Download the file to open it on your device.' : 'Ask the sender for download access.' }}</p></div>
                @endif
            </div>
        @endif
    </section>

    @if ($share->share_type === 'email')
        <section class="panel history" id="shared-history" aria-labelledby="sharedHistoryTitle">
            <div class="section-heading history-heading">
                <div class="history-title">
                    <span class="type-icon folder"><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg></span>
                    <div><h2 id="sharedHistoryTitle">Shared with you</h2><p>All available files and folders shared with {{ $maskedEmail }}.</p></div>
                </div>
                <span class="pill neutral">{{ $history->count() }} {{ $history->count() === 1 ? 'item' : 'items' }}</span>
            </div>
            <div class="history-list">
                @forelse ($history as $entry)
                    <div class="history-item {{ $entry['current'] ? 'current' : '' }}">
                        <span class="type-icon {{ $entry['locked'] || $entry['type'] === 'Folder' ? 'folder' : 'file' }}"><svg class="icon" aria-hidden="true"><use href="{{ $entry['locked'] ? '#i-lock' : ($entry['type'] === 'Folder' ? '#i-folder' : '#i-file') }}"/></svg></span>
                        <div class="history-info">
                            @if ($entry['current'])<span class="history-current">Currently viewing</span>@endif
                            <strong>{{ $entry['name'] }}</strong>
                            <small>{{ $entry['type'] }} &middot; Shared by {{ $entry['owner'] }}{{ $entry['date'] ? ' · ' . $entry['date'] : '' }}</small>
                            <small>{{ $entry['locked'] ? 'Password required' : ($entry['allow_download'] ? 'View and download' : 'Preview only') }} &middot; {{ $entry['expires'] ? 'Expires ' . $entry['expires'] : 'No expiry' }}</small>
                        </div>
                        <a class="control {{ $entry['current'] ? '' : 'primary' }}" href="{{ $entry['url'] }}">{{ $entry['locked'] ? 'Unlock' : 'Open' }} <svg class="icon" aria-hidden="true"><use href="#i-right"/></svg></a>
                    </div>
                @empty
                    <div class="empty"><h3>No currently available items</h3><p>Other shared items will appear here when available.</p></div>
                @endforelse
            </div>
        </section>
    @endif
@endif
@endsection

@section('scripts')
<script>
    (function () {
        var entries = document.getElementById('entries');
        if (!entries) return;
        var rows = Array.prototype.slice.call(entries.querySelectorAll('[data-entry]'));
        var grid = document.getElementById('gridView');
        var list = document.getElementById('listView');
        var search = document.getElementById('searchEntries');
        var count = document.getElementById('entryCount');
        var noMatches = document.getElementById('noMatches');
        var defaultCount = count.textContent;
        function setView(isList) {
            entries.classList.toggle('list', isList);
            grid.setAttribute('aria-pressed', isList ? 'false' : 'true');
            list.setAttribute('aria-pressed', isList ? 'true' : 'false');
        }
        grid.addEventListener('click', function () { setView(false); });
        list.addEventListener('click', function () { setView(true); });
        search.addEventListener('input', function () {
            var query = search.value.trim().toLocaleLowerCase();
            var shown = 0;
            rows.forEach(function (row) {
                var name = row.querySelector('.entry-name').textContent.toLocaleLowerCase();
                var match = name.indexOf(query) !== -1;
                row.hidden = !match;
                if (match) shown++;
            });
            noMatches.hidden = !query || shown !== 0 || rows.length === 0;
            count.textContent = query ? shown + ' of ' + rows.length + ' items' : defaultCount;
        });
        document.getElementById('browserTools').hidden = false;
    })();
</script>
@endsection
