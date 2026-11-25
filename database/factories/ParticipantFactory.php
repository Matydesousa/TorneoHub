<?php

namespace Database\Factories;

use App\Models\Participant;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Participant> */
class ParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'document_number' => fake()->unique()->numerify('########'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => today()->subYears(24),
            'gender' => 'M',
            'category' => 'Mayores',
            'document_status' => 'pending',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'photo_path' => 'photos/participants/test.jpg',
            'document_path' => 'documents/participants/test.pdf',
            'document_status' => 'approved',
        ]);
    }
}
