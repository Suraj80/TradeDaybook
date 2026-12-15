<?php

namespace Database\Factories;

use App\Models\GoldWeeklyReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoldWeeklyReview>
 */
class GoldWeeklyReviewFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'week_start' => '2026-12-14', 'revision' => 1,
        ];
    }
}
