<?php

namespace App\Providers;

use App\Domain\Billing\Fiscalization\FiscalizationRouter;
use App\Domain\Billing\Fiscalization\Ofs\InvoiceFiscalObserver;
use App\Domain\Billing\FiscalizationAdapter;
use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Learning\LessonRevisions;
use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Payments\FakeRefundGateway;
use App\Domain\Payments\Gateway\Drivers\DisabledGateway;
use App\Domain\Payments\Gateway\Drivers\ManualGateway;
use App\Domain\Payments\Gateway\Drivers\MonriGateway as MonriDriver;
use App\Domain\Payments\Gateway\Drivers\StripeGateway;
use App\Domain\Payments\Gateway\PaymentGateway as SubscriptionGateway;
use App\Domain\Payments\Gateway\PaymentGatewayManager;
use App\Domain\Payments\MonriGateway;
use App\Domain\Payments\MonriRefundGateway;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\RefundGateway;
use App\Domain\Simulator\CatalogSource;
use App\Http\Middleware\ScopePracticeUpdates;
use App\Models\AccessAuditLog;
use App\Models\BookingSetting;
use App\Models\DrivingSession;
use App\Models\Enrollment;
use App\Models\EnrollmentRegisterEntry;
use App\Models\Exam;
use App\Models\ExamRequirementSetting;
use App\Models\Instructor;
use App\Models\InstructorAvailability;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\LessonWaitlistEntry;
use App\Models\Location;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\Payment;
use App\Models\PaymentIntent;
use App\Models\PersonalAccessToken;
use App\Models\PriceItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\QuestionOption;
use App\Models\RealExamRecord;
use App\Models\RegisterSetting;
use App\Models\SchoolReview;
use App\Models\Simulator;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorBooking;
use App\Models\Student;
use App\Models\StudentDeadline;
use App\Models\StudentProgress;
use App\Models\TestAnswer;
use App\Models\TestAttempt;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use App\Models\TrainingAssignment;
use App\Models\TrainingSubmission;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleFuelRecord;
use App\Models\VehicleServiceRecord;
use App\Policies\AccessAuditLogPolicy;
use App\Policies\BookingSettingPolicy;
use App\Policies\DrivingSessionPolicy;
use App\Policies\EnrollmentPolicy;
use App\Policies\EnrollmentRegisterEntryPolicy;
use App\Policies\ExamPolicy;
use App\Policies\ExamRequirementSettingPolicy;
use App\Policies\InstructorAvailabilityPolicy;
use App\Policies\InstructorPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LearningAssignmentPolicy;
use App\Policies\LearningCoursePolicy;
use App\Policies\LearningLessonPolicy;
use App\Policies\LessonPolicy;
use App\Policies\LessonRequestPolicy;
use App\Policies\LocationPolicy;
use App\Policies\OrganizationMembershipPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PriceItemPolicy;
use App\Policies\QuestionBankPolicy;
use App\Policies\QuestionPolicy;
use App\Policies\RealExamRecordPolicy;
use App\Policies\RegisterSettingPolicy;
use App\Policies\SchoolReviewPolicy;
use App\Policies\SimulatorAssignmentPolicy;
use App\Policies\SimulatorBookingPolicy;
use App\Policies\SimulatorPolicy;
use App\Policies\StudentDeadlinePolicy;
use App\Policies\StudentPolicy;
use App\Policies\StudentProgressPolicy;
use App\Policies\TestAnswerPolicy;
use App\Policies\TestAttemptPolicy;
use App\Policies\TheoryClassAttendeePolicy;
use App\Policies\TheoryClassPolicy;
use App\Policies\TrainingAssignmentPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehicleFuelRecordPolicy;
use App\Policies\VehiclePolicy;
use App\Policies\VehicleServiceRecordPolicy;
use App\Support\Audit\AuditLogger;
use App\Support\Audit\ChangeAuditObserver;
use App\Support\Audit\ReadAuditAggregator;
use App\Support\Localization\SerbianLatinTranslationLoader;
use App\Support\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    private const array AUDITED_WRITE_MODELS = [
        LearningCourse::class,
        LearningLesson::class,
        LearningAssignment::class,
        Location::class,
        Instructor::class,
        Vehicle::class,
        Student::class,
        Enrollment::class,
        Lesson::class,
        LessonRequest::class,
        Exam::class,
        Invoice::class,
        InvoiceInstallment::class,
        Payment::class,
        PriceItem::class,
        Organization::class,
        Simulator::class,
        SimulatorBooking::class,
        TheoryClass::class,
        TheoryClassAttendee::class,
        TrainingAssignment::class,
        TrainingSubmission::class,
        QuestionBank::class,
        Question::class,
        QuestionOption::class,
        TestAttempt::class,
        TestAnswer::class,
        StudentProgress::class,
        BookingSetting::class,
        InstructorAvailability::class,
        LessonWaitlistEntry::class,
        EnrollmentRegisterEntry::class,
        RegisterSetting::class,
        VehicleServiceRecord::class,
        VehicleFuelRecord::class,
        PaymentIntent::class,
        StudentDeadline::class,
        ExamRequirementSetting::class,
        SimulatorAssignment::class,
        DrivingSession::class,
        RealExamRecord::class,
    ];

    private static function isCancelled(mixed $status): bool
    {
        return ($status instanceof \BackedEnum ? $status->value : $status) === 'cancelled';
    }

    public function register(): void
    {
        $this->app->extend('translation.loader', static fn (Loader $loader): Loader => new SerbianLatinTranslationLoader($loader));
        $this->app->singleton(TenantContext::class, static fn (): TenantContext => new TenantContext);
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(CatalogSource::class);
        // Online placanje racuna polaznika: Monri je dostupan samo kad je PAYMENTS_DRIVER=monri (izbor provajdera je konfiguracija).
        $this->app->bind(PaymentGateway::class, static function (): PaymentGateway {
            /** @var array<string, mixed> $config */
            $config = (array) config('payments.monri', []);
            if (config('payments.driver') !== 'monri') {
                $config['enabled'] = false;
            }

            return new MonriGateway($config);
        });

        // Naplata pretplate skole: driver iz config/payments.php (manual|monri|stripe, zadano manual); nepoznat driver = DisabledGateway.
        $this->app->tag([ManualGateway::class, MonriDriver::class, StripeGateway::class], 'payment.gateways');
        $this->app->singleton(PaymentGatewayManager::class, static function (Application $app): PaymentGatewayManager {
            /** @var iterable<SubscriptionGateway> $gateways */
            $gateways = $app->tagged('payment.gateways');

            return new PaymentGatewayManager($gateways);
        });
        $this->app->bind(SubscriptionGateway::class, fn (Application $app): SubscriptionGateway => $app->make(PaymentGatewayManager::class)->lookup($app->make(PaymentGatewayManager::class)->configuredDriver()) ?? new DisabledGateway);
        $this->app->bind(RefundGateway::class, fn (): RefundGateway => config('payments.refund_driver') === 'fake' && ! $this->app->isProduction()
            ? new FakeRefundGateway
            : new MonriRefundGateway(config('payments.driver') === 'monri' ? config()->array('payments.monri', []) : ['enabled' => false] + config()->array('payments.monri', [])));
        $this->app->singleton(ChannelRegistry::class);
        $this->app->singleton(ReadAuditAggregator::class);

        // Fiskalizacija je fail-closed: FiscalizationRouter baca izuzetak za svaku jurisdikciju koja
        // nije izricito ukljucena i ovjerena (config/fiscalization.php, sve enabled=false). Nema
        // tihog no-op fallbacka ni lokalno; NullFiscalizationAdapter se u testovima bindva eksplicitno.
        $this->app->bind(FiscalizationAdapter::class, FiscalizationRouter::class);
    }

    public function boot(): void
    {
        config(['database.connections.pgsql.timezone' => config('app.timezone')]);
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Fiskalizacija (OFS, Republika Srpska) se vezuje na svaki prelaz fakture u `paid`; bez aktivnih postavki skole nista se ne mijenja.
        Invoice::observe(InvoiceFiscalObserver::class);

        Model::shouldBeStrict($this->app->isLocal());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        RateLimiter::for('contact', static fn (Request $request) => [Limit::perMinute(2)->by($request->ip() ?? 'unknown'), Limit::perHour(8)->by($request->ip() ?? 'unknown')]);
        RateLimiter::for('public', static fn (Request $request) => Limit::perMinute(60)->by($request->ip() ?? 'unknown'));
        RateLimiter::for('student-login', static function (Request $request): Limit {
            $email = $request->input('email');

            return Limit::perMinute(5)->by(sprintf(
                '%s|%s',
                is_string($email) ? mb_strtolower($email) : 'no-email',
                $request->ip() ?? 'unknown',
            ));
        });

        foreach (self::AUDITED_WRITE_MODELS as $model) {
            $model::observe(ChangeAuditObserver::class);
        }

        // T-26: ogranicenja plana pri dodavanju (fail-closed; vidi EntitlementService).
        Instructor::creating(fn (Instructor $m) => ($m->status ?? 'active') === 'active' ? app(EntitlementService::class)->assertCanAdd($m->organization_id, 'instructors') : null);
        Vehicle::creating(fn (Vehicle $m) => ($m->status ?? 'active') === 'active' ? app(EntitlementService::class)->assertCanAdd($m->organization_id, 'vehicles') : null);
        Enrollment::creating(function (Enrollment $m): void {
            $plans = app(EntitlementService::class);
            if (($m->status ?? 'active') === 'active' && ! $plans->studentAlreadyCounted($m->organization_id, $m->student_id)) {
                $plans->assertCanAdd($m->organization_id, 'students');
            }
        });
        Lesson::creating(fn (Lesson $m) => ! self::isCancelled($m->getAttribute('lesson_status')) ? app(EntitlementService::class)->assertCanAdd($m->organization_id, 'lessons_per_month', $m->starts_at) : null);

        Gate::define('viewHorizon', fn (?User $user = null): bool => $user?->is_platform_admin === true);

        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(SchoolReview::class, SchoolReviewPolicy::class);
        Gate::policy(Location::class, LocationPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Instructor::class, InstructorPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Enrollment::class, EnrollmentPolicy::class);
        Gate::policy(Lesson::class, LessonPolicy::class);
        Gate::policy(LessonRequest::class, LessonRequestPolicy::class);
        Gate::policy(Exam::class, ExamPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(PriceItem::class, PriceItemPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(OrganizationMembership::class, OrganizationMembershipPolicy::class);
        Gate::policy(AccessAuditLog::class, AccessAuditLogPolicy::class);
        Gate::policy(Simulator::class, SimulatorPolicy::class);
        Gate::policy(SimulatorBooking::class, SimulatorBookingPolicy::class);
        Gate::policy(TheoryClass::class, TheoryClassPolicy::class);
        Gate::policy(TrainingAssignment::class, TrainingAssignmentPolicy::class);
        Gate::policy(TheoryClassAttendee::class, TheoryClassAttendeePolicy::class);
        Gate::policy(QuestionBank::class, QuestionBankPolicy::class);
        Gate::policy(Question::class, QuestionPolicy::class);
        Gate::policy(QuestionOption::class, QuestionPolicy::class);
        Gate::policy(TestAttempt::class, TestAttemptPolicy::class);
        Gate::policy(TestAnswer::class, TestAnswerPolicy::class);
        Gate::policy(StudentProgress::class, StudentProgressPolicy::class);
        Gate::policy(BookingSetting::class, BookingSettingPolicy::class);
        Gate::policy(InstructorAvailability::class, InstructorAvailabilityPolicy::class);
        Gate::policy(EnrollmentRegisterEntry::class, EnrollmentRegisterEntryPolicy::class);
        Gate::policy(RegisterSetting::class, RegisterSettingPolicy::class);
        Gate::policy(VehicleServiceRecord::class, VehicleServiceRecordPolicy::class);
        Gate::policy(VehicleFuelRecord::class, VehicleFuelRecordPolicy::class);
        Gate::policy(StudentDeadline::class, StudentDeadlinePolicy::class);
        Gate::policy(ExamRequirementSetting::class, ExamRequirementSettingPolicy::class);
        Gate::policy(LearningCourse::class, LearningCoursePolicy::class);
        Gate::policy(LearningLesson::class, LearningLessonPolicy::class);
        Gate::policy(LearningAssignment::class, LearningAssignmentPolicy::class);
        LessonRevisions::register();
        Gate::policy(SimulatorAssignment::class, SimulatorAssignmentPolicy::class);
        Gate::policy(DrivingSession::class, DrivingSessionPolicy::class);
        Gate::policy(RealExamRecord::class, RealExamRecordPolicy::class);

        Livewire::setUpdateRoute(
            fn (array $handle) => Route::post('/livewire/update', $handle)
                ->middleware(['web', ScopePracticeUpdates::class]),
        );
    }
}
