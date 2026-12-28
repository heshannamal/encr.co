@extends('layouts.app', ['activePage' => 'Marketing Customers', 'titlePage' => __('Customer')])

@php
    $mf = $member['merge_fields'] ?? [];
    $hash = $member['id'] ?? md5(strtolower($member['email_address'] ?? ''));
    $email = $member['email_address'] ?? '';
    $currentSegmentId = (string) data_get($currentStaticSegment, 'id', '');

    $openRate = (float) data_get($member, 'stats.avg_open_rate', 0);
    $clickRate = (float) data_get($member, 'stats.avg_click_rate', 0);
    $openRate = $openRate > 0 && $openRate <= 1 ? $openRate * 100 : $openRate;
    $clickRate = $clickRate > 0 && $clickRate <= 1 ? $clickRate * 100 : $clickRate;

    $orders = (int) data_get($member, 'ecommerce_data.number_of_orders', 0);
    $status = $member['status'] ?? 'unknown';
    $hasType = $availableMergeTags->has('TYPE');
    $hasPlatform = $availableMergeTags->has('PLATFORM');
    $hasSport = $availableMergeTags->has('SPORT');
    $hasState = $availableMergeTags->has('STATE');
@endphp

@section('order-header')
    <span>{{ $email }} <span class="mc-badge {{ $status }}" style="vertical-align:middle;margin-left:8px;">{{ ucfirst($status) }}</span></span>
@endsection

