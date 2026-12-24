<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserStorageFileTables extends Migration
{
    public function up()
    {
        Schema::create('user_storage_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('owner_id')->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('name');
            $table->text('relative_path');
            $table->text('original_relative_path')->nullable();
            $table->boolean('is_directory')->default(false)->index();
            $table->string('mime_type', 190)->nullable();
            $table->string('extension', 40)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('filesystem_inode', 64)->nullable()->index();
            $table->boolean('is_starred')->default(false)->index();
            $table->timestamp('trashed_at')->nullable()->index();
            $table->timestamp('last_opened_at')->nullable()->index();
            $table->timestamp('filesystem_modified_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'parent_id', 'trashed_at'], 'storage_items_folder_index');
        });

        Schema::create('user_storage_shares', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('item_id')->index();
            $table->unsignedInteger('owner_id')->index();
            $table->unsignedInteger('shared_with_user_id')->nullable()->index();
            $table->string('public_token', 64)->nullable()->unique();
            $table->string('permission', 20)->default('view');
            $table->string('password_hash')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedBigInteger('download_count')->default(0);
            $table->boolean('active')->default(true)->index();
            $table->timestamps();

            $table->index(['shared_with_user_id', 'active'], 'storage_shares_recipient_index');
        });

        Schema::create('user_storage_versions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('item_id')->index();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->unsignedInteger('version_number');
            $table->text('relative_path');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('mime_type', 190)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['item_id', 'version_number'], 'storage_versions_item_number_unique');
        });

        Schema::create('user_storage_uploads', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('user_id')->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedBigInteger('replace_item_id')->nullable()->index();
            $table->string('original_name');
            $table->text('temporary_path');
            $table->unsignedBigInteger('total_size');
            $table->unsignedInteger('chunk_size');
            $table->unsignedInteger('total_chunks');
            $table->unsignedInteger('uploaded_chunks')->default(0);
            $table->string('expected_checksum', 64)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('user_storage_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->index();
            $table->unsignedBigInteger('item_id')->nullable()->index();
            $table->string('action', 50)->index();
            $table->longText('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'created_at'], 'storage_activities_user_date_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_storage_activities');
        Schema::dropIfExists('user_storage_uploads');
        Schema::dropIfExists('user_storage_versions');
        Schema::dropIfExists('user_storage_shares');
        Schema::dropIfExists('user_storage_items');
    }
}
