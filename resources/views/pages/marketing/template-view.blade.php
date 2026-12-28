@extends('layouts.app', ['activePage' => 'Marketing Templates', 'titlePage' => __('Template Preview')])

@section('order-header')
    <span>{{ $template['name'] ?? 'Template Preview' }}</span>
@endsection

@section('back-btn')
    <a href="{{ route('marketing.templates.index') }}" class="home-btn-color" title="Back to Email Templates">BACK TO EMAIL TEMPLATES</a>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

@php
    $shareUrl = $template['share_url'] ?? null;
    $thumbnail = $template['thumbnail'] ?? null;
    $sections = $defaultContent['sections'] ?? [];
@endphp

<div class="mc-page mc-page-wide">
    <div class="mc-topline">
        <div>
            <div class="mc-panel-title">Visual Template Preview</div>
            <div class="mc-panel-sub">Template ID: {{ $templateId }} · {{ $template['type'] ?? 'user' }} · {{ !empty($template['responsive']) ? 'Responsive' : 'Standard' }}</div>
        </div>
        @if($shareUrl)
            <a href="{{ $shareUrl }}" target="_blank" class="btn mc-btn mc-btn-primary"><i class="fa fa-external-link"></i> Open Mailchimp Preview</a>
        @endif
    </div>

    <div class="mc-card">
        <div class="mc-card-body p-0">
            @if($shareUrl)
                <iframe src="{{ $shareUrl }}" class="mc-template-preview-frame" title="{{ $template['name'] ?? 'Template Preview' }}"></iframe>
                <div class="mc-help p-2">If Mailchimp blocks iframe embedding, use “Open Mailchimp Preview” above.</div>
            @elseif($thumbnail)
                <div style="padding:20px;text-align:center;background:#f7f7f7;">
                    <img src="{{ $thumbnail }}" alt="{{ $template['name'] ?? 'Template' }}" style="max-width:100%;height:auto;box-shadow:0 2px 12px rgba(0,0,0,.08);">
                </div>
            @elseif(count($sections))
                <div style="padding:20px;max-width:900px;margin:auto;background:#fff;">
                    @foreach($sections as $name => $content)
                        <section style="margin-bottom:14px;">{!! $content !!}</section>
                    @endforeach
                </div>
            @else
                <div class="mc-empty">Mailchimp did not return a share URL, thumbnail, or previewable default content for this template.</div>
            @endif
        </div>
    </div>
</div>
@endsection
