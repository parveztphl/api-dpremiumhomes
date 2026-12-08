<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Change personal_access_tokens.tokenable_id to VARCHAR(36) to support UUID tokenable_id FIRST
        DB::statement('ALTER TABLE personal_access_tokens MODIFY tokenable_id VARCHAR(36) NOT NULL');

        // 2. Change users.id to CHAR(36) UUID
        DB::statement('ALTER TABLE users MODIFY id CHAR(36) NOT NULL');

        // Update any existing non-UUID user records
        $users = DB::table('users')->get();
        foreach ($users as $user) {
            if (!Str::isUuid($user->id)) {
                $newUuid = (string) Str::uuid();

                // Update any personal_access_tokens if linked
                DB::table('personal_access_tokens')
                    ->where('tokenable_type', 'App\\Models\\User')
                    ->where('tokenable_id', (string) $user->id)
                    ->update(['tokenable_id' => $newUuid]);

                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['id' => $newUuid]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE personal_access_tokens MODIFY tokenable_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE users MODIFY id BIGINT UNSIGNED AUTO_INCREMENT');
    }
};
