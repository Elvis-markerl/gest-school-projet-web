<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Period;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use Illuminate\Support\Collection;

class GradeService
{
    /**
     * Subject average = (average of interrogations + devoir 1 + devoir 2) / 3.
     * A missing component counts as 0. Returns null when there is no grade.
     */
    public function subjectAverage(int $enrollmentId, int $assignmentId, int $periodId): ?float
    {
        $grades = Grade::query()
            ->where('enrollment_id', $enrollmentId)
            ->where('teaching_assignment_id', $assignmentId)
            ->where('period_id', $periodId)
            ->get();

        if ($grades->isEmpty()) {
            return null;
        }

        $interrogations = $grades->where('type', Grade::TYPE_INTERROGATION)->pluck('value');
        $interroAverage = $interrogations->isEmpty() ? 0.0 : (float) $interrogations->avg();

        $devoir1 = (float) ($grades->where('type', Grade::TYPE_DEVOIR_1)->pluck('value')->avg() ?? 0);
        $devoir2 = (float) ($grades->where('type', Grade::TYPE_DEVOIR_2)->pluck('value')->avg() ?? 0);

        return round(($interroAverage + $devoir1 + $devoir2) / 3, 2);
    }

    /**
     * General average = sum(average * coefficient) / sum(coefficients).
     * Subjects without any grade are listed but not counted.
     *
     * @return array{average: float|null, details: array<int, array<string, mixed>>, total_coefficients: int}
     */
    public function generalAverage(Enrollment $enrollment, Period $period): array
    {
        $class = $enrollment->schoolClass;

        $assignments = TeachingAssignment::query()
            ->with(['subject', 'teacher.user'])
            ->where('class_id', $class->id)
            ->where('school_year_id', $period->school_year_id)
            ->orderBy('id')
            ->get();

        $details = [];
        $weighted = 0.0;
        $coefficients = 0;

        foreach ($assignments as $assignment) {
            $average = $this->subjectAverage($enrollment->id, $assignment->id, $period->id);

            $details[] = [
                'assignment_id' => $assignment->id,
                'subject' => $assignment->subject->name,
                'coefficient' => $assignment->coefficient,
                'teacher' => $assignment->teacher?->user?->name,
                'average' => $average,
            ];

            if ($average !== null) {
                $weighted += $average * $assignment->coefficient;
                $coefficients += $assignment->coefficient;
            }
        }

        return [
            'average' => $coefficients > 0 ? round($weighted / $coefficients, 2) : null,
            'details' => $details,
            'total_coefficients' => $coefficients,
        ];
    }

    /**
     * Compute averages, details and ranks for every enrollment of a class in a period.
     *
     * @return Collection<int, array{enrollment: Enrollment, average: float|null, rank: int|null, details: array<int, array<string, mixed>>, total_coefficients: int}>
     */
    public function classResults(SchoolClass $class, Period $period): Collection
    {
        $enrollments = Enrollment::query()
            ->with('student')
            ->where('class_id', $class->id)
            ->where('school_year_id', $period->school_year_id)
            ->get();

        $results = $enrollments->map(function (Enrollment $enrollment) use ($period) {
            $general = $this->generalAverage($enrollment, $period);

            return [
                'enrollment' => $enrollment,
                'average' => $general['average'],
                'details' => $general['details'],
                'total_coefficients' => $general['total_coefficients'],
                'rank' => null,
            ];
        });

        $sorted = $results->filter(fn ($row) => $row['average'] !== null)
            ->sortByDesc('average')
            ->values();

        $rank = 0;
        $previous = null;
        $position = 0;
        $ranks = [];

        foreach ($sorted as $row) {
            $position++;
            if ($row['average'] !== $previous) {
                $rank = $position;
                $previous = $row['average'];
            }
            $ranks[$row['enrollment']->id] = $rank;
        }

        return $results->map(function ($row) use ($ranks) {
            $row['rank'] = $ranks[$row['enrollment']->id] ?? null;

            return $row;
        });
    }
}
