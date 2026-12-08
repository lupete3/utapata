<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReviewStatus;
use App\Models\Business;
use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'device_hash' => hash('sha256', fake()->uuid()),
            'reason' => ReportReason::PermanentlyClosed,
            'status' => ReviewStatus::Pending,
        ];
    }
}
