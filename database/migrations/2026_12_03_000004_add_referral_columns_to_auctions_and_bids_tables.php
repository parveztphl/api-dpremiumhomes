<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('auctions')) {
            Schema::table('auctions', function (Blueprint $table) {
                if (!Schema::hasColumn('auctions', 'referral_status')) {
                    $table->string('referral_status')->default('none')->after('platform_fee_percent');
                }
                if (!Schema::hasColumn('auctions', 'referral_code_used')) {
                    $table->string('referral_code_used')->nullable()->after('referral_status');
                }
                if (!Schema::hasColumn('auctions', 'referral_amount')) {
                    $table->decimal('referral_amount', 16, 2)->nullable()->after('referral_code_used');
                }
                if (!Schema::hasColumn('auctions', 'referral_message')) {
                    $table->text('referral_message')->nullable()->after('referral_amount');
                }
            });
        }

        if (Schema::hasTable('bids')) {
            Schema::table('bids', function (Blueprint $table) {
                if (!Schema::hasColumn('bids', 'referral_code')) {
                    $table->string('referral_code')->nullable()->after('amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('auctions')) {
            Schema::table('auctions', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['referral_status', 'referral_code_used', 'referral_amount', 'referral_message'],
                    fn ($col) => Schema::hasColumn('auctions', $col)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('bids') && Schema::hasColumn('bids', 'referral_code')) {
            Schema::table('bids', function (Blueprint $table) {
                $table->dropColumn('referral_code');
            });
        }
    }
};
