<?php

use App\Domain\Directory\SchoolDirectory;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Instructor\MyDay;
use App\Http\Controllers\Payments\MonriCallback;
use App\Http\Controllers\Platform\ManageOperations;
use App\Http\Controllers\Platform\OnboardSchool;
use App\Http\Controllers\Practice\DownloadRegister;
use App\Http\Controllers\Practice\ExportEnrollments;
use App\Http\Controllers\Practice\ExportFinance;
use App\Http\Controllers\Practice\ExportPassRate;
use App\Http\Controllers\Practice\ExportVehicleCosts;
use App\Http\Controllers\Practice\PrintEnrollment;
use App\Http\Controllers\Practice\SelectSchool;
use App\Http\Controllers\Public\AccountRequestController;
use App\Http\Controllers\Public\ApiDocsController;
use App\Http\Controllers\Public\GuardianView;
use App\Http\Controllers\Public\SchoolController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Student\Announcements;
use App\Http\Controllers\Student\Assignments;
use App\Http\Controllers\Student\CalendarFeed;
use App\Http\Controllers\Student\Invoices;
use App\Http\Controllers\Student\PracticeTests;
use App\Http\Controllers\Student\Privacy;
use App\Http\Controllers\Student\RequestLessons;
use App\Http\Controllers\Student\SchoolReview as StudentSchoolReview;
use App\Http\Controllers\Student\SelfBooking;
use App\Http\Controllers\Webhooks\TelegramWebhook;
use App\Http\Controllers\Webhooks\ViberWebhook;
use App\Http\Middleware\SetUiLocale;
use App\Livewire\Student\StudentLogin;
use App\Livewire\Student\StudentPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', function (SchoolDirectory $directory) {
    $all = $directory->search();

    return view('welcome', [
        'topSchools' => $all->take(3), 'cities' => $directory->cities(),
        'categories' => $all->flatMap(fn (object $s): array => $s->categories)->unique()->sort()->values()->all(),
    ]);
})->name('home');

Route::post('/jezik', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'string', Rule::in(SetUiLocale::SUPPORTED)],
    ]);

    $request->session()->put('ui_locale', $validated['locale']);

    // Cookie pamti izbor i nakon isteka sesije (godinu dana); middleware ga validira pri svakom zahtjevu.
    return to_route('home', status: 303)->withCookie(cookie('ui_locale', $validated['locale'], 60 * 24 * 365));
})->name('locale.update');

// Studentski portal (prijava i pregled sopstvenih ispira/lekcija).
Route::get('/student/prijava', StudentLogin::class)
    ->middleware('guest')
    ->name('student.login-page');

Route::get('/student', StudentPortal::class)
    ->middleware(['auth', 'tenant:student'])
    ->name('student.portal');

Route::middleware(['auth', 'tenant:student'])->prefix('student/testovi')->name('student.tests.')->group(function (): void {
    Route::get('/', [PracticeTests::class, 'index'])->name('index');
    Route::post('/', [PracticeTests::class, 'start'])->name('start');
    Route::get('/{attempt}', [PracticeTests::class, 'show'])->whereUuid('attempt')->name('show');
    Route::post('/{attempt}', [PracticeTests::class, 'submit'])->whereUuid('attempt')->name('submit');
});

Route::middleware(['auth', 'tenant:student'])->prefix('student/termini')->name('student.lesson-requests.')->group(function (): void {
    Route::get('/', [RequestLessons::class, 'index'])->name('index');
    Route::post('/', [RequestLessons::class, 'store'])->middleware('throttle:10,1')->name('store');
});

