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
        Schema::create('ai_weekly_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->string('instrument', 20);
            $table->string('status', 20);
            $table->string('source_hash', 64);
            $table->json('source_snapshot');
            $table->json('source_summary');
            $table->string('prompt_version', 20);
            $table->string('model', 100);
            $table->json('output')->nullable();
            $table->string('error_code', 50)->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'week_start', 'instrument', 'id'], 'ai_review_owner_week_instrument');
            $table->index(['user_id', 'status', 'created_at'], 'ai_review_owner_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_weekly_reviews');
    }
};
