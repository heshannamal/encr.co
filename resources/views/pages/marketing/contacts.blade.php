@extends('layouts.app', ['activePage' => 'Marketing Customers', 'titlePage' => __('Synced Contacts')])

@section('order-header')
    <span>Synced Contacts</span>

<script>
$(function () {
    var segmentOptionsBase = @json(url('/marketing/audiences'));

    function selectedSyncedContacts(){
        return $('.synced-contact-check:checked').map(function(){
            return $(this).val();
        }).get();
    }

    function refreshSyncedContactSelection(){
        var $checks = $('.synced-contact-check');
        var selected = selectedSyncedContacts();
        var count = selected.length;

        $('#syncedContactSelectedCount').text(count);
        $('#syncedContactSelectedBar').toggleClass('show', count > 0);
        $('#moveSelectedContactsBtn').prop('disabled', count === 0);

        $('#syncedContactSelectAll')
            .prop('checked', $checks.length > 0 && count === $checks.length)
            .prop('indeterminate', count > 0 && count < $checks.length);
    }

    $(document).on('change','.synced-contact-check',refreshSyncedContactSelection);

    $('#syncedContactSelectAll').on('change',function(){
        $('.synced-contact-check').prop('checked',$(this).is(':checked'));
        refreshSyncedContactSelection();
    });

    $('#clearSyncedContactSelection').on('click',function(){
        $('.synced-contact-check,#syncedContactSelectAll').prop('checked',false);
        refreshSyncedContactSelection();
    });

    $('#moveSelectedContactsModal').on('show.bs.modal',function(e){
        var hashes = selectedSyncedContacts();

        if(!hashes.length){
            e.preventDefault();
            return;
        }

        var html = '';
        hashes.forEach(function(hash){
            html += '<input type="hidden" name="contact_hashes[]" value="'+
                $('<div>').text(hash).html()+'">';
        });

        $('#moveSelectedContactInputs').html(html);
        $('#moveSelectedContactCount').text(hashes.length);

        var currentAudience = @json($selectedAudienceId);
        $('#bulkMoveAudience').val(currentAudience).trigger('change');
    });

    $('#bulkMoveAudience').on('change',function(){
        var listId = $(this).val();
        var $segment = $('#bulkMoveSegment');

        $segment
            .prop('disabled',true)
            .html('<option value="">Loading segments...</option>');

        if(!listId){
            $segment
                .prop('disabled',false)
                .html('<option value="">No Segment</option>');
            return;
        }

        $.get(segmentOptionsBase+'/'+listId+'/segments/options')
            .done(function(res){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Segment</option>');

                (res.segments || []).forEach(function(segment){
                    $('<option>',{
                        value: segment.id,
                        text: segment.name
                    }).appendTo($segment);
                });
            })
            .fail(function(){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Segment</option>');
            });
    });

    $('#moveSelectedContactsForm').on('submit',function(e){
        var count = $('#moveSelectedContactInputs input[name="contact_hashes[]"]').length;
        var sourceAudience = @json($selectedAudienceId);
        var destinationAudience = $('#bulkMoveAudience').val();
        var destinationSegment = $('#bulkMoveSegment').val();

        if(!count){
            e.preventDefault();
            alert('Select at least one contact.');
            return;
        }

        if(!destinationAudience){
            e.preventDefault();
            alert('Select a destination audience.');
            return;
        }

        if(destinationAudience === sourceAudience && !destinationSegment){
            e.preventDefault();
            alert('Choose a static segment, or choose another audience.');
            return;
        }

        $('#confirmBulkContactMove')
            .prop('disabled',true)
            .html('<i class="fa fa-spinner fa-spin"></i> Moving...');
    });

    refreshSyncedContactSelection();
});
</script>

