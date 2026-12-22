<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Period;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Grade> */
class GradeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'period_id' => Period::factory(),
            'type' => Grade::TYPE_INTERROGATION,
            'value' => 12,
        ];
    }
}
