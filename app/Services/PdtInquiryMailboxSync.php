<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class PdtInquiryMailboxSync{
 public function sync():int{
  if(!config('pdt_inquiry_mail.enabled'))return 0;
  $mailbox=app(PdtImapMailbox::class);$mailbox->open();
  try{
   $validity=$mailbox->validity();$key=hash('sha256',config('pdt_inquiry_mail.host').':'.config('pdt_inquiry_mail.port').':'.config('pdt_inquiry_mail.username').':'.config('pdt_inquiry_mail.folder'));$table=DB::table('pdt_inquiry_mailbox_cursors');$cursor=(clone $table)->where('mailbox_key',$key)->first();
   if(!$cursor||(int)$cursor->uid_validity!==$validity){$table->updateOrInsert(['mailbox_key'=>$key],['uid_validity'=>$validity,'last_uid'=>0,'created_at'=>now(),'updated_at'=>now()]);$last=0;}else $last=(int)$cursor->last_uid;
   $count=0;$service=app(PdtInquiryEmailService::class);
   foreach($mailbox->uids($last) as $uid){
    $payload=$mailbox->headers((int)$uid);$intake=$service->matchingIntake($payload);
    if($intake && !\App\Models\PdtInquiryEmail::where('message_id',trim($payload['message_id'],"<> \t\r\n"))->exists()){$payload['body']=$mailbox->bodyText((int)$uid) ?: 'No inline message text. Attachments remain available in Roundcube.';if(\Illuminate\Support\Facades\Schema::hasColumn('pdt_inquiry_emails','body_html'))$payload['body_html']=$mailbox->lastHtml();if($service->receive($payload))$count++;}
    (clone $table)->where('mailbox_key',$key)->update(['last_uid'=>$uid,'updated_at'=>now()]);
   }
   return $count;
  }finally{$mailbox->close();}
 }
}
