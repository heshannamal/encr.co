@extends('layouts.app', ['activePage'=>'pdt_design_requests','titlePage'=>__('Design Concept Request')])
@section('order-header')
    <span class="pdt-page-title">Design Request</span>
@endsection
@section('content')
@php($pdtUser=auth()->user())
<link rel="stylesheet" href="{{ asset('assets/css/pdt-design-requests.css') }}?v=20261130-task-chat">
<main class="pdt-requests-page pdt-request-index">
    @if(session('status'))<div class="pdt-request-notice" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="pdt-request-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form method="get" class="pdt-request-filters pdt-studio-filters">
        <label class="pdt-search-field"><span class="pdt-sr-only">Search requests</span><input type="search" name="search" value="{{ request('search') }}" placeholder="Search by request name..." aria-label="Search requests"></label>
        <label><span class="pdt-sr-only">Status</span><select name="status" aria-label="Status"><option value="">All statuses</option>@foreach(['pending'=>'Pending','in_progress'=>'In progress','completed'=>'Completed'] as $key=>$value)<option value="{{ $key }}" @if(request('status')===$key) selected @endif>{{ $value }}</option>@endforeach</select></label>
        <button type="submit" class="pdt-request-primary"><i class="fa fa-filter" aria-hidden="true"></i> Apply Filters</button>
        <a class="pdt-reset" href="{{ route('pdt.design-requests.index') }}" aria-label="Reset filters" title="Reset filters"><i class="fa fa-refresh" aria-hidden="true"></i></a>
        @if($canCreate)<button type="button" class="pdt-request-primary pdt-new-request-button" data-open-request>+ New design request</button>@endif
    </form>
    <section aria-label="Design requests" class="pdt-request-table-wrap">
        <table class="pdt-request-table">
            <thead><tr><th>Created date</th><th>Request name</th><th>Requested by</th><th>Products</th><th>Designs</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($requests as $row)
            @if($row['type']==='customer')
                @php($intake=$row['model'])
                <tr class="pdt-summary-row">
                    <td data-label="Created">{{ $intake->created_at->format('M d, Y') }}</td>
                    <td data-label="Request" class="pdt-request-name"><strong>{{ $intake->club }}</strong><small> #{{ $intake->id }}</small><p><span class="pdt-status pdt-status-in_progress">{{ ($intake->details['source'] ?? '')==='sales_meeting'?'Sales meeting request':'Customer request' }}</span></p></td>
                    <td data-label="Requested by">{{ $intake->customer_name }}</td>
                    <td data-label="Products"><div class="pdt-table-products">@foreach($intake->details['products'] ?? [] as $product)<span>{{ $product['name'] }}</span>@endforeach</div></td>
                    <td data-label="Designs"><span class="pdt-design-count">{{ count($intake->details['designs'] ?? []) }}</span></td>
                    <td data-label="Status"><span class="pdt-status pdt-status-pending">{{ $intake->design_request_id?'Sent to designers':'Awaiting sales review' }}</span></td>
                    <td data-label="Action"><a class="pdt-view-request" title="Review customer request" href="{{ route('pdt.customer-intakes.show',$intake) }}">Review</a></td>
                </tr>
            @else
                @php($request=$row['model'])
                <tr class="pdt-summary-row" data-expand-request="pdt-request-{{ $request->id }}" tabindex="0" aria-haspopup="dialog" aria-controls="pdt-request-{{ $request->id }}" aria-label="View request {{ $request->title }}">
                    <td data-label="Created" class="pdt-date">{{ $request->created_at->format('M d, Y') }}</td>
                    <td data-label="Request" class="pdt-request-name"><button type="button" class="pdt-inline-title" data-toggle-request="pdt-request-{{ $request->id }}" aria-haspopup="dialog"><strong>{{ $request->title }}</strong></button><small>#{{ $request->id }}</small>@if($request->designer)<p>Designer: {{ $request->designer->name }}</p>@endif
