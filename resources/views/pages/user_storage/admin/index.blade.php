@extends('layouts.app', ['activePage' => 'user_storage_admin', 'titlePage' => __('Storage Management')])

@section('order-header')
    <span>Encore Cloud</span>
@endsection

@section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">
        <i class="fas fa-arrow-left mr-2"></i>{{ __('BACK TO HOME') }}
    </a>
@endsection

@section('content')
@php
    // Historical status messages may still contain the old provider branding.
    $webDiskText = static function ($message) {
        return preg_replace('/\b(?:Webuzo|Encoredisk)(?: Web Disk)?\b/', 'Web Disk', (string) $message);
    };
    $toGb = function ($bytes) {
        return round(((int) $bytes) / 1073741824, 2);
    };
    $formatBytes = function ($bytes) {
        $bytes = (int) $bytes;
        if ($bytes >= 1099511627776) {
            return number_format($bytes / 1099511627776, 2) . ' TB';
        }
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        return number_format($bytes / 1024, 1) . ' KB';
    };
    $globalUsagePercent = $stats['quota_bytes'] > 0
        ? min(100, round(($stats['used_bytes'] / $stats['quota_bytes']) * 100, 1))
        : 0;
@endphp

<style>
    .storage-admin-page,
    .storage-admin-modal {
        --cloud-ink: #151b2b;
        --cloud-muted: #8991a5;
        --cloud-border: #dfe4ef;
        --cloud-surface: #fff;
        --cloud-canvas: #f7f9fc;
        --cloud-primary: #5144df;
        --cloud-success: #18a77b;
        --cloud-warning: #d8982d;
        --cloud-danger: #e45361;
    }

    .storage-admin-page {
        padding: 0 1.5rem 2rem;
        color: var(--cloud-ink);
    }

    .storage-admin-shell {
        min-height: calc(100vh - 145px);
        overflow: hidden;
        border: 1px solid var(--cloud-border);
        border-radius: 18px;
        background: var(--cloud-canvas);
    }

    .storage-admin-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.2rem 1.6rem;
        border-bottom: 1px solid var(--cloud-border);
        background: var(--cloud-surface);
    }

    .storage-search-form {
        display: flex;
        align-items: center;
        gap: .65rem;
        width: min(66%, 850px);
    }

    .storage-search {
        position: relative;
        flex: 1;
    }

    .storage-search input,
    .storage-filter {
        height: 44px;
        border: 1px solid var(--cloud-border);
        outline: 0;
        background: #fafbfe;
        color: var(--cloud-ink);
    }

    .storage-search input {
        width: 100%;
        padding: 0 1rem 0 2.8rem;
        border-radius: 24px;
    }

    .storage-search i {
        position: absolute;
        top: 50%;
        left: 1rem;
        transform: translateY(-50%);
        color: #8790a4;
    }

    .storage-filter {
        min-width: 140px;
        padding: 0 .9rem;
        border-radius: 22px;
        font-size: .78rem;
    }

    .storage-api-state {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .55rem .85rem;
        border: 1px solid #dfe4ef;
        border-radius: 20px;
        background: #fafbfe;
        color: #687187;
        font-size: .75rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .storage-api-state .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: {{ $localStorageReady ? '#18a77b' : '#e45361' }};
    }

    .storage-admin-content {
        padding: 1.55rem 1.6rem 3rem;
    }

    .storage-eyebrow {
        margin: 0 0 .2rem;
        font-size: .78rem;
        font-weight: 700;
    }

    .storage-page-title {
        margin: 0;
        font-size: 2rem;
        font-weight: 700;
        letter-spacing: -.03em;
    }

    .storage-page-subtitle {
        margin: .35rem 0 1.6rem;
        color: var(--cloud-muted);
        font-size: .82rem;
    }

    .storage-alert {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
        padding: .85rem 1rem;
        border: 1px solid;
        border-radius: 12px;
        font-size: .8rem;
    }

    .storage-alert.success {
        border-color: #bce9dc;
        background: #effbf7;
        color: #10785a;
    }

    .storage-alert.warning {
        border-color: #f1dcad;
        background: #fff9ed;
        color: #805a18;
    }

    .storage-alert.error {
        border-color: #f4c6cb;
        background: #fff4f5;
        color: #b63846;
    }

    .storage-password-card {
        margin-bottom: 1rem;
        padding: 1rem;
        border: 1px solid #c9c5fb;
        border-radius: 12px;
        background: #f3f2ff;
    }

    .storage-password-line {
        display: flex;
        align-items: center;
        gap: .65rem;
        flex-wrap: wrap;
    }

    .storage-password-value {
        padding: .55rem .75rem;
        border: 1px dashed #aaa4ef;
        border-radius: 8px;
        background: #fff;
        font-family: monospace;
        font-size: .82rem;
        color: var(--cloud-ink, #222b45);
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .storage-password-control {
        display: flex;
        align-items: center;
        gap: .4rem;
        flex: 1 1 16rem;
        min-width: 0;
        max-width: 100%;
    }

    .storage-password-control input {
        flex: 1 1 auto;
        width: 0;
        min-width: 0;
        height: 36px;
    }

    .storage-password-control button {
        flex: 0 0 auto;
    }

    .storage-password-feedback {
        color: var(--cloud-muted, #5e687e);
        font-size: .78rem;
    }

    .storage-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: .85rem;
        margin-bottom: 1.35rem;
    }

    .storage-stat {
        padding: 1rem;
        border: 1px solid var(--cloud-border);
        border-radius: 13px;
        background: var(--cloud-surface);
    }

    .storage-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #798297;
        font-size: .72rem;
        font-weight: 700;
    }

    .storage-stat-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f0efff;
        color: var(--cloud-primary);
    }

    .storage-stat-value {
        display: block;
        margin-top: .55rem;
        font-size: 1.45rem;
        font-weight: 800;
    }

    .storage-stat-meta {
        color: #a0a6b4;
        font-size: .68rem;
    }

    .storage-progress {
        width: 100%;
        height: 6px;
        margin-top: .65rem;
        overflow: hidden;
        border-radius: 999px;
        background: #edf0f6;
    }

    .storage-progress span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #5144df, #2bb7ad);
    }

    .storage-tabs {
        display: flex;
        gap: .45rem;
        margin-bottom: 1rem;
        padding: .35rem;
        overflow-x: auto;
        border: 1px solid var(--cloud-border);
        border-radius: 13px;
        background: #fff;
    }

    .storage-tab-button {
        flex: 0 0 auto;
        padding: .6rem .95rem;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #747d91;
        font-size: .76rem;
        font-weight: 700;
        cursor: pointer;
    }

    .storage-tab-button.active {
        background: #efeeff;
        color: var(--cloud-primary);
    }

    a.storage-tab-button:hover {
        text-decoration: none;
        color: var(--cloud-primary);
    }

    .webuzo-account-tools {
        display: flex;
        align-items: center;
        gap: .65rem;
        flex-wrap: wrap;
        padding: .85rem 1rem;
        border-bottom: 1px solid var(--cloud-border);
    }

    .webuzo-account-tools .storage-search {
        flex: 1 1 14rem;
        min-width: 0;
    }

    .webuzo-account-path {
        max-width: 24rem;
        overflow-wrap: anywhere;
        white-space: normal;
    }

    .webuzo-account-actions {
        display: flex;
        gap: .35rem;
        flex-wrap: wrap;
        align-items: center;
    }

    .storage-panel {
        display: none;
    }

    .storage-panel.active {
        display: block;
    }

    .storage-card {
        overflow: hidden;
        border: 1px solid var(--cloud-border);
        border-radius: 13px;
        background: #fff;
    }

    .storage-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .95rem 1rem;
        border-bottom: 1px solid var(--cloud-border);
    }

    .storage-card-header h2 {
        margin: 0;
        font-size: .92rem;
        font-weight: 800;
    }

    .storage-table-wrap {
        overflow-x: auto;
    }

    .storage-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .85rem 1rem;
        border-top: 1px solid var(--cloud-border);
        background: #fff;
    }

    .storage-pagination-summary {
        margin: 0;
        color: #7b8498;
        font-size: .7rem;
        font-weight: 600;
    }

    .storage-pagination-links {
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    .storage-page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        min-width: 34px;
        height: 34px;
        padding: 0 .65rem;
        border: 1px solid #dfe4ef;
        border-radius: 9px;
        background: #fff;
        color: #606a80;
        font-size: .7rem;
        font-weight: 700;
        line-height: 1;
        transition: border-color .18s ease, background .18s ease, color .18s ease;
    }

    a.storage-page-link:hover {
        border-color: #c7c2fb;
        background: #f5f3ff;
        color: var(--cloud-primary);
        text-decoration: none;
    }

    .storage-page-link.active {
        border-color: var(--cloud-primary);
        background: var(--cloud-primary);
        color: #fff;
    }

    .storage-page-link.disabled {
        cursor: not-allowed;
        opacity: .45;
    }

    .storage-page-ellipsis {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 34px;
        color: #9aa1b0;
        font-size: .75rem;
    }

    @media (max-width: 640px) {
        .storage-pagination {
            align-items: flex-start;
            flex-direction: column;
        }

        .storage-pagination-links {
            flex-wrap: wrap;
        }

        .storage-page-label {
            display: none;
        }
    }

    .storage-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
    }

    .storage-table th,
    .storage-table td {
        padding: .8rem .75rem;
        border-bottom: 1px solid #edf0f5;
        vertical-align: middle;
        white-space: nowrap;
    }

    .storage-table th {
        background: #fafbfe;
        color: #798297;
        font-size: .66rem;
        font-weight: 800;
        letter-spacing: .03em;
        text-transform: uppercase;
    }

    .storage-table td {
        color: #394257;
        font-size: .75rem;
    }

    .storage-user {
        display: flex;
        align-items: center;
        gap: .65rem;
        min-width: 200px;
    }

    .storage-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #5144df, #7b70ef);
        color: #fff;
        font-size: .72rem;
        font-weight: 800;
    }

    .storage-user strong,
    .storage-user small {
        display: block;
    }

    .storage-user small {
        max-width: 190px;
        overflow: hidden;
        color: #9aa1b0;
        font-size: .65rem;
        text-overflow: ellipsis;
    }

    .storage-badge {
        display: inline-flex;
        align-items: center;
        padding: .28rem .55rem;
        border-radius: 12px;
        font-size: .64rem;
        font-weight: 800;
        text-transform: capitalize;
    }

    .storage-badge.enabled {
        background: #e8f8f2;
        color: #11815f;
    }

    .storage-badge.suspended {
        background: #fff4df;
        color: #a76d0b;
    }

    .storage-badge.disabled,
    .storage-badge.unconfigured {
        background: #f5f0f1;
        color: #9a6470;
    }

    .storage-user-usage {
        min-width: 145px;
    }

    .storage-user-usage .storage-progress {
        margin-top: .3rem;
    }

    .storage-actions {
        display: flex;
        align-items: center;
        gap: .35rem;
    }

    .storage-actions form {
        margin: 0;
    }

    .storage-icon-btn,
    .storage-primary-btn,
    .storage-secondary-btn,
    .storage-danger-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        border: 1px solid;
        cursor: pointer;
        font-size: .7rem;
        font-weight: 700;
    }

    .storage-icon-btn {
        width: 32px;
        height: 32px;
        padding: 0;
        border-color: #e1e5ee;
        border-radius: 9px;
        background: #fafbfe;
        color: #697389;
    }

    .storage-icon-btn:disabled,
    .storage-secondary-btn:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .storage-icon-btn:hover:not(:disabled) {
        border-color: #c9c5fb;
        color: var(--cloud-primary);
    }

    .storage-primary-btn,
    .storage-secondary-btn,
    .storage-danger-btn {
        min-height: 36px;
        padding: .55rem .85rem;
        border-radius: 9px;
    }

    .storage-primary-btn {
        border-color: var(--cloud-primary);
        background: var(--cloud-primary);
        color: #fff;
    }

    .storage-secondary-btn {
        border-color: #dfe4ef;
        background: #fafbfe;
        color: #5e687e;
    }

    .storage-danger-btn {
        border-color: #f0c7cc;
        background: #fff3f4;
        color: #c34452;
    }

    .storage-settings-grid,
    .storage-health-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }

    .storage-form-card,
    .storage-health-card {
        padding: 1rem;
        border: 1px solid var(--cloud-border);
        border-radius: 12px;
        background: #fff;
    }

    .storage-form-card h3,
    .storage-health-card h3 {
        margin: 0 0 1rem;
        font-size: .86rem;
        font-weight: 800;
    }

    .storage-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }

    .storage-field {
        margin-bottom: .85rem;
    }

    .storage-field label {
        display: block;
        margin-bottom: .35rem;
        color: #657087;
        font-size: .68rem;
        font-weight: 800;
    }

    .storage-field input,
    .storage-field select,
    .storage-field textarea {
        width: 100%;
        min-height: 40px;
        padding: .55rem .7rem;
        border: 1px solid #dfe4ef;
        border-radius: 9px;
        outline: 0;
        background: #fafbfe;
        color: #30394d;
        font-size: .75rem;
    }

    .storage-field input:focus,
    .storage-field select:focus,
    .storage-field textarea:focus {
        border-color: #aaa4f5;
        box-shadow: 0 0 0 3px rgba(81, 68, 223, .08);
    }

    .storage-checkboxes {
        display: grid;
        gap: .6rem;
        margin-bottom: 1rem;
    }

    .storage-check {
        display: flex;
        align-items: center;
        gap: .55rem;
        color: #59647a;
        font-size: .74rem;
    }

    .storage-check input {
        width: 16px;
        height: 16px;
    }

    .storage-health-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .7rem 0;
        border-bottom: 1px solid #edf0f5;
        color: #5d687d;
        font-size: .74rem;
    }

    .storage-health-row:last-child {
        border-bottom: 0;
    }

    .storage-own-folder {
        grid-column: 1 / -1;
    }

    .storage-own-folder strong {
        min-width: 0;
        overflow-wrap: anywhere;
        text-align: right;
    }

    .storage-connection-results {
        margin-top: .75rem;
        overflow-wrap: anywhere;
    }

    .storage-connection-results .storage-health-row {
        align-items: flex-start;
    }

    .storage-connection-results .storage-health-row > div {
        min-width: 0;
        flex: 1;
    }

    .storage-connection-results .storage-health-row small {
        display: block;
        margin-top: .25rem;
        line-height: 1.5;
    }

    .storage-own-folder-actions button:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    .storage-own-folder-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .6rem;
        margin-top: .7rem;
    }

    .storage-log-action {
        color: var(--cloud-primary);
        font-family: monospace;
        font-size: .68rem;
    }

    .storage-modal-note {
        padding: .65rem .75rem;
        border-radius: 8px;
        background: #f5f6fb;
        color: #798297;
        font-size: .7rem;
    }

    @media (max-width: 1199.98px) {
        .storage-admin-toolbar {
            align-items: stretch;
            flex-direction: column;
        }

        .storage-search-form {
            width: 100%;
        }

        .storage-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 767.98px) {
        .storage-admin-page {
            padding: 0 .75rem 1rem;
        }

        .storage-admin-content,
        .storage-admin-toolbar {
            padding-right: 1rem;
            padding-left: 1rem;
        }

        .storage-admin-shell {
            border-radius: 12px;
        }

        .storage-search-form,
        .storage-settings-grid,
        .storage-health-grid,
        .storage-form-grid {
            grid-template-columns: 1fr;
            flex-direction: column;
        }

        .storage-filter {
            width: 100%;
        }

        .storage-stats {
            grid-template-columns: 1fr;
        }
    }
