<?php

declare(strict_types=1);

namespace App\Support\Localization;

use Illuminate\Contracts\Translation\Loader;

/**
 * Filament i ostali paketi isporucuju srpski samo kao `sr_Latn` i `sr_Cyrl` (nema `sr`).
 * Bez ovoga bi UI paketa za `sr` pao na engleski fallback; ovdje se `sr` namjerno mapira
 * na latinicu (`sr_Latn`) i nikad na cirilicu.
 */
final class SerbianLatinTranslationLoader implements Loader
{
    public function __construct(private readonly Loader $inner) {}

    /** @return array<mixed, mixed> */
    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->inner->load($locale, $group, $namespace);

        if ($locale === 'sr' && $lines === [] && $namespace !== null && $namespace !== '*') {
            return $this->inner->load('sr_Latn', $group, $namespace);
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->inner->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->inner->addJsonPath($path);
    }

    /** @return array<mixed, mixed> */
    public function namespaces(): array
    {
        return $this->inner->namespaces();
    }
}
