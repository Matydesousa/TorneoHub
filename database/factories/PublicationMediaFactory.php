<?php

namespace Database\Factories;

use App\Models\Publication;
use App\Models\PublicationMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PublicationMedia> */
class PublicationMediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'path' => 'publications/test.jpg',
            'type' => 'image',
            'size_bytes' => 1024,
            'position' => 0,
        ];
    }
}
