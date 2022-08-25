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
        Schema::create('bills', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('udv_id');
            $table->decimal('travel_expenses', 10,2)->nullable()->default(0);
            $table->decimal('toll_booths', 10,2)->nullable()->default(0);
            $table->decimal('gasoline', 10,2)->nullable()->default(0);
            $table->decimal('others', 10,2)->nullable()->default(0);
            $table->text('description')->nullable()->default()->default(null);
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
        Schema::dropIfExists('bills');
    }
};
