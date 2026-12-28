@extends('layouts.app', ['activePage' => 'Marketing Audiences', 'titlePage' => __('Create New Segment')])

@section('order-header')
    <span>Create New Segment</span>
@endsection

@section('back-btn')
    <a href="{{ route('marketing.audiences.index', ['audience_id' => $selectedAudienceId]) }}" class="home-btn-color" title="Back to Audiences & Segments">BACK TO AUDIENCES & SEGMENTS</a>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page mc-page-wide">

    <form method="POST" action="{{ route('marketing.segments.store') }}" id="createSegmentForm">
        @csrf
        <input type="hidden" name="audience_id" value="{{ $selectedAudienceId }}">
        <textarea name="emails" id="segmentEmailsPayload" style="display:none;">{{ old('emails') }}</textarea>

        <div class="mc-card">
            <div class="mc-card-head"><div class="mc-section-title">Segment Info</div></div>
            <div class="mc-card-body">
                <div class="mc-field-grid-2">
                    <div>
                        <label class="mc-label">Segment Name</label>
                        <input name="name" value="{{ old('name') }}" class="form-control mc-control" required>
                    </div>
                    <div>
                        <label class="mc-label">Type</label>
                        <select name="segment_type" id="segmentType" class="form-control mc-control" required>
                            <option value="static" {{ old('segment_type','static') === 'static' ? 'selected' : '' }}>Static</option>
                            <option value="rules" {{ old('segment_type') === 'rules' ? 'selected' : '' }}>Rule Based</option>
                        </select>
                    </div>
                </div>

                <div class="mt-3" id="conditionsArea">
                    <label class="mc-label">Conditions</label>
                    <textarea name="conditions_json" id="conditionsJson" rows="4" class="form-control mc-control mc-code" placeholder='[{"condition_type":"EmailAddress","field":"EMAIL","op":"contains","value":"@example.com"}]'>{{ old('conditions_json') }}</textarea>
                    <div class="mc-help mt-1" id="conditionsHelp">Static segments use manually managed members, so conditions are not required.</div>
                </div>

                <div class="mt-3" id="matchArea" style="display:none;max-width:250px;">
                    <label class="mc-label">Match</label>
                    <select name="match" class="form-control mc-control">
                        <option value="all" {{ old('match','all') === 'all' ? 'selected' : '' }}>All conditions</option>
                        <option value="any" {{ old('match') === 'any' ? 'selected' : '' }}>Any condition</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="mc-card" id="segmentMembersCard">
            <div class="mc-card-head">
                <div class="mc-section-title">Segment Members</div>
                <button type="button" class="btn mc-btn mc-btn-primary" data-toggle="modal" data-target="#addCreateSegmentMemberModal">
                    <i class="fa fa-user-plus"></i> Add Member
                </button>
            </div>

            <div id="newSegmentMembersEmpty" class="mc-empty" style="padding:55px 12px;">
                <div class="mc-empty-illustration"><i class="fa fa-users"></i></div>
                Haven't added any members yet.
            </div>

            <div id="newSegmentMembersTable" class="table-responsive" style="display:none;">
                <table class="table mc-table">
                    <thead><tr><th>Email</th><th class="text-right">Action</th></tr></thead>
                    <tbody id="newSegmentMembersBody"></tbody>
                </table>
            </div>
        </div>

        <div class="mc-bottom-actions">
            <a href="{{ route('marketing.audiences.index', ['audience_id' => $selectedAudienceId]) }}" class="btn mc-btn mc-btn-light">Cancel</a>
            <button class="btn mc-btn mc-btn-primary">Save Segment</button>
        </div>
    </form>
</div>

<div class="modal fade mc-modal" id="addCreateSegmentMemberModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Add Member</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body"><label class="mc-label">Email Address</label><input type="email" id="newSegmentMemberEmail" class="form-control mc-control"></div>
            <div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button type="button" class="btn mc-btn mc-btn-primary" id="addNewSegmentMemberBtn">Add Member</button></div>
        </div>
    </div>
</div>

<script>
(function(){
    var emails = [];

    function normalizeEmail(value){ return String(value || '').trim().toLowerCase(); }

    function renderMembers(){
        var $body = $('#newSegmentMembersBody').empty();
        emails.forEach(function(email){
            var $tr = $('<tr>');
            $('<td>').append($('<strong>').text(email)).appendTo($tr);
            $('<td class="text-right">').append(
                $('<button type="button" class="btn mc-btn mc-btn-danger">').html('<i class="fa fa-trash"></i> Remove').on('click',function(){
                    emails = emails.filter(function(v){ return v !== email; });
                    renderMembers();
                })
            ).appendTo($tr);
            $body.append($tr);
        });

        $('#segmentEmailsPayload').val(emails.join('\n'));
        $('#newSegmentMembersEmpty').toggle(emails.length === 0);
        $('#newSegmentMembersTable').toggle(emails.length > 0);
    }

    function refreshType(){
        var isStatic = $('#segmentType').val() === 'static';
        $('#segmentMembersCard').toggle(isStatic);
        $('#matchArea').toggle(!isStatic);
        $('#conditionsJson').prop('disabled', isStatic);
        $('#conditionsHelp').text(isStatic
            ? 'Static segments use manually managed members, so conditions are not required.'
            : 'Enter the Mailchimp saved-segment conditions as a JSON array.');
    }

    $('#segmentType').on('change', refreshType);

    $('#addNewSegmentMemberBtn').on('click',function(){
        var email = normalizeEmail($('#newSegmentMemberEmail').val());
        if (!email || !/^\S+@\S+\.\S+$/.test(email)) {
            alert('Enter a valid email address.');
            return;
        }
        if (emails.indexOf(email) === -1) emails.push(email);
        $('#newSegmentMemberEmail').val('');
        $('#addCreateSegmentMemberModal').modal('hide');
        renderMembers();
    });

    @if(old('emails'))
        @php
            $previousEmails = preg_split('/[\s,;]+/', old('emails'), -1, PREG_SPLIT_NO_EMPTY);
        @endphp
        emails = @json($previousEmails);
    @endif

    renderMembers();
    refreshType();
})();
</script>
@endsection
