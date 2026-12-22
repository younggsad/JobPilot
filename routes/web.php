<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'welcome')->name('home');

Route::livewire('careers', 'pages::careers.index')->name('careers.index');

Route::livewire(
    'careers/{job}',
    'pages::careers.show'
)->name('careers.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('resumes/{user}', function (User $user) {
        $viewer = auth()->user();
        $ownsResume = $viewer->id === $user->id && $viewer->isEmployee();
        $hasApplication = $viewer->isEmployer() && $user->jobApplications()
            ->visible()
            ->whereHas('job.company', fn ($query) => $query->where('user_id', $viewer->id))
            ->exists();

        abort_unless(($ownsResume || $hasApplication) && $user->resume_path, 404);
        abort_unless(Storage::disk('local')->exists($user->resume_path), 404);

        return Storage::disk('local')->download($user->resume_path, 'resume.pdf');
    })->name('resumes.download');
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('support', 'pages::support.index')->name('support.index');
    Route::livewire('support/{ticket}', 'pages::support.show')->name('support.show');

    Route::livewire(
        'employer-applications',
        'pages::employer-applications.index'
    )->name('employer-applications.index');

    Route::livewire(
        'employer-applications/{application}',
        'pages::employer-applications.show'
    )->name('employer-applications.show');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin')
        ->group(function () {
            Route::livewire(
                'employer-applications',
                'pages::admin.employer-applications.index'
            )->name('employer-applications.index');

            Route::livewire(
                'employer-applications/{application}',
                'pages::admin.employer-applications.show'
            )->name('employer-applications.show');

            Route::livewire('users', 'pages::admin.users.index')->name('users.index');
            Route::livewire('users/{user}', 'pages::admin.users.show')->name('users.show');
            Route::livewire('companies', 'pages::admin.companies.index')->name('companies.index');
            Route::livewire('companies/{company}', 'pages::admin.companies.show')->name('companies.show');
            Route::livewire('job-reports', 'pages::admin.job-reports.index')->name('job-reports.index');
            Route::livewire('job-reports/{report}', 'pages::admin.job-reports.show')->name('job-reports.show');
            Route::livewire('support', 'pages::admin.support.index')->name('support.index');
            Route::livewire('support/{ticket}', 'pages::admin.support.show')->name('support.show');
        });

    Route::middleware('role:employer')->group(function () {
        Route::livewire('companies', 'pages::companies.index')->name('companies.index');
        Route::livewire('companies/create', 'pages::companies.create')->name('companies.create');
        Route::livewire('companies/{company}', 'pages::companies.show')->name('companies.show');
        Route::livewire('companies/{company}/edit', 'pages::companies.edit')->name('companies.edit');

        Route::livewire('jobs', 'pages::jobs.index')->name('jobs.index');
        Route::livewire('jobs/create', 'pages::jobs.create')->name('jobs.create');
        Route::livewire('jobs/{job}', 'pages::jobs.show')->name('jobs.show');
        Route::livewire('jobs/{job}/edit', 'pages::jobs.edit')->name('jobs.edit');

        Route::livewire(
            'incoming-applications',
            'pages::incoming-applications.index'
        )->name('incoming-applications.index');
        Route::livewire(
            'incoming-applications/{application}',
            'pages::incoming-applications.show'
        )->name('incoming-applications.show');
    });

    Route::middleware('role:employee')->group(function () {
        Route::livewire('candidate-profile', 'pages::candidate-profile')->name('candidate-profile.edit');
        Route::livewire('saved-jobs', 'pages::saved-jobs.index')->name('saved-jobs.index');
        Route::livewire('applications', 'pages::applications.index')->name('applications.index');
        Route::livewire('applications/{application}', 'pages::applications.show')->name('applications.show');
    });
});

require __DIR__.'/settings.php';
