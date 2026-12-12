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
        if (!Schema::hasTable('about_settings')) {
            Schema::create('about_settings', function (Blueprint $table) {
                $table->id();
                $table->string('hero_image')->nullable();
                $table->string('stats_clients')->nullable()->default('1200+');
                $table->string('stats_rating')->nullable()->default('4.9/5');
                $table->string('stats_satisfaction')->nullable()->default('98%');
                $table->string('stats_projects')->nullable()->default('52+');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('about_settings');
    }
};
