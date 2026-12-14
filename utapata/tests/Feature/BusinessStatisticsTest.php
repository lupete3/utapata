<?php

namespace Tests\Feature;

use App\Enums\BusinessEventType;
use App\Enums\BusinessStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\ActivityChart;
use App\Filament\Widgets\BusinessesByCommuneChart;
use App\Filament\Widgets\LatestBusinessesTable;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TopBusinessesTable;
use App\Http\Middleware\EnsureDeviceId;
use App\Models\Business;
use App\Models\BusinessEvent;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
        $this->business = Business::factory()->verified()->create(['name' => 'Pharmacie La Grâce']);
    }

    public function test_opening_a_business_page_counts_one_view_per_device_and_half_hour(): void
    {
        $url = $this->business->publicUrl('fr');
        $this->withCookie(EnsureDeviceId::COOKIE, (string) Str::uuid());

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();

        $this->assertSame(1, BusinessEvent::query()->where('type', BusinessEventType::View)->count());

        $this->travel(BusinessEvent::DEDUPLICATION_MINUTES + 1)->minutes();
        $this->get($url)->assertOk();

        $this->assertSame(2, BusinessEvent::query()->where('type', BusinessEventType::View)->count());
    }

    public function test_robots_are_not_counted_as_views(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')
            ->get($this->business->publicUrl('fr'))
            ->assertOk();

        $this->assertSame(0, BusinessEvent::query()->count());
    }

    public function test_contact_clicks_are_recorded_with_their_source(): void
    {
        $this->post(route('events.track'), ['business' => $this->business->id, 'type' => 'call', 'source' => 'list'])
            ->assertNoContent();

        $event = BusinessEvent::query()->sole();
        $this->assertSame(BusinessEventType::Call, $event->type);
        $this->assertSame('list', $event->source);
        $this->assertTrue($event->business->is($this->business));
    }

    public function test_click_endpoint_only_accepts_contact_clicks(): void
    {
        $this->postJson(route('events.track'), ['business' => $this->business->id, 'type' => 'view'])
            ->assertUnprocessable();

        $this->assertSame(0, BusinessEvent::query()->count());
    }

    public function test_clicks_on_hidden_businesses_are_ignored(): void
    {
        $this->business->update(['status' => BusinessStatus::Hidden]);

        $this->post(route('events.track'), ['business' => $this->business->id, 'type' => 'whatsapp'])
            ->assertNoContent();

        $this->assertSame(0, BusinessEvent::query()->count());
    }

    public function test_contact_links_carry_tracking_attributes(): void
    {
        $this->business->update(['phone' => '0990 000 001', 'latitude' => -2.5, 'longitude' => 28.86]);

        $this->get($this->business->publicUrl('fr'))
            ->assertSee('data-track="call"', false)
            ->assertSee('data-track="directions"', false)
            ->assertSee('data-business="'.$this->business->id.'"', false);

        $this->get(route('home', ['locale' => 'fr']))
            ->assertSee('data-track="call"', false)
            ->assertSee('x-bind:data-business="item.id"', false);
    }

    public function test_dashboard_widgets_show_views_clicks_and_click_rate(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        foreach (range(1, 4) as $visitor) {
            BusinessEvent::record($this->business, BusinessEventType::View, "device-{$visitor}", 'page');
        }
        BusinessEvent::record($this->business, BusinessEventType::Call, 'device-1', 'page');
        BusinessEvent::record($this->business, BusinessEventType::Directions, 'device-2', 'list');

        Livewire::test(StatsOverview::class)
            ->assertOk()
            ->assertSee('Pharmacies en ligne')
            ->assertSee('Vues des fiches (30 j)')
            ->assertSee('4 visiteurs uniques')
            ->assertSee('Taux de clic des fiches : 25,0 %')
            ->assertSee('1 appels, 0 WhatsApp, 1 itinéraires');

        Livewire::test(TopBusinessesTable::class)
            ->assertOk()
            ->assertSee('Pharmacie La Grâce')
            ->assertSee('25,0 %');

        Livewire::test(LatestBusinessesTable::class)->assertOk()->assertSee('Pharmacie La Grâce');
        Livewire::test(ActivityChart::class)->assertOk();
        Livewire::test(BusinessesByCommuneChart::class)->assertOk();
    }

    public function test_admin_dashboard_opens(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get('/admin')
            ->assertOk();
    }
}
