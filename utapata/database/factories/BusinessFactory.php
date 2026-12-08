<?php

namespace Database\Factories;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => 'Pharmacie '.fake()->unique()->lastName(),
            'city' => 'Bukavu',
            'commune_id' => Commune::factory(),
            'landmark' => 'En face de '.fake()->company(),
            'latitude' => fake()->randomFloat(7, -2.53, -2.47),
            'longitude' => fake()->randomFloat(7, 28.83, 28.88),
            'phone' => '+24399'.fake()->numerify('#######'),
            'status' => BusinessStatus::Unverified,
        ];
    }

    /**
     * Fiche vérifiée par l'administration.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BusinessStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    /**
     * Fiche sans position GPS.
     */
    public function withoutLocation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}
