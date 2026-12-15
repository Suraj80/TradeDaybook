<?php

namespace Database\Factories;

use App\Models\GoldPlaybookSetup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoldPlaybookSetup>
 */
class GoldPlaybookSetupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'key' => fake()->uuid(), 'revision' => 1,
            'name' => 'Breakout retest', 'entry_rules' => 'Wait for the breakout and retest.',
            'invalidation' => 'Close below support.', 'exit_plan' => 'Exit at the next resistance.',
        ];
    }
}
