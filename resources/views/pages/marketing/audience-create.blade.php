@extends('layouts.app', ['activePage' => 'Marketing Audiences', 'titlePage' => __('Create Audience')])
@section('order-header')
    <span>Create New Audience</span>
@endsection
@section('content')
@include('pages.marketing.partials.styles')
<style>
.audience-create .mc-panel {margin-bottom:14px;}
.audience-create .audience-panel-body {padding:12px;}
.audience-create .form-group {margin-bottom:12px;}
.audience-create label {display:block;font-size:10px;margin-bottom:5px;font-weight:400;}
.audience-create small {display:block;font-size:9px;color:#888;margin-top:5px;}
.audience-create textarea.mc-control {height:auto;min-height:64px;}
.audience-create .audience-check {display:flex;align-items:flex-start;gap:8px;margin-bottom:14px;}
.audience-create .audience-check input {margin-top:2px;}
.audience-create .audience-check label {margin:0;}
.audience-create .audience-actions {display:flex;justify-content:flex-end;gap:8px;padding:4px 0 16px;}
</style>
<div class="mc-page mc-page-wide audience-create">
    <div class="mb-2"><a class="mc-link" href="{{ route('marketing.audiences.index') }}"><i class="fa fa-arrow-left"></i> Back to Audiences &amp; Segments</a></div>
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('marketing.audiences.store') }}" id="audienceCreateForm">
        @csrf
        <section class="mc-panel"><div class="mc-panel-head"><div class="mc-panel-title">Audience Info</div></div><div class="audience-panel-body">
            @foreach([
                ['name','Audience name','text','','Your subscribers will see this name.'],
                ['from_email','From email address','email',config('mail.from.address'),'The email address subscribers can reply to.'],
                ['from_name','From name','text',config('mail.from.name'),'Use a name your subscribers recognize.']
            ] as [$key,$label,$type,$default,$help])
                <div class="form-group"><label for="aud_{{ $key }}">{{ $label }}</label><input id="aud_{{ $key }}" class="form-control mc-control" name="{{ $key }}" type="{{ $type }}" value="{{ old($key,$default) }}" required><small>{{ $help }}</small></div>
            @endforeach
            <div class="form-group"><label for="permission_reminder">Remind people how they signed up to your audience</label><textarea id="permission_reminder" class="form-control mc-control" name="permission_reminder" rows="4" maxlength="500" required placeholder="Write a short reminder about how recipients joined your audience.">{{ old('permission_reminder') }}</textarea><small>This reminder appears in your email footer.</small></div>
            <div class="row"><div class="col-md-8 form-group"><label>Default subject (optional)</label><input class="form-control mc-control" name="subject" value="{{ old('subject') }}" maxlength="150"></div><div class="col-md-4 form-group"><label>Language code</label><input class="form-control mc-control" name="language" value="{{ old('language','en') }}" maxlength="10" required></div></div>
        </div></section>
        <section class="mc-panel"><div class="mc-panel-head"><div class="mc-panel-title">Contact information</div></div><div class="audience-panel-body"><p class="text-muted">This information identifies your organization in campaign footers.</p>
            <div class="row">
            @foreach([
                ['company','Company / Organization','Encore Group',12,true],
                ['address1','Company address line 1','891 4th St',6,true],
                ['address2','Address line 2','',6,false],
                ['city','City','San Rafael',4,true],
                ['state','State / Province / Region','CA',4,true],
                ['zip','ZIP / Postal code','94901',4,true],
                ['country','Country (2-letter code)','US',6,true],
                ['phone','Phone number','+18885014999',6,false]
            ] as [$key,$label,$default,$width,$required])
                <div class="col-md-{{ $width }} form-group"><label for="aud_{{ $key }}">{{ $label }} @unless($required)<small class="d-inline">Optional</small>@endunless</label><input id="aud_{{ $key }}" class="form-control mc-control" name="{{ $key }}" value="{{ old($key,$default) }}" {{ $required ? 'required' : '' }} @if($key === 'country') maxlength="2" @endif></div>
            @endforeach
            </div>
        </div></section>
        <section class="mc-panel"><div class="mc-panel-head"><div class="mc-panel-title">Form settings</div></div><div class="audience-panel-body">
            @foreach([['double_optin','Enable double opt-in','Send contacts an opt-in confirmation email when they subscribe.'],['marketing_permissions','Enable GDPR fields','Include marketing permission fields in signup forms.']] as [$key,$label,$help])
                <div class="audience-check"><input class="mc-check" type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1" {{ old($key) ? 'checked' : '' }}><div><label for="{{ $key }}">{{ $label }}</label><small>{{ $help }}</small></div></div>
            @endforeach
        </div></section>
        <section class="mc-panel"><div class="mc-panel-head"><div class="mc-panel-title">Notifications</div></div><div class="audience-panel-body">
            <input type="hidden" name="notification_email" id="notificationEmail" value="{{ old('notification_email','neil@encorebrand.com') }}">
            <p>Sent to <span id="notificationDisplay">{{ old('notification_email','neil@encorebrand.com') }}</span> <button type="button" class="btn btn-link p-0 ml-2" data-toggle="modal" data-target="#notificationModal">Edit</button></p>
            @foreach([['notify_subscribe','Subscribe notifications','Notify me when a contact subscribes.'],['notify_unsubscribe','Unsubscribe notifications','Notify me when a contact unsubscribes.']] as [$key,$label,$help])
                <div class="audience-check"><input class="mc-check" type="checkbox" id="{{ $key }}" name="{{ $key }}" value="1" {{ old($key) ? 'checked' : '' }}><div><label for="{{ $key }}">{{ $label }}</label><small>{{ $help }}</small></div></div>
            @endforeach
        </div></section>
        <div class="audience-actions"><button type="submit" id="createAudienceSubmit" class="btn mc-btn mc-btn-primary">Create audience</button> <a href="{{ route('marketing.audiences.index') }}" class="btn mc-btn mc-btn-light">Cancel</a></div>
    </form>
</div>
<div class="modal fade mc-modal" id="notificationModal" tabindex="-1" role="dialog" aria-labelledby="notificationTitle"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="notificationTitle">Edit email address</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <form id="notificationForm"><div class="modal-body"><p>You can edit the email address that will receive notifications about this audience.</p><label for="notificationDraft">New email address</label><input type="email" id="notificationDraft" class="form-control mc-control" required><small>This email will receive subscription activity notifications.</small></div><div class="modal-footer"><button type="button" class="btn mc-btn mc-btn-light" data-dismiss="modal">Cancel</button><button class="btn mc-btn mc-btn-primary" type="submit">Save</button></div></form>
</div></div></div>
<script>
$(function(){
    $('#notificationModal').on('show.bs.modal',function(){ $('#notificationDraft').val($('#notificationEmail').val()); });
    $('#notificationForm').on('submit',function(e){ e.preventDefault(); var email=$('#notificationDraft').val().trim(); $('#notificationEmail').val(email); $('#notificationDisplay').text(email); $('#notificationModal').modal('hide'); });
    $('#audienceCreateForm').on('submit',function(){ $('#createAudienceSubmit').prop('disabled',true).text('Creating...'); });
});
</script>
@endsection