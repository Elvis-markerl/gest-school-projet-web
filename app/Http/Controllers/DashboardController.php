<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GradeService $gradeService)
    {
        $user = $request->user();
        $year = SchoolYear::active();

        $data = [
            'role' => $user->role,
            'activeYear' => $year?->only(['id', 'label', 'starts_on', 'ends_on']),
        ];

        if ($user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_SECRETARY])) {
            $enrollments = $year
                ? Enrollment::with('schoolClass')->where('school_year_id', $year->id)->get()
                : collect();
            $enrollmentIds = $enrollments->pluck('id');

            $expected = $enrollments->sum(fn ($e) => (int) $e->schoolClass->tuition_fee);
            $paid = (int) Payment::whereIn('enrollment_id', $enrollmentIds)->sum('amount');

            $data['stats'] = [
                'students' => $enrollments->count(),
                'teachers' => Teacher::count(),
                'classes' => SchoolClass::count(),
                'absences' => Absence::whereIn('enrollment_id', $enrollmentIds)->count(),
                'absence_hours' => (float) Absence::whereIn('enrollment_id', $enrollmentIds)->sum('hours'),
                'expected' => $expected,
                'paid' => $paid,
                'remaining' => $expected - $paid,
            ];
            $data['recentPayments'] = Payment::with(['enrollment.student', 'enrollment.schoolClass'])
                ->latest('paid_on')->latest('id')->take(5)->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'receipt_number' => $p->receipt_number,
                    'amount' => $p->amount,
                    'paid_on' => $p->paid_on?->toDateString(),
                    'student' => $p->enrollment->student->fullName(),
                    'class' => $p->enrollment->schoolClass->name,
                ]);
        }

        if ($user->role === User::ROLE_TEACHER && $user->teacher) {
            $assignments = TeachingAssignment::with(['schoolClass', 'subject'])
                ->where('teacher_id', $user->teacher->id)
                ->when($year, fn ($q) => $q->where('school_year_id', $year->id))
                ->get();
            $classIds = $assignments->pluck('class_id')->unique();
            $data['stats'] = [
                'assignments' => $assignments->count(),
                'classes' => $classIds->count(),
                'students' => Enrollment::whereIn('class_id', $classIds)
                    ->when($year, fn ($q) => $q->where('school_year_id', $year->id))->count(),
                'absences' => Absence::whereHas('enrollment', fn ($q) => $q->whereIn('class_id', $classIds)
                    ->when($year, fn ($q) => $q->where('school_year_id', $year->id)))->count(),
            ];
            $data['assignments'] = $assignments->map(fn ($a) => [
                'id' => $a->id,
                'class' => $a->schoolClass->name,
                'subject' => $a->subject->name,
                'coefficient' => $a->coefficient,
            ]);
        }

        if ($user->hasAnyRole([User::ROLE_STUDENT, User::ROLE_PARENT])) {
            $children = $user->accessibleStudents()->load('enrollments.schoolClass', 'enrollments.schoolYear');
            $data['children'] = $children->map(function (Student $student) use ($year) {
                $enrollment = $student->enrollments->firstWhere('school_year_id', $year?->id);

                return [
                    'id' => $student->id,
                    'name' => $student->fullName(),
                    'matricule' => $student->matricule,
                    'class' => $enrollment?->schoolClass?->name,
                    'paid' => $enrollment ? $enrollment->paidAmount() : 0,
                    'balance' => $enrollment ? $enrollment->balance() : 0,
                    'absence_hours' => $enrollment ? (float) $enrollment->absences()->sum('hours') : 0,
                ];
            });
        }

        return Inertia::render('Dashboard', $data);
    }
}
