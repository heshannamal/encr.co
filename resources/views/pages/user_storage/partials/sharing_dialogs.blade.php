@php
    $shareModes = [
        'internal' => ['System users', 'fa-users', (bool) ($settings->allow_internal_sharing ?? false)],
        'email' => ['Specific email addresses', 'fa-envelope', (bool) ($settings->allow_external_sharing ?? false)],
        'public' => ['Anyone with the link', 'fa-globe', (bool) ($settings->allow_public_links ?? false)],
    ];
    $initialShareMode = collect($shareModes)->filter(function ($mode) { return $mode[2]; })->keys()->first();
    $shareMaxDays = max(1, min(3650, (int) ($settings->max_share_expiry_days ?? 3650)));
    $shareDefaultDays = max(1, min($shareMaxDays, (int) ($settings->default_share_expiry_days ?? 30)));
    $shareExpiryOptions = array_values(array_unique(array_merge(
        array_filter([1, 7, 14, 30, 60, 90, 180, 365], function ($days) use ($shareMaxDays) { return $days <= $shareMaxDays; }),
        [$shareDefaultDays, $shareMaxDays]
    )));
    sort($shareExpiryOptions);
@endphp

<style>
    #shareItemModal { --share-text:#22283a; --share-muted:#667085; --share-surface:#fff; --share-field:#fff; --share-line:#dfe3ea; --share-accent:#5144df; --share-hover:#f5f4ff; --share-soft:#eef6f2; --share-green:#16764e; }
    #shareItemModal .modal-dialog { width:calc(100% - 24px); max-width:620px; margin:12px auto; min-height:calc(100% - 24px); }
    #shareItemModal .modal-content { display:flex; flex-direction:column; max-height:calc(100vh - 24px); max-height:calc(100dvh - 24px); overflow:hidden; background:var(--share-surface); color:var(--share-text); border:1px solid var(--share-line); border-radius:16px; box-shadow:0 18px 55px rgba(24,32,53,.2); }
    #shareItemModal .modal-header { flex:0 0 auto; border-bottom:1px solid var(--share-line); padding:19px 22px; align-items:center; gap:12px; }
    #shareItemModal .modal-title { font-size:1.05rem; font-weight:700; color:var(--share-text); overflow-wrap:anywhere; min-width:0; }
    #shareItemModal .modal-header .close { flex-shrink:0; margin:0 0 0 auto; padding:4px 9px; color:var(--share-muted); opacity:1; }
    #shareItemModal .modal-body { flex:1 1 auto; min-height:0; overflow:auto; overscroll-behavior:contain; padding:18px 22px; }
    #shareItemModal .modal-footer { flex:0 0 auto; border-top:1px solid var(--share-line); padding:15px 22px; gap:8px; flex-wrap:wrap; }
    #shareItemModal [hidden] { display:none !important; }
    #shareItemModal .share-field { margin:0 0 17px; min-width:0; }
    #shareItemModal .share-field:last-child { margin-bottom:0; }
    #shareItemModal .share-label, #shareItemModal legend { display:block; width:auto; margin:0 0 7px; padding:0; font-size:.79rem; font-weight:600; color:var(--share-muted); }
    #shareItemModal fieldset { margin:0 0 17px; padding:0; border:0; min-width:0; }
    #shareItemModal .share-mode { display:flex; align-items:center; min-height:36px; gap:10px; padding:5px 7px; margin:0; border-radius:8px; font-size:.87rem; font-weight:500; color:var(--share-text); cursor:pointer; }
    #shareItemModal .share-mode:hover:not(.is-disabled) { background:var(--share-hover); }
    #shareItemModal .share-mode.is-disabled { cursor:not-allowed; color:var(--share-muted); }
    #shareItemModal .share-mode.is-disabled .share-mode-icon { opacity:.65; }
    #shareItemModal .share-mode input, #shareItemModal .share-check input { width:17px; height:17px; flex:0 0 17px; margin:0; accent-color:var(--share-accent); cursor:inherit; appearance:auto; -webkit-appearance:auto; }
    #shareItemModal .share-mode-icon { width:16px; text-align:center; color:var(--share-muted); }
    #shareItemModal .share-mode-note { font-size:.68rem; color:var(--share-muted); margin-left:auto; text-align:right; }
    #shareItemModal .share-control { display:block; width:100%; min-height:42px; padding:9px 14px; border:1px solid var(--share-line); border-radius:22px; background:var(--share-field); color:var(--share-text); font-size:.85rem; line-height:1.45; outline:none; box-sizing:border-box; }
    #shareItemModal .share-control:focus { border-color:var(--share-accent); box-shadow:0 0 0 3px rgba(81,68,223,.13); }
    #shareItemModal select.share-control { appearance:auto; -webkit-appearance:auto; padding-right:12px; }
    #shareItemModal textarea.share-control { min-height:48px; resize:vertical; border-radius:17px; }
    #shareItemModal .share-hint { margin:7px 0 0; font-size:.72rem; line-height:1.5; color:var(--share-muted); }
    #shareItemModal .share-check { display:flex; align-items:center; gap:9px; margin:0; font-size:.84rem; color:var(--share-text); cursor:pointer; }
    #shareItemModal .share-note { display:flex; align-items:flex-start; gap:9px; margin:10px 0 0; padding:11px 13px; border-radius:8px; background:var(--share-soft); color:var(--share-text); font-size:.78rem; line-height:1.5; }
    #shareItemModal .share-note i { color:var(--share-green); margin-top:2px; }
    #shareItemModal .share-user-search { position:relative; }
    #shareItemModal .share-user-search > i { position:absolute; left:14px; top:15px; color:var(--share-muted); pointer-events:none; }
    #shareItemModal #shareUserSearch { padding-left:39px; }
    #shareItemModal .share-user-results { display:flex; flex-direction:column; max-height:182px; overflow:auto; margin-top:7px; border:1px solid var(--share-line); border-radius:12px; background:var(--share-surface); }
    #shareItemModal .share-user-option { display:flex; align-items:center; gap:10px; width:100%; padding:9px 12px; border:0; border-bottom:1px solid var(--share-line); background:transparent; color:var(--share-text); text-align:left; cursor:pointer; }
    #shareItemModal .share-user-option:last-child { border-bottom:0; }
    #shareItemModal .share-user-option:hover, #shareItemModal .share-user-option:focus-visible { background:var(--share-hover); }
    #shareItemModal .share-user-option[aria-pressed="true"] { background:var(--share-hover); }
    #shareItemModal .share-user-avatar { display:grid; place-items:center; width:32px; height:32px; border-radius:50%; background:#efedff; color:#5144df; font-size:.8rem; font-weight:700; flex:0 0 32px; }
    #shareItemModal .share-user-details { flex:1; min-width:0; }
    #shareItemModal .share-user-details strong, #shareItemModal .share-user-details small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #shareItemModal .share-user-details strong { font-size:.81rem; font-weight:600; }
    #shareItemModal .share-user-details small { font-size:.72rem; color:var(--share-muted); }
    #shareItemModal .share-user-check { visibility:hidden; color:var(--share-accent); }
    #shareItemModal .share-user-option[aria-pressed="true"] .share-user-check { visibility:visible; }
    #shareItemModal .share-user-empty { padding:12px; font-size:.8rem; color:var(--share-muted); }
    #shareItemModal .share-chips { display:flex; flex-wrap:wrap; gap:6px; max-height:95px; overflow:auto; margin:0 0 8px; }
    #shareItemModal .share-chip { display:inline-flex; align-items:center; gap:6px; max-width:100%; border:1px solid var(--share-line); border-radius:16px; padding:4px 9px; color:var(--share-text); background:var(--share-hover); font-size:.75rem; cursor:pointer; }
    #shareItemModal .share-chip span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    #shareItemModal .share-custom-expiry, #shareItemModal .share-password-input { margin-top:9px; }
    #shareItemModal .cloud-primary, #shareItemModal .cloud-secondary { min-height:39px; font-size:.81rem; padding:9px 16px; }
    #shareItemModal .cloud-primary { background:var(--share-accent); border-color:var(--share-accent); }
    #shareItemModal .cloud-primary:disabled { opacity:.5; cursor:not-allowed; }
    #shareItemModal .cloud-secondary { background:var(--share-field); border-color:var(--share-line); color:var(--share-text); }
    #shareItemModal .share-footer-note { color:var(--share-muted); font-size:.7rem; margin-right:auto; }
    #shareItemModal .share-inline-error { color:#b42318; font-size:.75rem; margin:7px 0 0; }
    @media (max-width:575px) {
        #shareItemModal .modal-dialog { width:calc(100% - 16px); margin:8px auto; min-height:calc(100% - 16px); }
        #shareItemModal .modal-content { max-height:calc(100vh - 16px); max-height:calc(100dvh - 16px); }
        #shareItemModal .modal-header, #shareItemModal .modal-body, #shareItemModal .modal-footer { padding-left:15px; padding-right:15px; }
        #shareItemModal .share-footer-note { flex-basis:100%; }
    }
