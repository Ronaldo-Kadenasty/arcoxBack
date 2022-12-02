<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use phpDocumentor\Reflection\Types\Nullable;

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
            $table->string('slug')->unique();
            $table->string('name')->unique();
            $table->text('description')->nullable()->default(null);
            $table->integer('stock')->default(0);
            $table->integer('udv_max_stock')->default(30);
            $table->string('barcode')->unique();
            $table->decimal('net_cost',10,2)->default(0);
            $table->decimal('price',10,2)->default(0);
            $table->decimal('last_price',10,2)->default(0);
            $table->integer('total_package')->default(0);
            $table->integer('pieces_per_package')->nullable()->default(null);
            $table->decimal('profit_percentage',10,2)->default(0);
            $table->string('image')->nullable()->default(null);
            $table->enum('type', ['package', 'piece']);
            $table->unsignedBigInteger('piece_id')->nullable()->default(null);
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('provider_id')->nullable()->default(null);

            $table->foreign('piece_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('provider_id')->references('id')->on('providers')->onDelete('cascade');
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
