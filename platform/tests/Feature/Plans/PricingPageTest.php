<?php

declare(strict_types=1);

namespace Tests\Feature\Plans;

use App\Filament\Platform\Widgets\PricingOverviewWidget;
use App\Http\Middleware\SetUiLocale;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

final class PricingPageTest extends DatabaseTestCase
{
    use BuildsSchool;

    /** @return array<string, array{string}> */
    public static function locales(): array
    {
        return array_combine(SetUiLocale::SUPPORTED, array_map(static fn (string $l): array => [$l], SetUiLocale::SUPPORTED));
    }

    private function page(string $locale = 'sr'): string
    {
        return (string) $this->withSession(['ui_locale' => $locale])->get('/cijene')->assertOk()->getContent();
    }

    #[Test]
    #[DataProvider('locales')]
    public function page_renders_in_every_locale_with_seo_meta(string $locale): void
    {
        $html = $this->page($locale);

        $this->assertStringContainsString('<html lang="'.$locale.'">', $html);
        $this->assertStringContainsString(__('pricing.meta_title', [], $locale), html_entity_decode($html));
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString(__('pricing.tax_note', [], $locale), html_entity_decode($html));
        $this->assertStringContainsString(__('pricing.on_request', [], $locale), html_entity_decode($html));
        $this->assertDoesNotMatchRegularExpression('/(?<![\/\w])pricing\.[a-z_]+/', $html, 'missing translation key');
    }

    /** Prices are set in config/pricing.php (CIJENE-TRZISTE-2026-12.md); tests of the "not set" paths clear them first. */
    private function clearPrices(): void
    {
        foreach (['start', 'pro', 'business'] as $plan) {
            config(["pricing.plans.{$plan}.price" => ['BAM' => null, 'EUR' => null]]);
        }
    }

    #[Test]
    public function null_price_shows_on_request_and_no_number_or_offer(): void
    {
        $this->clearPrices();
        $html = $this->page();

        $this->assertStringContainsString('Cijena na upit', $html);
        $this->assertStringNotContainsString('pr-amount', $html);
        $this->assertStringNotContainsString('"@type":"Offer"', $html);
        $this->assertStringContainsString('data-testid="pricing-pending"', $html);
        foreach (['start', 'pro', 'business'] as $plan) {
            $this->assertStringContainsString('data-plan="'.$plan.'"', $html);
        }
        $this->assertStringNotContainsString('data-plan="free"', $html, 'free is the fail-closed plan, not an offer');
    }

    #[Test]
    public function configured_price_is_shown_from_config_with_offer_and_others_stay_on_request(): void
    {
        $this->clearPrices();
        config(['pricing.plans.pro.price' => ['BAM' => 49, 'EUR' => 25], 'pricing.recommended' => 'pro']);

        $html = $this->page();

        $this->assertMatchesRegularExpression('/data-plan="pro".*?pr-amount">49</s', $html);
        $this->assertStringContainsString('25 €', $html);
        $this->assertSame(1, substr_count($html, '"@type":"Offer"'));
        $this->assertSame(2, substr_count($html, 'data-on-request'));
        $this->assertStringNotContainsString('data-testid="pricing-pending"', $html);
        $this->assertStringContainsString('Preporučeno', $html);
    }

    #[Test]
    public function proposed_price_is_hidden_unless_publish_flag_is_on(): void
    {
        $this->clearPrices();
        config(['pricing.plans.start.price' => ['BAM' => 29, 'EUR' => 15], 'pricing.plans.start.proposed' => true]);

        $this->assertStringNotContainsString('pr-amount', $this->page());

        config(['pricing.publish_proposed' => true]);
        $this->assertStringContainsString('pr-amount">29<', $this->page());
    }

    #[Test]
    public function recommended_prices_from_market_research_are_live_with_one_offer_per_plan(): void
    {
        $html = $this->page();

        foreach (['start' => 69, 'pro' => 139, 'business' => 249] as $plan => $km) {
            $this->assertMatchesRegularExpression('/data-plan="'.$plan.'".*?pr-amount">'.$km.'</s', $html);
            $this->assertSame($km, config("pricing.plans.{$plan}.price.BAM"));
        }
        $this->assertSame([35, 71, 127], [config('pricing.plans.start.price.EUR'), config('pricing.plans.pro.price.EUR'), config('pricing.plans.business.price.EUR')]);
        $this->assertSame(3, substr_count($html, '"@type":"Offer"'));
        $this->assertStringNotContainsString('data-on-request', $html);
        $this->assertStringNotContainsString('data-plan="free"', $html);
    }

    #[Test]
    public function limits_features_and_trial_are_read_from_plans_config_and_never_duplicated(): void
    {
        config(['plans.plans.start.limits.students' => 77, 'plans.trial_days' => 14]);

        $html = $this->page();
        $this->assertStringContainsString('Aktivni polaznici: 77', $html);
        $this->assertStringContainsString('Probni period: 14 dana', $html);
        $this->assertStringContainsString('Aktivni polaznici: bez ograničenja', $html, 'business is unlimited in plans.php');
        $this->assertStringContainsString('Online plaćanje', $html);

        foreach ((array) config('pricing.plans') as $plan) {
            $this->assertSame(['plan_code', 'price', 'extra_location', 'trial_days', 'proposed'], array_keys((array) $plan), 'pricing.php must not carry limits or features');
        }
        foreach ((array) config('plans.plans') as $code => $plan) {
            $this->assertArrayNotHasKey('price', (array) $plan, "plans.php must not carry a price ({$code})");
        }
    }

    #[Test]
    public function navigation_and_sitemap_link_to_pricing(): void
    {
        $home = (string) $this->get('/')->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($home, 'href="'.route('pricing').'"'), 'header and footer link');

        $this->assertStringContainsString('<loc>'.rtrim((string) config('app.url'), '/').'/cijene</loc>', (string) $this->get('/sitemap.xml')->getContent());
    }

    #[Test]
    public function every_locale_has_the_same_keys(): void
    {
        $keys = fn (string $l): array => array_keys(Arr::dot((array) trans('pricing', [], $l)));
        $base = $keys('sr');
        foreach (SetUiLocale::SUPPORTED as $locale) {
            $this->assertSame($base, $keys($locale), "keys differ in {$locale}");
        }
        $this->assertStringNotContainsStringIgnoringCase(' čas', (string) file_get_contents(lang_path('sr/pricing.php')));
    }

    #[Test]
    public function admin_widget_lists_plans_with_config_prices_and_school_counts(): void
    {
        $this->school();
        DB::table('organizations')->where('id', $this->org->id)->update(['subscription_plan' => 'pro', 'subscription_status' => 'active']);
        $this->clearPrices();
        config(['pricing.plans.pro.price' => ['BAM' => 49, 'EUR' => null]]);
        $this->actingAs(User::factory()->create(['is_platform_admin' => true]));

        $rows = collect((new PricingOverviewWidget)->getData()['rows'])->keyBy('plan_code');

        $this->assertSame(1, $rows['pro']['organizations']);
        $this->assertSame('49 KM', $rows['pro']['prices']['BAM']);
        $this->assertNull($rows['start']['prices']['BAM']);
        $this->assertTrue(PricingOverviewWidget::canView());
    }
}
