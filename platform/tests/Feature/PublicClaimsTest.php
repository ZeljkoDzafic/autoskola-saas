<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Billing\Fiscalization\FiscalizationSettings;
use Illuminate\Support\Arr;
use Tests\DatabaseTestCase;

/**
 * Javni tekst ne smije obecavati fiskalizaciju, sluzbenu maticnu knjigu ni samozakazivanje (plan konkurencije 2026-12).
 */
final class PublicClaimsTest extends DatabaseTestCase
{
    private const array LOCALES = ['bs', 'sr', 'hr', 'sl', 'mk', 'en'];

    private const string FORBIDDEN = '/fisk|fiscal|фискал|matičn|матичн|sluzben|službeni|uradn|official|self[- ]?(book|schedul|serv)|samo-?zakaz|slobodn\w* termin|instant/iu';

    public function test_public_language_files_make_no_forbidden_claims(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (['landing', 'portal', 'booking', 'onboarding'] as $file) {
                $path = lang_path("$locale/$file.php");
                $strings = implode("\n", Arr::flatten(require $path));

                $this->assertDoesNotMatchRegularExpression(self::FORBIDDEN, $strings, "$locale/$file.php");
            }
        }
    }

    public function test_rendered_public_pages_make_no_forbidden_claims(): void
    {
        foreach (self::LOCALES as $locale) {
            foreach (['/', '/skole', '/student/prijava'] as $path) {
                $html = (string) $this->withSession(['ui_locale' => $locale])->get($path)->assertOk()->getContent();
                $text = strip_tags((string) preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));

                $this->assertDoesNotMatchRegularExpression(self::FORBIDDEN, $text, "$locale $path");
            }
        }
    }

    public function test_fiscalization_is_not_offered_while_every_jurisdiction_is_disabled(): void
    {
        $this->assertFalse(FiscalizationSettings::anyEnabled());

        config(['fiscalization.jurisdictions.rs.enabled' => true]);

        $this->assertTrue(FiscalizationSettings::anyEnabled());
    }
}