@section('back-btn')
    <a href="{{ route('marketing.contacts.index', ['audience_id' => $listId]) }}" class="home-btn-color" title="Back to Customers">BACK TO CUSTOMERS</a>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page mc-page-wide">

    <div class="mc-profile-grid">
        <div class="mc-profile-stat">
            <div class="mc-kpi-icon green"><i class="fa fa-star"></i></div>
            <div><div class="mc-kpi-label">Member Rating</div><div class="mc-kpi-value">{{ $member['member_rating'] ?? 0 }}/5</div></div>
        </div>
        <div class="mc-profile-stat">
            <div class="mc-kpi-icon blue"><i class="fa fa-envelope"></i></div>
            <div><div class="mc-kpi-label">Open Rate</div><div class="mc-kpi-value">{{ number_format($openRate,1) }}%</div></div>
        </div>
        <div class="mc-profile-stat">
            <div class="mc-kpi-icon orange"><i class="fa fa-envelope-open"></i></div>
            <div><div class="mc-kpi-label">Click Rate</div><div class="mc-kpi-value">{{ number_format($clickRate,1) }}%</div></div>
        </div>
        <div class="mc-profile-stat">
            <div class="mc-kpi-icon gray"><i class="fa fa-shopping-cart"></i></div>
            <div><div class="mc-kpi-label">Orders</div><div class="mc-kpi-value">{{ number_format($orders) }}</div></div>
        </div>
    </div>

    <ul class="nav mc-tabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#profileTab" role="tab">Profile</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#segmentTagsTab" role="tab">Segment & Tags</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#notesTab" role="tab">Notes</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="profileTab" role="tabpanel">
            <div class="mc-card">
                <div class="mc-card-head"><div class="mc-section-title">Customer Info</div></div>

                <form method="POST" action="{{ route('marketing.contacts.update', $hash) }}" class="mc-card-body">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="audience_id" value="{{ $listId }}">

                    <div class="mc-field-grid">
                        <div><label class="mc-label">Email</label><input type="email" name="email" class="form-control mc-control" value="{{ old('email',$email) }}" required></div>
                        <div><label class="mc-label">First Name</label><input name="first_name" class="form-control mc-control" value="{{ old('first_name',$mf['FNAME'] ?? '') }}"></div>
                        <div><label class="mc-label">Last Name</label><input name="last_name" class="form-control mc-control" value="{{ old('last_name',$mf['LNAME'] ?? '') }}"></div>

                        @if($hasType)
                            <div><label class="mc-label">Type</label><input name="contact_type" class="form-control mc-control" value="{{ old('contact_type',$mf['TYPE'] ?? '') }}"></div>
                        @endif

                        @if($hasPlatform)
                            <div><label class="mc-label">Platform</label><input name="platform" class="form-control mc-control" value="{{ old('platform',$mf['PLATFORM'] ?? '') }}"></div>
                        @endif

                        @if($hasSport)
                            <div>
                                <label class="mc-label">Sport</label>
                                <select name="sport" class="form-control mc-control">
                                    <option value="">Select Sport</option>
                                    @foreach($sports as $sport)
                                        @php $sportName = $sport->name ?? $sport->sport_name ?? $sport->title ?? null; @endphp
                                        @if($sportName)
                                            <option value="{{ $sportName }}" {{ old('sport',$mf['SPORT'] ?? '') === $sportName ? 'selected' : '' }}>{{ $sportName }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        @if($hasState)
                            <div><label class="mc-label">State</label><input name="state" class="form-control mc-control" value="{{ old('state',$mf['STATE'] ?? '') }}" maxlength="100"></div>
                        @endif

                        <div>
                            <label class="mc-label">Status</label>
                            <select name="status" class="form-control mc-control" required>
                                @foreach(['subscribed','unsubscribed','pending','transactional'] as $value)
                                    <option value="{{ $value }}" {{ old('status',$status) === $value ? 'selected' : '' }}>{{ ucfirst($value) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div><label class="mc-label">Language</label><input name="language" class="form-control mc-control" value="{{ old('language',$member['language'] ?? '') }}" placeholder="en"></div>
                    </div>

                    <label class="mt-3" style="font-size:9px;"><input type="checkbox" name="vip" value="1" class="mc-check mr-1" {{ old('vip',$member['vip'] ?? false) ? 'checked' : '' }}> VIP Contact</label>

                    <div class="mc-footer-actions">
                        <a href="{{ route('marketing.contacts.index', ['audience_id' => $listId]) }}" class="btn mc-btn mc-btn-light" style="min-width:120px;">Cancel</a>
                        <button class="btn mc-btn mc-btn-primary" style="min-width:120px;">Save Customer</button>
                    </div>
                </form>
            </div>

            <div class="mc-card">
                <div class="mc-card-head">
                    <div>
                        <div class="mc-section-title">Recent Activity</div>
                        <div class="mc-section-sub">Recent Mailchimp opens, clicks and subscription activity.</div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table mc-table">
                        <thead><tr><th>Action</th><th>Campaign / Details</th><th>Date</th></tr></thead>
                        <tbody>
                        @forelse(array_slice($activity,0,15) as $item)
                            <tr>
                                <td><strong>{{ ucfirst($item['action'] ?? $item['type'] ?? 'Activity') }}</strong></td>
                                <td>{{ $item['title'] ?? $item['campaign_title'] ?? $item['url'] ?? '-' }}</td>
                                <td>{{ !empty($item['timestamp']) ? \Carbon\Carbon::parse($item['timestamp'])->format('m/d/Y h:i A') : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="mc-empty">No recent activity returned by Mailchimp.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mc-card">
                <div class="mc-card-head"><div class="mc-section-title">Archive Customer</div></div>
                <div class="mc-card-body d-flex justify-content-between align-items-center" style="gap:12px;flex-wrap:wrap;">
                    <div>
                        <strong>{{ $email }}</strong>
                        <div class="mc-help">Archive removes this contact from the active audience without permanent erasure.</div>
                    </div>
                    <form method="POST" action="{{ route('marketing.contacts.archive', $hash) }}" onsubmit="return confirm('Archive this customer from Mailchimp?');">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="audience_id" value="{{ $listId }}">
                        <button class="btn mc-btn mc-btn-danger"><i class="fa fa-archive"></i> Archive Customer</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="segmentTagsTab" role="tabpanel">
            <div class="mc-segment-tag-grid">
                <div class="mc-card">
                    <div class="mc-card-head">
                        <div class="mc-section-title">Customer Segment</div>
                        <button type="button"
                                class="btn mc-btn mc-btn-light"
                                style="border:0;color:#333!important;"
                                data-toggle="modal"
                                data-target="#moveAudienceSegmentModal">
                            <i class="fa fa-random"></i>
                            {{ $currentStaticSegment ? 'Move Customer' : 'Add to Segment / Move Audience' }}
                        </button>
                    </div>

                    <div class="mc-card-body">
                        <div class="mc-field-grid-2" style="margin-bottom:12px;">
                            <div class="mc-segment-current">
                                <div class="mc-segment-current-label">Current Audience</div>
                                <div class="mc-segment-current-main">
                                    <div>
                                        <strong style="font-size:13px;">{{ $audience['name'] ?? $listId }}</strong>
                                        <div class="mc-help mt-1">
                                            Audience ID: {{ $listId }}
                                        </div>
                                    </div>
                                    <span class="mc-badge success">Added</span>
                                </div>
                            </div>

                            <div class="mc-segment-current">
                                <div class="mc-segment-current-label">Current Static Segment</div>
                                <div class="mc-segment-current-main">
                                    <div>
                                        <strong style="font-size:13px;">
                                            {{ data_get($currentStaticSegment,'name','Not Assigned') }}
                                        </strong>

                                        @if($currentStaticSegment)
                                            <div class="mc-help mt-1">
                                                {{ number_format(data_get($currentStaticSegment,'member_count',0)) }} members
                                            </div>
                                        @else
                                            <div class="mc-help mt-1">
                                                This customer belongs to the audience but is not assigned to a static segment.
                                            </div>
                                        @endif
                                    </div>

                                    @if($currentStaticSegment)
                                        <span class="mc-badge success">Added</span>
                                    @else
                                        <span class="mc-badge neutral">Not Assigned</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($currentStaticSegment)
                            <form method="POST"
                                  action="{{ route('marketing.contacts.segments', $hash) }}"
                                  onsubmit="return confirm('Remove this customer from the current static segment?');">
                                @csrf
                                <input type="hidden" name="audience_id" value="{{ $listId }}">
                                <input type="hidden" name="email" value="{{ $email }}">
                                <input type="hidden" name="segment_id" value="">

                                <button class="btn mc-btn mc-btn-danger" type="submit">
                                    <i class="fa fa-user-times"></i> Remove from Current Segment
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="mc-card">
                    <div class="mc-card-head">
                        <div class="mc-section-title">Customer Tags</div>
                        <button type="button" class="btn mc-btn mc-btn-light" style="border:0;" data-toggle="modal" data-target="#manageTagsModal"><i class="fa fa-tags"></i> Manage Tags</button>
                    </div>
                    <div class="mc-card-body">
                        <div class="mc-label">Tags</div>
                        <div style="border:1px solid #e5e5e5;min-height:58px;padding:10px;">
                            @forelse($tags as $tag)
                                <span class="mc-tag">{{ $tag['name'] ?? '-' }}</span>
                            @empty
                                <span class="mc-help">No tags assigned.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="notesTab" role="tabpanel">
            <div class="mc-card">
                <div class="mc-card-head">
                    <div class="mc-section-title">Notes</div>
                    <button type="button" class="btn mc-btn mc-btn-light" style="border:0;" data-toggle="modal" data-target="#addNoteModal"><i class="fa fa-plus"></i> Add New Note</button>
                </div>

                <div class="mc-card-body">
                    <div class="mc-note-list">
                        @forelse($notes as $note)
                            @php
                                $noteText = trim((string)($note['note'] ?? ''));
                                $firstLine = trim(strtok($noteText, "\n") ?: $noteText);
                                $title = \Illuminate\Support\Str::limit($firstLine, 45);
                            @endphp
                            <div class="mc-note-row">
                                <div class="mc-note-title">{{ $title ?: 'Customer Note' }}</div>
                                <div class="mc-note-date">{{ !empty($note['updated_at']) ? \Carbon\Carbon::parse($note['updated_at'])->format('M d, Y') : '' }}</div>
                                <div class="mc-note-text">{{ $noteText }}</div>
                                <div class="mt-2 d-flex" style="gap:6px;">
                                    <button type="button" class="btn mc-btn mc-btn-light edit-note-btn"
                                            data-toggle="modal" data-target="#editNoteModal"
                                            data-id="{{ $note['id'] ?? '' }}"
                                            data-note="{{ e($noteText) }}">Edit</button>

                                    <form method="POST" action="{{ route('marketing.contacts.notes.destroy', [$hash,$note['id']]) }}" onsubmit="return confirm('Delete this note?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="audience_id" value="{{ $listId }}">
                                        <button class="btn mc-btn mc-btn-danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="mc-empty">No notes added yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade mc-modal" id="moveAudienceSegmentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST"
              action="{{ route('marketing.contacts.move', $hash) }}"
              class="modal-content"
              id="moveCustomerAudienceSegmentForm">
            @csrf

            <input type="hidden" name="source_audience_id" value="{{ $listId }}">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title">Audience & Segment</h5>
                    <div class="mc-help">{{ $email }}</div>
                </div>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="form-group">
                    <label class="mc-label">Destination Audience *</label>
                    <select name="destination_audience_id"
                            id="customerMoveAudience"
                            class="form-control mc-control"
                            required>
                        @foreach($audiences as $destinationAudience)
                            <option value="{{ $destinationAudience['id'] }}"
                                    {{ $listId == $destinationAudience['id'] ? 'selected' : '' }}>
                                {{ $destinationAudience['name'] }}
                                {{ $listId == $destinationAudience['id'] ? '(Current)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label class="mc-label">Static Segment</label>
                    <select name="destination_segment_id"
                            id="customerMoveSegment"
                            class="form-control mc-control">
                        <option value="">No Static Segment</option>

                        @foreach($staticSegments as $segment)
                            <option value="{{ $segment['id'] }}"
                                    {{ $currentSegmentId === (string) $segment['id'] ? 'selected' : '' }}>
                                {{ $segment['name'] }}
                            </option>
                        @endforeach
                    </select>

                    <div class="mc-help mt-1">
                        Keep the current audience to add/change only the static segment.
                        Choosing another audience moves the subscribed contact there and archives the source copy.
                    </div>
                </div>

                <div class="alert alert-light mt-3 mb-0"
                     style="font-size:10px;border:1px solid #e7ebef;">
                    Cross-audience moves do not carry the old audience's email activity history.
                    Mailchimp only permits subscribed contacts to move between audiences.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn mc-btn mc-btn-primary" id="confirmCustomerMove">
                    <i class="fa fa-random"></i> Save Audience / Segment
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade mc-modal" id="manageTagsModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('marketing.contacts.tags', $hash) }}" class="modal-content">
            @csrf
            <input type="hidden" name="audience_id" value="{{ $listId }}">
            <div class="modal-header"><h5 class="modal-title">Manage Tags</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body mc-field-grid-2">
                <div><label class="mc-label">Add Tags</label><input name="tags_add" class="form-control mc-control" placeholder="VIP, Lacrosse"></div>
                <div><label class="mc-label">Remove Tags</label><input name="tags_remove" class="form-control mc-control" placeholder="Old Tag"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary">Update Tags</button></div>
        </form>
    </div>
</div>

<div class="modal fade mc-modal" id="addNoteModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('marketing.contacts.notes.store', $hash) }}" class="modal-content">
            @csrf
            <input type="hidden" name="audience_id" value="{{ $listId }}">
            <div class="modal-header"><h5 class="modal-title">Add New Note</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body"><label class="mc-label">Note</label><textarea name="note" rows="5" class="form-control mc-control" maxlength="1000" required></textarea></div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary">Add Note</button></div>
        </form>
    </div>
</div>

<div class="modal fade mc-modal" id="editNoteModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" id="editNoteForm" class="modal-content">
            @csrf
            @method('PUT')
            <input type="hidden" name="audience_id" value="{{ $listId }}">
            <div class="modal-header"><h5 class="modal-title">Edit Note</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body"><label class="mc-label">Note</label><textarea name="note" id="editNoteText" rows="5" class="form-control mc-control" maxlength="1000" required></textarea></div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary">Save Note</button></div>
        </form>
    </div>
</div>

<script>
(function(){
    var noteBase = @json(url('/marketing/contacts/' . $hash . '/notes'));

    var audienceSegmentBase = @json(url('/marketing/audiences'));
    var currentAudienceId = @json($listId);
    var currentSegmentId = @json($currentSegmentId);

    $('#moveAudienceSegmentModal').on('show.bs.modal',function(){
        $('#customerMoveAudience').val(currentAudienceId);
        loadCustomerDestinationSegments(currentAudienceId, currentSegmentId);
    });

    $('#customerMoveAudience').on('change',function(){
        loadCustomerDestinationSegments($(this).val(), '');
    });

    function loadCustomerDestinationSegments(listId, selectedId){
        var $segment = $('#customerMoveSegment');

        if(!listId){
            $segment
                .prop('disabled',true)
                .html('<option value="">Select an audience first</option>');
            return;
        }

        $segment
            .prop('disabled',true)
            .html('<option value="">Loading segments...</option>');

        $.get(audienceSegmentBase+'/'+listId+'/segments/options')
            .done(function(res){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Static Segment</option>');

                (res.segments || []).forEach(function(segment){
                    var $option = $('<option>',{
                        value: segment.id,
                        text: segment.name
                    });

                    if(String(segment.id) === String(selectedId || '')){
                        $option.prop('selected',true);
                    }

                    $option.appendTo($segment);
                });
            })
            .fail(function(){
                $segment
                    .prop('disabled',false)
                    .html('<option value="">No Static Segment</option>');
            });
    }

    $('#moveCustomerAudienceSegmentForm').on('submit',function(e){
        var destinationAudience = $('#customerMoveAudience').val();
        var destinationSegment = $('#customerMoveSegment').val();

        if(!destinationAudience){
            e.preventDefault();
            alert('Select a destination audience.');
            return;
        }

        if(destinationAudience === currentAudienceId && !destinationSegment){
            e.preventDefault();
            alert('Choose a static segment, or choose another audience.');
            return;
        }

        $('#confirmCustomerMove')
            .prop('disabled',true)
            .html('<i class="fa fa-spinner fa-spin"></i> Saving...');
    });


    $(document).on('click','.edit-note-btn',function(){
        $('#editNoteText').val($(this).data('note') || '');
        $('#editNoteForm').attr('action', noteBase + '/' + $(this).data('id'));
    });

    var activeTab = window.location.hash;
    if (activeTab && $(activeTab).length) {
        $('.mc-tabs a[href="' + activeTab + '"]').tab('show');
    }

    $('.mc-tabs a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        if (history.replaceState) {
            history.replaceState(null, '', e.target.hash);
        } else {
            window.location.hash = e.target.hash;
        }
    });
})();
</script>
@endsection
