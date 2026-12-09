<?php

declare(strict_types=1);

namespace App\Filament\Platform\Pages;

use App\Domain\Platform\Operations;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

final class PlatformOperations extends Page
{
    protected static ?string $slug = 'operacije';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected string $view = 'filament.platform.platform-operations';

    public static function canAccess(): bool
    {
        return Operations::allowed();
    }

    public static function getNavigationLabel(): string
    {
        return __('operations.title');
    }

    public function getTitle(): string
    {
        return __('operations.title');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $health = [
            'PostgreSQL' => self::probe(fn () => DB::selectOne('select 1')),
            'Redis' => self::probe(fn () => Redis::connection()->ping()),
        ];
        $data = ['health' => $health, 'schools' => collect(), 'licenses' => collect(), 'messages' => collect(), 'work' => [], 'instructors' => collect(), 'selected' => null];

        if (! $health['PostgreSQL']) {
            return $data;
        }

        $ops = app(Operations::class);

        return $ops->run(function () use ($data, $ops): array {
            $data['schools'] = DB::table('organizations')->orderBy('public_name')->get(['id', 'public_name']);
            $id = request()->query('school');
            $data['selected'] = is_string($id) && Str::isUuid($id) ? $data['schools']->firstWhere('id', $id) : null;
            $ops->audit('platform.diagnostics_viewed', 'platform', organization: $data['selected']?->id);
            if ($data['selected'] === null) {
                return $data;
            }

            $organization = $data['selected']->id;
            app(SetsPostgresTenantVariable::class)->set($organization);
            $data['work'] = [
                'locations' => DB::table('locations')->where('organization_id', $organization)->count(),
                'instructors' => DB::table('instructors')->where('organization_id', $organization)->where('status', 'active')->count(),
                'students' => DB::table('students')->where('organization_id', $organization)->count(),
                'lessons' => DB::table('lessons')->where('organization_id', $organization)->where('starts_at', '>=', now())->where('lesson_status', 'scheduled')->count(),
            ];
            $data['instructors'] = DB::table('instructors as i')
                ->leftJoin('lessons as l', function ($join): void {
                    $join->on('l.instructor_id', '=', 'i.id')->on('l.organization_id', '=', 'i.organization_id')
                        ->where('l.starts_at', '>=', today()->subDays(29))->where('l.starts_at', '<', today()->addDay());
                })
                ->where('i.organization_id', $organization)->where('i.status', 'active')
                ->groupBy('i.id', 'i.display_name')->orderBy('i.display_name')->limit(100)
                ->select('i.display_name')
                ->selectRaw("count(l.id) filter (where l.lesson_status = 'completed') as completed")
                ->selectRaw("count(l.id) filter (where l.lesson_status = 'no_show' or l.attendance_status = 'absent') as missed")
                ->selectRaw("max(l.starts_at) filter (where l.lesson_status = 'completed') as last_completed")
                ->get();
            $data['licenses'] = DB::table('simulator_licenses')->where('organization_id', $organization)
                ->latest('issued_at')->limit(50)->get(['id', 'label', 'expires_at', 'revoked_at', 'last_checked_at', 'client_version', 'last_denied_at', 'last_denial_code']);
            $data['messages'] = DB::table('platform_announcements')->where('organization_id', $organization)
                ->select(['id', 'title', 'kind', 'expires_at', 'withdrawn_at'])
                ->selectSub(DB::table('announcement_reads')->where('organization_id', $organization)
                    ->whereColumn('announcement_id', 'platform_announcements.id')
                    ->selectRaw('count(*)'), 'read_count')
                ->latest('published_at')->limit(30)->get();

            return $data;
        });
    }

    private static function probe(callable $check): bool
    {
        try {
            return (bool) $check();
        } catch (Throwable) {
            return false;
        }
    }
}
