<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('virtual_tours', function (Blueprint $table) {
            if (!Schema::hasColumn('virtual_tours', 'project_id')) {
                $table->unsignedBigInteger('project_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('virtual_tours', 'project_name')) {
                $table->string('project_name', 255)->nullable()->after('project_id');
            }
            if (!Schema::hasColumn('virtual_tours', 'location')) {
                $table->string('location', 255)->nullable()->after('project_name');
            }
        });

        Schema::table('virtual_tours', function (Blueprint $table) {
            $table->index('project_id', 'virtual_tours_project_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('virtual_tours', function (Blueprint $table) {
            $table->dropIndex('virtual_tours_project_id_idx');
            foreach (['location', 'project_name', 'project_id'] as $col) {
                if (Schema::hasColumn('virtual_tours', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
