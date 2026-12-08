<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBusinessPageTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);

        $this->business = Business::factory()
            ->for(Category::where('slug', 'pharmacie')->first())
            ->for(Commune::where('slug', 'ibanda')->first())
            ->verified()
            ->create([
                'name' => 'Pharmacie La Grâce',
                'landmark' => 'En face de la cathédrale',
                'latitude' => -2.5083,
                'longitude' => 28.8608,
                'phone' => '0990 000 001',
                'whatsapp' => '+243 970 000 002',
            ]);
    }

    public function test_business_page_shows_details_and_action_links(): void
    {
        $this->get('/fr/pharmacie/ibanda/pharmacie-la-grace')
            ->assertOk()
            ->assertSee('Pharmacie La Grâce')
            ->assertSee('En face de la cathédrale')
            ->assertSee('Vérifiée')
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=-2.5083000,28.8608000', false)
            ->assertSee('href="tel:+243990000001"', false)
            ->assertSee('href="https://wa.me/243970000002"', false)
            ->assertSee('"@type":"Pharmacy"', false);
    }

    public function test_wrong_commune_in_url_redirects_to_the_canonical_address(): void
    {
        $this->get('/fr/pharmacie/kadutu/pharmacie-la-grace')
            ->assertRedirect('/fr/pharmacie/ibanda/pharmacie-la-grace')
            ->assertStatus(301);
    }

    public function test_hidden_business_page_is_not_found(): void
    {
        $this->business->update(['status' => BusinessStatus::Hidden]);

        $this->get('/fr/pharmacie/ibanda/pharmacie-la-grace')->assertNotFound();
    }

    public function test_business_page_language_switch_keeps_the_same_listing(): void
    {
        $this->get('/en/pharmacie/ibanda/pharmacie-la-grace')
            ->assertOk()
            ->assertSee('Directions')
            ->assertSee('hreflang="fr" href="'.url('/fr/pharmacie/ibanda/pharmacie-la-grace').'"', false);
    }
}
