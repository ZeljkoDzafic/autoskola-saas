<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Simulator\LaunchCodes;
use App\Domain\Simulator\ScenarioCatalog;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorSession;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Instruktorska konzola za kokpit stanicu: izbor polaznika i dodijeljenog scenarija, priprema starta sesije (jednokratni kod koji stanica
 * razmjenjuje preko API-ja) i pregled zadnjih sesija sa stanica. Rezultate stanica salje sama (i naknadno, iz offline reda).
 */
final class SimulatorConsole extends Page
{
    protected static ?string $slug = 'konzola-kokpita';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.simulator-console';

    public ?string $studentId = null;

    public ?string $scenarioId = null;

    public ?string $code = null;

    public ?string $launchUrl = null;

    public static function canAccess(): bool
    {
        return Gate::allows('create', SimulatorAssignment::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('simulator.console.nav');
    }

    public function getTitle(): string
    {
        return __('simulator.console.nav');
    }

    public function prepare(LaunchCodes $codes, ScenarioCatalog $catalog): void
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        $student = Student::query()->where('organization_id', $organizationId)->find($this->studentId);
        $scenario = $catalog->active()->firstWhere('id', $this->scenarioId);
        if (! $student instanceof Student || $scenario === null) {
            Notification::make()->title(__('simulator.console.pick'))->danger()->send();

            return;
        }

        $assignment = SimulatorAssignment::query()->where('organization_id', $organizationId)->where('student_id', $student->id)->where('scenario_id', $scenario->id)->where('status', 'active')->orderBy('created_at')->first()
            ?? SimulatorAssignment::create(['organization_id' => $organizationId, 'student_id' => $student->id, 'scenario_id' => $scenario->id, 'required_passes' => 1]);

        $this->code = $codes->issue('station', ['organization_id' => $organizationId, 'student_id' => $student->id, 'assignment_id' => $assignment->id]);
        $this->launchUrl = config()->string('simulator.cockpit_launch_url').'?code='.$this->code;
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId, 'action' => 'simulator.console_launch_prepared', 'resource_type' => 'student', 'resource_id' => $student->id, 'result' => 'ok',
            'context' => json_encode(['scenario' => $scenario->key], JSON_THROW_ON_ERROR),
        ]);
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();

        return [
            'students' => Student::query()->where('organization_id', $organizationId)->orderBy('last_name')->orderBy('first_name')->limit(300)->get(),
            'scenarios' => app(ScenarioCatalog::class)->active(),
            'recent' => SimulatorSession::query()->where('organization_id', $organizationId)->where('source', 'cockpit')->orderByDesc('received_at')->limit(10)->get(),
            'names' => Student::query()->where('organization_id', $organizationId)->whereIn('id', SimulatorSession::query()->where('organization_id', $organizationId)->where('source', 'cockpit')->orderByDesc('received_at')->limit(10)->pluck('student_id'))->get()->keyBy('id'),
        ];
    }
}
