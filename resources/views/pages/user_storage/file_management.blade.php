@extends('layouts.app', ['activePage' => 'user_storage_file_management', 'titlePage' => __('Encore Cloud')])

@section('order-header')
    <span>Encore Cloud</span>
@endsection

@section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="{{ __('Back to home') }}">
        <i class="fas fa-arrow-left mr-2"></i>{{ __('BACK TO HOME') }}
    </a>
@endsection

@section('content')
@php
    $formatBytes = function ($bytes) {
        $bytes = max(0, (int) $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
        return number_format($bytes / pow(1024, $power), $power > 1 ? 2 : 0) . ' ' . $units[$power];
    };
    $queryUrl = function (array $changes) {
        $query = array_merge(request()->query(), $changes);
        foreach ($query as $key => $value) {
            if ($value === null || $value === '') unset($query[$key]);
        }
        unset($query['page']);
        return route('user-storage.file-management', $query);
    };
    $modeTitles = [
        'large' => __('Large Drive Files'),
        'duplicates' => __('Duplicate Files'),
        'stale' => __('Stale Files'),
    ];
    $modeDescriptions = [
        'large' => __('Free up storage by finding large files that you no longer need.'),
        'duplicates' => __('Review exact duplicates detected from matching SHA-256 checksums.'),
        'stale' => __('Review files that have not been opened or modified for at least 180 days.'),
    ];
    $categoryMeta = [
        'images' => ['label' => __('Photos & Images'), 'color' => '#4338ca'],
        'videos' => ['label' => __('Videos'), 'color' => '#0f9b8e'],
        'documents' => ['label' => __('Documents'), 'color' => '#f5b942'],
        'archives' => ['label' => __('Archives'), 'color' => '#b79cf0'],
        'other' => ['label' => __('Other'), 'color' => '#9ca0b4'],
    ];
    $quota = max(1, (int) $profile->quota_bytes);
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) return 'U';
        $value = substr($parts[0], 0, 1);
        if (count($parts) > 1) $value .= substr($parts[count($parts) - 1], 0, 1);
        return strtoupper($value);
    };
    $fileIcon = function ($file) {
        if (strpos((string) $file->mime_type, 'image/') === 0) return 'fa-file-image';
        if (strpos((string) $file->mime_type, 'video/') === 0) return 'fa-file-video';
        if (strpos((string) $file->mime_type, 'audio/') === 0) return 'fa-file-audio';
        if ($file->extension === 'pdf') return 'fa-file-pdf';
        if (in_array($file->extension, ['doc', 'docx'])) return 'fa-file-word';
        if (in_array($file->extension, ['xls', 'xlsx', 'csv'])) return 'fa-file-excel';
        if (in_array($file->extension, ['zip', 'rar', '7z', 'tar', 'gz'])) return 'fa-file-archive';
        return 'fa-file';
    };
@endphp

