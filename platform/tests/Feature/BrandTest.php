<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class BrandTest extends DatabaseTestCase
{
    public function test_public_pages_carry_vozacka_identity(): void
    {
        foreach (['/', '/student/prijava', '/practice/login', '/platform/login'] as $path) {
            $html = $this->get($path, ['Accept-Language' => ''])->assertOk()->getContent();

            $this->assertStringContainsString('favicon.svg', (string) $html, $path);
        }

        $this->get('/')->assertSee('<span class="brand-word">Vozačka</span>', false)->assertSee('brand.css', false);
    }

    public function test_brand_assets_exist_and_manifest_is_valid(): void
    {
        foreach (['favicon.svg', 'icons/icon.svg', 'icons/icon-maskable.svg', 'images/vozacka-wordmark.svg', 'css/brand.css', 'css/panels.css'] as $asset) {
            $this->assertFileExists(public_path($asset));
        }

        $manifest = json_decode((string) file_get_contents(public_path('student-manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('/student', $manifest['start_url']);
        $this->assertSame('#1c1917', $manifest['theme_color']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }
}
