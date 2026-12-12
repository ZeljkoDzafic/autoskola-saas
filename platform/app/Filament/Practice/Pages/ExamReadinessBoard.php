<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Driving\DrivingLog;
use App\Domain\Requirements\ExamRequirements;
use App\Domain\Simulator\SimulatorInsights;
use App\Domain\Training\ExamReadiness;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Spremnost polaznika za prijavu ispita: interni uslovi skole (sati, teorija, simulator, probni testovi, potpis) i indikator spremnosti
 * za teorijski ispit. Interna evidencija, ne sluzbeni propis; ne odlucuje o pravu na prijavu ispita. Instruktor vidi samo svoje polaznike (global scope).
 */
final class ExamReadinessBoard extends Page
{
    private const int LIMIT = 100;

    protected static ?string $slug = 'spremnost-za-ispit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.exam-readiness';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Exam::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('smart.board.nav');
    }

    public function getTitle(): string
    {
        return __('smart.board.nav');
    }

    public function toggleSignOff(string $enrollmentId): void
    {
        abort_unless(Gate::allows('create', Exam::class) || Gate::allows('viewAny', Exam::class), 403);
        $enrollment = Enrollment::query()->where('organization_id', app(TenantContext::class)->id())->findOrFail($enrollmentId);
        app(ExamRequirements::class)->signOff($enrollment, (string) auth()->id(), $enrollment->requirements_signed_off_at === null);
        Notification::make()->title(__('smart.board.saved'))->success()->send();
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        $requirements = app(ExamRequirements::class);
        $readiness = app(ExamReadiness::class);
        $simulator = app(SimulatorInsights::class);
        $driving = app(DrivingLog::class);

        $rows = [];
        foreach (Enrollment::query()->where('organization_id', $organizationId)->where('status', 'active')->with('student')->orderBy('enrolled_on')->limit(self::LIMIT)->get() as $enrollment) {
            $student = $enrollment->student;
            $rows[] = ['enrollment' => $enrollment, 'student' => $student, 'requirements' => $requirements->forEnrollment($enrollment), 'readiness' => $readiness->overall($student), 'sim' => $simulator->readinessSnapshot($student), 'driving' => $driving->summary($student)];
        }
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'readiness.viewed', 'resource_type' => 'report', 'context' => json_encode(['report' => 'exam_readiness_board', 'rows' => count($rows)], JSON_THROW_ON_ERROR),
        ]);

        return ['rows' => $rows];
    }
}