<style>
    .cleanup-page {
        --cleanup-primary: #4338ca;
        --cleanup-primary-soft: #eeedff;
        --cleanup-ink: #111827;
        --cleanup-muted: #747286;
        --cleanup-border: #e4e6f1;
        --cleanup-canvas: #f8fafc;
        padding: 0 1.5rem 2rem;
        color: var(--cleanup-ink);
    }
    .cleanup-shell {
        min-height: calc(100vh - 135px);
        overflow: hidden;
        border: 1px solid var(--cleanup-border);
        border-radius: 16px;
        background: var(--cleanup-canvas);
    }
    .cleanup-toolbar {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--cleanup-border);
        background: #fff;
    }
    .cleanup-search {
        position: relative;
        width: min(705px, 100%);
    }
    .cleanup-search input {
        width: 100%;
        height: 42px;
        padding: 0 2.8rem;
        border: 1px solid var(--cleanup-border);
        border-radius: 999px;
        outline: 0;
        background: var(--cleanup-canvas);
        color: var(--cleanup-ink);
        font-size: .78rem;
    }
    .cleanup-search input:focus {
        border-color: #aaa5ef;
        box-shadow: 0 0 0 3px rgba(67, 56, 202, .08);
    }
    .cleanup-search i {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: #8e96a8;
    }
    .cleanup-content { padding: 1.5rem; }
    .cleanup-breadcrumb {
        margin-bottom: .5rem;
        color: var(--cleanup-primary);
        font-size: .7rem;
        font-weight: 800;
    }
    .cleanup-heading h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 800;
        letter-spacing: -.03em;
    }
    .cleanup-heading p {
        margin: .35rem 0 1.35rem;
        color: var(--cleanup-muted);
        font-size: .78rem;
        font-weight: 600;
    }
    .cleanup-usage-title {
        margin-bottom: .45rem;
        font-size: .8rem;
        font-weight: 800;
    }
    .cleanup-storage-track {
        display: flex;
        width: 100%;
        height: 12px;
        overflow: hidden;
        border-radius: 999px;
        background: #eef0f9;
    }
    .cleanup-storage-track span { display: block; height: 100%; }
    .cleanup-legend {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
        margin: .65rem 0 1.2rem;
    }
    .cleanup-legend-item {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        min-width: 150px;
        padding: .48rem .65rem;
        border-radius: 999px;
        background: #fff;
        color: var(--cleanup-muted);
        font-size: .65rem;
        font-weight: 700;
    }
    .cleanup-legend-label { display: inline-flex; align-items: center; gap: .4rem; }
    .cleanup-dot { width: 9px; height: 9px; border-radius: 50%; }
    .cleanup-legend-value { color: #1b2238; }
    .cleanup-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .75rem;
        margin-bottom: 1rem;
    }
    .cleanup-summary-card {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .85rem;
        border: 1px solid var(--cleanup-border);
        border-radius: 12px;
        background: #fff;
        color: inherit;
        transition: border-color .16s ease, transform .16s ease;
    }
    .cleanup-summary-card:hover,
    .cleanup-summary-card.active {
        border-color: #a9a3f4;
        color: inherit;
        text-decoration: none;
        transform: translateY(-1px);
    }
    .cleanup-summary-card.active { background: var(--cleanup-primary-soft); }
    .cleanup-summary-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        border-radius: 10px;
        background: var(--cleanup-primary-soft);
        color: var(--cleanup-primary);
    }
    .cleanup-summary-card strong { display: block; font-size: .76rem; }
    .cleanup-summary-card small { color: var(--cleanup-muted); font-size: .65rem; }
    .cleanup-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
        margin: 0 0 .8rem;
    }
    .cleanup-chip,
    .cleanup-select,
    .cleanup-button {
        min-height: 33px;
        border: 1px solid var(--cleanup-border);
        border-radius: 999px;
        background: #fff;
        color: #5e6679;
        font-size: .66rem;
        font-weight: 800;
    }
    .cleanup-chip {
        display: inline-flex;
        align-items: center;
        padding: 0 .85rem;
    }
    .cleanup-chip:hover { color: var(--cleanup-primary); text-decoration: none; }
    .cleanup-chip.active {
        border-color: var(--cleanup-primary);
        background: var(--cleanup-primary);
        color: #fff;
    }
    .cleanup-select { padding: 0 .75rem; outline: 0; }
    .cleanup-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        padding: 0 .85rem;
        cursor: pointer;
    }
    .cleanup-button.primary {
        border-color: var(--cleanup-primary);
        background: var(--cleanup-primary);
        color: #fff;
    }
    .cleanup-button.danger {
        border-color: #f0c8cd;
        color: #b33f4c;
    }
    .cleanup-button:disabled { cursor: not-allowed; opacity: .45; }
    .cleanup-alert {
        margin-bottom: .8rem;
        padding: .7rem .85rem;
        border-radius: 9px;
        font-size: .72rem;
        font-weight: 700;
    }
    .cleanup-alert.success { background: #e8f8f2; color: #137657; }
    .cleanup-alert.error { background: #fff0f2; color: #b43f4d; }
    .cleanup-table-wrap {
        overflow-x: auto;
        border-top: 1px solid var(--cleanup-border);
    }
    .cleanup-table {
        width: 100%;
        min-width: 850px;
        border-collapse: collapse;
    }
    .cleanup-table th {
        padding: .7rem .65rem;
        border-bottom: 1px solid var(--cleanup-border);
        color: #959db2;
        font-size: .62rem;
        font-weight: 800;
        text-align: left;
        text-transform: uppercase;
    }
    .cleanup-table td {
        padding: .58rem .65rem;
        border-bottom: 1px solid var(--cleanup-border);
        color: #1f2937;
        font-size: .7rem;
        vertical-align: middle;
    }
    .cleanup-table tr:hover td { background: #f4f5ff; }
    .cleanup-check { width: 15px; height: 15px; accent-color: var(--cleanup-primary); }
    .cleanup-file-name {
        display: flex;
        align-items: center;
        gap: .55rem;
        min-width: 260px;
        color: inherit;
    }
    .cleanup-file-name:hover { color: var(--cleanup-primary); text-decoration: none; }
    .cleanup-file-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        border-radius: 8px;
        background: var(--cleanup-primary-soft);
        color: var(--cleanup-primary);
    }
    .cleanup-file-copy { min-width: 0; }
    .cleanup-file-copy strong {
        display: block;
        max-width: 440px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cleanup-file-copy small { color: #939bae; }
    .cleanup-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        border-radius: 50%;
        background: #6d6af6;
        color: #fff;
        font-size: .58rem;
        font-weight: 800;
    }
    .cleanup-preview {
        color: var(--cleanup-primary);
        font-size: .75rem;
    }
    .cleanup-empty {
        padding: 3rem 1rem;
        color: var(--cleanup-muted);
        text-align: center;
    }
    .cleanup-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding-top: 1rem;
        color: var(--cleanup-muted);
        font-size: .7rem;
    }
    .cleanup-pagination-links { display: flex; gap: .45rem; }
    .cleanup-page-link {
        display: inline-flex;
        align-items: center;
        min-height: 32px;
        padding: 0 .8rem;
        border: 1px solid var(--cleanup-border);
        border-radius: 8px;
        background: #fff;
        color: #5e6679;
        font-weight: 800;
    }
    .cleanup-page-link.disabled { pointer-events: none; opacity: .45; }
    .cleanup-footer-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-top: 1rem;
        padding: .85rem;
        border: 1px solid var(--cleanup-border);
        border-radius: 10px;
        background: #fff;
    }
    .cleanup-footer-actions p { margin: 0; color: var(--cleanup-muted); font-size: .68rem; }
    @media (max-width: 991px) {
        .cleanup-page { padding: 0 .5rem 1rem; }
        .cleanup-content { padding: 1rem; }
        .cleanup-summary { grid-template-columns: 1fr; }
        .cleanup-toolbar { padding: .85rem; }
        .cleanup-legend-item { min-width: 135px; }
        .cleanup-footer-actions { align-items: flex-start; flex-direction: column; }
    }
</style>

<div class="cleanup-page">
    <section class="cleanup-shell">
        <div class="cleanup-toolbar">
            <form class="cleanup-search" method="GET" action="{{ route('user-storage.file-management') }}">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <i class="fas fa-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search in Encore Cloud') }}">
            </form>
        </div>

        <div class="cleanup-content">
            <div class="cleanup-breadcrumb">{{ __('File Management') }} &gt; {{ $modeTitles[$mode] }}</div>
            <div class="cleanup-heading">
                <h1>{{ $modeTitles[$mode] }}</h1>
                <p>{{ $modeDescriptions[$mode] }}</p>
            </div>

            <div class="cleanup-usage-title">
                {{ $formatBytes($profile->used_bytes) }} {{ __('used of') }} {{ $formatBytes($profile->quota_bytes) }}
            </div>
            <div class="cleanup-storage-track" title="{{ $usagePercent }}%">
                @foreach($categoryTotals as $category => $bytes)
                    @if($bytes > 0)
                        <span style="width: {{ min(100, ($bytes / $quota) * 100) }}%; background: {{ $categoryMeta[$category]['color'] }}"></span>
                    @endif
                @endforeach
            </div>
            <div class="cleanup-legend">
                @foreach($categoryTotals as $category => $bytes)
                    <div class="cleanup-legend-item">
                        <span class="cleanup-legend-label">
                            <span class="cleanup-dot" style="background: {{ $categoryMeta[$category]['color'] }}"></span>
                            {{ $categoryMeta[$category]['label'] }}
                        </span>
                        <span class="cleanup-legend-value">{{ $formatBytes($bytes) }}</span>
                    </div>
                @endforeach
            </div>

            <div class="cleanup-summary">
                <a class="cleanup-summary-card {{ $mode === 'large' ? 'active' : '' }}" href="{{ $queryUrl(['mode' => 'large']) }}">
                    <span class="cleanup-summary-icon"><i class="fas fa-database"></i></span>
                    <span><strong>{{ number_format((int) $stats->file_count) }} {{ __('drive files') }}</strong><small>{{ $formatBytes($stats->total_bytes) }} {{ __('indexed') }}</small></span>
                </a>
                <a class="cleanup-summary-card {{ $mode === 'duplicates' ? 'active' : '' }}" href="{{ $queryUrl(['mode' => 'duplicates']) }}">
                    <span class="cleanup-summary-icon"><i class="fas fa-clone"></i></span>
                    <span><strong>{{ number_format($duplicateFileCount) }} {{ __('duplicate files') }}</strong><small>{{ $formatBytes($duplicateBytes) }} {{ __('potentially recoverable') }}</small></span>
                </a>
                <a class="cleanup-summary-card {{ $mode === 'stale' ? 'active' : '' }}" href="{{ $queryUrl(['mode' => 'stale']) }}">
                    <span class="cleanup-summary-icon"><i class="fas fa-clock-rotate-left"></i></span>
                    <span><strong>{{ number_format($staleCount) }} {{ __('stale files') }}</strong><small>{{ $formatBytes($staleBytes) }} {{ __('not used recently') }}</small></span>
                </a>
            </div>

            @if(session('success'))
                <div class="cleanup-alert success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="cleanup-alert error">{{ session('error') }}</div>
            @endif
            @if(!empty($storageError))
                <div class="cleanup-alert error">{{ $storageError }}</div>
            @endif
            @if($errors->any())
                <div class="cleanup-alert error">{{ $errors->first() }}</div>
            @endif

            <form class="cleanup-filter-form" method="GET" action="{{ route('user-storage.file-management') }}" id="cleanupFilters">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="search" value="{{ request('search') }}">

                @foreach(['0' => __('All'), '104857600' => __('>100 MB'), '524288000' => __('>500 MB'), '1073741824' => __('>1 GB')] as $value => $label)
                    <a class="cleanup-chip {{ $selectedSize === (string) $value ? 'active' : '' }}" href="{{ $queryUrl(['min_size' => $value]) }}">{{ $label }}</a>
                @endforeach

                <select class="cleanup-select" name="type" onchange="this.form.submit()">
                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>{{ __('All types') }}</option>
                    <option value="image" {{ $type === 'image' ? 'selected' : '' }}>{{ __('Images') }}</option>
                    <option value="video" {{ $type === 'video' ? 'selected' : '' }}>{{ __('Videos') }}</option>
                    <option value="document" {{ $type === 'document' ? 'selected' : '' }}>{{ __('Documents') }}</option>
                    <option value="archive" {{ $type === 'archive' ? 'selected' : '' }}>{{ __('Archives') }}</option>
                </select>

                <select class="cleanup-select" name="age" onchange="this.form.submit()">
                    <option value="0" {{ !$age ? 'selected' : '' }}>{{ __('Any age') }}</option>
                    <option value="30" {{ $age === 30 ? 'selected' : '' }}>{{ __('Older than 30 days') }}</option>
                    <option value="90" {{ $age === 90 ? 'selected' : '' }}>{{ __('Older than 90 days') }}</option>
                    <option value="180" {{ $age === 180 ? 'selected' : '' }}>{{ __('Older than 180 days') }}</option>
                    <option value="365" {{ $age === 365 ? 'selected' : '' }}>{{ __('Older than 1 year') }}</option>
                </select>

                <select class="cleanup-select" name="sort" onchange="this.form.submit()">
                    <option value="size" {{ $sort === 'size' ? 'selected' : '' }}>{{ __('Size') }}</option>
                    <option value="modified" {{ $sort === 'modified' ? 'selected' : '' }}>{{ __('Modified') }}</option>
                    <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>{{ __('Name') }}</option>
                </select>

                <select class="cleanup-select" name="direction" onchange="this.form.submit()">
                    <option value="desc" {{ $direction === 'desc' ? 'selected' : '' }}>{{ __('Descending') }}</option>
                    <option value="asc" {{ $direction === 'asc' ? 'selected' : '' }}>{{ __('Ascending') }}</option>
                </select>
            </form>

            <form method="POST" action="{{ route('user-storage.file-management.bulk-trash') }}" id="bulkTrashForm">
                @csrf
                <div class="cleanup-filter-form">
                    <button class="cleanup-button primary" type="submit" id="bulkTrashButton" disabled>
                        <i class="fas fa-trash-can"></i>
                        <span id="bulkTrashLabel">{{ __('Move selected to Trash') }}</span>
                    </button>
                    <a class="cleanup-button" href="{{ route('user-storage.file-management', ['mode' => $mode]) }}">
                        <i class="fas fa-rotate-left"></i> {{ __('Reset filters') }}
                    </a>
                </div>

                <div class="cleanup-table-wrap">
                    <table class="cleanup-table">
                        <thead>
                            <tr>
                                <th style="width: 34px;"><input type="checkbox" class="cleanup-check" id="selectAllFiles" aria-label="{{ __('Select all files') }}"></th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Shared') }}</th>
                                <th>{{ __('Modified') }}</th>
                                <th>{{ __('Size') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th style="width: 40px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($files as $file)
                                <tr>
                                    <td><input type="checkbox" class="cleanup-check cleanup-file-checkbox" name="item_ids[]" value="{{ $file->id }}" aria-label="{{ __('Select') }} {{ $file->name }}"></td>
                                    <td>
                                        <a class="cleanup-file-name" href="{{ route('user-storage.preview', $file) }}" target="_blank" rel="noopener">
                                            <span class="cleanup-file-icon"><i class="fas {{ $fileIcon($file) }}"></i></span>
                                            <span class="cleanup-file-copy">
                                                <strong title="{{ $file->name }}">{{ $file->name }}</strong>
                                                @if($mode === 'duplicates' && $file->checksum)
                                                    <small>{{ __('Checksum') }}: {{ substr($file->checksum, 0, 12) }}…</small>
                                                @else
                                                    <small>{{ $file->relative_path }}</small>
                                                @endif
                                            </span>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="cleanup-avatar" title="{{ auth()->user()->name }}">{{ $initials(auth()->user()->name) }}</span>
                                        @if($file->active_shares_count > 0)
                                            <small>+{{ $file->active_shares_count }}</small>
                                        @endif
                                    </td>
                                    <td>{{ optional($file->updated_at)->format('M j, Y') }}</td>
                                    <td>{{ $formatBytes($file->size) }}</td>
                                    <td>{{ strtoupper($file->extension ?: 'FILE') }}</td>
                                    <td>
                                        <a class="cleanup-preview" href="{{ route('user-storage.preview', $file) }}" target="_blank" rel="noopener" title="{{ __('Preview') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="cleanup-empty">
                                        <i class="fas fa-folder-open fa-2x mb-2"></i>
                                        <div>{{ __('No files match the selected cleanup filters.') }}</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if($files->hasPages())
                <div class="cleanup-pagination">
                    <span>
                        {{ __('Showing') }} {{ $files->firstItem() }}–{{ $files->lastItem() }}
                        {{ __('of') }} {{ number_format($files->total()) }}
                    </span>
                    <div class="cleanup-pagination-links">
                        <a class="cleanup-page-link {{ $files->onFirstPage() ? 'disabled' : '' }}" href="{{ $files->previousPageUrl() ?: '#' }}">
                            <i class="fas fa-chevron-left mr-1"></i> {{ __('Previous') }}
                        </a>
                        <a class="cleanup-page-link {{ $files->hasMorePages() ? '' : 'disabled' }}" href="{{ $files->nextPageUrl() ?: '#' }}">
                            {{ __('Next') }} <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </div>
                </div>
            @endif

            <div class="cleanup-footer-actions">
                <p>
                    <strong>{{ $formatBytes($trashBytes) }}</strong> {{ __('is currently in your Trash.') }}
                    {{ __('Moving files to Trash does not free disk space until Trash is emptied.') }}
                </p>
                @if($trashBytes > 0)
                    <form method="POST" action="{{ route('user-storage.trash.empty') }}" onsubmit="return confirm('{{ __('Permanently delete every file in your Trash? This cannot be undone.') }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cleanup-button danger">
                            <i class="fas fa-trash-can"></i> {{ __('Empty my Trash') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var selectAll = document.getElementById('selectAllFiles');
    var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.cleanup-file-checkbox'));
    var bulkButton = document.getElementById('bulkTrashButton');
    var bulkLabel = document.getElementById('bulkTrashLabel');
    var bulkForm = document.getElementById('bulkTrashForm');

    function updateBulkState() {
        var selected = checkboxes.filter(function (checkbox) { return checkbox.checked; }).length;
        bulkButton.disabled = selected === 0;
        bulkLabel.textContent = selected > 0
            ? selected + ' {{ __('selected — Move to Trash') }}'
            : '{{ __('Move selected to Trash') }}';
        if (selectAll) {
            selectAll.checked = selected > 0 && selected === checkboxes.length;
            selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (checkbox) { checkbox.checked = selectAll.checked; });
            updateBulkState();
        });
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateBulkState);
    });

    if (bulkForm) {
        bulkForm.addEventListener('submit', function (event) {
            var selected = checkboxes.filter(function (checkbox) { return checkbox.checked; }).length;
            if (!selected || !confirm('{{ __('Move the selected files to your Trash?') }}')) {
                event.preventDefault();
            }
        });
    }

    updateBulkState();
});
</script>
@endsection
