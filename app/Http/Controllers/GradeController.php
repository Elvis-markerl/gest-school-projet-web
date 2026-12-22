<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeBulkRequest;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $year = SchoolYear::active();
        $classId = $request->query('class_id');
        $subjectId = $request->query('subject_id');

        $assignments = TeachingAssignment::query()
            ->with(['schoolClass', 'subject', 'teacher.user'])
            ->when($year, fn ($query) => $query->where('school_year_id', $year->id))
            ->when($user->role === User::ROLE_TEACHER, fn ($query) => $query->where('teacher_id', $user->teacher?->id ?? 0))
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->when($subjectId, fn ($query) => $query->where('subject_id', $subjectId))
            ->orderBy('class_id')->orderBy('subject_id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TeachingAssignment $a) => [
                'id' => $a->id,
                'class' => $a->schoolClass->name,
                'subject' => $a->subject->name,
                'teacher' => $a->teacher->user?->name,
                'coefficient' => $a->coefficient,
            ]);

        $classesQuery = SchoolClass::query()->orderBy('name');
        if ($user->role === User::ROLE_TEACHER && $user->teacher) {
            $classesQuery->whereIn('id', $user->teacher->assignments()->pluck('class_id'));
        }

        return Inertia::render('Grades/Index', [
            'assignments' => $assignments,
            'classes' => $classesQuery->get(['id', 'name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'periods' => $year ? Period::where('school_year_id', $year->id)->orderBy('starts_on')->get(['id', 'label', 'is_closed']) : [],
            'filters' => ['class_id' => $classId, 'subject_id' => $subjectId],
            'activeYear' => $year?->only(['id', 'label']),
        ]);
    }

    public function edit(Request $request, TeachingAssignment $assignment)
    {
        $user = $request->user();

        if (! $user->isAdmin() && (! $user->teacher || $assignment->teacher_id !== $user->teacher->id)) {
            abort(403, "Vous ne pouvez saisir que les notes de vos classes.");
        }

        $assignment->load(['schoolClass', 'subject', 'teacher.user', 'schoolYear']);
        $periods = Period::where('school_year_id', $assignment->school_year_id)->orderBy('starts_on')->get();
        $period = $periods->firstWhere('id', (int) $request->query('period_id')) ?? $periods->first();

        if (! $period) {
            return redirect()->route('grades.index')->with('error', 'Aucune période pour cette année scolaire.');
        }

        $canEdit = Gate::forUser($user)->allows('edit-grades', [$assignment, $period]);

        if (! $canEdit && $period->is_closed) {
            abort(403, "Cette période est clôturée. Seul l'administrateur peut la modifier.");
        }

        $enrollments = Enrollment::with('student')
            ->where('class_id', $assignment->class_id)
            ->where('school_year_id', $assignment->school_year_id)
            ->get()
            ->sortBy(fn ($e) => $e->student->last_name)
            ->values();

        $grades = Grade::where('teaching_assignment_id', $assignment->id)
            ->where('period_id', $period->id)
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->get();

        $gradesData = [];
        foreach ($enrollments as $enrollment) {
            $own = $grades->where('enrollment_id', $enrollment->id);
            $interros = $own->where('type', Grade::TYPE_INTERROGATION)->pluck('value')->values();
            $gradesData[$enrollment->id] = [
                'interro1' => $interros->get(0),
                'interro2' => $interros->get(1),
                'devoir1' => $own->where('type', Grade::TYPE_DEVOIR_1)->first()?->value,
                'devoir2' => $own->where('type', Grade::TYPE_DEVOIR_2)->first()?->value,
            ];
        }

        return Inertia::render('Grades/Edit', [
            'assignment' => [
                'id' => $assignment->id,
                'class' => $assignment->schoolClass->name,
                'class_id' => $assignment->class_id,
                'subject' => $assignment->subject->name,
                'subject_id' => $assignment->subject_id,
                'coefficient' => $assignment->coefficient,
                'teacher' => $assignment->teacher->user?->name,
                'year' => $assignment->schoolYear->label,
            ],
            'periods' => $periods->map(fn ($p) => ['id' => $p->id, 'label' => $p->label, 'is_closed' => $p->is_closed]),
            'periodId' => $period->id,
            'canEdit' => $canEdit,
            'enrollments' => $enrollments->map(fn ($e) => [
                'id' => $e->id,
                'name' => $e->student->fullName(),
                'matricule' => $e->student->matricule,
            ]),
            'grades' => $gradesData,
        ]);
    }

    public function bulk(GradeBulkRequest $request, TeachingAssignment $assignment)
    {
        $request->validate(['period_id' => ['required', 'exists:periods,id']]);
        $period = Period::findOrFail($request->input('period_id'));

        if ($period->school_year_id !== $assignment->school_year_id) {
            abort(404);
        }

        if (! Gate::forUser($request->user())->allows('edit-grades', [$assignment, $period])) {
            abort(403, "Vous ne pouvez pas modifier les notes de cette période.");
        }

        $allowedEnrollmentIds = Enrollment::where('class_id', $assignment->class_id)
            ->where('school_year_id', $assignment->school_year_id)
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($request, $assignment, $period, $allowedEnrollmentIds) {
            foreach ($request->input('grades', []) as $enrollmentId => $fields) {
                if (! in_array((int) $enrollmentId, $allowedEnrollmentIds, true)) {
                    continue;
                }

                Grade::where('enrollment_id', $enrollmentId)
                    ->where('teaching_assignment_id', $assignment->id)
                    ->where('period_id', $period->id)
                    ->delete();

                $map = [
                    'interro1' => Grade::TYPE_INTERROGATION,
                    'interro2' => Grade::TYPE_INTERROGATION,
                    'devoir1' => Grade::TYPE_DEVOIR_1,
                    'devoir2' => Grade::TYPE_DEVOIR_2,
                ];

                foreach ($map as $field => $type) {
                    $value = $fields[$field] ?? null;
                    if ($value === null || $value === '') {
                        continue;
                    }
                    Grade::create([
                        'enrollment_id' => (int) $enrollmentId,
                        'teaching_assignment_id' => $assignment->id,
                        'period_id' => $period->id,
                        'type' => $type,
                        'value' => $value,
                    ]);
                }
            }
        });

        return back()->with('success', 'Notes enregistrées.');
    }
}
