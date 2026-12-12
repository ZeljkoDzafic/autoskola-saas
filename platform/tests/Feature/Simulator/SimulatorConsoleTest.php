<?php

declare(strict_types=1);

namespace Tests\Feature\Simulator;

use App\Domain\Simulator\ScenarioCatalog;
use App\Filament\Practice\Pages\SimulatorConsole;
use App\Models\OrganizationMembership;
use App\Models\SimulatorAssignment;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class SimulatorConsoleTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_console_prepares_a_single_use_station_code_and_reuses_the_active_assignment(): void
    {
        $this->school();
        $admin = $this->staff('admin');
        [$student] = $this->student();
        $scenarioId = (string) app(ScenarioCatalog::class)->find('001-stop-semafor')?->id;
        Filament::setCurrentPanel('practice');
        $this->actingAs($admin)->withSession(['active_organization_id' => $this->org->id]);

        $component = Livewire::test(SimulatorConsole::class)->set('studentId', $student->id)->set('scenarioId', $scenarioId)->call('prepare');
        $code = $component->get('code');
        $this->assertSame(40, strlen((string) $code));
        $this->assertStringContainsString('?code='.$code, (string) $component->get('launchUrl'));
        $this->assertSame(1, SimulatorAssignment::query()->where('student_id', $student->id)->where('status', 'active')->count());

        Livewire::test(SimulatorConsole::class)->set('studentId', $student->id)->set('scenarioId', $scenarioId)->call('prepare');
        $this->assertSame(1, SimulatorAssignment::query()->count(), 'active assignment is reused');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'simulator.console_launch_prepared']);

        // Neispravan izbor ne izdaje kod.
        $bad = Livewire::test(SimulatorConsole::class)->set('studentId', '00000000-0000-4000-8000-000000000000')->set('scenarioId', $scenarioId)->call('prepare');
        $this->assertNull($bad->get('code'));
    }

    public function test_instructor_without_lesson_permission_cannot_open_the_console(): void
    {
        $this->school();
        $user = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $this->org->id, 'user_id' => $user->id, 'role' => 'receptionist', 'permissions' => ['billing.read']]);

        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])->get('/practice/konzola-kokpita')->assertForbidden();
    }
}
