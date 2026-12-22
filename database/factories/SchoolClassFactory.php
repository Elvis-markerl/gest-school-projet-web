<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolClass> */
class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Classe '.fake()->unique()->numerify('####'),
            'level' => '6ème',
            'tuition_fee' => 150000,
        ];
    }
}
