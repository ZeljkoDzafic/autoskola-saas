<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use App\Models\Lesson;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Sedmicna dispecerska tabla po vozilima: redovi su vozila, kolone dani (pon-ned), u celiji termini vožnje tog vozila. Tenant filter je
 * obavezan (organization_id); otkazani termini se prikazuju (precrtano) da dispečer vidi oslobodjeno vrijeme. Termini bez vozila idu u red "bez vozila".
 */
final class VehicleWeekBoard
{
    public const int MAX_LESSONS = 800;

    /**
     * @return array{start: CarbonImmutable, rows: list<array{vehicle: Vehicle|null, days: array<string, Collection<int, Lesson>>}>, truncated: bool}
     */
    public static function build(string $organizationId, CarbonImmutable $start, string $timezone): array
    {
        $start = $start->setTimezone($timezone)->startOfWeek(CarbonImmutable::MONDAY);
        $lessons = Lesson::query()->where('organization_id', $organizationId)
            ->where('starts_at', '>=', $start)->where('starts_at', '<', $start->addWeek())
            ->with(['enrollment.student', 'instructor', 'vehicle'])->orderBy('starts_at')->limit(self::MAX_LESSONS + 1)->get();
        $truncated = $lessons->count() > self::MAX_LESSONS;
        $lessons = $lessons->take(self::MAX_LESSONS);

        $vehicles = Vehicle::query()->where('organization_id', $organizationId)->where('status', '!=', 'retired')->orderBy('license_plate')->get();
        $days = array_map(fn (int $i): string => $start->addDays($i)->toDateString(), range(0, 6));
        /** @var \Closure(): array<string, Collection<int, Lesson>> $empty */
        $empty = fn (): array => array_combine($days, array_map(static fn (): Collection => new Collection, $days));

        $rows = [];
        foreach ($vehicles as $vehicle) {
            $rows[$vehicle->id] = ['vehicle' => $vehicle, 'days' => $empty()];
        }
        foreach ($lessons as $lesson) {
            $key = isset($rows[$lesson->vehicle_id]) ? $lesson->vehicle_id : 'none';
            $rows[$key] ??= ['vehicle' => null, 'days' => $empty()];
            $day = $lesson->starts_at->setTimezone($timezone)->toDateString();
            $rows[$key]['days'][$day]->push($lesson);
        }

        return ['start' => $start, 'rows' => array_values($rows), 'truncated' => $truncated];
    }
}
