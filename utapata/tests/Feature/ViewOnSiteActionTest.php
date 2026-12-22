<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Businesses\Pages\EditBusiness;
use App\Filament\Resources\Businesses\Pages\ListBusinesses;
use App\Filament\Resources\Businesses\Pages\ViewBusiness;
use App\Filament\Widgets\LatestBusinessesTable;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ViewOnSiteActionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_the_public_page_opens_in_a_new_tab_from_every_admin_screen(): void
    {
        $business = Business::factory()->create();
        $url = $business->publicUrl('fr');

        foreach ([ListBusinesses::class, LatestBusinessesTable::class] as $component) {
            $action = TestAction::make('viewOnSite')->table($business);
            Livewire::test($component)
                ->assertActionHasUrl($action, $url)
                ->assertActionShouldOpenUrlInNewTab($action);
        }

        foreach ([ViewBusiness::class, EditBusiness::class] as $page) {
            Livewire::test($page, ['record' => $business->getRouteKey()])
                ->assertActionHasUrl('viewOnSite', $url)
                ->assertActionShouldOpenUrlInNewTab('viewOnSite');
        }

        $this->get($url)->assertOk();
    }

    public function test_a_hidden_business_has_no_link_to_the_site(): void
    {
        $business = Business::factory()->create(['status' => BusinessStatus::Hidden]);

        Livewire::test(ViewBusiness::class, ['record' => $business->getRouteKey()])->assertActionHidden('viewOnSite');
    }

    public function test_team_checks_are_not_counted_in_the_statistics(): void
    {
        $business = Business::factory()->create();

        $this->get($business->publicUrl('fr'))->assertOk();
        $this->post('/stats/clic', ['business' => $business->id, 'type' => 'call', 'source' => 'page'])->assertNoContent();
        $this->assertDatabaseCount('business_events', 0);

        $this->actingAs(User::factory()->create(['role' => UserRole::Contributor]))
            ->get($business->publicUrl('fr'))->assertOk();
        $this->assertDatabaseCount('business_events', 1);
    }
}
