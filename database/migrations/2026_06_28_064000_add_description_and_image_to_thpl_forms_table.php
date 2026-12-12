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
        Schema::table('thpl_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('thpl_forms', 'description')) {
                $table->text('description')->nullable()->after('campaign_name');
            }
            if (!Schema::hasColumn('thpl_forms', 'header_image')) {
                $table->string('header_image')->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('thpl_forms', function (Blueprint $table) {
            $table->dropColumn(['description', 'header_image']);
        });
    }
};
