<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreatePdtRequestTimelineEvents extends Migration{
 public function up(){Schema::create('pdt_request_timeline_events',function(Blueprint $table){$table->bigIncrements('id');$table->unsignedBigInteger('request_id')->index();$table->unsignedBigInteger('user_id')->nullable();$table->string('title');$table->text('description')->nullable();$table->timestamps();});}
 public function down(){Schema::dropIfExists('pdt_request_timeline_events');}
}
