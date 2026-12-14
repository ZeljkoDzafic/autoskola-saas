<?php

declare(strict_types=1);

namespace App\Filament\Platform\Widgets;

use App\Domain\Platform\Operations;
use App\Support\Cast;
use App\Support\Pricing\PricingCatalog;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

/**
 * Samo čitanje: cjenovnik (plan, cijena iz config/pricing.php, broj škola na planu). Ništa se ne mijenja ovdje; cijene se
 * mijenjaju isključivo u config/pricing.php.
 */
final class PricingOverviewWidget extends Widget
{
    protected string $view = 'filament.platform.widgets.pricing-overview';

    protected static bool $isLazy = false;

    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Operations::allowed();
    }

    /** @return array{rows: list<array{name: string, plan_code: string, prices: array<string, string|null>, organizations: int}>} */
    public function getData(): array
    {
        $catalog = app(PricingCatalog::class);

        /** @var array<string, int> $counts */
        $counts = app(Operations::class)->run(function (): array {
            $out = [];
            foreach (DB::table('organizations')->selectRaw('subscription_plan as code, count(*) as n')->groupBy('subscription_plan')->get() as $row) {
                $out[is_string($row->code) ? $row->code : ''] = Cast::int($row->n);
            }

            return $out;
        });

        $rows = [];
        foreach ($catalog->plans() as $plan) {
            $code = $plan['plan_code'];
            $prices = [];
            foreach ($plan['prices'] as $currency => $amount) {
                $prices[$currency] = $amount === null ? null : $catalog->money($currency, $amount);
            }
            $rows[] = ['name' => $catalog->planName($code), 'plan_code' => $code, 'prices' => $prices, 'organizations' => $counts[$code] ?? 0];
        }

        return ['rows' => $rows];
    }
}
