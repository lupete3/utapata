<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use App\Providers\AppServiceProvider;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddBusinessTest extends TestCase
{
    use RefreshDatabase;

    private Category $pharmacy;

    private Commune $commune;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
        $this->pharmacy = Category::where('slug', 'pharmacie')->first();
        $this->commune = Commune::where('slug', 'bagira')->first();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'category_id' => $this->pharmacy->id,
            'name' => 'Pharmacie Neema',
            'city' => 'Bukavu',
            'commune_id' => $this->commune->id,
            ...$overrides,
        ];
    }

    public function test_add_form_is_displayed(): void
    {
        $this->get('/fr/ajouter')->assertOk()->assertSee('Ajouter une pharmacie')->assertSee('Lumumba');
    }

    public function test_visitor_adds_a_business_with_only_required_fields(): void
    {
        $response = $this->post('/fr/ajouter', $this->validPayload());

        $business = Business::sole();
        $response->assertRedirect('/fr/pharmacie/bagira/pharmacie-neema')->assertSessionHas('status');
        $this->assertSame(BusinessStatus::Unverified, $business->status);
        $this->assertNotNull($business->created_device_hash);
        $this->assertDatabaseHas('contributions', ['business_id' => $business->id, 'action' => 'created']);
    }

    public function test_visitor_adds_a_business_with_location_and_contacts(): void
    {
        $quartier = $this->commune->quartiers()->first();

        $this->post('/fr/ajouter', $this->validPayload([
            'quartier_id' => $quartier->id,
            'landmark' => 'À côté du marché',
            'latitude' => '-2.4712345',
            'longitude' => '28.8312345',
            'phone' => '+243 990 000 000',
            'whatsapp' => '0970000000',
        ]))->assertRedirect();

        $this->assertDatabaseHas('businesses', [
            'name' => 'Pharmacie Neema',
            'quartier_id' => $quartier->id,
            'latitude' => -2.4712345,
            'whatsapp' => '0970000000',
        ]);
    }

    public function test_name_city_and_commune_are_required(): void
    {
        $this->post('/fr/ajouter', ['category_id' => $this->pharmacy->id])
            ->assertSessionHasErrors(['name', 'city', 'commune_id']);

        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_quartier_must_belong_to_the_chosen_commune(): void
    {
        $otherQuartier = Commune::where('slug', 'ibanda')->first()->quartiers()->first();

        $this->post('/fr/ajouter', $this->validPayload(['quartier_id' => $otherQuartier->id]))
            ->assertSessionHasErrors('quartier_id');
    }

    public function test_inactive_category_is_refused(): void
    {
        $this->post('/fr/ajouter', $this->validPayload(['category_id' => Category::where('slug', 'bar')->value('id')]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_robot_filling_the_hidden_field_is_refused(): void
    {
        $this->post('/fr/ajouter', $this->validPayload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_possible_duplicate_is_shown_before_creating(): void
    {
        $existing = Business::factory()->for($this->pharmacy)->for($this->commune)->create([
            'name' => 'Pharmacie Neema',
            'latitude' => -2.4712,
            'longitude' => 28.8312,
        ]);

        $this->post('/fr/ajouter', $this->validPayload(['latitude' => '-2.47122', 'longitude' => '28.8312']))
            ->assertRedirect('/fr/ajouter')
            ->assertSessionHas('duplicates', [$existing->id]);

        $this->assertDatabaseCount('businesses', 1);

        $this->withSession(['duplicates' => [$existing->id]])
            ->get('/fr/ajouter')
            ->assertSee('Cette pharmacie existe peut-être déjà')
            ->assertSee($existing->publicUrl(), false);
    }

    public function test_visitor_can_confirm_it_is_another_business(): void
    {
        Business::factory()->for($this->pharmacy)->for($this->commune)->withoutLocation()->create(['name' => 'Pharmacie Neema']);

        $this->post('/fr/ajouter', $this->validPayload(['confirm_new' => '1']))->assertRedirect('/fr/pharmacie/bagira/pharmacie-neema-2');

        $this->assertDatabaseCount('businesses', 2);
    }

    public function test_additions_are_rate_limited_per_device(): void
    {
        for ($i = 1; $i <= AppServiceProvider::CONTRIBUTIONS_PER_HOUR; $i++) {
            $this->post('/fr/ajouter', $this->validPayload(['name' => "Pharmacie Numéro {$i}", 'confirm_new' => '1']))->assertRedirect();
        }

        $this->post('/fr/ajouter', $this->validPayload(['name' => 'Pharmacie En Trop', 'confirm_new' => '1']))->assertTooManyRequests();
    }
}
