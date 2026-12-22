<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'amount' => 50000,
            'paid_on' => '2026-10-01',
            'method' => 'especes',
            'receipt_number' => 'REC-2026-'.fake()->unique()->numerify('####'),
        ];
    }
}
