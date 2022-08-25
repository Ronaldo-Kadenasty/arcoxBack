<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('udv_products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('old_product_id');
            $table->string('slug');
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->integer('stock');
            $table->integer('udv_max_stock')->default(10);
            $table->string('barcode');
            $table->decimal('net_cost',10,2);
            $table->decimal('price',10,2);
            $table->string('image')->nullable()->default(null);
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('udv_id');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('udv_id')->references('id')->on('udvs')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('udv_products');
    }
};
