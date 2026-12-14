<?php

namespace Database\Factories;

use App\Models\GoldPostmarket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoldPostmarket> */
class GoldPostmarketFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'trading_date' => fake()->unique()->date()];
    }
}
