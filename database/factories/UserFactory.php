<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '0812' . fake()->numerify('########'),
            'npm_nik' => fake()->numerify('0108125####'),
            'faculty_unit_id' => 1,
            'study_program' => 'Information Systems',
            'role' => User::REQUESTER,
            'is_profile_complete' => true,
            'google_id' => fake()->uuid(),
        ];
    }
}
