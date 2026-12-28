<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>Design Intake — Encore Custom</title><link rel="stylesheet" href="{{ asset('assets/css/pdt-customer-intake.css') }}?v=20261202-reference-style"></head><body @if(request()->boolean('embed')) class="intake-embedded" @endif>
<div class="form-live"><header class="head"><div class="head-in"><img src="{{ asset('argon/img/encore/logo.png') }}" alt="Encore Custom"><div class="intake-header-copy"><h1 class="lead">Let's create your team's design</h1><p>Tell us about your kit. Your Encore sales representative will review your brief before requesting designs from our team.</p></div></div></header><form id="f" class="wrap" method="post" action="{{ route('pdt.customer-intake.store') }}" enctype="multipart/form-data" novalidate>@csrf
@if(session('intake_notice'))<p class="intake-errors" role="status">{{ session('intake_notice') }}</p>@endif
<div id="intakeErrors" class="intake-errors" role="alert" hidden></div><div class="intake-honey" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    

<nav class="intake-stepper" aria-label="Design request steps" id="intakeStepper"></nav>
<section class="intake-step" data-intake-step="1"><fieldset>
      <legend><b>1</b> Your kit</legend>
      <div id="kitArea"></div>
      <a class="intake-back-catalog" target="_top" href="{{ route('customer_catlog') }}">← Back to catalog to add more</a>
      <details class="intake-kit-picker"><summary>Add a product without leaving this form</summary><div class="intake-kit-select"><select id="intakeProduct" aria-label="Select a catalog product"><option value="">Choose a product...</option>@foreach($catalog as $product)<option value="{{ $product->id }}" data-fabric="{{ $product->intake_fabric }}" data-embellishment="{{ $product->intake_embellishment }}">{{ $product->show_in_catalog_name ?: $product->product_name }}</option>@endforeach</select><button type="button" class="mini" id="addProduct">+ Add product</button></div></details>
      <span class="err-msg" id="prodErr" style="margin-top:12px">Add at least one product from the catalog.</span>
    </fieldset>
<fieldset>
      <legend>Who's this for</legend>
      <div class="field" data-req>
        <label class="lbl" for="club">Club / team / organization<span class="req">*</span></label>
        <input type="text" id="club" maxlength="180" required placeholder="e.g. Marin Volleyball Club">
        <span class="err-msg">Let us know who this is for.</span>
        
      </div>
<div class="grid two intake-contact"><div class="field"><label class="lbl" for="customerName">Your name<span class="req">*</span></label><input id="customerName" name="customer_name" type="text" autocomplete="name" maxlength="180" required></div><div class="field"><label class="lbl" for="customerEmail">Email<span class="req">*</span></label><input id="customerEmail" name="email" type="email" autocomplete="email" required maxlength="255"></div><div class="field"><label class="lbl" for="customerPhone">Phone number</label><input id="customerPhone" name="phone" type="text" autocomplete="tel" maxlength="50"></div></div>    </fieldset></section>
<section class="intake-step" data-intake-step="2" hidden><fieldset>
      <legend><b>2</b> Colors</legend>
      <div class="field" data-colors>
        <label class="lbl">Team colors<span class="req">*</span></label>
        <span class="hint">Pick your colors on the left, or type a hex / Pantone code. Add as many as you need.</span>
        <div class="intake-color-workspace"><div class="intake-color-controls"><div class="picker-wrap">
          <div class="picker-col">
            <span class="cap">Pick a color</span>
            <input type="color" id="picker" value="#333F48" aria-label="Color picker">
          </div>
          <div class="picker-col">
            <span class="cap">Selected color code</span>
            <div class="preview"><span class="pair"><span class="dot" id="pvYou"></span><span class="arr">→</span><span class="dot" id="pvDot"></span></span>
              <span class="meta"><span class="pn" id="pvPn"></span><span class="hx" id="pvHx"></span></span></div>
            <div class="row2">
              <input type="text" id="colorText" placeholder="or type #hex / 180 C" aria-label="Hex or Pantone">
            </div>
          </div>
        </div>
        <div class="target-row" id="targetRow">
          <span style="font-size:12.5px;color:var(--muted);font-weight:600;align-self:center;margin-right:2px">Add as:</span>
          <button type="button" class="tbtn" data-t="Primary" aria-pressed="true">Primary</button>
          <button type="button" class="tbtn" data-t="Secondary" aria-pressed="false">Secondary</button>
          <button type="button" class="tbtn" data-t="Accent" aria-pressed="false">Accent</button>
          <button type="button" class="mini" id="addColor">+ Add color</button>
        </div>
        </div><div class="intake-chosen-colors"><h3>Chosen colors</h3><div class="slots" id="slots"></div></div></div>
        <span class="err-msg">Add at least one team color.</span>
      </div>
    </fieldset></section>
