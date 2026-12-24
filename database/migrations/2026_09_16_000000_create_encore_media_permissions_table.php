<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEncoreMediaPermissionsTable extends Migration
{
    public function up()
    {
        Schema::create('encore_media_permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->index();
            $table->text('relative_path');
            $table->char('path_hash', 64);
            $table->boolean('can_view')->default(true);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->unsignedInteger('granted_by')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();

            $table->unique(['user_id', 'path_hash'], 'encore_media_user_path_unique');
            $table->index(['user_id', 'active'], 'encore_media_user_active_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('encore_media_permissions');
    }
}
