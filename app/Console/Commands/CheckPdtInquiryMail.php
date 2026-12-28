<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use App\Models\EmailNotification;
class CheckPdtInquiryMail extends Command{
 protected $signature='pdt:check-inquiry-mail {--connect : Test read-only IMAP login without fetching or changing any messages}';
 protected $description='Check inquiry email configuration without displaying mailbox credentials';
 public function handle(\App\Services\PdtImapMailbox $mailbox){
  $errors=[];foreach(['pdt_inquiry_emails','pdt_inquiry_mailbox_cursors'] as $table)if(!Schema::hasTable($table))$errors[]='Run the inquiry email history migration (missing '.$table.').';
  $errors=array_merge($errors,$mailbox->configurationErrors());
  if(!Schema::hasTable('email_notifications'))$errors[]='System Configuration email table is unavailable.';
  else foreach(['key_email_pdt_customer_intake','key_email_pdt_customer_intake_confirmation','key_email_pdt_customer_intake_reply'] as $key){$template=EmailNotification::where('template_key',$key)->first();if(!$template || (int)$template->active!==1){$errors[]='Enable System Configuration template '.$key.'.';continue;}if($key!=='key_email_pdt_customer_intake'){ $custom=json_decode($template->custom_email ?? '{}',true);if(empty($custom['to']['custom_email']))$errors[]='Enable Custom Email To for '.$key.'.';}}
  $this->info('Incoming sync: '.(config('pdt_inquiry_mail.enabled')?'enabled':'disabled'));
  $this->line('Mailbox access is read-only. Messages stay available in Roundcube.');
  if($errors){foreach($errors as $error)$this->error($error);return 1;}
  if($this->option('connect')){try{$mailbox->open();$mailbox->validity();$this->info('Read-only mailbox connection succeeded. No messages were fetched or modified.');}catch(\Throwable $e){$this->error('Read-only mailbox connection failed. Check credentials, network access and TLS certificate.');if($e instanceof \RuntimeException)$this->line($e->getMessage());return 1;}finally{$mailbox->close();}}
  $this->info('Inquiry mail setup checks passed.');return 0;
 }
}
