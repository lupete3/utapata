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

class PublicHomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
    }

    public function test_root_redirects_to_the_browser_language(): void
    {
        $this->get('/', ['Accept-Language' => 'sw-CD,sw;q=0.9'])->assertRedirect('/sw');
        $this->get('/', ['Accept-Language' => 'de-DE'])->assertRedirect('/fr');
    }

    public function test_navigation_links_are_protected_against_double_clicks(): void
    {
        $response = $this->get('/fr')->assertOk();

        $response->assertSee('x-bind:href="item.url" class="btn-ghost" data-busy', false);
        $response->assertSee('href="'.route('businesses.create', ['locale' => 'fr']).'" data-busy', false);
    }

    public function test_the_list_is_rendered_progressively(): void
    {
        $response = $this->get('/fr')->assertOk();

        $response->assertSee('x-for="item in visibleResults"', false);
        $response->assertSee('x-ref="listEnd"', false);
        $response->assertSee('Afficher plus');
    }

    public function test_list_items_can_be_shown_on_the_map(): void
    {
        $this->get('/fr')
            ->assertOk()
            ->assertSee('x-on:mouseenter="previewOnMap(item)"', false)
            ->assertSee('x-on:click="openOnMap(item)"', false)
            ->assertSee('Voir sur la carte');
    }

    public function test_unknown_language_returns_not_found(): void
    {
        $this->get('/de')->assertNotFound();
    }

    public function test_home_lists_visible_pharmacies_only(): void
    {
        $pharmacy = Category::where('slug', 'pharmacie')->first();
        $commune = Commune::where('slug', 'kadutu')->first();
        Business::factory()->for($pharmacy)->for($commune)->create(['name' => 'Pharmacie Visible']);
        Business::factory()->for($pharmacy)->for($commune)->create(['name' => 'Pharmacie Masquée', 'status' => BusinessStatus::Hidden]);
        Business::factory()->for(Category::where('slug', 'bar')->first())->for($commune)->create(['name' => 'Bar Hors Sujet']);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('Trouvez une pharmacie près de vous à Bukavu')
            ->assertSee('Pharmacie Visible')
            ->assertSee('/fr/pharmacie/kadutu/pharmacie-visible', false)
            ->assertDontSee('Pharmacie Masquée')
            ->assertDontSee('Bar Hors Sujet');
    }

    public function test_home_is_translated(): void
    {
        $this->get('/sw')->assertOk()->assertSee('Pata duka la dawa karibu nawe Bukavu')->assertSee('<html lang="sw">', false);
        $this->get('/en')->assertOk()->assertSee('Find a pharmacy near you in Bukavu');
    }

    public function test_home_declares_alternate_languages_for_search_engines(): void
    {
        $this->get('/fr')
            ->assertSee('hreflang="sw" href="'.url('/sw').'"', false)
            ->assertSee('hreflang="en" href="'.url('/en').'"', false);
    }

    public function test_anonymous_device_cookie_is_set(): void
    {
        $this->get('/fr')->assertCookie('utapata_device');
    }
}
