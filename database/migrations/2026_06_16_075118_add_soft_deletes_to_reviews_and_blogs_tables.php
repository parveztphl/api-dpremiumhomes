<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── reviews table: fix ghost state then add soft deletes ──
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            // Check if reviews truly exists (not ghost) using information_schema
            $exists = DB::select("
                SELECT COUNT(*) as cnt
                FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'reviews'
                AND TABLE_TYPE = 'BASE TABLE'
            ");
            $tableExists = ($exists[0]->cnt ?? 0) > 0;

            if (!$tableExists) {
                // Ghost entry — use raw CREATE to bypass Laravel's Schema builder
                DB::statement("
                    CREATE TABLE `reviews` (
                        `id` bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
                        `name` varchar(255) NOT NULL,
                        `role` varchar(255) NULL,
                        `rating` int NOT NULL DEFAULT 5,
                        `videoUrl` varchar(255) NULL,
                        `review` text NULL,
                        `date` varchar(255) NULL,
                        `project` varchar(255) NULL,
                        `image` varchar(255) NULL,
                        `created_at` timestamp NULL,
                        `updated_at` timestamp NULL,
                        `deleted_at` timestamp NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            } else {
                // Table really exists — add missing columns (MySQL 8 & MariaDB compatible)
                if (!Schema::hasColumn('reviews', 'image')) {
                    Schema::table('reviews', function (Blueprint $table) {
                        $table->string('image')->nullable();
                    });
                }
                if (!Schema::hasColumn('reviews', 'deleted_at')) {
                    Schema::table('reviews', function (Blueprint $table) {
                        $table->softDeletes();
                    });
                }
            }

            // Add soft deletes to blogs
            if (!Schema::hasColumn('blogs', 'deleted_at')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->softDeletes();
                });
            }

        } else {
            // SQLite path
            if (!Schema::hasColumn('reviews', 'image')) {
                Schema::table('reviews', function (Blueprint $table) {
                    $table->string('image')->nullable();
                });
            }
            if (!Schema::hasColumn('reviews', 'deleted_at')) {
                Schema::table('reviews', function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
            if (!Schema::hasColumn('blogs', 'deleted_at')) {
                Schema::table('blogs', function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('blogs', 'deleted_at')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }
        if (Schema::hasColumn('reviews', 'deleted_at')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }
    }
};
