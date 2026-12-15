<?php

declare(strict_types=1);

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Models\Invoice;
use App\Models\InvoiceInstallment;

/**
 * Racuni sa PLANOM RATA se NE salju kroz OFS outbox: svaka rata je djelimicno placanje prije isporuke cijele usluge (promet ili avans, cl. 4 i 6 Zakona o
 * fiskalizaciji RS [PROVJERA kod PURS-a i poreskog savjetnika]). Paket `App\Support\Fiscal` ne implementira avansni racun (OFS `Advance`,
 * `/api/invoices/final`); konacni racun na PUN iznos bez avansnih racuna bi bio pogresna prijava prometa. Takav racun ostaje na postojecem (fail-closed) toku.
 */
final class FiscalAdvanceGuard
{
    public static function carriesAdvance(Invoice $invoice): bool
    {
        return InvoiceInstallment::query()
            ->where('organization_id', $invoice->organization_id)
            ->where('invoice_id', $invoice->id)
            ->exists();
    }
}
