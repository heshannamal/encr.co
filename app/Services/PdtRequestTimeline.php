<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class PdtRequestTimeline{
 public static function record($request,string $title,string $description=''):void{
  if(!Schema::hasTable('pdt_request_timeline_events'))return;
  DB::table('pdt_request_timeline_events')->insert(['request_id'=>$request->id,'user_id'=>auth()->id(),'title'=>$title,'description'=>$description,'created_at'=>now(),'updated_at'=>now()]);
 }
 public static function changed($request):void{
  if($request->wasChanged('status')){
   $titles=['pending'=>'Design request pending','in_progress'=>'Design in progress','completed'=>'Design request completed'];
   $title=$request->getOriginal('status')==='completed'&&$request->status!=='completed'?'Design request reopened':($titles[$request->status] ?? 'Design status updated');
   self::record($request,$title);
  }
  if($request->wasChanged('assigned_designer_id'))self::record($request,'Designer assignment updated',optional($request->designer()->first())->name ?? 'Unassigned');
 }
}
