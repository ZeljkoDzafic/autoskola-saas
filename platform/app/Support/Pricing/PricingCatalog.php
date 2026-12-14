<?php

declare(strict_types=1);

namespace App\Support\Pricing;

use App\Support\Cast;
use Illuminate\Support\Str;

/**
 * Prikazni model javnog cjenovnika. Cijene dolaze isključivo iz `config/pricing.php`, a limiti, kanali i funkcije planova
 * iz `config/plans.php` (ništa se ne ponavlja). Cijena `null` (ili iznos označen `proposed` dok `pricing.publish_proposed`
 * nije uključena) znači "Cijena na upit": broj se nikad ne prikazuje.
 *
 * @phpstan-type PlanView array{key: string, plan_code: string, featured: bool, example: bool, prices: array<string, int|null>, has_price: bool, extra_location: array<string, int|null>, trial_days: int|null, limits: list<array{key: string, value: int|null}>, features: list<string>}
 */
final class PricingCatalog
{
    /** @return list<PlanView> */
    public function plans(): array
    {
        $recommended = config('pricing.recommended');
        $currencies = array_map(strval(...), array_keys($this->arrayConfig('pricing.currencies')));
        $out = [];

        foreach ($this->arrayConfig('pricing.plans') as $key => $plan) {
            $plan = is_array($plan) ? $plan : [];
            $code = is_string($plan['plan_code'] ?? null) ? $plan['plan_code'] : (string) $key;
            $visible = ! ($plan['proposed'] ?? false) || (bool) config('pricing.publish_proposed', false);
            $price = is_array($plan['price'] ?? null) ? $plan['price'] : [];
            $extra = is_array($plan['extra_location'] ?? null) ? $plan['extra_location'] : [];
            $prices = [];
            $extras = [];
            foreach ($currencies as $currency) {
                $prices[$currency] = $visible ? $this->amount($price[$currency] ?? null) : null;
                $extras[$currency] = $visible ? $this->amount($extra[$currency] ?? null) : null;
            }

            $out[] = [
                'key' => (string) $key,
                'plan_code' => $code,
                'featured' => $recommended !== null && $recommended === (string) $key,
                'example' => false,
                'prices' => $prices,
                'has_price' => array_filter($prices, static fn (?int $p): bool => $p !== null) !== [],
                'extra_location' => $extras,
                'trial_days' => $this->trialDays($plan['trial_days'] ?? null, $code),
                'limits' => $this->limits($code),
                'features' => $this->features($code),
            ];
        }

        return $out;
    }

    public function hasAnyPrice(): bool
    {
        return array_filter($this->plans(), static fn (array $p): bool => $p['has_price']) !== [];
    }

    /** Zadana valuta za jezik stranice. */
    public function currency(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $code = config('pricing.default_currency.'.$locale, 'BAM');
        $currencies = $this->arrayConfig('pricing.currencies');

        return is_string($code) && array_key_exists($code, $currencies) ? $code : (string) array_key_first($currencies);
    }

    public function money(string $currency, int $amount): string
    {
        $label = config('pricing.currencies.'.$currency.'.label', $currency);

        return number_format($amount, 0, ',', '.').' '.(is_string($label) ? $label : $currency);
    }

    /**
     * Schema.org Offer redovi: samo za planove sa postavljenom cijenom.
     *
     * @return list<array<string, mixed>>
     */
    public function offers(string $currency): array
    {
        $offers = [];
        foreach ($this->plans() as $plan) {
            $price = $plan['prices'][$currency] ?? null;
            if ($price === null) {
                continue;
            }
            $offers[] = [
                '@type' => 'Offer',
                'name' => $this->planName($plan['plan_code']),
                'price' => (string) $price,
                'priceCurrency' => $currency,
                'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string) $price, 'priceCurrency' => $currency, 'unitText' => Cast::str(config('pricing.period', 'month'))],
            ];
        }

        return $offers;
    }

    /** Naziv plana je kôd iz config/plans.php (Start, Pro, Business), kao i u panelu. */
    public function planName(string $planCode): string
    {
        return Str::ucfirst($planCode);
    }

    /** @return list<array{key: string, value: int|null}> */
    private function limits(string $code): array
    {
        $limits = $this->arrayConfig('plans.plans.'.$code.'.limits');
        $rows = [];
        foreach ($this->stringList('pricing.show_limits') as $key) {
            if (! array_key_exists($key, $limits)) {
                continue;
            }
            $raw = $limits[$key];
            $value = $raw === null ? null : (is_numeric($raw) ? (int) $raw : 0);
            if ($value === 0) {
                continue;
            }
            $rows[] = ['key' => $key, 'value' => $value];
        }

        return $rows;
    }

    /** @return list<string> */
    private function features(string $code): array
    {
        $features = array_map('strval', array_filter($this->arrayConfig('plans.plans.'.$code.'.features'), 'is_scalar'));
        $channels = array_map('strval', array_filter($this->arrayConfig('plans.plans.'.$code.'.channels'), 'is_scalar'));
        $out = [];
        foreach ($this->stringList('pricing.show_channels') as $channel) {
            if (in_array($channel, $channels, true)) {
                $out[] = 'channel_'.$channel;
            }
        }
        foreach ($this->stringList('pricing.show_features') as $feature) {
            if (in_array($feature, $features, true)) {
                $out[] = $feature;
            }
        }

        return $out;
    }

    private function trialDays(mixed $value, string $code): ?int
    {
        if ($value === 'plans') {
            $days = config('plans.trial_days');

            return $code === config('plans.signup_plan') && is_numeric($days) && (int) $days > 0 ? (int) $days : null;
        }

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function amount(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /** @return array<array-key, mixed> */
    private function arrayConfig(string $key): array
    {
        $value = config($key, []);

        return is_array($value) ? $value : [];
    }

    /** @return list<string> */
    private function stringList(string $key): array
    {
        return array_values(array_map('strval', array_filter($this->arrayConfig($key), 'is_scalar')));
    }
}
