<?php

namespace App\Http\Controllers;

use App\Http\Requests\AbsenceRequest;
use App\Models\Absence;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AbsenceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $year = SchoolYear::active();

        $enrollmentsQuery = Enrollment::query()
            ->with(['student', 'schoolClass'])
            ->when($year, fn ($q) => $q->where('school_year_id', $year->id));

        $classesQuery = SchoolClass::query()->orderBy('name');
        if ($user->role === User::ROLE_TEACHER && $user->teacher) {
            $classIds = TeachingAssignment::where('teacher_id', $user->teacher->id)
                ->when($year, fn ($q) => $q->where('school_year_id', $year->id))
                ->pluck('class_id')->unique();
            $enrollmentsQuery->whereIn('class_id', $classIds);
            $classesQuery->whereIn('id', $classIds);
        }

        $filters = [
            'class_id' => $request->query('class_id'),
            'q' => trim((string) $request->query('q', '')),
        ];

        if ($filters['class_id']) {
            $enrollmentsQuery->where('class_id', $filters['class_id']);
        }
        if ($filters['q'] !== '') {
            $q = $filters['q'];
            $enrollmentsQuery->whereHas('student', fn ($s) => $s
                ->where('first_name', 'like', "%$q%")
                ->orWhere('last_name', 'like', "%$q%")
                ->orWhere('matricule', 'like', "%$q%"));
        }

        $enrollmentList = $enrollmentsQuery->get()
            ->sortBy(fn ($e) => $e->student->last_name);

        $absences = Absence::query()
            ->with(['enrollment.student', 'enrollment.schoolClass'])
            ->whereIn('enrollment_id', $enrollmentList->pluck('id'))
            ->orderByDesc('date')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Absence $a) => [
                'id' => $a->id,
                'student' => $a->enrollment->student->fullName(),
                'class' => $a->enrollment->schoolClass->name,
                'enrollment_id' => $a->enrollment_id,
                'date' => $a->date?->toDateString(),
                'hours' => $a->hours,
                'is_justified' => $a->is_justified,
                'reason' => $a->reason,
            ]);

        return Inertia::render('Absences/Index', [
            'absences' => $absences,
            'enrollments' => $enrollmentList->map(fn ($e) => [
                'id' => $e->id,
                'name' => $e->student->fullName().' ('.$e->schoolClass->name.')',
            ])->values(),
            'classes' => $classesQuery->get(['id', 'name']),
            'filters' => $filters,
            'activeYear' => $year?->only(['id', 'label']),
        ]);
    }

    public function store(AbsenceRequest $request)
    {
        $enrollment = Enrollment::findOrFail($request->validated('enrollment_id'));
        $period = $this->periodForDate($enrollment->school_year_id, $request->validated('date'));

        if (! Gate::forUser($request->user())->allows('record-absence', [$enrollment, $period])) {
            abort(403, "Vous ne pouvez pas enregistrer d'absence pour cet élève.");
        }

        Absence::create([
            'enrollment_id' => $enrollment->id,
            'date' => $request->validated('date'),
            'hours' => $request->validated('hours'),
            'is_justified' => $request->boolean('is_justified'),
            'reason' => $request->validated('reason'),
        ]);

        return back()->with('success', 'Absence enregistrée.');
    }

    public function update(Request $request, Absence $absence)
    {
        if (! Gate::forUser($request->user())->allows('update-absence', $absence)) {
            abort(403, "Vous ne pouvez pas modifier cette absence.");
        }

        $data = $request->validate([
            'is_justified' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $absence->update($data);

        return back()->with('success', 'Absence mise à jour.');
    }

    public function destroy(Absence $absence)
    {
        $absence->delete();

        return back()->with('success', 'Absence supprimée.');
    }

    private function periodForDate(int $yearId, string $date): ?Period
    {
        return Period::query()
            ->where('school_year_id', $yearId)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();
    }
}
