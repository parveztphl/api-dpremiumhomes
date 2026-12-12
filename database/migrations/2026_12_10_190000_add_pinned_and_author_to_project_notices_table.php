<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_notices')) {
            return;
        }

        Schema::table('project_notices', function (Blueprint $table) {
            if (!Schema::hasColumn('project_notices', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('image');
            }
            if (!Schema::hasColumn('project_notices', 'author_name')) {
                $table->string('author_name', 255)->nullable()->after('is_pinned');
            }
            if (!Schema::hasColumn('project_notices', 'author_role')) {
                $table->string('author_role', 100)->nullable()->after('author_name');
            }
        });

        if (!Schema::hasIndex('project_notices', 'project_notices_project_pinned_idx')) {
            Schema::table('project_notices', function (Blueprint $table) {
                $table->index(['project_id', 'is_pinned', 'created_at'], 'project_notices_project_pinned_idx');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('project_notices')) {
            return;
        }

        Schema::table('project_notices', function (Blueprint $table) {
            if (Schema::hasIndex('project_notices', 'project_notices_project_pinned_idx')) {
                $table->dropIndex('project_notices_project_pinned_idx');
            }
            foreach (['author_role', 'author_name', 'is_pinned'] as $col) {
                if (Schema::hasColumn('project_notices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
