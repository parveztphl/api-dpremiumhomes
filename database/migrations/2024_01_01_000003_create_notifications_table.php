<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);          // auction_live, auction_upcoming, stream_live, new_property, admin_message
            $table->string('title', 150);
            $table->string('message', 500);
            $table->string('image', 500)->nullable();
            $table->string('link', 255)->default('/notifications');
            $table->boolean('requires_auth')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
