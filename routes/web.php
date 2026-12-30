<?php

declare(strict_types=1);

use App\Http\Controllers\AssessmentReportPdfController;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Livewire\AssessmentCompleted;
use App\Livewire\AssessmentRaters;
use App\Livewire\AssessmentReport;
use App\Livewire\Assessments;
use App\Livewire\EditRater;
use App\Livewire\FrameworkInstructions;
use App\Livewire\Frameworks;
use App\Livewire\Home;
use App\Livewire\ManageRaterGroups;
use App\Livewire\ProfileIncomplete;
use App\Livewire\ReviewRequest;
//use App\Livewire\SelectRater;
use App\Livewire\Summary;
use App\Livewire\Variants;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');

Route::post('/admin/logout', fn(): \Illuminate\Routing\Redirector|\Illuminate\Http\RedirectResponse => redirect('/logout'))->name('filament.admin.logout');
Route::any('/admin/login', fn(): \Illuminate\Routing\Redirector|\Illuminate\Http\RedirectResponse => redirect('/login'))->name('filament.admin.login');

Route::group([
    'middleware' => [
        'auth',
        EnsureProfileIsComplete::class,
        // 'can:users:manage',
    ],
], function (): void {
    Route::get('/profile-incomplete', ProfileIncomplete::class)->name('profile-incomplete');

    Route::get('/assessments/{frameworkId?}', Frameworks::class)->name('frameworks');
    Route::get('/assessment-variants/{frameworkId?}/{assessmentId?}/{back?}', Variants::class)->name('variants');
    Route::get('/framework-instructions/{frameworkId?}/{assessmentId?}', FrameworkInstructions::class)->name('instructions');

    Route::get('/summary/{frameworkId?}/{assessmentId?}', Summary::class)->name('summary');
//    Route::get('/assessment/{assessmentId?}/{nodeId?}/{edit?}', Assessments::class)->name('questions');
    Route::get('/assessment/{assessmentId?}', Assessments::class)->name('questions');
    Route::get('/assessment-completed/{assessmentId?}', AssessmentCompleted::class)->name('assessment-completed');

    Route::get('/assessment-report/{frameworkId}/{assessmentId}', AssessmentReport::class)->name('assessment-report');
    Route::post('/assessment-report/{frameworkId}/{assessmentId}', AssessmentReportPdfController::class)
        ->name('assessment-report-pdf');

    Route::get('/assessment/{assessmentId}/raters', AssessmentRaters::class)->name('assessment-raters');
    //Route::get('/assessment/{assessmentId}/select-rater', SelectRater::class)->name('select-rater');
    Route::get('/assessment/{assessmentId}/add-rater', EditRater::class)->name('create-rater');
    Route::get('/assessment-rater/{assessmentRaterId}/edit', EditRater::class)->name('edit-rater');
    Route::get(
        '/assessment/{assessmentId}/raters/groups', ManageRaterGroups::class
    )->name('manage-rater-groups');


    /**
     * Request review
     */
    Route::get('/request/{assessmentId}', ReviewRequest::class)->name('review-request');
});

Route::group([
    'middleware' => 'signed:nodeId,action',
], function (): void {
    Route::get('/rate-assessment/{assessmentId}/{raterId}', Assessments::class)
        ->name('assessment-rater');
    Route::get('/rate-assessment-summary/{frameworkId?}/{assessmentId?}/{raterId?}', Summary::class)
        ->name('assessment-rater-summary');
    Route::get('/rate-assessment-completed/{assessmentId}/{raterId}', AssessmentCompleted::class)
        ->name('assessment-rater-completed');

});

require __DIR__.'/auth.php';
