<?php

namespace Database\Factories;

use App\Models\GoldPremarket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoldPremarket> */
class GoldPremarketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'trading_date' => fake()->unique()->date(),
        ];
    }
}
