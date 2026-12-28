@extends('layouts.app', ['activePage' => $activePage, 'titlePage' => __('Encore Cloud')])

@section('order-header')
    <span>Encore Cloud</span>
@endsection

@section('back-btn')
    <a href="{{ route('user-storage.index', ['section' => 'my-drive']) }}" class="home-btn-color" title="{{ __('Back to My Drive') }}">
        <i class="fas fa-arrow-left mr-2"></i>{{ __('BACK TO MY DRIVE') }}
    </a>
@endsection

@section('content')
@php
    $formatBytes = function ($bytes) {
        if ($bytes === null) return '—';
        $bytes = max(0, (int) $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
        return number_format($bytes / pow(1024, $power), $power > 1 ? 2 : 0) . ' ' . $units[$power];
    };
    $fileIcon = function ($item) {
        if ($item['is_directory']) return 'fa-folder';
        if (strpos((string) $item['mime_type'], 'image/') === 0) return 'fa-file-image';
        if (strpos((string) $item['mime_type'], 'video/') === 0) return 'fa-file-video';
        if (strpos((string) $item['mime_type'], 'audio/') === 0) return 'fa-file-audio';
        if ($item['extension'] === 'pdf') return 'fa-file-pdf';
        if (in_array($item['extension'], ['doc', 'docx'])) return 'fa-file-word';
        if (in_array($item['extension'], ['xls', 'xlsx', 'csv'])) return 'fa-file-excel';
        if (in_array($item['extension'], ['zip', 'rar', '7z', 'tar', 'gz'])) return 'fa-file-archive';
        return 'fa-file';
    };
    $canPreview = function ($item) {
        return strpos((string) $item['mime_type'], 'image/') === 0
            || $item['mime_type'] === 'application/pdf'
            || strpos((string) $item['mime_type'], 'text/') === 0;
    };
@endphp

<style>
    .media-library {
        --media-primary: #5144df;
        --media-primary-soft: #efedff;
        --media-ink: #151b2b;
        --media-muted: #7d879c;
        --media-border: #e0e5ef;
        --media-canvas: #f7f9fc;
        padding: 0 1.5rem 2rem;
        color: var(--media-ink);
    }
    .media-shell {
        min-height: calc(100vh - 140px);
        overflow: hidden;
        border: 1px solid var(--media-border);
        border-radius: 18px;
        background: var(--media-canvas);
    }
    .media-toolbar {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--media-border);
        background: #fff;
    }
    .media-search {
        position: relative;
        min-width: 180px;
        flex: 1 1 460px;
        margin: 0;
    }
    .media-search input {
        width: 100%;
        height: 42px;
        padding: 0 2.7rem;
        border: 1px solid var(--media-border);
        border-radius: 22px;
        outline: none;
        background: #fafbfe;
        font-size: .78rem;
    }
    .media-search i {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: #8d96a8;
    }
    .media-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        min-height: 40px;
        padding: .65rem .9rem;
        border: 1px solid var(--media-border);
        border-radius: 10px;
        background: #fff;
        color: var(--media-ink);
        font-size: .72rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .media-button:hover { color: var(--media-primary); text-decoration: none; }
    .media-button.primary {
        border-color: var(--media-primary);
        background: var(--media-primary);
        color: #fff;
    }
    .media-content { padding: 1.25rem; }
    .media-alert {
        margin-bottom: 1rem;
        padding: .75rem 1rem;
        border-radius: 10px;
        font-size: .76rem;
    }
    .media-alert.success { background: #e9f9ef; color: #19733b; }
    .media-alert.error { background: #fff0f0; color: #a12626; }
    .media-heading-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .media-eyebrow {
        margin: 0 0 .2rem;
        color: var(--media-muted);
        font-size: .65rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }
    .media-title {
        margin: 0;
        color: #211b67;
        font-size: 1.45rem;
        font-weight: 800;
    }
    .media-permission-badges {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: .4rem;
    }
    .media-badge {
        padding: .35rem .58rem;
        border-radius: 999px;
        background: #e9edf5;
        color: #68738a;
        font-size: .62rem;
        font-weight: 800;
    }
    .media-badge.allowed { background: #e9f8ef; color: #1c7540; }
    .media-breadcrumbs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: 1rem;
        color: var(--media-muted);
        font-size: .72rem;
    }
    .media-breadcrumbs a { color: #5b6380; font-weight: 700; }
    .media-section { margin-top: 1.25rem; }
    .media-section-title {
        display: flex;
        align-items: center;
        gap: .45rem;
        margin: 0 0 .7rem;
        font-size: .82rem;
        font-weight: 800;
    }
    .media-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 1rem;
    }
    .media-card {
        position: relative;
        min-width: 0;
        overflow: visible;
        border: 1px solid var(--media-border);
        border-radius: 13px;
        background: #fff;
        box-shadow: 0 5px 14px rgba(28, 37, 62, .04);
    }
    .media-card-main {
        display: flex;
        align-items: center;
        gap: .75rem;
        min-height: 76px;
        padding: .9rem 3rem .9rem .9rem;
        color: var(--media-ink);
    }
    .media-card-main:hover { color: var(--media-primary); text-decoration: none; }
    .media-card-icon {
        display: inline-flex;
        flex: 0 0 44px;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: var(--media-primary-soft);
        color: var(--media-primary);
        font-size: 1.2rem;
    }
    .media-card.file .media-card-icon { background: #f1f3f8; color: #5c6680; }
    .media-card-copy { display: flex; min-width: 0; flex-direction: column; }
    .media-card-name {
        overflow: hidden;
        font-size: .75rem;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .media-card-meta {
        margin-top: .18rem;
        color: var(--media-muted);
        font-size: .63rem;
    }
    .media-card-menu {
        position: absolute;
        top: 50%;
        right: .55rem;
        z-index: 4;
        transform: translateY(-50%);
    }
    .media-menu-button {
        width: 32px;
        height: 32px;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: #7b8497;
    }
    .media-card-menu .dropdown-menu {
        right: 0 !important;
        left: auto !important;
        min-width: 185px;
        transform: none !important;
    }
    .media-card-menu .dropdown-item {
        font-size: .72rem;
    }
    .media-empty {
        padding: 2.5rem 1rem;
        border: 1px dashed #cfd6e4;
        border-radius: 14px;
        background: #fff;
        color: var(--media-muted);
        text-align: center;
        font-size: .78rem;
    }
    .media-access-panel {
        margin-top: 1.25rem;
        overflow: hidden;
        border: 1px solid var(--media-border);
        border-radius: 13px;
        background: #fff;
    }
    .media-access-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .85rem 1rem;
        border-bottom: 1px solid var(--media-border);
    }
    .media-access-head h2 { margin: 0; font-size: .8rem; font-weight: 800; }
    .media-access-row {
        display: grid;
        grid-template-columns: minmax(160px, 1fr) repeat(3, auto) auto auto;
        align-items: center;
        gap: .7rem;
        padding: .75rem 1rem;
        border-bottom: 1px solid #eef1f6;
        font-size: .69rem;
    }
    .media-access-row:last-child { border-bottom: 0; }
    .media-access-user { min-width: 0; }
    .media-access-user strong,
    .media-access-user span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .media-access-user span { color: var(--media-muted); }
    .media-access-yes { color: #198344; font-weight: 800; }
    .media-access-no { color: #a1a8b5; }
    .media-revoke {
        border: 0;
        background: transparent;
        color: #bd2942;
        font-size: .68rem;
        font-weight: 800;
    }
    .media-modal-note {
        padding: .7rem .8rem;
        border-radius: 9px;
        background: #f5f6fb;
        color: #68738a;
        font-size: .7rem;
        line-height: 1.45;
    }
    .media-checks {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: .65rem;
    }
    .media-check {
        display: flex;
        align-items: center;
        gap: .45rem;
        padding: .7rem;
        border: 1px solid var(--media-border);
        border-radius: 9px;
        font-size: .7rem;
        font-weight: 700;
    }
    @media (max-width: 991.98px) {
        .media-toolbar { flex-wrap: wrap; }
        .media-search { order: 3; flex-basis: 100%; max-width: none; }
        .media-grid { grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .media-library { padding: 0 .75rem 1rem; }
        .media-shell { min-height: auto; border-radius: 13px; }
        .media-content { padding: .9rem; }
        .media-heading-row { flex-direction: column; }
        .media-permission-badges { justify-content: flex-start; }
        .media-grid { grid-template-columns: 1fr; }
        .media-access-row { grid-template-columns: minmax(0, 1fr) auto; }
        .media-access-row > span:nth-of-type(1),
        .media-access-row > span:nth-of-type(2),
        .media-access-row > span:nth-of-type(3) { display: none; }
    }
    @media (max-width: 479.98px) {
        .media-toolbar { padding: .75rem; }
        .media-button span { display: none; }
        .media-button { width: 40px; padding: 0; }
        .media-title { font-size: 1.2rem; }
        .media-checks { grid-template-columns: 1fr; }
    }
</style>
@include('pages.user_storage.partials.modal_styles')

<div class="media-library">
    <div class="media-shell">
        <div class="media-toolbar">
            <a class="media-button" href="{{ route('user-storage.index', ['section' => 'my-drive']) }}">
                <i class="fas fa-arrow-left"></i><span>{{ __('My Drive') }}</span>
            </a>

            <form class="media-search" method="GET" action="{{ route('user-storage.encore-media.index') }}">
                <i class="fas fa-search"></i>
                @if ($path)<input type="hidden" name="path" value="{{ $path }}">@endif
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search in Encore Media') }}">
            </form>

            @if ($abilities['edit'])
                <button class="media-button primary" type="button" data-toggle="modal" data-target="#mediaNewFolderModal">
                    <i class="fas fa-folder-plus"></i><span>{{ __('New folder') }}</span>
                </button>
                <button class="media-button" type="button" data-toggle="modal" data-target="#mediaUploadModal">
                    <i class="fas fa-cloud-upload-alt"></i><span>{{ __('Upload') }}</span>
                </button>
            @endif

            @if ($isMediaAdmin)
                <button class="media-button media-access-button" type="button" data-toggle="modal" data-target="#mediaAccessModal"
                        data-path="{{ $path }}" data-name="{{ $path ? basename($path) : __('Encore Media') }}">
                    <i class="fas fa-user-shield"></i><span>{{ __('Manage access') }}</span>
                </button>
            @endif
        </div>

        <div class="media-content">
            @if (session('success'))<div class="media-alert success">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="media-alert error">{{ session('error') }}</div>@endif
            @if (!empty($storageError))<div class="media-alert error">{{ $storageError }}</div>@endif
            @if (!empty($personalStorageError) && $personalStorageError !== $storageError)<div class="media-alert error">{{ $personalStorageError }}</div>@endif
            @if ($errors->any())<div class="media-alert error">{{ $errors->first() }}</div>@endif

            <div class="media-heading-row">
                <div>
                    <p class="media-eyebrow">{{ __('Shared media library') }}</p>
                    <h1 class="media-title">{{ __('Encore Media') }}</h1>
                </div>
                <div class="media-permission-badges">
                    <span class="media-badge allowed"><i class="fas fa-eye mr-1"></i>{{ __('View') }}</span>
                    <span class="media-badge {{ $abilities['edit'] ? 'allowed' : '' }}"><i class="fas fa-pen mr-1"></i>{{ __('Edit') }}</span>
                    <span class="media-badge {{ $abilities['delete'] ? 'allowed' : '' }}"><i class="fas fa-trash mr-1"></i>{{ __('Delete') }}</span>
                </div>
            </div>

            <nav class="media-breadcrumbs" aria-label="{{ __('Encore Media breadcrumb') }}">
                <a href="{{ route('user-storage.encore-media.index') }}"><i class="fas fa-photo-video mr-1"></i>{{ __('Encore Media') }}</a>
                @foreach ($breadcrumbs as $crumb)
                    <i class="fas fa-chevron-right"></i>
                    <a href="{{ route('user-storage.encore-media.index', ['path' => $crumb['relative_path']]) }}">{{ $crumb['name'] }}</a>
                @endforeach
            </nav>

            @if ($folders->isNotEmpty())
                <section class="media-section">
                    <h2 class="media-section-title"><i class="far fa-folder"></i>{{ __('Folders') }}</h2>
                    <div class="media-grid">
                        @foreach ($folders as $item)
                            <article class="media-card">
                                <a class="media-card-main" href="{{ route('user-storage.encore-media.index', ['path' => $item['relative_path']]) }}">
                                    <span class="media-card-icon"><i class="fas fa-folder"></i></span>
                                    <span class="media-card-copy">
                                        <span class="media-card-name">{{ $item['name'] }}</span>
                                        <span class="media-card-meta">{{ __('Shared folder') }} · {{ $item['modified_at'] ?: __('Unknown date') }}</span>
                                    </span>
                                </a>
                                <div class="dropdown media-card-menu">
                                    <button class="media-menu-button" type="button" data-toggle="dropdown" aria-label="{{ __('Folder actions') }}"><i class="fas fa-ellipsis-v"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ route('user-storage.encore-media.index', ['path' => $item['relative_path']]) }}"><i class="fas fa-folder-open mr-2"></i>{{ __('Open') }}</a>
                                        @if ($isMediaAdmin)
                                            <button class="dropdown-item media-access-button" type="button" data-toggle="modal" data-target="#mediaAccessModal"
                                                    data-path="{{ $item['relative_path'] }}" data-name="{{ $item['name'] }}">
                                                <i class="fas fa-user-shield mr-2"></i>{{ __('Manage access') }}
                                            </button>
                                        @endif
                                        @if ($item['can_edit'])
                                            <button class="dropdown-item media-rename-button" type="button" data-toggle="modal" data-target="#mediaRenameModal"
                                                    data-path="{{ $item['relative_path'] }}" data-name="{{ $item['name'] }}">
                                                <i class="fas fa-pen mr-2"></i>{{ __('Rename') }}
                                            </button>
                                        @endif
                                        @if ($item['can_delete'])
                                            <form method="POST" action="{{ route('user-storage.encore-media.destroy') }}" onsubmit="return confirm('{{ __('Move this folder and everything inside it to Encore Media trash?') }}')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="path" value="{{ $item['relative_path'] }}">
                                                <input type="hidden" name="current_path" value="{{ $path }}">
                                                <button class="dropdown-item text-danger" type="submit"><i class="fas fa-trash mr-2"></i>{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($files->isNotEmpty())
                <section class="media-section">
                    <h2 class="media-section-title"><i class="far fa-file"></i>{{ __('Files') }}</h2>
                    <div class="media-grid">
                        @foreach ($files as $item)
                            <article class="media-card file">
                                <a class="media-card-main" target="_blank" rel="noopener"
                                   href="{{ $canPreview($item) ? route('user-storage.encore-media.preview', ['path' => $item['relative_path']]) : route('user-storage.encore-media.download', ['path' => $item['relative_path']]) }}">
                                    <span class="media-card-icon"><i class="fas {{ $fileIcon($item) }}"></i></span>
                                    <span class="media-card-copy">
                                        <span class="media-card-name">{{ $item['name'] }}</span>
                                        <span class="media-card-meta">{{ strtoupper($item['extension'] ?: __('File')) }} · {{ $formatBytes($item['size']) }}</span>
                                    </span>
                                </a>
                                <div class="dropdown media-card-menu">
                                    <button class="media-menu-button" type="button" data-toggle="dropdown" aria-label="{{ __('File actions') }}"><i class="fas fa-ellipsis-v"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if ($canPreview($item))
                                            <a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('user-storage.encore-media.preview', ['path' => $item['relative_path']]) }}"><i class="fas fa-eye mr-2"></i>{{ __('Preview') }}</a>
                                        @endif
                                        <a class="dropdown-item" href="{{ route('user-storage.encore-media.download', ['path' => $item['relative_path']]) }}"><i class="fas fa-download mr-2"></i>{{ __('Download') }}</a>
                                        @if ($item['can_edit'])
                                            <button class="dropdown-item media-rename-button" type="button" data-toggle="modal" data-target="#mediaRenameModal"
                                                    data-path="{{ $item['relative_path'] }}" data-name="{{ $item['name'] }}">
                                                <i class="fas fa-pen mr-2"></i>{{ __('Rename') }}
                                            </button>
                                        @endif
                                        @if ($item['can_delete'])
                                            <form method="POST" action="{{ route('user-storage.encore-media.destroy') }}" onsubmit="return confirm('{{ __('Move this file to Encore Media trash?') }}')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="path" value="{{ $item['relative_path'] }}">
                                                <input type="hidden" name="current_path" value="{{ $path }}">
                                                <button class="dropdown-item text-danger" type="submit"><i class="fas fa-trash mr-2"></i>{{ __('Delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($folders->isEmpty() && $files->isEmpty() && empty($storageError))
                <div class="media-empty">
                    <i class="fas fa-folder-open fa-2x mb-3"></i>
                    <div>{{ request('search') ? __('No matching items were found.') : __('This folder is empty or you do not have access to its contents.') }}</div>
                </div>
            @endif

            @if ($isMediaAdmin)
                <section class="media-access-panel">
                    <div class="media-access-head">
                        <h2><i class="fas fa-users-cog mr-2"></i>{{ __('Access to this folder') }}</h2>
                        <button class="media-button media-access-button" type="button" data-toggle="modal" data-target="#mediaAccessModal"
                                data-path="{{ $path }}" data-name="{{ $path ? basename($path) : __('Encore Media') }}">
                            <i class="fas fa-user-plus"></i><span>{{ __('Grant access') }}</span>
                        </button>
                    </div>
                    @forelse ($folderPermissions as $permission)
                        <div class="media-access-row">
                            <div class="media-access-user">
                                <strong>{{ optional($permission->user)->name ?: __('Unknown user') }}</strong>
                                <span>{{ optional($permission->user)->email }}</span>
                            </div>
                            <span class="{{ $permission->can_view ? 'media-access-yes' : 'media-access-no' }}">{{ __('View') }}</span>
                            <span class="{{ $permission->can_edit ? 'media-access-yes' : 'media-access-no' }}">{{ __('Edit') }}</span>
                            <span class="{{ $permission->can_delete ? 'media-access-yes' : 'media-access-no' }}">{{ __('Delete') }}</span>
                            <span>{{ $permission->expires_at ? $permission->expires_at->format('Y-m-d') : __('No expiry') }}</span>
                            <form method="POST" action="{{ route('user-storage.encore-media.permissions.revoke', $permission) }}" onsubmit="return confirm('{{ __('Revoke this Encore Media permission?') }}')">
                                @csrf @method('DELETE')
                                <input type="hidden" name="path" value="{{ $path }}">
                                <button class="media-revoke" type="submit">{{ __('Revoke') }}</button>
                            </form>
                        </div>
                    @empty
                        <div class="media-empty m-3">{{ __('No direct user permissions are assigned to this folder.') }}</div>
                    @endforelse
                </section>
            @endif
        </div>
    </div>
</div>

@if ($abilities['edit'])
<div class="modal fade encore-storage-modal" id="mediaNewFolderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" action="{{ route('user-storage.encore-media.folders.store') }}">
            @csrf
            <input type="hidden" name="path" value="{{ $path }}">
            <div class="modal-header"><h5 class="modal-title">{{ __('New folder in Encore Media') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><label>{{ __('Folder name') }}</label><input class="form-control" name="name" maxlength="240" required></div>
            <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary" type="submit">{{ __('Create') }}</button></div>
        </form>
    </div>
</div>

<div class="modal fade encore-storage-modal" id="mediaUploadModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" enctype="multipart/form-data" action="{{ route('user-storage.encore-media.uploads.store') }}">
            @csrf
            <input type="hidden" name="path" value="{{ $path }}">
            <div class="modal-header"><h5 class="modal-title">{{ __('Upload to Encore Media') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body">
                <input class="form-control-file" type="file" name="files[]" multiple required>
                <p class="media-modal-note mt-3 mb-0">{{ __('Files are uploaded directly to this shared folder. Server PHP upload limits still apply.') }}</p>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary" type="submit">{{ __('Upload') }}</button></div>
        </form>
    </div>
</div>
@endif

<div class="modal fade encore-storage-modal" id="mediaRenameModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" action="{{ route('user-storage.encore-media.rename') }}">
            @csrf @method('PUT')
            <input type="hidden" name="path" id="mediaRenamePath">
            <input type="hidden" name="current_path" value="{{ $path }}">
            <div class="modal-header"><h5 class="modal-title">{{ __('Rename Encore Media item') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><label>{{ __('New name') }}</label><input class="form-control" name="name" id="mediaRenameName" maxlength="240" required></div>
            <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary" type="submit">{{ __('Rename') }}</button></div>
        </form>
    </div>
</div>

@if ($isMediaAdmin)
<div class="modal fade encore-storage-modal" id="mediaAccessModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" action="{{ route('user-storage.encore-media.permissions.store') }}">
            @csrf
            <input type="hidden" name="path" id="mediaAccessPath" value="{{ $path }}">
            <div class="modal-header"><h5 class="modal-title">{{ __('Manage access') }}: <span id="mediaAccessName">{{ $path ? basename($path) : __('Encore Media') }}</span></h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label>{{ __('User') }}</label>
                    <select class="form-control" name="user_id" required>
                        <option value="">{{ __('Select a user') }}</option>
                        @foreach ($shareUsers as $shareUser)
                            <option value="{{ $shareUser->id }}">{{ $shareUser->name }} — {{ $shareUser->email }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="media-checks">
                    <label class="media-check"><input type="checkbox" checked disabled><span>{{ __('View') }}</span></label>
                    <label class="media-check"><input type="checkbox" name="can_edit" value="1"><span>{{ __('Edit') }}</span></label>
                    <label class="media-check"><input type="checkbox" name="can_delete" value="1"><span>{{ __('Delete') }}</span></label>
                </div>
                <div class="form-group mt-3">
                    <label>{{ __('Expiration date (optional)') }}</label>
                    <input class="form-control" type="datetime-local" name="expires_at">
                </div>
                <p class="media-modal-note mb-0">{{ __('Permissions inherit to every file and subfolder below the selected folder. Other Encore Media folders remain hidden.') }}</p>
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" type="button" data-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary" type="submit">{{ __('Save access') }}</button></div>
        </form>
    </div>
</div>
@endif

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.media-rename-button').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('mediaRenamePath').value = button.dataset.path || '';
            document.getElementById('mediaRenameName').value = button.dataset.name || '';
        });
    });

    document.querySelectorAll('.media-access-button').forEach(function (button) {
        button.addEventListener('click', function () {
            var path = document.getElementById('mediaAccessPath');
            var name = document.getElementById('mediaAccessName');
            if (path) path.value = button.dataset.path || '';
            if (name) name.textContent = button.dataset.name || '{{ __('Encore Media') }}';
        });
    });
});
</script>
@endpush
@endsection
