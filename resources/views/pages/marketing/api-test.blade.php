@extends('layouts.app', ['activePage' => 'Marketing Dashboard', 'titlePage' => __('Mailchimp API Test')])

@section('order-header')
    <span>Mailchimp API Test</span>
@endsection

@section('back-btn')
    <a href="{{ route('marketing.dashboard') }}" class="home-btn-color" title="Back to Marketing">BACK TO MARKETING</a>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page">
    <div class="alert alert-info py-2" style="font-size:10px;border-radius:2px;">
        These checks use GET-only Mailchimp Marketing API calls. They verify authentication and reads without changing Mailchimp data.
    </div>

    <div class="mc-card">
        <div class="mc-card-head">
            <div class="mc-section-title">Read-only Diagnostics</div>
            <div class="mc-section-sub">Use this page first when testing from localhost or staging.</div>
        </div>

        <div class="table-responsive">
            <table class="table mc-table">
                <thead><tr><th>Check</th><th>Status</th><th>Result</th></tr></thead>
                <tbody>
                @foreach($tests as $test)
                    <tr>
                        <td><strong>{{ $test['name'] }}</strong></td>
                        <td>
                            <span class="{{ $test['success'] ? 'mc-api-ok' : 'mc-api-error' }}">
                                {{ $test['success'] ? 'PASS' : 'FAIL' }}
                            </span>
                        </td>
                        <td>
                            @if($test['success'])
                                <pre class="mc-code mb-0" style="white-space:pre-wrap;max-height:170px;overflow:auto;">{{ json_encode($test['result'], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
                            @else
                                <span class="text-danger">{{ $test['message'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mc-card">
        <div class="mc-card-head">
            <div class="mc-section-title">Safe Campaign Delivery Test</div>
            <div class="mc-section-sub">Open a draft campaign and use its “Send Test Email” action. Do not use “Send Now” for development testing.</div>
        </div>
        <div class="mc-card-body">
            <a href="{{ route('marketing.campaigns.index', ['status'=>'save']) }}" class="btn mc-btn mc-btn-primary" target="_blank">
                Open Draft Campaigns
            </a>
        </div>
    </div>
</div>
@endsection
