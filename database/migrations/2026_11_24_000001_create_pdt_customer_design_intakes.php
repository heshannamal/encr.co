<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreatePdtCustomerDesignIntakes extends Migration{
 public function up(){Schema::create('pdt_customer_design_intakes',function(Blueprint $t){$t->id();$t->string('club',180);$t->string('customer_name',180);$t->string('email');$t->string('phone',50)->nullable();$t->json('details');$t->json('attachments')->nullable();$t->string('status',30)->default('received')->index();$t->unsignedBigInteger('design_request_id')->nullable()->unique();$t->unsignedBigInteger('forwarded_by')->nullable();$t->timestamp('forwarded_at')->nullable();$t->timestamps();});Schema::table('pdt_design_requests',function(Blueprint $t){$t->unsignedBigInteger('customer_intake_id')->nullable()->unique();});}
 public function down(){Schema::table('pdt_design_requests',function(Blueprint $t){$t->dropColumn('customer_intake_id');});Schema::dropIfExists('pdt_customer_design_intakes');}
}
