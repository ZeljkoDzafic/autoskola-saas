<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\DatabaseTestCase;

/**
 * Korisnicki tekst kaže "termin" (termin vožnje, predavanja, ispita), ne "čas" ni "lekcija" (AGENTS.md).
 * Izuzetak je registers.php: nazivi kolona preuzeti iz Pravilnika (npr. "Nastavni čas") ostaju kako stoje u propisu.
 */
final class TerminologyTest extends DatabaseTestCase
{
    public function test_user_facing_language_files_use_termin_not_cas_or_lekcija(): void
    {
        $pattern = '/(?<![\p{L}])(čas|časa|času|časovi|časova|časove|časom|časovima|lekcij\p{L}*|cas|casa|casovi|час|часови|часовите|лекциј\p{L}*)(?![\p{L}])/iu';
        $problems = [];
        foreach (['bs', 'sr', 'hr', 'mk'] as $locale) {
            foreach (glob(lang_path("$locale/*.php")) ?: [] as $path) {
                if (basename($path) === 'registers.php') {
                    continue;
                }
                foreach (Arr::flatten(require $path) as $string) {
                    if (is_string($string) && preg_match($pattern, $string) === 1) {
                        $problems[] = "$locale/".basename($path).': '.$string;
                    }
                }
            }
        }

        $this->assertSame([], $problems);
    }

    public function test_api_messages_do_not_say_cas(): void
    {
        $source = (string) file_get_contents(app_path('Http/Controllers/Public/TheoryClassController.php'));

        $this->assertStringNotContainsString('teorijski čas', $source);
    }
}
