<?php
namespace App\Services;
use App\Models\PdtInquiryEmail;
use App\Models\EmailNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
class PdtInquiryEmailService{
 public function send($intake,string $key,array $values,string $channel,?int $userId=null,?string $requestKey=null,?string $replyText=null):bool{
  if(!Schema::hasTable('pdt_inquiry_emails'))return app(EmailNotificationBuilderService::class)->sendEmailFromTemplate($key,$values);
  $lock=Cache::lock('pdt-inquiry-send:'.($requestKey ?: $intake->id.':'.$key),180);if(!$lock->get())return false;
  try{
   $existing=$requestKey?PdtInquiryEmail::where('request_key',$requestKey)->first():null;
   if($existing){abort_unless((int)$existing->intake_id===(int)$intake->id,409);if($existing->status==='sent')return true;abort_if($existing->status==='pending'||$existing->status==='uncertain',409,'Delivery is not confirmed. Check the mailbox before sending again.');$existing->update(['request_key'=>null]);}
   $root=$channel==='customer'?PdtInquiryEmail::where('intake_id',$intake->id)->where('channel','customer')->where('status','sent')->where('direction','outbound')->orderBy('id')->first():null;
   if($replyText!==null && !$root)throw new \RuntimeException('Send the customer confirmation first to establish the email conversation.');
   $parent=$root?PdtInquiryEmail::where('intake_id',$intake->id)->where('channel','customer')->whereIn('status',['sent','received'])->orderByDesc('id')->first():null;
   $domain=config('pdt_inquiry_mail.message_id_domain','encr.co');if(!preg_match('/^[a-z0-9.-]+$/i',$domain))$domain='encr.co';
   $record=PdtInquiryEmail::create(['intake_id'=>$intake->id,'user_id'=>$userId,'channel'=>$channel,'direction'=>'outbound','status'=>'pending','template_key'=>$key,'request_key'=>$requestKey,'message_id'=>Str::uuid().'@'.$domain,'in_reply_to'=>$parent?$parent->message_id:null,'references'=>$parent?trim(($parent->references ?? '').' <'.$parent->message_id.'>'):null,'body_text'=>$replyText,'occurred_at'=>now()]);
   $template=EmailNotification::where('template_key',$key)->first();if(!$template || (int)$template->active!==1){$record->update(['status'=>'not_sent','error'=>'Template is missing or disabled in System Configuration.']);return false;}
   $prepared=false;$preparedSwift=null;$options=['message_id'=>$record->message_id,'in_reply_to'=>$record->in_reply_to,'references'=>$record->references];
   if($root)$options['thread_subject']=preg_match('/^re:/i',$root->subject)?$root->subject:'Re: '.$root->subject;
   if(config('pdt_inquiry_mail.reply_to'))$options['reply_to']=config('pdt_inquiry_mail.reply_to');
   $options['on_prepared']=function($message)use($record,$intake,$channel,&$prepared,&$preparedSwift){$swift=$message->getSwiftMessage();$to=array_keys($swift->getTo() ?? []);if($channel==='customer'&&!in_array(strtolower($intake->email),array_map('strtolower',$to),true))throw new \RuntimeException('Enable Custom Email To for the customer template.');$prepared=true;$preparedSwift=$swift;$record->update(['subject'=>$swift->getSubject(),'from_email'=>array_key_first($swift->getFrom() ?? []),'recipients'=>['to'=>$to,'cc'=>array_keys($swift->getCc() ?? []),'bcc'=>array_keys($swift->getBcc() ?? [])],'body_text'=>$this->plainText((string)$swift->getBody())]);};
   try{$sent=app(EmailNotificationBuilderService::class)->sendEmailFromTemplate($key,$values,$options);$record->update(array_merge($this->htmlAttributes($preparedSwift),['body_text'=>$preparedSwift?$this->plainText((string)$preparedSwift->getBody()):$record->body_text,'status'=>$sent&&$prepared?'sent':($prepared?'uncertain':'not_sent'),'error'=>$sent&&$prepared?null:($prepared?'The mail transport did not confirm delivery. Check the mailbox before retrying.':'No message was prepared. Check template recipients and environment settings.')]));return $sent&&$prepared;}
   catch(\Throwable $e){$record->update(array_merge($this->htmlAttributes($preparedSwift),['body_text'=>$preparedSwift?$this->plainText((string)$preparedSwift->getBody()):$record->body_text,'status'=>$prepared?'uncertain':'failed','error'=>$prepared?'Delivery is uncertain. Check the mailbox before retrying.':'Email could not be prepared. Check System Configuration.']));return false;}
  }finally{$lock->release();}
 }
 private function htmlAttributes($swift):array{
  if(!$swift || !Schema::hasColumn('pdt_inquiry_emails','body_html'))return [];
  $html=null;if(strtolower($swift->getContentType())==='text/html')$html=(string)$swift->getBody();
  foreach($swift->getChildren() as $part)if(strtolower($part->getContentType())==='text/html'){$html=(string)$part->getBody();break;}
  return ['body_html'=>$html ? mb_substr($html,0,1000000) : null];
 }
 public function designLinkMessage(string $text,string $url):\Illuminate\Support\HtmlString{
  // Escape the message first; only the server-generated link becomes HTML.
  $escaped=e($text);if(!preg_match('~^https?://~i',$url))return new \Illuminate\Support\HtmlString($escaped);
  return new \Illuminate\Support\HtmlString(str_replace(e($url),'<a href="'.e($url).'" target="_blank" rel="noopener noreferrer" style="color:#0d9488;text-decoration:underline;font-weight:600">Click here to view</a>',$escaped));
 }
 public function plainText(string $html):string{return trim(html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div|\/tr)>/i',"\n",$html)),ENT_QUOTES|ENT_HTML5,'UTF-8'));}
 public function matchingIntake(array $message){
  preg_match_all('/<([^<>\s]+)>/',($message['in_reply_to'] ?? '').' '.($message['references'] ?? ''),$matches);$refs=array_slice(array_unique($matches[1]),-100);if(!$refs)return null;
  $parent=PdtInquiryEmail::whereIn('message_id',$refs)->where('channel','customer')->whereIn('status',['sent','received'])->orderByDesc('id')->first();if(!$parent)return null;
  $intake=\App\Models\PdtCustomerDesignIntake::find($parent->intake_id);return $intake&&strcasecmp(trim($message['from'] ?? ''),trim($intake->email))===0?$intake:null;
 }
 public function receive(array $message):bool{
  $id=trim($message['message_id'] ?? '',"<> \t\r\n");if(!$id||strlen($id)>255||preg_match('/[<>\s]/',$id)||PdtInquiryEmail::where('message_id',$id)->exists())return false;
  $intake=$this->matchingIntake($message);if(!$intake)return false;
  preg_match_all('/<([^<>\s]+)>/',($message['in_reply_to'] ?? '').' '.($message['references'] ?? ''),$matches);$refs=array_slice(array_unique($matches[1]),-100);
  $parent=PdtInquiryEmail::whereIn('message_id',$refs)->where('intake_id',$intake->id)->where('channel','customer')->whereIn('status',['sent','received'])->orderByDesc('id')->first();
  try{$occurred=empty($message['date'])?now():\Carbon\Carbon::parse($message['date']);if($occurred->isFuture())$occurred=now();}catch(\Throwable $e){$occurred=now();}
  $extra=Schema::hasColumn('pdt_inquiry_emails','body_html')?['body_html'=>isset($message['body_html'])?mb_substr($message['body_html'],0,1000000):null]:[];
  $email=PdtInquiryEmail::firstOrCreate(['message_id'=>$id],array_merge($extra,['intake_id'=>$intake->id,'channel'=>'customer','direction'=>'inbound','status'=>'received','in_reply_to'=>$parent->message_id,'references'=>implode(' ',array_map(fn($ref)=>'<'.$ref.'>',$refs)),'subject'=>mb_substr($message['subject'] ?? '',0,1000),'from_email'=>$message['from'],'recipients'=>$message['recipients'] ?? [],'body_text'=>mb_substr($message['body'] ?? '',0,1000000),'occurred_at'=>$occurred]));return $email->wasRecentlyCreated;
 }
}
