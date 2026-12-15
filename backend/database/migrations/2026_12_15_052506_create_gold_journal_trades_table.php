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
        Schema::create('gold_journal_trades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('trading_date');
            $table->uuid('key');
            $table->unsignedInteger('revision')->default(0);
            $table->string('contract', 100);
            $table->string('side');
            $table->dateTime('entry_at');
            $table->dateTime('exit_at')->nullable();
            $table->decimal('entry_price', 14, 4);
            $table->decimal('exit_price', 14, 4)->nullable();
            $table->decimal('actual_stop', 14, 4)->nullable();
            $table->unsignedInteger('lots');
            $table->decimal('charges', 14, 2)->nullable();
            $table->decimal('net_pnl', 14, 2)->nullable();
            $table->string('session')->nullable();
            $table->string('adherence')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('setup_key')->nullable();
            $table->json('planned_setup')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'trading_date', 'key'], 'journal_owner_date_key_unique');
        });
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->foreignId('gold_journal_trade_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['gold_journal_trade_id', 'checksum'], 'journal_image_checksum_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->dropUnique('journal_image_checksum_unique');
            $table->dropConstrainedForeignId('gold_journal_trade_id');
        });
        Schema::dropIfExists('gold_journal_trades');
    }
};
