<?php

namespace Database\Factories;

use App\Models\GoldTradingPlan;
use App\Models\GoldTradingSetup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<GoldTradingSetup> */
class GoldTradingSetupFactory extends Factory
{
    public function definition(): array
    {
        return ['gold_trading_plan_id' => GoldTradingPlan::factory(), 'key' => (string) Str::uuid(), 'position' => 0, 'side' => 'Buy'];
    }
}
