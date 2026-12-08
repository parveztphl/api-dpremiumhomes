<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            if (!Schema::hasColumn('blogs', 'content')) {
                $table->longText('content')->nullable();
            }
            if (!Schema::hasColumn('blogs', 'author')) {
                $table->string('author')->nullable();
            }
            if (!Schema::hasColumn('blogs', 'category')) {
                $table->string('category')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn(['content', 'author', 'category']);
        });
    }
};
