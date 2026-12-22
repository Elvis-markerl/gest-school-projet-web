<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\BulletinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeachingAssignmentController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Emploi du temps (consultation par tous, gestion par l'administrateur)
    Route::get('timetable', [TimetableController::class, 'index'])->name('timetable.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('timetable', [TimetableController::class, 'store'])->name('timetable.store');
        Route::delete('timetable/{slot}', [TimetableController::class, 'destroy'])->name('timetable.destroy');
    });

    // Reçus PDF (contrôle d'accès dans le contrôleur)
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

    // Bulletins
    Route::middleware('role:admin,teacher')->group(function () {
        Route::get('bulletins', [BulletinController::class, 'index'])->name('bulletins.index');
        Route::get('bulletins/class/{schoolClass}/{period}/pdf', [BulletinController::class, 'classPdf'])->name('bulletins.class-pdf');
    });
    Route::get('bulletins/{enrollment}/{period}/pdf', [BulletinController::class, 'pdf'])->name('bulletins.pdf');

    // Portail élève / parent
    Route::middleware('role:student,parent')->prefix('mon-espace')->name('portal.')->group(function () {
        Route::get('notes', [PortalController::class, 'notes'])->name('notes');
        Route::get('bulletins', [PortalController::class, 'bulletins'])->name('bulletins');
        Route::get('absences', [PortalController::class, 'absences'])->name('absences');
        Route::get('paiements', [PortalController::class, 'payments'])->name('payments');
    });

    // Administration : comptes et paramètres
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);

        Route::get('school-years', [SchoolYearController::class, 'index'])->name('school-years.index');
        Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::put('school-years/{schoolYear}', [SchoolYearController::class, 'update'])->name('school-years.update');
        Route::delete('school-years/{schoolYear}', [SchoolYearController::class, 'destroy'])->name('school-years.destroy');
        Route::post('school-years/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('school-years.activate');

        Route::post('periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::put('periods/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::post('periods/{period}/toggle-close', [PeriodController::class, 'toggleClose'])->name('periods.toggle-close');
        Route::delete('periods/{period}', [PeriodController::class, 'destroy'])->name('periods.destroy');

        Route::resource('classes', SchoolClassController::class)->except(['show'])->parameters(['classes' => 'schoolClass']);
        Route::resource('subjects', SubjectController::class)->except(['show']);
        Route::resource('teachers', TeacherController::class)->except(['show']);
        Route::resource('assignments', TeachingAssignmentController::class)->except(['show'])->parameters(['assignments' => 'assignment']);
    });

    // Élèves, inscriptions et paiements (administrateur et secrétariat/comptable)
    Route::middleware('role:admin,secretary')->group(function () {
        Route::resource('students', StudentController::class)->except(['show']);
        Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
        Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
    });
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->middleware('role:admin')->name('payments.destroy');

    // Notes (administrateur et enseignants)
    Route::middleware('role:admin,teacher')->group(function () {
        Route::get('grades', [GradeController::class, 'index'])->name('grades.index');
        Route::get('grades/{assignment}', [GradeController::class, 'edit'])->name('grades.edit');
        Route::post('grades/{assignment}/bulk', [GradeController::class, 'bulk'])->name('grades.bulk');

        // Absences
        Route::get('absences', [AbsenceController::class, 'index'])->name('absences.index');
        Route::post('absences', [AbsenceController::class, 'store'])->name('absences.store');
        Route::patch('absences/{absence}', [AbsenceController::class, 'update'])->name('absences.update');
    });
    Route::delete('absences/{absence}', [AbsenceController::class, 'destroy'])->middleware('role:admin')->name('absences.destroy');
});

require __DIR__.'/settings.php';
