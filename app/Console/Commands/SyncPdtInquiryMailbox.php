<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
class SyncPdtInquiryMailbox extends Command{
 protected $signature='pdt:sync-inquiry-mail';
 protected $description='Read customer replies into inquiry email history without modifying the mailbox';
 public function handle(\App\Services\PdtInquiryMailboxSync $sync){
  if(!config('pdt_inquiry_mail.enabled')){$this->info('Inquiry mailbox sync is disabled.');return 0;}
  if(!Schema::hasTable('pdt_inquiry_emails')){$this->error('Run the inquiry email-history migration first.');return 1;}
  $lock=Cache::lock('pdt-inquiry-mailbox-sync',300);if(!$lock->get()){$this->info('A mailbox sync is already running.');return 0;}
  try{$count=$sync->sync();app(\App\Services\PdtInquiryMailStatus::class)->record(true,$count);$this->info('Imported '.$count.' customer replies.');return 0;}catch(\Throwable $e){app(\App\Services\PdtInquiryMailStatus::class)->record(false);$this->error('Inquiry mailbox sync failed. Check credentials, TLS, PHP IMAP support, and database setup.');\Log::warning('PDT inquiry mailbox sync failed',['exception'=>get_class($e)]);return 1;}finally{$lock->release();}
 }
}
