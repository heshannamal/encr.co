<script nonce="{{ $nonce }}">
(function () {
    'use strict';
    const urls = {
        home: @json(route('web-disk.index')), listing: @json(route('web-disk.listing')),
        action: @json(route('web-disk.action')), upload: @json(route('web-disk.upload')),
        download: @json(route('web-disk.download')), preview: @json(route('web-disk.preview'))
    };
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = id => document.getElementById(id);
    const icons = {
        drive:'<rect x="3" y="7" width="18" height="13" rx="2"/><path d="m3 7 3-4h12l3 4M7 16h.01M11 16h.01"/>',
        folder:'<path d="M3 5h6l2 2h10v13H3z"/>',
        media:'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8" cy="9" r="2"/><path d="m3 18 6-5 4 3 4-5 4 5"/>',
        file:'<path d="M7 3h7l5 5v13H5V3zM14 3v6h5M8 13h8m-8 4h5"/>',
        upload:'<path d="M12 16V3m-5 5 5-5 5 5M4 16v5h16v-5"/>',
        download:'<path d="M12 3v13m-5-5 5 5 5-5M4 17v4h16v-4"/>',
        plus:'<path d="M12 5v14M5 12h14"/>', refresh:'<path d="M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 13-4l2 2M4 17l2 2a8 8 0 0 0 13-4"/>',
        search:'<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>',
        list:'<path d="M9 5h12M9 12h12M9 19h12M3 5h.01M3 12h.01M3 19h.01"/>',
        grid:'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        more:'<circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/>',
        x:'<path d="m6 6 12 12M18 6 6 18"/>', eye:'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        edit:'<path d="m14 5 5 5M4 20l5-1L21 7l-5-5L4 14z"/>',
        move:'<path d="M12 2v20M2 12h20M9 5l3-3 3 3M9 19l3 3 3-3M5 9l-3 3 3 3m14-6 3 3-3 3"/>',
        copy:'<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V3H3v13h5"/>',
        trash:'<path d="M3 6h18M9 6V3h6v3m4 0-1 15H6L5 6m5 4v7m4-7v7"/>',
        right:'<path d="m9 6 6 6-6 6"/>', down:'<path d="m6 9 6 6 6-6"/>'
    };
    function icon(name) {
        const span = document.createElement('span');
        span.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' + (icons[name] || icons.file) + '</svg>';
        return span;
    }
    document.querySelectorAll('[data-icon]').forEach(el => el.append(icon(el.dataset.icon)));
    function el(tag, cls, text) {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined) node.textContent = text;
        return node;
    }
    function button(label, symbol, fn, cls) {
        const control = el('button', cls || 'btn');
        control.type = 'button';
        if (symbol) control.append(icon(symbol));
        if (label) control.append(document.createTextNode(label));
        control.addEventListener('click', fn);
        return control;
    }
    function url(base, query) {
        const result = new URL(base, window.location.href);
        Object.entries(query || {}).forEach(([key,value]) => result.searchParams.set(key, value));
        return result.href;
    }
    async function request(base, options) {
        options = options || {};
        const response = await fetch(base, Object.assign({credentials:'same-origin', cache:'no-store'}, options, {
            headers:Object.assign({'Accept':'application/json','X-CSRF-TOKEN':csrf}, options.headers || {})
        }));
        if (response.status === 401 || response.status === 419) {
            location.assign(urls.home);
            throw new Error('Session expired. Sign in again.');
        }
        let data;
        try { data = await response.json(); } catch (_) { data = {}; }
        if (!response.ok) throw new Error(data.message || ('Request failed (' + response.status + ').'));
        return data;
    }
    function bytes(value) {
        value = Math.max(0, Number(value) || 0);
        if (value < 1024) return value + ' B';
        const units = ['KB','MB','GB','TB','PB'];
        let i = -1;
        do { value /= 1024; i++; } while (value >= 1024 && i < units.length-1);
        return value.toFixed(value >= 100 ? 0 : 2) + ' ' + units[i];
    }
    let listing = {path:'',items:[],writable:false};
    let loadSequence = 0, busy = false, grid = false, uploadFiles = [], operation = null, treeSequence = 0;
    let selectedDestination = null;
    function status(message, type) {
        $('status').hidden = !message;
        $('status').className = 'status' + (type ? ' ' + type : '');
        $('statusText').textContent = message || '';
        $('uploadProgress').hidden = true;
    }
    function setBusy(value) {
        busy = value;
        $('newFolder').disabled = value || !listing.writable;
        $('uploadButton').disabled = value || !listing.writable;
        $('refresh').disabled = value;
        document.querySelectorAll('[data-nav]').forEach(b => b.disabled = value);
        $('breadcrumbs').querySelectorAll('button').forEach(b => b.disabled = value);
    }
    function quota(data) {
        const q = data.quota || {used:0,total:0};
        $('quotaText').textContent = bytes(q.used) + ' of ' + bytes(q.total);
        $('quotaMeter').value = q.total > 0 ? Math.min(100, Math.max(0, 100*q.used/q.total)) : 0;
        $('quotaFree').textContent = bytes(Math.max(0,q.total-q.used)) + ' available · personal files only';
    }
    function crumbs(path) {
        const container = $('breadcrumbs'); container.replaceChildren();
        const root = button('All storage',null,() => load(''),'crumb');
        container.append(root);
        let prefix = '';
        for (const part of path ? path.split('/') : []) {
            prefix = prefix ? prefix + '/' + part : part;
            const target = prefix;
            container.append(icon('right'),button(part,null,() => load(target),'crumb'));
        }
        container.lastElementChild.setAttribute('aria-current','page');
    }
    async function load(path, keepStatus) {
        if (busy) return;
        const seq = ++loadSequence;
        if (!keepStatus) status('Loading folders…');
        setBusy(true);
        try {
            const data = await request(url(urls.listing,{path}));
            if (seq !== loadSequence) return;
            listing = data;
            if (path === '') {
                document.querySelector('[data-nav="Encore Media"]').hidden = !data.items.some(i => i.path === 'Encore Media');
            }
            const mount = path.split('/')[0];
            document.querySelectorAll('[data-nav]').forEach(b => {
                const active = b.dataset.nav === mount;
                b.classList.toggle('active',active);
                if (active) b.setAttribute('aria-current','page'); else b.removeAttribute('aria-current');
            });
            $('heading').textContent = path ? path.split('/').pop() : 'All storage';
            $('search').value = '';
            crumbs(path);
            quota(data);
            render();
            if (!keepStatus) status('');
        } catch(err) {
            if (seq === loadSequence) status(err.message,'error');
        } finally {
            if (seq === loadSequence) setBusy(false);
        }
    }
    function render() {
        const container = $('files');
        container.classList.toggle('grid', grid);
        container.replaceChildren();
        const term = $('search').value.trim().toLocaleLowerCase();
        const items = listing.items.filter(item => !term || item.name.toLocaleLowerCase().includes(term));
        $('itemCount').textContent = items.length + (items.length === 1 ? ' item' : ' items');
        if (!items.length) {
            const empty = el('div','empty');
            empty.append(icon('folder'),el('strong','',term ? 'No matching items' : 'This folder is empty'),
                el('span','tiny',listing.writable && !term ? 'Create a folder or upload a file to get started.' : 'Choose another folder or search.'));
            container.append(empty); return;
        }
        const header = el('div','file-row header');
        header.append(el('span','','Name'),el('span','file-size','Size'),el('span','modified','Modified'),el('span','','Actions'));
        container.append(header);
        for (const item of items) {
            const row = el('div','file-row');
            const name = button('',null,() => {
                if (busy) return;
                if (item.directory) load(item.path);
                else if (item.preview) preview(item);
                else download(item);
            },'file-name');
            const symbol = el('span', 'file-icon' + (item.directory ? ' folder' : ''));
            symbol.append(icon(item.directory ? 'folder' : item.preview && !item.name.toLowerCase().endsWith('.pdf') ? 'media' : 'file'));
            name.append(symbol,el('span','',item.name)); name.title = item.name;
            const actions = el('div','file-actions');
            if (!item.directory) {
                const down = button('', 'download', () => { if (!busy) download(item); }, 'btn icon');
                down.title = 'Download'; down.setAttribute('aria-label','Download ' + item.name); actions.append(down);
            }
            const more = button('','more',() => { if (!busy) menu(item); },'btn icon');
            more.title = 'Actions'; more.setAttribute('aria-label','Actions for ' + item.name); actions.append(more);
            row.append(name,el('span','file-size muted tiny',item.directory ? 'Folder' : bytes(item.size)),
                el('span','modified muted tiny',item.modified ? new Date(item.modified*1000).toLocaleString() : '—'),actions);
            container.append(row);
        }
    }
    function download(item) { location.assign(url(urls.download,{path:item.path})); }
    function preview(item) {
        $('previewTitle').textContent = item.name;
        const body = $('previewBody'); body.replaceChildren();
        const source = url(urls.preview,{path:item.path});
        if (item.name.toLowerCase().endsWith('.pdf')) {
            const frame = el('iframe'); frame.title = 'PDF preview'; frame.src = source;
            body.append(frame);
        } else {
            const image = el('img'); image.alt = item.name;
            image.addEventListener('error',() => { body.replaceChildren(el('p','muted','Preview is unavailable. Download the file instead.')); });
            image.src = source; body.append(image);
        }
        $('previewDownload').href = url(urls.download,{path:item.path});
        $('previewDialog').showModal();
    }
    $('previewDialog').addEventListener('close',()=> $('previewBody').replaceChildren());
    function menu(item) {
        $('itemMenuTitle').textContent = item.name;
        const options = $('menuOptions'); options.replaceChildren();
        function option(label, symbol, fn, danger) {
            options.append(button(label,symbol,()=>{ $('itemMenu').close(); fn(); },'btn' + (danger ? ' danger' : '')));
        }
        if (item.directory) option('Open folder','folder',()=>load(item.path));
        else {
            if (item.preview) option('Preview','eye',()=>preview(item));
            option('Download','download',()=>download(item));
        }
        if (item.permissions.move) {
            option('Rename','edit',()=>openOperation('rename',item));
            option('Move','move',()=>openOperation('move',item));
        }
        if (item.permissions.copy) option('Copy','copy',()=>openOperation('copy',item));
        if (item.permissions.delete) option('Move to Trash','trash',()=>openOperation('delete',item),true);
        $('itemMenu').showModal();
    }
    function selectDestination(path, row) {
        selectedDestination = path;
        $('destinationTree').querySelectorAll('.selected').forEach(r => r.classList.remove('selected'));
        row.classList.add('selected');
        $('selectedDestination').textContent = path.split('/').join(' / ');
        $('confirmOperation').disabled = false;
    }
    function folderNode(item, source, type, seq) {
        const branch = el('div');
        const row = el('div','tree-row');
        const blocked = item.path === source.path || item.path.startsWith(source.path + '/');
        const childArea = el('div','branch-child'); childArea.hidden = true;
        let loaded = false, loading = false;
        const twisty = button('','right',async () => {
            if (loading || seq !== treeSequence) return;
            if (loaded) { childArea.hidden = !childArea.hidden; }
            else {
                loading = true; twisty.disabled = true;
                childArea.hidden = false; childArea.replaceChildren(el('p','tiny muted','Loading…'));
                try {
                    const data = await request(url(urls.listing,{path:item.path}));
                    if (seq !== treeSequence) return;
                    childArea.replaceChildren();
                    data.items.filter(x=>x.directory).forEach(child => childArea.append(folderNode(child,source,type,seq)));
                    if (!childArea.childNodes.length) childArea.append(el('p','tiny muted','No subfolders'));
                    loaded = true;
                } catch(err) { if (seq === treeSequence) childArea.replaceChildren(el('p','tiny muted',err.message)); }
                finally { loading = false; twisty.disabled = false; }
            }
            twisty.replaceChildren(icon(childArea.hidden ? 'right' : 'down'));
            twisty.setAttribute('aria-expanded',String(!childArea.hidden));
        },'twisty');
        twisty.setAttribute('aria-label','Expand ' + item.name);
        twisty.setAttribute('aria-expanded','false');
        twisty.disabled = blocked;
        const select = button(item.name,'folder',()=>selectDestination(item.path,row),'folder-select');
        // Browsing an ancestor with view-only permission is allowed; choosing it is not.
        select.disabled = blocked || !item.permissions.write;
        row.append(twisty,select); branch.append(row,childArea);
        return branch;
    }
    async function buildTree(item,type) {
        const seq = ++treeSequence;
        $('destinationTree').replaceChildren(el('p','tiny muted','Loading destinations…'));
        try {
            const data = await request(url(urls.listing,{path:''}));
            if (seq !== treeSequence) return;
            const mount = item.path.split('/')[0];
            $('destinationTree').replaceChildren();
            data.items.filter(x=>x.directory && x.path === mount).forEach(root=>$('destinationTree').append(folderNode(root,item,type,seq)));
            if (!$('destinationTree').childNodes.length) $('destinationTree').append(el('p','tiny muted','No available destinations.'));
        } catch(err) { if (seq === treeSequence) $('destinationTree').replaceChildren(el('p','tiny muted',err.message)); }
    }
    function openOperation(type,item) {
        const transfer = type === 'copy' || type === 'move';
        operation = {type,item,path: item ? item.path : listing.path};
        selectedDestination = null;
        $('operationError').hidden = true;
        $('operationTitle').textContent = {mkdir:'New folder',rename:'Rename item',copy:'Copy item',move:'Move item',delete:'Move to Trash'}[type];
        $('operationHint').textContent = type === 'delete' ? 'Move "' + item.name + '" to Trash? Your file will no longer appear in this folder.' :
            type === 'mkdir' ? 'Create a folder in ' + listing.path.split('/').join(' / ') :
            transfer ? 'Choose a destination for "' + item.name + '". Transfers stay within the same drive; you can change the destination name to avoid conflicts.' : 'Rename "' + item.name + '".';
        $('destinationPicker').hidden = !transfer;
        $('selectedDestination').textContent = 'No folder selected';
        $('nameField').hidden = type === 'delete';
        $('operationName').required = type !== 'delete';
        $('operationName').value = item && type !== 'delete' ? item.name : '';
        $('confirmOperation').textContent = {mkdir:'Create folder',rename:'Rename',copy:'Copy here',move:'Move here',delete:'Move to Trash'}[type];
        $('confirmOperation').disabled = transfer;
        $('operationDialog').showModal();
        if (transfer) buildTree(item,type); else if (type !== 'delete') $('operationName').focus();
    }
    $('operationDialog').addEventListener('close',()=> { ++treeSequence; operation = null; });
    $('operationDialog').addEventListener('cancel',event=>{ if (busy) event.preventDefault(); });
    $('operationForm').addEventListener('submit',async event=>{
        event.preventDefault();
        if (!operation || busy) return;
        const type = operation.type;
        if ((type === 'move' || type === 'copy') && !selectedDestination) return;
        const data = {operation:type,path:operation.path,name:$('operationName').value,destination:selectedDestination};
        setBusy(true); $('confirmOperation').disabled = true; $('operationError').hidden = true;
        let success = false;
        try {
            await request(urls.action,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
            $('operationDialog').close();
            status({mkdir:'Folder created.',rename:'Item renamed.',move:'Item moved.',copy:'Item copied.',delete:'Item moved to Trash.'}[type],'success');
            success = true;
        } catch(err) { $('operationError').hidden = false; $('operationError').textContent = err.message; }
        finally { setBusy(false); $('confirmOperation').disabled = false; }
        if (success) load(listing.path,true);
    });
    $('newFolder').addEventListener('click',()=>openOperation('mkdir',null));
    $('uploadButton').addEventListener('click',()=> $('uploadInput').click());
    $('uploadInput').addEventListener('change',()=>{
        uploadFiles = Array.from($('uploadInput').files || []);
        $('uploadInput').value = '';
        if (!uploadFiles.length || busy) return;
        $('uploadQueue').replaceChildren();
        for (const file of uploadFiles) $('uploadQueue').append(el('p','tiny',file.name+' · '+bytes(file.size)));
        $('uploadLocation').textContent = 'Destination: ' + listing.path.split('/').join(' / ');
        $('replaceFiles').checked = false; $('uploadDialog').showModal();
    });
    function uploadFile(file,path,replace,onProgress) {
        return new Promise((resolve,reject)=>{
            const xhr = new XMLHttpRequest();
            xhr.open('PUT',url(urls.upload,{path,name:file.name,replace:replace?'1':'0'}));
            xhr.setRequestHeader('X-CSRF-TOKEN',csrf);
            xhr.setRequestHeader('Accept','application/json');
            xhr.setRequestHeader('Content-Type','application/octet-stream');
            xhr.upload.onprogress = e=> { if (e.lengthComputable) onProgress(e.loaded/e.total); };
            xhr.onload = () => {
                if (xhr.status === 401 || xhr.status === 419) { location.assign(urls.home); reject(new Error('Session expired.')); return; }
                if (xhr.status >= 200 && xhr.status < 300) { resolve(); return; }
                let result; try { result = JSON.parse(xhr.responseText); } catch (_) { result = {}; }
                reject(new Error(result.message || 'Upload failed ('+xhr.status+').'));
            };
            xhr.onerror = () => reject(new Error('Network connection interrupted.'));
            xhr.onabort = () => reject(new Error('Upload cancelled.'));
            xhr.send(file);
        });
    }
    $('startUpload').addEventListener('click',async ()=>{
        if (busy || !uploadFiles.length) return;
        const files = uploadFiles.slice(), path = listing.path, replace = $('replaceFiles').checked;
        $('uploadDialog').close(); setBusy(true);
        let completed = 0, failed = [];
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            status('Uploading '+(i+1)+' of '+files.length+': '+file.name);
            $('uploadProgress').hidden = false; $('uploadProgress').value = 0;
            try { await uploadFile(file,path,replace,p=> $('uploadProgress').value = p*100); completed++; }
            catch(err) { failed.push(file.name+': '+err.message); }
        }
        setBusy(false);
        status(completed+' of '+files.length+' files uploaded.'+(failed.length?' '+failed.join(' · '):''),failed.length?'error':'success');
        load(path,true);
    });
    document.querySelectorAll('[data-close]').forEach(b=> b.addEventListener('click',()=>{ if (!busy) $(b.dataset.close).close(); }));
    document.querySelectorAll('[data-nav]').forEach(b => b.addEventListener('click',()=>load(b.dataset.nav)));
    $('refresh').addEventListener('click',()=>load(listing.path));
    $('search').addEventListener('input',render);
    function mode(value) {
        grid = value;
        $('gridView').classList.toggle('active',grid); $('listView').classList.toggle('active',!grid);
        $('gridView').setAttribute('aria-pressed',String(grid)); $('listView').setAttribute('aria-pressed',String(!grid)); render();
    }
    $('gridView').addEventListener('click',()=>mode(true)); $('listView').addEventListener('click',()=>mode(false));
    load('');
})();
</script>
