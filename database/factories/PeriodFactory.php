<?php

namespace Database\Factories;

use App\Models\Period;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Period> */
class PeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_year_id' => SchoolYear::factory(),
            'label' => 'Trimestre 1',
            'starts_on' => '2026-09-01',
            'ends_on' => '2026-12-20',
            'is_closed' => false,
        ];
    }
}