@if($request->customer_intake_id)<span class="pdt-status pdt-status-in_progress">Customer request</span>@endif
@if($request->organization)<p>{{ $request->organization->organization_name }}</p>@endif
@if($request->brief)<p title="{{ $request->brief }}">{{ \Illuminate\Support\Str::limit($request->brief,100) }}</p>@endif</td>
                    <td data-label="Requested by">{{ $request->requester->name ?? 'Sales representative' }}</td>
                    <td data-label="Products"><div class="pdt-table-products">@foreach($request->items as $item)<span>{{ $item->product->product->product_name ?? 'Product #'.$item->pdt_product_id }}</span>@endforeach</div></td>
                    <td data-label="Designs"><span class="pdt-design-count">{{ $request->items->sum(function($item){return $item->designs->count();}) }}</span></td>
                    <td data-label="Status"><span class="pdt-status pdt-status-{{ $request->status }}">{{ ucfirst(str_replace('_',' ',$request->status)) }}</span></td>
                    <td data-label="Action">@if($request->customer_intake_id && Gate::check('view pdt inquiry details'))<a class="pdt-view-request pdt-icon-action" href="{{ route('pdt.customer-intakes.show',$request->customer_intake_id) }}" title="Customer details and timeline" aria-label="Customer details and timeline"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:inline-block;vertical-align:middle"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h6"/></svg></a>@endif <a class="pdt-view-request pdt-icon-action" title="Open customizer" aria-label="Open customizer" href="{{ route('pdt.design-requests.workspace',$request) }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i></a> <button type="button" class="pdt-view-request pdt-icon-action" title="View request" aria-label="View request" data-toggle-request="pdt-request-{{ $request->id }}" aria-haspopup="dialog"><i class="fa fa-eye" aria-hidden="true"></i></button> <button type="button" class="pdt-view-request pdt-icon-action" data-request-chat="{{ route('pdt.design-requests.chat',$request) }}" title="Task messages" aria-label="View and write task messages"><i class="fa fa-comments" aria-hidden="true"></i></button> @if($manager)<a class="pdt-view-request pdt-icon-action" href="{{ route('pdt.design-requests.show',$request) }}" title="Edit designs and status" aria-label="Edit designs and status"><i class="fa fa-edit" aria-hidden="true"></i></a>@endif</td>
                </tr>
                <tr class="pdt-modal-storage" hidden><td colspan="7">
                    <dialog id="pdt-request-{{ $request->id }}" class="pdt-request-dialog pdt-request-view-modal" aria-labelledby="pdt-modal-title-{{ $request->id }}">
                    <header><h2 id="pdt-modal-title-{{ $request->id }}">{{ $request->title }}</h2><button type="button" data-close-dialog aria-label="Close request">×</button></header>
                    <section class="pdt-request-item-list" aria-label="Products for {{ $request->title }}">
                    @foreach($request->items as $item)
                        <article class="pdt-request-card pdt-product-card"><details class="pdt-product-details">
                            <summary><span>{{ $item->product->product->product_name ?? 'Product #'.$item->pdt_product_id }}</span><span>{{ $item->designs->count() }} designs ⌄</span></summary>
                            <div class="pdt-request-design-grid pdt-product-design-grid">
                            @forelse($item->designs as $design)
                                <div class="pdt-request-design"><button type="button" class="pdt-design-image" data-preview-image="{{ $design->preview_url }}" data-preview-title="{{ $design->name }}"><img src="{{ $design->preview_url }}" alt="{{ $design->name }}" loading="lazy"></button><strong>{{ $design->name }}</strong>@if($design->pivot->design_status==='needs_redesign')<span class="pdt-status pdt-status-pending">Needs redesign</span>@endif
                                    <div class="pdt-design-actions"><button type="button" data-preview-image="{{ $design->preview_url }}" data-preview-title="{{ $design->name }}">View</button>@if(Gate::check('copy pdt request designs'))<button type="button" data-copy-design="{{ $design->design_url }}">Copy link</button>@endif @if(Gate::check('redesign pdt request designs'))<form method="post" action="{{ route('pdt.design-requests.redesign',[$request,$item,$design->id]) }}">@csrf @method('PATCH')<button type="submit" @if($design->pivot->design_status==='needs_redesign') disabled @endif>Redesign</button></form>@endif</div>
                                </div>
                            @empty<div class="pdt-request-empty-design">No designs added yet.</div>@endforelse
                            </div>
                        </details></article>
                    @endforeach
                    </section>

                </dialog></td></tr>
            @endif
            @empty
                <tr><td colspan="7" class="pdt-table-empty">No requests found. @if($canCreate)Create a request to choose your products.@endif</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    {{ $requests->links() }}
    @if($canCreate)
    <dialog class="pdt-request-dialog pdt-structured-request" id="pdtNewRequest" aria-labelledby="pdtNewRequestTitle">
        <form method="post" enctype="multipart/form-data" action="{{ route('pdt.design-requests.store') }}"><input type="hidden" name="structured_brief" value="1">@csrf
            <header><h2 id="pdtNewRequestTitle">New design request</h2><button type="button" data-close-dialog aria-label="Close">×</button></header>
            <div class="pdt-new-request-body">
            <label>Request title<input name="title" maxlength="180" value="{{ old('title') }}" required placeholder="For example: New season basketball designs"></label>
            <label for="pdtRequestOrganization">Organization <span class="pdt-request-muted">(optional)</span></label>
            <select id="pdtRequestOrganization" name="organization_id" data-request-organization style="width:100%"><option value="">Without organization</option>@foreach($organizations as $organization)<option value="{{ $organization->id }}" @if(old('organization_id') == $organization->id) selected @endif>{{ $organization->organization_name }}</option>@endforeach</select>
            <label for="pdtAssignedDesigner">Assign designer</label><select id="pdtAssignedDesigner" name="assigned_designer_id" data-assigned-designer required style="width:100%"><option value="">Select a designer</option>@foreach($designers as $designer)<option value="{{ $designer->id }}" @if(old('assigned_designer_id',$workflowSettings['default_designer_id']) == $designer->id) selected @endif>{{ $designer->name }}</option>@endforeach</select>@if($designers->isEmpty())<p class="pdt-request-error">No active designers are configured. Grant the designer view and manage design-request permissions.</p>@endif
            <fieldset class="pdt-brief-section"><legend>Who's this for</legend>
            <label>Club / team / organization<input name="club" maxlength="180" required value="{{ old('club') }}"></label>
            <div class="pdt-brief-columns"><label>Customer name<input name="customer_name" maxlength="180" required value="{{ old('customer_name') }}"></label><label>Email<input name="email" type="email" maxlength="255" required value="{{ old('email') }}"></label></div>
            <label>Phone number<input name="phone" maxlength="50" value="{{ old('phone') }}"></label></fieldset>
            <label>Choose products<input type="search" data-product-search placeholder="Search available products"></label>
            <div class="pdt-request-product-options">@forelse($products as $product)
                <label data-product-option><input type="checkbox" name="products[]" value="{{ $product->id }}" @if(in_array($product->id,old('products',[]))) checked @endif><span>{{ $product->product->product_name ?? 'Product #'.$product->id }}@if($product->product) @php($specs=app(\App\Services\PdtIntakeProductValues::class)->forProduct($product->product))<small class="pdt-product-specs">Fabric: {{ $specs['fabric'] ?: 'Not specified' }} · Embellishments: {{ $specs['embellishment'] ?: 'Not specified' }}</small>@endif</span></label>
            @empty<p>No active PDT products are available. Add products to PDT first.</p>@endforelse</div>
            <p class="pdt-request-muted" data-product-count>Choose at least one product.</p>
            <fieldset class="pdt-brief-section"><legend>Colors</legend><p class="pdt-request-muted">Choose a color or enter its hex / Pantone code.</p>
            <div class="pdt-brief-colors" data-brief-colors>@foreach(old('colors',[['role'=>'Primary','code'=>'']]) as $i=>$color)<div class="pdt-brief-color"><select name="colors[{{ $i }}][role]" aria-label="Color role">@foreach(['Primary','Secondary','Accent'] as $role)<option @if(($color['role'] ?? '')===$role) selected @endif>{{ $role }}</option>@endforeach</select><input type="color" data-brief-color-picker aria-label="Pick color"><input name="colors[{{ $i }}][code]" value="{{ $color['code'] ?? '' }}" required maxlength="60" placeholder="#hex / Pantone code" aria-label="Color code"><button type="button" data-remove-brief-color aria-label="Remove color">×</button></div>@endforeach</div><button type="button" data-add-brief-color>+ Add color</button></fieldset>
            <fieldset class="pdt-brief-section"><legend>Logo</legend><label>Upload logos<input type="file" name="logos[]" multiple required accept=".ai,.eps,.svg,.pdf,.png,.jpg,.jpeg,.webp,.tif,.tiff"></label><p class="pdt-request-muted">Up to 5 files, 10 MB each. Vector files are preferred.</p></fieldset>
            <fieldset class="pdt-brief-section"><legend>Design direction</legend>
            <label>Fonts<input name="fonts" maxlength="500" value="{{ old('fonts') }}" placeholder="Fonts for names, numbers, or wordmarks"></label>
            <label>Style & inspiration<textarea name="style" rows="3" maxlength="5000" placeholder="Describe the look and include reference links">{{ old('style') }}</textarea></label>
            <label>Upload inspiration (optional)<input type="file" name="inspiration[]" multiple accept=".ai,.eps,.svg,.pdf,.png,.jpg,.jpeg,.webp,.tif,.tiff"></label>
            <label>Player names & numbers<select name="names_numbers">@foreach(['none'=>'Neither','both'=>'Names & numbers','numbers'=>'Numbers only','names'=>'Names only'] as $value=>$label)<option value="{{ $value }}" @if(old('names_numbers','none')===$value) selected @endif>{{ $label }}</option>@endforeach</select></label>
            <label class="pdt-sponsor-toggle"><input type="checkbox" name="sponsors" value="1" data-brief-sponsors @if(old('sponsors')) checked @endif> Sponsors</label>
            <div data-brief-sponsor-fields @if(!old('sponsors')) hidden @endif><label>Sponsor details<textarea name="sponsor_notes" maxlength="3000" rows="2">{{ old('sponsor_notes') }}</textarea></label><label>Sponsor logos<input type="file" name="sponsor_files[]" multiple accept=".ai,.eps,.svg,.pdf,.png,.jpg,.jpeg,.webp,.tif,.tiff"></label></div>
            <label>Anything else<textarea name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></label>
            <label>Brief for designers (optional)<textarea name="brief" rows="3" maxlength="10000">{{ old('brief') }}</textarea></label></fieldset>

            </div>
            <footer><p class="pdt-scroll-hint">Scroll down for colors, logos, and design details ↓</p><button type="button" data-close-dialog>Cancel</button><button type="submit" class="pdt-request-primary" @if($products->isEmpty()) disabled @endif>Send design request</button></footer>
        </form>
    </dialog>
    @endif
    <dialog class="pdt-request-dialog pdt-image-dialog" id="pdtImagePreview" aria-labelledby="pdtPreviewTitle"><header><h2 id="pdtPreviewTitle">Design preview</h2><button type="button" data-close-dialog aria-label="Close">×</button></header><img data-preview-full alt=""></dialog>
