<?php

declare(strict_types=1);

namespace App\Filament\Practice\Support;

use Illuminate\Support\Lang;

/**
 * Pomocni wrapper za prevode u Practice panelu (bs/sr/hr/sl/mk/en).
 */
final class PracticeLang
{
    public static function t(string $key, array $parameters = [], ?string $locale = null): string
    {
        return Lang::get($key, $parameters, $locale ?? app()->getLocale(), 'messages');
    }
}
