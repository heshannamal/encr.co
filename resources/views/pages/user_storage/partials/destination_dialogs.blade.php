@php
    $destinationFolders = $allFolders->map(function ($folder) {
        return [
            'id' => (string) $folder->id,
            'parent_id' => $folder->parent_id === null ? '' : (string) $folder->parent_id,
            'name' => $folder->name,
            'path' => $folder->relative_path,
        ];
    })->values();
@endphp
<style>
    .cloud-destination-modal .modal-dialog { max-width:540px; }
    .cloud-destination-modal .modal-body { max-height:70vh; overflow-y:auto; }
    .cloud-destination-modal .destination-source { color:#667085; font-size:.82rem; margin-bottom:14px; overflow-wrap:anywhere; }
    .cloud-destination-modal .destination-label { display:block; font-size:.8rem; font-weight:700; color:var(--cloud-ink); margin-bottom:8px; }
    .cloud-destination-modal .destination-help { font-size:.76rem; color:#667085; margin:0 0 10px; }
    .cloud-destination-modal .destination-tree { border:1px solid #dfe4ef; border-radius:12px; padding:7px; min-height:160px; max-height:min(340px,42vh); overflow:auto; background:#fff; }
    .cloud-destination-modal .destination-branch { min-width:0; }
    .cloud-destination-modal .destination-children { margin-left:14px; padding-left:7px; border-left:1px solid #e2e7ef; }
    .cloud-destination-modal .destination-children[hidden] { display:none; }
    .cloud-destination-modal .destination-row { display:flex; align-items:center; border:1px solid transparent; border-radius:7px; min-height:34px; gap:2px; }
    .cloud-destination-modal .destination-row:hover { background:#f6f7fb; }
    .cloud-destination-modal .destination-row.is-selected { background:#efedff; border-color:#c9c4fb; color:#4034c9; }
    .cloud-destination-modal .destination-toggle, .cloud-destination-modal .destination-folder { display:flex; align-items:center; border:0; background:transparent; color:inherit; padding:5px; cursor:pointer; }
    .cloud-destination-modal .destination-toggle { width:25px; height:30px; flex:0 0 25px; justify-content:center; color:#667085; }
    .cloud-destination-modal .destination-toggle:disabled { visibility:hidden; }
    .cloud-destination-modal .destination-folder { flex:1; min-width:0; gap:8px; text-align:left; font-size:.82rem; line-height:1.4; }
    .cloud-destination-modal .destination-folder i { color:#c58b26; flex-shrink:0; }
    .cloud-destination-modal .destination-folder span { overflow-wrap:anywhere; }
    .cloud-destination-modal .destination-folder:disabled { color:#98a2b3; cursor:not-allowed; opacity:1; }
    .cloud-destination-modal .destination-folder:focus-visible, .cloud-destination-modal .destination-toggle:focus-visible { outline:2px solid #5144df; outline-offset:-2px; border-radius:5px; }
    .cloud-destination-modal .destination-current { margin-left:auto; font-size:.7rem; color:#667085; }
    .cloud-destination-modal .destination-selected { margin-top:14px; padding:10px 12px; border:1px solid #e1e5ee; background:#f7f8fc; border-radius:9px; }
    .cloud-destination-modal .destination-selected span { display:block; color:#667085; font-size:.72rem; }
    .cloud-destination-modal .destination-selected strong { display:block; margin-top:4px; font-size:.82rem; color:var(--cloud-ink); overflow-wrap:anywhere; }
    .cloud-destination-modal .cloud-primary:disabled { opacity:.48; cursor:not-allowed; }
    @media(max-width:575px) {
        .cloud-destination-modal .modal-dialog { margin:12px; }
        .cloud-destination-modal .destination-children { margin-left:10px; padding-left:4px; }
    }
</style>

@foreach (['move' => ['Move item', 'Move here'], 'copy' => ['Copy item', 'Copy here']] as $operation => $labels)
    <div class="modal fade cloud-modal encore-storage-modal cloud-destination-modal" id="{{ $operation }}ItemModal" tabindex="-1" role="dialog" aria-labelledby="{{ $operation }}ItemTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form class="modal-content" method="POST" id="{{ $operation }}ItemForm">
                @csrf
                @if ($operation === 'move')
                    @method('PUT')
                @endif
                <div class="modal-header">
                    <h5 class="modal-title" id="{{ $operation }}ItemTitle">{{ __($labels[0]) }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="destination-source"></div>
                    <span class="destination-label" id="{{ $operation }}DestinationLabel">{{ __('Choose destination') }}</span>
                    <p class="destination-help">{{ __('Expand folders using the arrows, then select the folder you want to use.') }}</p>
                    <input type="hidden" name="destination_id" value="">
                    <div class="destination-tree" role="group" aria-labelledby="{{ $operation }}DestinationLabel"></div>
                    <div class="destination-selected" role="status" aria-live="polite">
                        <span>{{ __('Selected destination') }}</span>
                        <strong>{{ __('Choose a folder') }}</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="cloud-secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button class="cloud-primary destination-submit" type="submit" disabled>{{ __($labels[1]) }}</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<script>
document.addEventListener('DOMContentLoaded', function () {
    var folders = @json($destinationFolders);
    var nodes = new Map();
    var children = new Map();
    var root = {id:'', parent_id:null, name:'My Drive', path:''};
    nodes.set(root.id, root);
    folders.forEach(function (folder) { nodes.set(folder.id, folder); });
    folders.forEach(function (folder) {
        if (!nodes.has(folder.parent_id)) return;
        if (!children.has(folder.parent_id)) children.set(folder.parent_id, []);
        children.get(folder.parent_id).push(folder);
    });
    children.forEach(function (list) {
        list.sort(function (a,b) { return a.name.localeCompare(b.name, undefined, {numeric:true, sensitivity:'base'}); });
    });

    function element(tag, className, text) {
        var el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined) el.textContent = text;
        return el;
    }
    function icon(name) {
        var el = element('i', 'fas ' + name);
        el.setAttribute('aria-hidden', 'true');
        return el;
    }

    window.encoreStoragePrepareDestination = function (operation, trigger) {
        var form = document.getElementById(operation + 'ItemForm');
        var tree = form.querySelector('.destination-tree');
        var input = form.querySelector('input[name="destination_id"]');
        var selectedLabel = form.querySelector('.destination-selected strong');
        var submit = form.querySelector('.destination-submit');
        var itemId = trigger.dataset.itemId;
        var itemParent = trigger.dataset.parentId || '';
        var itemName = trigger.dataset.name || '';
        var isDirectory = trigger.dataset.isDirectory === '1';
        var selectedButton = null;
        var selectedRow = null;
        var selectedId = null;
        var openAncestors = new Set(['']);
        var ancestor = itemParent;
        // Open the current location so siblings and parent folders are easy to find.
        while (ancestor && nodes.has(ancestor) && !openAncestors.has(ancestor)) {
            openAncestors.add(ancestor);
            ancestor = nodes.get(ancestor).parent_id;
        }

        form.action = trigger.dataset.action;
        form.querySelector('.destination-source').textContent = (operation === 'move' ? 'Moving: ' : 'Copying: ') + itemName;
        tree.textContent = '';
        input.value = '';
        selectedLabel.textContent = 'Choose a folder';
        submit.disabled = true;

        function select(folder, button, row) {
            if (selectedButton) selectedButton.setAttribute('aria-pressed', 'false');
            if (selectedRow) selectedRow.classList.remove('is-selected');
            selectedButton = button;
            selectedRow = row;
            selectedId = folder.id;
            button.setAttribute('aria-pressed', 'true');
            row.classList.add('is-selected');
            input.value = folder.id;
            selectedLabel.textContent = folder.path ? 'My Drive / ' + folder.path.split('/').join(' / ') : 'My Drive';
            submit.disabled = false;
        }
        function render(folder, ancestors) {
            var branch = element('div', 'destination-branch');
            var row = element('div', 'destination-row');
            var blocked = isDirectory && folder.id === itemId;
            var current = folder.id === itemParent;
            var availableChildren = blocked ? [] : (children.get(folder.id) || []).filter(function (child) {
                return child.id !== folder.id && !ancestors.has(child.id);
            });
            var toggle = element('button', 'destination-toggle');
            toggle.type = 'button';
            toggle.disabled = !availableChildren.length;
            toggle.setAttribute('aria-label', 'Expand ' + folder.name);
            toggle.setAttribute('aria-expanded', 'false');
            var chevron = icon('fa-chevron-right');
            toggle.append(chevron);

            var button = element('button', 'destination-folder');
            button.type = 'button';
            button.disabled = blocked || (operation === 'move' && current);
            button.setAttribute('aria-pressed', 'false');
            var folderIcon = icon(folder.id === '' ? 'fa-hdd' : 'fa-folder');
            button.append(folderIcon, element('span', '', folder.name));
            if (blocked || current) {
                button.append(element('span', 'destination-current', blocked ? 'Source folder' : 'Current location'));
            }
            button.addEventListener('click', function () { if (!button.disabled) select(folder, button, row); });
            row.append(toggle, button);
            branch.append(row);

            if (availableChildren.length) {
                var group = element('div', 'destination-children');
                group.hidden = true;
                branch.append(group);
                var rendered = false;
                function expand(open) {
                    if (open && !rendered) {
                        var next = new Set(ancestors);
                        next.add(folder.id);
                        availableChildren.forEach(function (child) { group.append(render(child, next)); });
                        rendered = true;
                    }
                    group.hidden = !open;
                    toggle.setAttribute('aria-expanded', String(open));
                    toggle.setAttribute('aria-label', (open ? 'Collapse ' : 'Expand ') + folder.name);
                    chevron.className = 'fas ' + (open ? 'fa-chevron-down' : 'fa-chevron-right');
                    if (folder.id !== '') folderIcon.className = 'fas ' + (open ? 'fa-folder-open' : 'fa-folder');
                }
                toggle.addEventListener('click', function () { expand(group.hidden); });
                button.addEventListener('dblclick', function () { if (!button.disabled) expand(group.hidden); });
                if (openAncestors.has(folder.id)) expand(true);
            }
            return branch;
        }
        tree.append(render(root, new Set()));
        form.onsubmit = function (event) {
            if (selectedId === null || input.value !== selectedId || submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
        };
    };
    if (window.jQuery) {
        ['move', 'copy'].forEach(function (operation) {
            var modal = document.getElementById(operation + 'ItemModal');
            window.jQuery(modal).on('hidden.bs.modal', function () {
                var form = document.getElementById(operation + 'ItemForm');
                form.removeAttribute('action');
                form.querySelector('.destination-tree').textContent = '';
                form.querySelector('input[name="destination_id"]').value = '';
                form.querySelector('.destination-submit').disabled = true;
            });
        });
    }
});
</script>
