<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\PdtProduct;
use App\Models\PdtCustomerDesignIntake;
use App\Models\PdtDesignRequest;
use App\Services\PdtCustomerIntakeNotifier;
use App\Services\PdtDesignRequestNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class PdtCustomerIntakeController extends Controller{
 public function create(Request $http){
  $catalog=Product::where('show_in_catalog',1)->where('active','!=',3)->orderBy('product_name')->with('productFabrics','productEmbellishmentTypes')->get();
  foreach($catalog as $product){$values=app(\App\Services\PdtIntakeProductValues::class)->forProduct($product);$product->intake_fabric=$values['fabric'];$product->intake_embellishment=$values['embellishment'];}
  $initialProduct=$catalog->firstWhere('id',(int)$http->query('product'));return view('pages.pdt-customer-intake.form',compact('catalog','initialProduct'));
 }
 public function salesContact(Request $http,PdtCustomerIntakeNotifier $notifier){
  abort_if($http->filled('website'),422);
  $data=$http->validate(['request_id'=>'required|uuid','club'=>'required|string|max:180','customer_name'=>'required|string|max:180','email'=>'required|email|max:255','phone'=>'required|string|max:50','products'=>'nullable|array|max:20','products.*'=>['required','integer','distinct',Rule::exists('products','id')->where('show_in_catalog',1)->where('active','!=',3)]]);
  $lock=\Illuminate\Support\Facades\Cache::lock('pdt-sales-contact:'.$data['request_id'],30);abort_unless($lock->get(),409,'This request is being processed. Please retry.');
  try{
   $existing=PdtCustomerDesignIntake::where('details->sales_contact_request_id',$data['request_id'])->first();if($existing)return response()->json(['reference'=>$existing->id]);
   $products=Product::whereIn('id',$data['products'] ?? [])->get()->map(fn($product)=>array_merge(['id'=>$product->id,'name'=>$product->product_name],app(\App\Services\PdtIntakeProductValues::class)->forProduct($product)))->all();
   $intake=PdtCustomerDesignIntake::create(['club'=>$data['club'],'customer_name'=>$data['customer_name'],'email'=>$data['email'],'phone'=>$data['phone'],'status'=>'received','attachments'=>[],'details'=>['source'=>'sales_meeting','sales_contact_request_id'=>$data['request_id'],'products'=>$products,'colors'=>[],'notes'=>'Customer requests a one-on-one meeting with the sales team to discuss ideas, customization options, and questions about team gear. Contact the customer to arrange a suitable meeting time.']]);
   $notifier->received($intake);return response()->json(['reference'=>$intake->id],201);
  }finally{$lock->release();}
 }
 public function workspace(Request $http){
  $data=$http->validate(['products'=>'required|array|min:1|max:20','products.*'=>['required','integer','distinct',Rule::exists('products','id')->where('active','!=',3)]],['products.required'=>'Add a product to your inquiry list first.','products.array'=>'Please refresh your inquiry list and try again.','products.max'=>'Choose up to 20 products.','products.*.exists'=>'A product in your inquiry list is no longer available. Remove it and add it again from the catalog.','products.*.integer'=>'Your inquiry list contains an invalid product. Remove it and add it again.','products.*.distinct'=>'Your inquiry list contains a duplicate product. Remove the duplicate and try again.']);
  $models=PdtProduct::where('active',1)->whereIn('product_id',$data['products'])->get();
  $missing=Product::whereIn('id',array_diff($data['products'],$models->pluck('product_id')->all()))->pluck('product_name');
  if($missing->isNotEmpty()){
   $message='The online customizer is not available for: '.$missing->implode(', ').'. Remove these products from your inquiry list or choose Submit design request.';
   if($http->expectsJson())return response()->json(['message'=>$message],422);
   return redirect()->route('pdt.customer-intake.create',['product'=>$data['products'][0],'products'=>$data['products']])->with('intake_notice',$message);
  }
  $target=rtrim(config('pdt.public_url') ?: 'https://design.encr.co','/').'/design-workspace?'.http_build_query(['products'=>$models->pluck('id')->unique()->values()->all()]);
  if($http->expectsJson())return response()->json(['redirect_url'=>$target]);
  return redirect()->away($target);
 }
 public function customize($product){
  Product::where('show_in_catalog',1)->where('active','!=',3)->findOrFail($product);
  $model=PdtProduct::where('product_id',$product)->where('active',1)->first();
  if(!$model)return redirect()->route('pdt.customer-intake.create',['product'=>$product])->with('intake_notice','The online customizer is not available for this product yet. Share your design brief below and our team can help.');
  return redirect()->away(rtrim(config('pdt.public_url'),'/').'/customize/'.$model->id);
 }
 public function store(Request $http,PdtCustomerIntakeNotifier $notifier){
  abort_if($http->filled('website'),422);
  $data=$http->validate(['club'=>'required|string|max:180','customer_name'=>'required|string|max:180','email'=>'required|email|max:255','phone'=>'nullable|string|max:50','products'=>'required|array|min:1|max:20','products.*.id'=>['required','integer','distinct',Rule::exists('products','id')->where('show_in_catalog',1)->where('active','!=',3)],'products.*.fabric'=>'nullable|string|max:180','products.*.embellishment'=>'nullable|string|max:180','colors'=>'required|array|min:1|max:12','colors.*.role'=>'required|in:Primary,Secondary,Accent','colors.*.code'=>'required|string|max:60','fonts'=>'nullable|string|max:500','style'=>'nullable|string|max:5000','notes'=>'nullable|string|max:5000','names_numbers'=>'nullable|in:both,names,numbers,none','sponsors'=>'nullable|boolean','sponsor_notes'=>'nullable|string|max:3000','logos'=>'required|array|min:1|max:5','logos.*'=>'required|file|max:10240','inspiration'=>'nullable|array|max:5','inspiration.*'=>'file|max:10240','sponsor_files'=>'nullable|array|max:5','sponsor_files.*'=>'file|max:10240']);
  $all=[];foreach(['logos','inspiration','sponsor_files'] as $group)foreach($http->file($group,[]) as $file){$ext=strtolower($file->getClientOriginalExtension());if(!in_array($ext,['ai','eps','svg','pdf','png','jpg','jpeg','webp','tif','tiff']))throw ValidationException::withMessages([$group=>'Use AI, EPS, SVG, PDF, PNG, JPG, WEBP or TIFF files.']);$all[]=$file;}
  if(array_sum(array_map(fn($f)=>$f->getSize(),$all))>50*1024*1024)throw ValidationException::withMessages(['logos'=>'Total uploads must be 50 MB or less.']);
  $details=collect($data)->except(['club','customer_name','email','phone','logos','inspiration','sponsor_files'])->all();
  $catalogProducts=Product::with('productFabrics','productEmbellishmentTypes')->whereIn('id',array_column($data['products'],'id'))->get()->keyBy('id');foreach($details['products'] as &$product){$master=$catalogProducts[$product['id']];$product=array_merge(['id'=>$master->id,'name'=>$master->product_name],app(\App\Services\PdtIntakeProductValues::class)->forProduct($master));}unset($product);
  $paths=[];$attachments=[];
  try{foreach(['logos','inspiration','sponsor_files'] as $group)foreach($http->file($group,[]) as $file){$path=$file->storeAs('pdt-customer-intake',bin2hex(random_bytes(20)).'.bin','local');if(!$path)throw new \RuntimeException('Upload could not be stored.');$paths[]=$path;$attachments[]=['group'=>$group,'name'=>mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,200),'path'=>$path,'size'=>$file->getSize()];}
   $intake=DB::transaction(function()use($data,$details,$attachments){$intake=PdtCustomerDesignIntake::create(['club'=>$data['club'],'customer_name'=>$data['customer_name'],'email'=>$data['email'],'phone'=>$data['phone'] ?? null,'details'=>$details,'attachments'=>$attachments,'status'=>'received']);return $intake;});
  }catch(\Throwable $e){Storage::disk('local')->delete($paths);throw $e;}
  $notifier->received($intake);
  return response()->json(['message'=>'Your design brief has been received. Our sales team will review it and contact you.','reference'=>$intake->id],201);
 }
 public function show(PdtCustomerDesignIntake $intake){
  abort_unless(Gate::check('view pdt inquiry details') || Gate::check('view pdt customer requests') || ($intake->design_request_id && ($linked=PdtDesignRequest::find($intake->design_request_id)) && \App\Support\PdtDesignRequestAccess::request(auth()->user(),$linked)),403);
  $products=PdtProduct::with('product')->where('active',1)->whereIn('product_id',array_column($intake->details['products'] ?? [],'id'))->get();
  $requestedProducts=app(\App\Services\PdtCustomerBrief::class)->products($intake);
  $designers=app(\App\Services\PdtProjectTaskService::class)->designers();$workflowSettings=\App\Models\PdtWorkflowSetting::current();
  $projectTask=app(\App\Services\PdtProjectTaskService::class)->linkedTask('customer_intake',$intake->id);
  return view('pages.pdt-customer-intake.review',compact('intake','products','requestedProducts','designers','workflowSettings','projectTask'));
 }
 public function attachment(PdtCustomerDesignIntake $intake,$file){
  abort_unless(Gate::check('view pdt inquiry details') || Gate::check('view pdt customer requests') || ($intake->design_request_id && ($linked=PdtDesignRequest::find($intake->design_request_id)) && \App\Support\PdtDesignRequestAccess::request(auth()->user(),$linked)),403);$attachment=$intake->attachments[(int)$file] ?? null;abort_unless($attachment,404);abort_unless(Storage::disk('local')->exists($attachment['path']),404);return Storage::disk('local')->download($attachment['path'],$attachment['name'],['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff']);
 }
 public function preview(PdtCustomerDesignIntake $intake,$file){
  abort_unless(Gate::check('view pdt inquiry details') || Gate::check('view pdt customer requests') || ($intake->design_request_id && ($linked=PdtDesignRequest::find($intake->design_request_id)) && \App\Support\PdtDesignRequestAccess::request(auth()->user(),$linked)),403);
  $attachment=$intake->attachments[(int)$file] ?? null;abort_unless($attachment,404);$disk=Storage::disk('local');abort_unless($disk->exists($attachment['path']),404);
  $path=$disk->path($attachment['path']);$image=@getimagesize($path);$mime=$image['mime'] ?? '';abort_unless(in_array($mime,['image/png','image/jpeg','image/webp','image/gif']),415,'This file is available as a download only.');
  return response()->file($path,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
 }
 public function forward(Request $http,PdtCustomerDesignIntake $intake,PdtDesignRequestNotifier $notifier){
  abort_unless(Gate::check('view pdt customer requests') && Gate::check('create pdt design requests'),403);
  $data=$http->validate(['assigned_designer_id'=>'required|integer','title'=>'required|string|max:180','brief'=>'nullable|string|max:10000','organization_id'=>'nullable|integer|exists:organizations,id','products'=>'required|array|min:1|max:50','products.*'=>['required','integer','distinct',Rule::exists('pdt_products','id')->where('active',1)]]);
  $requestedIds=array_column($intake->details['products'] ?? [],'id');
  $matchingModels=PdtProduct::where('active',1)->whereIn('product_id',$requestedIds)->whereIn('id',$data['products'])->count();
  if($matchingModels!==count($data['products']))throw ValidationException::withMessages(['products'=>'Choose only products included in this customer request.']);
  app(\App\Services\PdtProjectTaskService::class)->validateDesigner($data['assigned_designer_id']);
  $created=false;$request=DB::transaction(function()use($intake,$http,$data,&$created){$locked=PdtCustomerDesignIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();if($locked->design_request_id)return PdtDesignRequest::findOrFail($locked->design_request_id);
   $brief='Customer request: '.$locked->club.' — '.$locked->customer_name."\n".'Customer brief: '.route('pdt.customer-intakes.show',$locked)."\n\n".($data['brief'] ?? '');
   $request=PdtDesignRequest::create(['assigned_designer_id'=>$data['assigned_designer_id'],'title'=>$data['title'],'brief'=>$brief,'organization_id'=>$data['organization_id'] ?? null,'requested_by'=>$http->user()->id,'status'=>'pending','customer_intake_id'=>$locked->id]);foreach($data['products'] as $id)$request->items()->create(['pdt_product_id'=>$id]);foreach($locked->details['designs'] ?? [] as $saved){$item=$request->items()->where('pdt_product_id',$saved['pdt_product_id'])->first();if($item && \App\Models\PdtRequestTemplate::whereKey($saved['id'])->where('pdt_product_id',$saved['pdt_product_id'])->exists())$item->designs()->attach($saved['id'],['added_by'=>$http->user()->id,'design_status'=>'ready','created_at'=>now(),'updated_at'=>now()]);}$locked->update(['design_request_id'=>$request->id,'status'=>'forwarded','forwarded_by'=>$http->user()->id,'forwarded_at'=>now()]);app(\App\Services\PdtProjectTaskService::class)->design($request);$created=true;return $request;
  });
  if($created){$request->load('requester','items.product.product');$notifier->created($request);}return redirect()->route('pdt.design-requests.show',$request)->with('status','Customer brief sent to the design team.');
 }
}
