<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryAddedOrderItemsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('inventory_added_order_items')) {
            Schema::create('inventory_added_order_items', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('inventory_added_order_id')->index();
                $table->unsignedInteger('order_id')->index();
                $table->unsignedInteger('order_item_id')->index();
                $table->unsignedInteger('inventory_type_id');
                $table->string('inventory_type_name')->nullable();
                $table->unsignedInteger('sent_by')->nullable();
                $table->timestamps();

                $table->unique(['inventory_added_order_id', 'order_item_id'], 'inv_added_order_item_unique');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('inventory_added_order_items');
    }
}
