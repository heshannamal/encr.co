@extends('layouts.app', ['activePage' => 'Marketing Campaigns', 'titlePage' => __('Campaigns')])

@section('order-header')
    <span>Campaigns</span>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page mc-page-wide">

    @if($error)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">{{ $error }}</div>
    @endif

    <form method="GET" action="{{ route('marketing.campaigns.index') }}" class="mc-toolbar">
        <div class="mc-toolbar-left">
            <select name="status" class="form-control mc-control" style="width:100px;">
                <option value="">Status | All</option>
                @foreach(['save','schedule','sending','sent','paused'] as $status)
                    <option value="{{ $status }}" {{ request('status')===$status ? 'selected' : '' }}>{{ $status==='save' ? 'Draft' : ucfirst($status) }}</option>
                @endforeach
            </select>
            <button class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-filter" style="color:var(--mc-teal);"></i> Filter</button>
            <a href="{{ route('marketing.campaigns.index') }}" class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-undo"></i> Reset</a>
        </div>

        <div class="mc-toolbar-right">
            <div class="mc-search" style="min-width:375px;">
                <i class="fa fa-search"></i>
                <input name="search" value="{{ request('search') }}" class="form-control mc-control" placeholder="Search by title, subject or audience ...">
            </div>
        </div>
    </form>

    <div class="mc-panel">
        <div class="mc-panel-head" style="border-bottom:0;">
            <form method="GET" action="{{ route('marketing.campaigns.index') }}" class="d-flex align-items-center" style="gap:8px;">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <span style="font-size:9px;color:#858585;">Show rows per page</span>
                <select name="per_page" class="form-control mc-control" style="width:58px;" onchange="this.form.submit()">
                    @foreach([25,50,100] as $size)
                        <option value="{{ $size }}" {{ (int)$perPage===$size ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </form>

            <button type="button" class="btn mc-btn mc-btn-primary" data-toggle="modal" data-target="#createCampaignModal">
                <i class="fa fa-plus"></i> Create Campaign
            </button>
        </div>

        <div class="table-responsive">
            <table class="table mc-table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Campaign</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Audience</th>
                    <th class="text-right">Sent Emails</th>
                    <th>Last Time</th>
                </tr>
                </thead>
                <tbody>
                @forelse($campaigns as $campaign)
                    @php
                        $status=$campaign['status'] ?? 'save';
                        $statusLabel=$status==='save'?'Draft':($status==='schedule'?'Scheduled':ucfirst($status));
                    @endphp
                    <tr>
                        <td>{{ $campaign['id'] ?? '-' }}</td>
                        <td><a class="mc-link" target="_blank" href="{{ route('marketing.campaigns.edit',$campaign['id']) }}">{{ data_get($campaign,'settings.title','Untitled') }}</a></td>
                        <td>{{ data_get($campaign,'settings.subject_line','-') }}</td>
                        <td>{{ ucfirst($campaign['type'] ?? '-') }}</td>
                        <td><span class="mc-badge {{ $status }}" style="font-size:10px;padding:5px 9px;">{{ $statusLabel }}</span></td>
                        <td>{{ data_get($campaign,'recipients.list_name','-') }}</td>
                        <td class="text-right">{{ number_format($campaign['emails_sent'] ?? 0) }}</td>
                        <td>{{ !empty($campaign['send_time']) ? \Carbon\Carbon::parse($campaign['send_time'])->timezone(config('app.timezone'))->format('m/d/Y · h:i A') : (!empty($campaign['create_time']) ? \Carbon\Carbon::parse($campaign['create_time'])->timezone(config('app.timezone'))->format('m/d/Y · h:i A') : '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="mc-empty">No campaigns found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @php
            $campaigns->appends(request()->except('page'));
            $currentPage=$campaigns->currentPage();$lastPage=$campaigns->lastPage();$pageNumbers=[];
            if($lastPage<=7){$pageNumbers=range(1,$lastPage);}else{$pageNumbers[] = 1;$startPage=max(2,$currentPage-2);$endPage=min($lastPage-1,$currentPage+2);if($startPage>2)$pageNumbers[]='...';for($page=$startPage;$page<=$endPage;$page++)$pageNumbers[]=$page;if($endPage<$lastPage-1)$pageNumbers[]='...';$pageNumbers[]=$lastPage;}
        @endphp
        <style>
            .campaign-pagination-row{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;padding:11px 14px;border-top:1px solid #edf0f3;color:#8c95a1;font-size:10px;background:#fff}
            .campaign-pagination{display:flex;align-items:center;justify-content:flex-end;gap:5px;flex-wrap:wrap}
            .campaign-page-link,.campaign-page-current,.campaign-page-disabled{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;border:1px solid #e1e5ea;background:#fff;color:#667085;text-decoration:none!important;font-size:10px;line-height:1;border-radius:2px;box-shadow:none!important}
            .campaign-page-link:hover{border-color:#43cfb7;color:#222;background:#f7fffd}.campaign-page-current{border-color:#43cfb7;background:#43cfb7;color:#fff;font-weight:700}.campaign-page-disabled{color:#c2c7cd;cursor:not-allowed;background:#fafafa}.campaign-page-dots{display:inline-flex;align-items:center;justify-content:center;min-width:24px;height:30px;color:#98a0aa;font-size:11px}
        </style>
        <div class="campaign-pagination-row">
            <span>Showing {{ $campaigns->firstItem() ?: 0 }} to {{ $campaigns->lastItem() ?: 0 }} of {{ number_format($campaigns->total()) }} results</span>
            @if($lastPage>1)
                <nav class="campaign-pagination" aria-label="Campaign pagination">
                    @if($campaigns->onFirstPage())<span class="campaign-page-disabled">&#8249;</span>@else<a href="{{ $campaigns->previousPageUrl() }}" class="campaign-page-link" rel="prev">&#8249;</a>@endif
                    @foreach($pageNumbers as $pageNumber)
                        @if($pageNumber==='...')<span class="campaign-page-dots">...</span>@elseif($pageNumber==$currentPage)<span class="campaign-page-current">{{ $pageNumber }}</span>@else<a href="{{ $campaigns->url($pageNumber) }}" class="campaign-page-link">{{ $pageNumber }}</a>@endif
                    @endforeach
                    @if($campaigns->hasMorePages())<a href="{{ $campaigns->nextPageUrl() }}" class="campaign-page-link" rel="next">&#8250;</a>@else<span class="campaign-page-disabled">&#8250;</span>@endif
                </nav>
            @endif
        </div>
    </div>
</div>

{{-- Create draft campaign --}}
<div class="modal fade mc-modal" id="createCampaignModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('marketing.campaigns.store') }}" class="modal-content" id="createCampaignForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create Campaign</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="mc-field-grid-2">
                    <div><label class="mc-label">Campaign Name *</label><input name="title" value="{{ old('title') }}" class="form-control mc-control" required></div>
                    <div>
                        <label class="mc-label">Audience *</label>
                        <select name="audience_id" id="createCampaignAudience" class="form-control mc-control" required>
                            <option value="">Select Audience</option>
                            @foreach($audiences as $audience)<option value="{{ $audience['id'] }}" data-from-name="{{ data_get($audience,'campaign_defaults.from_name','') }}" data-from-email="{{ data_get($audience,'campaign_defaults.from_email','') }}" {{ old('audience_id',$defaultAudienceId)==$audience['id']?'selected':'' }}>{{ $audience['name'] }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mc-label">Segment</label>
                        <select name="segment_id" id="createCampaignSegment" class="form-control mc-control"><option value="">Entire Audience</option>@foreach($segments as $segment)<option value="{{ $segment['id'] }}">{{ $segment['name'] }}</option>@endforeach</select>
                    </div>
                    <div><label class="mc-label">Subject *</label><input name="subject_line" value="{{ old('subject_line') }}" class="form-control mc-control" required></div>
                    <div style="grid-column:1/-1;"><label class="mc-label">Preview Text</label><input name="preview_text" value="{{ old('preview_text') }}" class="form-control mc-control"></div>
                    <div><label class="mc-label">From Name *</label><input id="createCampaignFromName" name="from_name" value="{{ old('from_name',config('app.name')) }}" class="form-control mc-control" required></div>
                    <div><label class="mc-label">Reply To *</label><input id="createCampaignReplyTo" type="email" name="reply_to" value="{{ old('reply_to') }}" class="form-control mc-control" required></div>
                    <div style="grid-column:1/-1;">
                        <label class="mc-label">Email Template</label>
                        <select name="template_id" class="form-control mc-control"><option value="">No Template / Add Content Later</option>@foreach($templates as $template)<option value="{{ $template['id'] }}">{{ $template['name'] }}</option>@endforeach</select>
                        <div class="mc-help mt-1">The campaign is created as a Mailchimp draft, then opens the edit page where you can review content, send a test, and schedule it.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn mc-btn mc-btn-primary" id="createCampaignBtn"><i class="fa fa-plus"></i> Create Draft</button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    @if(request('create') || $errors->any())
        $(function(){$('#createCampaignModal').modal('show');});
    @endif

    var audienceSegmentBase=@json(url('/marketing/audiences'));
    function loadSegments(listId,$select){
        $select.html('<option value="">Entire Audience</option>');
        if(!listId)return;
        $.get(audienceSegmentBase+'/'+listId+'/segments/options').done(function(res){(res.segments||[]).forEach(function(segment){$('<option>',{value:segment.id,text:segment.name}).appendTo($select);});});
    }
    $('#createCampaignAudience').on('change',function(){
        loadSegments($(this).val(),$('#createCampaignSegment'));
        var $option=$(this).find('option:selected');
        var fromName=$option.data('from-name')||'';
        var fromEmail=$option.data('from-email')||'';
        if(fromName)$('#createCampaignFromName').val(fromName);
        if(fromEmail)$('#createCampaignReplyTo').val(fromEmail);
    });
    $(function(){
        var $option=$('#createCampaignAudience option:selected');
        if(!$('#createCampaignReplyTo').val() && $option.data('from-email')) $('#createCampaignReplyTo').val($option.data('from-email'));
    });
    $('#createCampaignForm').on('submit',function(){$('#createCampaignBtn').prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Creating...');});
})();
</script>
@endsection
