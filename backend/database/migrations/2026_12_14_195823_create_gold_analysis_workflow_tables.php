<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_trading_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->timestamps();
            $table->unique(['user_id', 'trading_date']);
        });
        Schema::create('gold_trading_setups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gold_trading_plan_id')->constrained()->cascadeOnDelete();
            $table->uuid('key');
            $table->unsignedInteger('position');
            $table->string('side')->nullable();
            $table->text('trigger')->nullable();
            $table->decimal('entry_price', 14, 4)->nullable();
            $table->decimal('stop_price', 14, 4)->nullable();
            $table->decimal('target_price', 14, 4)->nullable();
            $table->unsignedInteger('lots')->nullable();
            $table->decimal('expected_profit', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['gold_trading_plan_id', 'key']);
        });
        Schema::create('gold_postmarkets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->string('activity')->nullable();
            $table->text('no_trade_reason')->nullable();
            $table->decimal('net_pnl', 14, 2)->nullable();
            $table->string('adherence')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('next_improvement')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'trading_date']);
        });
        Schema::create('gold_analysis_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gold_trading_setup_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('gold_postmarket_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name');
            $table->char('checksum', 64);
            $table->timestamps();
            $table->unique(['gold_trading_setup_id', 'checksum'], 'setup_image_checksum_unique');
            $table->unique(['gold_postmarket_id', 'checksum'], 'postmarket_image_checksum_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_analysis_images');
        Schema::dropIfExists('gold_postmarkets');
        Schema::dropIfExists('gold_trading_setups');
        Schema::dropIfExists('gold_trading_plans');
    }
};
