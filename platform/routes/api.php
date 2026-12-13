<?php

use App\Domain\Integration\ApiKeyService;
use App\Http\Controllers\Api\IntegrationController;
use App\Http\Controllers\Api\SimulatorApiController;
use App\Http\Controllers\Api\SimulatorStationController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Public\ExamController;
use App\Http\Controllers\Public\LearningController;
use App\Http\Controllers\Public\ProgressController;
use App\Http\Controllers\Public\QuestionBankController;
use App\Http\Controllers\Public\SchoolController;
use App\Http\Controllers\Public\SimulatorController;
use App\Http\Controllers\Public\StudentAuthController;
use App\Http\Controllers\Public\StudentController;
use App\Http\Controllers\Public\StudentInsightsController;
use App\Http\Controllers\Public\TestAttemptController;
use App\Http\Controllers\Public\TheoryClassController;
use App\Http\Controllers\Public\VerifySimulatorLicense;
use App\Http\Controllers\Student\Announcements;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Javni API endpointi (bez /api prefiksa, u skladu sa openapi ugovorom)
|--------------------------------------------------------------------------
*/

// Javni spisak autoskola (direktorijum).
Route::get('/public/schools', SchoolController::class)
    ->name('public.schools')
    ->middleware('throttle:public');

// Studenti: registracija i prijava (bez auth-a).
Route::post('/public/student/register', [StudentAuthController::class, 'register'])
    ->name('public.student.register')
    ->middleware('throttle:public');
Route::post('/public/student/login', [StudentAuthController::class, 'login'])
    ->name('public.student.login')
    ->middleware('throttle:student-login');

// Autentikovani studenti endpoints (Sanctum token ili sesija).
Route::middleware(['auth:sanctum', 'ability:student', 'tenant:student'])->group(function () {
    // Moj profil i lekcije.
    Route::get('/public/student/me', [StudentController::class, 'me'])->name('public.student.me');
    Route::get('/public/student/lessons', [StudentController::class, 'lessons'])->name('public.student.lessons');

    // Moji ispiti.
    Route::get('/public/student/exams', [ExamController::class, 'index'])->name('public.student.exams');
    Route::get('/public/student/exams/{exam}', [ExamController::class, 'show'])->name('public.student.exam.show');
    Route::post('/public/student/exams/{exam}/result', [ExamController::class, 'recordResult'])->name('public.student.exam.result');

    // Teorijska nastava.
    Route::get('/public/student/theory-classes', [TheoryClassController::class, 'index'])->name('public.student.theory.classes');
    Route::post('/public/student/theory-classes/{theoryClass}/attend', [TheoryClassController::class, 'attend'])->name('public.student.theory.attend');

    // Simulator vožnje.
    Route::get('/public/student/simulators', [SimulatorController::class, 'index'])->name('public.student.simulators');
    Route::post('/public/student/simulator-bookings', [SimulatorController::class, 'book'])->name('public.student.simulator.book');

    // Banke pitanja i testovi.
    Route::get('/public/student/question-banks', [QuestionBankController::class, 'index'])->name('public.student.question.banks');
    Route::post('/public/student/test-attempts', [TestAttemptController::class, 'start'])->name('public.student.test.attempts.start');
    Route::post('/public/student/test-attempts/{testAttempt}/answers', [TestAttemptController::class, 'answers'])->whereUuid('testAttempt')->name('public.student.test.attempts.answers');

    // Progres.
    Route::get('/public/student/progress', [ProgressController::class, 'show'])->name('public.student.progress');

    // Pametne dorade: rokovi, indikator spremnosti za teorijski ispit, stanje ponavljanja gresaka (ugovor: contracts/integration-openapi.yaml).
    Route::get('/public/student/deadlines', [StudentInsightsController::class, 'deadlines'])->name('public.student.deadlines');
    Route::get('/public/student/exam-readiness', [StudentInsightsController::class, 'readiness'])->name('public.student.exam-readiness');
    Route::get('/public/student/review', [StudentInsightsController::class, 'review'])->name('public.student.review');
    Route::get('/public/student/skills', [StudentInsightsController::class, 'skills'])->name('public.student.skills');
    Route::get('/public/student/leaderboard', [StudentInsightsController::class, 'leaderboard'])->name('public.student.leaderboard');

    // Ucenje (teorija): kursevi, teme, napredak i kviz teme (ugovor: contracts/integration-openapi.yaml, tag learning).
    Route::get('/public/student/learning/courses', [LearningController::class, 'courses'])->name('public.student.learning.courses');
    Route::get('/public/student/learning/courses/{course}', [LearningController::class, 'course'])->whereUuid('course')->name('public.student.learning.course');
    Route::get('/public/student/learning/lessons/{lesson}', [LearningController::class, 'lesson'])->whereUuid('lesson')->name('public.student.learning.lesson');
    Route::get('/public/student/learning/progress', [LearningController::class, 'progress'])->name('public.student.learning.progress');
    Route::post('/public/student/learning/lessons/{lesson}/progress', [LearningController::class, 'record'])->whereUuid('lesson')->middleware('throttle:60,1')->name('public.student.learning.record');
    Route::post('/public/student/learning/lessons/{lesson}/quiz', [LearningController::class, 'quiz'])->whereUuid('lesson')->middleware('throttle:30,1')->name('public.student.learning.quiz');
});

