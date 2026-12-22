<?php

namespace App\Providers;

use App\Policies\AccessPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('edit-grades', [AccessPolicy::class, 'editGrades']);
        Gate::define('record-absence', [AccessPolicy::class, 'recordAbsence']);
        Gate::define('update-absence', [AccessPolicy::class, 'updateAbsence']);
        Gate::define('manage-payments', [AccessPolicy::class, 'managePayments']);
        Gate::define('view-enrollment', [AccessPolicy::class, 'viewEnrollment']);
        Gate::define('manage-timetable', [AccessPolicy::class, 'manageTimetable']);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
