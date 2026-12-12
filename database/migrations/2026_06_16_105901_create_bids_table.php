<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bids', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('auction_id');
            $table->integer('user_id');
            $table->string('user_name');
            $table->string('user_email');
            $table->decimal('amount', 16, 2)->nullable();
            $table->timestamps();

            $table->foreign('auction_id')
                  ->references('id')
                  ->on('auctions')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bids');
    }
};
