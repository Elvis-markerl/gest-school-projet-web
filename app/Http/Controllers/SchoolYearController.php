<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolYearRequest;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SchoolYearController extends Controller
{
    public function index()
    {
        $years = SchoolYear::query()
            ->withCount(['periods', 'enrollments'])
            ->with('periods')
            ->orderByDesc('starts_on')
            ->get();

        return Inertia::render('Admin/Years/Index', [
            'years' => $years,
        ]);
    }

    public function store(SchoolYearRequest $request)
    {
        $data = $request->validated();
        if (SchoolYear::count() === 0) {
            $data['is_active'] = true;
        }
        SchoolYear::create($data);

        return back()->with('success', 'Année scolaire créée.');
    }

    public function update(SchoolYearRequest $request, SchoolYear $schoolYear)
    {
        $schoolYear->update($request->validated());

        return back()->with('success', 'Année scolaire mise à jour.');
    }

    public function activate(SchoolYear $schoolYear)
    {
        DB::transaction(function () use ($schoolYear) {
            SchoolYear::where('id', '!=', $schoolYear->id)->update(['is_active' => false]);
            $schoolYear->update(['is_active' => true]);
        });

        return back()->with('success', 'Année scolaire active mise à jour.');
    }

    public function destroy(SchoolYear $schoolYear)
    {
        if ($schoolYear->enrollments()->exists()) {
            return back()->with('error', 'Impossible de supprimer une année qui contient des inscriptions.');
        }
        if ($schoolYear->is_active) {
            return back()->with('error', "Impossible de supprimer l'année active.");
        }
        $schoolYear->delete();

        return back()->with('success', 'Année scolaire supprimée.');
    }
}
