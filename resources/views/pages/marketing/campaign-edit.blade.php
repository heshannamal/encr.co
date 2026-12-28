@extends('layouts.app', ['activePage' => 'Marketing Campaigns', 'titlePage' => __('Campaign')])

@php
    $settings = $campaign['settings'] ?? [];
    $recipients = $campaign['recipients'] ?? [];
    $status = $campaign['status'] ?? 'save';
    $campaignType = $campaign['type'] ?? 'regular';

    $statusLabel = $status === 'save'
        ? 'Draft'
        : ($status === 'schedule' ? 'Scheduled' : ucfirst($status));

    $isEditable = in_array($status, ['save', 'paused'], true);

    $selectedSegmentId = (string) data_get(
        $recipients,
        'segment_opts.saved_segment_id',
        ''
    );

    $emailsSent = (int) ($campaign['emails_sent'] ?? 0);

    $openRate = (float) (
        data_get(
            $report,
            'opens.open_rate',
            data_get($campaign, 'report_summary.open_rate', 0)
        ) * 100
    );

    $clickRate = (float) (
        data_get(
            $report,
            'clicks.click_rate',
            data_get($campaign, 'report_summary.click_rate', 0)
        ) * 100
    );

    $unsubscribed = (int) ($report['unsubscribed'] ?? 0);

    $visualHtml = $content['archive_html']
        ?? $content['html']
        ?? '';

    $rawHtml = $content['html'] ?? '';
    $plainText = $content['plain_text'] ?? '';

    $tz = config('app.timezone', 'UTC');

    $scheduleBase = !empty($campaign['send_time'])
        ? \Carbon\Carbon::parse($campaign['send_time'])->timezone($tz)
        : now($tz)->addHour();

    $scheduleBase = $scheduleBase->copy()->second(0);

    $scheduleRemainder = $scheduleBase->minute % 15;

    if ($scheduleRemainder !== 0) {
        $scheduleBase->addMinutes(15 - $scheduleRemainder);
    }

    $scheduleValue = $scheduleBase->format('Y-m-d\TH:i');

    /*
     * Only expose actions that Mailchimp can actually perform for the
     * current campaign state.
     */
    $lifecycleOptions = [];

    if ($status === 'save') {
        $lifecycleOptions['send'] = $campaignType === 'rss'
            ? 'Start RSS Campaign'
            : 'Send Now';
    }

    if ($status === 'schedule' && $campaignType !== 'rss') {
        $lifecycleOptions['unschedule'] = 'Unschedule';
    }

    if (in_array($status, ['save', 'sent'], true)) {
        $lifecycleOptions['replicate'] = 'Replicate';
    }

    if (
        $status === 'sending'
        && in_array($campaignType, ['regular', 'plaintext'], true)
        && data_get($campaign, 'delivery_status.can_cancel', false)
    ) {
        $lifecycleOptions['cancel'] = 'Cancel Send';
    }

    if ($campaignType === 'rss') {
        if ($status === 'paused') {
            $lifecycleOptions['resume'] = 'Resume RSS';
        } elseif (in_array($status, ['schedule', 'sending'], true)) {
            $lifecycleOptions['pause'] = 'Pause RSS';
        }
    }

    $canTest = $status === 'save';

    $canSchedule =
        $status === 'save'
        && in_array($campaignType, ['regular', 'plaintext'], true);

    $canResend =
        $status === 'sent'
        && ($campaign['resendable'] ?? false);

    $canDelete = $status !== 'sending';
@endphp


@section('order-header')
    <span>{{ $settings['title'] ?? 'Campaign' }}</span>

    <span class="mc-badge {{ $status }}"
          style="margin-left:8px;font-size:10px;padding:5px 9px;vertical-align:middle;">
        {{ $statusLabel }}
    </span>
@endsection


@section('back-btn')
    <a href="{{ route('marketing.campaigns.index') }}"
       class="home-btn-color"
       title="Back to Campaigns">
        BACK TO CAMPAIGNS
    </a>
@endsection


@section('content')
@include('pages.marketing.partials.styles')

