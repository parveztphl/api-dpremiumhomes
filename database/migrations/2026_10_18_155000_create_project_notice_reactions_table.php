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
        Schema::create('project_notice_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_notice_id')->constrained('project_notices')->onDelete('cascade');
            $table->string('user_id', 100)->index();
            $table->enum('reaction_type', ['like', 'love', 'clap']);
            $table->timestamps();

            $table->unique(['project_notice_id', 'user_id'], 'unique_notice_user_reaction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_notice_reactions');
    }
};
