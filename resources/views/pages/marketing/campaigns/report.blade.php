@extends('layouts.app', ['activePage' => 'Marketing Campaigns', 'titlePage' => __('Campaign Report')])

@section('content')
@include('pages.marketing.partials.styles')

<div class="marketing-content">
    <div class="marketing-toolbar">
        <div><h3>{{ $report['campaign_title'] ?? 'Campaign Report' }}</h3><div class="marketing-subtitle">{{ $report['subject_line'] ?? '' }}</div></div>
        <a href="{{ route('marketing.campaigns.index') }}" class="btn btn-sm btn-outline-secondary" style="font-size:11px;">Back to Campaigns</a>
    </div>

    <div class="marketing-kpis">
        <div class="marketing-kpi"><div class="label">Emails Sent</div><div class="value">{{ number_format($report['emails_sent'] ?? 0) }}</div></div>
        <div class="marketing-kpi"><div class="label">Open Rate</div><div class="value">{{ number_format(data_get($report, 'opens.open_rate', 0) * 100, 1) }}%</div><div class="hint">{{ number_format(data_get($report, 'opens.unique_opens', 0)) }} unique opens</div></div>
        <div class="marketing-kpi"><div class="label">Click Rate</div><div class="value">{{ number_format(data_get($report, 'clicks.click_rate', 0) * 100, 1) }}%</div><div class="hint">{{ number_format(data_get($report, 'clicks.unique_clicks', 0)) }} unique clicks</div></div>
        <div class="marketing-kpi"><div class="label">Unsubscribed</div><div class="value">{{ number_format($report['unsubscribed'] ?? 0) }}</div><div class="hint">Bounces: {{ number_format(data_get($report, 'bounces.hard_bounces', 0) + data_get($report, 'bounces.soft_bounces', 0)) }}</div></div>
    </div>

    <div class="marketing-grid-2">
        <div class="marketing-panel">
            <div class="marketing-panel-title">Delivery</div>
            <table class="table marketing-table mb-0"><tbody>
                <tr><td>Sent</td><td class="text-right">{{ number_format($report['emails_sent'] ?? 0) }}</td></tr>
                <tr><td>Hard Bounces</td><td class="text-right">{{ number_format(data_get($report, 'bounces.hard_bounces', 0)) }}</td></tr>
                <tr><td>Soft Bounces</td><td class="text-right">{{ number_format(data_get($report, 'bounces.soft_bounces', 0)) }}</td></tr>
                <tr><td>Abuse Reports</td><td class="text-right">{{ number_format($report['abuse_reports'] ?? 0) }}</td></tr>
            </tbody></table>
        </div>
        <div class="marketing-panel">
            <div class="marketing-panel-title">E-commerce</div>
            <table class="table marketing-table mb-0"><tbody>
                <tr><td>Orders</td><td class="text-right">{{ number_format(data_get($report, 'ecommerce.total_orders', 0)) }}</td></tr>
                <tr><td>Revenue</td><td class="text-right">${{ number_format(data_get($report, 'ecommerce.total_revenue', 0), 2) }}</td></tr>
                <tr><td>Average Order</td><td class="text-right">${{ number_format(data_get($report, 'ecommerce.average_order_revenue', 0), 2) }}</td></tr>
            </tbody></table>
        </div>
    </div>
</div>
@endsection
