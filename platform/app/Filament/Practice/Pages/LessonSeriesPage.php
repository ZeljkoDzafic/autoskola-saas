<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Scheduling\LessonSeriesRejected;
use App\Domain\Scheduling\LessonSeriesService;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonSeries;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Serije termina voznje: "utorak i cetvrtak u 17:00 narednih 4 sedmice" u jednom koraku, uz izvjestaj o preskocenim terminima. */
final class LessonSeriesPage extends Page
{
    protected static ?string $slug = 'serije-termina';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected string $view = 'filament.practice.lesson-series';

    public string $enrollmentId = '';

    public string $instructorId = '';

    public string $vehicleId = '';

    public string $startDate = '';

    public string $time = '17:00';

    public int $duration = 45;

    public int $weeks = 4;

    /** @var list<string> */
    public array $weekdays = [];

    /** @var array{created: int, skipped: list<array{at: string, reason: string}>, truncated: bool}|null */
    public ?array $report = null;

    public static function canAccess(): bool
    {
        return Gate::allows('create', Lesson::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('wave4.series.nav');
    }

    public function getTitle(): string
    {
        return __('wave4.series.nav');
    }

    public function mount(): void
    {
        $this->startDate = today()->addDay()->toDateString();
    }

    public function submit(LessonSeriesService $service): void
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        $this->validate([
            'enrollmentId' => ['required', 'uuid'], 'instructorId' => ['required', 'uuid'], 'vehicleId' => ['required', 'uuid'],
            'startDate' => ['required', 'date_format:Y-m-d'], 'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'min:15', 'max:240'], 'weeks' => ['required', 'integer', 'min:1', 'max:'.LessonSeriesService::MAX_WEEKS],
            'weekdays' => ['required', 'array', 'min:1'], 'weekdays.*' => ['integer', 'between:1,7'],
        ]);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $enrollment = Enrollment::query()->where('organization_id', $organizationId)->findOrFail($this->enrollmentId);

        try {
            $result = $service->create($enrollment, $this->instructorId, $this->vehicleId, CarbonImmutable::parse($this->startDate, config()->string('app.timezone')), $this->time, $this->duration, $this->weeks, array_map('intval', $this->weekdays), $actor);
        } catch (LessonSeriesRejected $e) {
            Notification::make()->danger()->title(__('wave4.series.rejected.'.$e->reason))->send();

            return;
        }
        $tz = config()->string('app.timezone');
        $this->report = [
            'created' => count($result['created']), 'truncated' => $result['truncated'],
            'skipped' => array_map(fn (array $row): array => ['at' => $row['starts_at']->setTimezone($tz)->format('d.m.Y. H:i'), 'reason' => $row['reason']], $result['skipped']),
        ];
        Notification::make()->success()->title(__('wave4.series.created', ['count' => count($result['created'])]))->send();
    }

    public function cancelSeries(string $seriesId, LessonSeriesService $service): void
    {
        abort_unless(self::canAccess(), 403);
        $series = LessonSeries::query()->where('organization_id', app(TenantContext::class)->id())->findOrFail($seriesId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        Notification::make()->success()->title(__('wave4.series.cancelled', ['count' => $service->cancelFuture($series, $actor)]))->send();
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organizationId = (string) app(TenantContext::class)->id();
        $tz = config()->string('app.timezone');

        return [
            'enrollments' => Enrollment::query()->where('organization_id', $organizationId)->where('status', 'active')->with('student')->orderBy('enrolled_on')->limit(300)->get(),
            'instructors' => Instructor::query()->where('organization_id', $organizationId)->where('status', 'active')->orderBy('display_name')->get(),
            'vehicles' => Vehicle::query()->where('organization_id', $organizationId)->where('status', 'active')->orderBy('license_plate')->get(),
            'series' => LessonSeries::query()->where('organization_id', $organizationId)->with('enrollment.student')->latest('created_at')->limit(15)->get()
                ->map(fn (LessonSeries $s): array => [
                    'id' => $s->id, 'student' => $s->enrollment->student->full_name, 'first' => $s->first_starts_at->setTimezone($tz)->format('d.m.Y. H:i'),
                    'future' => Lesson::query()->where('organization_id', $organizationId)->where('series_id', $s->id)->whereIn('lesson_status', ['scheduled', 'pending_approval'])->where('starts_at', '>', now())->count(),
                ]),
        ];
    }
}
