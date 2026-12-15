<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['gold_premarkets', 'gold_trading_plans', 'gold_postmarkets', 'gold_journal_trades', 'gold_playbook_setups', 'gold_weekly_reviews'] as $table) {
            if (! Schema::hasColumn($table, 'instrument')) {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->string('instrument', 20)->default('gold_petal')->index();
                });
            }
        }
        if (! Schema::hasColumn('gold_premarkets', 'xagusd_direction')) {
            Schema::table('gold_premarkets', function (Blueprint $table): void {
                $table->string('xagusd_direction')->nullable();
            });
        }
        foreach (['gold_premarkets', 'gold_trading_plans', 'gold_postmarkets'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->unique(['user_id', 'instrument', 'trading_date']);
                $blueprint->dropUnique($table.'_user_id_trading_date_unique');
            });
        }
        Schema::table('gold_weekly_reviews', function (Blueprint $table): void {
            $table->unique(['user_id', 'instrument', 'week_start']);
            $table->dropUnique('gold_weekly_reviews_user_id_week_start_unique');
        });
        Schema::create('metal_daily_contexts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->string('dxy_direction')->nullable();
            $table->string('treasury_direction')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'trading_date']);
        });
        foreach (DB::table('gold_premarkets')->get(['user_id', 'trading_date', 'dxy_direction', 'treasury_direction']) as $plan) {
            DB::table('metal_daily_contexts')->insert(['user_id' => $plan->user_id, 'trading_date' => $plan->trading_date,
                'dxy_direction' => $plan->dxy_direction, 'treasury_direction' => $plan->treasury_direction,
                'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['gold_premarkets', 'gold_trading_plans', 'gold_postmarkets', 'gold_journal_trades', 'gold_playbook_setups', 'gold_weekly_reviews'] as $table) {
            if (DB::table($table)->where('instrument', 'silver100')->exists()) {
                throw new RuntimeException('Silver100 records exist. Export or remove them before reversing this migration.');
            }
        }
        foreach (DB::table('metal_daily_contexts')->get(['user_id', 'trading_date', 'dxy_direction', 'treasury_direction']) as $context) {
            DB::table('gold_premarkets')->where('user_id', $context->user_id)->where('trading_date', $context->trading_date)
                ->update(['dxy_direction' => $context->dxy_direction, 'treasury_direction' => $context->treasury_direction]);
        }
        Schema::dropIfExists('metal_daily_contexts');
        foreach (['gold_premarkets', 'gold_trading_plans', 'gold_postmarkets'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->unique(['user_id', 'trading_date']);
                $blueprint->dropUnique($table.'_user_id_instrument_trading_date_unique');
            });
        }
        Schema::table('gold_weekly_reviews', function (Blueprint $table): void {
            $table->unique(['user_id', 'week_start']);
            $table->dropUnique('gold_weekly_reviews_user_id_instrument_week_start_unique');
        });
        foreach (['gold_premarkets', 'gold_trading_plans', 'gold_postmarkets', 'gold_journal_trades', 'gold_playbook_setups', 'gold_weekly_reviews'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('instrument');
            });
        }
        Schema::table('gold_premarkets', function (Blueprint $table): void {
            $table->dropColumn('xagusd_direction');
        });
    }
};
