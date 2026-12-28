@extends('layouts.app', ['activePage' => 'Marketing Campaigns', 'titlePage' => __('Campaigns')])

@section('content')
@include('pages.marketing.partials.styles')

<div class="marketing-content">
    @include('pages.marketing.partials.alerts')
    @if($error)<div class="alert alert-warning" style="font-size:11px;">{{ $error }}</div>@endif

    <div class="marketing-toolbar">
        <div><h3>Campaigns</h3><div class="marketing-subtitle">Create, schedule, send and review Mailchimp marketing campaigns.</div></div>
        <a href="{{ route('marketing.campaigns.create') }}" class="btn btn-sm btn-dark" style="font-size:11px;"><i class="fa fa-plus mr-1"></i> Create Campaign</a>
    </div>

    <div class="marketing-panel p-0">
        <div class="table-responsive">
            <table class="table marketing-table mb-0">
                <thead><tr><th>Campaign</th><th>Subject</th><th>Status</th><th>Audience</th><th class="text-right">Emails Sent</th><th>Send Time</th><th class="text-right">Action</th></tr></thead>
                <tbody>
                    @forelse($campaigns as $campaign)
                        <tr>
                            <td><strong>{{ data_get($campaign, 'settings.title', 'Untitled') }}</strong></td>
                            <td>{{ data_get($campaign, 'settings.subject_line', '-') }}</td>
                            <td><span class="marketing-status {{ $campaign['status'] ?? 'neutral' }}">{{ $campaign['status'] ?? '-' }}</span></td>
                            <td>{{ data_get($campaign, 'recipients.list_name', '-') }}</td>
                            <td class="text-right">{{ number_format($campaign['emails_sent'] ?? 0) }}</td>
                            <td>{{ !empty($campaign['send_time']) ? \Carbon\Carbon::parse($campaign['send_time'])->timezone(config('app.timezone'))->format('m/d/Y h:i A') : '-' }}</td>
                            <td class="text-right" style="white-space:nowrap;">
                                @if(($campaign['status'] ?? '') == 'save')
                                    <button class="btn btn-sm btn-outline-secondary schedule-campaign-btn" style="font-size:9px;" data-toggle="modal" data-target="#scheduleCampaignModal" data-id="{{ $campaign['id'] }}">Schedule</button>
                                    <form method="POST" action="{{ route('marketing.campaigns.send', $campaign['id']) }}" style="display:inline;" onsubmit="return confirm('Send this campaign now?');">
                                        @csrf
                                        <button class="btn btn-sm btn-dark" style="font-size:9px;">Send Now</button>
                                    </form>
                                @endif
                                @if(in_array(($campaign['status'] ?? ''), ['sent','sending']))
                                    <a href="{{ route('marketing.campaigns.report', $campaign['id']) }}" class="btn btn-sm btn-outline-info" style="font-size:9px;">Report</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No campaigns found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="scheduleCampaignModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form method="POST" id="scheduleCampaignForm" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Schedule Campaign</h5><button class="close" type="button" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <label class="marketing-form-label">Date & Time</label>
                <input type="datetime-local" name="schedule_time" class="form-control form-control-sm" required>
                <small class="text-muted" style="font-size:9px;">Mailchimp requires quarter-hour scheduling. The server rounds forward to :00, :15, :30 or :45.</small>
            </div>
            <div class="modal-footer"><button class="btn btn-sm btn-dark">Schedule</button></div>
        </form>
    </div>
</div>

<script>
$(document).on('click','.schedule-campaign-btn',function(){
    $('#scheduleCampaignForm').attr('action',@json(url('/marketing/campaigns'))+'/'+$(this).data('id')+'/schedule');
});
</script>
@endsection
