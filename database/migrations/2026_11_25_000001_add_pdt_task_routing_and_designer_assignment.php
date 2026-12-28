<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddPdtTaskRoutingAndDesignerAssignment extends Migration{
 public function up(){Schema::create('pdt_workflow_settings',function(Blueprint $t){$t->unsignedInteger('id')->primary();$t->json('values');$t->unsignedBigInteger('updated_by')->nullable();$t->timestamps();});Schema::create('pdt_project_task_links',function(Blueprint $t){$t->id();$t->string('source_type',30);$t->unsignedBigInteger('source_id');$t->unsignedBigInteger('task_id')->index();$t->timestamps();$t->unique(['source_type','source_id'],'pdt_task_source_unique');});Schema::table('pdt_design_requests',function(Blueprint $t){$t->unsignedBigInteger('assigned_designer_id')->nullable()->index();});}
 public function down(){Schema::table('pdt_design_requests',function(Blueprint $t){$t->dropColumn('assigned_designer_id');});Schema::dropIfExists('pdt_project_task_links');Schema::dropIfExists('pdt_workflow_settings');}
}
