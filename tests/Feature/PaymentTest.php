<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $enrollment;

    private User $secretary;

    protected function setUp(): void
    {
        parent::setUp();

        $year = SchoolYear::factory()->create(['is_active' => true]);
        $class = SchoolClass::factory()->create(['tuition_fee' => 100000]);
        $student = Student::factory()->create();
        $this->enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'school_year_id' => $year->id,
        ]);
        $this->secretary = User::factory()->create(['role' => User::ROLE_SECRETARY]);
    }

    private function pay(int $amount)
    {
        return $this->post('/payments', [
            'enrollment_id' => $this->enrollment->id,
            'amount' => $amount,
            'paid_on' => '2026-10-01',
            'method' => 'especes',
        ]);
    }

    public function test_payment_is_recorded_with_receipt_number(): void
    {
        $this->actingAs($this->secretary);

        $this->pay(40000)->assertRedirect('/payments');

        $payment = Payment::first();
        $this->assertNotNull($payment);
        $this->assertSame(40000, $payment->amount);
        $this->assertStringStartsWith('REC-', $payment->receipt_number);
        $this->assertSame(60000, $this->enrollment->fresh()->balance());
    }

    public function test_payment_cannot_exceed_remaining_balance(): void
    {
        $this->actingAs($this->secretary);

        $this->pay(40000);
        $this->pay(70000)->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(60000, $this->enrollment->fresh()->balance());
    }

    public function test_payment_equal_to_balance_is_accepted_and_closes_the_balance(): void
    {
        $this->actingAs($this->secretary);

        $this->pay(100000)->assertRedirect('/payments');
        $this->assertSame(0, $this->enrollment->fresh()->balance());

        $this->pay(1)->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_teacher_cannot_record_payment(): void
    {
        $teacher = Teacher::factory()->create();
        $this->actingAs($teacher->user);

        $this->pay(10000)->assertForbidden();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_receipt_pdf_is_available_and_access_is_controlled(): void
    {
        $this->actingAs($this->secretary);
        $this->pay(30000);
        $payment = Payment::first();

        $this->get("/payments/{$payment->id}/receipt")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Élève propriétaire
        $student = $this->enrollment->student;
        $studentUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $student->update(['user_id' => $studentUser->id]);
        $this->actingAs($studentUser);
        $this->get("/payments/{$payment->id}/receipt")->assertOk();

        // Parent propriétaire
        $guardian = Guardian::factory()->create();
        $guardian->students()->attach($student->id);
        $this->actingAs($guardian->user);
        $this->get("/payments/{$payment->id}/receipt")->assertOk();

        // Autre élève
        $otherStudent = Student::factory()->create();
        $otherUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $otherStudent->update(['user_id' => $otherUser->id]);
        $this->actingAs($otherUser);
        $this->get("/payments/{$payment->id}/receipt")->assertForbidden();
    }

    public function test_only_one_school_year_can_be_active(): void
    {
        $second = SchoolYear::factory()->create(['label' => '2027-2028', 'is_active' => false]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post("/school-years/{$second->id}/activate")->assertRedirect();

        $this->assertSame(1, SchoolYear::where('is_active', true)->count());
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_student_has_only_one_enrollment_per_school_year(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $class = SchoolClass::factory()->create();

        $this->actingAs($admin)->post('/enrollments', [
            'student_id' => $this->enrollment->student_id,
            'class_id' => $class->id,
        ])->assertSessionHas('error');

        $this->assertSame(1, Enrollment::where('student_id', $this->enrollment->student_id)->count());
    }
}
