<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Payment;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class SchoolReports extends Page
{
    protected static ?string $slug = 'izvjestaji';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    protected string $view = 'filament.practice.school-reports';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Enrollment::class) || Gate::allows('viewAny', Lesson::class)
            || Gate::allows('viewAny', Exam::class) || Gate::allows('viewAny', Payment::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.periodic');
    }

    public function getTitle(): string
    {
        return __('reports.periodic');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        $dates = request()->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'after_or_equal:from'],
        ]);
        $from = isset($dates['from']) ? CarbonImmutable::createFromFormat('!Y-m-d', $dates['from']) : CarbonImmutable::today()->startOfMonth();
        $to = isset($dates['to']) ? CarbonImmutable::createFromFormat('!Y-m-d', $dates['to']) : CarbonImmutable::today();
        $until = $to->addDay();

        $organizationId = app(TenantContext::class)->id();
        $metrics = [];

        if (Gate::allows('viewAny', Enrollment::class)) {
            $metrics['enrolments'] = Enrollment::query()->where('organization_id', $organizationId)
                ->where('enrolled_on', '>=', $from)->where('enrolled_on', '<', $until)->count();
        }

        if (Gate::allows('viewAny', Lesson::class)) {
            $metrics['completed_lessons'] = Lesson::query()->where('organization_id', $organizationId)
                ->where('lesson_status', 'completed')->where('starts_at', '>=', $from)->where('starts_at', '<', $until)->count();
        }

        if (Gate::allows('viewAny', Exam::class)) {
            $exams = Exam::query()->where('organization_id', $organizationId)
                ->whereIn('exam_status', ['passed', 'failed'])
                ->whereRaw('coalesce(taken_at, scheduled_at) >= ? AND coalesce(taken_at, scheduled_at) < ?', [$from, $until])
                ->selectRaw('exam_status, count(*) as total')->groupBy('exam_status')->pluck('total', 'exam_status');
            $metrics['passed'] = (int) ($exams['passed'] ?? 0);
            $metrics['failed'] = (int) ($exams['failed'] ?? 0);
        }

        $payments = Gate::allows('viewAny', Payment::class) ? DB::table('payments')
            ->join('invoices', function ($join): void {
                $join->on('payments.invoice_id', '=', 'invoices.id')->on('payments.organization_id', '=', 'invoices.organization_id');
            })->where('payments.organization_id', $organizationId)->where('payments.payment_status', 'paid')
            ->where('payments.paid_on', '>=', $from)->where('payments.paid_on', '<', $until)
            ->selectRaw('invoices.currency, sum(payments.amount) as total')->groupBy('invoices.currency')->orderBy('invoices.currency')->get() : null;

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'reports.viewed', 'resource_type' => 'report',
            'context' => json_encode(['from' => $from->toDateString(), 'to' => $to->toDateString()], JSON_THROW_ON_ERROR),
        ]);

        return compact('from', 'to', 'metrics', 'payments');
    }
}
