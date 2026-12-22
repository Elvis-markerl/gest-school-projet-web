<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $secretary;

    private User $teacherUser;

    private User $studentUser;

    private User $parentUser;

    private SchoolYear $year;

    private Period $period;

    private SchoolClass $class;

    private Student $student;

    private Enrollment $enrollment;

    private TeachingAssignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->year = SchoolYear::factory()->create(['is_active' => true]);
        $this->period = Period::factory()->create(['school_year_id' => $this->year->id]);
        $this->class = SchoolClass::factory()->create(['name' => '6ème A']);
        $this->student = Student::factory()->create(['matricule' => 'E001']);

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->secretary = User::factory()->create(['role' => User::ROLE_SECRETARY]);
        $teacher = Teacher::factory()->create();
        $this->teacherUser = $teacher->user;
        $this->studentUser = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $this->student->update(['user_id' => $this->studentUser->id]);

        $guardian = Guardian::factory()->create();
        $this->parentUser = $guardian->user;
        $guardian->students()->attach($this->student->id);

        $this->enrollment = Enrollment::factory()->create([
            'student_id' => $this->student->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);

        $this->assignment = TeachingAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            'class_id' => $this->class->id,
            'subject_id' => Subject::factory()->create()->id,
            'school_year_id' => $this->year->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_student_cannot_access_management_pages(): void
    {
        $this->actingAs($this->studentUser);

        foreach (['/users', '/students', '/payments', '/grades', '/classes', '/subjects', '/teachers', '/assignments', '/absences'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_secretary_can_manage_students_and_payments_only(): void
    {
        $this->actingAs($this->secretary);

        $this->get('/students')->assertOk();
        $this->get('/payments')->assertOk();
        $this->get('/users')->assertForbidden();
        $this->get('/grades')->assertForbidden();
        $this->get('/classes')->assertForbidden();
    }

    public function test_teacher_can_access_grades_and_absences_only(): void
    {
        $this->actingAs($this->teacherUser);

        $this->get('/grades')->assertOk();
        $this->get('/absences')->assertOk();
        $this->get('/users')->assertForbidden();
        $this->get('/students')->assertForbidden();
        $this->get('/payments')->assertForbidden();
    }

    public function test_teacher_cannot_edit_assignment_of_another_teacher(): void
    {
        $this->actingAs($this->teacherUser);
        $this->get("/grades/{$this->assignment->id}")->assertOk();

        $otherTeacher = Teacher::factory()->create();
        $otherAssignment = TeachingAssignment::factory()->create([
            'teacher_id' => $otherTeacher->id,
            'class_id' => $this->class->id,
            'subject_id' => Subject::factory()->create()->id,
            'school_year_id' => $this->year->id,
        ]);

        $this->get("/grades/{$otherAssignment->id}")->assertForbidden();
        $this->post("/grades/{$otherAssignment->id}/bulk", [
            'period_id' => $this->period->id,
            'grades' => [$this->enrollment->id => ['devoir1' => 10]],
        ])->assertForbidden();
    }

    public function test_admin_can_access_all_pages(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            '/dashboard', '/users', '/students', '/teachers', '/assignments', '/grades',
            '/bulletins', '/absences', '/payments', '/classes', '/subjects', '/school-years', '/timetable',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_sees_enrolled_students_on_bulletins_index(): void
    {
        $this->actingAs($this->admin);

        $this->get("/bulletins?class_id={$this->class->id}&period_id={$this->period->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('results.0.enrollment_id', $this->enrollment->id));
    }

    public function test_admin_can_download_class_bulletins(): void
    {
        $otherStudent = Student::factory()->create(['matricule' => 'E003']);
        Enrollment::factory()->create([
            'student_id' => $otherStudent->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);

        $this->actingAs($this->admin);

        $response = $this->get("/bulletins/class/{$this->class->id}/{$this->period->id}/pdf");
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(2, substr_count($pdf, '/Type /Page /'));
        $this->assertStringContainsString('/Kids [5 0 R 7 0 R]', $pdf);
    }

    public function test_student_portal_access(): void
    {
        $this->actingAs($this->studentUser);

        $this->get('/mon-espace/notes')->assertOk();
        $this->get('/mon-espace/bulletins')->assertOk();
        $this->get('/mon-espace/absences')->assertOk();
        $this->get('/mon-espace/paiements')->assertOk();
    }

    public function test_parent_sees_only_own_child_on_portal(): void
    {
        $otherStudent = Student::factory()->create(['matricule' => 'E002']);
        Enrollment::factory()->create([
            'student_id' => $otherStudent->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);

        $this->actingAs($this->parentUser);

        $response = $this->get("/mon-espace/notes?student_id={$otherStudent->id}");
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->where('selectedStudentId', $this->student->id));
    }

    public function test_student_cannot_download_another_students_bulletin(): void
    {
        $otherStudent = Student::factory()->create(['matricule' => 'E002']);
        $otherEnrollment = Enrollment::factory()->create([
            'student_id' => $otherStudent->id,
            'class_id' => $this->class->id,
            'school_year_id' => $this->year->id,
        ]);

        $this->actingAs($this->studentUser);
        $this->get("/bulletins/{$otherEnrollment->id}/{$this->period->id}/pdf")->assertForbidden();
        $this->get("/bulletins/{$this->enrollment->id}/{$this->period->id}/pdf")->assertOk();
    }
}
