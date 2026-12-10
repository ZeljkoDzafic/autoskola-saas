<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;

/**
 * Vizuelni identitet Vozačke za Filament panele: signalna žuta + asfalt (ugljen), znakovi kao oznake statusa,
 * wordmark sa putem i zajednički CSS tokeni (public/css/brand.css) bez Vite/Tailwind build koraka.
 */
final class AutoskolaBrand
{
    public static function apply(Panel $panel, string $id, string $stylesheet): Panel
    {
        return $panel
            ->colors([
                'primary' => Color::hex('#ffc400'),
                'gray' => Color::Zinc,
                'success' => Color::hex('#1b7a3a'),
                'danger' => Color::hex('#c4281c'),
                'info' => Color::hex('#1d5fbf'),
                'warning' => Color::hex('#ffc400'),
            ])
            ->font('Public Sans', url: asset('css/fonts.css'), provider: LocalFontProvider::class)
            ->brandName('Vozačka')
            ->brandLogo(fn () => view('components.brand-logo'))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.svg'))
            ->assets([
                Css::make('autoskola-brand', asset('css/brand.css')),
                Css::make('autoskola-panels', asset('css/panels.css')),
                Css::make($id, asset($stylesheet)),
            ]);
    }
}
