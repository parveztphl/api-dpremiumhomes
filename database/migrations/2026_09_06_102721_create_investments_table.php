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
        Schema::create('investments', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('contact_number');
            $table->string('email')->nullable();
            $table->text('address')->nullable();

            $table->string('social_link')->nullable();

            $table->string('timeline')->nullable();

            $table->string('investment_interest')->nullable();

            $table->string('contact_method')
                ->default('Phone Call');

            $table->string('discussion_availability')->nullable();

            $table->boolean('terms_agreement')
                ->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investments');
    }
};