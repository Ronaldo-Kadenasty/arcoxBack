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
        Schema::create('cargo_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->decimal('total_expense', 10,2)->default(0);
            $table->decimal('partial_expense', 10,2)->default(0);
            $table->decimal('expense_percentage', 10,2)->default(0);
            $table->decimal('total', 10,2)->default(0);
            $table->integer('items');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('udv_id')->nullable()->default(null);
            $table->unsignedBigInteger('provider_id')->nullable()->default(null);
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('udv_id')->references('id')->on('udvs')->onDelete('cascade');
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
        Schema::dropIfExists('cargo_details');
    }
};
