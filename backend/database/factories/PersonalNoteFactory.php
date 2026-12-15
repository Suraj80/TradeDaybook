<?php

namespace Database\Factories;

use App\Models\PersonalNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalNote>
 */
class PersonalNoteFactory extends Factory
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
            'title' => 'A personal reminder', 'body' => 'Write down the idea before it slips away.',
        ];
    }
}
