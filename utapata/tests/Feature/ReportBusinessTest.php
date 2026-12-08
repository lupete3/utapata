<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Enums\ReportReason;
use App\Http\Middleware\EnsureDeviceId;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReportBusinessTest extends TestCase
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
            ->create(['name' => 'Pharmacie Espoir']);
    }

    private function reportFromDevice(string $deviceId, ReportReason $reason): TestResponse
    {
        return $this->withCookie(EnsureDeviceId::COOKIE, $deviceId)
            ->post("/fr/fiche/{$this->business->id}/signaler", ['reason' => $reason->value]);
    }

    public function test_visitor_reports_a_problem(): void
    {
        $this->post("/fr/fiche/{$this->business->id}/signaler", ['reason' => 'wrong_location', 'comment' => 'Elle a déménagé'])
            ->assertRedirect('/fr/pharmacie/ibanda/pharmacie-espoir')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reports', ['business_id' => $this->business->id, 'reason' => 'wrong_location', 'comment' => 'Elle a déménagé']);
    }

    public function test_reason_is_required_and_must_be_known(): void
    {
        $this->post("/fr/fiche/{$this->business->id}/signaler", ['reason' => 'nope'])->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_same_device_reporting_twice_counts_once(): void
    {
        $deviceId = (string) Str::uuid();

        $this->reportFromDevice($deviceId, ReportReason::PermanentlyClosed);
        $this->reportFromDevice($deviceId, ReportReason::PermanentlyClosed);

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_three_devices_reporting_closure_hide_the_business(): void
    {
        foreach (range(1, 3) as $ignored) {
            $response = $this->reportFromDevice((string) Str::uuid(), ReportReason::PermanentlyClosed);
        }

        $response->assertRedirect('/fr');
        $this->assertSame(BusinessStatus::Hidden, $this->business->fresh()->status);
        $this->get('/fr')->assertDontSee('Pharmacie Espoir');
    }
}
