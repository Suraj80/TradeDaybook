<?php

namespace Database\Factories;

use App\Models\GoldPremarket;
use App\Models\GoldPremarketImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoldPremarketImage> */
class GoldPremarketImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'gold_premarket_id' => GoldPremarket::factory(),
            'path' => 'premarket-plans/example.png',
            'name' => 'chart.png',
            'checksum' => hash('sha256', fake()->uuid()),
        ];
    }
}
