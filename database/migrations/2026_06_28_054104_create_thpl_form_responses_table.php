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
        if (!Schema::hasTable('thpl_form_responses')) {
            Schema::create('thpl_form_responses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('thpl_form_id')->constrained('thpl_forms')->onDelete('cascade');
                $table->json('data_json')->nullable();
                $table->boolean('is_exported')->default(false);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('thpl_form_responses');
    }
};
