<?php
namespace App\Services;
use App\Models\PdtCustomerDesignIntake;
use App\Models\PdtRequestTemplate;
use App\Models\PdtProduct;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
class PdtWorkspaceIntake
{
 public function receive($http){
  $data=$http->validate(['request_id'=>'required|uuid','club'=>'required|string|max:180','name'=>'required|string|max:150','email'=>'required|email|max:254','phone'=>'required|string|max:50','designs'=>'required|array|min:1|max:20','designs.*'=>'required|integer|distinct']);
  $lock=Cache::lock('pdt-workspace-inquiry:'.$data['request_id'],30);abort_unless($lock->get(),409,'This inquiry is being processed. Please retry.');
  try{
   $intake=PdtCustomerDesignIntake::where('details->workspace_request_id',$data['request_id'])->first();
   if($intake)return response()->json(['success'=>true,'reference'=>$intake->id]);
   $designs=PdtRequestTemplate::whereIn('id',$data['designs'])->where('is_admin_created',0)->where('show_in_product',0)->get();abort_unless($designs->count()===count($data['designs']),422,'Only saved customer designs may be submitted.');
   $products=[];$saved=[];
   foreach($designs as $design){$model=PdtProduct::with('product')->where('active',1)->findOrFail($design->pdt_product_id);$master=$model->product;abort_unless($master,422);$products[$master->id]=array_merge(['id'=>$master->id,'name'=>$master->product_name],app(PdtIntakeProductValues::class)->forProduct($master));$saved[]=['id'=>$design->id,'pdt_product_id'=>$model->id,'name'=>$design->name];}
   $intake=DB::transaction(fn()=>PdtCustomerDesignIntake::create(['club'=>$data['club'],'customer_name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone'],'status'=>'received','attachments'=>[],'details'=>['source'=>'pdt_workspace','workspace_request_id'=>$data['request_id'],'products'=>array_values($products),'designs'=>$saved,'colors'=>[],'notes'=>'Customer customized and saved the attached designs in PDT. Review the saved designs before requesting designer work.']]));
   app(PdtCustomerIntakeNotifier::class)->received($intake);
   return response()->json(['success'=>true,'reference'=>$intake->id],201);
  }finally{$lock->release();}
 }
}
