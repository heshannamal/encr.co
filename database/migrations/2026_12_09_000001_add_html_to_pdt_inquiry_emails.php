<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddHtmlToPdtInquiryEmails extends Migration{
 public function up(){Schema::table('pdt_inquiry_emails',function(Blueprint $table){$table->longText('body_html')->nullable();});}
 public function down(){Schema::table('pdt_inquiry_emails',function(Blueprint $table){$table->dropColumn('body_html');});}
}
