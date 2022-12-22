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
            $table->integer('udv_max_stock')->default(30);
            $table->string('barcode');
            $table->decimal('net_cost',10,2);
            $table->decimal('price',10,2);
            
            // $table->integer('total_package')->default(0);
            $table->integer('pieces_per_package')->nullable()->default(null);

            $table->string('image')->nullable()->default(null);
            $table->enum('type', ['package', 'piece']);

            $table->string('piece_barcode')->nullable()->default(null);
            $table->integer('total_pieces')->nullable()->default(0);

            // $table->unsignedBigInteger('piece_id')->nullable()->default(null);
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('udv_id');

            // $table->foreign('piece_id')->references('id')->on('products')->onDelete('cascade');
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
