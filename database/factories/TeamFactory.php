<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Team> */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Equipo '.ucfirst(fake()->unique()->word());

        return [
            'name' => $name,
            'short_name' => Str::limit($name, 16, ''),
            'code' => strtoupper(Str::random(6)),
            'color' => '#3b5bdb',
            'is_locked' => false,
            'sort_order' => 0,
        ];
    }
}
