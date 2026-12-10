<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;

/**
 * Vizuelni identitet Vozačke za Filament panele: amber akcent, topli charcoal/stone neutrali,
 * wordmark sa volanom i zajednicki CSS tokeni (public/css/brand.css) bez Vite/Tailwind build koraka.
 */
final class AutoskolaBrand
{
    public static function apply(Panel $panel, string $id, string $stylesheet): Panel
    {
        return $panel
            ->colors([
                'primary' => Color::Amber,
                'gray' => Color::Stone,
            ])
            ->brandName('Vozačka')
            ->brandLogo(fn () => view('components.brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.svg'))
            ->assets([
                Css::make('autoskola-fonts', asset('css/fonts.css')),
                Css::make('autoskola-brand', asset('css/brand.css')),
                Css::make('autoskola-panels', asset('css/panels.css')),
                Css::make($id, asset($stylesheet)),
            ]);
    }
}
