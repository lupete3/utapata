<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Enums\ReportReason;
use App\Models\Business;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAutoHideTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_is_hidden_after_three_closure_reports_from_different_devices(): void
    {
        $business = Business::factory()->create();

        Report::factory()->count(2)->for($business)->create();
        $this->assertSame(BusinessStatus::Unverified, $business->fresh()->status);

        Report::factory()->for($business)->create(['reason' => ReportReason::DoesNotExist]);
        $this->assertSame(BusinessStatus::Hidden, $business->fresh()->status);
    }

    public function test_reports_from_the_same_device_count_once(): void
    {
        $business = Business::factory()->create();

        Report::factory()->count(3)->for($business)->create(['device_hash' => str_repeat('a', 64)]);

        $this->assertSame(BusinessStatus::Unverified, $business->fresh()->status);
    }

    public function test_minor_reasons_do_not_hide_the_business(): void
    {
        $business = Business::factory()->create();

        Report::factory()->count(3)->for($business)->create(['reason' => ReportReason::WrongInformation]);

        $this->assertSame(BusinessStatus::Unverified, $business->fresh()->status);
    }

    public function test_business_managed_by_its_owner_is_never_hidden_automatically(): void
    {
        $business = Business::factory()->verified()->create(['owner_id' => User::factory()->create()->id]);

        Report::factory()->count(3)->for($business)->create();

        $this->assertSame(BusinessStatus::Verified, $business->fresh()->status);
    }
}
