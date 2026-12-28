@extends('layouts.app', ['activePage' => 'Marketing Campaigns', 'titlePage' => __('Create Campaign')])

@section('content')
@include('pages.marketing.partials.styles')

<div class="marketing-content">
    @include('pages.marketing.partials.alerts')
    @if($error)<div class="alert alert-warning" style="font-size:11px;">{{ $error }}</div>@endif

    <div class="marketing-toolbar">
        <div><h3>Create Campaign</h3><div class="marketing-subtitle">Choose audience, optional segment, template and sender details.</div></div>
        <a href="{{ route('marketing.campaigns.index') }}" class="btn btn-sm btn-outline-secondary" style="font-size:11px;">Back to Campaigns</a>
    </div>

    <form method="POST" action="{{ route('marketing.campaigns.store') }}">
        @csrf
        <div class="marketing-grid-2">
            <div>
                <div class="marketing-panel">
                    <div class="marketing-panel-title">1. Audience</div>
                    <div class="form-group">
                        <label class="marketing-form-label">Audience *</label>
                        <select name="audience_id" class="form-control form-control-sm marketing-form-control" required>
                            @foreach($audiences as $audience)
                                <option value="{{ $audience['id'] }}" {{ old('audience_id', $selectedAudienceId) == $audience['id'] ? 'selected' : '' }}>{{ $audience['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label class="marketing-form-label">Saved Segment</label>
                        <select name="segment_id" class="form-control form-control-sm marketing-form-control">
                            <option value="">Entire Audience</option>
                            @foreach($segments as $segment)
                                <option value="{{ $segment['id'] }}" {{ old('segment_id') == $segment['id'] ? 'selected' : '' }}>{{ $segment['name'] }} ({{ $segment['member_count'] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="marketing-panel">
                    <div class="marketing-panel-title">2. Campaign Details</div>
                    <div class="form-group"><label class="marketing-form-label">Internal Campaign Title *</label><input type="text" name="title" value="{{ old('title') }}" class="form-control form-control-sm marketing-form-control" required></div>
                    <div class="form-group"><label class="marketing-form-label">Subject Line *</label><input type="text" name="subject_line" value="{{ old('subject_line') }}" class="form-control form-control-sm marketing-form-control" required></div>
                    <div class="form-group mb-0"><label class="marketing-form-label">Preview Text</label><input type="text" name="preview_text" value="{{ old('preview_text') }}" class="form-control form-control-sm marketing-form-control"></div>
                </div>
            </div>

            <div>
                <div class="marketing-panel">
                    <div class="marketing-panel-title">3. Sender</div>
                    <div class="form-group"><label class="marketing-form-label">From Name *</label><input type="text" name="from_name" value="{{ old('from_name', config('app.name')) }}" class="form-control form-control-sm marketing-form-control" required></div>
                    <div class="form-group mb-0"><label class="marketing-form-label">Reply-To Email *</label><input type="email" name="reply_to" value="{{ old('reply_to') }}" class="form-control form-control-sm marketing-form-control" required></div>
                </div>

                <div class="marketing-panel">
                    <div class="marketing-panel-title">4. Content</div>
                    <div class="form-group">
                        <label class="marketing-form-label">Mailchimp Template</label>
                        <select name="template_id" class="form-control form-control-sm marketing-form-control">
                            <option value="">No saved template</option>
                            @foreach($templates as $template)
                                <option value="{{ $template['id'] }}" {{ old('template_id') == $template['id'] ? 'selected' : '' }}>{{ $template['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0"><label class="marketing-form-label">Optional HTML Override</label><textarea name="html" rows="9" class="form-control marketing-code" placeholder="Leave blank to use the selected Mailchimp template.">{{ old('html') }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="text-right"><button class="btn btn-sm btn-dark" style="font-size:11px;"><i class="fa fa-save mr-1"></i> Create Draft Campaign</button></div>
    </form>
</div>
@endsection
