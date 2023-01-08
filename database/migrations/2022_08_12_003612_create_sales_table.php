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
        Schema::create('sales', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('sale_code')->nullable()->default(null);
            $table->decimal('total_before_discounts', 10,2)->default(0);
            $table->decimal('total', 10,2)->default(0);
            $table->integer('items');
            $table->decimal('cash', 10,2);
            $table->decimal('change', 10,2);
            $table->boolean('give_away')->default(false);
            $table->decimal('discount_for_gift_products', 10,2)->default(0);
            $table->decimal('discount_for_purchase_quantity', 10,2)->default(0);
            $table->integer('gift_products')->default(0);
            $table->enum('status', ['paid', 'pending', 'cancelled'])->default('paid');
            $table->unsignedBigInteger('client_id')->nullable()->default(null);
            $table->unsignedBigInteger('seller_id')->nullable()->default(null);
            $table->unsignedBigInteger('udv_id')->nullable()->default(null);
            $table->foreign('client_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('seller_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('udv_id')->references('id')->on('udvs')->onDelete('cascade');
            $table->timestamp('date')->nullable()->default(null);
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
        Schema::dropIfExists('sales');
    }
};
