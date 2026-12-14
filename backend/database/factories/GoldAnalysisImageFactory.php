<?php

namespace Database\Factories;

use App\Models\GoldAnalysisImage;
use App\Models\GoldPostmarket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoldAnalysisImage> */
class GoldAnalysisImageFactory extends Factory
{
    public function definition(): array
    {
        return ['gold_postmarket_id' => GoldPostmarket::factory(), 'path' => 'gold-analysis/chart.png', 'name' => 'chart.png', 'checksum' => hash('sha256', fake()->uuid())];
    }
}
