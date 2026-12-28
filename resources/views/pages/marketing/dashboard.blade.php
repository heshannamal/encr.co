@extends('layouts.app', ['activePage' => 'Marketing Dashboard', 'titlePage' => __('Marketing Dashboard')])

@section('order-header')
    <span>Marketing Dashboard</span>
@endsection


@section('content')
@include('pages.marketing.partials.styles')

@php
    $audience = $data['audience'] ?? [];
    $campaigns = $data['campaigns'] ?? [];
    $segments = $data['segments'] ?? [];
    $customers = $data['customers'] ?? [];
    $audienceId = $data['audienceId'] ?? null;

    $normalizeRate = function ($value) {
        $value = (float) $value;
        return $value > 0 && $value <= 1 ? $value * 100 : $value;
    };
@endphp

<div class="mc-page mc-page-wide">

    @if($data['error'])
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">
            {{ $data['error'] }}
        </div>
    @endif

    <div class="mc-topline">
        <div class="mc-intro">Your audience, segments and campaign performance at a glance.</div>

        <a href="{{ route('marketing.campaigns.index', ['create' => 1]) }}" class="btn mc-btn mc-btn-primary">
            <i class="fa fa-plus"></i> Create Campaign
        </a>
    </div>

    <div class="mc-connect">
        <div class="mc-connect-brand">
            <div class="mc-connect-logo">
                <i class="fab fa-mailchimp"></i>
                <span>mailchimp</span>
            </div>

            <div class="mc-connect-state">
                <div><strong><i class="fa fa-circle" style="font-size:6px;"></i> Connected</strong></div>
                <div>Last checked: {{ optional($data['checkedAt'] ?? null)->format('M d, Y, h:i A') }}</div>
                @if(!empty($audience['name']))
                    <div>Audience: {{ $audience['name'] }}</div>
                @endif
            </div>
        </div>

        <span class="mc-badge success"><i class="fa fa-check-circle"></i> Mailchimp is connected</span>
    </div>

    <div class="mc-kpis">
        <div class="mc-kpi">
            <div class="mc-kpi-icon gray"><i class="fa fa-users"></i></div>
            <div>
                <div class="mc-kpi-label">Audience Contacts</div>
                <div class="mc-kpi-value">{{ number_format($data['contactCount'] ?? 0) }}</div>
            </div>
        </div>

        <div class="mc-kpi">
            <div class="mc-kpi-icon green"><i class="fa fa-address-card"></i></div>
            <div>
                <div class="mc-kpi-label">Subscribed</div>
                <div class="mc-kpi-value">{{ number_format($data['subscribedCount'] ?? 0) }}</div>
            </div>
        </div>

        <div class="mc-kpi">
            <div class="mc-kpi-icon blue"><i class="fa fa-envelope"></i></div>
            <div>
                <div class="mc-kpi-label">Recent Open Rate</div>
                <div class="mc-kpi-value">{{ number_format($normalizeRate($data['recentOpenRate'] ?? 0), 1) }}%</div>
            </div>
        </div>

        <div class="mc-kpi">
            <div class="mc-kpi-icon orange"><i class="fa fa-envelope-open"></i></div>
            <div>
                <div class="mc-kpi-label">Recent Click Rate</div>
                <div class="mc-kpi-value">{{ number_format($normalizeRate($data['recentClickRate'] ?? 0), 1) }}%</div>
            </div>
        </div>
    </div>

    <div class="mc-dashboard-grid">
        <div class="mc-dashboard-card">
            <div class="mc-dashboard-card-head">
                <div>
                    <div class="mc-dashboard-card-title">Recent Campaigns</div>
                    <div class="mc-dashboard-card-sub">Track the latest email campaigns.</div>
                </div>
                <a href="{{ route('marketing.campaigns.index') }}" class="mc-view-all">View All <i class="fa fa-long-arrow-right"></i></a>
            </div>

            <div class="table-responsive">
                <table class="table mc-table">
                    <thead>
                    <tr>
                        <th>Campaign</th>
                        <th>Status</th>
                        <th class="text-right">Recipients</th>
                        <th class="text-right">Open</th>
                        <th class="text-right">Click</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($campaigns as $campaign)
                        @php
                            $report = $campaign['_report'] ?? [];
                            $openRate = $normalizeRate(data_get($report, 'opens.open_rate', 0));
                            $clickRate = $normalizeRate(data_get($report, 'clicks.click_rate', 0));
                        @endphp
                        <tr>
                            <td>
                                <a class="mc-link" target="_blank" href="{{ route('marketing.campaigns.edit', $campaign['id']) }}">
                                    {{ data_get($campaign, 'settings.title', 'Untitled') }}
                                </a>
                            </td>
                            <td><span class="mc-badge {{ $campaign['status'] ?? 'neutral' }}">{{ ucfirst($campaign['status'] ?? '-') }}</span></td>
                            <td class="text-right">{{ number_format($campaign['emails_sent'] ?? data_get($campaign, 'recipients.recipient_count', 0)) }}</td>
                            <td class="text-right">{{ number_format($openRate, 1) }}%</td>
                            <td class="text-right">{{ number_format($clickRate, 1) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="mc-empty">No campaigns yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mc-dashboard-card">
            <div class="mc-dashboard-card-head">
                <div>
                    <div class="mc-dashboard-card-title">Recent Segments</div>
                    <div class="mc-dashboard-card-sub">Target groups in your audience.</div>
                </div>
                <a href="{{ route('marketing.audiences.index', ['audience_id' => $audienceId]) }}" class="mc-view-all">View All <i class="fa fa-long-arrow-right"></i></a>
            </div>

            <div class="table-responsive">
                <table class="table mc-table">
                    <thead>
                    <tr>
                        <th>Segment</th>
                        <th>Type</th>
                        <th class="text-right">Members</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($segments as $segment)
                        <tr>
                            <td>
                                <a class="mc-link" target="_blank" href="{{ route('marketing.segments.edit', [$audienceId, $segment['id']]) }}">
                                    {{ $segment['name'] ?? '-' }}
                                </a>
                            </td>
                            <td><span class="mc-badge {{ ($segment['type'] ?? '') === 'static' ? 'static' : 'neutral' }}">{{ ucfirst($segment['type'] ?? '-') }}</span></td>
                            <td class="text-right">{{ number_format($segment['member_count'] ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="mc-empty">No segments created</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mc-dashboard-card">
        <div class="mc-dashboard-card-head">
            <div>
                <div class="mc-dashboard-card-title">Recent Customers</div>
                <div class="mc-dashboard-card-sub">Recently added or updated contacts.</div>
            </div>
            <a href="{{ route('marketing.contacts.index', ['audience_id' => $audienceId]) }}" class="mc-view-all">View All <i class="fa fa-long-arrow-right"></i></a>
        </div>

        <div class="table-responsive">
            <table class="table mc-table">
                <thead>
                <tr>
                    <th>Email</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Platform</th>
                    <th>Sport</th>
                    <th>Status</th>
                    <th>Rating</th>
                    <th>Engagement</th>
                    <th>Last Changed</th>
                </tr>
                </thead>
                <tbody>
                @forelse($customers as $member)
                    @php
                        $memberHash = $member['id'] ?? md5(strtolower($member['email_address'] ?? ''));
                        $mf = $member['merge_fields'] ?? [];
                        $name = trim(($mf['FNAME'] ?? '') . ' ' . ($mf['LNAME'] ?? ''));
                        $open = $normalizeRate(data_get($member, 'stats.avg_open_rate', 0));
                        $click = $normalizeRate(data_get($member, 'stats.avg_click_rate', 0));
                    @endphp
                    <tr>
                        <td>
                            <a class="mc-link" target="_blank" href="{{ route('marketing.contacts.edit', [$memberHash, 'audience_id' => $audienceId]) }}">
                                {{ $member['email_address'] ?? '-' }}
                            </a>
                        </td>
                        <td>{{ $name ?: '-' }}</td>
                        <td>{{ $mf['TYPE'] ?? '-' }}</td>
                        <td>{{ $mf['PLATFORM'] ?? '-' }}</td>
                        <td>{{ $mf['SPORT'] ?? '-' }}</td>
                        <td><span class="mc-badge {{ $member['status'] ?? 'neutral' }}">{{ ucfirst($member['status'] ?? '-') }}</span></td>
                        <td>{{ $member['member_rating'] ?? 0 }}/5</td>
                        <td>O {{ number_format($open, 1) }}% · C {{ number_format($click, 1) }}%</td>
                        <td>{{ !empty($member['last_changed']) ? \Carbon\Carbon::parse($member['last_changed'])->format('m/d/Y') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="mc-empty">No customers found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
