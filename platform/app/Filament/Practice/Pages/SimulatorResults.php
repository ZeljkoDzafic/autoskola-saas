<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Driving\DrivingLog;
use App\Domain\Simulator\SimulatorInsights;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorSession;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Rezultati simulatora po polazniku: kretanje bodova kroz vrijeme, najcesci prekrsaji, preporuke, dodjele i voznja u autu.
 * Vjezba, ne garancija ispita; instruktor vidi samo svoje polaznike (global scope polaznika).
 */
final class SimulatorResults extends Page
{
    protected static ?string $slug = 'rezultati-simulatora';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.simulator-results';

    #[Url]
    public ?string $studentId = null;

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', SimulatorAssignment::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('simulator.results.nav');
    }

    public function getTitle(): string
    {
        return __('simulator.results.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        $students = Student::query()->where('organization_id', $organizationId)->orderBy('last_name')->orderBy('first_name')->limit(300)->get();
        $student = is_string($this->studentId) && $this->studentId !== '' ? $students->firstWhere('id', $this->studentId) : null;
        if ($student === null) {
            return ['students' => $students, 'student' => null];
        }

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => 'simulator.results_viewed', 'resource_type' => 'student', 'resource_id' => $student->id, 'result' => 'ok',
        ]);
        $insights = app(SimulatorInsights::class);

        return [
            'students' => $students, 'student' => $student, 'summary' => $insights->summary($student), 'recommendations' => $insights->recommendations($student),
            'assignments' => $insights->assignments($student), 'driving' => app(DrivingLog::class)->summary($student),
            'sessions' => SimulatorSession::query()->where('organization_id', $organizationId)->where('student_id', $student->id)->orderByDesc('started_at')->limit(15)->get(),
        ];
    }
}
