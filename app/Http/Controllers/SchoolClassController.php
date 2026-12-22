<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SchoolClassController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $classes = SchoolClass::query()
            ->withCount('enrollments')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('level', 'like', "%$q%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Classes/Index', [
            'classes' => $classes,
            'filters' => ['q' => $q],
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Classes/Form', ['schoolClass' => null]);
    }

    public function store(SchoolClassRequest $request)
    {
        SchoolClass::create($request->validated());

        return redirect()->route('classes.index')->with('success', 'Classe créée.');
    }

    public function edit(SchoolClass $schoolClass)
    {
        return Inertia::render('Admin/Classes/Form', ['schoolClass' => $schoolClass]);
    }

    public function update(SchoolClassRequest $request, SchoolClass $schoolClass)
    {
        $schoolClass->update($request->validated());

        return redirect()->route('classes.index')->with('success', 'Classe mise à jour.');
    }

    public function destroy(SchoolClass $schoolClass)
    {
        if ($schoolClass->enrollments()->exists() || $schoolClass->assignments()->exists()) {
            return back()->with('error', 'Impossible de supprimer une classe qui contient des inscriptions ou des affectations.');
        }
        $schoolClass->delete();

        return redirect()->route('classes.index')->with('success', 'Classe supprimée.');
    }
}