<style>
    .campaign-edit-grid{
        display:grid;
        grid-template-columns:minmax(0,2fr) minmax(300px,1fr);
        gap:16px;
        align-items:start;
    }

    .campaign-edit-card{
        background:#fff;
        border:1px solid #eceff2;
        margin-bottom:14px;
    }

    .campaign-edit-head{
        padding:12px 14px 7px;
    }

    .campaign-edit-body{
        padding:0 14px 14px;
    }

    .campaign-kpi-grid{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:12px;
        margin-bottom:14px;
    }

    .campaign-kpi{
        display:flex;
        align-items:center;
        gap:10px;
        background:#fff;
        border:1px solid #edf0f3;
        padding:11px 13px;
        min-height:58px;
    }

    .campaign-kpi-icon{
        width:34px;
        height:34px;
        border-radius:4px;
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:17px;
    }

    .campaign-kpi-title{
        font-size:10px;
        color:#6d7480;
    }

    .campaign-kpi-value{
        font-size:20px;
        font-weight:700;
        color:#111;
        line-height:1.05;
        margin-top:2px;
    }

    .campaign-kpi.sent .campaign-kpi-icon{
        background:#eff8eb;
        color:#4eaf37;
    }

    .campaign-kpi.open .campaign-kpi-icon{
        background:#eef5ff;
        color:#1266c5;
    }

    .campaign-kpi.click .campaign-kpi-icon{
        background:#fff0eb;
        color:#ff6a43;
    }

    .campaign-kpi.unsub .campaign-kpi-icon{
        background:#eef2f7;
        color:#59728f;
    }

    .campaign-check-item{
        display:flex;
        gap:9px;
        padding:10px 0;
        border-bottom:1px solid #edf0f3;
    }

    .campaign-check-item:last-child{
        border-bottom:0;
    }

    .campaign-check-icon{
        font-size:12px;
        margin-top:2px;
    }

    .campaign-check-item strong{
        font-size:10px;
    }

    .campaign-check-item .detail{
        font-size:9px;
        color:#7d8590;
        margin-top:2px;
        line-height:1.35;
    }

    .campaign-report-grid{
        display:grid;
        grid-template-columns:repeat(3,1fr);
        gap:10px;
    }

    .campaign-report-stat{
        background:#f5f6f8;
        padding:10px;
        border-radius:3px;
    }

    .campaign-report-stat strong{
        display:block;
        font-size:14px;
    }

    .campaign-report-stat span{
        font-size:9px;
        color:#858b95;
    }

    .campaign-action-grid{
        display:grid;
        grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
        gap:14px;
        margin-top:4px;
    }

    .campaign-action-card{
        background:#fff;
        border:1px solid #eceff2;
        padding:14px;
    }

    .campaign-action-card h4{
        font-size:14px;
        font-weight:700;
        margin:0 0 10px;
    }

    .campaign-content-switch{
        display:inline-flex;
        align-items:center;
        gap:4px;
        padding:3px;
        background:#f5f6f8;
        border:1px solid #e8ebef;
        border-radius:3px;
    }

    .campaign-content-switch button{
        border:0;
        background:transparent;
        color:#727b86;
        font-size:10px;
        font-weight:600;
        padding:6px 10px;
        border-radius:2px;
        cursor:pointer;
    }

    .campaign-content-switch button.active{
        background:#fff;
        color:#111;
        box-shadow:0 1px 3px rgba(0,0,0,.08);
    }

    .campaign-content-panel{
        display:none;
    }

    .campaign-content-panel.active{
        display:block;
    }

    .campaign-inline-preview{
        width:100%;
        height:540px;
        border:1px solid #e6e9ed;
        background:#fff;
    }

    .campaign-content-editor{
        min-height:540px;
        resize:vertical;
    }

    .campaign-lifecycle-grid{
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:10px 18px;
    }

    .campaign-life-radio{
        display:flex;
        align-items:center;
        gap:7px;
        min-height:28px;
        margin:0;
        font-size:10px;
        color:#111;
        cursor:pointer;
    }

    .campaign-life-radio input{
        margin:0;
    }

    .campaign-life-radio span{
        line-height:1.25;
    }

    .campaign-bottom-actions{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        padding:10px 0 4px;
    }

    @media(max-width:1050px){
        .campaign-edit-grid{
            grid-template-columns:1fr;
        }

        .campaign-kpi-grid{
            grid-template-columns:repeat(2,1fr);
        }
    }

    @media(max-width:650px){
        .campaign-kpi-grid{
            grid-template-columns:1fr;
        }

        .campaign-report-grid{
            grid-template-columns:1fr 1fr;
        }

        .campaign-lifecycle-grid{
            grid-template-columns:1fr;
        }
    }
