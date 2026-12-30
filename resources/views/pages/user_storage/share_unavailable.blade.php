@extends('pages.user_storage.partials.share_layout')

@section('title', 'Encore Cloud | Link unavailable')

@section('status')
    <span class="pill neutral"><svg class="icon" aria-hidden="true"><use href="#i-lock"/></svg>Link unavailable</span>
@endsection

@section('content')
    <div class="locked-wrap">
        <section class="panel locked" aria-labelledby="unavailableTitle">
            <div class="type-icon large folder"><svg class="icon" aria-hidden="true"><use href="#i-alert"/></svg></div>
            <div class="eyebrow">Secure file sharing</div>
            <h1 id="unavailableTitle">Sharing link unavailable</h1>
            <p>This link may have expired, been revoked, or you may not have permission to access it. Contact the person who shared it with you.</p>
            <p class="lock-note"><svg class="icon" aria-hidden="true"><use href="#i-shield"/></svg>Encore Cloud protects access to shared files.</p>
        </section>
    </div>
@endsection
