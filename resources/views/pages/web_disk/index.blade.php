<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My storage · Encore Web Disk</title>
    @include('pages.web_disk.styles')
</head>
<body>
<div class="shell">
    <aside class="sidebar" aria-label="Encore Web Disk navigation">
        <a class="sidebar-brand" href="{{ route('web-disk.index') }}" aria-label="Encore Web Disk home">
            <img class="encore-logo" src="{{ asset('argon/img/encore/logo.png') }}" alt="Encore Custom">
        </a>
        <div class="sidebar-storage">
            <p class="nav-label"><span data-icon="drive"></span> Storage</p>
            <nav class="nav" aria-label="Storage locations">
                <button type="button" class="active" data-nav=""><span data-icon="drive"></span> All storage</button>
                <button type="button" data-nav="My Drive"><span data-icon="folder"></span> My Drive</button>
                <button type="button" data-nav="Encore Media" hidden><span data-icon="media"></span> Encore Media</button>
            </nav>
        </div>
        <div class="quota">
            <p class="quota-label">Personal storage</p>
            <strong id="quotaText">Loading quota…</strong>
            <progress id="quotaMeter" value="0" max="100" aria-label="Personal storage used"></progress>
            <p class="tiny muted" id="quotaFree">Usage is shared with Encore Cloud.</p>
        </div>
    </aside>
    <header class="topbar">
        <a class="header-home" href="{{ url('/user-storage') }}" title="Open Encore Cloud"><span data-icon="right" class="back-icon"></span> <span>Encore Cloud</span></a>
        <div class="mobile-brand"><img class="encore-logo" src="{{ asset('argon/img/encore/logo.png') }}" alt="Encore Custom"></div>
        <div class="header-title">Encore Web Disk</div>
        <div class="account">
            <span class="badge {{ $readOnly ? 'read-only' : '' }}">{{ $readOnly ? 'Read only' : 'Connected' }}</span>
            <div class="avatar" aria-hidden="true">{{ strtoupper(substr($name, 0, 1)) }}</div>
            <span class="account-name">{{ $name }}<small>{{ $username }}</small></span>
            <form method="POST" action="{{ route('web-disk.logout') }}">@csrf <button class="btn" type="submit">Sign out</button></form>
        </div>
    </header>
    <main class="main">
        <p class="eyebrow">Cloud storage</p>
        <div class="heading"><h1 id="heading">All storage</h1><div class="heading-actions">
            <button type="button" class="btn" id="refresh"><span data-icon="refresh"></span> Refresh</button>
            <button type="button" class="btn" id="uploadButton" disabled><span data-icon="upload"></span> Upload</button>
            <button type="button" class="btn primary" id="newFolder" disabled><span data-icon="plus"></span> New folder</button>
            <input type="file" id="uploadInput" multiple hidden>
        </div></div>
        <nav class="breadcrumbs" id="breadcrumbs" aria-label="Current location"></nav>
        <div id="status" class="status" role="status" aria-live="polite" hidden><span id="statusText"></span><progress id="uploadProgress" class="upload-progress" max="100" value="0" hidden></progress></div>
        <section class="panel" aria-label="Files and folders">
            <div class="toolbar">
                <label class="search"><span data-icon="search"></span><input type="search" id="search" placeholder="Search this folder" aria-label="Search this folder"></label>
                <div class="view-toggle"><button class="btn icon active" id="listView" type="button" title="List view" aria-label="List view" aria-pressed="true"><span data-icon="list"></span></button><button class="btn icon" id="gridView" type="button" title="Grid view" aria-label="Grid view" aria-pressed="false"><span data-icon="grid"></span></button></div>
            </div>
            <div class="file-list" id="files" aria-live="polite"></div>
        </section>
        <p class="muted tiny" id="itemCount"></p>
    </main>
</div>

<dialog id="itemMenu" aria-labelledby="itemMenuTitle">
    <div class="dialog-head"><h2 id="itemMenuTitle">Item actions</h2><button type="button" class="btn icon" data-close="itemMenu" aria-label="Close"><span data-icon="x"></span></button></div>
    <div class="dialog-body row-menu" id="menuOptions"></div>
</dialog>
<dialog id="operationDialog" aria-labelledby="operationTitle">
    <form id="operationForm">
        <div class="dialog-head"><h2 id="operationTitle">New folder</h2><button type="button" class="btn icon" data-close="operationDialog" aria-label="Close"><span data-icon="x"></span></button></div>
        <div class="dialog-body">
            <p id="operationHint" class="muted tiny"></p>
            <div id="destinationPicker" hidden>
                <p class="tiny muted">Expand the folder tree and select a writable destination.</p>
                <div class="tree" id="destinationTree" role="group" aria-label="Destination folders"></div>
                <div class="tree-selected tiny" id="selectedDestination">No folder selected</div>
            </div>
            <div class="field" id="nameField"><label for="operationName">Name</label><input id="operationName" maxlength="240" autocomplete="off" required></div>
            <p class="error" id="operationError" role="alert" hidden></p>
        </div>
        <div class="dialog-foot"><button type="button" class="btn" data-close="operationDialog">Cancel</button><button type="submit" class="btn primary" id="confirmOperation">Create folder</button></div>
    </form>
</dialog>
<dialog id="previewDialog" class="preview-dialog" aria-labelledby="previewTitle">
    <div class="dialog-head"><h2 id="previewTitle">Preview</h2><button type="button" class="btn icon" data-close="previewDialog" aria-label="Close"><span data-icon="x"></span></button></div>
    <div class="dialog-body" id="previewBody"></div>
    <div class="dialog-foot"><button type="button" class="btn" data-close="previewDialog">Close</button><a class="btn primary" id="previewDownload">Download</a></div>
</dialog>
<dialog id="uploadDialog" aria-labelledby="uploadTitle">
    <div class="dialog-head"><h2 id="uploadTitle">Upload files</h2><button type="button" class="btn icon" data-close="uploadDialog" aria-label="Close"><span data-icon="x"></span></button></div>
    <div class="dialog-body">
        <p class="muted tiny" id="uploadLocation"></p>
        <div id="uploadQueue" class="upload-zone"></div>
        <p class="tiny muted">Existing filenames will be skipped unless you explicitly choose to replace them. Uploads respect storage quotas and server request limits.</p>
        <label><input type="checkbox" id="replaceFiles"> Allow replacing existing files</label>
    </div>
    <div class="dialog-foot"><button class="btn" type="button" data-close="uploadDialog">Cancel</button><button class="btn primary" type="button" id="startUpload">Upload files</button></div>
</dialog>
@include('pages.web_disk.script')
</body>
</html>
