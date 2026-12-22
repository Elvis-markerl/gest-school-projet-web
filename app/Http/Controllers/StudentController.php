<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $year = SchoolYear::active();

        $students = Student::query()
            ->with(['enrollments' => fn ($query) => $query->where('school_year_id', $year?->id)->with('schoolClass')])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('first_name', 'like', "%$q%")
                ->orWhere('last_name', 'like', "%$q%")
                ->orWhere('matricule', 'like', "%$q%")))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Student $s) => [
                'id' => $s->id,
                'matricule' => $s->matricule,
                'full_name' => $s->fullName(),
                'birth_date' => $s->birth_date?->toDateString(),
                'gender' => $s->gender,
                'class' => $s->enrollments->first()?->schoolClass?->name,
                'enrolled' => $s->enrollments->isNotEmpty(),
            ]);

        return Inertia::render('Students/Index', [
            'students' => $students,
            'filters' => ['q' => $q],
            'activeYear' => $year?->only(['id', 'label']),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Students/Form', [
            'student' => null,
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'activeYear' => SchoolYear::active()?->only(['id', 'label']),
        ]);
    }

    public function store(StudentRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $studentData = [
                'matricule' => $data['matricule'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
            ];

            if (! empty($data['email'])) {
                $account = User::create([
                    'name' => $data['last_name'].' '.$data['first_name'],
                    'email' => $data['email'],
                    'role' => User::ROLE_STUDENT,
                    'password' => Hash::make('password'),
                ]);
                $account->forceFill(['email_verified_at' => now()])->save();
                $studentData['user_id'] = $account->id;
            }

            $student = Student::create($studentData);

            $this->createGuardian($student, $data);
        });

        return redirect()->route('students.index')->with('success', 'Élève créé.');
    }

    public function edit(Student $student)
    {
        $student->load(['guardians.user', 'enrollments.schoolClass', 'enrollments.schoolYear', 'user']);

        return Inertia::render('Students/Form', [
            'student' => [
                'id' => $student->id,
                'matricule' => $student->matricule,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'birth_date' => $student->birth_date?->toDateString(),
                'gender' => $student->gender,
                'user' => $student->user?->only(['id', 'name', 'email']),
                'guardians' => $student->guardians->map(fn (Guardian $g) => [
                    'id' => $g->id,
                    'name' => $g->user?->name,
                    'email' => $g->user?->email,
                    'phone' => $g->phone,
                ]),
                'enrollments' => $student->enrollments->map(fn ($e) => [
                    'id' => $e->id,
                    'class_id' => $e->class_id,
                    'class' => $e->schoolClass->name,
                    'year' => $e->schoolYear->label,
                ]),
            ],
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'activeYear' => SchoolYear::active()?->only(['id', 'label']),
        ]);
    }

    public function update(StudentRequest $request, Student $student)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $student) {
            $student->update([
                'matricule' => $data['matricule'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'],
            ]);

            if (! empty($data['email']) && ! $student->user) {
                $account = User::create([
                    'name' => $data['last_name'].' '.$data['first_name'],
                    'email' => $data['email'],
                    'role' => User::ROLE_STUDENT,
                    'password' => Hash::make('password'),
                ]);
                $account->forceFill(['email_verified_at' => now()])->save();
                $student->update(['user_id' => $account->id]);
            }

            $this->createGuardian($student, $data);
        });

        return redirect()->route('students.index')->with('success', 'Élève mis à jour.');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Élève supprimé.');
    }

    private function createGuardian(Student $student, array $data): void
    {
        if (empty($data['guardian_email']) && empty($data['guardian_name'])) {
            return;
        }

        $guardian = null;

        if (! empty($data['guardian_email'])) {
            $account = User::create([
                'name' => $data['guardian_name'] ?? $data['guardian_email'],
                'email' => $data['guardian_email'],
                'role' => User::ROLE_PARENT,
                'password' => Hash::make('password'),
            ]);
            $account->forceFill(['email_verified_at' => now()])->save();
            $guardian = Guardian::create([
                'user_id' => $account->id,
                'phone' => $data['guardian_phone'] ?? null,
            ]);
        }

        if ($guardian) {
            $student->guardians()->syncWithoutDetaching([$guardian->id]);
        }
    }
}
