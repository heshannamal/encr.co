@extends('layouts.app', ['activePage' => $activePage, 'titlePage' => __('Encore Cloud')])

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
    $sectionNames = [
        'my-drive' => __('My Drive'),
        'shared' => __('Shared'),
        'recent' => __('Recent'),
        'starred' => __('Starred'),
        'trash' => __('Trash'),
    ];
    $sectionIcons = [
        'my-drive' => 'fa-hard-drive',
        'shared' => 'fa-user-group',
        'recent' => 'fa-clock-rotate-left',
        'starred' => 'fa-star',
        'trash' => 'fa-trash-can',
    ];
    $initials = function ($name) {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) return 'U';
        $value = substr($parts[0], 0, 1);
        if (count($parts) > 1) $value .= substr($parts[count($parts) - 1], 0, 1);
        return strtoupper($value);
    };
    $shareLabel = function ($item) use ($sharesByItem) {
        if ((int) $item->owner_id !== (int) auth()->id()) {
            return __('Shared by :name', ['name' => optional($item->owner)->name ?: __('Unknown user')]);
        }

        $recipients = $sharesByItem->get($item->id, collect())->map(function ($share) {
            return $share->public_token ? __('Public link') : (optional($share->recipient)->name ?: __('Unknown user'));
        })->unique()->values();

        if ($recipients->isEmpty()) {
            return __('Owned by me');
        }

        return __('Shared with :name', ['name' => $recipients->first()])
            . ($recipients->count() > 1 ? ' +' . ($recipients->count() - 1) : '');
    };
    $fileIcon = function ($item) {
        if ($item->is_directory) return 'fa-folder';
        if (strpos((string) $item->mime_type, 'image/') === 0) return 'fa-file-image';
        if (strpos((string) $item->mime_type, 'video/') === 0) return 'fa-file-video';
        if (strpos((string) $item->mime_type, 'audio/') === 0) return 'fa-file-audio';
        if ($item->extension === 'pdf') return 'fa-file-pdf';
        if (in_array($item->extension, ['doc', 'docx'])) return 'fa-file-word';
        if (in_array($item->extension, ['xls', 'xlsx', 'csv'])) return 'fa-file-excel';
        if (in_array($item->extension, ['zip', 'rar', '7z', 'tar', 'gz'])) return 'fa-file-archive';
        return 'fa-file';
    };
@endphp

