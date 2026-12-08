<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Database\Seeders\BukavuPharmacySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BukavuPharmacySeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
    }

    public function test_it_imports_every_pharmacy_as_unverified_with_a_commune_and_a_location(): void
    {
        $this->seed(BukavuPharmacySeeder::class);

        $this->assertSame(43, Business::count());
        $this->assertSame(0, Business::where('status', '!=', BusinessStatus::Unverified->value)->count());
        $this->assertSame(0, Business::whereNull('latitude')->orWhereNull('commune_id')->count());
        $this->assertSame(43, Business::query()->whereHas('contributions', fn ($query) => $query->where('action', 'imported'))->count());
        $this->assertDatabaseHas('businesses', [
            'name' => 'GBY-PHARMA',
            'avenue' => 'Ave President Mobutu',
            'phone' => '0994 683 635',
            'commune_id' => Commune::where('slug', 'ibanda')->value('id'),
        ]);
    }

    public function test_running_it_twice_creates_no_duplicates(): void
    {
        $this->seed(BukavuPharmacySeeder::class);
        $this->seed(BukavuPharmacySeeder::class);

        $this->assertSame(43, Business::count());
    }

    public function test_it_never_overwrites_an_existing_listing(): void
    {
        $existing = Business::factory()
            ->for(Category::where('slug', 'pharmacie')->first())
            ->for(Commune::where('slug', 'ibanda')->first())
            ->verified()
            ->create(['name' => 'Société Shalina Pharmacy', 'landmark' => 'Avant BOA']);

        $this->seed(BukavuPharmacySeeder::class);

        $this->assertSame(43, Business::count());
        $this->assertSame('Avant BOA', $existing->fresh()->landmark);
        $this->assertSame(BusinessStatus::Verified, $existing->fresh()->status);
    }
}
