<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeriodRequest;
use App\Models\Period;

class PeriodController extends Controller
{
    public function store(PeriodRequest $request)
    {
        Period::create($request->validated());

        return back()->with('success', 'Période créée.');
    }

    public function update(PeriodRequest $request, Period $period)
    {
        $period->update($request->validated());

        return back()->with('success', 'Période mise à jour.');
    }

    public function toggleClose(Period $period)
    {
        $period->update(['is_closed' => ! $period->is_closed]);

        return back()->with('success', $period->is_closed ? 'Période clôturée.' : 'Période réouverte.');
    }

    public function destroy(Period $period)
    {
        if ($period->grades()->exists()) {
            return back()->with('error', 'Impossible de supprimer une période qui contient des notes.');
        }
        $period->delete();

        return back()->with('success', 'Période supprimée.');
    }
}
