<div class="modal fade cloud-modal encore-storage-modal" id="shareItemModal" tabindex="-1" role="dialog" aria-labelledby="shareItemTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" method="POST" id="shareItemForm">
            @csrf
            <div class="modal-header"><h5 id="shareItemTitle" class="modal-title">Share item</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
            <div class="modal-body">
                <div class="cloud-field">
                    <label for="shareType">Share with</label>
                    <select name="share_type" id="shareType" required>
                        @if ($settings && $settings->allow_internal_sharing)<option value="internal">System users</option>@endif
                        @if ($settings && $settings->allow_external_sharing)<option value="email">Specific email addresses</option>@endif
                        @if ($settings && $settings->allow_public_links)<option value="public">Anyone with the link</option>@endif
                    </select>
                </div>
                <div id="internalShareFields" hidden>
                    <div class="cloud-field">
                        <label for="shareUserSearch">Search system users</label>
                        <input id="shareUserSearch" type="search" placeholder="Search name or email">
                    </div>
                    <div class="cloud-field">
                        <label for="shareUserIds">Select recipients (multiple allowed)</label>
                        <select id="shareUserIds" name="user_ids[]" multiple size="5" style="height:auto;min-height:110px">
                            @foreach ($shareUsers as $shareUser)<option value="{{ $shareUser->id }}">{{ $shareUser->name }} — {{ $shareUser->email }}</option>@endforeach
                        </select>
                        <small class="text-muted">Hold Ctrl or Command to select several users.</small>
                    </div>
                    <label><input type="checkbox" name="send_invitation" value="1" checked> Send email invitation</label>
                </div>
                <div id="emailShareFields" hidden>
                    <div class="cloud-field">
                        <label for="shareEmails">Recipient email addresses</label>
                        <textarea id="shareEmails" name="recipient_emails" rows="3" placeholder="customer@example.com, partner@example.com" style="width:100%;border:1px solid #dfe4ef;border-radius:8px;padding:10px"></textarea>
                        <small class="text-muted">Separate addresses with commas or new lines. Each recipient gets their own OTP-protected link.</small>
                    </div>
                </div>
                <div id="publicShareFields" hidden><p class="text-muted">Anyone with this link can access the item, subject to its password and expiry settings.</p></div>
                <div class="cloud-field">
                    <label for="sharePermission">Permission</label>
                    <select id="sharePermission" name="permission"><option value="view">Can view and download</option><option value="preview">Preview only</option></select>
                    <small class="text-muted">Preview-only blocks the download endpoint, but cannot prevent screenshots or saving displayed content.</small>
                </div>
                <div id="sharePasswordFields" class="cloud-field" hidden>
                    <label for="sharePassword">Link password</label>
                    <input id="sharePassword" type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" placeholder="Optional">
                    <small class="text-muted">Send the password separately to recipients.</small>
                </div>
                <div class="cloud-field">
                    <label for="shareExpiry">Expires after days (blank for no expiry, if allowed)</label>
                    <input id="shareExpiry" type="number" name="expires_days" min="1" max="{{ $settings->max_share_expiry_days ?? 3650 }}" value="{{ $settings->default_share_expiry_days ?? 30 }}">
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">Cancel</button><button class="cloud-primary" id="submitShare" type="submit">Share</button></div>
        </form>
    </div>
</div>

