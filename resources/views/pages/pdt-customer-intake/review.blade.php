@extends('layouts.app',['activePage'=>'pdt_design_requests','titlePage'=>__('Customer Design Request')])
@section('order-header')<span>Customer Design Request</span>@endsection
@section('back-btn')<a class="home-btn-color" href="{{ route('pdt.design-requests.index') }}">BACK</a>@endsection
@section('back-btn-Mobile')<a class="home-btn-color" href="{{ route('pdt.design-requests.index') }}">BACK</a>@endsection
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/pdt-design-requests.css') }}?v=20261124-intake">
<link rel="stylesheet" href="{{ asset('assets/css/pdt-intake-review.css') }}?v=20261210-html-frame-fix">
<main class="pdt-requests-page intake-review-page">
@if($errors->any())<div class="pdt-request-error" role="alert">{{ $errors->first() }}</div>@endif
<header class="pdt-request-heading"><div><small>CUSTOMER REQUEST #{{ $intake->id }}</small><h1>{{ $intake->club }}</h1><p>Received {{ $intake->created_at->format('M d, Y · H:i') }}</p></div><div class="intake-heading-actions">@if(Gate::check('manage activities'))<button type="button" id="add_new_activity" class="pdt-request-primary">Add activity</button>@endif @if(Gate::check('send pdt inquiry emails'))<button type="button" class="pdt-request-primary" data-compose-inquiry-email>Email customer</button>@endif @if(!$intake->design_request_id && Gate::check('view pdt customer requests') && Gate::check('create pdt design requests'))<button type="button" class="pdt-request-primary" data-open-forward-modal>Request a design</button>@elseif($intake->design_request_id)<a class="pdt-request-primary" href="{{ route('pdt.design-requests.show',$intake->design_request_id) }}">Open design request</a>@endif</div></header>
@if($projectTask)<p class="pdt-request-muted">Project task #{{ $projectTask->id }} · <a href="{{ route('projects.view',$projectTask->project_id) }}">Open project →</a></p>@endif

