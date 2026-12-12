<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('virtual_tours')) {
            return;
        }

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

        if (!Schema::hasIndex('virtual_tours', 'virtual_tours_project_id_idx')) {
            Schema::table('virtual_tours', function (Blueprint $table) {
                $table->index('project_id', 'virtual_tours_project_id_idx');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('virtual_tours')) {
            return;
        }

        Schema::table('virtual_tours', function (Blueprint $table) {
            if (Schema::hasIndex('virtual_tours', 'virtual_tours_project_id_idx')) {
                $table->dropIndex('virtual_tours_project_id_idx');
            }
            foreach (['location', 'project_name', 'project_id'] as $col) {
                if (Schema::hasColumn('virtual_tours', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