Route::middleware(['auth', 'tenant:student'])->prefix('student/zakazivanje')->name('student.booking.')->group(function (): void {
    Route::get('/', [SelfBooking::class, 'index'])->name('index');
    Route::post('/', [SelfBooking::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::post('/lista-cekanja', [SelfBooking::class, 'waitlist'])->middleware('throttle:10,1')->name('waitlist');
    Route::post('/kanali', [SelfBooking::class, 'channels'])->middleware('throttle:10,1')->name('channels');
    Route::post('/kanali/poveznica', [SelfBooking::class, 'link'])->middleware('throttle:10,1')->name('channels.link');
    Route::post('/{lesson}/otkazi', [SelfBooking::class, 'cancel'])->whereUuid('lesson')->middleware('throttle:20,1')->name('cancel');
});

Route::middleware(['auth', 'tenant:student'])->prefix('student/racuni')->name('student.invoices.')->group(function (): void {
    Route::get('/', [Invoices::class, 'index'])->name('index');
    Route::get('/povratak/{result}', [Invoices::class, 'returned'])->whereIn('result', ['uspjeh', 'otkazano'])->name('return');
    Route::post('/{invoice}/plati', [Invoices::class, 'pay'])->whereUuid('invoice')->middleware('throttle:10,1')->name('pay');
});

Route::middleware(['auth', 'tenant:student'])->prefix('student/privatnost')->name('student.privacy.')->group(function (): void {
    Route::get('/', [Privacy::class, 'index'])->name('index');
    Route::post('/izvoz', [Privacy::class, 'export'])->middleware('throttle:5,1')->name('export');
    Route::post('/brisanje', [Privacy::class, 'erase'])->middleware('throttle:5,1')->name('erase');
    Route::post('/brisanje/opozovi', [Privacy::class, 'cancel'])->middleware('throttle:10,1')->name('cancel');
    Route::post('/pristanak', [Privacy::class, 'consent'])->middleware('throttle:20,1')->name('consent');
});

// Javni zahtjevi za brisanje/izvoz naloga (B1): isti odgovor za svaku adresu; veza je potpisana i jednokratna; radnju izvrsava tek POST.
Route::prefix('zahtjev-za-podatke')->name('privacy.')->group(function (): void {
    Route::get('/{kind}', [AccountRequestController::class, 'form'])->whereIn('kind', ['brisanje', 'izvoz'])->name('request');
    Route::post('/{kind}', [AccountRequestController::class, 'submit'])->whereIn('kind', ['brisanje', 'izvoz'])->middleware('throttle:5,1')->name('request.submit');
    Route::get('/potvrda/{accountRequest}/{secret}', [AccountRequestController::class, 'confirmPage'])->whereUuid('accountRequest')->middleware(['signed', 'throttle:20,1'])->name('confirm');
    Route::post('/potvrda/{accountRequest}/{secret}', [AccountRequestController::class, 'confirm'])->whereUuid('accountRequest')->middleware(['signed', 'throttle:10,1'])->name('confirm.execute');
});

Route::post('/student/ocjena', [StudentSchoolReview::class, 'store'])
    ->middleware(['auth', 'tenant:student', 'throttle:10,1'])->name('student.review.store');

Route::post('/student/kalendar', [CalendarFeed::class, 'issue'])
    ->middleware(['auth', 'tenant:student', 'throttle:10,1'])->name('student.calendar.issue');
Route::get('/kalendar/{token}.ics', [CalendarFeed::class, 'show'])
    ->where('token', '[A-Za-z0-9.\-]+')->middleware('throttle:30,1')->name('student.calendar.feed');

Route::middleware(['auth', 'tenant:staff'])->prefix('instruktor')->name('instructor.')->group(function (): void {
    Route::get('/', [MyDay::class, 'index'])->name('day');
    Route::post('/termin/{lesson}', [MyDay::class, 'recordLesson'])->whereUuid('lesson')->middleware('throttle:60,1')->name('lesson.record');
    Route::post('/predavanje/{class}', [MyDay::class, 'recordTheory'])->whereUuid('class')->middleware('throttle:60,1')->name('theory.record');
});

Route::post('/placanje/monri/{organization}/callback', MonriCallback::class)->whereUuid('organization')->middleware('throttle:120,1')->name('payments.monri.callback');

// Roditeljski pregled (T-22): tajna veza, read-only, bez sesije.
Route::get('/roditelj/{token}', GuardianView::class)->where('token', '[A-Za-z0-9.\-]+')->middleware('throttle:30,1')->name('guardian.view');

// Webhookovi kanala poruka (T-28): potpis/secret u kontroleru, 404 dok kanal nije ukljucen i konfigurisan.
Route::post('/webhooks/telegram', TelegramWebhook::class)->middleware('throttle:120,1')->name('webhooks.telegram');
Route::post('/webhooks/viber', ViberWebhook::class)->middleware('throttle:120,1')->name('webhooks.viber');

Route::post('/odjava', function (Request $request) {
    $locale = $request->session()->get('ui_locale');

    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    if ($locale !== null) {
        $request->session()->put('ui_locale', $locale);
    }

    return to_route('home', status: 303);
})->middleware('auth')->name('logout');

Route::get('/practice/izvoz-upisa', ExportEnrollments::class)
    ->middleware(['auth', 'tenant:staff'])
    ->name('practice.enrollments.export');

Route::get('/practice/evidencije/{type}.{format}', DownloadRegister::class)
    ->where(['type' => 'matricna|teorija|instruktor', 'format' => 'pdf|csv'])
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.registers.download');

Route::get('/practice/izvjestaji/prolaznost.csv', ExportPassRate::class)
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.reports.pass-rate');

Route::get('/practice/izvjestaji/{kind}.csv', ExportFinance::class)->whereIn('kind', ['invoices', 'payments'])
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.reports.finance');

Route::get('/practice/izvjestaji/troskovi-vozila.csv', ExportVehicleCosts::class)
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.reports.vehicle-costs');

Route::get('/practice/karton-upisa/{enrollment}', PrintEnrollment::class)
    ->whereUuid('enrollment')->middleware(['auth', 'tenant:staff'])->name('practice.enrollments.print');

Route::middleware('auth')->prefix('platform/operacije')->name('platform.operations.')->group(function (): void {
    Route::post('/nova-skola', [OnboardSchool::class, 'issue'])->name('onboard');
    Route::post('/licence', [ManageOperations::class, 'issue'])->name('issue');
    Route::post('/licence/{organization}/{license}/rotacija', [ManageOperations::class, 'rotate'])->whereUuid(['organization', 'license'])->name('rotate');
    Route::post('/licence/{organization}/{license}/opoziv', [ManageOperations::class, 'revoke'])->whereUuid(['organization', 'license'])->name('revoke');
    Route::post('/poruke', [ManageOperations::class, 'publish'])->name('publish');
    Route::post('/poruke/{organization}/{announcement}/povuci', [ManageOperations::class, 'withdraw'])->whereUuid(['organization', 'announcement'])->name('withdraw');
});

Route::middleware(['auth', 'tenant:student'])->group(function (): void {
    Route::get('/student/obavijesti', [Announcements::class, 'index'])->name('student.announcements');
    Route::post('/student/obavijesti/{announcement}/procitano', [Announcements::class, 'read'])
        ->whereUuid('announcement')->name('student.announcements.read');
    Route::post('/student/obavijesti/postavke', [Announcements::class, 'preferences'])->name('student.announcements.preferences');
});

Route::middleware(['auth', 'tenant:student'])->prefix('student/zadaci')->name('student.assignments.')->group(function (): void {
    Route::get('/', [Assignments::class, 'index'])->name('index');
    Route::post('/{assignment}', [Assignments::class, 'submit'])->whereUuid('assignment')->name('submit');
});

Route::middleware('throttle:30,1')->prefix('skola/poziv')->name('school.invite.')->group(function (): void {
    Route::get('/{school}/{invite}', [OnboardSchool::class, 'show'])->whereUuid(['school', 'invite'])->name('show');
    Route::post('/{school}/{invite}', [OnboardSchool::class, 'accept'])->whereUuid(['school', 'invite'])->name('accept');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/practice/odabir-skole', [SelectSchool::class, 'index'])->name('practice.choose-school');
    Route::post('/practice/odabir-skole', [SelectSchool::class, 'store'])->name('practice.choose-school.store');
});

// Javni spisak autoskola.
Route::get('/skole', SchoolController::class)
    ->name('schools.directory');

Route::get('/autoskole/{city}', [SchoolController::class, 'city'])->where('city', '[a-z0-9-]+')->name('schools.city');

Route::get('/skole/{organization}/galerija/{image}', [SchoolController::class, 'image'])
    ->whereUuid(['organization', 'image'])->middleware('throttle:120,1')->name('schools.gallery.image');
Route::get('/skole/{organization}', [SchoolController::class, 'show'])
    ->whereUuid('organization')->name('schools.show');

Route::get('/api-docs', [ApiDocsController::class, 'index'])->name('public.api-docs');
Route::get('/api-docs/openapi.yaml', [ApiDocsController::class, 'contract'])->name('public.api-docs.contract');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Health.
Route::get('/up', [HealthController::class, 'check'])->name('up');
