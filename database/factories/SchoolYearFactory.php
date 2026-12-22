<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolYear> */
class SchoolYearFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => fake()->unique()->numerify('20##-20##'),
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ];
    }
}
