<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PortalController extends Controller
{
    public function __construct(private GradeService $gradeService) {}

    public function notes(Request $request)
    {
        $student = $this->selectedStudent($request);
        $year = SchoolYear::active();
        $enrollment = $this->enrollment($student, $year);

        $periods = $year ? Period::where('school_year_id', $year->id)->orderBy('starts_on')->get() : collect();
        $period = $periods->firstWhere('id', (int) $request->query('period_id')) ?? $periods->first();

        $details = [];
        $average = null;
        $rank = null;
        $totalStudents = 0;

        if ($enrollment && $period) {
            $general = $this->gradeService->generalAverage($enrollment, $period);
            $details = $general['details'];
            $average = $general['average'];
            $results = $this->gradeService->classResults($enrollment->schoolClass, $period);
            $rank = $results->firstWhere('enrollment.id', $enrollment->id)['rank'] ?? null;
            $totalStudents = $results->count();
        }

        return Inertia::render('Portal/Notes', [
            'students' => $this->studentOptions($request),
            'selectedStudentId' => $student->id,
            'student' => $student->fullName(),
            'class' => $enrollment?->schoolClass?->name,
            'periods' => $periods->map(fn ($p) => ['id' => $p->id, 'label' => $p->label]),
            'periodId' => $period?->id,
            'details' => $details,
            'average' => $average,
            'rank' => $rank,
            'totalStudents' => $totalStudents,
        ]);
    }

    public function bulletins(Request $request)
    {
        $student = $this->selectedStudent($request);
        $year = SchoolYear::active();
        $enrollment = $this->enrollment($student, $year);
        $periods = $year ? Period::where('school_year_id', $year->id)->orderBy('starts_on')->get() : collect();

        return Inertia::render('Portal/Bulletins', [
            'students' => $this->studentOptions($request),
            'selectedStudentId' => $student->id,
            'student' => $student->fullName(),
            'class' => $enrollment?->schoolClass?->name,
            'enrollmentId' => $enrollment?->id,
            'periods' => $periods->map(fn ($p) => ['id' => $p->id, 'label' => $p->label]),
        ]);
    }

    public function absences(Request $request)
    {
        $student = $this->selectedStudent($request);
        $year = SchoolYear::active();
        $enrollment = $this->enrollment($student, $year);
        $periods = $year ? Period::where('school_year_id', $year->id)->orderBy('starts_on')->get() : collect();

        $absences = $enrollment ? $enrollment->absences()->orderByDesc('date')->get() : collect();

        $totals = $periods->map(function (Period $p) use ($enrollment) {
            $query = $enrollment ? $enrollment->absences() : null;
            if ($query && $p->starts_on && $p->ends_on) {
                $query->whereDate('date', '>=', $p->starts_on)->whereDate('date', '<=', $p->ends_on);
            }
            return [
                'period' => $p->label,
                'hours' => $query ? (float) $query->sum('hours') : 0.0,
            ];
        });

        return Inertia::render('Portal/Absences', [
            'students' => $this->studentOptions($request),
            'selectedStudentId' => $student->id,
            'student' => $student->fullName(),
            'class' => $enrollment?->schoolClass?->name,
            'absences' => $absences->map(fn ($a) => [
                'id' => $a->id,
                'date' => $a->date?->toDateString(),
                'hours' => $a->hours,
                'is_justified' => $a->is_justified,
                'reason' => $a->reason,
            ]),
            'totals' => $totals,
            'totalOfYear' => (float) $absences->sum('hours'),
        ]);
    }

    public function payments(Request $request)
    {
        $student = $this->selectedStudent($request);
        $year = SchoolYear::active();
        $enrollment = $this->enrollment($student, $year);

        return Inertia::render('Portal/Payments', [
            'students' => $this->studentOptions($request),
            'selectedStudentId' => $student->id,
            'student' => $student->fullName(),
            'class' => $enrollment?->schoolClass?->name,
            'tuitionFee' => $enrollment ? (int) $enrollment->schoolClass->tuition_fee : 0,
            'paid' => $enrollment ? $enrollment->paidAmount() : 0,
            'balance' => $enrollment ? $enrollment->balance() : 0,
            'payments' => $enrollment ? $enrollment->payments()->orderByDesc('paid_on')->get()->map(fn ($p) => [
                'id' => $p->id,
                'receipt_number' => $p->receipt_number,
                'amount' => $p->amount,
                'paid_on' => $p->paid_on?->toDateString(),
                'method' => $p->method,
            ]) : [],
        ]);
    }

    private function selectedStudent(Request $request): Student
    {
        $students = $request->user()->accessibleStudents();
        abort_if($students->isEmpty(), 403, 'Aucun élève associé à ce compte.');

        $requested = (int) $request->query('student_id');

        return $students->firstWhere('id', $requested) ?? $students->first();
    }

    private function enrollment(Student $student, ?SchoolYear $year): ?Enrollment
    {
        if (! $year) {
            return null;
        }

        return Enrollment::with('schoolClass')
            ->where('student_id', $student->id)
            ->where('school_year_id', $year->id)
            ->first();
    }

    private function studentOptions(Request $request): array
    {
        return $request->user()->accessibleStudents()
            ->map(fn (Student $s) => ['id' => $s->id, 'name' => $s->fullName()])
            ->values()->all();
    }
}
