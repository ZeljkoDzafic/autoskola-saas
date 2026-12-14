<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Domain\Billing\Exceptions\FiscalJurisdictionNotConfiguredException;
use App\Domain\Billing\Exceptions\FiscalPayloadNotAllowedException;
use App\Domain\Billing\Exceptions\UnsupportedFiscalJurisdictionException;
use App\Domain\Billing\Fiscalization\FiscalizationRouter;
use App\Domain\Billing\Fiscalization\FiscalJurisdictionResolver;
use App\Domain\Billing\FiscalizationAdapter;
use App\Domain\Billing\FiscalPayload;
use App\Enums\FiscalJurisdiction;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Student;
use Tests\DatabaseTestCase;

final class FiscalizationTest extends DatabaseTestCase
{
    public function test_every_jurisdiction_is_disabled_by_default(): void
    {
        foreach (FiscalJurisdiction::cases() as $jurisdiction) {
            $this->assertFalse(config('fiscalization.jurisdictions.'.$jurisdiction->value.'.enabled'), $jurisdiction->value);
        }
    }

    public function test_generic_item_name_is_neutral(): void
    {
        $this->assertSame('Usluga/Obuka', config('fiscalization.jurisdictions.rs.generic_item_name'));
    }

    public function test_container_binds_the_fail_closed_router(): void
    {
        $this->assertInstanceOf(FiscalizationRouter::class, app(FiscalizationAdapter::class));
    }

    public function test_resolver_maps_entities_and_rejects_unknown_ones(): void
    {
        $resolver = new FiscalJurisdictionResolver;
        $org = fn (string $country, ?string $sub): Organization => Organization::factory()->make(['country_code' => $country, 'subdivision_code' => $sub]);

        $this->assertSame(FiscalJurisdiction::BosniaFbih, $resolver->resolve($org('BA', 'BA-BIH')));
        $this->assertSame(FiscalJurisdiction::BosniaSrpska, $resolver->resolve($org('BA', 'BA-SRP')));
        $this->assertSame(FiscalJurisdiction::Serbia, $resolver->resolve($org('RS', null)));
        $this->assertSame(FiscalJurisdiction::NorthMacedonia, $resolver->resolve($org('MK', null)));

        $this->expectException(UnsupportedFiscalJurisdictionException::class);
        $resolver->resolve($org('BA', null));
    }

    public function test_fiscalization_fails_closed_and_leaves_the_invoice_untouched(): void
    {
        // Srbija (`rs`) je iskljucena; FBiH nema integraciju i baca FiscalNotAvailableException (vidi OfsFiscalizationTest), pa ovdje vazi stari "disabled" put.
        $organization = Organization::factory()->create(['country_code' => 'RS', 'subdivision_code' => null]);
        $this->selectOrganization($organization->id);
        $student = Student::factory()->create(['organization_id' => $organization->id]);
        $invoice = Invoice::create([
            'organization_id' => $organization->id, 'student_id' => $student->id, 'invoice_number' => 'T-1',
            'invoice_status' => 'paid', 'amount' => 100, 'currency' => 'BAM',
        ]);

        try {
            app(FiscalizationAdapter::class)->issueFiscalReceipt($invoice);
            $this->fail('Expected fail-closed exception.');
        } catch (FiscalJurisdictionNotConfiguredException) {
            // expected: jurisdiction disabled
        }

        $fresh = Invoice::query()->findOrFail($invoice->id);
        $this->assertNull($fresh->fiscal_receipt_number);
        $this->assertNull($fresh->fiscalized_at);
        $this->assertNull($fresh->fiscal_payload);
    }

    public function test_payload_allowlist_rejects_item_names(): void
    {
        $this->expectException(FiscalPayloadNotAllowedException::class);

        FiscalPayload::fromArray(['jurisdiction' => 'rs', 'service_name' => 'Kategorija B - Amir Hodzic']);
    }
}
