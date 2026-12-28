@extends('layouts.app', ['activePage' => 'Marketing System Contacts', 'titlePage' => __('System Contacts')])

@section('order-header')
    <span>System Contacts</span>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

@php
    $currentPage = $contacts->currentPage();
    $lastPage = $contacts->lastPage();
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

    @if($error)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">{{ $error }}</div>
    @endif

    <form method="GET" action="{{ route('marketing.system-contacts.index') }}" class="mc-toolbar">
        <div class="mc-toolbar-left">
            <select name="sync_status" class="form-control mc-control" style="width:150px;">
                <option value="">Mailchimp Status | All</option>
                <option value="synced" {{ request('sync_status') === 'synced' ? 'selected' : '' }}>Synced</option>
                <option value="unsynced" {{ request('sync_status') === 'unsynced' ? 'selected' : '' }}>Not Synced</option>
                <option value="subscribed" {{ request('sync_status') === 'subscribed' ? 'selected' : '' }}>Subscribed</option>
                <option value="unsubscribed" {{ request('sync_status') === 'unsubscribed' ? 'selected' : '' }}>Unsubscribed</option>
            </select>

            @if(in_array('sport', $columns, true))
                <select name="sport" class="form-control mc-control" style="width:130px;">
                    <option value="">Sport | All</option>
                    @foreach($sports as $sport)
                        @php $sportName = $sport->name ?? $sport->sport_name ?? $sport->title ?? null; @endphp
                        @if($sportName)<option value="{{ $sportName }}" {{ request('sport') === $sportName ? 'selected' : '' }}>{{ $sportName }}</option>@endif
                    @endforeach
                </select>
            @endif

            <select name="per_page" class="form-control mc-control" style="width:105px;">
                @foreach([10,25,50,100] as $size)<option value="{{ $size }}" {{ (int)$perPage === $size ? 'selected' : '' }}>{{ $size }} / page</option>@endforeach
            </select>

            <button class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-filter" style="color:var(--mc-teal);"></i> Filter</button>
            <a href="{{ route('marketing.system-contacts.index') }}" class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-undo"></i> Reset</a>
        </div>

        <div class="mc-toolbar-right">
            <div class="mc-search" style="min-width:380px;">
                <i class="fa fa-search"></i>
                <input name="search" value="{{ request('search') }}" class="form-control mc-control" placeholder="Search system contacts ...">
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('marketing.system-contacts.sync-selected') }}" id="systemContactSyncForm">
        @csrf
        <div class="mc-panel">
            <div class="mc-panel-head" style="align-items:flex-end;gap:12px;flex-wrap:wrap;">
                <div>
                    <div class="mc-panel-title">System Contact List</div>
                    <div class="mc-panel-sub">Contacts loaded from your project Contact model. Select contacts, then click Sync Selected.</div>
                </div>

                <div class="mc-actions">
                    <div class="mc-selected" id="systemSelectedBar">
                        <span class="mc-selected-pill">
                            <i class="fa fa-check-circle"></i>
                            <span id="systemSelectedCount">0</span> Selected
                        </span>

                        <button type="button"
                                class="btn mc-btn mc-btn-light"
                                id="clearSystemSelection">
                            Clear
                        </button>
                    </div>

                    <button type="button"
                            class="btn mc-btn mc-btn-primary"
                            id="syncSystemSelected"
                            data-toggle="modal"
                            data-target="#systemContactSyncModal"
                            disabled>
                        <i class="fa fa-refresh"></i> Sync Selected
                    </button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table mc-table">
                    <thead>
                    <tr>
                        <th style="width:35px;text-align:center;"><input type="checkbox" class="mc-check" id="systemSelectAll"></th>
                        <th>#ID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Sport</th>
                        <th>State</th>
                        <th>Mailchimp</th>
                        <th>Last Sync</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($contacts as $contact)
                        @php
                            $name = trim(($contact->first_name ?? '').' '.($contact->last_name ?? ''));
                            $phone = $contact->phone_no ?? $contact->phone ?? '-';
                            $state = $contact->state ?? $contact->shipping_state ?? '-';
                            $sport = $contact->sport ?? '-';
                            $syncedAt = $contact->mailchimp_synced_at ?? null;
                            $syncStatus = $contact->mailchimp_status ?? null;
                            $syncError = $contact->mailchimp_sync_error ?? null;
                        @endphp
                        <tr>
                            <td class="text-center"><input type="checkbox" name="contact_ids[]" value="{{ $contact->getKey() }}" class="mc-check system-contact-check" {{ empty($contact->email) ? 'disabled' : '' }}></td>
                            <td>{{ $contact->getKey() }}</td>
                            <td><strong>{{ $contact->email ?: '-' }}</strong></td>
                            <td>{{ $name ?: '-' }}</td>
                            <td>{{ $phone ?: '-' }}</td>
                            <td>{{ $sport ?: '-' }}</td>
                            <td>{{ $state ?: '-' }}</td>
                            <td>
                                @if($syncedAt)
                                    <span class="mc-badge {{ $syncStatus ?: 'success' }}">{{ ucfirst($syncStatus ?: 'Synced') }}</span>
                                @elseif($syncError)
                                    <span class="mc-badge danger" title="{{ $syncError }}">Error</span>
                                @else
                                    <span class="mc-badge neutral">Not Synced</span>
                                @endif
                            </td>
                            <td>{{ $syncedAt ? \Carbon\Carbon::parse($syncedAt)->format('m/d/Y') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="mc-empty">No system contacts found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mc-pagination-row">
                <span>Showing {{ $contacts->firstItem() ?: 0 }} to {{ $contacts->lastItem() ?: 0 }} of {{ number_format($contacts->total()) }} results</span>
                @if($lastPage > 1)
                    <div class="mc-compact-pagination">
                        @if($contacts->onFirstPage())<span class="disabled">&#8249;</span>@else<a href="{{ $contacts->previousPageUrl() }}">&#8249;</a>@endif
                        @foreach($pageNumbers as $pageNumber)
                            @if($pageNumber === '...')<span class="dots">...</span>
                            @elseif($pageNumber == $currentPage)<span class="active">{{ $pageNumber }}</span>
                            @else<a href="{{ $contacts->url($pageNumber) }}">{{ $pageNumber }}</a>@endif
                        @endforeach
                        @if($contacts->hasMorePages())<a href="{{ $contacts->nextPageUrl() }}">&#8250;</a>@else<span class="disabled">&#8250;</span>@endif
                    </div>
                @endif
            </div>
        </div>
    </form>
</div>

{{-- Mailchimp destination modal --}}
<div class="modal fade mc-modal" id="systemContactSyncModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST"
              action="{{ route('marketing.system-contacts.sync-selected') }}"
              class="modal-content"
              id="systemContactSyncModalForm">
            @csrf

            <div id="systemContactSyncSelectedInputs"></div>

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Sync System Contacts to Mailchimp</h5>
                    <div class="mc-help">
                        <span id="systemModalSelectedCount">0</span> selected contact(s)
                    </div>
                </div>

                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="alert alert-light"
                     style="font-size:10px;border:1px solid #e8ecef;">
                    System Contacts are synced with
                    <strong>Platform = Encore Customers</strong>.
                </div>

                <div class="form-group">
                    <label class="mc-label">Audience *</label>
                    <select name="audience_id"
                            id="systemSyncAudience"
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
                            id="systemSyncSegment"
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
                        id="confirmSystemContactSync">
                    <i class="fa fa-refresh"></i> Sync to Mailchimp
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    var segmentOptionsBase=@json(url('/marketing/audiences'));
    function refresh(){
        var $enabled=$('.system-contact-check:not(:disabled)'), $checked=$enabled.filter(':checked'), count=$checked.length;
        $('#systemSelectedCount').text(count); $('#systemSelectedBar').toggleClass('show',count>0); $('#syncSystemSelected').prop('disabled',count===0);
        $('#systemSelectAll').prop('checked',$enabled.length>0&&count===$enabled.length).prop('indeterminate',count>0&&count<$enabled.length);
    }
    $(document).on('change','.system-contact-check',refresh);
    $('#systemSelectAll').on('change',function(){$('.system-contact-check:not(:disabled)').prop('checked',$(this).is(':checked'));refresh();});
    $('#clearSystemSelection').on('click',function(){$('.system-contact-check,#systemSelectAll').prop('checked',false);refresh();});
    $('#systemContactSyncModal').on('show.bs.modal',function(e){
        var ids=$('.system-contact-check:checked').map(function(){ return $(this).val(); }).get();

        if(!ids.length){
            e.preventDefault();
            return;
        }

        var html='';
        ids.forEach(function(id){
            html += '<input type="hidden" name="contact_ids[]" value="'+String(id).replace(/"/g,'&quot;')+'">';
        });

        $('#systemContactSyncSelectedInputs').html(html);
        $('#systemModalSelectedCount').text(ids.length);

        $('#systemSyncAudience').val('');
        $('#systemSyncSegment')
            .prop('disabled',true)
            .html('<option value="">Select an audience first</option>');
    });

    $('#systemSyncAudience').on('change',function(){
        var listId=$(this).val();
        var $segment=$('#systemSyncSegment');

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

    $('#systemContactSyncModalForm').on('submit',function(e){
        var count=$('#systemContactSyncSelectedInputs input[name="contact_ids[]"]').length;

        if(!count){
            e.preventDefault();
            alert('Select at least one system contact.');
            return;
        }

        if(!$('#systemSyncAudience').val()){
            e.preventDefault();
            alert('Select a Mailchimp audience.');
            return;
        }

        $('#confirmSystemContactSync')
            .prop('disabled',true)
            .html('<i class="fa fa-spinner fa-spin"></i> Syncing...');
    });
})();
</script>
@endsection
