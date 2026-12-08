<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('title2')->nullable();
            $table->string('title3')->nullable();
            $table->string('title4')->nullable();
            $table->string('title5')->nullable();
            $table->string('title6')->nullable();
            $table->string('title7')->nullable();
            $table->string('title8')->nullable();
            $table->string('title9')->nullable();
            $table->string('title10')->nullable();
            $table->string('metaTitle')->nullable();
            $table->text('metaDescription')->nullable();
            $table->string('category')->nullable();
            $table->string('author')->nullable();
            $table->date('date')->nullable();
            $table->string('image')->nullable();
            $table->text('excerpt')->nullable();
            $table->text('excerpt2')->nullable();
            $table->text('excerpt3')->nullable();
            $table->text('excerpt4')->nullable();
            $table->text('excerpt5')->nullable();
            $table->text('excerpt6')->nullable();
            $table->text('excerpt7')->nullable();
            $table->text('excerpt8')->nullable();
            $table->text('excerpt9')->nullable();
            $table->text('excerpt10')->nullable();
            $table->integer('comments')->default(0);
            $table->string('readTime')->nullable();
            $table->longText('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blogs');
    }
};
