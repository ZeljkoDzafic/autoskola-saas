<?php

use App\Domain\Directory\SchoolDirectory;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Instructor\MyDay;
use App\Http\Controllers\Payments\MonriCallback;
use App\Http\Controllers\Payments\SubscriptionWebhook;
use App\Http\Controllers\Platform\ManageDirectory;
use App\Http\Controllers\Platform\ManageOperations;
use App\Http\Controllers\Platform\OnboardSchool;
use App\Http\Controllers\Practice\DownloadRegister;
use App\Http\Controllers\Practice\ExportEnrollments;
use App\Http\Controllers\Practice\ExportFinance;
use App\Http\Controllers\Practice\ExportLearningReport;
use App\Http\Controllers\Practice\ExportPassRate;
use App\Http\Controllers\Practice\ExportQuestionBank;
use App\Http\Controllers\Practice\ExportVehicleCosts;
use App\Http\Controllers\Practice\PrintEnrollment;
use App\Http\Controllers\Practice\SelectSchool;
use App\Http\Controllers\Public\AccountRequestController;
use App\Http\Controllers\Public\ApiDocsController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\ContentReportController;
use App\Http\Controllers\Public\DemoTestController;
use App\Http\Controllers\Public\GuardianView;
use App\Http\Controllers\Public\HowItWorksController;
use App\Http\Controllers\Public\LegalPageController;
use App\Http\Controllers\Public\PricingController;
use App\Http\Controllers\Public\ProfileController;
use App\Http\Controllers\Public\SchoolController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Public\SimulatorApp;
use App\Http\Controllers\Student\Announcements;
use App\Http\Controllers\Student\Assignments;
use App\Http\Controllers\Student\CalendarFeed;
use App\Http\Controllers\Student\Invoices;
use App\Http\Controllers\Student\Learning;
use App\Http\Controllers\Student\PracticeTests;
use App\Http\Controllers\Student\Privacy;
use App\Http\Controllers\Student\Progress as StudentProgress;
use App\Http\Controllers\Student\RequestLessons;
use App\Http\Controllers\Student\SchoolReview as StudentSchoolReview;
use App\Http\Controllers\Student\SelfBooking;
use App\Http\Controllers\Student\Simulator as StudentSimulator;
use App\Http\Controllers\Webhooks\TelegramWebhook;
use App\Http\Controllers\Webhooks\ViberWebhook;
use App\Http\Middleware\SetUiLocale;
use App\Livewire\Student\StudentLogin;
use App\Livewire\Student\StudentPortal;
use App\Support\Legal\LegalPages;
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

// Javni cjenovnik: cijene iz config/pricing.php (null = "Cijena na upit"), limiti iz config/plans.php.
Route::get('/cijene', PricingController::class)->name('pricing');
// Javne pravne stranice (ujednačene rute u svih šest proizvoda; docs/LEGAL.md).
foreach (LegalPages::PATHS as $legalKey => $legalPath) {
    Route::get('/'.$legalPath, [LegalPageController::class, 'show'])->defaults('page', $legalKey)->name('legal.'.$legalKey);
}
Route::post('/'.LegalPages::PATHS['request'], [LegalPageController::class, 'submitRequest'])->middleware('throttle:5,10')->name('legal.request.submit');
// Kako radi (koraci sa ekranima, video, FAQ) i kontakt/podrska (forma samo uz CONTACT_EMAIL; honeypot +
// vremenski pecat + throttle:contact). Vidi docs/HOW-IT-WORKS.md.
Route::get('/kako-radi', HowItWorksController::class)->name('how-it-works');
Route::get('/kontakt', [ContactController::class, 'show'])->name('contact');
Route::post('/kontakt', [ContactController::class, 'send'])->middleware('throttle:contact')->name('contact.send');

Route::post('/jezik', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'string', Rule::in(SetUiLocale::SUPPORTED)],
    ]);

    $request->session()->put('ui_locale', $validated['locale']);

    // Cookie pamti izbor i nakon isteka sesije (godinu dana); middleware ga validira pri svakom zahtjevu.
    // Povratak na pravnu stranicu s koje je jezik promijenjen (samo lokalna putanja iz registra legal stranica).
    $next = $request->input('next');
    $target = is_string($next) && in_array(ltrim($next, '/'), LegalPages::PATHS, true) ? '/'.ltrim($next, '/') : null;
    $response = $target !== null ? redirect($target, 303) : to_route('home', status: 303);

    return $response->withCookie(cookie('ui_locale', $validated['locale'], 60 * 24 * 365));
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
    Route::post('/{attempt}/provjera', [PracticeTests::class, 'check'])->whereUuid('attempt')->middleware('throttle:120,1')->name('check');
});

Route::middleware(['auth', 'tenant:student'])->group(function (): void {
    Route::post('/student/testovi/podsjetnik', [StudentProgress::class, 'reviewReminder'])->middleware('throttle:20,1')->name('student.review-reminder');
    Route::get('/student/vjestine', [StudentProgress::class, 'skills'])->name('student.skills');
    Route::get('/student/rang-lista', [StudentProgress::class, 'leaderboard'])->name('student.leaderboard');
    Route::post('/student/rang-lista/ucestvuj', [StudentProgress::class, 'join'])->middleware('throttle:10,1')->name('student.leaderboard.join');
    Route::post('/student/rang-lista/izlaz', [StudentProgress::class, 'leave'])->middleware('throttle:10,1')->name('student.leaderboard.leave');
});