</style>


<div class="mc-page mc-page-wide">


    @if(!$isEditable && $status === 'schedule')
        <div class="alert alert-info py-2"
             style="font-size:10px;">
            This campaign is scheduled. Select <strong>Unschedule</strong>
            in Lifecycle and click <strong>Save Campaign</strong> before editing.
        </div>
    @elseif(!$isEditable && in_array($status, ['sent','sending'], true))
        <div class="alert alert-light py-2"
             style="font-size:10px;border:1px solid #e6eaee;">
            This campaign is {{ strtolower($statusLabel) }}.
            Settings and content are read-only. Only Mailchimp actions that are
            currently valid are shown below.
        </div>
    @endif


    <div class="campaign-kpi-grid">
        <div class="campaign-kpi sent">
            <div class="campaign-kpi-icon">
                <i class="fa fa-envelope"></i>
            </div>
            <div>
                <div class="campaign-kpi-title">Emails Sent</div>
                <div class="campaign-kpi-value">
                    {{ number_format($emailsSent) }}
                </div>
            </div>
        </div>

        <div class="campaign-kpi open">
            <div class="campaign-kpi-icon">
                <i class="fa fa-envelope-open"></i>
            </div>
            <div>
                <div class="campaign-kpi-title">Open Rate</div>
                <div class="campaign-kpi-value">
                    {{ number_format($openRate,1) }}%
                </div>
            </div>
        </div>

        <div class="campaign-kpi click">
            <div class="campaign-kpi-icon">
                <i class="fa fa-envelope"></i>
            </div>
            <div>
                <div class="campaign-kpi-title">Click Rate</div>
                <div class="campaign-kpi-value">
                    {{ number_format($clickRate,1) }}%
                </div>
            </div>
        </div>

        <div class="campaign-kpi unsub">
            <div class="campaign-kpi-icon">
                <i class="fa fa-id-card"></i>
            </div>
            <div>
                <div class="campaign-kpi-title">Unsubscribed</div>
                <div class="campaign-kpi-value">
                    {{ number_format($unsubscribed) }}
                </div>
            </div>
        </div>
    </div>


    <div class="campaign-edit-grid">
        <div>
            <form method="POST"
                  action="{{ route('marketing.campaigns.update',$campaignId) }}"
                  id="campaignSaveForm">

                @csrf
                @method('PATCH')


                <div class="campaign-edit-card">
                    <div class="campaign-edit-head">
                        <h3 class="mc-section-title">
                            Campaign Settings
                        </h3>
                    </div>

                    <div class="campaign-edit-body">
                        <div class="mc-field-grid-2">
                            <div>
                                <label class="mc-label">Campaign Name</label>
                                <input name="title"
                                       value="{{ $settings['title'] ?? '' }}"
                                       class="form-control mc-control"
                                       {{ !$isEditable ? 'disabled' : '' }}
                                       required>
                            </div>

                            <div>
                                <label class="mc-label">Audience</label>
                                <select name="audience_id"
                                        id="editCampaignAudience"
                                        class="form-control mc-control"
                                        {{ !$isEditable ? 'disabled' : '' }}
                                        required>
                                    @foreach($audiences as $audience)
                                        <option value="{{ $audience['id'] }}"
                                                {{ data_get($recipients,'list_id') == $audience['id'] ? 'selected' : '' }}>
                                            {{ $audience['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mc-label">Segment</label>
                                <select name="segment_id"
                                        id="editCampaignSegment"
                                        class="form-control mc-control"
                                        {{ !$isEditable ? 'disabled' : '' }}>
                                    <option value="">
                                        Entire Audience
                                    </option>

                                    @foreach($segments as $segment)
                                        <option value="{{ $segment['id'] }}"
                                                {{ $selectedSegmentId === (string)$segment['id'] ? 'selected' : '' }}>
                                            {{ $segment['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="mc-label">Subject</label>
                                <input name="subject_line"
                                       value="{{ $settings['subject_line'] ?? '' }}"
                                       class="form-control mc-control"
                                       {{ !$isEditable ? 'disabled' : '' }}
                                       required>
                            </div>

                            <div style="grid-column:1/-1;">
                                <label class="mc-label">Preview Text</label>
                                <input name="preview_text"
                                       value="{{ $settings['preview_text'] ?? '' }}"
                                       class="form-control mc-control"
                                       {{ !$isEditable ? 'disabled' : '' }}>
                            </div>

                            <div>
                                <label class="mc-label">From Name</label>
                                <input name="from_name"
                                       value="{{ $settings['from_name'] ?? '' }}"
                                       class="form-control mc-control"
                                       {{ !$isEditable ? 'disabled' : '' }}
                                       required>
                            </div>

                            <div>
                                <label class="mc-label">Reply To</label>
                                <input type="email"
                                       name="reply_to"
                                       value="{{ $settings['reply_to'] ?? '' }}"
                                       class="form-control mc-control"
                                       {{ !$isEditable ? 'disabled' : '' }}
                                       required>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="campaign-edit-card">
                    <div class="campaign-edit-head d-flex align-items-center justify-content-between">
                        <h3 class="mc-section-title">
                            Campaign Content
                        </h3>

                        <div class="campaign-content-switch"
                             role="group"
                             aria-label="Campaign content view">

                            <button type="button"
                                    class="campaign-content-tab active"
                                    data-target="visual">
                                <i class="fa fa-eye"></i>
                                Visual
                            </button>

                            <button type="button"
                                    class="campaign-content-tab"
                                    data-target="html">
                                HTML
                            </button>

                            <button type="button"
                                    class="campaign-content-tab"
                                    data-target="plain">
                                Plain Text
                            </button>
                        </div>
                    </div>

                    <div class="campaign-edit-body">

                        {{-- Default view --}}
                        <div class="campaign-content-panel active"
                             data-panel="visual">
                            <iframe id="campaignInlinePreview"
                                    class="campaign-inline-preview"
                                    sandbox="allow-popups allow-popups-to-escape-sandbox">
                            </iframe>
                        </div>


                        {{-- HTML editor/view --}}
                        <div class="campaign-content-panel"
                             data-panel="html">
                            <textarea name="html"
                                      id="campaignHtmlEditor"
                                      rows="24"
                                      class="form-control mc-control mc-code campaign-content-editor"
                                      {{ !$isEditable ? 'disabled' : '' }}>{{ $rawHtml }}</textarea>
                        </div>


                        {{-- Plain text editor/view --}}
                        <div class="campaign-content-panel"
                             data-panel="plain">
                            <textarea name="plain_text"
                                      id="campaignPlainTextEditor"
                                      rows="24"
                                      class="form-control mc-control campaign-content-editor"
                                      {{ !$isEditable ? 'disabled' : '' }}>{{ $plainText }}</textarea>
                        </div>

                    </div>
                </div>

            </form>
        </div>


        <div>

            <div class="campaign-edit-card">
                <div class="campaign-edit-head">
                    <h3 class="mc-section-title">
                        Campaign Checklist
                    </h3>

                    <div class="mc-help">
                        Review subscriber records and campaign details before continuing.
                    </div>
                </div>

                <div class="campaign-edit-body">

                    @forelse($checklist['items'] ?? [] as $item)

                        @php
                            $ok = ($item['type'] ?? '') === 'success';
                        @endphp

                        <div class="campaign-check-item">
                            <div class="campaign-check-icon"
                                 style="color:{{ $ok ? '#16a34a' : '#e08a00' }};">

                                <i class="fa {{ $ok ? 'fa-check-circle' : 'fa-exclamation-circle' }}"></i>
                            </div>

                            <div>
                                <strong>
                                    {{ $item['heading'] ?? 'Check' }}
                                </strong>

                                <div class="detail">
                                    {{ $item['details'] ?? '' }}
                                </div>
                            </div>
                        </div>

                    @empty
                        <div class="mc-empty">
                            No checklist information returned.
                        </div>
                    @endforelse

                </div>
            </div>


            <div class="campaign-edit-card">
                <div class="campaign-edit-head">
                    <h3 class="mc-section-title">
                        Report
                    </h3>

                    <div class="mc-help">
                        Campaign results are populated after sending.
                    </div>
                </div>

                <div class="campaign-edit-body">

                    @if($report)

                        <div class="campaign-report-grid">
                            <div class="campaign-report-stat">
                                <strong>
                                    {{ number_format(data_get($report,'opens.unique_opens',0)) }}
                                </strong>
                                <span>Unique Opens</span>
                            </div>

                            <div class="campaign-report-stat">
                                <strong>
                                    {{ number_format(data_get($report,'clicks.unique_clicks',0)) }}
                                </strong>
                                <span>Unique Clicks</span>
                            </div>

                            <div class="campaign-report-stat">
                                <strong>
                                    {{ number_format($report['unsubscribed'] ?? 0) }}
                                </strong>
                                <span>Unsubscribed</span>
                            </div>

                            <div class="campaign-report-stat">
                                <strong>
                                    {{ number_format(data_get($report,'bounces.hard_bounces',0)) }}
                                </strong>
                                <span>Hard Bounces</span>
                            </div>

                            <div class="campaign-report-stat">
                                <strong>
                                    {{ number_format(data_get($report,'bounces.soft_bounces',0)) }}
                                </strong>
                                <span>Soft Bounces</span>
                            </div>

                            <div class="campaign-report-stat">
                                <strong>
                                    ${{ number_format(data_get($report,'ecommerce.total_revenue',0),2) }}
                                </strong>
                                <span>Revenue</span>
                            </div>
                        </div>

                    @else

                        <div class="mc-empty">
                            Report data is not available until the campaign is sent.
                        </div>

                    @endif

                </div>
            </div>

        </div>
    </div>


    {{-- Only show action cards that can actually work for this campaign --}}
    @if($canTest || $canSchedule || $canResend)
        <div class="campaign-action-grid">

            @if($canTest)
                <div class="campaign-action-card">
                    <h4>Send a Test Email</h4>

                    <form method="POST"
                          action="{{ route('marketing.campaigns.test',$campaignId) }}"
                          id="campaignTestForm">

                        @csrf

                        <div class="form-group">
                            <label class="mc-label">Test Email</label>

                            <input name="test_emails"
                                   class="form-control mc-control"
                                   placeholder="you@example.com"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="mc-label">Type</label>

                            <select name="send_type"
                                    class="form-control mc-control">
                                <option value="html">HTML</option>
                                <option value="plaintext">Plain Text</option>
                            </select>
                        </div>

                        <button class="btn mc-btn mc-btn-primary"
                                id="sendTestBtn">
                            <i class="fa fa-paper-plane"></i>
                            Send Test
                        </button>
                    </form>
                </div>
            @endif


            @if($canSchedule)
                <div class="campaign-action-card">
                    <h4>Schedule a Send</h4>

                    <form method="POST"
                          action="{{ route('marketing.campaigns.schedule',$campaignId) }}"
                          id="campaignScheduleForm">

                        @csrf

                        <div class="form-group">
                            <label class="mc-label">Date & Time</label>

                            <input type="datetime-local"
                                   name="schedule_time"
                                   id="campaignScheduleTime"
                                   value="{{ $scheduleValue }}"
                                   step="900"
                                   class="form-control mc-control"
                                   required>
                        </div>

                        <label style="font-size:10px;">
                            <input type="checkbox"
                                   name="timewarp"
                                   value="1"
                                   class="mc-check mr-1">
                            Timewarp
                        </label>

                        <div class="mc-help mt-1">
                            Mailchimp schedules on :00, :15, :30 or :45.
                            Encore rounds up if needed.
                        </div>

                        <button class="btn mc-btn mc-btn-primary mt-2"
                                id="scheduleCampaignBtn">
                            <i class="fa fa-clock"></i>
                            Schedule
                        </button>
                    </form>
                </div>
            @endif


            @if($canResend)
                <div class="campaign-action-card">
                    <h4>Create Resend Draft</h4>

                    <form method="POST"
                          action="{{ route('marketing.campaigns.resend',$campaignId) }}">

                        @csrf

                        <div class="form-group">
                            <label class="mc-label">Recipients</label>

                            <select name="shortcut_type"
                                    class="form-control mc-control">
                                <option value="to_non_openers">
                                    Non-Openers
                                </option>

                                <option value="to_non_clickers">
                                    Non-Clickers
                                </option>

                                <option value="to_new_subscribers">
                                    New Subscribers
                                </option>

                                <option value="to_non_purchasers">
                                    Non-Purchasers
                                </option>
                            </select>
                        </div>

                        <button class="btn mc-btn mc-btn-light">
                            Create Draft
                        </button>
                    </form>
                </div>
            @endif

        </div>
    @endif


    @if(count($lifecycleOptions) > 0)
        <div class="campaign-edit-card mt-3">
            <div class="campaign-edit-head">
                <h3 class="mc-section-title">
                    Lifecycle
                </h3>

                <div class="mc-help">
                    Select one optional action, then click Save Campaign.
                </div>
            </div>

            <div class="campaign-edit-body">

                <div class="campaign-lifecycle-grid">

                    @if($isEditable)
                        <label class="campaign-life-radio">
                            <input type="radio"
                                   name="lifecycle_action"
                                   value=""
                                   form="campaignSaveForm"
                                   checked>

                            <span>
                                Save changes only
                            </span>
                        </label>
                    @endif


                    @foreach($lifecycleOptions as $actionValue => $actionLabel)

                        <label class="campaign-life-radio">
                            <input type="radio"
                                   name="lifecycle_action"
                                   value="{{ $actionValue }}"
                                   form="campaignSaveForm">

                            <span>
                                {{ $actionLabel }}
                            </span>
                        </label>

                    @endforeach

                </div>

            </div>
        </div>
    @endif


    <div class="campaign-bottom-actions">

        <a href="{{ route('marketing.campaigns.index') }}"
           class="btn mc-btn mc-btn-light"
           style="min-width:120px;">
            Cancel
        </a>


        @if($canDelete)
            <button type="button"
                    class="btn mc-btn mc-btn-danger"
                    style="min-width:120px;"
                    data-toggle="modal"
                    data-target="#deleteCampaignModal">
                Delete Campaign
            </button>
        @endif


        @if($isEditable || count($lifecycleOptions) > 0)
            <button type="submit"
                    form="campaignSaveForm"
                    class="btn mc-btn mc-btn-primary"
                    id="saveCampaignBtn"
                    style="min-width:120px;"
                    {{ !$isEditable && count($lifecycleOptions) > 0 ? 'disabled' : '' }}>
                <i class="fa fa-save"></i>
                Save Campaign
            </button>
        @endif

    </div>
</div>


@if($canDelete)
    <div class="modal fade mc-modal"
         id="deleteCampaignModal"
         tabindex="-1">

        <div class="modal-dialog modal-sm modal-dialog-centered">

            <form method="POST"
                  action="{{ route('marketing.campaigns.destroy',$campaignId) }}"
                  class="modal-content">

                @csrf
                @method('DELETE')

                <input type="hidden"
                       name="campaign_title"
                       value="{{ $settings['title'] ?? '' }}">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Delete Campaign
                    </h5>

                    <button type="button"
                            class="close"
                            data-dismiss="modal">
                        &times;
                    </button>
                </div>

                <div class="modal-body">
                    <div class="mc-help mb-2">
                        Type the exact campaign name to confirm:
                    </div>

                    <strong>
                        {{ $settings['title'] ?? '' }}
                    </strong>

                    <input name="confirm_text"
                           class="form-control mc-control mt-2"
                           required>
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn mc-btn mc-btn-light"
                            data-dismiss="modal">
                        Cancel
                    </button>

                    <button class="btn mc-btn mc-btn-danger">
                        Delete
                    </button>
                </div>

            </form>
        </div>
    </div>
@endif


<script>
(function(){

    var audienceSegmentBase = @json(url('/marketing/audiences'));

    var initialVisualHtml = @json($visualHtml);
    var initialPlainText = @json($plainText);

    var htmlDirty = false;


    function escapeHtml(value){
        return String(value || '')
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;')
            .replace(/'/g,'&#039;');
    }


    function currentVisualHtml(){

        var currentHtml = $('#campaignHtmlEditor').val();

        if(htmlDirty && currentHtml){
            return currentHtml;
        }

        if(initialVisualHtml){
            return initialVisualHtml;
        }

        if(currentHtml){
            return currentHtml;
        }

        var plain = $('#campaignPlainTextEditor').val() || initialPlainText;

        return '<div style="font-family:Arial,sans-serif;padding:30px;white-space:pre-wrap;color:#222;">'
            + escapeHtml(plain || 'No campaign content available.')
            + '</div>';
    }


    function renderVisualPreview(){

        var frame = document.getElementById('campaignInlinePreview');

        if(frame){
            frame.srcdoc = currentVisualHtml();
        }
    }


    renderVisualPreview();


    $(document).on(
        'click',
        '.campaign-content-tab',
        function(){

            var target = $(this).data('target');

            $('.campaign-content-tab')
                .removeClass('active');

            $(this)
                .addClass('active');

            $('.campaign-content-panel')
                .removeClass('active');

            $('.campaign-content-panel[data-panel="'+target+'"]')
                .addClass('active');

            if(target === 'visual'){
                renderVisualPreview();
            }
        }
    );


    $('#campaignHtmlEditor').on(
        'input',
        function(){
            htmlDirty = true;
        }
    );


    $('#editCampaignAudience').on(
        'change',
        function(){

            var listId = $(this).val();

            var $select = $('#editCampaignSegment')
                .html('<option value="">Entire Audience</option>');

            if(!listId){
                return;
            }

            $.get(
                audienceSegmentBase+'/'+listId+'/segments/options'
            ).done(
                function(res){

                    (res.segments || []).forEach(
                        function(segment){

                            $('<option>',{
                                value:segment.id,
                                text:segment.name
                            }).appendTo($select);
                        }
                    );
                }
            );
        }
    );


    $('#campaignTestForm').on(
        'submit',
        function(){

            $('#sendTestBtn')
                .prop('disabled',true)
                .html(
                    '<i class="fa fa-spinner fa-spin"></i> Sending...'
                );
        }
    );


    $('#campaignScheduleForm').on(
        'submit',
        function(){

            $('#scheduleCampaignBtn')
                .prop('disabled',true)
                .html(
                    '<i class="fa fa-spinner fa-spin"></i> Scheduling...'
                );
        }
    );


    function snapQuarter(value){

        if(!value){
            return value;
        }

        var d = new Date(value);

        if(isNaN(d.getTime())){
            return value;
        }

        d.setSeconds(0,0);

        var m = d.getMinutes();
        var r = m % 15;

        if(r !== 0){
            d.setMinutes(m + (15-r));
        }

        function p(n){
            return String(n).padStart(2,'0');
        }

        return d.getFullYear()
            + '-' + p(d.getMonth()+1)
            + '-' + p(d.getDate())
            + 'T' + p(d.getHours())
            + ':' + p(d.getMinutes());
    }


    $('#campaignScheduleTime').on(
        'change',
        function(){
            $(this).val(
                snapQuarter(
                    $(this).val()
                )
            );
        }
    );


    $('input[name="lifecycle_action"][form="campaignSaveForm"]').on(
        'change',
        function(){

            @if(!$isEditable)
                $('#saveCampaignBtn')
                    .prop(
                        'disabled',
                        !$('input[name="lifecycle_action"]:checked').val()
                    );
            @endif
        }
    );


    $('#campaignSaveForm').on(
        'submit',
        function(e){

            var lifecycleAction =
                $('input[name="lifecycle_action"]:checked').val() || '';

            if(lifecycleAction === 'send'){
                if(!confirm('Send this campaign now?')){
                    e.preventDefault();
                    return;
                }
            }

            if(lifecycleAction === 'cancel'){
                if(!confirm('Request Mailchimp to stop this campaign delivery?')){
                    e.preventDefault();
                    return;
                }
            }

            $('#saveCampaignBtn')
                .prop('disabled',true)
                .html(
                    '<i class="fa fa-spinner fa-spin"></i> Saving...'
                );
        }
    );

})();
</script>

@endsection
