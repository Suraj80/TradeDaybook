<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_premarkets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->string('xauusd_direction')->nullable();
            $table->string('dxy_direction')->nullable();
            $table->string('treasury_direction')->nullable();
            $table->string('bias')->nullable();
            $table->decimal('support_price', 14, 4)->nullable();
            $table->decimal('resistance_price', 14, 4)->nullable();
            $table->string('decision')->nullable();
            $table->text('plan_notes')->nullable();
            $table->decimal('max_daily_loss', 14, 2)->nullable();
            $table->unsignedInteger('max_lots')->nullable();
            $table->text('events_notes')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'trading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_premarkets');
    }
};
