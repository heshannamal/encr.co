@extends('layouts.app', ['activePage' => 'Marketing Templates', 'titlePage' => __('Email Templates')])

@section('order-header')
    <span>Email Templates</span>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<style>
    .template-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 10px;background:#fff;border:1px solid #eceff2;margin-bottom:10px}
    .template-toolbar-left,.template-toolbar-right{display:flex;align-items:center;gap:9px;flex-wrap:wrap}
    .template-search{width:360px;max-width:100%;position:relative}
    .template-search i{position:absolute;left:10px;top:9px;color:#9ca6b2;font-size:11px}
    .template-search input{padding-left:29px}
    .template-list-panel{background:#fff;border:1px solid #eceff2}
    .template-preview-thumb{width:52px;height:68px;background:#f4f6f8;border:1px solid #e6e9ed;overflow:hidden;display:flex;align-items:center;justify-content:center}
    .template-preview-thumb img{width:100%;height:100%;object-fit:cover;object-position:top center}
    .template-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;white-space:nowrap}
    .template-text-action{display:inline-flex;align-items:center;gap:4px;border:0;background:transparent;padding:4px 3px;font-size:10px;font-weight:700;color:#4b5563;text-decoration:none!important;cursor:pointer}
    .template-text-action:hover{color:#111827}.template-text-action.danger{color:#e31b23}.template-copy-success{color:#0ca765!important}
    .template-selected-bar{display:none;align-items:center;gap:7px;flex-wrap:wrap;padding:9px 12px;background:#f8fbfa;border:1px solid #e5ebe9;margin-bottom:10px}
    .template-selected-bar.show{display:flex}
    .template-selected-pill{display:inline-flex;align-items:center;gap:5px;padding:6px 10px;border-radius:16px;background:#edf9f4;color:#13795b;font-size:10px;font-weight:700}
    .template-pagination-row{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;padding:10px 14px;border-top:1px solid #edf0f3;color:#929aa5;font-size:9px;background:#fff}
    .template-pagination{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
    .template-pagination a,.template-pagination span{min-width:28px;height:28px;padding:0 8px;display:inline-flex;align-items:center;justify-content:center;border:1px solid transparent;color:#8c95a1;text-decoration:none!important;font-size:10px;background:#fff}
    .template-pagination a:hover{border-color:#d9dde2;color:#111}.template-pagination .active{border-color:#cfd4da;color:#111;background:#f7f7f7}.template-pagination .disabled{color:#c8ccd1}.template-pagination .dots{border:0;min-width:18px;padding:0}
    .template-import-state{display:none;padding:10px 12px;background:#f8fbfa;border:1px solid #dcefe8;font-size:10px;margin-top:10px}
    .template-import-state.show{display:block}
    @media(max-width:767px){.template-search{width:100%}.template-toolbar-left,.template-toolbar-right{width:100%}.template-toolbar-right{justify-content:stretch}.template-toolbar-right .template-search{flex:1}}
</style>

<div class="mc-page mc-page-wide">

    @if($error)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">{{ $error }}</div>
    @endif

    <form method="GET" action="{{ route('marketing.templates.index') }}" class="template-toolbar">
        <div class="template-toolbar-left">
            <select name="audience_id" class="form-control mc-control" style="width:180px;" onchange="this.form.submit()">
                <option value="">Audience | Auto</option>
                @foreach($audiences as $audience)
                    <option value="{{ $audience['id'] }}" {{ $selectedAudienceId == $audience['id'] ? 'selected' : '' }}>{{ $audience['name'] }}</option>
                @endforeach
            </select>

            <select name="folder_id" class="form-control mc-control" style="width:160px;" onchange="this.form.submit()">
                <option value="">Folder | All</option>
                @foreach($folders as $folder)
                    <option value="{{ $folder['id'] }}" {{ request('folder_id') == $folder['id'] ? 'selected' : '' }}>{{ $folder['name'] }}</option>
                @endforeach
            </select>

            <span style="font-size:9px;color:#777;">Show row per page</span>
            <select name="per_page" class="form-control mc-control" style="width:58px;" onchange="this.form.submit()">
                @foreach([10,25,50,100] as $size)
                    <option value="{{ $size }}" {{ (int)$perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                @endforeach
            </select>
        </div>

        <div class="template-toolbar-right">
            <div class="template-search">
                <i class="fa fa-search"></i>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control mc-control" placeholder="Search by folder name or template name ...">
            </div>

            <button class="btn mc-btn mc-btn-light" type="submit">Search</button>

            @if(request('search') || request('folder_id'))
                <a href="{{ route('marketing.templates.index', ['audience_id'=>$selectedAudienceId,'per_page'=>$perPage]) }}" class="btn mc-btn mc-btn-light">Reset</a>
            @endif

            <button type="button" class="btn mc-btn mc-btn-primary" data-toggle="modal" data-target="#createSharedTemplateModal">
                <i class="fa fa-plus"></i> Create Template
            </button>
        </div>
    </form>

    @if($selectedAudience)
        <div class="mc-panel mb-2">
            <div class="mc-panel-body" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div>
                    <strong style="font-size:11px;">Audience Context: {{ $selectedAudience['name'] ?? $selectedAudienceId }}</strong>
                    <div class="mc-help mt-1">Templates are account-wide; this audience controls the merge-tag context and is used when copying templates.</div>
                </div>
                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                    @forelse($audienceMergeFields as $mergeField)
                        <span class="mc-tag">*|{{ $mergeField['tag'] ?? '' }}|*</span>
                    @empty
                        <span class="mc-help">No custom merge fields.</span>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <div class="template-selected-bar" id="templateSelectedBar">
        <span class="template-selected-pill"><i class="fa fa-check-circle"></i> <span id="templateSelectedCount">0</span> Selected</span>
        <button type="button" class="btn mc-btn mc-btn-light" data-toggle="modal" data-target="#moveTemplatesModal"><i class="fa fa-folder-open"></i> Move</button>
        <button type="button" class="btn mc-btn mc-btn-light" data-toggle="modal" data-target="#copyTemplatesModal"><i class="fa fa-copy"></i> Copy</button>
        <button type="button" class="btn mc-btn mc-btn-light" id="clearTemplateSelection"><i class="fa fa-times"></i> Clear</button>
    </div>

    <div class="template-list-panel">
        <div class="table-responsive">
            <table class="table mc-table mb-0">
                <thead>
                <tr>
                    <th style="width:34px;text-align:center;"><input type="checkbox" class="mc-check" id="templateSelectAll"></th>
                    <th style="width:205px;">Preview</th>
                    <th>Name</th>
                    <th style="width:150px;">Format</th>
                    <th style="width:250px;">Last Edit</th>
                    <th class="text-right" style="width:285px;">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($templates as $template)
                    @php
                        $templateId = $template['id'] ?? null;
                        $mailchimpShareUrl = trim((string)($template['share_url'] ?? ''));
                        $format = $template['category'] ?? $template['content_type'] ?? $template['type'] ?? 'Marketing';
                        $editedBy = $template['edited_by'] ?? $template['created_by'] ?? null;
                    @endphp
                    <tr>
                        <td class="text-center"><input type="checkbox" class="mc-check template-row-check" value="{{ $templateId }}"></td>
                        <td>
                            <a href="{{ route('marketing.templates.view',$templateId) }}" target="_blank" title="Open template preview">
                                <div class="template-preview-thumb">
                                    @if(!empty($template['thumbnail']))
                                        <img src="{{ $template['thumbnail'] }}" alt="{{ $template['name'] ?? 'Template preview' }}">
                                    @else
                                        <i class="fa fa-envelope" style="font-size:22px;color:#b2bac5;"></i>
                                    @endif
                                </div>
                            </a>
                        </td>
                        <td><strong>{{ $template['name'] ?? 'Untitled Template' }}</strong></td>
                        <td>{{ ucfirst((string)$format) }}</td>
                        <td>
                            @if(!empty($template['date_edited']))
                                {{ \Carbon\Carbon::parse($template['date_edited'])->timezone(config('app.timezone'))->format('m/d/Y h:i A') }}
                                @if($editedBy)<span> · by {{ $editedBy }}</span>@endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="template-actions">
                                <a href="{{ route('marketing.templates.view',$templateId) }}" target="_blank" class="template-text-action"><i class="fa fa-external-link"></i> Preview</a>
                                @if($mailchimpShareUrl !== '')
                                    <button type="button" class="template-text-action copy-template-link-btn" data-copy-url="{{ $mailchimpShareUrl }}"><i class="fa fa-link"></i><span>Copy Link</span></button>
                                @else
                                    <span class="template-text-action" style="opacity:.45;cursor:not-allowed;" title="Mailchimp did not return a share URL."><i class="fa fa-link"></i> No Share Link</span>
                                @endif
                                <button type="button" class="template-text-action danger template-delete-btn" data-toggle="modal" data-target="#deleteTemplateModal" data-id="{{ $templateId }}" data-name="{{ $template['name'] ?? 'Template' }}"><i class="fa fa-trash"></i> Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="mc-empty">No templates found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @php
            $templateCurrent=$templates->currentPage();$templateLast=$templates->lastPage();$templatePages=[];
            if($templateLast<=7){$templatePages=range(1,$templateLast);}else{$templatePages[] = 1;$startPage=max(2,$templateCurrent-2);$endPage=min($templateLast-1,$templateCurrent+2);if($startPage>2)$templatePages[]='...';for($page=$startPage;$page<=$endPage;$page++)$templatePages[]=$page;if($endPage<$templateLast-1)$templatePages[]='...';$templatePages[]=$templateLast;}
        @endphp

        <div class="template-pagination-row">
            <span>Showing {{ $templates->firstItem() ?: 0 }} - {{ $templates->lastItem() ?: 0 }} of {{ number_format($templates->total()) }} results</span>
            @if($templateLast>1)
                <nav class="template-pagination" aria-label="Template pagination">
                    @if($templates->onFirstPage())<span class="disabled">&#8249;</span>@else<a href="{{ $templates->previousPageUrl() }}" rel="prev">&#8249;</a>@endif
                    @foreach($templatePages as $pageNumber)
                        @if($pageNumber==='...')<span class="dots">...</span>@elseif($pageNumber==$templateCurrent)<span class="active">{{ $pageNumber }}</span>@else<a href="{{ $templates->url($pageNumber) }}">{{ $pageNumber }}</a>@endif
                    @endforeach
                    @if($templates->hasMorePages())<a href="{{ $templates->nextPageUrl() }}" rel="next">&#8250;</a>@else<span class="disabled">&#8250;</span>@endif
                </nav>
            @endif
        </div>
    </div>
</div>

{{-- Create template from Mailchimp Share by URL --}}
<div class="modal fade mc-modal" id="createSharedTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('marketing.templates.import-link') }}" class="modal-content" id="createSharedTemplateForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create Template</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="mc-label">Template Name *</label>
                    <input type="text" name="name" id="sharedTemplateName" class="form-control mc-control" maxlength="150" required>
                </div>
                <div class="form-group mb-0">
                    <label class="mc-label">Shared URL *</label>
                    <input type="url" name="template_url" id="sharedTemplateUrl" class="form-control mc-control" placeholder="Paste Mailchimp Share by URL link" required>
                    <div class="mc-help mt-1">Encore opens Mailchimp's share flow in a new tab. After you accept it there, return to this tab; Encore will detect the imported template and rename it to the name above.</div>
                </div>
                <div class="template-import-state" id="sharedTemplateImportState">
                    <strong id="sharedTemplateImportTitle">Waiting for Mailchimp...</strong>
                    <div class="mc-help mt-1" id="sharedTemplateImportText">Complete the Mailchimp share/import flow in the new tab, then return here.</div>
                    <button type="button" class="btn mc-btn mc-btn-light mt-2" id="checkImportedTemplateBtn"><i class="fa fa-refresh"></i> Check Imported Template</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn mc-btn mc-btn-primary" id="createSharedTemplateBtn">Create</button>
            </div>
        </form>
    </div>
</div>

{{-- Move selected templates --}}
<div class="modal fade mc-modal" id="moveTemplatesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="{{ route('marketing.templates.bulk-move') }}" class="modal-content" id="moveTemplatesForm">
            @csrf
            <div id="moveTemplateInputs"></div>
            <div class="modal-header"><h5 class="modal-title">Move Templates</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <label class="mc-label">Destination Folder</label>
                <select name="folder_id" class="form-control mc-control">
                    <option value="">Unfiled</option>
                    @foreach($folders as $folder)<option value="{{ $folder['id'] }}">{{ $folder['name'] }}</option>@endforeach
                </select>
            </div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary">Move</button></div>
        </form>
    </div>
</div>

{{-- Copy selected templates --}}
<div class="modal fade mc-modal" id="copyTemplatesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="{{ route('marketing.templates.bulk-copy') }}" class="modal-content" id="copyTemplatesForm">
            @csrf
            <input type="hidden" name="audience_id" value="{{ $selectedAudienceId }}">
            <div id="copyTemplateInputs"></div>
            <div class="modal-header"><h5 class="modal-title">Copy Templates</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <label class="mc-label">Destination Folder</label>
                <select name="folder_id" class="form-control mc-control">
                    <option value="">Unfiled</option>
                    @foreach($folders as $folder)<option value="{{ $folder['id'] }}">{{ $folder['name'] }}</option>@endforeach
                </select>
                <div class="mc-help mt-2">Copy creates a new Classic HTML template from Mailchimp's rendered campaign HTML. Some drag-and-drop editing structure may not be identical to the source.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary">Copy</button></div>
        </form>
    </div>
</div>

{{-- Delete template --}}
<div class="modal fade mc-modal" id="deleteTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="POST" id="deleteTemplateForm" class="modal-content">
            @csrf @method('DELETE')
            <input type="hidden" name="template_name" id="deleteTemplateName">
            <div class="modal-header"><h5 class="modal-title">Delete Template</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="mc-help mb-2">Type the exact template name:</div>
                <strong id="deleteTemplateLabel"></strong>
                <input name="confirm_text" class="form-control mc-control mt-2" required>
            </div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-danger">Delete Template</button></div>
        </form>
    </div>
</div>

<script>
(function(){
    var prepareUrl=@json(route('marketing.templates.import-link'));
    var finalizeUrl=@json(route('marketing.templates.import-link.finalize'));
    var csrf=@json(csrf_token());
    var shareWindow=null;
    var importPending=false;

    function selectedTemplateIds(){return $('.template-row-check:checked').map(function(){return $(this).val();}).get();}
    function refreshTemplateSelection(){
        var ids=selectedTemplateIds(), total=$('.template-row-check').length;
        $('#templateSelectedCount').text(ids.length);
        $('#templateSelectedBar').toggleClass('show',ids.length>0);
        $('#templateSelectAll').prop('checked',total>0&&ids.length===total).prop('indeterminate',ids.length>0&&ids.length<total);
    }
    $(document).on('change','.template-row-check',refreshTemplateSelection);
    $('#templateSelectAll').on('change',function(){$('.template-row-check').prop('checked',$(this).is(':checked'));refreshTemplateSelection();});
    $('#clearTemplateSelection').on('click',function(){$('.template-row-check,#templateSelectAll').prop('checked',false);refreshTemplateSelection();});

    function fillSelected(container){
        var html='';selectedTemplateIds().forEach(function(id){html+='<input type="hidden" name="template_ids[]" value="'+$('<div>').text(id).html()+'">';});$(container).html(html);
    }
    $('#moveTemplatesModal').on('show.bs.modal',function(e){if(!selectedTemplateIds().length){e.preventDefault();return;}fillSelected('#moveTemplateInputs');});
    $('#copyTemplatesModal').on('show.bs.modal',function(e){if(!selectedTemplateIds().length){e.preventDefault();return;}fillSelected('#copyTemplateInputs');});

    $(document).on('click','.template-delete-btn',function(){var id=$(this).data('id'),name=$(this).data('name');$('#deleteTemplateName').val(name);$('#deleteTemplateLabel').text(name);$('#deleteTemplateForm').attr('action',@json(url('/marketing/templates'))+'/'+id);});

    $(document).on('click','.copy-template-link-btn',function(){
        var $button=$(this),url=String($button.data('copy-url')||'');if(!url)return;
        function done(){var $text=$button.find('span'),orig=$text.text();$button.addClass('template-copy-success');$text.text('Copied');setTimeout(function(){$button.removeClass('template-copy-success');$text.text(orig);},1200);}
        if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(url).then(done).catch(function(){fallbackCopy(url,done);});}else{fallbackCopy(url,done);}
    });
    function fallbackCopy(url,cb){var $t=$('<textarea>').val(url).css({position:'fixed',opacity:0,pointerEvents:'none'}).appendTo('body');$t[0].select();try{document.execCommand('copy');if(cb)cb();}finally{$t.remove();}}

    $('#createSharedTemplateForm').on('submit',function(e){
        e.preventDefault();
        var name=$('#sharedTemplateName').val().trim(),shareUrl=$('#sharedTemplateUrl').val().trim();
        if(!name||!shareUrl)return;

        shareWindow=window.open('about:blank','mailchimpSharedTemplateImport');
        $('#createSharedTemplateBtn').prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Preparing...');

        $.ajax({url:prepareUrl,method:'POST',data:{_token:csrf,name:name,template_url:shareUrl},headers:{Accept:'application/json'}})
            .done(function(res){
                if(!res.success)throw new Error(res.message||'Could not prepare import.');
                importPending=true;
                $('#sharedTemplateImportState').addClass('show');
                $('#sharedTemplateImportTitle').text('Complete the import in Mailchimp');
                $('#sharedTemplateImportText').text('Accept the shared template in the Mailchimp tab, then return here. Encore will rename the imported template automatically.');
                $('#createSharedTemplateBtn').html('<i class="fa fa-check"></i> Waiting for Mailchimp');
                if(shareWindow){shareWindow.location=res.share_url;}else{window.open(res.share_url,'_blank');}
            })
            .fail(function(xhr){if(shareWindow)shareWindow.close();alert((xhr.responseJSON&&xhr.responseJSON.message)||'Could not prepare template import.');$('#createSharedTemplateBtn').prop('disabled',false).text('Create');});
    });

    function finalizeSharedImport(){
        if(!importPending)return;
        $('#checkImportedTemplateBtn').prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Checking...');
        $.ajax({url:finalizeUrl,method:'POST',data:{_token:csrf},headers:{Accept:'application/json'}})
            .done(function(res){
                if(res.success){importPending=false;$('#sharedTemplateImportTitle').text('Template imported');$('#sharedTemplateImportText').text(res.message||'Template imported.');$('#checkImportedTemplateBtn').hide();setTimeout(function(){window.location.reload();},700);}
                else if(res.pending){$('#sharedTemplateImportTitle').text('Still waiting for Mailchimp');$('#sharedTemplateImportText').text(res.message||'Finish the Mailchimp import, then check again.');}
            })
            .fail(function(xhr){var r=xhr.responseJSON||{};if(r.pending){$('#sharedTemplateImportTitle').text('Still waiting for Mailchimp');$('#sharedTemplateImportText').text(r.message||'Finish the Mailchimp import, then check again.');}else{alert(r.message||'Could not finalize import.');}})
            .always(function(){$('#checkImportedTemplateBtn').prop('disabled',false).html('<i class="fa fa-refresh"></i> Check Imported Template');});
    }
    $('#checkImportedTemplateBtn').on('click',finalizeSharedImport);
    $(window).on('focus',function(){if(importPending)setTimeout(finalizeSharedImport,900);});
    $('#createSharedTemplateModal').on('hidden.bs.modal',function(){if(!importPending){this.querySelector('form').reset();$('#sharedTemplateImportState').removeClass('show');$('#checkImportedTemplateBtn').show();$('#createSharedTemplateBtn').prop('disabled',false).text('Create');}});

    refreshTemplateSelection();
})();
</script>
@endsection
