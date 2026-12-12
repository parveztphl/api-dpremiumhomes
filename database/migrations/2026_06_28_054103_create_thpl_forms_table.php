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
        if (!Schema::hasTable('thpl_forms')) {
            Schema::create('thpl_forms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('form_user_id')->constrained('form_users')->onDelete('cascade');
                $table->string('campaign_name');
                $table->string('slug')->unique();
                $table->json('fields_json')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thpl_forms');
    }
};
