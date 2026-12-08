<?php

namespace Database\Factories;

use App\Models\Commune;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Quartier>
 */
class QuartierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'commune_id' => Commune::factory(),
            'name' => $name = fake()->unique()->streetName(),
            'slug' => Str::slug($name),
        ];
    }
}