// Ucenje (teorija): kursevi, teme i kratki kviz; samo objavljen sadrzaj i vlastiti napredak.
Route::middleware(['auth', 'tenant:student'])->prefix('student/ucenje')->name('student.learning.')->group(function (): void {
    Route::get('/', [Learning::class, 'index'])->name('index');
    Route::get('/kurs/{course}', [Learning::class, 'course'])->whereUuid('course')->name('course');
    Route::get('/tema/{lesson}', [Learning::class, 'lesson'])->whereUuid('lesson')->name('lesson');
    Route::post('/tema/{lesson}/procitano', [Learning::class, 'read'])->whereUuid('lesson')->middleware('throttle:60,1')->name('read');
    Route::post('/tema/{lesson}/kviz', [Learning::class, 'quiz'])->whereUuid('lesson')->middleware('throttle:30,1')->name('quiz');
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

// Objavljeni build web simulatora (iframe iz portala, isti origin): zaglavlja i cache politika u kontroleru.
Route::get('/simulator-app/{path?}', SimulatorApp::class)->where('path', '.*')->name('simulator.app');

Route::middleware(['auth', 'tenant:student'])->prefix('student/simulator')->name('student.simulator.')->group(function (): void {
    Route::get('/', [StudentSimulator::class, 'index'])->name('index');
    Route::post('/pokreni', [StudentSimulator::class, 'start'])->middleware('throttle:10,1')->name('start');
    Route::post('/kod', [StudentSimulator::class, 'code'])->middleware('throttle:10,1')->name('code');
    Route::post('/voznja/{session}/potvrda', [StudentSimulator::class, 'sign'])->whereUuid('session')->middleware('throttle:20,1')->name('sign');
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

Route::post('/placanje/pretplata/{driver}/webhook', SubscriptionWebhook::class)->where('driver', '[a-z]{3,16}')->middleware('throttle:120,1')->name('payments.subscription.webhook');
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

Route::get('/practice/pitanja/izvoz/{bank}.{format}', ExportQuestionBank::class)
    ->whereUuid('bank')->whereIn('format', ['csv', 'json'])
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.question-banks.export');

Route::get('/practice/ucenje/izvjestaj.csv', ExportLearningReport::class)
    ->middleware(['auth', 'tenant:staff', 'throttle:20,1'])->name('practice.learning.report');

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

Route::middleware('auth')->prefix('platform/imenik')->name('platform.directory.')->group(function (): void {
    Route::post('/preuzimanje/{claim}/odobri', [ManageDirectory::class, 'approve'])->whereUuid('claim')->name('claim.approve');
    Route::post('/preuzimanje/{claim}/odbij', [ManageDirectory::class, 'reject'])->whereUuid('claim')->name('claim.reject');
    Route::post('/uklanjanje/{change}/gotovo', [ManageDirectory::class, 'changeDone'])->whereUuid('change')->name('change.done');
    Route::post('/profil/{profile}/vrati', [ManageDirectory::class, 'restore'])->whereUuid('profile')->name('profile.restore');
    Route::post('/prijave/{report}/gotovo', [ManageDirectory::class, 'reportDone'])->whereUuid('report')->name('report.done');
    Route::post('/uvoz', [ManageDirectory::class, 'import'])->middleware('throttle:5,1')->name('import');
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

// Javni demo test (bez prijave; rezultat iza besplatne registracije).
Route::prefix('demo-test')->name('demo.')->group(function (): void {
    Route::get('/', [DemoTestController::class, 'intro'])->name('intro');
    Route::post('/', [DemoTestController::class, 'start'])->middleware('throttle:20,1')->name('start');
    Route::get('/pitanja', [DemoTestController::class, 'questions'])->name('questions');
    Route::post('/pitanja', [DemoTestController::class, 'submit'])->middleware('throttle:30,1')->name('submit');
    Route::get('/zavrseno', [DemoTestController::class, 'finished'])->name('finished');
    Route::post('/registracija', [DemoTestController::class, 'register'])->middleware('throttle:10,1')->name('register');
    Route::post('/prijava', [DemoTestController::class, 'login'])->middleware('throttle:20,1')->name('login');
    Route::get('/rezultat', [DemoTestController::class, 'result'])->middleware('auth')->name('result');
    Route::get('/potvrda', [DemoTestController::class, 'verifyNotice'])->middleware('auth')->name('verify');
    Route::post('/potvrda', [DemoTestController::class, 'verifyResend'])->middleware(['auth', 'throttle:6,1'])->name('verify.resend');
    Route::get('/potvrda/{user}/{hash}', [DemoTestController::class, 'verifyConfirm'])->whereUuid('user')->where('hash', '[a-f0-9]{64}')
        ->middleware(['signed', 'throttle:20,1'])->name('verify.confirm');
});

// Neprezeti profili skola: javna stranica, zahtjev za preuzimanje i za uklanjanje/ispravku.
Route::prefix('profil/{profile}')->whereUuid('profile')->name('profiles.')->group(function (): void {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::get('/preuzmi', [ProfileController::class, 'claimForm'])->name('claim');
    Route::post('/preuzmi', [ProfileController::class, 'claim'])->middleware('throttle:5,1')->name('claim.submit');
    Route::get('/ukloni', [ProfileController::class, 'changeForm'])->name('change');
    Route::post('/ukloni', [ProfileController::class, 'change'])->middleware('throttle:10,1')->name('change.submit');
});

// Javna prijava sadrzaja (autorska prava, ispravka).
Route::get('/prijavi-sadrzaj', [ContentReportController::class, 'form'])->name('reports.form');
Route::post('/prijavi-sadrzaj', [ContentReportController::class, 'store'])->middleware('throttle:5,1')->name('reports.store');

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