<dialog id="pdtTaskChat" class="pdt-task-chat" aria-labelledby="pdtChatTitle"><header><h2 id="pdtChatTitle">Task messages</h2><button type="button" data-chat-close aria-label="Close task messages">×</button></header><div class="pdt-chat-scroll"><p data-chat-status role="status"></p><section data-chat-task hidden><h3 data-chat-task-title></h3><dl><dt>Status</dt><dd data-chat-task-status></dd><dt>Assignee</dt><dd data-chat-assignee></dd><dt>Due date</dt><dd data-chat-due></dd><dt>Project</dt><dd data-chat-project></dd></dl><h4>Description</h4><p data-chat-description></p></section><button type="button" data-chat-older hidden>Load older messages</button><div data-chat-messages aria-live="polite"></div></div><form data-chat-form hidden><label for="pdtChatMessage">Write a message</label><textarea id="pdtChatMessage" name="message" rows="3" maxlength="5000" required placeholder="Write a message…"></textarea><button type="submit">Send</button></form></dialog>
<script src="{{ asset('assets/js/pdt-request-chat.js') }}?v=1" defer></script>
</main>
<script src="{{ asset('assets/js/pdt-design-requests.js') }}?v=20261130-task-chat" defer></script>
@if($errors->any() || $errors->has('assigned_designer_id') || $errors->has('organization_id') || $errors->has('title') || $errors->has('products') || $errors->has('products.*') || $errors->has('brief'))<script>document.addEventListener('DOMContentLoaded',function(){document.getElementById('pdtNewRequest')?.showModal();});</script>@endif
@endsection
