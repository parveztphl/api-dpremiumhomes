<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->string('profession')->nullable();
            $table->string('phone');

            $table->enum('visiting_hour', [
                'morning',
                'afternoon',
                'evening',
            ]);

            $table->enum('booking_time', [
                '1 week',
                '2 weeks',
                '3 weeks',
                '4 weeks',
            ]);

            $table->enum('area', [
                'Jalshiri Abashon',
                'Ashulia Model Town',
                'Bashundhara Residential Area',
                'The Premium Royal City',
                'The Premium Smart City',
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