</style>

<div class="modal fade cloud-modal encore-storage-modal" id="shareItemModal" tabindex="-1" role="dialog" aria-labelledby="shareItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="shareItemForm">
            @csrf
            <div class="modal-header">
                <h5 id="shareItemTitle" class="modal-title">Share item</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <fieldset>
                    <legend>Share with</legend>
                    @foreach ($shareModes as $value => $mode)
                        <label class="share-mode {{ $mode[2] ? '' : 'is-disabled' }}">
                            <input type="radio" name="share_type" value="{{ $value }}" {{ $initialShareMode === $value ? 'checked' : '' }} {{ $mode[2] ? 'required' : 'disabled' }}>
                            <i class="fas {{ $mode[1] }} share-mode-icon" aria-hidden="true"></i>
                            <span>{{ $mode[0] }}</span>
                            @unless ($mode[2])<span class="share-mode-note">Disabled by admin</span>@endunless
                        </label>
                    @endforeach
                    @unless ($initialShareMode)
                        <p class="share-hint">Sharing is disabled. Contact your storage administrator.</p>
                    @endunless
                </fieldset>

                <div id="internalShareFields" class="share-field" hidden>
                    <label class="share-label" for="shareUserSearch">Select users</label>
                    <div id="shareUserChips" class="share-chips" aria-label="Selected users" hidden></div>
                    <div id="shareUserIds"></div>
                    <div class="share-user-search">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input class="share-control" id="shareUserSearch" type="search" placeholder="Search users by name or email..." autocomplete="off" role="searchbox" aria-controls="shareUserResults" aria-describedby="shareUserHint shareUserError">
                    </div>
                    <div id="shareUserResults" class="share-user-results" aria-label="Matching system users" hidden>
                        @foreach ($shareUsers as $shareUser)
                            <button type="button" class="share-user-option" data-id="{{ $shareUser->id }}" data-name="{{ $shareUser->name }}" data-email="{{ $shareUser->email }}" aria-pressed="false">
                                <span class="share-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($shareUser->name ?: $shareUser->email, 0, 1)) }}</span>
                                <span class="share-user-details"><strong>{{ $shareUser->name }}</strong><small>{{ $shareUser->email }}</small></span>
                                <i class="fas fa-check share-user-check" aria-hidden="true"></i>
                            </button>
                        @endforeach
                        <div id="shareUserEmpty" class="share-user-empty" hidden>No matching users.</div>
                    </div>
                    <p id="shareUserHint" class="share-hint" aria-live="polite">Select up to 30 system users.</p>
                    <p id="shareUserError" class="share-inline-error" role="alert" hidden></p>
                    <label class="share-check" style="margin-top:12px">
                        <input type="checkbox" name="send_invitation" value="1" checked> Send email invitation
                    </label>
                </div>

                <div id="emailShareFields" class="share-field" hidden>
                    <label class="share-label" for="shareEmails">Recipient email addresses</label>
                    <textarea class="share-control" id="shareEmails" name="recipient_emails" rows="1" maxlength="8000" placeholder="customer@example.com" aria-describedby="shareEmailHint"></textarea>
                    <p id="shareEmailHint" class="share-hint">Separate multiple email addresses with commas or new lines (up to 30).</p>
                    <div class="share-note"><i class="fas fa-shield-alt" aria-hidden="true"></i><span>Email verification required before access.</span></div>
                </div>

                <div id="publicShareFields" class="share-field" hidden>
                    <p class="share-hint">Anyone possessing the link can access the shared item, subject to its password and expiry settings.</p>
                </div>

                <div class="share-field">
                    <label class="share-label" for="sharePermission">Permission</label>
                    <select class="share-control" id="sharePermission" name="permission">
                        <option value="view">Can view and download</option>
                        <option value="preview">Preview only</option>
                    </select>
                    <p class="share-hint" id="sharePreviewHint" hidden>Preview-only blocks the download endpoint, but cannot prevent screenshots or saving displayed content.</p>
                </div>

                <div class="share-field">
                    <label class="share-label" for="shareExpiry">Expires after</label>
                    <select class="share-control" id="shareExpiry">
                        @foreach ($shareExpiryOptions as $days)
                            <option value="{{ $days }}" {{ $days === $shareDefaultDays ? 'selected' : '' }}>{{ $days === 1 ? '1 day' : $days . ' days' }}</option>
                        @endforeach
                        @if ($shareMaxDays === 3650)<option value="">Never</option>@endif
                        <option value="custom">Custom duration</option>
                    </select>
                    <input type="hidden" name="expires_days" id="shareExpiryValue" value="{{ $shareDefaultDays }}">
                    <div id="shareCustomExpiryFields" class="share-custom-expiry" hidden>
                        <label class="share-label" for="shareCustomExpiry">Number of days (1–{{ $shareMaxDays }})</label>
                        <input class="share-control" id="shareCustomExpiry" type="number" min="1" max="{{ $shareMaxDays }}" step="1" value="{{ $shareDefaultDays }}">
                    </div>
                </div>

                <div id="sharePasswordFields" class="share-field" hidden>
                    <label class="share-check"><input id="sharePasswordToggle" type="checkbox"> Additional password protection</label>
                    <p id="shareRequiredPasswordHint" class="share-hint" hidden>Required by your storage administrator for public links.</p>
                    <div class="share-password-input" id="sharePasswordInputFields" hidden>
                        <label class="share-label" for="sharePassword">Link password</label>
                        <input class="share-control" id="sharePassword" type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" placeholder="Enter a password">
                        <p class="share-hint">Send the password separately to recipients.</p>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <span class="share-footer-note"><i class="fas fa-lock mr-1" aria-hidden="true"></i> Secure sharing</span>
                <button type="button" class="cloud-secondary" data-dismiss="modal">Cancel</button>
                <button class="cloud-primary" id="submitShare" type="submit">Share &amp; notify</button>
            </div>
        </form>
    </div>
