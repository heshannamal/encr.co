<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreatePdtInquiryEmailHistory extends Migration{
 public function up(){
  Schema::create('pdt_inquiry_emails',function(Blueprint $t){$t->id();$t->unsignedBigInteger('intake_id')->index();$t->unsignedBigInteger('user_id')->nullable();$t->string('channel',20);$t->string('direction',10);$t->string('status',20);$t->string('template_key')->nullable();$t->string('request_key',100)->nullable()->unique();$t->string('message_id',255)->unique();$t->string('in_reply_to',255)->nullable();$t->text('references')->nullable();$t->text('subject')->nullable();$t->string('from_email')->nullable();$t->json('recipients')->nullable();$t->longText('body_text')->nullable();$t->text('error')->nullable();$t->timestamp('occurred_at')->nullable()->index();$t->timestamps();});
  Schema::create('pdt_inquiry_mailbox_cursors',function(Blueprint $t){$t->id();$t->string('mailbox_key',64)->unique();$t->unsignedBigInteger('uid_validity');$t->unsignedBigInteger('last_uid')->default(0);$t->timestamps();});
 }
 public function down(){Schema::dropIfExists('pdt_inquiry_mailbox_cursors');Schema::dropIfExists('pdt_inquiry_emails');}
}