<style>
    .encore-drive,
    .cloud-modal {
        --cloud-primary: #5144df;
        --cloud-primary-soft: #efedff;
        --cloud-ink: #151b2b;
        --cloud-muted: #7d879c;
        --cloud-border: #e0e5ef;
        --cloud-canvas: #f7f9fc;
    }
    .encore-drive {
        padding: 0 1.5rem 2rem;
        color: var(--cloud-ink);
    }
    .cloud-shell {
        min-height: calc(100vh - 140px);
        overflow: hidden;
        border: 1px solid var(--cloud-border);
        border-radius: 18px;
        background: var(--cloud-canvas);
    }
    .cloud-toolbar {
        display: flex;
        align-items: center;
        gap: .8rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--cloud-border);
        background: #fff;
    }
    .cloud-new-btn {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        height: 42px;
        padding: 0 1rem;
        border: 0;
        border-radius: 12px;
        background: var(--cloud-primary);
        color: #fff;
        font-size: .76rem;
        font-weight: 800;
        box-shadow: 0 7px 18px rgba(81, 68, 223, .2);
    }
    .cloud-search {
        position: relative;
        flex: 1 1 440px;
        max-width: 700px;
        margin: 0;
    }
    .cloud-search input {
        width: 100%;
        height: 42px;
        padding: 0 2.8rem;
        border: 1px solid var(--cloud-border);
        border-radius: 22px;
        outline: 0;
        background: #fafbfe;
        color: var(--cloud-ink);
        font-size: .78rem;
    }
    .cloud-search input:focus {
        border-color: #b9b3f8;
        box-shadow: 0 0 0 3px rgba(81, 68, 223, .09);
    }
    .cloud-search i {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: #8d96a8;
    }
    .cloud-filters {
        display: flex;
        align-items: center;
        gap: .5rem;
        margin-left: auto;
    }
    .cloud-select,
    .cloud-icon-btn {
        height: 36px;
        border: 1px solid var(--cloud-border);
        border-radius: 10px;
        background: #fafbfe;
        color: #667087;
        font-size: .7rem;
        font-weight: 700;
    }
    .cloud-select { padding: 0 .75rem; }
    .cloud-icon-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        padding: 0;
        cursor: pointer;
    }
    .cloud-icon-btn.active,
    .cloud-icon-btn:hover {
        border-color: #c8c3fb;
        background: var(--cloud-primary-soft);
        color: var(--cloud-primary);
    }
    .cloud-content { padding: 1.25rem 1.4rem 3rem; }
    .cloud-heading-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .cloud-eyebrow {
        margin: 0 0 .15rem;
        color: var(--cloud-muted);
        font-size: .68rem;
        font-weight: 800;
        text-transform: uppercase;
    }
    .cloud-title {
        margin: 0;
        font-size: 1.7rem;
        font-weight: 800;
        letter-spacing: -.03em;
    }
    .cloud-usage {
        width: 240px;
        padding: .65rem .8rem;
        border: 1px solid var(--cloud-border);
        border-radius: 11px;
        background: #fff;
    }
    .cloud-usage-copy {
        display: flex;
        justify-content: space-between;
        color: #687289;
        font-size: .64rem;
        font-weight: 700;
    }
    .cloud-progress {
        height: 5px;
        margin-top: .45rem;
        overflow: hidden;
        border-radius: 4px;
        background: #e8ebf2;
    }
    .cloud-progress span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #5144df, #30b8a2);
    }
    .cloud-breadcrumbs {
        display: flex;
        align-items: center;
        gap: .4rem;
        min-height: 35px;
        margin-bottom: 1rem;
        color: #7f889b;
        font-size: .72rem;
        font-weight: 700;
    }
    .cloud-breadcrumbs a { color: #606a80; }
    .cloud-alert {
        margin-bottom: 1rem;
        padding: .75rem .9rem;
        border-radius: 10px;
        font-size: .73rem;
        font-weight: 700;
    }
    .cloud-alert.success { background: #e8f8f2; color: #137657; }
    .cloud-alert.error { background: #fff0f2; color: #b43f4d; }
    .cloud-share-result {
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    .cloud-share-result input {
        flex: 1;
        border: 0;
        outline: 0;
        background: transparent;
        color: inherit;
    }
    .cloud-section { margin-top: 1.35rem; }
    .cloud-section-title {
        display: flex;
        align-items: center;
        gap: .5rem;
        margin: 0 0 .75rem;
        color: #626c81;
        font-size: .82rem;
        font-weight: 800;
    }
    .cloud-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
        gap: .75rem;
    }
    .cloud-card {
        position: relative;
        overflow: visible;
        border: 1px solid var(--cloud-border);
        border-radius: 12px;
        background: #fff;
        transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .cloud-card:hover {
        z-index: 2;
        border-color: #c9c4fa;
        box-shadow: 0 8px 20px rgba(41, 48, 74, .08);
        transform: translateY(-1px);
    }
    .cloud-folder-card {
        display: flex;
        align-items: center;
        gap: .65rem;
        min-height: 68px;
        padding: .72rem;
    }
    .cloud-folder-link {
        display: flex;
        align-items: center;
        gap: .65rem;
        min-width: 0;
        flex: 1;
        color: inherit;
    }
    .cloud-folder-link:hover { color: inherit; text-decoration: none; }
    .cloud-folder-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: linear-gradient(135deg, #f0efff, #e5f6f5);
        color: var(--cloud-primary);
        font-size: 1.05rem;
    }
    .cloud-file-card { min-height: 210px; }
    .cloud-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 145px;
        overflow: hidden;
        border-radius: 11px 11px 0 0;
        background: linear-gradient(135deg, #5652aa, #292d43);
        color: #fff;
    }
    .cloud-preview img { width: 100%; height: 100%; object-fit: cover; }
    .cloud-preview i { font-size: 2.2rem; }
    .cloud-file-body {
        display: flex;
        align-items: center;
        min-height: 64px;
        padding: .7rem .75rem;
    }
    .cloud-card-copy { min-width: 0; flex: 1; }
    .cloud-card-name {
        display: block;
        overflow: hidden;
        color: #252d40;
        font-size: .75rem;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cloud-card-meta {
        display: block;
        margin-top: .15rem;
        overflow: hidden;
        color: #9aa2b2;
        font-size: .62rem;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cloud-menu-btn {
        width: 30px;
        height: 30px;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: #8d96a8;
        cursor: pointer;
    }
    .cloud-menu-btn:hover { background: #f1f0ff; color: var(--cloud-primary); }
    .cloud-card .dropdown-menu {
        min-width: 190px;
        padding: .4rem;
        border: 1px solid var(--cloud-border);
        border-radius: 11px;
        box-shadow: 0 12px 28px rgba(25, 32, 52, .14);
    }
    .cloud-action {
        display: flex;
        align-items: center;
        gap: .55rem;
        width: 100%;
        padding: .52rem .6rem;
        border: 0;
        border-radius: 7px;
        background: transparent;
        color: #525d72;
        font-size: .7rem;
        font-weight: 700;
        text-align: left;
    }
    .cloud-action:hover { background: #f4f3ff; color: var(--cloud-primary); text-decoration: none; }
    .cloud-action.danger { color: #c24653; }
    .cloud-action-form { margin: 0; }
    .cloud-star { position: absolute; top: .5rem; left: .55rem; z-index: 1; color: #f3b82f; }
    .cloud-empty {
        padding: 6rem 1rem;
        color: #939bad;
        text-align: center;
    }
    .cloud-empty i { display: block; margin-bottom: .8rem; font-size: 2.6rem; color: #c6cbd7; }
    .encore-drive.is-list .cloud-grid { display: block; }
    .encore-drive.is-list .cloud-card {
        display: flex;
        align-items: center;
        min-height: 58px;
        margin-bottom: .45rem;
        transform: none;
    }
    .encore-drive.is-list .cloud-file-card { min-height: 58px; }
    .encore-drive.is-list .cloud-preview {
        flex: 0 0 56px;
        width: 56px;
        height: 56px;
        border-radius: 11px 0 0 11px;
    }
    .encore-drive.is-list .cloud-preview i { font-size: 1.2rem; }
    .cloud-modal .modal-content { border: 0; border-radius: 14px; }
    .cloud-modal .modal-header,
    .cloud-modal .modal-footer { border-color: #edf0f5; }
    .cloud-field { margin-bottom: .85rem; }
    .cloud-field label {
        display: block;
        margin-bottom: .3rem;
        color: #667087;
        font-size: .66rem;
        font-weight: 800;
    }
    .cloud-field input,
    .cloud-field select {
        width: 100%;
        height: 41px;
        padding: 0 .75rem;
        border: 1px solid var(--cloud-border);
        border-radius: 9px;
        color: #333c50;
        font-size: .74rem;
    }
    .cloud-primary,
    .cloud-secondary {
        min-height: 37px;
        padding: .5rem .85rem;
        border: 1px solid;
        border-radius: 9px;
        font-size: .7rem;
        font-weight: 800;
    }
    .cloud-primary { border-color: var(--cloud-primary); background: var(--cloud-primary); color: #fff; }
    .cloud-secondary { border-color: var(--cloud-border); background: #fafbfe; color: #667087; }
    .cloud-trash-toolbar { margin-left: auto; }
    @media (max-width: 1100px) {
        .cloud-toolbar { flex-wrap: wrap; }
        .cloud-search { order: 3; max-width: none; flex-basis: 100%; }
        .cloud-filters { margin-left: auto; }
    }
    @media (max-width: 650px) {
        .encore-drive { padding: 0 .65rem 1rem; }
        .cloud-content { padding: 1rem; }
        .cloud-heading-row { flex-direction: column; }
        .cloud-usage { width: 100%; }
        .cloud-filters { width: 100%; flex-wrap: wrap; margin: 0; }
        .cloud-select { flex: 1; }
        .cloud-grid { grid-template-columns: 1fr; }
    }

    /* Encore Cloud responsive layout alignment */
    .cloud-toolbar {
        display: grid !important;
        grid-template-columns: auto minmax(320px, 700px) minmax(0, 1fr);
        align-items: center;
        gap: .75rem;
        min-height: 58px;
        padding: .65rem 1.25rem;
    }
    .cloud-toolbar.without-new {
        grid-template-columns: minmax(320px, 700px) minmax(0, 1fr);
    }
    .cloud-toolbar > .dropdown {
        position: relative;
        flex: none;
        margin: 0 !important;
    }
    .cloud-toolbar > input[hidden] { display: none !important; }
    .cloud-new-btn {
        height: 36px;
        min-width: 96px;
        justify-content: center;
        border-radius: 18px;
    }
    .cloud-search {
        width: 100%;
        min-width: 0;
        max-width: 700px;
        margin: 0 !important;
    }
    .cloud-search input { height: 36px; }
    .cloud-filters {
        min-width: 0;
        justify-self: end;
        margin-left: 0;
    }
    .cloud-people-select { min-width: 100px; }
    .cloud-content { padding-top: 1rem; }
    .cloud-title i { font-size: .7rem; vertical-align: middle; }
    .cloud-grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); }
    .cloud-file-card { min-height: 184px; }
    .cloud-preview { height: 128px; }
    .cloud-file-body { min-height: 56px; }
    @media (max-width: 1100px) {
        .cloud-toolbar,
        .cloud-toolbar.without-new {
            grid-template-columns: auto minmax(0, 1fr);
        }
        .cloud-search {
            grid-column: 1 / -1;
            grid-row: 2;
            max-width: none;
        }
        .cloud-filters {
            grid-column: 2;
            grid-row: 1;
        }
        .cloud-toolbar.without-new .cloud-filters {
            grid-column: 1 / -1;
        }
    }
    @media (max-width: 650px) {
        .cloud-toolbar,
        .cloud-toolbar.without-new {
            grid-template-columns: minmax(0, 1fr);
            padding: .75rem;
        }
        .cloud-toolbar > .dropdown,
        .cloud-search,
        .cloud-filters,
        .cloud-toolbar.without-new .cloud-filters {
            grid-column: 1;
            grid-row: auto;
        }
        .cloud-new-btn { width: 100%; }
        .cloud-filters {
            width: 100%;
            justify-self: stretch;
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: .15rem;
        }
        .cloud-select { flex: 0 0 auto; min-width: 105px; }
        .cloud-grid { grid-template-columns: 1fr; }
    }

    /* Isolate the New menu from legacy global dropdown positioning. */
    @media (min-width: 1101px) {
        .cloud-toolbar {
            grid-template-columns: minmax(320px, 700px) minmax(0, 1fr);
        }
        .cloud-toolbar:not(.without-new) {
            position: relative;
            padding-left: 128px;
        }
        .cloud-toolbar:not(.without-new) > .dropdown {
            position: absolute !important;
            top: 50% !important;
            right: auto !important;
            left: 20px !important;
            width: 96px;
            margin: 0 !important;
            transform: translateY(-50%) !important;
            justify-self: auto;
        }
        .cloud-toolbar:not(.without-new) .cloud-new-btn {
            position: static !important;
            inset: auto !important;
            width: 96px;
            margin: 0 !important;
            transform: none !important;
        }
    }
    @media (max-width: 1100px) and (min-width: 651px) {
        .cloud-toolbar > .dropdown {
            position: static !important;
            inset: auto !important;
            margin: 0 !important;
            transform: none !important;
            justify-self: start;
        }
        .cloud-toolbar .cloud-new-btn {
            position: static !important;
            inset: auto !important;
            margin: 0 !important;
            transform: none !important;
        }
    }
    @media (max-width: 650px) {
        .cloud-toolbar > .dropdown,
        .cloud-toolbar .cloud-new-btn {
            position: static !important;
            inset: auto !important;
            margin: 0 !important;
            transform: none !important;
        }
    }

    /* Reset legacy Argon dropdown offsets inside Encore Cloud item cards. */
    .encore-drive .cloud-card .cloud-item-dropdown {
        position: relative !important;
        inset: auto !important;
        top: auto !important;
        right: auto !important;
        bottom: auto !important;
        left: auto !important;
        display: inline-flex !important;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin: 0 0 0 auto !important;
        transform: none !important;
    }
    .encore-drive .cloud-card .cloud-item-dropdown .cloud-menu-btn {
        position: static !important;
        inset: auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0 !important;
        transform: none !important;
    }
    .encore-drive .cloud-card .cloud-item-dropdown .dropdown-menu {
        right: 0 !important;
        left: auto !important;
        margin: .25rem 0 0 !important;
    }

    /* Table-style list view */
    .cloud-list-table { display: none; }
    .encore-drive.is-list .cloud-grid { display: none !important; }
    .encore-drive.is-list .cloud-list-table { display: block; }
    .encore-drive.is-list .cloud-section { margin-top: 1.15rem; }
    .cloud-section-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: .65rem;
    }
    .cloud-section-heading .cloud-section-title { margin: 0; }
    .cloud-section-count {
        color: #6f7890;
        font-size: .68rem;
        font-weight: 700;
    }
    .cloud-list-header,
    .cloud-list-row {
        display: grid;
        grid-template-columns: 34px minmax(220px, 1fr) 130px 150px 90px 80px 34px 32px;
        align-items: center;
        min-width: 850px;
    }
    .cloud-list-table {
        overflow-x: auto;
        scrollbar-width: thin;
    }
    .cloud-list-header {
        min-height: 34px;
        border-bottom: 1px solid #d9dfeb;
        color: #929bb1;
        font-size: .64rem;
        font-weight: 800;
        letter-spacing: .02em;
        text-transform: uppercase;
    }
    .cloud-list-row {
        min-height: 43px;
        border-bottom: 1px solid #dfe4ed;
        color: #2e374b;
        font-size: .7rem;
        transition: background .15s ease, border-color .15s ease;
    }
    .cloud-list-row:hover { background: #f1f4fb; }
    .cloud-list-row.is-selected {
        border-top: 1px solid #4086ff;
        border-bottom-color: #4086ff;
        background: #e9ebff;
    }
    .cloud-list-cell { min-width: 0; padding: .3rem .45rem; }
    .cloud-list-check {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin: 0;
    }
    .cloud-list-check input {
        width: 15px;
        height: 15px;
        margin: 0;
        accent-color: #4389f8;
        cursor: pointer;
    }
    .cloud-list-name {
        display: flex;
        align-items: center;
        gap: .55rem;
        min-width: 0;
        width: 100%;
        padding: 0;
        border: 0;
        background: transparent;
        color: #293246;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .cloud-list-name:hover { color: var(--cloud-primary); text-decoration: none; }
    .cloud-list-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        overflow: hidden;
        border-radius: 8px;
        background: linear-gradient(135deg, #efedff, #e5f6f5);
        color: var(--cloud-primary);
    }
    .cloud-list-icon img { width: 100%; height: 100%; object-fit: cover; }
    .cloud-list-filename {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cloud-owner-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 23px;
        height: 23px;
        border-radius: 50%;
        background: #6e72f5;
        color: #fff;
        font-size: .58rem;
        font-weight: 800;
    }
    .cloud-list-muted {
        overflow: hidden;
        color: #667087;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cloud-list-star-form { margin: 0; text-align: center; }
    .cloud-list-star-btn {
        width: 28px;
        height: 28px;
        padding: 0;
        border: 0;
        background: transparent;
        color: #9aa4b8;
        cursor: pointer;
    }
    .cloud-list-star-btn.is-starred { color: #efb52b; }
    .cloud-list-row .cloud-item-dropdown {
        justify-self: center;
        margin: 0 !important;
    }

    /* Full-screen image and PDF preview */
    body.cloud-preview-open { overflow: hidden !important; }
    .cloud-viewer {
        position: fixed;
        inset: 0;
        z-index: 2100;
        display: none;
        flex-direction: column;
        background: rgba(17, 20, 28, .91);
        color: #fff;
    }
    .cloud-viewer.is-open { display: flex; }
    .cloud-viewer-toolbar {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: minmax(250px, 1fr) auto minmax(250px, 1fr);
        align-items: center;
        min-height: 78px;
        padding: .8rem 1.1rem;
        background: rgba(43, 47, 58, .94);
        box-shadow: 0 4px 16px rgba(0, 0, 0, .2);
    }
    .cloud-viewer-group {
        display: flex;
        align-items: center;
        gap: .4rem;
        min-width: 0;
    }
    .cloud-viewer-group.center {
        justify-self: center;
        padding: .45rem .65rem;
        border-radius: 28px;
        background: rgba(21, 24, 35, .72);
    }
    .cloud-viewer-group.end {
        justify-self: end;
        padding: .45rem .65rem;
        border-radius: 28px;
        background: rgba(21, 24, 35, .72);
    }
    .cloud-viewer-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 38px;
        width: 38px;
        height: 38px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, .1);
        color: #fff;
        cursor: pointer;
    }
    .cloud-viewer-btn:hover {
        background: rgba(255, 255, 255, .2);
        color: #fff;
        text-decoration: none;
    }
    .cloud-viewer-close { background: transparent; }
    .cloud-viewer-name {
        overflow: hidden;
        max-width: 320px;
        margin-left: .35rem;
        font-size: .78rem;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .cloud-viewer-zoom {
        min-width: 48px;
        color: #eef0f6;
        font-size: .68rem;
        font-weight: 700;
        text-align: center;
    }
    .cloud-viewer-stage {
        position: relative;
        display: flex;
        flex: 1;
        align-items: center;
        justify-content: center;
        min-height: 0;
        overflow: auto;
        padding: 2.5rem;
    }
    .cloud-viewer-image {
        display: none;
        max-width: 92vw;
        max-height: calc(100vh - 130px);
        object-fit: contain;
        transform-origin: center center;
        transition: transform .15s ease;
        box-shadow: 0 12px 38px rgba(0, 0, 0, .3);
    }
    .cloud-viewer-frame {
        display: none;
        width: min(1200px, 92vw);
        height: calc(100vh - 125px);
        border: 0;
        background: #fff;
        box-shadow: 0 12px 38px rgba(0, 0, 0, .3);
    }
    .cloud-viewer-loader {
        position: absolute;
        color: #fff;
        font-size: .75rem;
    }
    @media (max-width: 800px) {
        .cloud-viewer-toolbar {
            grid-template-columns: minmax(0, 1fr) auto;
            min-height: 64px;
            padding: .55rem;
        }
        .cloud-viewer-group.center {
            position: absolute;
            bottom: -58px;
            left: 50%;
            transform: translateX(-50%);
        }
        .cloud-viewer-name { max-width: 130px; }
        .cloud-viewer-group.end { padding: .25rem; }
        .cloud-viewer-stage { padding: 4.5rem .75rem 1rem; }
        .cloud-viewer-frame { width: 100%; height: calc(100vh - 145px); }
    }

    .encore-drive .cloud-list-row .cloud-item-dropdown {
        position: relative !important;
        inset: auto !important;
        top: auto !important;
        right: auto !important;
        bottom: auto !important;
        left: auto !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin: 0 !important;
        transform: none !important;
        justify-self: center;
    }
    .encore-drive .cloud-list-row .cloud-item-dropdown .cloud-menu-btn {
        position: static !important;
        inset: auto !important;
        margin: 0 !important;
        transform: none !important;
    }
    .encore-drive .cloud-list-row .cloud-item-dropdown .dropdown-menu {
        right: 0 !important;
        left: auto !important;
        margin: .25rem 0 0 !important;
    }

    /* Button-based previews must occupy the complete grid-card preview area. */
    .cloud-grid .cloud-file-card > button.cloud-preview {
        display: flex !important;
        width: 100% !important;
        min-width: 100% !important;
        height: 128px;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 11px 11px 0 0;
        appearance: none;
        cursor: pointer;
    }
    .cloud-grid .cloud-file-card > button.cloud-preview:focus {
        outline: 2px solid rgba(81, 68, 223, .35);
        outline-offset: -2px;
    }

    /* Keep action menus attached to their own three-dot button. */
    .encore-drive .cloud-item-dropdown > .dropdown-menu,
    .encore-drive .cloud-item-dropdown.show > .dropdown-menu {
        position: absolute !important;
        top: calc(100% + 4px) !important;
        right: 0 !important;
        bottom: auto !important;
        left: auto !important;
        z-index: 1080 !important;
        margin: 0 !important;
        transform: none !important;
        will-change: auto !important;
    }

    .encore-drive .cloud-item-dropdown.cloud-dropup > .dropdown-menu,
    .encore-drive .cloud-item-dropdown.cloud-dropup.show > .dropdown-menu {
        top: auto !important;
        bottom: calc(100% + 4px) !important;
    }
    .encore-drive .cloud-item-dropdown > .dropdown-menu {
        overscroll-behavior: contain;
        scrollbar-width: thin;
        scrollbar-color: #c8ceda transparent;
    }
    .encore-drive .cloud-item-dropdown > .dropdown-menu::-webkit-scrollbar {
        width: 5px;
    }
    .encore-drive .cloud-item-dropdown > .dropdown-menu::-webkit-scrollbar-thumb {
        border-radius: 5px;
        background: #c8ceda;
    }
    .encore-media-special {
        margin: 0 0 1.25rem;
    }
    .encore-media-special-label {
        margin: 0 0 .45rem;
        color: var(--cloud-muted);
        font-size: .66rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-transform: uppercase;
    }
    .encore-media-special-link {
        display: flex;
        align-items: center;
        gap: .85rem;
        width: min(100%, 430px);
        min-height: 76px;
        padding: .9rem 1rem;
        border: 1px solid #cfcaf9;
        border-left: 4px solid var(--cloud-primary);
        border-radius: 14px;
        background: linear-gradient(135deg, #fff 0%, #f5f3ff 100%);
        color: var(--cloud-ink);
        box-shadow: 0 7px 20px rgba(64, 56, 148, .08);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .encore-media-special-link:hover {
        transform: translateY(-2px);
        border-color: #a8a1f2;
        color: var(--cloud-ink);
        text-decoration: none;
        box-shadow: 0 11px 26px rgba(64, 56, 148, .14);
    }
    .encore-media-special-icon {
        display: inline-flex;
        flex: 0 0 48px;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 13px;
        background: var(--cloud-primary);
        color: #fff;
        font-size: 1.35rem;
    }
    .encore-media-special-copy {
        display: flex;
        min-width: 0;
        flex: 1;
        flex-direction: column;
    }
    .encore-media-special-title {
        overflow: hidden;
        color: #211b67;
        font-size: .92rem;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .encore-media-special-meta {
        margin-top: .18rem;
        color: var(--cloud-muted);
        font-size: .69rem;
        line-height: 1.35;
    }
    .encore-media-special-arrow {
        flex: 0 0 auto;
        color: var(--cloud-primary);
    }
    @media (max-width: 575.98px) {
        .encore-media-special-link {
            width: 100%;
            min-height: 68px;
            padding: .75rem;
        }
        .encore-media-special-icon {
            flex-basis: 42px;
            width: 42px;
            height: 42px;
        }
    }

.cloud-upload-card .cloud-preview { background: linear-gradient(135deg, #514b92, #303052); color: white; }
    .cloud-upload-status { padding: 0 12px 12px; }
    .cloud-upload-status small { display: block; margin-top: 7px; color: var(--cloud-muted); font-size: .68rem; overflow-wrap: anywhere; }
    .cloud-upload-action { flex-shrink: 0; border: 0; background: #f1efff; color: var(--cloud-primary); border-radius: 50%; }
    .cloud-upload-action:disabled { opacity: .45; cursor: wait; }
    .encore-drive.is-list #pendingUploadsGrid { display: grid !important; }
    .encore-drive.is-list .cloud-upload-card { display: block; }
    /* Keep filters and the search field in distinct tracks, even with the sidebar open. */
    .encore-drive .cloud-toolbar {
        grid-template-columns: auto minmax(0, 1fr) max-content;
        padding: .65rem 1.25rem;
    }
    .encore-drive .cloud-toolbar.without-new { grid-template-columns: minmax(0, 1fr) max-content; }
    .encore-drive .cloud-toolbar:not(.without-new) > .dropdown {
        position: relative !important;
        inset: auto !important;
        transform: none !important;
    }
    .encore-drive .cloud-filters { flex-wrap: wrap; justify-content: flex-end; margin: 0; }
    .encore-drive .cloud-search { min-width: 0; max-width: none; }
    .encore-drive .cloud-search input { box-sizing: border-box; }
    .encore-drive .cloud-filters { max-width: 100%; }
    .cloud-share-caption { overflow: hidden; display: block; text-overflow: ellipsis; white-space: nowrap; color: #5144df; font-size: .7rem; font-weight: 700; }
    .cloud-card-meta.cloud-share-caption { margin-top: .25rem; }
    @media (max-width: 1200px) {
        .encore-drive .cloud-toolbar { grid-template-columns: auto minmax(0, 1fr); }
        .encore-drive .cloud-toolbar.without-new { grid-template-columns: minmax(0, 1fr); }
        .encore-drive .cloud-search { grid-column: 1 / -1; grid-row: 2; }
        .encore-drive .cloud-toolbar.without-new .cloud-search { grid-row: 1; }
        .encore-drive .cloud-filters { grid-column: 2; grid-row: 1; }
        .encore-drive .cloud-toolbar.without-new .cloud-filters { grid-column: 1; grid-row: 2; }
    }
    @media (max-width: 650px) {
        .encore-drive .cloud-toolbar, .encore-drive .cloud-toolbar.without-new { grid-template-columns: minmax(0, 1fr); padding: .75rem; }
        .encore-drive .cloud-search, .encore-drive .cloud-filters, .encore-drive .cloud-toolbar.without-new .cloud-search, .encore-drive .cloud-toolbar.without-new .cloud-filters {
            grid-column: 1; grid-row: auto; width: 100%; justify-content: flex-start;
        }
        .encore-drive .cloud-toolbar:not(.without-new) > .dropdown { width: 100%; }
        .encore-drive .cloud-filters { justify-self: stretch; overflow: visible; }
    }
    </style>
@include('pages.user_storage.partials.modal_styles')

<div class="encore-drive" id="encoreDrive">
    <div class="cloud-shell">
        <div class="cloud-toolbar{{ $section === 'my-drive' ? '' : ' without-new' }}">
            @if ($section === 'my-drive')
                <div class="dropdown">
                    <button class="cloud-new-btn dropdown-toggle" type="button" data-toggle="dropdown">
                        <i class="fas fa-plus"></i>{{ __('New') }}
                    </button>
                    <div class="dropdown-menu">
                        <button class="dropdown-item" type="button" data-toggle="modal" data-target="#newFolderModal">
                            <i class="fas fa-folder-plus mr-2"></i>{{ __('New folder') }}
                        </button>
                        <button class="dropdown-item" type="button" id="uploadFilesButton">
                            <i class="fas fa-cloud-upload-alt mr-2"></i>{{ __('Upload files') }}
                        </button>
                        <button class="dropdown-item" type="button" id="uploadFolderButton">
                            <i class="fas fa-folder-open mr-2"></i>{{ __('Upload folder') }}
                        </button>
                    </div>
                </div>
                <input type="file" id="uploadFilesInput" multiple hidden>
                <input type="file" id="uploadFolderInput" webkitdirectory directory multiple hidden>
            @endif
            <input type="file" id="replaceFileInput" hidden>

            <form class="cloud-search" method="GET" action="{{ route('user-storage.index', ['section' => $section]) }}">
                <i class="fas fa-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search in Encore Cloud') }}">
                @if ($folder)
                    <input type="hidden" name="folder" value="{{ $folder->id }}">
                @endif
                @if (request('people'))<input type="hidden" name="people" value="{{ request('people') }}">@endif
                @if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
                @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                @if (request('direction'))<input type="hidden" name="direction" value="{{ request('direction') }}">@endif
            </form>

            <form class="cloud-filters" method="GET" action="{{ route('user-storage.index', ['section' => $section]) }}" id="cloudFilterForm">
                @if (request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                @if ($folder)
                    <input type="hidden" name="folder" value="{{ $folder->id }}">
                @endif
                @if ($section === 'shared' && $folder)
                    @if (request('people'))<input type="hidden" name="people" value="{{ request('people') }}">@endif
                @else
                    <select class="cloud-select cloud-people-select" name="people" aria-label="{{ __('Sharing filter') }}" onchange="this.form.submit()">
                        <option value="all">{{ $section === 'shared' ? __('All shares') : __('People') }}</option>
                        @if ($section !== 'shared')
                            <option value="owned-by-me" {{ request('people') === 'owned-by-me' ? 'selected' : '' }}>{{ __('Owned by me') }}</option>
                        @endif
                        <option value="shared-by-me" {{ request('people') === 'shared-by-me' || ($section === 'shared' && request('people') === 'owned-by-me') ? 'selected' : '' }}>{{ __('Shared by me') }}</option>
                        <option value="shared-with-me" {{ request('people') === 'shared-with-me' ? 'selected' : '' }}>{{ __('Shared with me') }}</option>
                    </select>
                @endif
                <select class="cloud-select" name="type" onchange="this.form.submit()">
                    <option value="all">{{ __('All types') }}</option>
                    <option value="folder" {{ request('type') === 'folder' ? 'selected' : '' }}>{{ __('Folders') }}</option>
                    <option value="document" {{ request('type') === 'document' ? 'selected' : '' }}>{{ __('Documents') }}</option>
                    <option value="image" {{ request('type') === 'image' ? 'selected' : '' }}>{{ __('Images') }}</option>
                    <option value="video" {{ request('type') === 'video' ? 'selected' : '' }}>{{ __('Videos') }}</option>
                    <option value="archive" {{ request('type') === 'archive' ? 'selected' : '' }}>{{ __('Archives') }}</option>
                </select>
                <select class="cloud-select" name="sort" onchange="this.form.submit()">
                    <option value="name">{{ __('Name') }}</option>
                    <option value="modified" {{ request('sort') === 'modified' ? 'selected' : '' }}>{{ __('Modified') }}</option>
                    <option value="size" {{ request('sort') === 'size' ? 'selected' : '' }}>{{ __('Size') }}</option>
                </select>
                <input type="hidden" name="direction" value="{{ request('direction', 'asc') }}" id="sortDirection">
                <button type="button" class="cloud-icon-btn" id="sortDirectionButton" title="{{ __('Reverse sort') }}">
                    <i class="fas fa-sort-amount-{{ request('direction') === 'desc' ? 'down' : 'up' }}"></i>
                </button>
                <button type="button" class="cloud-icon-btn active" id="gridViewButton" title="{{ __('Grid view') }}"><i class="fas fa-th"></i></button>
                <button type="button" class="cloud-icon-btn" id="listViewButton" title="{{ __('List view') }}"><i class="fas fa-list"></i></button>
                <button type="button" class="cloud-icon-btn" data-toggle="modal" data-target="#storageInfoModal" title="{{ __('Storage information') }}"><i class="fas fa-info-circle"></i></button>
            </form>
        </div>

        <div class="cloud-content">
            @if (session('success'))
                <div class="cloud-alert success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="cloud-alert error">{{ session('error') }}</div>
            @endif
            @if (!empty($storageError))
                <div class="cloud-alert error">{{ $storageError }}</div>
            @endif
            @if ($errors->any())
                <div class="cloud-alert error">{{ $errors->first() }}</div>
            @endif
            @if (session('storage_share_url'))
                <div class="cloud-alert success cloud-share-result">
                    <strong>{{ __('Share link:') }}</strong>
                    <input id="createdShareUrl" readonly value="{{ session('storage_share_url') }}">
                    <button type="button" class="cloud-secondary" id="copyShareUrl">{{ __('Copy') }}</button>
                </div>
            @endif

            @if ($section === 'my-drive' && !empty($encoreMediaAvailable))
                <section class="encore-media-special" aria-labelledby="encoreMediaSpecialTitle">
                    <p class="encore-media-special-label">{{ __('Shared library') }}</p>
                    <a class="encore-media-special-link" href="{{ route('user-storage.encore-media.index') }}">
                        <span class="encore-media-special-icon"><i class="fas fa-photo-video"></i></span>
                        <span class="encore-media-special-copy">
                            <span class="encore-media-special-title" id="encoreMediaSpecialTitle">{{ __('Encore Media') }}</span>
                            <span class="encore-media-special-meta">{{ __('Shared folders and media available to you') }}</span>
                        </span>
                        <i class="fas fa-chevron-right encore-media-special-arrow" aria-hidden="true"></i>
                    </a>
                </section>
            @endif

            <div class="cloud-heading-row">
                <div>
                    <p class="cloud-eyebrow">{{ __('Cloud') }}</p>
                    <h1 class="cloud-title">{{ $sectionNames[$section] }} @if($section === 'my-drive')<i class="fas fa-chevron-down ml-1"></i>@endif</h1>
                </div>

                @if ($section === 'my-drive' && config('user_storage.driver') === 'native')
                    <button type="button" class="cloud-secondary" data-toggle="modal" data-target="#desktopDriveModal">
                        <i class="fas fa-desktop mr-1" aria-hidden="true"></i>{{ __('Connect Desktop Drive') }}
                    </button>
                @endif

                @if ($section === 'trash' && ($folders->isNotEmpty() || $files->isNotEmpty()))
                    <form method="POST" action="{{ route('user-storage.trash.empty') }}" class="cloud-trash-toolbar" onsubmit="return confirm('{{ __('Permanently delete everything in Trash?') }}')">
                        @csrf
                        @method('DELETE')
                        <button class="cloud-secondary" type="submit"><i class="fas fa-trash-alt mr-1"></i>{{ __('Empty Trash') }}</button>
                    </form>
                @endif
            </div>

            @if (in_array($section, ['my-drive', 'shared'], true) && $folder)
                <div class="cloud-breadcrumbs">
                    <a href="{{ route('user-storage.index', array_filter(['section' => $section, 'people' => $section === 'shared' ? request('people') : null])) }}">
                        <i class="fas {{ $section === 'shared' ? 'fa-user-group' : 'fa-hard-drive' }} mr-1"></i>{{ $sectionNames[$section] }}
                    </a>
                    @foreach ($breadcrumbs as $crumb)
                        <i class="fas fa-chevron-right"></i>
                        <a href="{{ route('user-storage.index', array_filter(['section' => $section, 'folder' => $crumb->id, 'people' => $section === 'shared' ? request('people') : null])) }}">{{ $crumb->name }}</a>
                    @endforeach
                </div>
            @endif

            @if ($section === 'my-drive')
                <section class="cloud-section" id="pendingUploadsSection" @if($pendingUploads->isEmpty()) hidden @endif>
                    <div class="cloud-section-heading"><h2 class="cloud-section-title"><i class="fas fa-cloud-upload-alt"></i>{{ __('Unfinished uploads') }}</h2></div>
                    <p class="text-muted small">{{ __('Select the original file to resume. Saved chunks are kept for 24 hours after the last upload activity. Files return to their original destination.') }}</p>
                    <div class="cloud-grid" id="pendingUploadsGrid">
                        @foreach ($pendingUploads as $pending)
                            <article class="cloud-card cloud-file-card cloud-upload-card" id="upload-card-{{ $pending->id }}">
                                <div class="cloud-preview"><i class="fas fa-file-upload"></i></div>
                                <div class="cloud-file-body">
                                    <span class="cloud-card-copy">
                                        <span class="cloud-card-name" title="{{ $pending->original_name }}">{{ $pending->original_name }}</span>
                                        <span class="cloud-card-meta">{{ number_format($pending->total_size / 1048576, 1) }} MB</span>
                                    </span>
                                    <button type="button" class="cloud-icon-btn cloud-upload-action" data-resume-upload="{{ $pending->id }}" title="Select original file to resume" aria-label="Select original file to resume"><i class="fas fa-play" aria-hidden="true"></i></button>
                                </div>
                                <div class="cloud-upload-status">
                                    <div class="cloud-progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($pending->uploaded_chunks / max(1, $pending->total_chunks) * 100) }}"><span style="width:{{ round($pending->uploaded_chunks / max(1, $pending->total_chunks) * 100) }}%"></span></div>
                                    <small data-upload-label role="status">Paused · {{ round($pending->uploaded_chunks / max(1, $pending->total_chunks) * 100) }}% saved</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <input type="file" id="resumeSavedUploadInput" hidden>
                </section>
            @endif

            @if ($folders->isNotEmpty())
                <section class="cloud-section">
                    <div class="cloud-section-heading">
                        <h2 class="cloud-section-title"><i class="far fa-folder"></i>{{ __('Folder') }}</h2>
                        <span class="cloud-section-count">{{ $folders->count() }} {{ $folders->count() === 1 ? __('Folder') : __('Folders') }}</span>
                    </div>

                    <div class="cloud-grid">
                        @foreach ($folders as $item)
                            @php
                                $canModify = (int) $item->owner_id === (int) auth()->id() && $section !== 'trash';
                                $itemShares = $sharesByItem->get($item->id);
                            @endphp
                            <article class="cloud-card cloud-folder-card" data-cloud-item="{{ strtolower($item->name) }}">
                                @if ($item->is_starred)<i class="fas fa-star cloud-star"></i>@endif
                                @if ($section !== 'trash')
                                    <a class="cloud-folder-link" href="{{ route('user-storage.index', array_filter(['section' => $section === 'shared' ? 'shared' : 'my-drive', 'folder' => $item->id, 'people' => $section === 'shared' ? request('people') : null])) }}">
                                @else
                                    <span class="cloud-folder-link">
                                @endif
                                    <span class="cloud-folder-icon"><i class="fas fa-folder"></i></span>
                                    <span class="cloud-card-copy">
                                        <span class="cloud-card-name">{{ $item->name }}</span>
                                        <span class="cloud-card-meta">
                                            {{ $section === 'shared' ? $shareLabel($item) : $formatBytes($item->size) }}
                                            · {{ optional($item->updated_at)->diffForHumans() }}
                                        </span>
                                    </span>
                                @if ($section !== 'trash')</a>@else</span>@endif
                                @include('pages.user_storage.partials.item_menu', compact('item', 'section', 'canModify', 'itemShares'))
                            </article>
                        @endforeach
                    </div>

                    <div class="cloud-list-table" data-list-section="folders">
                        <div class="cloud-list-header">
                            <div class="cloud-list-cell"><label class="cloud-list-check"><input class="cloud-list-select-all" type="checkbox" aria-label="{{ __('Select all folders') }}"></label></div>
                            <div class="cloud-list-cell">{{ __('Name') }}</div>
                            <div class="cloud-list-cell">{{ $section === 'shared' && !$folder ? __('Shared') : __('Owner') }}</div>
                            <div class="cloud-list-cell">{{ __('Modified') }}</div>
                            <div class="cloud-list-cell">{{ __('Size') }}</div>
                            <div class="cloud-list-cell">{{ __('Type') }}</div>
                            <div class="cloud-list-cell"></div>
                            <div class="cloud-list-cell"></div>
                        </div>
                        @foreach ($folders as $item)
                            @php
                                $canModify = (int) $item->owner_id === (int) auth()->id() && $section !== 'trash';
                                $itemShares = $sharesByItem->get($item->id);
                                $ownerName = optional($item->owner)->name ?: auth()->user()->name;
                            @endphp
                            <div class="cloud-list-row" data-cloud-item="{{ strtolower($item->name) }}">
                                <div class="cloud-list-cell"><label class="cloud-list-check"><input class="cloud-list-checkbox" type="checkbox" value="{{ $item->id }}" aria-label="{{ __('Select') }} {{ $item->name }}"></label></div>
                                <div class="cloud-list-cell">
                                    @if ($section !== 'trash')
                                        <a class="cloud-list-name" href="{{ route('user-storage.index', array_filter(['section' => $section === 'shared' ? 'shared' : 'my-drive', 'folder' => $item->id, 'people' => $section === 'shared' ? request('people') : null])) }}">
                                            <span class="cloud-list-icon"><i class="fas fa-folder"></i></span>
                                            <span class="cloud-list-filename">{{ $item->name }}</span>
                                        </a>
                                    @else
                                        <span class="cloud-list-name">
                                            <span class="cloud-list-icon"><i class="fas fa-folder"></i></span>
                                            <span class="cloud-list-filename">{{ $item->name }}</span>
                                        </span>
                                    @endif
                                </div>
                                <div class="cloud-list-cell">
                                    @if ($section === 'shared' && !$folder)
                                        <span class="cloud-share-caption" title="{{ $shareLabel($item) }}">{{ $shareLabel($item) }}</span>
                                    @else
                                        <span class="cloud-owner-avatar" title="{{ $ownerName }}">{{ $initials($ownerName) }}</span>
                                    @endif
                                </div>
                                <div class="cloud-list-cell cloud-list-muted">{{ optional($item->updated_at)->format('M j, Y') }} {{ (int) $item->owner_id === (int) auth()->id() ? __('me') : '' }}</div>
                                <div class="cloud-list-cell cloud-list-muted">{{ $formatBytes($item->size) }}</div>
                                <div class="cloud-list-cell cloud-list-muted">{{ __('Folder') }}</div>
                                <div class="cloud-list-cell">
                                    @if ($canModify)
                                        <form class="cloud-list-star-form" method="POST" action="{{ route('user-storage.items.star', $item) }}">
                                            @csrf
                                            <button class="cloud-list-star-btn{{ $item->is_starred ? ' is-starred' : '' }}" type="submit" title="{{ $item->is_starred ? __('Remove star') : __('Add to Starred') }}"><i class="{{ $item->is_starred ? 'fas' : 'far' }} fa-star"></i></button>
                                        </form>
                                    @elseif ($item->is_starred)
                                        <span class="cloud-list-star-btn is-starred"><i class="fas fa-star"></i></span>
                                    @endif
                                </div>
                                <div class="cloud-list-cell">@include('pages.user_storage.partials.item_menu', compact('item', 'section', 'canModify', 'itemShares'))</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($files->isNotEmpty())
                <section class="cloud-section">
                    <div class="cloud-section-heading">
                        <h2 class="cloud-section-title"><i class="far fa-file"></i>{{ __('Files') }}</h2>
                        <span class="cloud-section-count">{{ $files->count() }} {{ $files->count() === 1 ? __('File') : __('Files') }}</span>
                    </div>

                    <div class="cloud-grid">
                        @foreach ($files as $item)
                            @php
                                $canModify = (int) $item->owner_id === (int) auth()->id() && $section !== 'trash';
                                $itemShares = $sharesByItem->get($item->id);
                                $isImage = strpos((string) $item->mime_type, 'image/') === 0;
                                $isPdf = strtolower((string) $item->mime_type) === 'application/pdf' || strtolower((string) $item->extension) === 'pdf';
                                $inlinePreview = $isImage || $isPdf;
                            @endphp
                            <article class="cloud-card cloud-file-card" data-cloud-item="{{ strtolower($item->name) }}">
                                @if ($item->is_starred)<i class="fas fa-star cloud-star"></i>@endif
                                @if ($inlinePreview)
                                    <button
                                        type="button"
                                        class="cloud-preview cloud-preview-trigger"
                                        data-preview-url="{{ route('user-storage.preview', $item) }}"
                                        data-download-url="{{ route('user-storage.download', $item) }}"
                                        data-share-action="{{ $canModify ? route('user-storage.shares.store', $item) : '' }}"
                                        data-name="{{ $item->name }}"
                                        data-mime="{{ $isPdf ? 'application/pdf' : $item->mime_type }}"
                                    >
                                @else
                                    <a class="cloud-preview" href="{{ route('user-storage.preview', $item) }}" target="_blank">
                                @endif
                                    @if ($isImage)
                                        <img loading="lazy" src="{{ route('user-storage.preview', $item) }}" alt="{{ $item->name }}">
                                    @else
                                        <i class="fas {{ $fileIcon($item) }}"></i>
                                    @endif
                                @if ($inlinePreview)</button>@else</a>@endif
                                <div class="cloud-file-body">
                                    <span class="cloud-card-copy">
                                        <span class="cloud-card-name" title="{{ $item->name }}">{{ $item->name }}</span>
                                        <span class="cloud-card-meta">{{ strtoupper($item->extension ?: __('File')) }} · {{ $formatBytes($item->size) }} · {{ optional($item->updated_at)->diffForHumans() }}</span>
                                        @if ($section === 'shared' && !$folder)
                                            <span class="cloud-card-meta cloud-share-caption" title="{{ $shareLabel($item) }}">{{ $shareLabel($item) }}</span>
                                        @endif
                                    </span>
                                    @include('pages.user_storage.partials.item_menu', compact('item', 'section', 'canModify', 'itemShares'))
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="cloud-list-table" data-list-section="files">
                        <div class="cloud-list-header">
                            <div class="cloud-list-cell"><label class="cloud-list-check"><input class="cloud-list-select-all" type="checkbox" aria-label="{{ __('Select all files') }}"></label></div>
                            <div class="cloud-list-cell">{{ __('Name') }}</div>
                            <div class="cloud-list-cell">{{ $section === 'shared' && !$folder ? __('Shared') : __('Owner') }}</div>
                            <div class="cloud-list-cell">{{ __('Modified') }}</div>
                            <div class="cloud-list-cell">{{ __('Size') }}</div>
                            <div class="cloud-list-cell">{{ __('Type') }}</div>
                            <div class="cloud-list-cell"></div>
                            <div class="cloud-list-cell"></div>
                        </div>
                        @foreach ($files as $item)
                            @php
                                $canModify = (int) $item->owner_id === (int) auth()->id() && $section !== 'trash';
                                $itemShares = $sharesByItem->get($item->id);
                                $ownerName = optional($item->owner)->name ?: auth()->user()->name;
                                $isImage = strpos((string) $item->mime_type, 'image/') === 0;
                                $isPdf = strtolower((string) $item->mime_type) === 'application/pdf' || strtolower((string) $item->extension) === 'pdf';
                                $inlinePreview = $isImage || $isPdf;
                            @endphp
                            <div class="cloud-list-row" data-cloud-item="{{ strtolower($item->name) }}">
                                <div class="cloud-list-cell"><label class="cloud-list-check"><input class="cloud-list-checkbox" type="checkbox" value="{{ $item->id }}" aria-label="{{ __('Select') }} {{ $item->name }}"></label></div>
                                <div class="cloud-list-cell">
                                    @if ($inlinePreview)
                                        <button
                                            type="button"
                                            class="cloud-list-name cloud-preview-trigger"
                                            data-preview-url="{{ route('user-storage.preview', $item) }}"
                                            data-download-url="{{ route('user-storage.download', $item) }}"
                                            data-share-action="{{ $canModify ? route('user-storage.shares.store', $item) : '' }}"
                                            data-name="{{ $item->name }}"
                                            data-mime="{{ $isPdf ? 'application/pdf' : $item->mime_type }}"
                                        >
                                    @else
                                        <a class="cloud-list-name" href="{{ route('user-storage.preview', $item) }}" target="_blank">
                                    @endif
                                        <span class="cloud-list-icon">
                                            @if ($isImage)
                                                <img loading="lazy" src="{{ route('user-storage.preview', $item) }}" alt="">
                                            @else
                                                <i class="fas {{ $fileIcon($item) }}"></i>
                                            @endif
                                        </span>
                                        <span class="cloud-list-filename">{{ $item->name }}</span>
                                    @if ($inlinePreview)</button>@else</a>@endif
                                </div>
                                <div class="cloud-list-cell">
                                    @if ($section === 'shared' && !$folder)
                                        <span class="cloud-share-caption" title="{{ $shareLabel($item) }}">{{ $shareLabel($item) }}</span>
                                    @else
                                        <span class="cloud-owner-avatar" title="{{ $ownerName }}">{{ $initials($ownerName) }}</span>
                                    @endif
                                </div>
                                <div class="cloud-list-cell cloud-list-muted">{{ optional($item->updated_at)->format('M j, Y') }} {{ (int) $item->owner_id === (int) auth()->id() ? __('me') : '' }}</div>
                                <div class="cloud-list-cell cloud-list-muted">{{ $formatBytes($item->size) }}</div>
                                <div class="cloud-list-cell cloud-list-muted">{{ strtoupper($item->extension ?: __('File')) }}</div>
                                <div class="cloud-list-cell">
                                    @if ($canModify)
                                        <form class="cloud-list-star-form" method="POST" action="{{ route('user-storage.items.star', $item) }}">
                                            @csrf
                                            <button class="cloud-list-star-btn{{ $item->is_starred ? ' is-starred' : '' }}" type="submit" title="{{ $item->is_starred ? __('Remove star') : __('Add to Starred') }}"><i class="{{ $item->is_starred ? 'fas' : 'far' }} fa-star"></i></button>
                                        </form>
                                    @elseif ($item->is_starred)
                                        <span class="cloud-list-star-btn is-starred"><i class="fas fa-star"></i></span>
                                    @endif
                                </div>
                                <div class="cloud-list-cell">@include('pages.user_storage.partials.item_menu', compact('item', 'section', 'canModify', 'itemShares'))</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($folders->isEmpty() && $files->isEmpty())
                <div class="cloud-empty">
                    <i class="far fa-folder-open"></i>
                    <strong>{{ request('search') ? __('No matching files or folders') : __('This section is empty') }}</strong>
                    <div>
                        @if ($section === 'shared' && !$folder && in_array(request('people'), ['shared-by-me', 'owned-by-me'], true))
                            {{ __('Files and folders you share with others will appear here.') }}
                        @elseif ($section === 'shared' && !$folder && request('people') === 'shared-with-me')
                            {{ __('Files and folders shared with you will appear here.') }}
                        @else
                            {{ $section === 'my-drive' ? __('Create a folder or upload your first file.') : __('Items will appear here when available.') }}
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="cloud-viewer" id="cloudPreviewViewer" aria-hidden="true">
    <div class="cloud-viewer-toolbar">
        <div class="cloud-viewer-group">
            <button type="button" class="cloud-viewer-btn cloud-viewer-close" id="cloudViewerClose" title="{{ __('Close') }}"><i class="fas fa-times"></i></button>
            <span class="cloud-viewer-btn"><i class="far fa-file" id="cloudViewerFileIcon"></i></span>
            <span class="cloud-viewer-name" id="cloudViewerName"></span>
        </div>
        <div class="cloud-viewer-group center">
            <button type="button" class="cloud-viewer-btn" id="cloudViewerZoomOut" title="{{ __('Zoom out') }}"><i class="fas fa-minus"></i></button>
            <span class="cloud-viewer-zoom" id="cloudViewerZoom">100%</span>
            <button type="button" class="cloud-viewer-btn" id="cloudViewerZoomIn" title="{{ __('Zoom in') }}"><i class="fas fa-plus"></i></button>
        </div>
        <div class="cloud-viewer-group end">
            <a class="cloud-viewer-btn" id="cloudViewerDownload" href="#" title="{{ __('Download') }}"><i class="fas fa-download"></i></a>
            <button type="button" class="cloud-viewer-btn" id="cloudViewerPrint" title="{{ __('Print') }}"><i class="fas fa-print"></i></button>
            <button type="button" class="cloud-viewer-btn" id="cloudViewerShare" title="{{ __('Share') }}"><i class="fas fa-share-alt"></i></button>
        </div>
    </div>
    <div class="cloud-viewer-stage" id="cloudViewerStage">
        <span class="cloud-viewer-loader" id="cloudViewerLoader">{{ __('Loading preview...') }}</span>
        <img class="cloud-viewer-image" id="cloudViewerImage" alt="">
        <iframe class="cloud-viewer-frame" id="cloudViewerFrame" title="{{ __('PDF preview') }}"></iframe>
    </div>
</div>

@if ($section === 'my-drive')
<div class="modal fade cloud-modal encore-storage-modal" id="newFolderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" action="{{ route('user-storage.folders.store') }}">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $folder ? $folder->id : '' }}">
            <div class="modal-header"><h5 class="modal-title">{{ __('New folder') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><div class="cloud-field"><label>{{ __('Folder name') }}</label><input name="name" maxlength="240" required autofocus></div></div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button><button class="cloud-primary" type="submit">{{ __('Create folder') }}</button></div>
        </form>
    </div>
</div>
@endif

@include('pages.user_storage.partials.desktop_drive')

<div class="modal fade cloud-modal encore-storage-modal" id="storageInfoModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">{{ __('Encore Cloud storage') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body">
                <div class="cloud-usage" style="width:100%">
                    <div class="cloud-usage-copy">
                        <span>{{ $formatBytes($profile->used_bytes) }} {{ __('used') }}</span>
                        <span>{{ $formatBytes($profile->quota_bytes) }}</span>
                    </div>
                    <div class="cloud-progress"><span style="width: {{ $usagePercent }}%"></span></div>
                </div>
                <div class="mt-3 text-muted" style="font-size:.72rem">
                    {{ $formatBytes(max(0, $profile->quota_bytes - $profile->used_bytes)) }} {{ __('available') }}
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Close') }}</button></div>
        </div>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="renameItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="renameItemForm">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">{{ __('Rename item') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><div class="cloud-field"><label>{{ __('New name') }}</label><input name="name" id="renameItemName" maxlength="240" required></div></div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button><button class="cloud-primary" type="submit">{{ __('Rename') }}</button></div>
        </form>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="moveItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="moveItemForm">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">{{ __('Move item') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><div class="cloud-field"><label>{{ __('Destination') }}</label><select name="destination_id"><option value="">{{ __('My Drive root') }}</option>@foreach($allFolders as $target)<option value="{{ $target->id }}">{{ $target->relative_path }}</option>@endforeach</select></div></div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button><button class="cloud-primary" type="submit">{{ __('Move') }}</button></div>
        </form>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="copyItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="copyItemForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title">{{ __('Copy item') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body"><div class="cloud-field"><label>{{ __('Destination') }}</label><select name="destination_id"><option value="">{{ __('My Drive root') }}</option>@foreach($allFolders as $target)<option value="{{ $target->id }}">{{ $target->relative_path }}</option>@endforeach</select></div></div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button><button class="cloud-primary" type="submit">{{ __('Copy') }}</button></div>
        </form>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="shareItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="shareItemForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title">{{ __('Share item') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body">
                <div class="cloud-field"><label>{{ __('Share type') }}</label><select name="share_type" id="shareType"><option value="internal">{{ __('EC user') }}</option>@if($settings && $settings->allow_public_links)<option value="public">{{ __('Public link') }}</option>@endif</select></div>
                <div id="internalShareFields">
                    <div class="cloud-field"><label>{{ __('User') }}</label><select name="user_id">@foreach($shareUsers as $shareUser)<option value="{{ $shareUser->id }}">{{ $shareUser->name }} — {{ $shareUser->email }}</option>@endforeach</select></div>
                    <div class="cloud-field"><label>{{ __('Permission') }}</label><select name="permission"><option value="view">{{ __('Can view') }}</option></select></div>
                </div>
                <div id="publicShareFields" style="display:none">
                    <div class="cloud-field"><label>{{ __('Password (optional)') }}</label><input type="password" name="password" minlength="6"></div>
                </div>
                <div class="cloud-field"><label>{{ __('Expires after days (optional)') }}</label><input type="number" name="expires_days" min="1" max="3650" value="{{ $settings ? $settings->default_share_expiry_days : 30 }}"></div>
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button><button class="cloud-primary" type="submit">{{ __('Share') }}</button></div>
        </form>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="itemDetailsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">{{ __('Item details') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body">
                <div class="cloud-field"><label>{{ __('Name') }}</label><div id="detailName"></div></div>
                <div class="cloud-field"><label>{{ __('Type') }}</label><div id="detailType"></div></div>
                <div class="cloud-field"><label>{{ __('Size') }}</label><div id="detailSize"></div></div>
                <div class="cloud-field"><label>{{ __('Owner') }}</label><div id="detailOwner"></div></div>
                <div class="cloud-field"><label>{{ __('Modified') }}</label><div id="detailModified"></div></div>
                <div class="cloud-field"><label>{{ __('Location') }}</label><div id="detailPath" style="word-break:break-all"></div></div>
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Close') }}</button></div>
        </div>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="versionsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">{{ __('Version history') }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button></div>
            <div class="modal-body" id="versionsContent">{{ __('Loading versions...') }}</div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Close') }}</button></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var drive = document.getElementById('encoreDrive');
    var gridButton = document.getElementById('gridViewButton');
    var listButton = document.getElementById('listViewButton');
    var preferredView = localStorage.getItem('encoreCloudView') || 'grid';

    function setView(view) {
        drive.classList.toggle('is-list', view === 'list');
        gridButton.classList.toggle('active', view === 'grid');
        listButton.classList.toggle('active', view === 'list');
        localStorage.setItem('encoreCloudView', view);
    }

    gridButton.addEventListener('click', function () { setView('grid'); });
    listButton.addEventListener('click', function () { setView('list'); });
    setView(preferredView);

    document.querySelectorAll('.cloud-list-table').forEach(function (table) {
        var selectAll = table.querySelector('.cloud-list-select-all');
        var checkboxes = Array.from(table.querySelectorAll('.cloud-list-checkbox'));

        function updateRow(checkbox) {
            var row = checkbox.closest('.cloud-list-row');
            if (row) row.classList.toggle('is-selected', checkbox.checked);
        }

        checkboxes.forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                updateRow(checkbox);
                if (selectAll) {
                    selectAll.checked = checkboxes.length > 0 && checkboxes.every(function (item) { return item.checked; });
                    selectAll.indeterminate = checkboxes.some(function (item) { return item.checked; }) && !selectAll.checked;
                }
            });
        });

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = selectAll.checked;
                    updateRow(checkbox);
                });
            });
        }
    });

    var previewViewer = document.getElementById('cloudPreviewViewer');
    var previewImage = document.getElementById('cloudViewerImage');
    var previewFrame = document.getElementById('cloudViewerFrame');
    var previewLoader = document.getElementById('cloudViewerLoader');
    var previewName = document.getElementById('cloudViewerName');
    var previewIcon = document.getElementById('cloudViewerFileIcon');
    var previewDownload = document.getElementById('cloudViewerDownload');
    var previewShare = document.getElementById('cloudViewerShare');
    var previewZoomCopy = document.getElementById('cloudViewerZoom');
    var previewStage = document.getElementById('cloudViewerStage');
    var previewZoom = 1;
    var previewType = '';
    var previewUrl = '';
    var previewShareAction = '';

    function renderPreviewZoom() {
        var percent = Math.round(previewZoom * 100);
        previewZoomCopy.textContent = percent + '%';

        if (previewType === 'application/pdf') {
            previewFrame.src = previewUrl + '#toolbar=0&navpanes=0&zoom=' + percent;
        } else {
            previewImage.style.transform = 'scale(' + previewZoom + ')';
        }
    }

    function closePreview() {
        previewViewer.classList.remove('is-open');
        previewViewer.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('cloud-preview-open');
        previewImage.removeAttribute('src');
        previewFrame.removeAttribute('src');
        previewImage.style.display = 'none';
        previewFrame.style.display = 'none';
    }

    function openPreview(button) {
        previewType = (button.dataset.mime || '').toLowerCase();
        previewUrl = button.dataset.previewUrl;
        previewShareAction = button.dataset.shareAction || '';
        previewZoom = 1;

        previewName.textContent = button.dataset.name || '{{ __('Preview') }}';
        previewDownload.href = button.dataset.downloadUrl || previewUrl;
        previewShare.style.display = previewShareAction ? 'inline-flex' : 'none';
        previewIcon.className = previewType === 'application/pdf' ? 'fas fa-file-pdf' : 'far fa-image';
        previewImage.style.display = 'none';
        previewFrame.style.display = 'none';
        previewLoader.style.display = 'block';
        previewZoomCopy.textContent = '100%';
        previewViewer.classList.add('is-open');
        previewViewer.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cloud-preview-open');

        if (previewType === 'application/pdf') {
            previewFrame.style.display = 'block';
            previewFrame.onload = function () { previewLoader.style.display = 'none'; };
            previewFrame.src = previewUrl + '#toolbar=0&navpanes=0&zoom=100';
        } else {
            previewImage.style.display = 'block';
            previewImage.alt = button.dataset.name || '';
            previewImage.onload = function () { previewLoader.style.display = 'none'; };
            previewImage.onerror = function () { previewLoader.textContent = '{{ __('Unable to load preview.') }}'; };
            previewImage.src = previewUrl;
            previewImage.style.transform = 'scale(1)';
        }
    }

    document.querySelectorAll('.cloud-preview-trigger').forEach(function (button) {
        button.addEventListener('click', function () { openPreview(button); });
    });

    document.getElementById('cloudViewerClose').addEventListener('click', closePreview);
    previewViewer.addEventListener('click', function (event) {
        if (event.target === previewViewer || event.target === previewStage) closePreview();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && previewViewer.classList.contains('is-open')) closePreview();
    });

    document.getElementById('cloudViewerZoomOut').addEventListener('click', function () {
        previewZoom = Math.max(.25, previewZoom - .25);
        renderPreviewZoom();
    });
    document.getElementById('cloudViewerZoomIn').addEventListener('click', function () {
        previewZoom = Math.min(3, previewZoom + .25);
        renderPreviewZoom();
    });
    document.getElementById('cloudViewerPrint').addEventListener('click', function () {
        if (previewType === 'application/pdf') {
            try {
                previewFrame.contentWindow.focus();
                previewFrame.contentWindow.print();
            } catch (error) {
                window.open(previewUrl, '_blank');
            }
            return;
        }

        var printWindow = window.open('', '_blank');
        if (!printWindow) return;
        printWindow.document.write('<html><head><title>' + previewName.textContent + '</title></head><body style="margin:0;text-align:center;background:#222"><img src="' + previewUrl + '" style="max-width:100%;height:auto"></body></html>');
        printWindow.document.close();
        printWindow.focus();
        setTimeout(function () { printWindow.print(); }, 400);
    });
    previewShare.addEventListener('click', function () {
        if (!previewShareAction) return;
        closePreview();
        document.getElementById('shareItemForm').action = previewShareAction;
        if (window.jQuery) {
            window.jQuery('#shareItemModal').modal('show');
        }
    });

    if (window.jQuery) {
        window.jQuery('.cloud-item-dropdown').on('shown.bs.dropdown', function () {
            var dropdown = this;
            var menu = dropdown.querySelector('.dropdown-menu');
            var button = dropdown.querySelector('.cloud-menu-btn');
            if (!menu || !button) return;

            dropdown.classList.remove('cloud-dropup');
            menu.style.removeProperty('max-height');
            menu.style.removeProperty('overflow-y');

            var buttonRect = button.getBoundingClientRect();
            var menuHeight = Math.max(menu.scrollHeight, menu.getBoundingClientRect().height);
            var footerClearance = 64;
            var spaceBelow = window.innerHeight - buttonRect.bottom - footerClearance;
            var spaceAbove = buttonRect.top - 12;
            var openUp = spaceBelow < menuHeight + 8 && spaceAbove > spaceBelow;

            dropdown.classList.toggle('cloud-dropup', openUp);

            var availableSpace = openUp ? spaceAbove : spaceBelow;
            if (menuHeight > availableSpace) {
                menu.style.setProperty('max-height', Math.max(170, availableSpace - 8) + 'px', 'important');
                menu.style.setProperty('overflow-y', 'auto', 'important');
            }
        });

        window.jQuery('.cloud-item-dropdown').on('hidden.bs.dropdown', function () {
            var menu = this.querySelector('.dropdown-menu');
            this.classList.remove('cloud-dropup');
            if (menu) {
                menu.style.removeProperty('max-height');
                menu.style.removeProperty('overflow-y');
            }
        });
    }

    document.getElementById('sortDirectionButton').addEventListener('click', function () {
        var direction = document.getElementById('sortDirection');
        direction.value = direction.value === 'desc' ? 'asc' : 'desc';
        document.getElementById('cloudFilterForm').submit();
    });

    document.querySelectorAll('.cloud-rename-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('renameItemForm').action = button.dataset.action;
            document.getElementById('renameItemName').value = button.dataset.name;
        });
    });
    document.querySelectorAll('.cloud-move-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('moveItemForm').action = button.dataset.action;
        });
    });
    document.querySelectorAll('.cloud-copy-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('copyItemForm').action = button.dataset.action;
        });
    });
    document.querySelectorAll('.cloud-share-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('shareItemForm').action = button.dataset.action;
        });
    });

    document.querySelectorAll('.cloud-details-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('detailName').textContent = button.dataset.name;
            document.getElementById('detailType').textContent = button.dataset.type;
            document.getElementById('detailSize').textContent = button.dataset.size;
            document.getElementById('detailOwner').textContent = button.dataset.owner;
            document.getElementById('detailModified').textContent = button.dataset.modified;
            document.getElementById('detailPath').textContent = button.dataset.path;
        });
    });

    var shareType = document.getElementById('shareType');
    if (shareType) {
        shareType.addEventListener('change', function () {
            document.getElementById('internalShareFields').style.display = shareType.value === 'internal' ? '' : 'none';
            document.getElementById('publicShareFields').style.display = shareType.value === 'public' ? '' : 'none';
        });
    }

    var copyShare = document.getElementById('copyShareUrl');
    if (copyShare) {
        copyShare.addEventListener('click', function () {
            var input = document.getElementById('createdShareUrl');
            input.select();
            navigator.clipboard.writeText(input.value);
            copyShare.textContent = '{{ __('Copied') }}';
        });
    }

    var csrf = '{{ csrf_token() }}';
    var versionsContent = document.getElementById('versionsContent');
    document.querySelectorAll('.cloud-versions-trigger').forEach(function (button) {
        button.addEventListener('click', async function () {
            versionsContent.textContent = '{{ __('Loading versions...') }}';
            try {
                var response = await fetch(button.dataset.url, {headers: {'Accept': 'application/json'}});
                var payload = await response.json();
                if (!payload.versions.length) {
                    versionsContent.textContent = '{{ __('No previous versions are available.') }}';
                    return;
                }
                versionsContent.innerHTML = '';
                payload.versions.forEach(function (version) {
                    var form = document.createElement('form');
                    form.method = 'POST';
                    form.action = version.restore_url;
                    form.className = 'd-flex align-items-center justify-content-between border-bottom py-2';
                    form.innerHTML = '<input type="hidden" name="_token" value="' + csrf + '">'
                        + '<span><strong>Version ' + version.version + '</strong><small class="d-block text-muted">' + version.created_at + '</small></span>'
                        + '<button class="cloud-secondary" type="submit">{{ __('Restore') }}</button>';
                    versionsContent.appendChild(form);
                });
            } catch (error) {
                versionsContent.textContent = '{{ __('Unable to load version history.') }}';
            }
        });
    });

    var uploadButton = document.getElementById('uploadFilesButton');
    var uploadInput = document.getElementById('uploadFilesInput');
    var uploadFolderButton = document.getElementById('uploadFolderButton');
    var uploadFolderInput = document.getElementById('uploadFolderInput');
    var replaceInput = document.getElementById('replaceFileInput');
    var replaceItemId = null;
    var startUrl = '{{ route('user-storage.uploads.start') }}';
    var chunkUrlTemplate = '{{ route('user-storage.uploads.chunk', ['upload' => '__UPLOAD__']) }}';
    var completeUrlTemplate = '{{ route('user-storage.uploads.complete', ['upload' => '__UPLOAD__']) }}';
    var currentParentId = '{{ $folder ? $folder->id : '' }}';
    var statusUrlTemplate = '{{ route('user-storage.uploads.status', ['upload' => '__UPLOAD__']) }}';

    if (uploadButton) {
        uploadButton.addEventListener('click', function () { uploadInput.click(); });
        uploadInput.addEventListener('change', function () { uploadFiles(Array.from(uploadInput.files), null); });
        uploadFolderButton.addEventListener('click', function () { uploadFolderInput.click(); });
        uploadFolderInput.addEventListener('change', function () { uploadFiles(Array.from(uploadFolderInput.files), null); });
    }

    if (replaceInput) {
        replaceInput.addEventListener('change', function () {
            uploadFiles(Array.from(replaceInput.files), replaceItemId);
        });
        document.querySelectorAll('.cloud-replace-trigger').forEach(function (button) {
            button.addEventListener('click', function () {
                replaceItemId = button.dataset.item;
                replaceInput.value = '';
                replaceInput.click();
            });
        });
    }

    async function jsonRequest(url, options, timeout = 60000) {
        var controller = new AbortController();
        var timer = timeout ? setTimeout(function () { controller.abort(); }, timeout) : null;
        var response;
        var payload;
        try {
            response = await fetch(url, Object.assign({}, options, {signal: controller.signal}));
            payload = await response.json().catch(function () { return {}; });
        } finally {
            clearTimeout(timer);
        }
        var message = payload.message;
        if (response.status === 413) {
            message = 'The server rejected the upload size (HTTP 413). Reduce USER_STORAGE_UPLOAD_CHUNK_BYTES or increase the server request limit, then restart the upload.';
        } else if (response.status === 419 || response.status === 401 || response.redirected) {
            message = 'Your session has expired. Refresh the page and sign in again before restarting the upload.';
        } else if (!message) {
            message = 'The upload request failed (HTTP ' + response.status + '). Check the server logs and upload limits.';
        }
        if (!response.ok || payload.success !== true || response.redirected) {
            var error = new Error(message);
            error.status = response.status;
            throw error;
        }
        return payload;
    }

    function updateUploadCard(job, label, state, percent) {
        var grid = document.getElementById('pendingUploadsGrid');
        if (!grid || !job) return;
        var id = job.cardId || (job.session ? String(job.session.upload_id) : (job.cardId = 'new-' + Date.now()));
        var card = document.getElementById('upload-card-' + id);
        if (!card) {
            card = document.createElement('article');
            card.id = 'upload-card-' + id;
            card.className = 'cloud-card cloud-file-card cloud-upload-card';
            card.innerHTML = '<div class="cloud-preview"><i class="fas fa-file-upload"></i></div><div class="cloud-file-body"><span class="cloud-card-copy"><span class="cloud-card-name"></span><span class="cloud-card-meta"></span></span><button type="button" class="cloud-icon-btn cloud-upload-action"><i aria-hidden="true"></i></button></div><div class="cloud-upload-status"><div class="cloud-progress" role="progressbar" aria-label="Upload progress" aria-valuemin="0" aria-valuemax="100"><span></span></div><small data-upload-label role="status"></small></div>';
            card.querySelector('.cloud-card-name').textContent = job.file.name;
            card.querySelector('.cloud-card-name').title = job.file.name;
            card.querySelector('.cloud-card-meta').textContent = (job.file.size / 1048576).toFixed(1) + ' MB';
            grid.appendChild(card);
        }
        document.getElementById('pendingUploadsSection').hidden = false;
        card.querySelector('[data-upload-label]').textContent = label;
        var button = card.querySelector('button');
        button.dataset.resumeUpload = job.session ? String(job.session.upload_id) : id;
        state = state || 'paused';
        button.dataset.action = state === 'uploading' ? 'pause' : 'resume';
        button.disabled = ['checking', 'finishing', 'completed', 'pausing'].includes(state);
        button.title = state === 'uploading' ? 'Pause upload' : 'Resume upload';
        button.setAttribute('aria-label', button.title);
        button.querySelector('i').className = 'fas ' + (state === 'uploading' ? 'fa-pause' : state === 'completed' ? 'fa-check' : 'fa-play');
        if (percent !== undefined) {
            var progress = card.querySelector('[role="progressbar"]');
            progress.setAttribute('aria-valuenow', percent);
            progress.querySelector('span').style.width = percent + '%';
        }
    }

    async function verifyResumeFile(file, status) {
        if (file.size !== status.total_size) throw new Error('Please select the original file. Its size does not match.');
        if (!window.crypto || !window.crypto.subtle) throw new Error('File verification requires a secure HTTPS connection.');
        for (var index of status.received_chunks) {
            var bytes = await file.slice(index * status.chunk_size, Math.min((index + 1) * status.chunk_size, file.size)).arrayBuffer();
            var digest = await window.crypto.subtle.digest('SHA-256', bytes);
            var hash = Array.from(new Uint8Array(digest), function (byte) { return byte.toString(16).padStart(2, '0'); }).join('');
            if (hash !== status.chunk_hashes[index]) throw new Error('This file does not match the saved upload. Select the original file.');
        }
    }

    var savedUploadInput = document.getElementById('resumeSavedUploadInput');
    var selectedUploadId = null;
    var pendingGrid = document.getElementById('pendingUploadsGrid');
    if (pendingGrid) {
        pendingGrid.addEventListener('click', function (event) {
            var button = event.target.closest('[data-resume-upload]');
            if (!button) return;
            if (button.dataset.action === 'pause') { requestUploadPause(); return; }
            if (uploading) { alert('Pause the current upload first.'); return; }
            var id = button.dataset.resumeUpload;
            if (uploadQueue.length) {
                if ((uploadQueue[0].session && String(uploadQueue[0].session.upload_id) === id) || uploadQueue[0].cardId === id) runUploadQueue();
                else alert('Finish the current upload queue before resuming another file.');
                return;
            }
            selectedUploadId = id;
            savedUploadInput.value = '';
            savedUploadInput.click();
        });
        savedUploadInput.addEventListener('change', async function () {
            var file = savedUploadInput.files[0];
            if (!file || uploading || uploadQueue.length) return;
            uploading = true;
            var resumeJob = {file: file, session: {upload_id: selectedUploadId}};
            updateUploadCard(resumeJob, 'Checking selected file…', 'checking');
            var ready = false;
            try {
                var status = await jsonRequest(statusUrlTemplate.replace('__UPLOAD__', selectedUploadId) + '?verify=1', {
                    headers: {'Accept': 'application/json'}, cache: 'no-store'
                }, 0);
                if (status.status === 'completed') { window.location.reload(); return; }
                await verifyResumeFile(file, status);
                uploadQueue = [{file: file, session: status}];
                ready = true;
            } catch (error) {
                updateUploadCard(resumeJob, error.message, 'paused');
            } finally {
                uploading = false;
            }
            if (ready) await runUploadQueue();
        });
    }

    var uploadQueue = [];
    var uploading = false;
    var pauseRequested = false;
    var waitingForConnection = false;
    function requestUploadPause() {
        pauseRequested = true;
        waitingForConnection = false;
        updateUploadCard(uploadQueue[0], 'Pausing after the current request…', 'pausing');
    }
    window.addEventListener('online', function () {
        if (waitingForConnection && !uploading) runUploadQueue();
    });
    window.addEventListener('beforeunload', function (event) {
        if (uploadQueue.length) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    function uploadFiles(files, replacementId) {
        if (!files.length) return;
        if (uploadQueue.length || uploading) {
            alert('Resume the current upload queue before selecting more files.');
            return;
        }
        uploadQueue = files.map(function (file) {
            return {file: file, replacementId: replacementId, session: null};
        });
        runUploadQueue();
    }

    async function runUploadQueue() {
        if (uploading || !uploadQueue.length) return;
        uploading = true;
        pauseRequested = false;
        waitingForConnection = false;
        try {
            while (uploadQueue.length) {
                var job = uploadQueue[0];
                var file = job.file;
                updateUploadCard(job, 'Preparing upload…', 'checking', 0);
                if (!job.session) {
                    job.session = await jsonRequest(startUrl, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                        body: JSON.stringify({
                            name: file.name,
                            size: file.size,
                            parent_id: currentParentId || null,
                            replace_item_id: job.replacementId || null,
                            relative_directory: file.webkitRelativePath
                                ? file.webkitRelativePath.split('/').slice(0, -1).join('/') : null
                        })
                    });
                }
                var start = job.session;
                updateUploadCard(job, 'Checking saved progress…', 'checking');
                var status = await jsonRequest(statusUrlTemplate.replace('__UPLOAD__', start.upload_id), {
                    headers: {'Accept': 'application/json'}, cache: 'no-store'
                });
                // A completion response can be lost even though the server saved the file.
                if (status.status === 'completed') {
                    updateUploadCard(job, 'Completed', 'completed', 100);
                    uploadQueue.shift();
                    continue;
                }
                var received = new Set(status.received_chunks);
                updateUploadCard(job, 'Uploading', 'uploading', Math.round(received.size / start.total_chunks * 100));
                for (var index = 0; index < start.total_chunks; index++) {
                    if (pauseRequested) break;
                    if (received.has(index)) continue;
                    var begin = index * start.chunk_size;
                    var form = new FormData();
                    form.append('_token', csrf);
                    form.append('index', index);
                    form.append('chunk', file.slice(begin, Math.min(begin + start.chunk_size, file.size)), file.name + '.part');
                    var attempts = 0;
                    while (true) {
                        try {
                            await jsonRequest(chunkUrlTemplate.replace('__UPLOAD__', start.upload_id), {
                                method: 'POST', headers: {'Accept': 'application/json'}, body: form
                            });
                            received.add(index);
                            break;
                        } catch (error) {
                            attempts++;
                            if (pauseRequested) break;
                            if (!navigator.onLine || attempts >= 3 || (error.status >= 400 && error.status < 500 && error.status !== 408 && error.status !== 429)) throw error;
                            await new Promise(function (resolve) { setTimeout(resolve, attempts * 1000); });
                            if (pauseRequested) break;
                        }
                    }
                    var percent = Math.round(received.size / start.total_chunks * 100);
                    updateUploadCard(job, percent + '% uploaded', 'uploading', percent);
                }
                if (pauseRequested) {
                    updateUploadCard(job, 'Paused · ' + Math.round(received.size / start.total_chunks * 100) + '% saved');
                    break;
                }
                updateUploadCard(job, 'Finishing upload…', 'finishing', 100);
                await jsonRequest(completeUrlTemplate.replace('__UPLOAD__', start.upload_id), {
                    method: 'POST', headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}
                }, 0);
                uploadQueue.shift();
                updateUploadCard(job, 'Completed', 'completed', 100);
            }
            if (!uploadQueue.length) {
                window.location.reload();
            }
        } catch (error) {
            waitingForConnection = !navigator.onLine && !pauseRequested;
            if (uploadQueue.length) updateUploadCard(uploadQueue[0], waitingForConnection
                ? 'Offline · Resumes when connected'
                : error.message + ' Click resume to retry.', 'paused');
        } finally {
            uploading = false;
        }
    }
});
</script>
@endsection
