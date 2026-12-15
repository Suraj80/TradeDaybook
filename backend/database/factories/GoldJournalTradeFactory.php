<?php

namespace Database\Factories;

use App\Models\GoldJournalTrade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoldJournalTrade>
 */
class GoldJournalTradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'trading_date' => '2026-12-15', 'key' => fake()->uuid(), 'revision' => 1,
            'contract' => 'Gold Petal Dec 2026', 'side' => 'Buy', 'entry_at' => '2026-12-15 04:30:00',
            'entry_price' => '14000.0000', 'lots' => 1,
        ];
    }
}