// Integracioni API skole (B4): autentikacija API kljucem skole, ne Sanctum tokenom ni sesijom. Ugovor: contracts/integration-openapi.yaml.
Route::middleware('throttle:public')->prefix('integration')->name('integration.')->group(function (): void {
    Route::get('/lessons', [IntegrationController::class, 'lessons'])->middleware('api.key:'.ApiKeyService::SCOPE_LESSONS)->name('lessons');
    Route::get('/vehicles', [IntegrationController::class, 'vehicles'])->middleware('api.key:'.ApiKeyService::SCOPE_VEHICLES)->name('vehicles');
});

// Health check.
Route::get('/up', [HealthController::class, 'check'])->name('up');

// Simulator vožnje (ugovor vozacka-api.v1): web klijent (kratkotrajan token, samo ability `simulator`) i kokpit stanica (API kljuc skole, dozvola simulator:station).
Route::prefix('simulator/v1')->name('simulator.')->group(function (): void {
    Route::post('/token/exchange', [SimulatorApiController::class, 'exchange'])->middleware('throttle:20,1')->name('token.exchange');
    Route::middleware(['auth:sanctum', 'ability:simulator', 'tenant:student', 'throttle:120,1'])->group(function (): void {
        Route::get('/assignments', [SimulatorApiController::class, 'assignments'])->name('assignments');
        Route::post('/sessions', [SimulatorApiController::class, 'storeSession'])->name('sessions.store');
        Route::get('/appointments/{id}', [SimulatorApiController::class, 'appointment'])->whereUuid('id')->name('appointments.show');
    });
    Route::middleware('api.key:'.ApiKeyService::SCOPE_SIMULATOR_STATION)->prefix('station')->name('station.')->group(function (): void {
        Route::get('/students', [SimulatorStationController::class, 'students'])->name('students');
        Route::get('/students/{student}/assignments', [SimulatorStationController::class, 'assignments'])->whereUuid('student')->name('assignments');
        Route::post('/launch', [SimulatorStationController::class, 'launch'])->name('launch');
        Route::get('/appointments', [SimulatorStationController::class, 'appointments'])->name('appointments');
        Route::post('/sessions', [SimulatorStationController::class, 'storeSessions'])->name('sessions.store');
    });
});

Route::post('/simulator/v1/license/verify', VerifySimulatorLicense::class)->middleware('throttle:30,1')->name('simulator.license.verify');
Route::get('/public/student/announcements', [Announcements::class, 'index'])
    ->middleware(['auth:sanctum', 'ability:student', 'tenant:student'])->name('public.student.announcements');
