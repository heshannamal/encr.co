<?php
namespace App\Http\Controllers;
use App\Models\PdtCustomerDesignIntake;
use App\Models\PdtInquiryEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\Services\PdtInquiryEmailService;
use App\Services\PdtCustomerIntakeNotifier;
class PdtInquiryEmailController extends Controller{
 private function access($intake){$linked=$intake->design_request_id?\App\Models\PdtDesignRequest::find($intake->design_request_id):null;abort_unless(Gate::check('view pdt inquiry details') || Gate::check('view pdt customer requests') || ($linked && \App\Support\PdtDesignRequestAccess::request(auth()->user(),$linked)),403);}
 public function index(Request $http,PdtCustomerDesignIntake $intake){
  $this->access($intake);if(!Schema::hasTable('pdt_inquiry_emails'))return response()->json(['message'=>'Run the inquiry email history migration to enable this timeline.'],503);
  $http->validate(['before'=>'nullable|integer|min:1']);$query=PdtInquiryEmail::with('user')->where('intake_id',$intake->id);if($http->filled('before'))$query->where('id','<',(int)$http->before);$rows=$query->orderByDesc('id')->limit(51)->get();
  $root=PdtInquiryEmail::where('intake_id',$intake->id)->where('channel','customer')->where('direction','outbound')->where('status','sent')->orderBy('id')->first();
  $events=collect([['title'=>'Inquiry received','description'=>'Awaiting sales review','date'=>$intake->created_at->format('M d, Y H:i'),'timestamp'=>$intake->created_at->timestamp]]);
  foreach($intake->details['activity_events'] ?? [] as $event)$events->push($event);
  if($intake->design_request_id){
   $saved=Schema::hasTable('pdt_request_timeline_events') ? \Illuminate\Support\Facades\DB::table('pdt_request_timeline_events as event')->leftJoin('users','users.id','=','event.user_id')->where('event.request_id',$intake->design_request_id)->select('event.*','users.name as author')->orderBy('event.id')->get() : collect();
   foreach($saved as $event){$date=\Carbon\Carbon::parse($event->created_at);$events->push(['title'=>$event->title,'description'=>$event->description,'author'=>$event->author,'date'=>$date->format('M d, Y H:i'),'timestamp'=>$date->timestamp]);}
   $design=$intake->designRequest;
   if($design && $saved->isEmpty()){$events->push(['title'=>'Design request created','description'=>'Design request #'.$design->id.($design->designer ? ' · Assigned to '.$design->designer->name : ''),'date'=>$design->created_at->format('M d, Y H:i'),'timestamp'=>$design->created_at->timestamp]);
    if($design->status!=='pending')$events->push(['title'=>$design->status==='completed'?'Design request completed':'Design in progress','description'=>'Current status; earlier transition history was not recorded.','date'=>optional($design->completed_at)->format('M d, Y H:i'),'timestamp'=>optional($design->completed_at)->timestamp ?? $design->created_at->timestamp]);
   }
  }
  return response()->json(['events'=>$events->values(),'mailbox'=>app(\App\Services\PdtInquiryMailStatus::class)->get(),'forwarding'=>$intake->design_request_id ? ['title'=>'Sent to design team','request_id'=>$intake->design_request_id,'url'=>route('pdt.design-requests.show',$intake->design_request_id),'author'=>optional(\App\Models\User::find($intake->forwarded_by))->name,'date'=>optional($intake->forwarded_at)->format('M d, Y H:i'),'timestamp'=>optional($intake->forwarded_at)->timestamp] : null,'received_at'=>$intake->created_at->format('M d, Y H:i'),'can_send'=>Gate::check('send pdt inquiry emails'),'has_thread'=>(bool)$root,'has_more'=>$rows->count()>50,'messages'=>$rows->take(50)->map(fn($email)=>['id'=>$email->id,'channel'=>$email->channel,'direction'=>$email->direction,'status'=>$email->status,'subject'=>$email->subject,'from'=>$email->from_email,'to'=>$email->recipients['to'] ?? [],'has_html'=>!empty($email->body_html),'body'=>$email->body_text,'error'=>$email->error,'author'=>$email->user->name ?? null,'timestamp'=>optional($email->occurred_at)->timestamp,'date'=>optional($email->occurred_at)->format('M d, Y H:i')])->values()]);
 }
 public function html(Request $http,PdtCustomerDesignIntake $intake,PdtInquiryEmail $email){
  $this->access($intake);abort_unless((int)$email->intake_id===(int)$intake->id,404);
  if($http->boolean('render')){
   abort_unless($email->body_html,404,'No original HTML was saved for this email.');
   $policy="sandbox allow-popups allow-popups-to-escape-sandbox; default-src 'none'; script-src 'none'; style-src 'unsafe-inline'; img-src ".($http->boolean('images')?'https:':"'none'")."; font-src 'none'; connect-src 'none'; form-action 'none'; base-uri 'none'; frame-ancestors 'self'";
   return response(app(\App\Services\PdtEmailHtmlPreview::class)->render($email->body_html))->header('Content-Type','text/html; charset=UTF-8')->header('Content-Security-Policy',$policy)->header('Referrer-Policy','no-referrer')->header('X-Content-Type-Options','nosniff')->header('Cache-Control','private, no-store');
  }
  return response()->json(['html'=>$email->body_html ?? null])->header('Cache-Control','private, no-store');
 }
 public function store(Request $http,PdtCustomerDesignIntake $intake,PdtInquiryEmailService $service){
  $this->access($intake);abort_unless(Gate::check('send pdt inquiry emails'),403);abort_unless(Schema::hasTable('pdt_inquiry_emails'),503,'Run the inquiry email migration first.');
  $data=$http->validate(['request_id'=>'required|uuid','message'=>'required|string|max:10000','confirmation'=>'nullable|boolean','share_designs'=>'nullable|boolean']);$text=trim($data['message']);abort_if($text==='',422,'Enter your message.');
  $designUrl=null;
  if($http->boolean('share_designs')){
   $design=$intake->designRequest;abort_unless($design && \App\Support\PdtDesignRequestAccess::request($http->user(),$design),403);
   abort_unless($design->items()->whereHas('designs')->exists(),422,'Add designs before notifying the customer.');
   $token=bin2hex(random_bytes(32));\Illuminate\Support\Facades\DB::table('pdt_workspace_links')->insert(['request_id'=>$design->id,'issued_by'=>$http->user()->id,'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(30),'created_at'=>now(),'updated_at'=>now()]);
   $designUrl=rtrim(config('pdt.public_url'),'/').'/concept-request/'.$design->id.'?access='.$token;
   $text.="\n\nView your designs: ".$designUrl;
  }
  $values=app(PdtCustomerIntakeNotifier::class)->values($intake);$values['custom_email']=$intake->email;$values['reply_message']=$designUrl?$service->designLinkMessage($text,$designUrl):$text;
  $confirmation=$http->boolean('confirmation');$key=$confirmation?'key_email_pdt_customer_intake_confirmation':'key_email_pdt_customer_intake_reply';
  if(!$confirmation)abort_unless(PdtInquiryEmail::where('intake_id',$intake->id)->where('channel','customer')->where('direction','outbound')->where('status','sent')->exists(),422,'Send a customer confirmation first to establish this email thread.');
  $sent=$service->send($intake,$key,$values,'customer',$http->user()->id,'reply:'.$intake->id.':'.$data['request_id'],$confirmation?null:$text);
  if(!$sent)return response()->json(['message'=>'Email was not confirmed as sent. Check the email timeline and System Configuration before retrying.'],502);
  return response()->json(['message'=>'Email sent to the customer.']);
 }
}
