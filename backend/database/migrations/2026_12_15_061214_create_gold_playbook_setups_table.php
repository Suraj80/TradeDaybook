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
        Schema::create('gold_playbook_setups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('key');
            $table->unsignedInteger('revision')->default(0);
            $table->string('name', 120);
            $table->text('entry_rules')->nullable();
            $table->text('invalidation')->nullable();
            $table->text('exit_plan')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->foreignId('gold_playbook_setup_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['gold_playbook_setup_id', 'checksum'], 'playbook_image_checksum_unique');
        });
        Schema::table('gold_journal_trades', function (Blueprint $table): void {
            $table->uuid('playbook_key')->nullable();
            $table->json('playbook_setup')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gold_journal_trades', function (Blueprint $table): void {
            $table->dropColumn(['playbook_key', 'playbook_setup']);
        });
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->dropUnique('playbook_image_checksum_unique');
            $table->dropConstrainedForeignId('gold_playbook_setup_id');
        });
        Schema::dropIfExists('gold_playbook_setups');
    }
};
