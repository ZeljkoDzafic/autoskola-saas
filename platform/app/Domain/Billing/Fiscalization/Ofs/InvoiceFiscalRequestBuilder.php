<?php

declare(strict_types=1);

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Models\FiscalSetting;
use App\Models\Invoice;
use App\Support\Fiscal\Dto\FiscalItem;
use App\Support\Fiscal\Dto\FiscalPayment;
use App\Support\Fiscal\Dto\FiscalReference;
use App\Support\Fiscal\Dto\FiscalRequest;
use App\Support\Fiscal\FiscalKind;
use App\Support\Fiscal\FiscalPaymentType;

/**
 * Pravi neutralni FiscalRequest iz fakture. Na racun ide SAMO neutralan naziv ("Usluga/Obuka" ili prepisani fiscal_name), kod, kolicina 1, UKUPAN iznos racuna,
 * oznaka i nacin placanja. Nista o polazniku, instruktoru, vozilu, kategoriji ni opisu racuna (`description`/`notes` se ne citaju).
 * `payments` nema kolonu nacina placanja, pa se uplata salje kao `Other` [PROVJERA sa OFS/PURS]: nacin placanja se ne pogadja.
 */
final class InvoiceFiscalRequestBuilder
{
    public function __construct(private readonly FiscalItemCodes $codes) {}

    public function build(
        Invoice $invoice,
        FiscalSetting $setting,
        string $requestId,
        FiscalKind $kind,
        ?FiscalReference $reference = null,
    ): FiscalRequest {
        $total = number_format((float) $invoice->amount, 2, '.', '');
        $code = $this->codes->forPriceItem($invoice->organization_id, null);

        $item = new FiscalItem(
            name: $this->codes->nameFor($invoice->organization_id, null, $code),
            code: $code->code(),
            quantity: '1.000',
            unitPrice: $total,
            totalAmount: $total,
            taxLabel: $code->tax_label,
        );

        return new FiscalRequest(
            requestId: $requestId,
            kind: $kind,
            items: [$item],
            payments: [new FiscalPayment(FiscalPaymentType::Other, $total)],
            reference: $reference,
            cashier: $setting->cashier,
        );
    }
}
