<?php

use App\Http\Controllers\Public\ExamController;
use App\Http\Controllers\Public\SchoolController;
use App\Livewire\Student\StudentLogin;
use App\Livewire\Student\StudentPortal;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Studentski portal (prijava i pregled sopstvenih ispira/lekcija).
Route::get('/student/prijava', StudentLogin::class)
    ->middleware('guest')
    ->name('student.login-page');

Route::get('/student', StudentPortal::class)
    ->middleware('auth')
    ->name('student.portal');

// Javni spisak autoskola.
Route::get('/skole', SchoolController::class)
    ->name('public.schools');

// Health.
Route::get('/up', [\App\Http\Controllers\HealthController::class, 'check'])->name('up');
