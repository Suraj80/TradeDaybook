<?php

namespace Database\Factories;

use App\Models\GoldTradingPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoldTradingPlan> */
class GoldTradingPlanFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'trading_date' => fake()->unique()->date()];
    }
}
