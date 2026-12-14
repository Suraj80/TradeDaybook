<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_premarket_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gold_premarket_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name');
            $table->char('checksum', 64);
            $table->timestamps();
            $table->unique(['gold_premarket_id', 'checksum']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_premarket_images');
    }
};
