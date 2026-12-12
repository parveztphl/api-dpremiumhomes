<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_referral_codes')) {
            Schema::create('user_referral_codes', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id')->unique('user_id');
                $table->string('referral_code')->unique('referral_code');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_referral_codes');
    }
};
