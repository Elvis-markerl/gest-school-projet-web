<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubjectRequest;
use App\Models\Subject;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $subjects = Subject::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%$q%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Subjects/Index', [
            'subjects' => $subjects,
            'filters' => ['q' => $q],
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Subjects/Form', ['subject' => null]);
    }

    public function store(SubjectRequest $request)
    {
        Subject::create($request->validated());

        return redirect()->route('subjects.index')->with('success', 'Matière créée.');
    }

    public function edit(Subject $subject)
    {
        return Inertia::render('Admin/Subjects/Form', ['subject' => $subject]);
    }

    public function update(SubjectRequest $request, Subject $subject)
    {
        $subject->update($request->validated());

        return redirect()->route('subjects.index')->with('success', 'Matière mise à jour.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->assignments()->exists()) {
            return back()->with('error', 'Impossible de supprimer une matière affectée à une classe.');
        }
        $subject->delete();

        return redirect()->route('subjects.index')->with('success', 'Matière supprimée.');
    }
}