</div>

<style>
    #manageShareModal .manage-share-row { border:1px solid #dfe4ef; border-radius:10px; padding:12px; margin:10px 0; overflow-wrap:anywhere; }
    #manageShareModal .manage-share-actions { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
    #manageShareModal .manage-share-actions select { flex:1 0 100%; min-width:0; }
    #manageShareModal .manage-share-actions input { max-width:105px; }
    #manageShareModal .manage-share-remove { color:#b42318; border-color:#f0c5c1; background:#fff7f6; }
    #manageShareModal .manage-share-remove:hover { background:#fee4e2; }
    #manageShareModal .manage-share-footer { display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
    #manageShareModal .manage-share-footer .cloud-primary { margin-right:auto; }
    #manageShareModal .manage-share-footer .cloud-primary:disabled { opacity:.48; cursor:not-allowed; }
    #manageShareModal .modal-title { min-width:0; overflow-wrap:anywhere; }
    #manageShareModal .manage-share-empty { padding:24px 12px; text-align:center; border:1px dashed #dfe4ef; border-radius:10px; color:#667085; }
    #manageShareModal .modal-body { max-height:65vh; overflow-y:auto; }
</style>
<div class="modal fade cloud-modal encore-storage-modal" id="manageShareModal" tabindex="-1" role="dialog" aria-labelledby="manageShareTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document" style="max-width:760px">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="manageShareTitle">Manage access</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
            <div class="modal-body">
                <div id="manageShareMessage" role="status" class="text-muted"></div>
                <div id="manageShareRows"></div>
            </div>
            <div class="modal-footer manage-share-footer">
                <button type="button" class="cloud-primary" id="manageShareAdd" disabled><i class="fas fa-user-plus" aria-hidden="true"></i> Add shares</button>
                <button type="button" class="cloud-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('shareItemForm');
    var modal = document.getElementById('shareItemModal');
    var choices = Array.from(form.querySelectorAll('input[name="share_type"]'));
    var search = document.getElementById('shareUserSearch');
    var results = document.getElementById('shareUserResults');
    var options = Array.from(results.querySelectorAll('.share-user-option'));
    var chips = document.getElementById('shareUserChips');
    var ids = document.getElementById('shareUserIds');
    var userHint = document.getElementById('shareUserHint');
    var userError = document.getElementById('shareUserError');
    var emails = document.getElementById('shareEmails');
    var invitation = form.querySelector('input[name="send_invitation"]');
    var permission = document.getElementById('sharePermission');
    var expiry = document.getElementById('shareExpiry');
    var expiryValue = document.getElementById('shareExpiryValue');
    var customExpiry = document.getElementById('shareCustomExpiry');
    var passwordToggle = document.getElementById('sharePasswordToggle');
    var password = document.getElementById('sharePassword');
    var submit = document.getElementById('submitShare');
    var requirePublicPassword = @json((bool) ($settings->require_public_share_password ?? false));
    var maxDays = @json($shareMaxDays);
    var selected = new Map();
    var previousMode = '';

    function mode() {
        var checked = choices.find(function (choice) { return choice.checked && !choice.disabled; });
        return checked ? checked.value : '';
    }
    function display(id, visible) { document.getElementById(id).hidden = !visible; }
    function userMessage(text) {
        userError.textContent = text || '';
        userError.hidden = !text;
    }
    function renderSelection() {
        chips.textContent = '';
        ids.textContent = '';
        selected.forEach(function (user, id) {
            var input = document.createElement('input');
            input.type = 'hidden'; input.name = 'user_ids[]'; input.value = id;
            input.disabled = mode() !== 'internal';
            ids.appendChild(input);
            var chip = document.createElement('button');
            chip.type = 'button'; chip.className = 'share-chip';
            chip.setAttribute('aria-label', 'Remove ' + user);
            var label = document.createElement('span'); label.textContent = user;
            var cross = document.createElement('span'); cross.textContent = '×'; cross.setAttribute('aria-hidden', 'true');
            chip.append(label, cross);
            chip.addEventListener('click', function () { selected.delete(id); userMessage(''); renderSelection(); search.focus(); });
            chips.appendChild(chip);
        });
        chips.hidden = !selected.size;
        userHint.textContent = selected.size ? selected.size + ' of 30 users selected.' : 'Select up to 30 system users.';
        options.forEach(function (option) { option.setAttribute('aria-pressed', String(selected.has(option.dataset.id))); });
    }
    function filterUsers() {
        var query = search.value.trim().toLowerCase();
        var count = 0;
        options.forEach(function (option) {
            var matched = (option.dataset.name + ' ' + option.dataset.email).toLowerCase().includes(query);
            option.hidden = !matched;
            if (matched) count++;
        });
        display('shareUserEmpty', !count);
    }
    function showUsers() {
        if (mode() !== 'internal') return;
        filterUsers();
        results.hidden = false;
    }
    function hideUsers() { results.hidden = true; }
    options.forEach(function (option) {
        option.addEventListener('click', function () {
            var id = option.dataset.id;
            if (selected.has(id)) selected.delete(id);
            else if (selected.size < 30) selected.set(id, option.dataset.name || option.dataset.email);
            else { userMessage('You can select up to 30 users.'); return; }
            userMessage('');
            renderSelection();
            search.value = '';
            hideUsers();
            search.focus();
            hideUsers();
        });
    });
    search.addEventListener('focus', showUsers);
    search.addEventListener('click', showUsers);
    search.addEventListener('input', function () { userMessage(''); showUsers(); });
    modal.addEventListener('click', function (event) {
        if (!event.target.closest('#internalShareFields')) hideUsers();
    });
    form.addEventListener('focusout', function (event) {
        if (!event.relatedTarget || !event.relatedTarget.closest('#internalShareFields')) hideUsers();
    });
    form.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !results.hidden) {
            event.stopPropagation(); event.preventDefault();
            search.focus(); hideUsers();
        } else if (event.key === 'ArrowDown' && event.target === search) {
            event.preventDefault(); showUsers();
            var first = options.find(function (option) { return !option.hidden; });
            if (first) first.focus();
        } else if (event.key === 'Enter' && event.target === search) {
            event.preventDefault(); showUsers();
        }
    });

    function configurePassword() {
        var current = mode();
        var external = current === 'email' || current === 'public';
        var forced = current === 'public' && requirePublicPassword;
        display('sharePasswordFields', external);
        passwordToggle.disabled = !external || forced;
        if (forced) passwordToggle.checked = true;
        display('shareRequiredPasswordHint', forced);
        var enabled = external && passwordToggle.checked;
        display('sharePasswordInputFields', enabled);
        password.disabled = !enabled;
        password.required = enabled;
        if (!enabled) password.value = '';
    }
    function configureExpiry() {
        var custom = expiry.value === 'custom';
        display('shareCustomExpiryFields', custom);
        customExpiry.disabled = !custom;
        customExpiry.required = custom;
        expiryValue.value = custom ? customExpiry.value : expiry.value;
    }
    function configure() {
        var current = mode();
        if (current !== previousMode) {
            passwordToggle.checked = false;
            password.value = '';
            previousMode = current;
        }
        display('internalShareFields', current === 'internal');
        display('emailShareFields', current === 'email');
        display('publicShareFields', current === 'public');
        search.disabled = current !== 'internal';
        invitation.disabled = current !== 'internal';
        emails.disabled = current !== 'email'; emails.required = current === 'email';
        if (current !== 'internal') hideUsers();
        renderSelection();
        configurePassword();
        configureExpiry();
        display('sharePreviewHint', permission.value === 'preview');
        submit.disabled = !current;
        submit.textContent = current === 'public' ? 'Create share link' : (current === 'internal' && !invitation.checked ? 'Share' : 'Share & notify');
    }
    choices.forEach(function (choice) { choice.addEventListener('change', configure); });
    invitation.addEventListener('change', configure);
    passwordToggle.addEventListener('change', configurePassword);
    expiry.addEventListener('change', configureExpiry);
    customExpiry.addEventListener('input', configureExpiry);
    permission.addEventListener('change', function () { display('sharePreviewHint', permission.value === 'preview'); });
    form.addEventListener('submit', function (event) {
        configureExpiry();
        if (mode() === 'internal' && !selected.size) {
            event.preventDefault();
            userMessage('Select at least one system user.');
            search.focus(); showUsers(); return;
        }
        if (!mode() || !form.getAttribute('action')) { event.preventDefault(); return; }
        submit.disabled = true;
    });
    window.encoreStoragePrepareShare = function (action, name) {
        form.action = action;
        document.getElementById('shareItemTitle').textContent = name ? 'Share "' + name + '"' : 'Share item';
    };
    if (window.jQuery) window.jQuery(modal).on('hidden.bs.modal', function () {
        form.reset(); form.removeAttribute('action'); selected.clear(); previousMode = ''; userMessage('');
        hideUsers(); document.getElementById('shareItemTitle').textContent = 'Share item'; configure();
    });
    configure();

    var rows = document.getElementById('manageShareRows');
    var message = document.getElementById('manageShareMessage');
    var currentUrl = '';
    var currentShareAction = '';
    var currentItemName = '';
    var manageModal = document.getElementById('manageShareModal');
    var addShares = document.getElementById('manageShareAdd');
    var loadSequence = 0;
    var canAddShares = @json($initialShareMode !== null);
    var csrf = @json(csrf_token());
    function node(tag, text, className) {
        var element = document.createElement(tag);
        if (text !== null) element.textContent = text;
        if (className) element.className = className;
        return element;
    }
    function button(label, fn) {
        var control = node('button', label, 'cloud-secondary');
        control.type = 'button'; control.addEventListener('click', fn); return control;
    }
    async function action(url, method, data, control) {
        if (!url) return;
        var managingUrl = currentUrl;
        if (control) control.disabled = true;
        message.textContent = 'Working…';
        try {
            var response = await fetch(url, {
                method: method, headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                credentials: 'same-origin', body: JSON.stringify(data || {})
            });
            if (!response.ok) throw new Error('Request failed. Check permissions or try again.');
            if (currentUrl === managingUrl) {
                await load();
                if (currentUrl === managingUrl) message.textContent = 'Updated.';
            }
        } catch (error) { if (currentUrl === managingUrl) message.textContent = error.message; }
        finally { if (control) control.disabled = false; }
    }
    async function load() {
        var sequence = ++loadSequence;
        var url = currentUrl;
        rows.textContent = ''; message.textContent = 'Loading access…';
        try {
            var response = await fetch(url, {headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'});
            if (!response.ok) throw new Error('Unable to load access.');
            var shares = await response.json();
            if (sequence !== loadSequence || url !== currentUrl) return;
            message.textContent = '';
            if (!shares.length) rows.append(node('div', 'No shares yet. Use Add shares to invite someone or create a link.', 'manage-share-empty'));
            shares.forEach(function (share) {
                var row = node('div', null, 'manage-share-row');
                row.append(node('strong', share.recipient));
                var detail = [share.type, share.state, share.expires_at ? 'Expires '+share.expires_at : 'No expiry', share.downloads+' downloads'];
                if (share.last_access) detail.push('Last seen '+share.last_access);
                if (share.type === 'email') detail.push(share.verified_at ? 'Verified '+share.verified_at : 'Not verified');
                if (share.type !== 'public') detail.push(share.invitation_sent ? 'Invitation sent' : 'Invitation not sent');
                if (share.password_protected) detail.push('Password protected');
                row.append(node('p',detail.join(' · '),'text-muted small mb-2'));
                var fields = node('div', null, 'manage-share-actions');
                if (share.state !== 'Revoked') {
                    var permission = document.createElement('select');
                    [['view','View and download'],['preview','Preview only']].forEach(function (pair) {
                        var opt = node('option',pair[1]);opt.value=pair[0];permission.append(opt);
                    });
                    permission.value=share.allow_download?'view':'preview';permission.setAttribute('aria-label','Permission');
                    var days=document.createElement('input');days.type='number';days.min='1';days.max=String(maxDays);days.placeholder='Expiry days';days.style.width='105px';days.setAttribute('aria-label','New expiry in days');
                    if(share.expires_at) days.value=Math.max(1,Math.min(maxDays,Math.ceil((Date.parse(share.expires_at+'T23:59:59')-Date.now())/86400000)));
                    fields.append(permission,days,button('Save',function(){action(share.update_url,'PUT',{permission:permission.value,expires_days:days.value||null},this);}));
                    if(share.url) fields.append(button('Copy link',function(){
                        if(navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(share.url).then(function(){message.textContent='Link copied.';}).catch(function(){window.prompt('Copy link',share.url);});
                        else window.prompt('Copy link',share.url);
                    }));
                    if(share.type!=='public' && share.state==='Active') fields.append(button('Resend invite',function(){action(share.resend_url,'POST',{},this);}));
                    fields.append(button('Revoke',function(){if(window.confirm('Revoke this recipient or link?'))action(share.revoke_url,'DELETE',{},this);}));
                }
                var remove = button('Remove access', function () {
                    if (window.confirm('Remove this share permanently? The recipient or link will lose access. The original item and access activity history will remain.')) {
                        action(share.remove_url, 'DELETE', {}, this);
                    }
                });
                remove.classList.add('manage-share-remove');
                fields.append(remove);
                row.append(fields);
                rows.append(row);
            });
        } catch(error) { if (sequence === loadSequence && url === currentUrl) message.textContent=error.message; }
    }
    document.querySelectorAll('.cloud-manage-share-trigger').forEach(function(trigger){
        trigger.addEventListener('click',function(){
            currentUrl = trigger.dataset.url;
            currentShareAction = trigger.dataset.shareAction || '';
            currentItemName = trigger.dataset.name || '';
            document.getElementById('manageShareTitle').textContent = currentItemName ? 'Manage access — ' + currentItemName : 'Manage access';
            addShares.disabled = !currentShareAction || !canAddShares;
            load();
        });
    });
    addShares.addEventListener('click', function () {
        if (!currentShareAction || !canAddShares || !window.jQuery) return;
        var actionUrl = currentShareAction;
        var itemName = currentItemName;
        var dialog = window.jQuery(manageModal);
        dialog.one('hidden.bs.modal', function () {
            window.encoreStoragePrepareShare(actionUrl, itemName);
            window.jQuery(modal).modal('show');
        });
        dialog.modal('hide');
    });
    if (window.jQuery) window.jQuery(manageModal).on('hidden.bs.modal', function () {
        ++loadSequence;
        currentUrl = currentShareAction = currentItemName = '';
        addShares.disabled = true;
        rows.textContent = message.textContent = '';
    });
});
</script>
