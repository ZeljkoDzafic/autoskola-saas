<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Fleet\VehicleAlerts;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\TheoryClass;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use UnitEnum;

final class DailyOperations extends Page
{
    protected static ?string $slug = 'danas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?int $navigationSort = -20;

    protected string $view = 'filament.practice.daily-operations';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Lesson::class) && Gate::allows('viewAny', TheoryClass::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('readiness.daily');
    }

    public function getTitle(): string
    {
        return __('readiness.daily');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $organization = app(TenantContext::class)->id();
        $input = request()->validate([
            'day' => ['nullable', 'date_format:Y-m-d'],
            'instructor' => ['nullable', 'bail', 'uuid', Rule::exists('instructors', 'id')->where('organization_id', $organization)],
        ]);
        $day = isset($input['day']) ? CarbonImmutable::parse($input['day'])->startOfDay() : CarbonImmutable::today();
        $instructor = $input['instructor'] ?? null;
        $filter = static fn (Builder $query, string $date = 'starts_at'): Builder => $query
            ->where('organization_id', $organization)->where($date, '>=', $day)->where($date, '<', $day->addDay())
            ->when($instructor !== null, fn (Builder $q): Builder => $q->where('instructor_id', $instructor));

        $instructors = Instructor::query()->where('organization_id', $organization)->orderBy('display_name')->pluck('display_name', 'id');
        $lessons = $filter(Lesson::query())->with(['enrollment.student', 'instructor', 'vehicle'])->orderBy('starts_at')->paginate(20, pageName: 'driving')->withQueryString();
        // Dispečerska tabla: isti filter i tenant kontekst kao tabele ispod, ograničeno na 300 termina dana.
        $boardLessons = $filter(Lesson::query())->with(['enrollment.student', 'instructor', 'vehicle'])->orderBy('starts_at')->limit(300)->get();
        $theory = $filter(TheoryClass::query())->with(['instructor', 'location'])->orderBy('starts_at')->paginate(20, pageName: 'theory')->withQueryString();
        $exams = Gate::allows('viewAny', Exam::class) ? $filter(Exam::query(), 'scheduled_at')
            ->with('student')->orderBy('scheduled_at')->paginate(20, pageName: 'exams')->withQueryString() : null;

        $vehicleAlerts = Gate::allows('viewAny', Vehicle::class)
            ? Vehicle::query()->where('organization_id', $organization)->where('status', '!=', 'retired')->orderBy('license_plate')->get()
                ->map(fn (Vehicle $v): array => ['vehicle' => $v, 'alerts' => VehicleAlerts::for($v, $day)])->filter(fn (array $row): bool => $row['alerts'] !== [])->values()
            : collect();

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organization,
            'action' => 'practice.day_viewed', 'resource_type' => 'schedule',
            'context' => json_encode(['day' => $day->toDateString(), 'instructor_id' => $instructor], JSON_THROW_ON_ERROR),
        ]);

        return compact('day', 'instructor', 'instructors', 'boardLessons', 'lessons', 'theory', 'exams', 'vehicleAlerts');
    }
}
