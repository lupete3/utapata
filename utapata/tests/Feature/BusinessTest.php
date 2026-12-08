<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_generated_from_name_and_kept_unique(): void
    {
        $first = Business::factory()->create(['name' => 'Pharmacie La Grâce']);
        $second = Business::factory()->create(['name' => 'Pharmacie La Grâce']);

        $this->assertSame('pharmacie-la-grace', $first->slug);
        $this->assertSame('pharmacie-la-grace-2', $second->slug);
    }

    public function test_within_meters_returns_only_nearby_businesses_sorted_by_distance(): void
    {
        $origin = ['latitude' => -2.5083, 'longitude' => 28.8608];

        $atTwentyMeters = Business::factory()->create(['latitude' => -2.50812, 'longitude' => 28.8608]);
        $atFiveMeters = Business::factory()->create(['latitude' => -2.50826, 'longitude' => 28.8608]);
        Business::factory()->create(['latitude' => -2.5183, 'longitude' => 28.8608]);
        Business::factory()->withoutLocation()->create();

        $results = Business::query()->withinMeters($origin['latitude'], $origin['longitude'], 50)->get();

        $this->assertSame([$atFiveMeters->id, $atTwentyMeters->id], $results->pluck('id')->all());
        $this->assertEqualsWithDelta(20, $results->last()->distance_meters, 1);
    }

    public function test_possible_duplicates_match_similar_names_within_fifty_meters(): void
    {
        $category = Category::factory()->create();
        $commune = Commune::factory()->create();
        $existing = Business::factory()->for($category)->for($commune)->create([
            'name' => 'Pharmacie Sainte Famille',
            'latitude' => -2.5083,
            'longitude' => 28.8608,
        ]);
        Business::factory()->for($category)->for($commune)->create([
            'name' => 'Pharmacie Espoir',
            'latitude' => -2.50831,
            'longitude' => 28.8608,
        ]);

        $duplicates = Business::possibleDuplicates($category->id, 'Sainte-Famille', $commune->id, -2.50835, 28.8608);

        $this->assertSame([$existing->id], $duplicates->pluck('id')->all());
    }

    public function test_possible_duplicates_fall_back_to_same_commune_without_gps(): void
    {
        $category = Category::factory()->create();
        $commune = Commune::factory()->create();
        $otherCommune = Commune::factory()->create();
        $existing = Business::factory()->for($category)->for($commune)->withoutLocation()->create(['name' => 'Pharmacie Neema']);
        Business::factory()->for($category)->for($otherCommune)->withoutLocation()->create(['name' => 'Pharmacie Neema']);

        $duplicates = Business::possibleDuplicates($category->id, 'pharmacie neema', $commune->id, null, null);

        $this->assertSame([$existing->id], $duplicates->pluck('id')->all());
    }

    public function test_hidden_businesses_are_not_publicly_visible(): void
    {
        $visible = Business::factory()->create();
        Business::factory()->create(['status' => BusinessStatus::Hidden]);

        $this->assertSame([$visible->id], Business::query()->publiclyVisible()->pluck('id')->all());
    }

    public function test_directions_links_use_coordinates(): void
    {
        $business = Business::factory()->create(['latitude' => -2.5083, 'longitude' => 28.8608]);
        $withoutLocation = Business::factory()->withoutLocation()->create();

        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=-2.5083000,28.8608000', $business->directionsUrl());
        $this->assertNull($withoutLocation->directionsUrl());
        $this->assertNull($withoutLocation->geoUri());
    }

    public function test_premium_is_active_until_end_of_paid_day(): void
    {
        $this->assertTrue(Business::factory()->make(['premium_until' => today()])->isPremium());
        $this->assertFalse(Business::factory()->make(['premium_until' => today()->subDay()])->isPremium());
        $this->assertFalse(Business::factory()->make(['premium_until' => null])->isPremium());
    }
}
