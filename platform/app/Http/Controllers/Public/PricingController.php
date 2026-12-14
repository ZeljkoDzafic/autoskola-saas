<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Pricing\PricingCatalog;
use Illuminate\Contracts\View\View;

/** Javni cjenovnik (/cijene): cijene iz config/pricing.php, limiti iz config/plans.php. */
final class PricingController extends Controller
{
    public function __invoke(PricingCatalog $catalog): View
    {
        $currency = $catalog->currency();

        return view('public.pricing', [
            'offers' => $catalog->offers($currency),
            'anyPrice' => $catalog->hasAnyPrice(),
        ]);
    }
}