<div class="modal fade cloud-modal encore-storage-modal" id="manageShareModal" tabindex="-1" role="dialog" aria-labelledby="manageShareTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document" style="max-width:760px">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="manageShareTitle">Manage access</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button></div>
            <div class="modal-body">
                <div id="manageShareMessage" role="status" class="text-muted"></div>
                <div id="manageShareRows"></div>
            </div>
            <div class="modal-footer"><button type="button" class="cloud-secondary" data-dismiss="modal">Close</button></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var type = document.getElementById('shareType');
    var users = document.getElementById('shareUserIds');
    var emails = document.getElementById('shareEmails');
    var password = document.getElementById('sharePassword');
    var invitation = document.querySelector('#internalShareFields input[name="send_invitation"]');
    var requirePublicPassword = @json((bool) ($settings->require_public_share_password ?? false));
    var maxDays = @json((int) ($settings->max_share_expiry_days ?? 3650));
    function configure() {
        var mode = type.value;
        document.getElementById('internalShareFields').hidden = mode !== 'internal';
        document.getElementById('emailShareFields').hidden = mode !== 'email';
        document.getElementById('publicShareFields').hidden = mode !== 'public';
        document.getElementById('sharePasswordFields').hidden = mode === 'internal' || !mode;
        users.disabled = mode !== 'internal'; users.required = mode === 'internal';
        invitation.disabled = mode !== 'internal';
        emails.disabled = mode !== 'email'; emails.required = mode === 'email';
        password.disabled = mode === 'internal' || !mode; password.required = mode === 'public' && requirePublicPassword;
        document.getElementById('submitShare').disabled = !mode;
        document.getElementById('submitShare').textContent = mode === 'public' ? 'Create link' : 'Share';
    }
    type.addEventListener('change', configure);
    configure();
    document.getElementById('shareUserSearch').addEventListener('input', function () {
        var query = this.value.toLowerCase();
        Array.from(users.options).forEach(function (option) { option.hidden = !option.textContent.toLowerCase().includes(query); });
    });
    if (window.jQuery) window.jQuery('#shareItemModal').on('hidden.bs.modal', function () {
        document.getElementById('shareItemForm').reset(); configure();
        Array.from(users.options).forEach(function (option) { option.hidden = false; });
    });

    var rows = document.getElementById('manageShareRows');
    var message = document.getElementById('manageShareMessage');
    var currentUrl = '';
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
        if (control) control.disabled = true;
        message.textContent = 'Working…';
        try {
            var response = await fetch(url, {
                method: method, headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                credentials: 'same-origin', body: JSON.stringify(data || {})
            });
            if (!response.ok) throw new Error('Request failed. Check permissions or try again.');
            await load();
            message.textContent = 'Updated.';
        } catch (error) { message.textContent = error.message; }
        finally { if (control) control.disabled = false; }
    }
    async function load() {
        rows.textContent = ''; message.textContent = 'Loading access…';
        try {
            var response = await fetch(currentUrl, {headers:{'Accept':'application/json'},credentials:'same-origin',cache:'no-store'});
            if (!response.ok) throw new Error('Unable to load access.');
            var shares = await response.json();
            message.textContent = shares.length ? '' : 'No shares yet.';
            shares.forEach(function (share) {
                var row = node('div', null);
                row.style.cssText = 'border:1px solid #dfe4ef;border-radius:10px;padding:12px;margin:10px 0;overflow-wrap:anywhere';
                row.append(node('strong', share.recipient));
                var detail = [share.type, share.state, share.expires_at ? 'Expires '+share.expires_at : 'No expiry', share.downloads+' downloads'];
                if (share.last_access) detail.push('Last seen '+share.last_access);
                if (share.type === 'email') detail.push(share.verified_at ? 'Verified '+share.verified_at : 'Not verified');
                if (share.type !== 'public') detail.push(share.invitation_sent ? 'Invitation sent' : 'Invitation not sent');
                if (share.password_protected) detail.push('Password protected');
                row.append(node('p',detail.join(' · '),'text-muted small mb-2'));
                if (share.state !== 'Revoked') {
                    var fields = node('div',null);fields.style.cssText='display:flex;flex-wrap:wrap;gap:8px;align-items:center';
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
                    row.append(fields);
                }
                rows.append(row);
            });
        } catch(error) {message.textContent=error.message;}
    }
    document.querySelectorAll('.cloud-manage-share-trigger').forEach(function(trigger){
        trigger.addEventListener('click',function(){currentUrl=trigger.dataset.url;load();});
    });
});
</script>
