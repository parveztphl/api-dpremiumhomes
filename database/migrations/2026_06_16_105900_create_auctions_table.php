<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auctions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('user_id');
            $table->string('user_email');
            $table->string('user_name');
            $table->string('property_name');
            $table->string('property_slug')->nullable();
            $table->string('property_image')->nullable();
            $table->string('location')->nullable();
            $table->integer('beds')->default(0);
            $table->integer('size')->default(0);
            $table->string('type')->default('Pre Construction');
            $table->string('flat_no')->nullable();
            $table->decimal('paid_amount', 16, 2)->nullable();
            $table->decimal('starting_bid', 16, 2)->nullable();
            $table->decimal('reserve_price', 16, 2)->nullable();
            $table->integer('duration_days')->default(7);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('pending');
            $table->integer('winner_user_id')->nullable();
            $table->string('winner_user_name')->nullable();
            $table->string('winner_user_email')->nullable();
            $table->decimal('winning_bid', 16, 2)->nullable();
            $table->decimal('platform_fee_percent', 4, 2)->default(5.00);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auctions');
    }
};
