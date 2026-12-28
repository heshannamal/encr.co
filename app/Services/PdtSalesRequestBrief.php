<?php
namespace App\Services;

use App\Models\PdtCustomerDesignIntake;
use App\Models\PdtProduct;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;

class PdtSalesRequestBrief
{
 public function prepare($http)
 {
  $data=$http->validate(['club'=>'required|string|max:180','customer_name'=>'required|string|max:180','email'=>'required|email|max:255','phone'=>'nullable|string|max:50','colors'=>'required|array|min:1|max:12','colors.*.role'=>'required|in:Primary,Secondary,Accent','colors.*.code'=>'required|string|max:60','fonts'=>'nullable|string|max:500','style'=>'nullable|string|max:5000','notes'=>'nullable|string|max:5000','names_numbers'=>'nullable|in:both,names,numbers,none','sponsors'=>'nullable|boolean','sponsor_notes'=>'nullable|string|max:3000','logos'=>'required|array|min:1|max:5','logos.*'=>'required|file|max:10240','inspiration'=>'nullable|array|max:5','inspiration.*'=>'file|max:10240','sponsor_files'=>'nullable|array|max:5','sponsor_files.*'=>'file|max:10240']);
  $all=[];foreach(['logos','inspiration','sponsor_files'] as $group)foreach($http->file($group,[]) as $file){if(!in_array(strtolower($file->getClientOriginalExtension()),['ai','eps','svg','pdf','png','jpg','jpeg','webp','tif','tiff']))throw ValidationException::withMessages([$group=>'Use AI, EPS, SVG, PDF, PNG, JPG, WEBP or TIFF files.']);$all[]=$file;}
  if(array_sum(array_map(fn($file)=>$file->getSize(),$all))>50*1024*1024)throw ValidationException::withMessages(['logos'=>'Total uploads must be 50 MB or less.']);
  $details=collect($data)->except(['club','customer_name','email','phone','logos','inspiration','sponsor_files'])->all();
  $details['source']='sales';$details['products']=[];
  foreach(PdtProduct::with('product.productFabrics','product.productEmbellishmentTypes')->whereIn('id',$http->input('products'))->get() as $model){$master=$model->product;if(!$master)throw ValidationException::withMessages(['products'=>'A selected product is unavailable.']);$details['products'][]=array_merge(['id'=>$master->id,'name'=>$master->product_name],app(PdtIntakeProductValues::class)->forProduct($master));}
  $attachments=[];
  try{foreach(['logos','inspiration','sponsor_files'] as $group)foreach($http->file($group,[]) as $file){$path=$file->storeAs('pdt-customer-intake',bin2hex(random_bytes(20)).'.bin','local');if(!$path)throw new \RuntimeException('Upload could not be stored.');$attachments[]=['group'=>$group,'name'=>mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,200),'path'=>$path,'size'=>$file->getSize()];}}
  catch(\Throwable $e){Storage::disk('local')->delete(array_column($attachments,'path'));throw $e;}
  return ['club'=>$data['club'],'customer_name'=>$data['customer_name'],'email'=>$data['email'],'phone'=>$data['phone'] ?? null,'details'=>$details,'attachments'=>$attachments];
 }
 public function attach(array $data,$request,$user)
 {
  $intake=PdtCustomerDesignIntake::create(array_merge($data,['status'=>'forwarded','design_request_id'=>$request->id,'forwarded_by'=>$user->id,'forwarded_at'=>now()]));
  $request->update(['customer_intake_id'=>$intake->id]);
 }
}
