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
        Schema::create('personal_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('key');
            $table->unsignedInteger('revision')->default(0);
            $table->string('title', 200)->nullable();
            $table->mediumText('body')->nullable();
            $table->string('color', 20)->default('default');
            $table->boolean('pinned')->default(false);
            $table->boolean('archived')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_notes');
    }
};
