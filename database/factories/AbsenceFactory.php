<?php

namespace Database\Factories;

use App\Models\Absence;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Absence> */
class AbsenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'date' => '2026-10-12',
            'hours' => 2,
            'is_justified' => false,
            'reason' => null,
        ];
    }
}
