<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class FontsTest extends DatabaseTestCase
{
    public function test_every_font_referenced_by_css_is_self_hosted_and_cyrillic_display_fallback_exists(): void
    {
        $css = (string) file_get_contents(public_path('css/fonts.css'));
        preg_match_all('#url\("\.\./fonts/([^"]+)"\)#', $css, $m);

        $this->assertNotEmpty($m[1]);
        foreach (array_unique($m[1]) as $file) {
            $this->assertFileExists(public_path('fonts/'.$file), $file);
            $this->assertGreaterThan(1000, filesize(public_path('fonts/'.$file)), $file);
        }
        // Makedonski naslovi: cirilicni glifi za porodicu naslova (700 i 800), lokalno, bez CDN-a.
        $this->assertMatchesRegularExpression('/font-family: "Barlow Condensed";[^}]*fira-sans-extra-condensed-cyrillic-800[^}]*U\+0400-045F/', $css);
        $this->assertMatchesRegularExpression('/font-family: "Barlow Condensed";[^}]*fira-sans-extra-condensed-cyrillic-700[^}]*U\+0400-045F/', $css);
        $this->assertStringNotContainsString('http', str_replace('http://scripts', '', $css));
        foreach (['OFL-BarlowCondensed.txt', 'OFL-PublicSans.txt', 'OFL-FiraSansExtraCondensed.txt'] as $license) {
            $this->assertFileExists(public_path('fonts/'.$license));
        }
    }
}
