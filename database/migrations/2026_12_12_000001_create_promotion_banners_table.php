<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('promotion_banners')) {
            Schema::create('promotion_banners', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->string('badge', 100)->nullable();
                $table->text('description')->nullable();
                $table->text('image')->nullable();
                $table->text('mobile_image')->nullable();
                $table->string('cta_text', 120)->nullable();
                $table->string('cta_link', 500)->nullable();
                $table->boolean('open_in_new_tab')->default(false);

                // Display & placement configuration
                $table->string('display_type', 30)->default('banner'); // banner, popup, floating
                $table->string('position', 30)->default('top');        // top, bottom, hero_below, center
                $table->json('target_routes')->nullable();             // e.g. ["*"], ["/", "/projects", "/property/*"]
                $table->json('exclude_routes')->nullable();            // e.g. ["/admin/*", "/tphl-forms/*"]

                // Activation, ordering & scheduling
                $table->boolean('is_active')->default(true)->index();
                $table->integer('priority')->default(0)->index();      // Higher value = shown first
                $table->timestamp('start_at')->nullable();
                $table->timestamp('end_at')->nullable();

                // UI behavior & styling
                $table->unsignedInteger('delay_seconds')->default(0);
                $table->boolean('is_dismissible')->default(true);
                $table->string('background_color', 50)->nullable();
                $table->string('text_color', 50)->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_banners');
    }
};
