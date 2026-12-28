<?php
namespace App\Services;
use Illuminate\Support\Facades\Cache;
class PdtInquiryMailStatus{
 private function key():string{return 'pdt-inquiry-mail-status:'.hash('sha256',config('pdt_inquiry_mail.host').':'.config('pdt_inquiry_mail.username').':'.config('pdt_inquiry_mail.folder'));}
 public function record(bool $success,int $count=0):void{
  $previous=Cache::get($this->key(),[]);Cache::put($this->key(),array_merge($previous,['state'=>$success?'ok':'error','last_attempt_at'=>now()->toIso8601String(),'last_success_at'=>$success?now()->toIso8601String():($previous['last_success_at'] ?? null),'imported_count'=>$success?$count:0]),now()->addDays(14));
 }
 public function get():array{
  if(!config('pdt_inquiry_mail.enabled'))return ['state'=>'disabled','message'=>'Incoming email sync is disabled. Configure the Roundcube mailbox IMAP settings on the server to enable it.'];
  $status=Cache::get($this->key(),[]);return array_merge(['state'=>'waiting','message'=>'Waiting for the first mailbox sync.'], $status, ['message'=>($status['state'] ?? '')==='error'?'The latest mailbox sync failed. Ask an administrator to check the server mailbox configuration.':(empty($status['last_success_at'])?'Waiting for the first mailbox sync.':'Incoming replies sync automatically. Emails remain unchanged in Roundcube.')]);
 }
}
