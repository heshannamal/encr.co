<?php
namespace App\Services;
use App\Models\PdtCustomerDesignIntake;
use Illuminate\Support\Facades\DB;
class PdtInquiryActivityTimeline{
 public function record(PdtCustomerDesignIntake $intake,$activity):void{
  DB::transaction(function()use($intake,$activity){
   $locked=PdtCustomerDesignIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();$details=$locked->details ?? []; $events=$details['activity_events'] ?? [];
   foreach($events as $event)if((int)($event['activity_id'] ?? 0)===(int)$activity->id)return;
   $date=now();$events[]=['activity_id'=>$activity->id,'title'=>'Activity created','description'=>$activity->activity_subject.' · Scheduled '.\Carbon\Carbon::parse($activity->start_date)->format('M d, Y H:i'),'author'=>auth()->user()->name ?? 'User','date'=>$date->format('M d, Y H:i'),'timestamp'=>$date->timestamp];
   $details['activity_events']=$events;$locked->update(['details'=>$details]);
  });
 }
}
