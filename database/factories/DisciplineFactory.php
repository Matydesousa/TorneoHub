<?php

namespace Database\Factories;

use App\Models\Discipline;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Discipline> */
class DisciplineFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word()).' '.fake()->numberBetween(1, 99);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'competition_mode' => 'points_match',
            'scoring_rules' => [
                'points_win' => 3,
                'points_draw' => 1,
                'points_loss' => 0,
                'has_final' => false,
                'has_third_place' => false,
            ],
            'roster_rules' => [
                'min_starters' => 5,
                'max_starters' => 11,
                'min_substitutes' => 0,
                'max_substitutes' => 5,
                'min_female_starters' => 0,
                'min_male_starters' => 0,
                'required_roles' => [],
                'require_photo' => false,
                'require_document' => false,
            ],
            'status' => 'active',
            'is_roster_locked' => false,
            'sort_order' => 0,
        ];
    }
}
