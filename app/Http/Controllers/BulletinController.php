<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\TeachingAssignment;
use App\Services\GradeService;
use App\Services\Pdf\BulletinPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class BulletinController extends Controller
{
    public function __construct(private GradeService $gradeService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $year = SchoolYear::active();
        $classes = SchoolClass::orderBy('name')->get(['id', 'name']);
        $periods = $year ? Period::where('school_year_id', $year->id)->orderBy('starts_on')->get(['id', 'school_year_id', 'label', 'is_closed']) : collect();

        $classId = $request->query('class_id');
        $periodId = $request->query('period_id');
        $class = $classId ? $classes->firstWhere('id', (int) $classId) : null;
        $period = $periodId ? $periods->firstWhere('id', (int) $periodId) : null;

        if ($user->role === 'teacher' && $class && $user->teacher) {
            $assigned = TeachingAssignment::where('teacher_id', $user->teacher->id)
                ->where('class_id', $class->id)->exists();
            if (! $assigned) {
                return back()->with('error', "Vous n'enseignez pas dans cette classe.");
            }
        }

        $results = collect();
        if ($class && $period) {
            $results = $this->gradeService->classResults($class, $period)
                ->sortByDesc(fn ($row) => $row['average'] ?? -1)
                ->values()
                ->map(fn ($row) => [
                    'enrollment_id' => $row['enrollment']->id,
                    'name' => $row['enrollment']->student->fullName(),
                    'matricule' => $row['enrollment']->student->matricule,
                    'average' => $row['average'],
                    'rank' => $row['rank'],
                ]);
        }

        $classesQuery = $classes->values();
        if ($user->role === 'teacher' && $user->teacher) {
            $ids = TeachingAssignment::where('teacher_id', $user->teacher->id)
                ->when($year, fn ($q) => $q->where('school_year_id', $year->id))
                ->pluck('class_id')->unique();
            $classesQuery = $classesQuery->filter(fn ($c) => $ids->contains($c->id))->values();
        }

        return Inertia::render('Bulletins/Index', [
            'classes' => $classesQuery,
            'periods' => $periods,
            'filters' => ['class_id' => $class ? $class->id : null, 'period_id' => $period ? $period->id : null],
            'results' => $results,
            'activeYear' => $year?->only(['id', 'label']),
        ]);
    }

    public function pdf(Request $request, Enrollment $enrollment, Period $period)
    {
        Gate::authorize('view-enrollment', [$enrollment, $period]);

        if ($period->school_year_id !== $enrollment->school_year_id) {
            abort(404);
        }

        $enrollment->load(['student', 'schoolClass', 'schoolYear']);
        $results = $this->gradeService->classResults($enrollment->schoolClass, $period);
        $row = $results->firstWhere('enrollment.id', $enrollment->id);

        $data = [
            'schoolName' => config('app.name'),
            'student' => $enrollment->student,
            'class' => $enrollment->schoolClass,
            'year' => $enrollment->schoolYear,
            'period' => $period,
            'details' => $row['details'] ?? [],
            'average' => $row['average'] ?? null,
            'rank' => $row['rank'] ?? null,
            'totalCoefficients' => $row['total_coefficients'] ?? 0,
            'totalStudents' => $results->count(),
        ];

        $filename = 'bulletin-'.$enrollment->student->matricule.'-'.str_replace(' ', '-', $period->label).'.pdf';

        return response(BulletinPdf::render($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function classPdf(Request $request, SchoolClass $schoolClass, Period $period)
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            if ($user->role !== 'teacher' || ! $user->teacher) {
                abort(403);
            }
            $assigned = TeachingAssignment::where('teacher_id', $user->teacher->id)
                ->where('class_id', $schoolClass->id)->exists();
            if (! $assigned) {
                abort(403);
            }
        }

        if ($period->school_year_id !== SchoolYear::active()?->id) {
            abort(404);
        }

        $results = $this->gradeService->classResults($schoolClass, $period)
            ->sortByDesc(fn ($row) => $row['average'] ?? -1)
            ->values();

        $bulletins = $results->map(fn ($row) => [
            'schoolName' => config('app.name'),
            'student' => $row['enrollment']->student,
            'class' => $schoolClass,
            'year' => $period->schoolYear,
            'period' => $period,
            'details' => $row['details'],
            'average' => $row['average'],
            'rank' => $row['rank'],
            'totalCoefficients' => $row['total_coefficients'],
            'totalStudents' => $results->count(),
        ]);

        $filename = 'bulletins-'.str_replace(' ', '-', $schoolClass->name).'-'.str_replace(' ', '-', $period->label).'.pdf';

        return response(BulletinPdf::renderMany($bulletins), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
