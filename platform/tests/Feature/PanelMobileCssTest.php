<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Regresija za 360 px (izmjereno headless Chrome-om, scripts/check-360px.mjs): flex potomci Filament layouta moraju imati
 * min-width: 0, a table dispečera i tabele se skrolaju unutar sebe, inače cijela stranica dobije vodoravni skrol.
 */
final class PanelMobileCssTest extends TestCase
{
    public function test_panel_css_keeps_layout_shrinkable_and_tables_scrollable(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/css/panels.css');

        $this->assertMatchesRegularExpression('/\.fi-main-ctn[^{]*\{[^}]*min-width:\s*0/', $css);
        $this->assertMatchesRegularExpression('/\.fi-ta-content-ctn[^{]*\{[^}]*overflow-x:\s*auto/', $css);
        $this->assertMatchesRegularExpression('/\.dispatch-scroll\s*\{[^}]*overflow-x:\s*auto/', $css);
    }

    public function test_gallery_grid_cannot_exceed_a_narrow_viewport(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/public/css/landing.css');

        $this->assertStringContainsString('minmax(min(100%, 12rem), 1fr)', $css);
    }
}
