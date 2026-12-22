<?php

namespace App\Policies;

use App\Models\Absence;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\TeachingAssignment;
use App\Models\User;

class AccessPolicy
{
    public function editGrades(User $user, TeachingAssignment $assignment, Period $period): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->role !== User::ROLE_TEACHER || ! $user->teacher) {
            return false;
        }

        if ($assignment->teacher_id !== $user->teacher->id) {
            return false;
        }

        return ! $period->is_closed;
    }

    public function recordAbsence(User $user, Enrollment $enrollment, ?Period $period = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($period && $period->is_closed) {
            return false;
        }

        if ($user->role !== User::ROLE_TEACHER || ! $user->teacher) {
            return false;
        }

        return TeachingAssignment::query()
            ->where('teacher_id', $user->teacher->id)
            ->where('class_id', $enrollment->class_id)
            ->where('school_year_id', $enrollment->school_year_id)
            ->exists();
    }

    public function updateAbsence(User $user, Absence $absence): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->role !== User::ROLE_TEACHER || ! $user->teacher) {
            return false;
        }

        $period = Period::query()
            ->where('school_year_id', $absence->enrollment->school_year_id)
            ->whereDate('starts_on', '<=', $absence->date)
            ->whereDate('ends_on', '>=', $absence->date)
            ->first();

        if ($period && $period->is_closed) {
            return false;
        }

        return TeachingAssignment::query()
            ->where('teacher_id', $user->teacher->id)
            ->where('class_id', $absence->enrollment->class_id)
            ->where('school_year_id', $absence->enrollment->school_year_id)
            ->exists();
    }

    public function managePayments(User $user): bool
    {
        return $user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_SECRETARY]);
    }

    public function viewEnrollment(User $user, Enrollment $enrollment): bool
    {
        if ($user->hasAnyRole([User::ROLE_ADMIN, User::ROLE_SECRETARY])) {
            return true;
        }

        if ($user->hasAnyRole([User::ROLE_STUDENT, User::ROLE_PARENT])) {
            return $user->accessibleStudents()->contains('id', $enrollment->student_id);
        }

        if ($user->role === User::ROLE_TEACHER && $user->teacher) {
            return TeachingAssignment::query()
                ->where('teacher_id', $user->teacher->id)
                ->where('class_id', $enrollment->class_id)
                ->where('school_year_id', $enrollment->school_year_id)
                ->exists();
        }

        return false;
    }

    public function manageTimetable(User $user): bool
    {
        return $user->isAdmin();
    }
}
