<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentRequest;
use App\Models\Enrollment;
use App\Models\SchoolYear;

class EnrollmentController extends Controller
{
    public function store(EnrollmentRequest $request)
    {
        $year = SchoolYear::active();
        if (! $year) {
            return back()->with('error', 'Aucune année scolaire active.');
        }

        $exists = Enrollment::where('student_id', $request->student_id)
            ->where('school_year_id', $year->id)->exists();
        if ($exists) {
            return back()->with('error', 'Cet élève est déjà inscrit pour cette année scolaire.');
        }

        Enrollment::create([
            'student_id' => $request->student_id,
            'class_id' => $request->class_id,
            'school_year_id' => $year->id,
        ]);

        return back()->with('success', 'Élève inscrit.');
    }

    public function destroy(Enrollment $enrollment)
    {
        if ($enrollment->grades()->exists() || $enrollment->payments()->exists()) {
            return back()->with('error', 'Impossible de supprimer une inscription qui contient des notes ou des paiements.');
        }
        $enrollment->delete();

        return back()->with('success', 'Inscription supprimée.');
    }
}