</style>
@include('pages.user_storage.partials.modal_styles')

<div class="storage-admin-page" id="storageAdminPage">
    <div class="storage-admin-shell">
        <div class="storage-admin-toolbar">
            <form class="storage-search-form" method="GET" action="{{ route('user-storage.admin.index') }}">
                <label class="storage-search mb-0" for="storageUserSearch">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input id="storageUserSearch" name="search" value="{{ request('search') }}" placeholder="{{ __('Search users in Encore Cloud') }}">
                </label>
                <select class="storage-filter" name="status" onchange="this.form.submit()">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="enabled" {{ request('status') === 'enabled' ? 'selected' : '' }}>{{ __('Enabled') }}</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('Suspended') }}</option>
                    <option value="disabled" {{ request('status') === 'disabled' ? 'selected' : '' }}>{{ __('Disabled') }}</option>
                </select>
            </form>

            <span class="storage-api-state">
                <span class="dot"></span>
                {{ $localStorageReady ? __('Storage ready') : __('Check storage directory') }}
            </span>
        </div>

        <div class="storage-admin-content">
            <p class="storage-eyebrow">{{ __('Cloud') }}</p>
            <h1 class="storage-page-title">{{ __('Storage Management') }}</h1>
            <p class="storage-page-subtitle">{{ __('Control user quotas, Web Disk access, security rules and storage activity.') }}</p>

            @if (session('success'))
                <div class="storage-alert success"><span>{{ $webDiskText(session('success')) }}</span></div>
            @endif

            @if (session('error'))
                <div class="storage-alert error"><span>{{ $webDiskText(session('error')) }}</span></div>
            @endif

            @if ($errors->any())
                <div class="storage-alert error">
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($webDiskCredentials))
                <div class="storage-password-card">
                    <strong>{{ __('Web Disk credentials') }}</strong>
                    <p class="storage-page-subtitle mb-2">{{ __('Copy or reveal the password now. It is available only once and cannot be retrieved later.') }}</p>
                    <div class="storage-password-line mb-2"><span>{{ __('Server') }}:</span><strong>{{ $webDiskCredentials['url'] }}</strong></div>
                    <div class="storage-password-line mb-2">
                        <span>{{ __('Username') }}:</span>
                        <span class="storage-password-value">{{ $webDiskCredentials['username'] }}</span>
                    </div>
                    <div class="storage-password-line">
                        <label for="generatedWebDiskPassword" class="mb-0">{{ __('Password') }}:</label>
                        <div class="storage-password-control">
                            <input type="password" class="storage-password-value" id="generatedWebDiskPassword"
                                   value="{{ $webDiskCredentials['password'] }}" readonly autocomplete="off" spellcheck="false">
                            <button type="button" class="storage-icon-btn" id="toggleGeneratedPassword"
                                    aria-controls="generatedWebDiskPassword" aria-pressed="false"
                                    aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}"
                                    data-show-label="{{ __('Show password') }}" data-hide-label="{{ __('Hide password') }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="storage-secondary-btn" id="copyGeneratedPassword"
                                    data-copied-label="{{ __('Password copied.') }}"
                                    data-failed-label="{{ __('Could not copy automatically. Use the eye button and copy manually.') }}">
                                <i class="fas fa-copy" aria-hidden="true"></i>{{ __('Copy password') }}
                            </button>
                        </div>
                    </div>
                    <div id="generatedPasswordFeedback" class="storage-password-feedback" role="status" aria-live="polite"></div>
                    <p class="storage-page-subtitle mt-2 mb-0">{{ __('Personal drive only.') }} {{ $webDiskCredentials['access'] === 'read_only' ? __('Read only') : __('Read & write') }}</p>
                </div>
            @endif

            <div class="storage-stats">
                <div class="storage-stat">
                    <div class="storage-stat-top"><span>{{ __('System users') }}</span><span class="storage-stat-icon"><i class="fas fa-users"></i></span></div>
                    <span class="storage-stat-value">{{ number_format($stats['users']) }}</span>
                    <span class="storage-stat-meta">{{ __('Users available for storage') }}</span>
                </div>
                <div class="storage-stat">
                    <div class="storage-stat-top"><span>{{ __('Linked Web Disk accounts') }}</span><span class="storage-stat-icon"><i class="fas fa-hard-drive"></i></span></div>
                    <span class="storage-stat-value">{{ number_format($stats['provisioned']) }}</span>
                    <span class="storage-stat-meta">{{ __('Active EC account links') }}</span>
                </div>
                <div class="storage-stat">
                    <div class="storage-stat-top"><span>{{ __('Enabled profiles') }}</span><span class="storage-stat-icon"><i class="fas fa-user-check"></i></span></div>
                    <span class="storage-stat-value">{{ number_format($stats['enabled']) }}</span>
                    <span class="storage-stat-meta">{{ __('Users allowed to access storage') }}</span>
                </div>
                <div class="storage-stat">
                    <div class="storage-stat-top"><span>{{ __('Assigned storage') }}</span><span class="storage-stat-icon"><i class="fas fa-chart-pie"></i></span></div>
                    <span class="storage-stat-value">{{ $formatBytes($stats['used_bytes']) }}</span>
                    <span class="storage-stat-meta">{{ __('of') }} {{ $formatBytes($stats['quota_bytes']) }} {{ __('used') }}</span>
                    <div class="storage-progress"><span style="width: {{ $globalUsagePercent }}%"></span></div>
                </div>
            </div>

            <nav class="storage-tabs" aria-label="{{ __('Storage management sections') }}">
                <button type="button" class="storage-tab-button {{ empty($webuzoTab) ? 'active' : '' }}" data-storage-tab="users"><i class="fas fa-users mr-1"></i>{{ __('Users & Quotas') }}</button>
                <a class="storage-tab-button {{ !empty($webuzoTab) ? 'active' : '' }}" data-storage-tab="webuzo" href="{{ route('user-storage.admin.index', ['tab' => 'webuzo']) }}#webuzo"><i class="fas fa-hdd mr-1"></i>{{ __('Web Disk Accounts') }}</a>
                <button type="button" class="storage-tab-button" data-storage-tab="settings"><i class="fas fa-sliders-h mr-1"></i>{{ __('Global Settings') }}</button>
                <button type="button" class="storage-tab-button" data-storage-tab="logs"><i class="fas fa-list-check mr-1"></i>{{ __('Activity Logs') }}</button>
                <button type="button" class="storage-tab-button" data-storage-tab="health"><i class="fas fa-heart-pulse mr-1"></i>{{ __('System Health') }}</button>
            </nav>

            <section class="storage-panel {{ empty($webuzoTab) ? 'active' : '' }}" data-storage-panel="users">
                @unless ($encorediskReady)
                    <div class="storage-alert warning" role="status">
                        <div><strong>{{ __('Web Disk account management requires setup') }}</strong>
                            <div>{{ __($encorediskBlocker) }}</div>
                            <div>{{ __('Existing remote accounts can still be viewed if the API listing is available.') }}</div>
                            <a href="{{ route('user-storage.admin.index', ['tab' => 'webuzo']) }}#webuzo">{{ __('View Web Disk Accounts') }}</a> ·
                            <a href="{{ route('user-storage.admin.encoredisk.check') }}" target="_blank" rel="noopener noreferrer">{{ __('Check Web Disk configuration') }}</a>
                        </div>
                    </div>
                @endunless
                <div class="storage-card">
                    <div class="storage-card-header">
                        <h2>{{ __('User Storage Accounts') }}</h2>
                        <span class="storage-page-subtitle mb-0">{{ $users->total() }} {{ __('users') }}</span>
                    </div>

                    <div class="storage-table-wrap">
                        <table class="storage-table">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Usage') }}</th>
                                    <th>{{ __('Web Disk') }}</th>
                                    <th>{{ __('Web Disk access') }}</th>
                                    <th>{{ __('Last Web Disk sync') }}</th>
                                    <th>{{ __('Last scan') }}</th>
                                    <th>{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    @php
                                        $profile = $profiles->get($user->id);
                                        $quotaBytes = $profile ? $profile->quota_bytes : $settings->default_quota_bytes;
                                        $usedBytes = $profile ? $profile->used_bytes : 0;
                                        $usagePercent = $quotaBytes > 0 ? min(100, round(($usedBytes / $quotaBytes) * 100, 1)) : 0;
                                        $status = $profile ? $profile->status : 'unconfigured';
                                        $directory = $profile && $profile->web_disk_directory
                                            ? $profile->web_disk_directory
                                            : \App\Services\StorageLayout::defaultDirectory($user, $settings->base_directory);
                                        $username = $profile && $profile->web_disk_username
                                            ? $profile->web_disk_username
                                            : 'ecuser' . $user->id;
                                        $remoteAccount = $profile && $profile->hasManagedEncorediskAccount();
                                        $initials = strtoupper(substr($user->name ?: 'U', 0, 2));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="storage-user">
                                                <span class="storage-avatar">{{ $initials }}</span>
                                                <span>
                                                    <strong>{{ $user->name }}</strong>
                                                    <small>{{ $user->email }}</small>
                                                </span>
                                            </div>
                                        </td>
                                        <td><span class="storage-badge {{ $status }}">{{ str_replace('_', ' ', $status) }}</span></td>
                                        <td>
                                            <div class="storage-user-usage">
                                                <span>{{ $formatBytes($usedBytes) }} / {{ $formatBytes($quotaBytes) }}</span>
                                                <div class="storage-progress"><span style="width: {{ $usagePercent }}%"></span></div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($remoteAccount)
                                                <span class="storage-badge {{ $profile->encoredisk_state === 'active' && $user->active && $profile->status === 'enabled' ? 'enabled' : 'disabled' }}">{{ ucfirst(str_replace('_', ' ', $profile->encoredisk_state ?: 'unknown')) }}</span>
                                                <small class="d-block text-muted mt-1">{{ $profile->encoredisk_account }}</small>
                                            @else
                                                <span class="storage-badge unconfigured">{{ __('Not created') }}</span>
                                            @endif
                                            @if ($profile && $profile->encoredisk_error)
                                                <small class="d-block text-danger mt-1">{{ $webDiskText($profile->encoredisk_error) }}</small>
                                            @endif
                                        </td>
                                        <td>{{ !$remoteAccount ? '—' : ($profile->encoredisk_access === 'read_write' ? __('Read & write') : __('Read only')) }}</td>
                                        <td>{{ $profile && $profile->encoredisk_synced_at ? $profile->encoredisk_synced_at->diffForHumans() : __('Never') }}</td>
                                        <td>{{ $profile && $profile->last_usage_scan_at ? $profile->last_usage_scan_at->diffForHumans() : __('Never') }}</td>
                                        <td>
                                            <div class="storage-actions">
                                                <button
                                                    type="button"
                                                    class="storage-icon-btn edit-storage-user"
                                                    title="{{ __('Edit storage') }}"
                                                    data-toggle="modal"
                                                    data-target="#editStorageModal"
                                                    data-user="{{ $user->name }}"
                                                    data-action="{{ route('user-storage.admin.users.update', $user) }}"
                                                    data-quota="{{ $toGb($quotaBytes) }}"
                                                    data-status="{{ $profile ? $profile->status : 'enabled' }}"
                                                    data-access="{{ $profile ? $profile->web_disk_access : 'read_write' }}"
                                                    data-username="{{ $username }}"
                                                    data-directory="{{ $directory }}"
                                                ><i class="fas fa-pen"></i></button>

                                                @if (!$remoteAccount)
                                                    <button type="button" class="storage-icon-btn provision-web-disk"
                                                        title="{{ __('Create Web Disk account') }}" aria-label="{{ __('Create Web Disk account') }}"
                                                        data-toggle="modal" data-target="#provisionWebDiskModal"
                                                        data-user="{{ $user->name }}" data-action="{{ route('user-storage.admin.users.web-disk.provision', $user) }}"
                                                        data-username="{{ $username }}" data-directory="{{ $directory }}"
                                                        data-access="{{ $profile ? $profile->web_disk_access : 'read_only' }}"
                                                        {{ (!$user->active || ($profile && $profile->status !== 'enabled')) ? 'disabled' : '' }}><i class="fas fa-user-plus" aria-hidden="true"></i></button>
                                                @else
                                                    <button type="button" class="storage-icon-btn reset-web-disk"
                                                        title="{{ __('Reset Web Disk password') }}" aria-label="{{ __('Reset Web Disk password') }}"
                                                        data-toggle="modal" data-target="#resetWebDiskModal"
                                                        data-user="{{ $user->name }}" data-action="{{ route('user-storage.admin.users.web-disk.password', $user) }}"
                                                        {{ (!$encorediskReady || !$user->active || $profile->status !== 'enabled' || !$profile->encoredisk_synced_at || !in_array($profile->encoredisk_state, ['active', 'password_error', 'password_pending', 'permission_error', 'permission_pending'], true)) ? 'disabled' : '' }}><i class="fas fa-key"></i></button>
                                                    <form method="POST" action="{{ route('user-storage.admin.users.web-disk.revoke', $user) }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="storage-icon-btn" {{ empty($encorediskServiceCompatible) ? 'disabled' : '' }} title="{{ __('Revoke Web Disk') }}" aria-label="{{ __('Revoke Web Disk') }}" onclick="return confirm('{{ __('Revoke Web Disk desktop access? Website access and stored files will be kept.') }}')"><i class="fas fa-user-slash"></i></button>
                                                    </form>
                                                @endif

                                                <form method="POST" action="{{ route('user-storage.admin.users.usage', $user) }}">
                                                    @csrf
                                                    <button type="submit" class="storage-icon-btn" title="{{ __('Recalculate usage') }}"><i class="fas fa-rotate"></i></button>
                                                </form>
                                            </div>
                                            @if ($profile && $profile->last_error)
                                                <small class="d-block text-danger mt-1" title="{{ $profile->last_error }}">{{ strlen($profile->last_error) > 38 ? substr($profile->last_error, 0, 35) . '...' : $profile->last_error }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center py-5 text-muted">{{ __('No users found.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($users->hasPages())
                        @php
                            $currentPage = $users->currentPage();
                            $lastPage = $users->lastPage();
                            $pageStart = max(1, $currentPage - 2);
                            $pageEnd = min($lastPage, $currentPage + 2);

                            if ($currentPage <= 3) {
                                $pageEnd = min(5, $lastPage);
                            }

                            if ($currentPage >= $lastPage - 2) {
                                $pageStart = max(1, $lastPage - 4);
                            }
                        @endphp
                        <nav class="storage-pagination" aria-label="{{ __('User storage pagination') }}">
                            <p class="storage-pagination-summary">
                                {{ __('Showing') }} {{ $users->firstItem() }}–{{ $users->lastItem() }}
                                {{ __('of') }} {{ $users->total() }} {{ __('users') }}
                            </p>

                            <div class="storage-pagination-links">
                                @if ($users->onFirstPage())
                                    <span class="storage-page-link disabled" aria-disabled="true">
                                        <i class="fas fa-chevron-left"></i><span class="storage-page-label">{{ __('Previous') }}</span>
                                    </span>
                                @else
                                    <a class="storage-page-link" href="{{ $users->previousPageUrl() }}#users" rel="prev">
                                        <i class="fas fa-chevron-left"></i><span class="storage-page-label">{{ __('Previous') }}</span>
                                    </a>
                                @endif

                                @if ($pageStart > 1)
                                    <a class="storage-page-link" href="{{ $users->url(1) }}#users">1</a>
                                    @if ($pageStart > 2)
                                        <span class="storage-page-ellipsis">…</span>
                                    @endif
                                @endif

                                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                                    @if ($page === $currentPage)
                                        <span class="storage-page-link active" aria-current="page">{{ $page }}</span>
                                    @else
                                        <a class="storage-page-link" href="{{ $users->url($page) }}#users">{{ $page }}</a>
                                    @endif
                                @endfor

                                @if ($pageEnd < $lastPage)
                                    @if ($pageEnd < $lastPage - 1)
                                        <span class="storage-page-ellipsis">…</span>
                                    @endif
                                    <a class="storage-page-link" href="{{ $users->url($lastPage) }}#users">{{ $lastPage }}</a>
                                @endif

                                @if ($users->hasMorePages())
                                    <a class="storage-page-link" href="{{ $users->nextPageUrl() }}#users" rel="next">
                                        <span class="storage-page-label">{{ __('Next') }}</span><i class="fas fa-chevron-right"></i>
                                    </a>
                                @else
                                    <span class="storage-page-link disabled" aria-disabled="true">
                                        <span class="storage-page-label">{{ __('Next') }}</span><i class="fas fa-chevron-right"></i>
                                    </span>
                                @endif
                            </div>
                        </nav>
                    @endif
                </div>
            </section>

            <section class="storage-panel {{ !empty($webuzoTab) ? 'active' : '' }}" data-storage-panel="webuzo">
                @if (!empty($webuzoInventory))
                    <div class="storage-card">
                        <div class="storage-card-header">
                            <div>
                                <h2>{{ __('Web Disk Accounts') }}</h2>
                                <p class="storage-page-subtitle mt-1 mb-0">{{ __('Desktop storage accounts and their linked Encore Cloud users.') }}</p>
                            </div>
                            <div class="webuzo-account-actions">
                                <a class="storage-secondary-btn" href="{{ route('user-storage.admin.index', ['status' => 'enabled']) }}#users"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('Create for EC user') }}</a>
                                <a class="storage-secondary-btn" href="{{ route('user-storage.admin.index', ['tab' => 'webuzo']) }}#webuzo"><i class="fas fa-sync-alt mr-1" aria-hidden="true"></i>{{ __('Refresh') }}</a>
                            </div>
                        </div>
                        @if ($webuzoInventory['error'])
                            <div class="storage-alert error m-3">{{ __($webuzoInventory['error']) }} {{ __('Saved EC links are shown below, but remote account status is unverified.') }}</div>
                        @else
                            <p class="storage-page-subtitle px-3 pt-3 mb-1">{{ $webuzoInventory['remote_count'] }} {{ __('remote accounts') }} · {{ $webuzoInventory['linked_count'] }} {{ __('saved EC links') }}</p>
                        @endif
                        @unless ($encorediskReady)
                            <div class="storage-alert warning m-3" role="status"><div><strong>{{ $webuzoInventory['verified'] ? __('Account listing connected — management requires setup') : __('Web Disk account management requires setup') }}</strong><div>{{ __($encorediskBlocker) }}</div><a href="{{ route('user-storage.admin.encoredisk.check') }}" target="_blank" rel="noopener noreferrer">{{ __('Check Web Disk configuration') }}</a></div></div>
                        @endunless
                        <div class="webuzo-account-tools">
                            <label class="storage-search mb-0" for="webuzoAccountSearch">
                                <i class="fas fa-search" aria-hidden="true"></i>
                                <input id="webuzoAccountSearch" type="search" placeholder="{{ __('Search username, linked user or directory') }}">
                            </label>
                            <select id="webuzoAccountStatus" class="storage-filter" aria-label="{{ __('Filter account status') }}">
                                <option value="">{{ __('All statuses') }}</option>
                                <option value="linked">{{ __('Linked') }}</option>
                                <option value="unlinked">{{ __('Unlinked') }}</option>
                                <option value="attention">{{ __('Needs attention') }}</option>
                                <option value="missing">{{ __('Missing on server') }}</option>
                                <option value="mismatch">{{ __('Directory or provider mismatch') }}</option>
                                <option value="unverified">{{ __('Unverified') }}</option>
                            </select>
                        </div>
                        <div class="storage-table-wrap">
                            <table class="storage-table">
                                <thead><tr><th>{{ __('Web Disk username') }}</th><th>{{ __('Linked EC user') }}</th><th>{{ __('Directory') }}</th><th>{{ __('Access') }}</th><th>{{ __('Status') }}</th><th>{{ __('Actions') }}</th></tr></thead>
                                <tbody>
                                @forelse ($webuzoInventory['rows'] as $row)
                                    @php
                                        $linkedProfile = $row['profile'];
                                        $linkedUser = $linkedProfile ? $linkedProfile->user : null;
                                        $canLink = $row['remote'] && $row['manageable'] && (!$linkedProfile || ($linkedUser && $linkedUser->active && $linkedProfile->status === 'enabled'));
                                        $canUnlink = $encorediskReady && $linkedUser && ($row['manageable'] || $row['state'] === 'missing');
                                        $stateLabels = ['linked' => __('Linked'), 'unlinked' => __('Unlinked'), 'attention' => __('Needs attention'), 'missing' => __('Missing on server'), 'mismatch' => __('Directory/provider mismatch'), 'unverified' => __('Unverified')];
                                    @endphp
                                    <tr data-webuzo-row data-state="{{ $row['state'] }}">
                                        <td><strong>{{ $row['account'] }}</strong>@if ($row['hosting_account'])<small class="d-block text-muted">{{ __('Protected hosting account') }}</small>@elseif (!$row['manageable'] && $row['remote'])<small class="d-block text-muted">{{ __('View only') }}</small>@endif</td>
                                        <td>
                                            @if ($linkedUser)
                                                <strong>{{ $linkedUser->name }}</strong><small class="d-block text-muted">{{ $linkedUser->email }}</small>
                                            @elseif ($linkedProfile)
                                                <span class="text-muted">{{ __('Deleted EC user') }} #{{ $linkedProfile->user_id }}</span>
                                            @else
                                                <span class="text-muted">{{ __('Not linked') }}</span>
                                            @endif
                                        </td>
                                        <td class="webuzo-account-path">{{ $row['home'] ?: '—' }}</td>
                                        <td>{{ $row['access'] === 'read_write' ? __('Read & write') : ($row['access'] === 'read_only' ? __('Read only') : __('Unknown')) }}</td>
                                        <td>
                                            <span class="storage-badge {{ $row['state'] === 'linked' ? 'enabled' : ($row['state'] === 'unlinked' ? 'unconfigured' : 'disabled') }}">{{ $stateLabels[$row['state']] }}</span>
                                            @if ($linkedProfile && $linkedProfile->encoredisk_error)<small class="d-block text-danger mt-1">{{ $webDiskText($linkedProfile->encoredisk_error) }}</small>@endif
                                        </td>
                                        <td>
                                            <div class="webuzo-account-actions">
                                                @if ($row['hosting_account'])
                                                    <span class="storage-badge disabled" title="{{ __('The hosting login can access the website and other users’ files. Create a dedicated Web Disk account instead.') }}"><i class="fas fa-lock" aria-hidden="true"></i> {{ __('Protected') }}</span>
                                                @elseif ($canLink && ($linkedUser || $webuzoInventory['eligible']->isNotEmpty()))
                                                    <button type="button" class="storage-secondary-btn link-webuzo-account" data-toggle="modal" data-target="#linkWebuzoAccountModal"
                                                        data-account="{{ $row['account'] }}" data-home="{{ $row['home'] }}" data-user-id="{{ $linkedUser ? $linkedUser->id : '' }}"
                                                        data-access="{{ $linkedProfile ? $linkedProfile->web_disk_access : 'read_only' }}">
                                                        <i class="fas fa-link" aria-hidden="true"></i>{{ $linkedProfile ? __('Relink') : __('Link') }}
                                                    </button>
                                                @elseif (!$row['manageable'] && $row['remote'])
                                                    <small class="text-muted">{{ __('Not eligible for linking') }}</small>
                                                @elseif ($row['remote'] && !$linkedUser)
                                                    <small class="text-muted">{{ __('No eligible EC users') }}</small>
                                                @endif
                                                @if ($canUnlink && !$row['hosting_account'])
                                                    <form method="POST" action="{{ route('user-storage.admin.encoredisk.unlink', $linkedUser) }}" onsubmit="return confirm(this.getAttribute('data-confirm'))" data-confirm="{{ __('Unlink this EC user? The remote password will be replaced and the account and files will be kept.') }}">
                                                        @csrf
                                                        <input type="hidden" name="account" value="{{ $row['account'] }}">
                                                        <button type="submit" class="storage-secondary-btn"><i class="fas fa-unlink" aria-hidden="true"></i>{{ __('Unlink') }}</button>
                                                    </form>
                                                @endif
                                                @if ($linkedUser && !$row['hosting_account'] && $row['manageable'] && $encorediskReady && $linkedProfile->encoredisk_synced_at && $linkedUser->active && $linkedProfile->status === 'enabled' && in_array($linkedProfile->encoredisk_state, ['active', 'password_error', 'password_pending', 'permission_error', 'permission_pending'], true))
                                                    <button type="button" class="storage-icon-btn reset-web-disk" data-toggle="modal" data-target="#resetWebDiskModal" title="{{ __('Reset password') }}" aria-label="{{ __('Reset password') }}"
                                                        data-account="{{ $row['account'] }}" data-user="{{ $linkedUser->name }}" data-action="{{ route('user-storage.admin.users.web-disk.password', $linkedUser) }}"><i class="fas fa-key"></i></button>
                                                @endif
                                                @if (!empty($encorediskServiceCompatible) && $linkedUser && !$row['hosting_account'] && $webuzoInventory['verified'] && ($row['manageable'] || $row['state'] === 'missing'))
                                                    <form method="POST" action="{{ route('user-storage.admin.users.web-disk.revoke', $linkedUser) }}" onsubmit="return confirm(this.getAttribute('data-confirm'))" data-confirm="{{ __('Revoke this managed Web Disk login? Stored files will be kept.') }}">
                                                        @csrf @method('DELETE')
                                                        <input type="hidden" name="account" value="{{ $row['account'] }}">
                                                        <button type="submit" class="storage-icon-btn" title="{{ __('Revoke Web Disk') }}" aria-label="{{ __('Revoke Web Disk') }}"><i class="fas fa-user-slash"></i></button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-5 text-muted">{{ $webuzoInventory['verified'] ? __('No Web Disk accounts found.') : __('Remote account list unavailable.') }}</td></tr>
                                @endforelse
                                <tr id="webuzoFilterEmpty" hidden><td colspan="6" class="text-center py-4 text-muted">{{ __('No matching accounts.') }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="storage-page-subtitle px-3 pt-3 mb-0">{{ __('The primary hosting account cannot be linked to an EC user. Create a separate Web Disk login pointing only to that user’s personal storage. Only dedicated accounts returned by the API can be linked.') }}</p>
                        <p class="storage-page-subtitle p-3 mb-0">{{ __('Linking requires the remote account to already point to the selected user’s personal directory. Unlink rotates the password without deleting the account. Revoke removes the managed login only. Existing open sessions may need to be terminated on the server.') }}</p>
                    </div>
                @endif
            </section>

            <section class="storage-panel" data-storage-panel="settings">
                <form method="POST" action="{{ route('user-storage.admin.settings.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="storage-settings-grid">
                        <div class="storage-form-card">
                            <h3><i class="fas fa-gauge-high mr-2"></i>{{ __('Capacity & Limits') }}</h3>
                            <div class="storage-form-grid">
                                <div class="storage-field">
                                    <label>{{ __('Default quota (GB)') }}</label>
                                    <input type="number" name="default_quota_gb" min="0.1" step="0.1" value="{{ old('default_quota_gb', $toGb($settings->default_quota_bytes)) }}" required>
                                </div>
                                <div class="storage-field">
                                    <label>{{ __('Maximum upload (GB)') }}</label>
                                    <input type="number" name="max_upload_gb" min="0.01" step="0.01" value="{{ old('max_upload_gb', $toGb($settings->max_upload_bytes)) }}" required>
                                </div>
                            </div>
                            <div class="storage-field">
                                <label>{{ __('Blocked extensions (comma separated)') }}</label>
                                <textarea name="blocked_extensions" rows="3">{{ old('blocked_extensions', $settings->blocked_extensions) }}</textarea>
                            </div>
                            <div class="storage-field">
                                <label>{{ __('Base storage directory (new profiles)') }}</label>
                                <input type="text" name="base_directory" value="{{ old('base_directory', $settings->base_directory) }}" required>
                            </div>
                        </div>

                        <div class="storage-form-card">
                            <h3><i class="fas fa-shield-halved mr-2"></i>{{ __('Retention & Sharing') }}</h3>
                            <div class="storage-form-grid">
                                <div class="storage-field">
                                    <label>{{ __('Trash retention days') }}</label>
                                    <input type="number" name="trash_retention_days" min="1" max="3650" value="{{ old('trash_retention_days', $settings->trash_retention_days) }}" required>
                                </div>
                                <div class="storage-field">
                                    <label>{{ __('Default share expiry days') }}</label>
                                    <input type="number" name="default_share_expiry_days" min="1" max="3650" value="{{ old('default_share_expiry_days', $settings->default_share_expiry_days) }}" required>
                                </div>
                            </div>
                            <div class="storage-form-grid">
                                <div class="storage-field"><label>Maximum expiry days</label><input type="number" name="max_share_expiry_days" min="1" max="3650" value="{{ old('max_share_expiry_days', $settings->max_share_expiry_days) }}" required></div>
                                <div class="storage-field"><label>OTP expiry (minutes)</label><input type="number" name="share_otp_minutes" min="1" max="15" value="{{ old('share_otp_minutes', $settings->share_otp_minutes) }}" required></div>
                                <div class="storage-field"><label>OTP attempts</label><input type="number" name="share_otp_attempts" min="1" max="10" value="{{ old('share_otp_attempts', $settings->share_otp_attempts) }}" required></div>
                                <div class="storage-field"><label>Verified session hours</label><input type="number" name="share_session_hours" min="1" max="168" value="{{ old('share_session_hours', $settings->share_session_hours) }}" required></div>
                            </div>
                            <div class="storage-checkboxes">
                                <label class="storage-check"><input type="checkbox" name="allow_internal_sharing" {{ old('allow_internal_sharing', $settings->allow_internal_sharing) ? 'checked' : '' }}> Allow system user sharing</label>
                                <label class="storage-check"><input type="checkbox" name="require_public_share_password" {{ old('require_public_share_password', $settings->require_public_share_password) ? 'checked' : '' }}> Require passwords for public links</label>
                                <label class="storage-check"><input type="checkbox" name="allow_share_folder_download" {{ old('allow_share_folder_download', $settings->allow_share_folder_download) ? 'checked' : '' }}> Allow shared folder ZIP downloads</label>
                                <label class="storage-check"><input type="checkbox" name="allow_external_sharing" {{ old('allow_external_sharing', $settings->allow_external_sharing) ? 'checked' : '' }}> {{ __('Allow external email sharing (OTP)') }}</label>
                                <label class="storage-check"><input type="checkbox" name="allow_public_links" {{ old('allow_public_links', $settings->allow_public_links) ? 'checked' : '' }}> {{ __('Allow public links') }}</label>
                                <label class="storage-check"><input type="checkbox" name="versioning_enabled" {{ old('versioning_enabled', $settings->versioning_enabled) ? 'checked' : '' }}> {{ __('Enable file versioning') }}</label>
                            </div>
                        </div>

                        <div class="storage-form-card">
                            <h3><i class="fas fa-bell mr-2"></i>{{ __('Usage Warnings') }}</h3>
                            <div class="storage-form-grid">
                                <div class="storage-field">
                                    <label>{{ __('First warning (%)') }}</label>
                                    <input type="number" name="warning_threshold_one" min="1" max="100" value="{{ old('warning_threshold_one', $settings->warning_threshold_one) }}" required>
                                </div>
                                <div class="storage-field">
                                    <label>{{ __('Second warning (%)') }}</label>
                                    <input type="number" name="warning_threshold_two" min="1" max="100" value="{{ old('warning_threshold_two', $settings->warning_threshold_two) }}" required>
                                </div>
                            </div>
                            <div class="storage-field">
                                <label>{{ __('Full capacity warning (%)') }}</label>
                                <input type="number" name="warning_threshold_three" min="1" max="100" value="{{ old('warning_threshold_three', $settings->warning_threshold_three) }}" required>
                            </div>
                        </div>

                        <div class="storage-form-card">
                            <h3><i class="fas fa-circle-info mr-2"></i>{{ __('Security Notes') }}</h3>
                            <p class="storage-page-subtitle">{{ __('Passwords are never stored in the EC database. Generated passwords are displayed only once after cPanel confirms the operation.') }}</p>
                            <p class="storage-page-subtitle">{{ __('All management actions are restricted to user ID 1 and written to the audit log.') }}</p>
                            <button type="submit" class="storage-primary-btn"><i class="fas fa-save"></i>{{ __('Save Settings') }}</button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="storage-panel" data-storage-panel="logs">
                <div class="storage-card">
                    <div class="storage-card-header"><h2>{{ __('Storage Activity Logs') }}</h2></div>
                    <div class="storage-table-wrap">
                        <table class="storage-table">
                            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Admin') }}</th><th>{{ __('Action') }}</th><th>{{ __('User') }}</th><th>{{ __('Description') }}</th></tr></thead>
                            <tbody>
                                @forelse ($logs as $log)
                                    <tr>
                                        <td>{{ $log->created_at ? $log->created_at->format('m/d/Y h:i A') : '' }}</td>
                                        <td>{{ optional($log->admin)->name ?: ('User #' . $log->admin_user_id) }}</td>
                                        <td><span class="storage-log-action">{{ $log->action }}</span></td>
                                        <td>{{ optional($log->targetUser)->name ?: '—' }}</td>
                                        <td>{{ strpos($log->action, 'web_disk_') === 0 ? $webDiskText($log->description) : $log->description }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-5 text-muted">{{ __('No storage activity recorded yet.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="storage-card mt-3">
                    <div class="storage-card-header"><h2>Sharing activity — latest 50 events</h2></div>
                    <div class="storage-table-wrap"><table class="storage-table">
                        <thead><tr><th>Time</th><th>Share ID</th><th>Owner ID</th><th>Item ID</th><th>Action</th></tr></thead>
                        <tbody>
                        @forelse ($shareLogs as $entry)
                            <tr><td>{{ $entry->created_at }}</td><td>{{ $entry->share_id }}</td><td>{{ $entry->owner_id }}</td><td>{{ $entry->item_id }}</td><td>{{ $entry->action }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">No sharing activity recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
            </section>

            <section class="storage-panel" data-storage-panel="health">
                <div class="storage-health-grid">
                    @if ($nativeStorage && $ownPersonalFolder)
                        <div class="storage-health-card storage-own-folder">
                            <h3><i class="fas fa-folder mr-2"></i>{{ __('My Personal Folder') }}</h3>
                            <div class="storage-health-row">
                                <span>{{ __('Account') }}</span>
                                <strong>{{ auth()->user()->name }} (ID {{ auth()->id() }})</strong>
                            </div>
                            <div class="storage-health-row">
                                <span>{{ __('Saved directory') }}</span>
                                <strong>{{ $ownPersonalFolder['directory'] }}</strong>
                            </div>
                            @if ($ownPersonalFolder['directory'] !== $ownPersonalFolder['expected_directory'])
                                <div class="storage-health-row">
                                    <span>{{ __('Expected named directory') }}</span>
                                    <strong>{{ $ownPersonalFolder['expected_directory'] }}</strong>
                                </div>
                            @endif
                            <div class="storage-health-row">
                                <span>{{ __('Folder status') }}</span>
                                <span class="storage-badge {{ $ownPersonalFolder['state'] === 'ready' ? 'enabled' : 'unconfigured' }}">
                                    {{ $ownPersonalFolder['state'] === 'ready' ? __('Ready') : ($ownPersonalFolder['can_create'] ? __('Not initialized') : __('Unavailable')) }}
                                </span>
                            </div>
                            <p class="storage-page-subtitle mb-0">{{ __($ownPersonalFolder['message']) }}</p>
                            <div class="storage-own-folder-actions">
                                @if ($ownPersonalFolder['state'] !== 'ready')
                                    <form method="POST" action="{{ route('user-storage.admin.personal-folder.create') }}">
                                        @csrf
                                        <button type="submit" class="storage-primary-btn" @if (!$ownPersonalFolder['can_create']) disabled @endif>
                                            <i class="fas fa-folder-plus"></i>{{ __('Create My Personal Folder') }}
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('user-storage.index') }}" class="storage-primary-btn">
                                        <i class="fas fa-folder-open"></i>{{ __('Open My Drive') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                    <div class="storage-health-card">
                        <h3><i class="fas fa-server mr-2"></i>{{ __('Storage & Web Disk') }}</h3>
                        <div class="storage-health-row"><span>{{ __('Filesystem root') }}</span><strong>{{ config('user_storage.local_root_path') }}</strong></div>
                        @if(config('user_storage.personal_directory'))
                            <div class="storage-health-row"><span>{{ __('Personal folders') }}</span><strong>{{ config('user_storage.personal_directory') }}/FirstName-ID</strong></div>
                        @endif
                        <div class="storage-health-row"><span>{{ __('Encore Media directory') }}</span><strong>{{ config('user_storage.encore_media_directory') }}</strong></div>
                        <div class="storage-health-row"><span>{{ __('Root writable') }}</span><span class="storage-badge {{ $localStorageReady ? 'enabled' : 'disabled' }}">{{ $localStorageReady ? __('Ready') : __('Check permissions') }}</span></div>
                        <div class="storage-health-row"><span>{{ __('Web Disk provisioning') }}</span><span class="storage-badge {{ $encorediskReady ? 'enabled' : 'disabled' }}">{{ $encorediskReady ? __('Configured') : ($encorediskEnabled ? __('Verification required') : __('Disabled')) }}</span></div>
                        @unless ($encorediskReady)
                            <p class="text-danger mb-2" role="status">{{ __($encorediskBlocker) }}</p>
                        @endunless
                        <div class="storage-health-row"><span>{{ __('Web Disk address') }}</span><strong>{{ $encorediskUrl ?: __('Invalid host') }}</strong></div>
                        <p class="storage-page-subtitle mt-2">{{ __('Desktop credentials are managed by the Web Disk service. Desktop access is personal storage only; Encore Media and sharing permissions remain website features.') }}</p>
                        <a class="storage-secondary-btn d-inline-flex" href="{{ route('user-storage.admin.encoredisk.check') }}" target="_blank" rel="noopener noreferrer"><i class="fas fa-plug mr-1"></i>{{ __('Test Web Disk API') }}</a>
                    </div>

                    <div class="storage-health-card">
                        <h3><i class="fas fa-database mr-2"></i>{{ __('Server Storage') }}</h3>
                        <div class="storage-health-row"><span>{{ __('Total capacity') }}</span><strong>{{ $serverCapacity['total'] !== null ? $formatBytes($serverCapacity['total']) : __('Unavailable') }}</strong></div>
                        <div class="storage-health-row"><span>{{ __('Used capacity') }}</span><strong>{{ $serverCapacity['used'] !== null ? $formatBytes($serverCapacity['used']) : __('Unavailable') }}</strong></div>
                        <div class="storage-health-row"><span>{{ __('Free capacity') }}</span><strong>{{ $serverCapacity['free'] !== null ? $formatBytes($serverCapacity['free']) : __('Unavailable') }}</strong></div>
                        <div class="storage-health-row"><span>{{ __('Profiles with errors') }}</span><strong>{{ $profilesWithErrors }}</strong></div>
                    </div>
                    @if ($nativeStorage)
                        <div class="storage-health-card storage-own-folder">
                            <h3><i class="fas fa-plug mr-2"></i>{{ __('Storage Connection Test') }}</h3>
                            <p class="storage-page-subtitle">{{ __('Test the filesystem from the PHP process running this website. This checks access, not the identity of the remote volume. The optional write test creates and removes only its own temporary probe file.') }}</p>
                            <div class="storage-own-folder-actions">
                                <button type="button" class="storage-primary-btn" id="storageCheckConnection" data-url="{{ route('user-storage.admin.connection.check') }}">
                                    <i class="fas fa-network-wired"></i>{{ __('Check Connection') }}
                                </button>
                                <button type="button" class="storage-secondary-btn" id="storageTestWrite" data-url="{{ route('user-storage.admin.connection.write-test') }}" data-token="{{ csrf_token() }}">
                                    <i class="fas fa-file-signature"></i>{{ __('Test Write Access') }}
                                </button>
                                <a class="storage-secondary-btn" target="_blank" rel="noopener noreferrer" href="{{ route('user-storage.admin.connection.check') }}">{{ __('View JSON') }}</a>
                            </div>
                            <div class="storage-connection-results" id="storageConnectionResults" role="status" aria-live="polite"></div>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>

<div class="modal fade storage-admin-modal encore-storage-modal" id="editStorageModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="editStorageForm">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Edit User Storage') }} — <span id="editStorageUser"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="storage-form-grid">
                    <div class="storage-field"><label>{{ __('Quota (GB)') }}</label><input type="number" name="quota_gb" id="editQuota" min="0.1" step="0.1" required></div>
                    <div class="storage-field"><label>{{ __('Status') }}</label><select name="status" id="editStatus"><option value="enabled">{{ __('Enabled') }}</option><option value="suspended">{{ __('Suspended') }}</option><option value="disabled">{{ __('Disabled') }}</option></select></div>
                    <div class="storage-field"><label>{{ __('Web Disk access') }}</label><select name="web_disk_access" id="editAccess"><option value="read_write">{{ __('Read & write') }}</option><option value="read_only">{{ __('Read only') }}</option></select></div>

                </div>
                <div class="storage-field"><label>{{ __('Directory') }}</label><input type="text" name="web_disk_directory" id="editDirectory" readonly></div>
                <div class="storage-modal-note">{{ __('The existing directory is preserved. The Web Disk service manages desktop access; website access and Encore Media permissions are independent.') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="storage-secondary-btn" data-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="storage-primary-btn">{{ __('Save Changes') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade storage-admin-modal encore-storage-modal" id="provisionWebDiskModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="provisionWebDiskForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Create Web Disk') }} — <span id="provisionStorageUser"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                @unless ($encorediskReady)
                    <div class="storage-alert error" role="status"><div><strong>{{ __('Creation unavailable') }}</strong><div>{{ __($encorediskBlocker) }}</div><a target="_blank" rel="noopener noreferrer" href="{{ route('user-storage.admin.encoredisk.check') }}">{{ __('Check Web Disk configuration') }}</a></div></div>
                @endunless
                <fieldset {{ !$encorediskReady ? 'disabled' : '' }} style="min-width:0">
                <div class="storage-form-grid">
                    <div class="storage-field"><label>{{ __('Username') }}</label><input type="text" name="username" id="provisionUsername" maxlength="64" autocomplete="off" required></div>
                    <div class="storage-field"><label>{{ __('Access') }}</label><select name="access" id="provisionAccess"><option value="read_write">{{ __('Read & write') }}</option><option value="read_only">{{ __('Read only') }}</option></select></div>
                </div>
                <div class="storage-field"><label>{{ __('Directory') }}</label><input type="text" name="directory" id="provisionDirectory" readonly></div>
                <div class="storage-field"><label>{{ __('Password (optional)') }}</label><input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password"></div>
                </fieldset>
                <div class="storage-modal-note">{{ __('Leave password empty to generate a strong password. It will be shown once after the account is created.') }}
                    {{ __('The existing personal directory is fixed. The Web Disk service creates the account. Use a different password from the website password. Direct writes require separately verified server controls.') }}
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="storage-secondary-btn" data-dismiss="modal">{{ __('Cancel') }}</button>
                <a class="storage-secondary-btn mr-auto" href="{{ route('user-storage.admin.index', ['tab' => 'webuzo']) }}#webuzo">{{ __('Link existing account') }}</a>
                <button type="submit" class="storage-primary-btn" id="provisionWebDiskSubmit" disabled data-ready="{{ $encorediskReady ? '1' : '0' }}" title="{{ __('Create Web Disk account') }}"><i class="fas fa-plus"></i>{{ __('Create Account') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade storage-admin-modal encore-storage-modal" id="resetWebDiskModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="resetWebDiskForm">
            @csrf
            <input type="hidden" name="account" id="resetWebDiskAccount">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Reset Web Disk password') }} — <span id="resetWebDiskUser"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <div class="modal-body">
                <div class="storage-field"><label for="resetWebDiskPassword">{{ __('New password (optional)') }}</label><input id="resetWebDiskPassword" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password"></div>
                <div class="storage-modal-note">{{ __('Leave blank to generate a secure password. The Web Disk service will replace the existing desktop password after the reset is verified. The website password and stored files are unchanged.') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="storage-secondary-btn" data-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="storage-primary-btn">{{ __('Reset password') }}</button>
            </div>
        </form>
    </div>
</div>


@if (!empty($webuzoInventory))
<div class="modal fade storage-admin-modal encore-storage-modal" id="linkWebuzoAccountModal" tabindex="-1" role="dialog" aria-labelledby="linkWebuzoTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" action="{{ route('user-storage.admin.encoredisk.link') }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="linkWebuzoTitle">{{ __('Link or Relink Web Disk Account') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
            </div>
            <div class="modal-body">
                @unless ($encorediskReady)
                    <div class="storage-alert error" role="status"><div><strong>{{ __('Linking unavailable') }}</strong><div>{{ __($encorediskBlocker) }}</div><a target="_blank" rel="noopener noreferrer" href="{{ route('user-storage.admin.encoredisk.check') }}">{{ __('Check Web Disk configuration') }}</a></div></div>
                @endunless
                <fieldset {{ !$encorediskReady ? 'disabled' : '' }} style="min-width:0">
                <div class="storage-field"><label for="linkWebuzoUsername">{{ __('Web Disk username') }}</label><input id="linkWebuzoUsername" name="account" readonly required></div>
                <div class="storage-field"><label for="linkWebuzoDirectory">{{ __('Remote directory') }}</label><input id="linkWebuzoDirectory" readonly></div>
                <div class="storage-field">
                    <label for="linkWebuzoUser">{{ __('EC user') }}</label>
                    <select id="linkWebuzoUser" name="user_id" required>
                        <option value="">{{ __('Select user') }}</option>
                        @foreach ($webuzoInventory['eligible'] as $candidate)
                            <option value="{{ $candidate->id }}">{{ $candidate->name }} — {{ $candidate->email }}</option>
                        @endforeach
                        @foreach ($webuzoInventory['rows'] as $row)
                            @if ($row['profile'] && $row['profile']->user)
                                <option value="{{ $row['profile']->user_id }}" data-linked-user="1" hidden>{{ $row['profile']->user->name }} — {{ $row['profile']->user->email }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="storage-field"><label for="linkWebuzoAccess">{{ __('Access') }}</label><select id="linkWebuzoAccess" name="access"><option value="read_only">{{ __('Read only') }}</option><option value="read_write">{{ __('Read & write') }}</option></select></div>
                <div class="storage-field"><label for="linkWebuzoPassword">{{ __('New password (optional)') }}</label><input type="password" name="password" id="linkWebuzoPassword" minlength="12" maxlength="72" autocomplete="new-password"></div>
                </fieldset>
                <div class="storage-modal-note">{{ __('The account must already point to this user’s personal directory. Linking resets the existing Web Disk password; leave blank to generate one. No directory or file is moved. To link a different user, unlink first and verify the correct directory on the storage server.') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="storage-secondary-btn" data-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="storage-primary-btn" {{ !$encorediskReady ? 'disabled' : '' }}><i class="fas fa-link" aria-hidden="true"></i>{{ __('Verify and link') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var tabButtons = document.querySelectorAll('[data-storage-tab]');
        var tabPanels = document.querySelectorAll('[data-storage-panel]');

        function activateTab(name) {
            tabButtons.forEach(function (button) {
                button.classList.toggle('active', button.getAttribute('data-storage-tab') === name);
            });
            tabPanels.forEach(function (panel) {
                panel.classList.toggle('active', panel.getAttribute('data-storage-panel') === name);
            });
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#' + name);
            }
        }

        tabButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                if (button.getAttribute('data-storage-tab') === 'webuzo') return; // Fetch the live inventory on navigation.
                activateTab(button.getAttribute('data-storage-tab'));
            });
        });

        var requestedTab = window.location.hash.replace('#', '');
        if (['users', 'webuzo', 'settings', 'logs', 'health'].indexOf(requestedTab) !== -1) {
            if (requestedTab === 'webuzo' && !document.getElementById('webuzoAccountSearch')) {
                window.location.href = document.querySelector('[data-storage-tab="webuzo"]').href;
                return;
            }
            activateTab(requestedTab);
        }

        var webuzoSearch = document.getElementById('webuzoAccountSearch');
        var webuzoStatus = document.getElementById('webuzoAccountStatus');
        if (webuzoSearch && webuzoStatus) {
            function filterWebuzoAccounts() {
                var query = webuzoSearch.value.trim().toLowerCase();
                var status = webuzoStatus.value;
                var rows = document.querySelectorAll('[data-webuzo-row]');
                var visible = 0;
                rows.forEach(function (row) {
                    var match = (!status || row.getAttribute('data-state') === status)
                        && (!query || row.textContent.toLowerCase().indexOf(query) !== -1);
                    row.hidden = !match;
                    if (match) visible++;
                });
                document.getElementById('webuzoFilterEmpty').hidden = rows.length === 0 || visible > 0;
            }
            webuzoSearch.addEventListener('input', filterWebuzoAccounts);
            webuzoStatus.addEventListener('change', filterWebuzoAccounts);

            document.querySelectorAll('.link-webuzo-account').forEach(function (button) {
                button.addEventListener('click', function () {
                    var id = button.getAttribute('data-user-id');
                    var select = document.getElementById('linkWebuzoUser');
                    document.getElementById('linkWebuzoUsername').value = button.getAttribute('data-account');
                    document.getElementById('linkWebuzoDirectory').value = button.getAttribute('data-home');
                    document.getElementById('linkWebuzoAccess').value = button.getAttribute('data-access');
                    document.getElementById('linkWebuzoPassword').value = '';
                    select.querySelectorAll('option').forEach(function (option) {
                        var linked = option.hasAttribute('data-linked-user');
                        option.hidden = id ? option.value !== id : linked;
                        option.disabled = option.hidden;
                    });
                    select.value = id || '';
                });
            });
        }

        var connectionButton = document.getElementById('storageCheckConnection');
        var writeButton = document.getElementById('storageTestWrite');
        var connectionResults = document.getElementById('storageConnectionResults');

        function appendConnectionRow(label, message, state) {
            var row = document.createElement('div');
            row.className = 'storage-health-row';
            var details = document.createElement('div');
            var title = document.createElement('strong');
            title.textContent = label;
            var description = document.createElement('small');
            description.textContent = message;
            details.appendChild(title);
            details.appendChild(description);
            row.appendChild(details);
            if (state) {
                var badge = document.createElement('span');
                badge.className = 'storage-badge ' + (state === 'pass' ? 'enabled' : (state === 'fail' ? 'disabled' : 'unconfigured'));
                badge.textContent = state.toUpperCase();
                row.appendChild(badge);
            }
            connectionResults.appendChild(row);
        }

        async function runConnectionTest(button, testWrite) {
            connectionButton.disabled = true;
            writeButton.disabled = true;
            connectionResults.textContent = 'Checking configured storage...';
            try {
                var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
                if (testWrite) headers['X-CSRF-TOKEN'] = button.getAttribute('data-token');
                var response = await fetch(button.getAttribute('data-url'), {
                    method: testWrite ? 'POST' : 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: headers
                });
                if (!response.ok) throw new Error('Connection check request failed (HTTP ' + response.status + ').');
                var data = await response.json();
                connectionResults.textContent = '';
                appendConnectionRow('PHP environment', data.php_os + ' / ' + data.php_sapi);
                appendConnectionRow('Configured root', data.configured_root || 'Not configured');
                appendConnectionRow('Resolved root', data.resolved_root || 'Unavailable');
                appendConnectionRow('Filesystem connection', data.filesystem_connected ? 'Storage is accessible from PHP.' : 'Storage is not accessible from PHP.', data.filesystem_connected ? 'pass' : 'fail');
                data.checks.forEach(function (check) {
                    appendConnectionRow(check.label, check.message, check.state);
                });
                var folder = data.personal_folder;
                appendConnectionRow('Saved personal folder', (folder.saved_directory || 'Not configured') + ' — ' + (folder.saved_directory_exists === null ? 'Not checked' : (folder.saved_directory_exists ? 'Exists' : 'Missing')));
                appendConnectionRow('Expected personal folder', (folder.expected_directory || 'Not configured') + ' — ' + (folder.expected_directory_exists === null ? 'Not checked' : (folder.expected_directory_exists ? 'Exists' : 'Missing')));
                appendConnectionRow('Saved data', folder.indexed_items + ' indexed items; ' + folder.recorded_used_bytes + ' recorded bytes.');
            } catch (error) {
                connectionResults.textContent = error.message || 'Unable to check the storage connection.';
            } finally {
                connectionButton.disabled = false;
                writeButton.disabled = false;
            }
        }

        if (connectionButton && writeButton && connectionResults) {
            connectionButton.addEventListener('click', function () { runConnectionTest(connectionButton, false); });
            writeButton.addEventListener('click', function () { runConnectionTest(writeButton, true); });
        }

        document.querySelectorAll('.edit-storage-user').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('editStorageForm').action = button.getAttribute('data-action');
                document.getElementById('editStorageUser').textContent = button.getAttribute('data-user');
                document.getElementById('editQuota').value = button.getAttribute('data-quota');
                document.getElementById('editStatus').value = button.getAttribute('data-status');
                document.getElementById('editAccess').value = button.getAttribute('data-access');
                document.getElementById('editDirectory').value = button.getAttribute('data-directory');
            });
        });

        document.querySelectorAll('.provision-web-disk').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('provisionWebDiskForm').action = button.getAttribute('data-action');
                document.getElementById('provisionStorageUser').textContent = button.getAttribute('data-user');
                document.getElementById('provisionUsername').value = button.getAttribute('data-username');
                document.getElementById('provisionDirectory').value = button.getAttribute('data-directory');
                document.getElementById('provisionAccess').value = button.getAttribute('data-access') || 'read_write';
                document.querySelector('#provisionWebDiskForm input[name="password"]').value = '';
                var submit = document.getElementById('provisionWebDiskSubmit');
                submit.disabled = submit.getAttribute('data-ready') !== '1';
            });
        });

        document.querySelectorAll('.reset-web-disk').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('resetWebDiskForm').action = button.getAttribute('data-action');
                document.getElementById('resetWebDiskUser').textContent = button.getAttribute('data-user');
                document.getElementById('resetWebDiskPassword').value = '';
                document.getElementById('resetWebDiskAccount').value = button.getAttribute('data-account') || '';
            });
        });

        var passwordField = document.getElementById('generatedWebDiskPassword');
        var toggleButton = document.getElementById('toggleGeneratedPassword');
        var copyButton = document.getElementById('copyGeneratedPassword');
        var passwordFeedback = document.getElementById('generatedPasswordFeedback');

        if (passwordField && toggleButton && copyButton && passwordFeedback) {
            function setPasswordVisible(visible) {
                passwordField.type = visible ? 'text' : 'password';
                toggleButton.setAttribute('aria-pressed', visible ? 'true' : 'false');
                var label = toggleButton.getAttribute(visible ? 'data-hide-label' : 'data-show-label');
                toggleButton.setAttribute('aria-label', label);
                toggleButton.setAttribute('title', label);
                toggleButton.querySelector('i').className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
            }

            // Hide on initial load and when navigating away (including back/forward cache).
            setPasswordVisible(false);
            toggleButton.addEventListener('click', function () {
                setPasswordVisible(passwordField.type === 'password');
            });
            window.addEventListener('pagehide', function () { setPasswordVisible(false); });

            function copyWithTemporaryField(value) {
                if (typeof document.execCommand !== 'function') return false;
                var previousFocus = document.activeElement;
                var temporary = document.createElement('textarea');
                temporary.value = value;
                temporary.setAttribute('readonly', '');
                temporary.style.position = 'fixed';
                temporary.style.top = '0';
                temporary.style.left = '-9999px';
                temporary.style.opacity = '0';
                document.body.appendChild(temporary);
                try {
                    temporary.select();
                    return document.execCommand('copy');
                } catch (error) {
                    return false;
                } finally {
                    temporary.value = '';
                    temporary.remove();
                    if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
                }
            }

            copyButton.addEventListener('click', async function () {
                var value = passwordField.value;
                if (!value) return;
                var copied = false;
                copyButton.disabled = true;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(value);
                        copied = true;
                    }
                } catch (error) {
                    // Fall back without revealing the secret in a browser prompt.
                } finally {
                    if (!copied) copied = copyWithTemporaryField(value);
                    passwordFeedback.textContent = copyButton.getAttribute(copied ? 'data-copied-label' : 'data-failed-label');
                    copyButton.disabled = false;
                }
            });
        }
    });
</script>
@endsection
