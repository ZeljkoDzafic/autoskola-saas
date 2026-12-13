<?php

namespace App\Providers\Filament;

use App\Filament\Practice\Pages\ApiKeys;
use App\Filament\Practice\Pages\DailyOperations;
use App\Filament\Practice\Pages\EnrollmentRegister;
use App\Filament\Practice\Pages\ExamReadinessBoard;
use App\Filament\Practice\Pages\LessonSeriesPage;
use App\Filament\Practice\Pages\LearningProgressReport;
use App\Filament\Practice\Pages\OverduePayments;
use App\Filament\Practice\Pages\PassRates;
use App\Filament\Practice\Pages\Registers;
use App\Filament\Practice\Pages\SchoolDashboard;
use App\Filament\Practice\Pages\SchoolProfile;
use App\Filament\Practice\Pages\SchoolReports;
use App\Filament\Practice\Pages\SchoolSubscription;
use App\Filament\Practice\Pages\SimulatorConsole;
use App\Filament\Practice\Pages\SimulatorResults;
use App\Filament\Practice\Pages\VehicleCosts;
use App\Filament\Practice\Pages\VehicleWeekBoard;
use App\Filament\Practice\Pages\WeeklySchedule;
use App\Filament\Practice\Resources\BookingSettings\BookingSettingResource;
use App\Filament\Practice\Resources\DrivingSessions\DrivingSessionResource;
use App\Filament\Practice\Resources\Enrollments\EnrollmentResource;
use App\Filament\Practice\Resources\ExamRequirementSettings\ExamRequirementSettingResource;
use App\Filament\Practice\Resources\Exams\ExamResource;
use App\Filament\Practice\Resources\InstructorAvailabilities\InstructorAvailabilityResource;
use App\Filament\Practice\Resources\Instructors\InstructorResource;
use App\Filament\Practice\Resources\Invoices\InvoiceResource;
use App\Filament\Practice\Resources\LearningAssignments\LearningAssignmentResource;
use App\Filament\Practice\Resources\LearningCourses\LearningCourseResource;
use App\Filament\Practice\Resources\LearningLessons\LearningLessonResource;
use App\Filament\Practice\Resources\LessonRequests\LessonRequestResource;
use App\Filament\Practice\Resources\Lessons\LessonResource;
use App\Filament\Practice\Resources\Locations\LocationResource;
use App\Filament\Practice\Resources\Payments\PaymentResource;
use App\Filament\Practice\Resources\PriceItems\PriceItemResource;
use App\Filament\Practice\Resources\QuestionBanks\QuestionBankResource;
use App\Filament\Practice\Resources\QuestionOptions\QuestionOptionResource;
use App\Filament\Practice\Resources\Questions\QuestionResource;
use App\Filament\Practice\Resources\RealExamRecords\RealExamRecordResource;
use App\Filament\Practice\Resources\RegisterEntries\RegisterEntryResource;
use App\Filament\Practice\Resources\RegisterSettings\RegisterSettingResource;
use App\Filament\Practice\Resources\SimulatorAssignments\SimulatorAssignmentResource;
use App\Filament\Practice\Resources\StudentDeadlines\StudentDeadlineResource;
use App\Filament\Practice\Resources\Students\StudentResource;
use App\Filament\Practice\Resources\TheoryAttendees\TheoryAttendeeResource;
use App\Filament\Practice\Resources\TheoryClasses\TheoryClassResource;
use App\Filament\Practice\Resources\TrainingAssignments\TrainingAssignmentResource;
use App\Filament\Practice\Resources\VehicleFuelRecords\VehicleFuelRecordResource;
use App\Filament\Practice\Resources\Vehicles\VehicleResource;
use App\Filament\Practice\Resources\VehicleServiceRecords\VehicleServiceRecordResource;
use App\Filament\Shared\Pages\Profile;
use App\Http\Middleware\RequireOwnerTotp;
use App\Support\Authorization\StaffMfa;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PracticePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return AutoskolaBrand::apply($panel, 'practice-workspace', 'css/practice.css')
            ->brandName('Vozačka · Practice OS')
            ->id('practice')
            ->path('practice')
            ->login()
            // Dvostepena prijava osoblja (kod na e-mail); obavezna kad je STAFF_MFA_REQUIRED ukljucen.
            ->multiFactorAuthentication(
                [
                    EmailAuthentication::make()->codeExpiryMinutes(10),
                    // TOTP (B3): QR kod, recovery kodovi, ugradjeno ogranicenje pokusaja.
                    AppAuthentication::make()->recoverable()->brandName(config()->string('app.name')),
                ],
                isRequired: fn (): bool => StaffMfa::required(),
            )
            ->profile(Profile::class, isSimple: false)
            ->pages([Dashboard::class, DailyOperations::class, WeeklySchedule::class, VehicleWeekBoard::class, ApiKeys::class, SchoolProfile::class, SchoolSubscription::class, SchoolReports::class, EnrollmentRegister::class, Registers::class, PassRates::class, VehicleCosts::class, SchoolDashboard::class, OverduePayments::class, ExamReadinessBoard::class, SimulatorResults::class, SimulatorConsole::class, LessonSeriesPage::class])
            ->pages([Dashboard::class, DailyOperations::class, WeeklySchedule::class, VehicleWeekBoard::class, ApiKeys::class, SchoolProfile::class, SchoolSubscription::class, SchoolReports::class, EnrollmentRegister::class, Registers::class, PassRates::class, VehicleCosts::class, SchoolDashboard::class, OverduePayments::class, ExamReadinessBoard::class, SimulatorResults::class, SimulatorConsole::class, LearningProgressReport::class])
            ->middleware([
                'web',
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class, 'tenant:staff', RequireOwnerTotp::class], isPersistent: true)
            ->resources([
                LocationResource::class,
                InstructorResource::class,
                VehicleResource::class,
                VehicleServiceRecordResource::class,
                VehicleFuelRecordResource::class,
                StudentResource::class,
                StudentDeadlineResource::class,
                ExamRequirementSettingResource::class,
                SimulatorAssignmentResource::class,
                DrivingSessionResource::class,
                RealExamRecordResource::class,
                EnrollmentResource::class,
                LessonResource::class,
                LessonRequestResource::class,
                BookingSettingResource::class,
                RegisterEntryResource::class,
                RegisterSettingResource::class,
                InstructorAvailabilityResource::class,
                TheoryClassResource::class,
                TrainingAssignmentResource::class,
                TheoryAttendeeResource::class,
                ExamResource::class,
                QuestionOptionResource::class,
                QuestionResource::class,
                QuestionBankResource::class,
                InvoiceResource::class,
                PaymentResource::class,
                PriceItemResource::class,
                LearningCourseResource::class,
                LearningLessonResource::class,
                LearningAssignmentResource::class,
            ]);
    }
}