@if(($intake->details['source'] ?? '')==='sales_meeting')<div class="pdt-request-notice">Sales meeting request — contact this customer to arrange a one-on-one meeting. No meeting has been booked automatically.</div>@endif
<div class="intake-review-layout"><div class="intake-review-main">
@include('pages.pdt-customer-intake.partials.details')
</div><aside class="intake-review-sidebar">
<section class="pdt-request-card intake-timeline-card" data-inquiry-email-history data-email-url="{{ route('pdt.customer-intakes.emails',$intake) }}"><header><div><div class="intake-timeline-title-row"><h2>Request timeline</h2><span class="pdt-status pdt-status-{{ $intake->status==='forwarded'?'in_progress':'pending' }}">{{ $intake->status==='forwarded'?'Sent to design team':'Awaiting sales review' }}</span></div><p>Request updates and email activity.</p></div><button type="button" data-refresh-inquiry-emails title="Refresh timeline" aria-label="Refresh email history"><i class="fa fa-refresh" aria-hidden="true"></i></button></header><p data-email-mailbox-status class="intake-mailbox-status" role="status"></p><p data-email-history-status role="status">Loading email history…</p><ol class="intake-timeline" data-email-timeline></ol><button type="button" data-email-history-older hidden>Load older emails</button></section></aside></div>
@if(!$intake->design_request_id && Gate::check('view pdt customer requests') && Gate::check('create pdt design requests'))
<dialog id="intakeForwardModal" class="pdt-request-dialog intake-forward-modal" aria-labelledby="intakeForwardTitle"><header><h2 id="intakeForwardTitle">Request a design</h2><button type="button" data-close-forward-modal aria-label="Close request form">×</button></header><section class="intake-forward-card"><p>Review the brief, then select available PDT products for the design team.</p>
@if($requestedProducts->contains('has_model',false))<div class="intake-missing-notice"><strong>Some requested products have no active PDT model.</strong><ul>@foreach($requestedProducts->where('has_model',false) as $missing)<li>{{ $missing['name'] }}</li>@endforeach</ul>@if(Gate::check('view pdt tool'))<a href="{{ route('pdt.index') }}">Open PDT Models →</a>@endif</div>@endif
<form method="post" action="{{ route('pdt.customer-intakes.forward',$intake) }}">@csrf
<label>Request title<input name="title" maxlength="180" required value="{{ old('title',\Illuminate\Support\Str::limit($intake->club.' — design concepts',175,'')) }}" style="width:100%"></label>
<label for="intakeAssignedDesigner">Assign designer</label><select id="intakeAssignedDesigner" name="assigned_designer_id" required style="width:100%;padding:10px;border:1px solid #ccd9e2;border-radius:6px"><option value="">Select a designer</option>@foreach($designers as $designer)<option value="{{ $designer->id }}" @if(old('assigned_designer_id',$workflowSettings['default_designer_id']) == $designer->id) selected @endif>{{ $designer->name }}</option>@endforeach</select>@if($designers->isEmpty())<p class="pdt-request-error">No active designers are configured.</p>@endif
<label style="margin-top:14px">Brief for designers<textarea name="brief" rows="10" maxlength="10000" style="width:100%;padding:10px;border:1px solid #ccd9e2;border-radius:6px">{{ old('brief',collect($intake->details['products'])->map(function($p){return $p['name'].' | Fabric: '.($p['fabric'] ?? '').' | Embellishment: '.($p['embellishment'] ?? '');})->implode("
")."

Colors: ".collect($intake->details['colors'])->map(function($c){return $c['role'].': '.$c['code'];})->implode(', ')."
Fonts: ".($intake->details['fonts'] ?? '')."
Style: ".($intake->details['style'] ?? '')."
Player names/numbers: ".($intake->details['names_numbers'] ?? '')."
Sponsors: ".($intake->details['sponsor_notes'] ?? '')."
Notes: ".($intake->details['notes'] ?? '')) }}</textarea></label>
<div class="pdt-request-product-options">@forelse($products as $product)<label><input type="checkbox" name="products[]" value="{{ $product->id }}" @if(in_array($product->id,old('products',[])) || (!old('_token') && in_array($product->product_id,array_column($intake->details['products'],'id')))) checked @endif> {{ $product->product->product_name ?? 'Product #'.$product->id }}</label>@empty<p>No active PDT models are available for the requested products.</p>@endforelse</div>
<div class="intake-forward-actions"><button type="submit" class="pdt-request-primary" @if($products->isEmpty()) disabled @endif>Request a design</button></div></form></section></dialog>
@if($errors->any())<script>document.addEventListener('DOMContentLoaded',()=>document.getElementById('intakeForwardModal')?.showModal());</script>@endif
@endif
@if($intake->design_request_id && $intake->designRequest && \App\Support\PdtDesignRequestAccess::request(auth()->user(),$intake->designRequest))
<dialog id="intakeAddedDesigns" class="pdt-request-dialog inquiry-email-view" aria-labelledby="intakeAddedDesignsTitle"><header><h2 id="intakeAddedDesignsTitle">Added designs</h2><button type="button" data-close-added-designs aria-label="Close designs">×</button></header><div class="intake-added-designs">
@foreach($intake->designRequest->items()->with('designs','product.product')->get() as $item)
<section><h3>{{ $item->product->product->product_name ?? 'Product #'.$item->pdt_product_id }}</h3><div class="intake-upload-grid">@forelse($item->designs as $design)<article class="intake-upload-card"><img src="{{ $design->preview_url }}" alt="{{ $design->name }}" loading="lazy"><strong>{{ $design->name }}</strong><small>{{ $design->pivot->design_status==='needs_redesign' ? 'Needs redesign' : 'Ready' }}</small></article>@empty<p>No designs added yet.</p>@endforelse</div></section>
@endforeach
</div></dialog>
@endif
<dialog id="inquiryEmailView" class="pdt-request-dialog inquiry-email-view" aria-labelledby="inquiryEmailViewTitle"><header><div class="inquiry-email-title-group"><span data-email-view-label class="inquiry-email-eyebrow">Email</span><h2 id="inquiryEmailViewTitle">Email</h2></div><button type="button" data-close-email-view aria-label="Close email">×</button></header><p data-email-view-meta></p><div class="inquiry-email-display-tools" data-email-html-tools hidden><div class="inquiry-email-view-tabs" role="group" aria-label="Email view"><button type="button" data-email-message-view aria-pressed="true">Message</button><button type="button" data-email-original-view aria-pressed="false" disabled>Original email</button></div><button type="button" data-email-load-images>Load images</button><span data-email-html-status role="status"></span></div><iframe data-email-html-frame title="Original email" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" hidden></iframe><pre data-email-view-body></pre><details data-email-full hidden><summary>Show full email</summary><pre></pre></details><footer><button type="button" data-email-view-reply class="pdt-request-primary" hidden>Reply to customer</button></footer></dialog>
@if(Gate::check('send pdt inquiry emails'))<dialog id="inquiryEmailCompose" class="pdt-request-dialog inquiry-email-compose" aria-labelledby="inquiryEmailComposeTitle"><form data-email-compose-form><header><h2 id="inquiryEmailComposeTitle">Email customer</h2><button type="button" data-close-email-compose aria-label="Close email composer">×</button></header><p>To: {{ $intake->email }}</p><p data-email-thread-note></p><p data-email-compose-status role="status" hidden></p><label for="inquiryReplyText">Message</label><textarea id="inquiryReplyText" name="message" rows="8" maxlength="10000" required></textarea><footer><button type="submit" class="pdt-request-primary">Send email</button></footer></form></dialog>@endif
</main>
@if(Gate::check('manage activities'))
<input type="hidden" id="loggedin_user_id" value="{{ auth()->id() }}">
@php
 $activityRoleId=\Spatie\Permission\Models\Role::where('name','Activity Users')->value('id');
 $activityUsers=\App\Models\User::select('id','name')->where('active',1)->whereJsonContains('role_id',(string)$activityRoleId)->orderBy('name')->get();
@endphp
@include('pages.settings.activity.add_new_activity',['users'=>$activityUsers])
<script>
$(function(){
 $('<input>',{type:'hidden',name:'pdt_inquiry_id',value:@json($intake->id)}).appendTo('#add_activity_form');
});
</script>
@endif
<script src="{{ asset('assets/js/pdt-inquiry-email-history.js') }}?v=20261210-html-frame-fix" defer></script>
@include('pages.pdt-customer-intake.partials.image-viewer')
<script src="{{ asset('assets/js/pdt-intake-review.js') }}?v=20261207" defer></script>@endsection
