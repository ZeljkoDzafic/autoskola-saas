<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Fleet\VehicleAlerts;
use App\Models\Organization;
use App\Models\Vehicle;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Dnevno obavjestenje osoblja (uloga school_admin) o rokovima vozila; svako upozorenje se salje jednom po referenci (datum/km praga). */
final class NotifyVehicleAlerts extends Command
{
    protected $signature = 'vehicles:notify-alerts';

    protected $description = 'E-mail school admins about vehicle deadlines (registration, inspection, insurance, service)';

    public function handle(TenantContext $tenant, SetsPostgresTenantVariable $postgres): int
    {
        if (! config('training.vehicle_alerts') || in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->line('Vehicle alert e-mails are disabled or no real mailer is configured.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = false;
        foreach (Organization::query()->where('status', 'active')->select(['id', 'public_name'])->lazyById() as $organization) {
            try {
                $sent += $tenant->runFor($organization->id, fn (): int => DB::transaction(function () use ($organization, $postgres): int {
                    $postgres->set($organization->id);

                    return $this->notify($organization->id, (string) $organization->public_name);
                }));
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }
        $this->info("Vehicle alerts sent: {$sent}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function notify(string $organizationId, string $school): int
    {
        $lines = [];
        foreach (Vehicle::query()->where('organization_id', $organizationId)->where('status', '!=', 'retired')->get() as $vehicle) {
            foreach (VehicleAlerts::for($vehicle) as $alert) {
                $new = DB::table('vehicle_alert_notifications')->insertOrIgnore([
                    'organization_id' => $organizationId, 'vehicle_id' => $vehicle->id, 'alert_type' => $alert['type'], 'reference' => $alert['reference'],
                ]);
                if ($new > 0) {
                    $lines[] = $vehicle->license_plate.': '.__('fleet.alert.'.$alert['type']).' ('.__('fleet.level.'.$alert['level']).' '.($alert['date'] ?? $alert['km'].' km').')';
                }
            }
        }
        if ($lines === []) {
            return 0;
        }

        $emails = DB::table('organization_memberships')->join('users', 'users.id', '=', 'organization_memberships.user_id')
            ->where('organization_memberships.organization_id', $organizationId)->where('organization_memberships.role', 'school_admin')
            ->whereNotNull('users.email')->pluck('users.email')->unique();
        foreach ($emails as $email) {
            Mail::raw($school."\n\n".implode("\n", $lines)."\n\n— ".config('app.name')." (".config('app.domain').")", static fn ($m) => $m->to($email)->subject((string) __('fleet.mail_subject')));
        }

        return $lines === [] ? 0 : count($lines);
    }
}
