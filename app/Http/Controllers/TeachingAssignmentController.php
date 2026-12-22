<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeachingAssignmentRequest;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $year = SchoolYear::active();
        $classId = $request->query('class_id');
        $q = trim((string) $request->query('q', ''));

        $assignments = TeachingAssignment::query()
            ->with(['teacher.user', 'schoolClass', 'subject', 'schoolYear'])
            ->when($year, fn ($query) => $query->where('school_year_id', $year->id))
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->whereHas('subject', fn ($s) => $s->where('name', 'like', "%$q%"))
                ->orWhereHas('teacher.user', fn ($t) => $t->where('name', 'like', "%$q%"))))
            ->orderBy('class_id')->orderBy('subject_id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (TeachingAssignment $a) => [
                'id' => $a->id,
                'class' => $a->schoolClass->name,
                'class_id' => $a->class_id,
                'subject' => $a->subject->name,
                'teacher' => $a->teacher->user?->name,
                'coefficient' => $a->coefficient,
                'year' => $a->schoolYear->label,
            ]);

        return Inertia::render('Assignments/Index', [
            'assignments' => $assignments,
            'filters' => ['class_id' => $classId, 'q' => $q],
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'activeYear' => $year?->only(['id', 'label']),
        ]);
    }

    public function create()
    {
        return Inertia::render('Assignments/Form', $this->formProps(null));
    }

    public function store(TeachingAssignmentRequest $request)
    {
        $this->checkUnique($request->validated());
        TeachingAssignment::create($request->validated());

        return redirect()->route('assignments.index')->with('success', 'Affectation créée.');
    }

    public function edit(TeachingAssignment $assignment)
    {
        return Inertia::render('Assignments/Form', $this->formProps($assignment));
    }

    public function update(TeachingAssignmentRequest $request, TeachingAssignment $assignment)
    {
        $this->checkUnique($request->validated(), $assignment->id);
        $assignment->update($request->validated());

        return redirect()->route('assignments.index')->with('success', 'Affectation mise à jour.');
    }

    public function destroy(TeachingAssignment $assignment)
    {
        if ($assignment->grades()->exists()) {
            return back()->with('error', 'Impossible de supprimer une affectation qui contient des notes.');
        }
        $assignment->slots()->delete();
        $assignment->delete();

        return redirect()->route('assignments.index')->with('success', 'Affectation supprimée.');
    }

    private function checkUnique(array $data, ?int $ignoreId = null): void
    {
        $exists = TeachingAssignment::where('teacher_id', $data['teacher_id'])
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('school_year_id', $data['school_year_id'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['subject_id' => 'Cette affectation existe déjà.']);
        }
    }

    private function formProps(?TeachingAssignment $assignment): array
    {
        return [
            'assignment' => $assignment?->only(['id', 'teacher_id', 'class_id', 'subject_id', 'school_year_id', 'coefficient']),
            'teachers' => Teacher::with('user')->get()->map(fn ($t) => ['id' => $t->id, 'name' => $t->user?->name]),
            'classes' => SchoolClass::orderBy('name')->get(['id', 'name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'years' => SchoolYear::orderByDesc('starts_on')->get(['id', 'label', 'is_active']),
            'activeYearId' => SchoolYear::active()?->id,
        ];
    }
}
