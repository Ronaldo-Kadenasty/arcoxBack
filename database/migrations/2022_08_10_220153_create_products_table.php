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
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('slug');
            $table->string('name');
            $table->text('description')->nullable()->default(null);
            $table->integer('stock')->nullable()->default(0);
            $table->integer('barcode')->nullable()->default(null);
            $table->decimal('net_cost',10,2)->nullable()->default(0);
            $table->decimal('price',10,2)->nullable()->default(0);
            $table->unsignedBigInteger('category_id')->nullable()->default(null);

            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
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
        Schema::dropIfExists('products');
    }
};
