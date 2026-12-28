@extends('layouts.app', ['activePage' => 'subscribers', 'titlePage' => __('New Subscribers')])

@section('order-header')
    <span>New Subscribers</span>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

@php
    $currentPage = $subscribers->currentPage();
    $lastPage = $subscribers->lastPage();
    $pageNumbers = [];
    if ($lastPage <= 7) {
        $pageNumbers = $lastPage > 0 ? range(1, $lastPage) : [];
    } else {
        $pageNumbers[] = 1;
        $startPage = max(2, $currentPage - 2);
        $endPage = min($lastPage - 1, $currentPage + 2);
        if ($startPage > 2) $pageNumbers[] = '...';
        for ($p = $startPage; $p <= $endPage; $p++) $pageNumbers[] = $p;
        if ($endPage < $lastPage - 1) $pageNumbers[] = '...';
        $pageNumbers[] = $lastPage;
    }
@endphp

<div class="mc-page mc-page-wide">

    @if($mailchimpError)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">
            <strong>Mailchimp:</strong> {{ $mailchimpError }}
        </div>
    @endif

    <form method="GET" action="{{ route('subscribers') }}" class="mc-toolbar">
        <div class="mc-toolbar-left">
            <select name="sync_status" class="form-control mc-control" style="width:150px;">
                <option value="">Mailchimp Status | All</option>
                <option value="synced" {{ request('sync_status') === 'synced' ? 'selected' : '' }}>Synced</option>
                <option value="unsynced" {{ request('sync_status') === 'unsynced' ? 'selected' : '' }}>Not Synced</option>
                <option value="subscribed" {{ request('sync_status') === 'subscribed' ? 'selected' : '' }}>Subscribed</option>
                <option value="unsubscribed" {{ request('sync_status') === 'unsubscribed' ? 'selected' : '' }}>Unsubscribed</option>
                <option value="cleaned" {{ request('sync_status') === 'cleaned' ? 'selected' : '' }}>Cleaned</option>
            </select>

            <select name="sport" class="form-control mc-control" style="width:130px;">
                <option value="">Sport | All</option>
                @foreach($sports as $sport)
                    @php $sportName = $sport->name ?? $sport->sport_name ?? $sport->title ?? null; @endphp
                    @if($sportName)
                        <option value="{{ $sportName }}" {{ request('sport') === $sportName ? 'selected' : '' }}>{{ $sportName }}</option>
                    @endif
                @endforeach
            </select>

            <select name="per_page" class="form-control mc-control" style="width:105px;">
                @foreach([10,25,50,100] as $size)
                    <option value="{{ $size }}" {{ (int)$perPage === $size ? 'selected' : '' }}>{{ $size }} / page</option>
                @endforeach
            </select>

            <button class="btn mc-btn mc-btn-light" type="submit" style="border:0;">
                <i class="fa fa-filter" style="color:var(--mc-teal);"></i> Filter
            </button>
            <a href="{{ route('subscribers') }}" class="btn mc-btn mc-btn-light" style="border:0;">
                <i class="fa fa-undo"></i> Reset
            </a>
        </div>

        <div class="mc-toolbar-right">
            <div class="mc-search" style="min-width:380px;">
                <i class="fa fa-search"></i>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control mc-control"
                       placeholder="Search email, parent, player, platform, sport, state ...">
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('subscribers.sync-selected') }}" id="subscriberSyncForm">
        @csrf

        <div class="mc-panel">
            <div class="mc-panel-head" style="align-items:flex-end;gap:12px;flex-wrap:wrap;">
                <div>
                    <div class="mc-panel-title">New Subscriber List</div>
                    <div class="mc-panel-sub">Select the subscribers you want to send to Mailchimp, then click Sync Selected.</div>
                </div>

                <div class="mc-actions">
                    <div class="mc-selected" id="subscriberSelectedBar">
                        <span class="mc-selected-pill">
                            <i class="fa fa-check-circle"></i>
                            <span id="subscriberSelectedCount">0</span> Selected
                        </span>

                        <button type="button"
                                class="btn mc-btn mc-btn-light"
                                id="clearSubscriberSelection">
                            <i class="fa fa-times"></i> Clear
                        </button>
                    </div>

                    <button type="button"
                            class="btn mc-btn mc-btn-primary"
                            id="syncSelectedSubscribers"
                            data-toggle="modal"
                            data-target="#subscriberSyncModal"
                            disabled>
                        <i class="fa fa-refresh"></i> Sync Selected
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table mc-table">
                    <thead>
                    <tr>
                        <th style="width:35px;text-align:center;"><input type="checkbox" id="subscriberSelectAll" class="mc-check"></th>
                        <th>#ID</th>
                        <th>Email</th>
                        <th>Platform</th>
                        <th>Sport</th>
                        <th>State</th>
                        <th>Parent / Player</th>
                        <th>Note</th>
                        <th>Mailchimp</th>
                        <th>Last Sync</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($subscribers as $subscriber)
                        <tr>
                            <td class="text-center">
                                <input type="checkbox" name="subscriber_ids[]" value="{{ $subscriber->id }}"
                                       class="mc-check subscriber-row-check" {{ !$subscriber->email ? 'disabled' : '' }}>
                            </td>
                            <td>{{ $subscriber->id }}</td>
                            <td>
                                <a href="#" class="mc-link edit-subscriber-btn" data-toggle="modal" data-target="#editSubscriberModal" data-id="{{ $subscriber->id }}">
                                    {{ $subscriber->email ?: '-' }}
                                </a>
                            </td>
                            <td>{{ $subscriber->platform ?: '-' }}</td>
                            <td>{{ $subscriber->sport ?: '-' }}</td>
                            <td>{{ $subscriber->state ?? '-' }}</td>
                            <td>
                                {{ $subscriber->parent_name ?: '-' }}
                                @if($subscriber->player_name)<div class="mc-help">Player: {{ $subscriber->player_name }}</div>@endif
                            </td>
                            <td style="max-width:210px;">
                                <div title="{{ $subscriber->note }}" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:210px;">{{ $subscriber->note ?: '-' }}</div>
                            </td>
                            <td>
                                @if($subscriber->mailchimp_synced_at)
                                    <span class="mc-badge {{ $subscriber->mailchimp_status ?: 'success' }}"><i class="fa fa-check-circle"></i> {{ ucfirst($subscriber->mailchimp_status ?: 'Synced') }}</span>
                                @elseif($subscriber->mailchimp_sync_error)
                                    <span class="mc-badge danger" title="{{ $subscriber->mailchimp_sync_error }}"><i class="fa fa-exclamation-circle"></i> Error</span>
                                @else
                                    <span class="mc-badge neutral"><i class="fa fa-plus-circle"></i> Not Synced</span>
                                @endif
                            </td>
                            <td>{{ $subscriber->mailchimp_synced_at ? \Carbon\Carbon::parse($subscriber->mailchimp_synced_at)->format('m/d/Y') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="mc-empty">No new subscribers found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mc-pagination-row">
                <span>Showing {{ $subscribers->firstItem() ?: 0 }} to {{ $subscribers->lastItem() ?: 0 }} of {{ number_format($subscribers->total()) }} results</span>
                @if($lastPage > 1)
                    <div class="mc-compact-pagination">
                        @if($subscribers->onFirstPage())<span class="disabled">&#8249;</span>@else<a href="{{ $subscribers->previousPageUrl() }}">&#8249;</a>@endif
                        @foreach($pageNumbers as $pageNumber)
                            @if($pageNumber === '...')<span class="dots">...</span>
                            @elseif($pageNumber == $currentPage)<span class="active">{{ $pageNumber }}</span>
                            @else<a href="{{ $subscribers->url($pageNumber) }}">{{ $pageNumber }}</a>@endif
                        @endforeach
                        @if($subscribers->hasMorePages())<a href="{{ $subscribers->nextPageUrl() }}">&#8250;</a>@else<span class="disabled">&#8250;</span>@endif
                    </div>
                @endif
            </div>
        </div>
    </form>
</div>

{{-- Mailchimp destination modal --}}
<div class="modal fade mc-modal" id="subscriberSyncModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST"
              action="{{ route('subscribers.sync-selected') }}"
              class="modal-content"
              id="subscriberSyncModalForm">
            @csrf

            <div id="subscriberSyncSelectedInputs"></div>

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Sync Subscribers to Mailchimp</h5>
                    <div class="mc-help">
                        <span id="subscriberModalSelectedCount">0</span> selected subscriber(s)
                    </div>
                </div>

                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="mc-label">Audience *</label>
                    <select name="audience_id"
                            id="subscriberSyncAudience"
                            class="form-control mc-control"
                            required>
                        <option value="">Select Audience</option>

                        @foreach($audiences as $item)
                            <option value="{{ $item['id'] }}">
                                {{ $item['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label class="mc-label">Static Segment</label>
                    <select name="segment_id"
                            id="subscriberSyncSegment"
                            class="form-control mc-control"
                            disabled>
                        <option value="">Select an audience first</option>
                    </select>

                    <div class="mc-help mt-1">
                        Optional. Leave as “No Segment” to sync only to the selected audience.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button"
                        class="btn mc-btn mc-btn-light"
                        data-dismiss="modal">
                    Cancel
                </button>

                <button type="submit"
                        class="btn mc-btn mc-btn-primary"
                        id="confirmSubscriberSync">
                    <i class="fa fa-refresh"></i> Sync to Mailchimp
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade mc-modal" id="editSubscriberModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form method="POST" id="editSubscriberForm" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <div><h5 class="modal-title">Edit Subscriber</h5><div class="mc-help" id="editSubscriberMeta"></div></div>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="editSubscriberLoading" class="mc-empty"><i class="fa fa-spinner fa-spin"></i> Loading subscriber...</div>
                <div id="editSubscriberFields" style="display:none;">
                    <div class="mc-field-grid-3">
                        <div><label class="mc-label">Email *</label><input type="email" name="email" id="se_email" class="form-control mc-control" required></div>
                        <div><label class="mc-label">Platform</label><input name="platform" id="se_platform" class="form-control mc-control"></div>
                        <div>
                            <label class="mc-label">Sport</label>
                            <select name="sport" id="se_sport" class="form-control mc-control">
                                <option value="">Select Sport</option>
                                @foreach($sports as $sport)
                                    @php $sportName = $sport->name ?? $sport->sport_name ?? $sport->title ?? null; @endphp
                                    @if($sportName)<option value="{{ $sportName }}">{{ $sportName }}</option>@endif
                                @endforeach
                            </select>
                        </div>
                        <div><label class="mc-label">State</label><input name="state" id="se_state" class="form-control mc-control" maxlength="100"></div>
                        <div><label class="mc-label">Parent Name</label><input name="parent_name" id="se_parent_name" class="form-control mc-control"></div>
                        <div><label class="mc-label">Parent Cell</label><input name="parent_cell" id="se_parent_cell" class="form-control mc-control"></div>
                        <div><label class="mc-label">Player Name</label><input name="player_name" id="se_player_name" class="form-control mc-control"></div>
                        <div><label class="mc-label">Player Grade</label><input name="player_grade" id="se_player_grade" class="form-control mc-control"></div>
                        <div><label class="mc-label">Player Rec</label><input name="player_rec" id="se_player_rec" class="form-control mc-control"></div>
                        <div><label class="mc-label">Player Position</label><input name="player_position" id="se_player_position" class="form-control mc-control"></div>
                        <div><label class="mc-label">Player Years</label><input name="player_years" id="se_player_years" class="form-control mc-control"></div>
                        <div><label class="mc-label">High School</label><input name="player_high_school" id="se_player_high_school" class="form-control mc-control"></div>
                        <div><label class="mc-label">Youth Rec</label><input name="player_youth_rec" id="se_player_youth_rec" class="form-control mc-control"></div>
                        <div><label class="mc-label">Club</label><input name="player_club" id="se_player_club" class="form-control mc-control"></div>
                    </div>
                    <div class="mc-field-grid-2 mt-3">
                        <div><label class="mc-label">Note</label><input name="note" id="se_note" class="form-control mc-control"></div>
                        <div><label class="mc-label">Other Comments</label><textarea name="other_comments" id="se_other_comments" rows="4" class="form-control mc-control"></textarea></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn mc-btn mc-btn-primary" id="saveSubscriberBtn" disabled><i class="fa fa-save"></i> Save Subscriber</button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    var subscriberBase = @json(url('/subscribers'));
    var segmentOptionsBase = @json(url('/marketing/audiences'));

    function updateSelection(){
        var $enabled=$('.subscriber-row-check:not(:disabled)'), $checked=$enabled.filter(':checked'), count=$checked.length;
        $('#subscriberSelectedCount').text(count);
        $('#subscriberSelectedBar').toggleClass('show',count>0);
        $('#syncSelectedSubscribers').prop('disabled',count===0);
        $('#subscriberSelectAll').prop('checked',$enabled.length>0 && count===$enabled.length).prop('indeterminate',count>0 && count<$enabled.length);
    }

    $(document).on('change','.subscriber-row-check',updateSelection);
    $('#subscriberSelectAll').on('change',function(){$('.subscriber-row-check:not(:disabled)').prop('checked',$(this).is(':checked'));updateSelection();});
    $('#clearSubscriberSelection').on('click',function(){$('.subscriber-row-check,#subscriberSelectAll').prop('checked',false);updateSelection();});

    $('#subscriberSyncModal').on('show.bs.modal',function(e){
        var ids=$('.subscriber-row-check:checked').map(function(){ return $(this).val(); }).get();

        if(!ids.length){
            e.preventDefault();
            return;
        }

        var html='';
        ids.forEach(function(id){
            html += '<input type="hidden" name="subscriber_ids[]" value="'+String(id).replace(/"/g,'&quot;')+'">';
        });

        $('#subscriberSyncSelectedInputs').html(html);
        $('#subscriberModalSelectedCount').text(ids.length);

        $('#subscriberSyncAudience').val('');
        $('#subscriberSyncSegment')
            .prop('disabled',true)
            .html('<option value="">Select an audience first</option>');
    });

    $('#subscriberSyncAudience').on('change',function(){
        var listId=$(this).val();
        var $segment=$('#subscriberSyncSegment');

        if(!listId){
            $segment
                .prop('disabled',true)
                .html('<option value="">Select an audience first</option>');
            return;
        }

        $segment
            .prop('disabled',true)
            .html('<option value="">Loading segments...</option>');

        $.get(segmentOptionsBase+'/'+listId+'/segments/options')
            .done(function(res){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Segment</option>');

                (res.segments||[]).forEach(function(s){
                    $('<option>',{value:s.id,text:s.name}).appendTo($segment);
                });
            })
            .fail(function(){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Segment</option>');
            });
    });

    $('#subscriberSyncModalForm').on('submit',function(e){
        var count=$('#subscriberSyncSelectedInputs input[name="subscriber_ids[]"]').length;

        if(!count){
            e.preventDefault();
            alert('Select at least one subscriber.');
            return;
        }

        if(!$('#subscriberSyncAudience').val()){
            e.preventDefault();
            alert('Select a Mailchimp audience.');
            return;
        }

        $('#confirmSubscriberSync')
            .prop('disabled',true)
            .html('<i class="fa fa-spinner fa-spin"></i> Syncing...');
    });

    $(document).on('click','.edit-subscriber-btn',function(){
        var id=$(this).data('id');
        $('#editSubscriberLoading').show(); $('#editSubscriberFields').hide(); $('#saveSubscriberBtn').prop('disabled',true);
        $('#editSubscriberForm').attr('action',subscriberBase+'/'+id);

        $.get(subscriberBase+'/'+id+'/details').done(function(res){
            if(!res.success){ alert(res.message||'Unable to load subscriber.'); return; }
            var s=res.subscriber||{};
            $('#editSubscriberMeta').text('Subscriber #'+(s.id||id));
            $('#se_email').val(s.email||''); $('#se_platform').val(s.platform||'');
            var sportValue=s.sport||'';
            $('#se_sport').val($('#se_sport option[value="'+String(sportValue).replace(/"/g,'\\\"')+'"]').length?sportValue:'');
            $('#se_state').val(s.state||''); $('#se_parent_name').val(s.parent_name||''); $('#se_parent_cell').val(s.parent_cell||'');
            $('#se_player_name').val(s.player_name||''); $('#se_player_grade').val(s.player_grade||''); $('#se_player_rec').val(s.player_rec||'');
            $('#se_player_position').val(s.player_position||''); $('#se_player_years').val(s.player_years||''); $('#se_player_high_school').val(s.player_high_school||'');
            $('#se_player_youth_rec').val(s.player_youth_rec||''); $('#se_player_club').val(s.player_club||''); $('#se_other_comments').val(s.other_comments||''); $('#se_note').val(s.note||'');
            $('#editSubscriberLoading').hide(); $('#editSubscriberFields').show(); $('#saveSubscriberBtn').prop('disabled',false);
        }).fail(function(xhr){ alert((xhr.responseJSON&&xhr.responseJSON.message)||'Unable to load subscriber.'); });
    });
})();
</script>
@endsection
