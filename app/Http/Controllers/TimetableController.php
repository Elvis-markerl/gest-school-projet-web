<?php

namespace App\Http\Controllers;

use App\Http\Requests\TimetableSlotRequest;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\TimetableSlot;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $year = SchoolYear::active();
        $classes = SchoolClass::orderBy('name')->get(['id', 'name']);
        $selectedId = (int) $request->query('class_id') ?: $classes->first()?->id;
        $schoolClass = $classes->firstWhere('id', $selectedId);

        $slots = collect();
        $assignments = collect();

        if ($schoolClass) {
            $classAssignments = \App\Models\TeachingAssignment::with(['subject', 'teacher.user'])
                ->where('class_id', $schoolClass->id)
                ->when($year, fn ($q) => $q->where('school_year_id', $year->id))
                ->get();

            $slots = TimetableSlot::with(['assignment.subject', 'assignment.teacher.user'])
                ->whereIn('teaching_assignment_id', $classAssignments->pluck('id'))
                ->orderBy('starts_at')
                ->get()
                ->map(fn (TimetableSlot $s) => [
                    'id' => $s->id,
                    'day' => $s->day,
                    'starts_at' => substr((string) $s->starts_at, 0, 5),
                    'ends_at' => substr((string) $s->ends_at, 0, 5),
                    'subject' => $s->assignment->subject->name,
                    'teacher' => $s->assignment->teacher->user?->name,
                    'coefficient' => $s->assignment->coefficient,
                ]);

            $assignments = $classAssignments->map(fn ($a) => [
                'id' => $a->id,
                'label' => $a->subject->name.' - '.$a->teacher->user?->name,
            ]);
        }

        return Inertia::render('Timetable/Index', [
            'classes' => $classes,
            'selectedClassId' => $schoolClass?->id,
            'slots' => $slots,
            'assignments' => $assignments,
            'days' => TimetableSlot::DAYS,
            'canManage' => $request->user()->isAdmin(),
            'activeYear' => $year?->only(['id', 'label']),
        ]);
    }

    public function store(TimetableSlotRequest $request)
    {
        TimetableSlot::create($request->validated());

        return back()->with('success', 'Créneau ajouté.');
    }

    public function destroy(TimetableSlot $slot)
    {
        $slot->delete();

        return back()->with('success', 'Créneau supprimé.');
    }
}