@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page mc-page-wide">

    @if($error)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">{{ $error }}</div>
    @endif

    <div class="mc-topline">
        <div class="mc-intro">Contacts currently stored in Mailchimp audiences, with engagement, segment, tags and notes.</div>
        <div class="mc-actions">
            <div class="mc-selected" id="syncedContactSelectedBar">
                <span class="mc-selected-pill">
                    <i class="fa fa-check-circle"></i>
                    <span id="syncedContactSelectedCount">0</span> Selected
                </span>

                <button type="button"
                        class="btn mc-btn mc-btn-light"
                        id="clearSyncedContactSelection">
                    Clear
                </button>
            </div>

            <button type="button"
                    class="btn mc-btn mc-btn-primary"
                    id="moveSelectedContactsBtn"
                    data-toggle="modal"
                    data-target="#moveSelectedContactsModal"
                    disabled>
                <i class="fa fa-random"></i> Move Selected
            </button>

            <button type="button"
                    class="btn mc-btn mc-btn-primary"
                    data-toggle="modal"
                    data-target="#addCustomerModal">
                <i class="fa fa-user-plus"></i> Add Customer
            </button>
        </div>
    </div>

    <form method="GET" action="{{ route('marketing.contacts.index') }}" class="mc-toolbar">
        <div class="mc-toolbar-left">
            <select name="audience_id" class="form-control mc-control" style="width:190px;" onchange="this.form.submit()">
                @foreach($audiences as $audience)
                    <option value="{{ $audience['id'] }}" {{ $selectedAudienceId == $audience['id'] ? 'selected' : '' }}>{{ $audience['name'] }}</option>
                @endforeach
            </select>

            <select name="status" class="form-control mc-control" style="width:130px;">
                <option value="">Status | All</option>
                @foreach(['subscribed','unsubscribed','cleaned','pending','transactional'] as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                @endforeach
            </select>

            <button class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-filter" style="color:var(--mc-teal);"></i> Filter</button>
            <a href="{{ route('marketing.contacts.index', ['audience_id' => $selectedAudienceId]) }}" class="btn mc-btn mc-btn-light" style="border:0;"><i class="fa fa-undo"></i> Reset</a>
        </div>

        <div class="mc-toolbar-right">
            <div class="mc-search" style="min-width:360px;">
                <i class="fa fa-search"></i>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control mc-control" placeholder="Search customers by name or email ...">
            </div>
        </div>
    </form>

    <div class="mc-panel">
        <div class="table-responsive">
            <table class="table mc-table">
                <thead>
                <tr>
                    <th style="width:38px;text-align:center;">
                        <input type="checkbox" id="syncedContactSelectAll" class="mc-check">
                    </th>
                    <th>Email</th>
                    <th>Name</th>
                    <th>Platform</th>
                    <th>Sport</th>
                    <th>State</th>
                    <th>Status</th>
                    <th>Rating</th>
                    <th>Engagement</th>
                    <th>Last Changed</th>
                </tr>
                </thead>
                <tbody>
                @forelse($members as $member)
                    @php
                        $mf = $member['merge_fields'] ?? [];
                        $hash = $member['id'] ?? md5(strtolower($member['email_address'] ?? ''));
                        $name = trim(($mf['FNAME'] ?? '') . ' ' . ($mf['LNAME'] ?? ''));
                        $open = (float) data_get($member,'stats.avg_open_rate',0);
                        $click = (float) data_get($member,'stats.avg_click_rate',0);
                        $open = $open > 0 && $open <= 1 ? $open * 100 : $open;
                        $click = $click > 0 && $click <= 1 ? $click * 100 : $click;
                    @endphp
                    <tr>
                        <td class="text-center">
                            <input type="checkbox"
                                   class="mc-check synced-contact-check"
                                   value="{{ $hash }}"
                                   data-email="{{ $member['email_address'] ?? '' }}"
                                   data-status="{{ $member['status'] ?? '' }}">
                        </td>
                        <td>
                            <a class="mc-link" target="_blank" href="{{ route('marketing.contacts.edit', [$hash, 'audience_id' => $selectedAudienceId]) }}">
                                {{ $member['email_address'] ?? '-' }}
                            </a>
                        </td>
                        <td>{{ $name ?: '-' }}</td>
                        <td>{{ $mf['PLATFORM'] ?? '-' }}</td>
                        <td>{{ $mf['SPORT'] ?? '-' }}</td>
                        <td>{{ $mf['STATE'] ?? '-' }}</td>
                        <td><span class="mc-badge {{ $member['status'] ?? 'neutral' }}">{{ ucfirst($member['status'] ?? '-') }}</span></td>
                        <td>{{ $member['member_rating'] ?? 0 }}/5</td>
                        <td>O {{ number_format($open,1) }}% · C {{ number_format($click,1) }}%</td>
                        <td>{{ !empty($member['last_changed']) ? \Carbon\Carbon::parse($member['last_changed'])->format('m/d/Y') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="mc-empty">No synced contacts found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mc-pagination-row">
            <span>Showing {{ $totalItems ? (($page - 1) * 100) + 1 : 0 }} - {{ min($page * 100, $totalItems) }} of {{ $totalItems }} results</span>
            <div class="mc-actions">
                @if($page > 1)
                    <a class="btn mc-btn mc-btn-light" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}"><i class="fa fa-chevron-left"></i></a>
                @endif
                @for($i=max(1,$page-2); $i<=min($totalPages,$page+2); $i++)
                    <a class="btn mc-btn {{ $i === $page ? 'mc-btn-dark' : 'mc-btn-light' }}" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">{{ $i }}</a>
                @endfor
                @if($page < $totalPages)
                    <a class="btn mc-btn mc-btn-light" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}"><i class="fa fa-chevron-right"></i></a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="modal fade mc-modal" id="moveSelectedContactsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST"
              action="{{ route('marketing.contacts.move-selected') }}"
              class="modal-content"
              id="moveSelectedContactsForm">
            @csrf

            <input type="hidden" name="source_audience_id" value="{{ $selectedAudienceId }}">
            <div id="moveSelectedContactInputs"></div>

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Move Synced Contacts</h5>
                    <div class="mc-help">
                        <span id="moveSelectedContactCount">0</span> contact(s) selected
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="alert alert-light"
                     style="font-size:10px;border:1px solid #e7ebef;">
                    Moving to another audience copies the subscribed contact to the destination,
                    optionally adds it to a static segment, then archives the source contact.
                    Historical audience activity does not move with the contact.
                </div>

                <div class="form-group">
                    <label class="mc-label">Destination Audience *</label>
                    <select name="destination_audience_id"
                            id="bulkMoveAudience"
                            class="form-control mc-control"
                            required>
                        <option value="">Select Audience</option>
                        @foreach($audiences as $audience)
                            <option value="{{ $audience['id'] }}"
                                    {{ $selectedAudienceId == $audience['id'] ? 'selected' : '' }}>
                                {{ $audience['name'] }}
                                {{ $selectedAudienceId == $audience['id'] ? '(Current)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label class="mc-label">Static Segment</label>
                    <select name="destination_segment_id"
                            id="bulkMoveSegment"
                            class="form-control mc-control">
                        <option value="">No Segment</option>
                        @foreach($staticSegments as $segment)
                            <option value="{{ $segment['id'] }}">{{ $segment['name'] }}</option>
                        @endforeach
                    </select>
                    <div class="mc-help mt-1">
                        If you keep the current audience, choose a segment to add the selected contacts to.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn mc-btn mc-btn-primary" id="confirmBulkContactMove">
                    <i class="fa fa-random"></i> Move Contacts
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade mc-modal" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('marketing.contacts.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Add Customer</h5>
                <button class="close" type="button" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="audience_id" value="{{ $selectedAudienceId }}">

                <div class="mc-field-grid-2">
                    <div><label class="mc-label">Email *</label><input type="email" name="email" class="form-control mc-control" required></div>
                    <div>
                        <label class="mc-label">Status *</label>
                        <select name="status" class="form-control mc-control" required>
                            <option value="pending">Pending / double opt-in</option>
                            <option value="subscribed">Subscribed</option>
                            <option value="transactional">Transactional</option>
                        </select>
                    </div>
                    <div><label class="mc-label">First Name</label><input name="first_name" class="form-control mc-control"></div>
                    <div><label class="mc-label">Last Name</label><input name="last_name" class="form-control mc-control"></div>
                    <div><label class="mc-label">Customer Type</label><input name="contact_type" class="form-control mc-control"></div>
                    <div><label class="mc-label">Platform</label><input name="platform" class="form-control mc-control"></div>
                    <div>
                        <label class="mc-label">Sport</label>
                        <select name="sport" class="form-control mc-control">
                            <option value="">Select Sport</option>
                            @foreach($sports as $sport)
                                @php $sportName = $sport->name ?? $sport->sport_name ?? $sport->title ?? null; @endphp
                                @if($sportName)<option value="{{ $sportName }}">{{ $sportName }}</option>@endif
                            @endforeach
                        </select>
                    </div>
                    <div><label class="mc-label">State</label><input name="state" class="form-control mc-control" maxlength="100"></div>
                    <div><label class="mc-label">Language</label><input name="language" class="form-control mc-control" placeholder="en"></div>
                </div>

                <div class="mc-divider"></div>

                <div class="mc-field-grid-2">
                    <div>
                        <label class="mc-label">Tags</label>
                        <input name="tags" class="form-control mc-control" placeholder="VIP, Team Store, California">
                        <div class="mc-help mt-1">Comma-separated tags.</div>
                    </div>
                    <div>
                        <label class="mc-label">Initial Static Segment</label>
                        <select name="segment_ids[]" class="form-control mc-control">
                            <option value="">No Static Segment</option>
                            @foreach($staticSegments as $segment)
                                <option value="{{ $segment['id'] }}">{{ $segment['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label class="mt-3" style="font-size:10px;"><input type="checkbox" name="vip" value="1" class="mc-check mr-1"> VIP Customer</label>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn mc-btn mc-btn-primary"><i class="fa fa-plus"></i> Add Customer</button>
            </div>
        </form>
    </div>
</div>
@endsection
