<?php
namespace App\Services;
/** Native IMAP adapter. Never changes read flags, folders, or message contents. */
class PdtImapMailbox{
 private $connection;
 private $mailbox;
 private $lastHtml=null;
 public function lastHtml():?string{return $this->lastHtml;}
 public function configurationErrors():array{
  $errors=[];$host=config('pdt_inquiry_mail.host');$port=(int)config('pdt_inquiry_mail.port');$folder=config('pdt_inquiry_mail.folder','INBOX');
  if(!function_exists('imap_open'))$errors[]='The CLI PHP IMAP extension is not enabled.';
  if(!$host||!preg_match('/^[a-z0-9.-]+$/i',$host))$errors[]='Set a valid IMAP hostname.';
  if($port<1||$port>65535)$errors[]='Set a valid IMAP port.';
  if(!in_array(config('pdt_inquiry_mail.encryption'),['ssl','tls'],true))$errors[]='IMAP encryption must be ssl or tls.';
  if(!config('pdt_inquiry_mail.username'))$errors[]='Set the IMAP mailbox username.';
  if(!config('pdt_inquiry_mail.password'))$errors[]='Set the IMAP mailbox password privately on the server.';
  if(!$folder||preg_match('/[{}\r\n]/',$folder))$errors[]='Set a valid IMAP folder.';
  $reply=config('pdt_inquiry_mail.reply_to');if(!$reply||!filter_var($reply,FILTER_VALIDATE_EMAIL))$errors[]='Set a valid inquiry reply-to email that delivers to the monitored mailbox.';
  return $errors;
 }
 public function open():void{
  if($this->configurationErrors())throw new \RuntimeException('Complete the inquiry mailbox configuration. Run pdt:check-inquiry-mail for details.');
  $this->mailbox='{'.config('pdt_inquiry_mail.host').':'.(int)config('pdt_inquiry_mail.port').'/imap/'.config('pdt_inquiry_mail.encryption').'}'.config('pdt_inquiry_mail.folder');
  imap_timeout(IMAP_OPENTIMEOUT,15);imap_timeout(IMAP_READTIMEOUT,30);
  $this->connection=@imap_open($this->mailbox,config('pdt_inquiry_mail.username'),config('pdt_inquiry_mail.password'),OP_READONLY,1);
  if(!$this->connection)throw new \RuntimeException('Cannot connect to the inquiry mailbox. Check credentials and the TLS certificate.');
 }
 public function validity():int{$status=imap_status($this->connection,$this->mailbox,SA_UIDVALIDITY);if(!$status)throw new \RuntimeException('Cannot read mailbox UID validity.');return (int)$status->uidvalidity;}
 public function uids(int $last):array{
  $criteria = $last
      ? 'ALL'
      : 'SINCE "'.now()->subDays(max(1, (int) config('pdt_inquiry_mail.initial_lookback_days', 14)))->format('d-M-Y').'"';
  $uids=imap_search($this->connection,$criteria,SE_UID) ?: [];sort($uids,SORT_NUMERIC);return array_slice(array_values(array_filter($uids,fn($uid)=>(int)$uid>$last)),0,100);
 }
 public function headers(int $uid):array{
  $raw=imap_fetchheader($this->connection,$uid,FT_UID);if($raw===false)throw new \RuntimeException('Mailbox header fetch failed; retry without advancing the cursor.');$header=imap_rfc822_parse_headers($raw);$from=$header->from[0] ?? null;
  return ['message_id'=>$header->message_id ?? '','in_reply_to'=>$header->in_reply_to ?? '','references'=>$header->references ?? '','from'=>$from&&isset($from->mailbox,$from->host)?$from->mailbox.'@'.$from->host:'','subject'=>$this->decodeHeader($header->subject ?? ''),'date'=>$header->date ?? null,'recipients'=>['to'=>array_map(fn($address)=>($address->mailbox ?? '').'@'.($address->host ?? ''),$header->to ?? [])]];
 }
 public function bodyText(int $uid):string{
  $this->lastHtml=null;
  $structure=imap_fetchstructure($this->connection,$uid,FT_UID);if(!$structure)throw new \RuntimeException('Mailbox structure fetch failed.');$parts=$this->body($uid,$structure);
  $this->lastHtml=$parts['html'] ?: null;
  return $parts['plain'] ?: app(PdtInquiryEmailService::class)->plainText($parts['html']);
 }
 public function close():void{if($this->connection){imap_close($this->connection);$this->connection=null;}}
 private function charset(string $text,string $charset):string{try{return mb_convert_encoding($text,'UTF-8',$charset==='default'?'UTF-8':$charset);}catch(\ValueError $e){return mb_convert_encoding($text,'UTF-8','UTF-8');}}
 private function decodeHeader(string $value):string{$text='';foreach(imap_mime_header_decode($value) ?: [] as $part)$text.=$this->charset($part->text,$part->charset);return $text;}
 private function body(int $uid,$part,string $number='',int $depth=0):array{
  $result=['plain'=>'','html'=>''];if($depth>20||strtolower($part->disposition ?? '')==='attachment')return $result;
  if(!empty($part->parts)){foreach($part->parts as $i=>$child){$childNumber=$number===''?(string)($i+1):$number.'.'.($i+1);$text=$this->body($uid,$child,$childNumber,$depth+1);foreach(['plain','html'] as $type)$result[$type]=mb_substr($result[$type].$text[$type],0,1000000);}return $result;}
  if((int)$part->type!==0||(int)($part->bytes ?? 0)>1000000)return $result;
  $body=imap_fetchbody($this->connection,$uid,$number===''?'1':$number,FT_UID|FT_PEEK);if($body===false)throw new \RuntimeException('Mailbox body fetch failed.');
  if((int)$part->encoding===3)$body=base64_decode($body,true) ?: '';elseif((int)$part->encoding===4)$body=quoted_printable_decode($body);
  $charset='UTF-8';foreach($part->parameters ?? [] as $parameter)if(strtolower($parameter->attribute)==='charset')$charset=$parameter->value;
  $result[strtoupper($part->subtype ?? '')==='HTML'?'html':'plain']=mb_substr($this->charset($body,$charset),0,1000000);return $result;
 }
}