<section class="intake-step" data-intake-step="3" hidden><fieldset>
      <legend><b>3</b> Logo</legend>
      <div class="field" data-logo>
        <label class="lbl">Upload your logo<span class="req">*</span></label>
        <div class="uploader" id="drop">
          <div class="big">Drop files here or tap to browse</div>
          <div class="vec-tip"><b>Vector files (.ai .eps .svg .pdf) are best</b> — they give the cleanest result. Anything else (PNG, JPG) works, but will need extra time to convert for production.</div>
        </div>
        <input type="file" id="file" multiple accept=".ai,.eps,.svg,.pdf,.png,.jpg,.jpeg,.webp,.tif,.tiff" hidden>
        <div class="files" id="fileList"></div>
        <span class="err-msg">Upload at least one logo file.</span>
      </div>
    </fieldset></section>
<section class="intake-step" data-intake-step="4" hidden><fieldset>
      <legend><b>4</b> Design direction</legend>
      <div class="grid">
        <div class="field">
          <label class="lbl" for="fonts">Fonts</label>
          <span class="hint">Any specific fonts for names, numbers, or wordmarks?</span>
          <input type="text" id="fonts" placeholder="e.g. a bold block font for numbers">
        </div>
        <div class="field">
          <label class="lbl" for="style">Style &amp; inspiration</label>
          <span class="hint">Vibe, references, links, other teams' kits you like.</span>
          <textarea id="style" placeholder="Describe the look you're going for — clean, aggressive, retro, gradient, etc. Paste any reference links."></textarea>
        </div>
        <div class="field">
          <label class="lbl">Upload inspiration <span class="hint" style="display:inline">(optional)</span></label>
          <span class="hint">Screenshots, photos, other kits you like.</span>
          <div class="uploader" id="drop2">
            <div class="big">Drop images here or tap to browse</div>
          </div>
          <input type="file" id="file2" multiple accept="image/*,.pdf" hidden>
          <div class="files" id="fileList2"></div>
        </div>
        <div class="field">
          <label class="lbl">Player names &amp; numbers</label>
          <span class="hint">Do garments need individual names and/or numbers?</span>
          <div class="seg" id="namesNums" role="group">
            <button type="button" data-v="both" aria-pressed="false">Names &amp; numbers</button>
            <button type="button" data-v="numbers" aria-pressed="false">Numbers only</button>
            <button type="button" data-v="names" aria-pressed="false">Names only</button>
            <button type="button" data-v="none" aria-pressed="false">Neither</button>
          </div>
        </div>
        <div class="field">
          <label class="lbl" style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" id="spCheck" style="width:18px;height:18px;accent-color:var(--red)"> Sponsors</label>
          <span class="hint">Check if sponsor logos or names go on the garments.</span>
          <div id="spBox" hidden style="margin-top:10px">
            <div class="uploader" id="drop3"><div class="big">Drop sponsor logos here or tap to browse</div></div>
            <input type="file" id="file3" multiple accept=".ai,.eps,.svg,.pdf,.png,.jpg,.jpeg,.webp,.tif,.tiff" hidden>
            <div class="files" id="fileList3"></div>
            <textarea id="spText" style="margin-top:10px" placeholder="Sponsor names, placement, or other details"></textarea>
          </div>
        </div>
        <div class="field">
          <label class="lbl" for="notes">Anything else</label>
          <textarea id="notes" placeholder="Placement requests, special instructions…"></textarea>
        </div>
      </div>
    </fieldset></section>
<section class="intake-step" data-intake-step="5" hidden><fieldset><legend><b>5</b> Review &amp; confirm</legend><p class="hint">Check your details before sending your request for sales review.</p><div id="intakeReviewBox"></div></fieldset></section>
  </form>

  <div class="bar">
    <div class="bar-in"><button type="button" class="intake-step-back" id="intakeStepBack" hidden>← Back</button>
      <div class="count" id="count">—</div>
      <button type="button" class="submit" id="submit">Next →</button>
    </div>
  </div>
</div>

<section id="intakeSuccess" class="intake-success" hidden role="status"><h1>Request received</h1><p id="intakeReference"></p><p>Your sales representative will review your brief and contact you.</p><a target="_top" href="{{ route('customer_catlog') }}">Back to catalog</a></section><script id="intakeConfig" type="application/json">{!! json_encode(['embedded'=>request()->boolean('embed'),'submitUrl'=>route('pdt.customer-intake.store'),'initialProducts'=>collect((array)request()->query('products',[]))->map(fn($id)=>(int)$id)->filter(fn($id)=>$catalog->contains('id',$id))->unique()->take(20)->values()->all(),'initialProduct'=>$initialProduct?$initialProduct->id:null,'productUrlPattern'=>route('product.show',['id'=>'INTAKE_PRODUCT_ID','type'=>'product'])],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script><script src="{{ asset('assets/js/pdt-customer-intake.js') }}?v=20261202-reference-style" defer></script></body></html>