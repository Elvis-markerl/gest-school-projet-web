<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeAverageTest extends TestCase
{
    use RefreshDatabase;

    private SchoolYear $year;

    private Period $period;

    private SchoolClass $class;

    private TeachingAssignment $maths;

    private TeachingAssignment $francais;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = SchoolYear::factory()->create(['is_active' => true]);
        $this->period = Period::factory()->create(['school_year_id' => $this->year->id, 'is_closed' => false]);
        $this->class = SchoolClass::factory()->create();
        $teacher = Teacher::factory()->create();

        $this->maths = TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => Subject::factory()->create(['name' => 'Maths'])->id,
            'school_year_id' => $this->year->id,
            'coefficient' => 4,
        ]);

        $this->francais = TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => Subject::factory()->create(['name' => 'Français'])->id,
            'school_year_id' => $this->year->id,
            'coefficient' => 2,
        ]);

        $this->enrollment = Enrollment::factory()->create([
            'student_id' => Student::factory()->create()->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);
    }

    private function grade(TeachingAssignment $assignment, string $type, float $value): void
    {
        Grade::create([
            'enrollment_id' => $this->enrollment->id,
            'teaching_assignment_id' => $assignment->id,
            'period_id' => $this->period->id,
            'type' => $type,
            'value' => $value,
        ]);
    }

    public function test_subject_average_follows_the_formula(): void
    {
        // Interrogations : 10 et 14 -> moyenne 12. Devoirs : 8 et 16. Moyenne = (12 + 8 + 16) / 3 = 12.
        $this->grade($this->maths, Grade::TYPE_INTERROGATION, 10);
        $this->grade($this->maths, Grade::TYPE_INTERROGATION, 14);
        $this->grade($this->maths, Grade::TYPE_DEVOIR_1, 8);
        $this->grade($this->maths, Grade::TYPE_DEVOIR_2, 16);

        $average = app(GradeService::class)->subjectAverage($this->enrollment->id, $this->maths->id, $this->period->id);

        $this->assertEquals(12.0, $average);
    }

    public function test_subject_average_returns_null_without_grades(): void
    {
        $average = app(GradeService::class)->subjectAverage($this->enrollment->id, $this->maths->id, $this->period->id);

        $this->assertNull($average);
    }

    public function test_general_average_uses_coefficients(): void
    {
        // Maths coef 4 : (10 + 10 + 10) / 3 = 10.
        $this->grade($this->maths, Grade::TYPE_INTERROGATION, 10);
        $this->grade($this->maths, Grade::TYPE_DEVOIR_1, 10);
        $this->grade($this->maths, Grade::TYPE_DEVOIR_2, 10);

        // Français coef 2 : (16 + 16 + 16) / 3 = 16.
        $this->grade($this->francais, Grade::TYPE_INTERROGATION, 16);
        $this->grade($this->francais, Grade::TYPE_DEVOIR_1, 16);
        $this->grade($this->francais, Grade::TYPE_DEVOIR_2, 16);

        // (10*4 + 16*2) / 6 = 72 / 6 = 12.
        $result = app(GradeService::class)->generalAverage($this->enrollment, $this->period);

        $this->assertEquals(12.0, $result['average']);
        $this->assertSame(6, $result['total_coefficients']);
    }

    public function test_ranks_are_computed_by_descending_average_with_ties(): void
    {
        $other = Enrollment::factory()->create([
            'student_id' => Student::factory()->create()->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);
        $third = Enrollment::factory()->create([
            'student_id' => Student::factory()->create()->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);

        foreach ([$this->enrollment, $other, $third] as $index => $enrollment) {
            $value = [15, 15, 9][$index];
            Grade::create([
                'enrollment_id' => $enrollment->id,
                'teaching_assignment_id' => $this->maths->id,
                'period_id' => $this->period->id,
                'type' => Grade::TYPE_DEVOIR_1,
                'value' => $value,
            ]);
        }
        // Avec la règle /3, la seule note de devoir 1 donne 15/3 = 5 et 9/3 = 3,
        // mais l'ordre reste le même : les deux premiers sont ex aequo, le troisième dernier.
        $results = app(GradeService::class)->classResults($this->class, $this->period)->keyBy('enrollment.id');

        $this->assertSame(1, $results[$this->enrollment->id]['rank']);
        $this->assertSame(1, $results[$other->id]['rank']);
        $this->assertSame(3, $results[$third->id]['rank']);
    }

    public function test_teacher_can_save_grades_within_open_period(): void
    {
        $teacherUser = $this->maths->teacher->user;
        $this->actingAs($teacherUser);

        $response = $this->post("/grades/{$this->maths->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [
                $this->enrollment->id => ['interro1' => 12, 'interro2' => 14, 'devoir1' => 8, 'devoir2' => 16],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('grades', 4);

        $average = app(GradeService::class)->subjectAverage($this->enrollment->id, $this->maths->id, $this->period->id);
        // Interrogations : (12 + 14) / 2 = 13. Moyenne = (13 + 8 + 16) / 3 = 12,33.
        $this->assertEquals(12.33, $average);
    }

    public function test_grade_must_be_between_0_and_20(): void
    {
        $this->actingAs($this->maths->teacher->user);

        $this->post("/grades/{$this->maths->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [$this->enrollment->id => ['devoir1' => 21]],
        ])->assertSessionHasErrors('grades.'.$this->enrollment->id.'.devoir1');

        $this->post("/grades/{$this->maths->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [$this->enrollment->id => ['devoir1' => -1]],
        ])->assertSessionHasErrors('grades.'.$this->enrollment->id.'.devoir1');

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_closed_period_can_only_be_modified_by_admin(): void
    {
        $this->period->update(['is_closed' => true]);

        $this->actingAs($this->maths->teacher->user);
        $this->get("/grades/{$this->maths->id}?period_id={$this->period->id}")->assertForbidden();
        $this->post("/grades/{$this->maths->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [$this->enrollment->id => ['devoir1' => 10]],
        ])->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);
        $this->get("/grades/{$this->maths->id}?period_id={$this->period->id}")->assertOk();
        $this->post("/grades/{$this->maths->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [$this->enrollment->id => ['devoir1' => 10]],
        ])->assertRedirect();
        $this->assertDatabaseCount('grades', 1);
    }
}
