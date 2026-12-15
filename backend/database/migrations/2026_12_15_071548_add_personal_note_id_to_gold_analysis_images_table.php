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
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->foreignId('personal_note_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unique(['personal_note_id', 'checksum'], 'note_image_checksum_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gold_analysis_images', function (Blueprint $table): void {
            $table->dropUnique('note_image_checksum_unique');
            $table->dropConstrainedForeignId('personal_note_id');
        });
    }
};
