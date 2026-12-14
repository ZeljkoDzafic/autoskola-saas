<?php

declare(strict_types=1);

namespace App\View\Components\Pricing;

use App\Support\Pricing\PricingCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** Zajednička komponenta cjenovnika: <x-pricing.plans />. Podaci isključivo iz PricingCatalog (config/pricing.php + config/plans.php). */
final class Plans extends Component
{
    /** @var list<array<string, mixed>> */
    public array $plans;

    public string $currency;

    public bool $anyPrice;

    public ?string $contactEmail;

    public function __construct(private readonly PricingCatalog $catalog)
    {
        $this->plans = $catalog->plans();
        $this->currency = $catalog->currency();
        $this->anyPrice = $catalog->hasAnyPrice();
        $email = config('pricing.contact_email');
        $this->contactEmail = is_string($email) && $email !== '' ? $email : null;
    }

    public function money(string $currency, int $amount): string
    {
        return $this->catalog->money($currency, $amount);
    }

    public function name(string $planCode): string
    {
        return $this->catalog->planName($planCode);
    }

    /** @param array{key: string, value: int|null} $limit */
    public function limitLine(array $limit): string
    {
        if ($limit['value'] === null) {
            $value = (string) __('pricing.unlimited');
        } elseif ($limit['key'] === 'storage_mb') {
            $value = $limit['value'] >= 1024 && $limit['value'] % 1024 === 0 ? ($limit['value'] / 1024).' GB' : $limit['value'].' MB';
        } else {
            $value = number_format($limit['value'], 0, ',', '.');
        }

        return (string) __('pricing.limit.'.$limit['key'], ['value' => $value]);
    }

    public function render(): View
    {
        return view('components.pricing.plans');
    }
}
