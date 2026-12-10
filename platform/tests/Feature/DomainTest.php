<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class DomainTest extends DatabaseTestCase
{
    public function test_www_and_legacy_hosts_redirect_permanently_to_canonical_domain(): void
    {
        config(['app.domain' => 'vozacka.net', 'app.legacy_hosts' => ['autoskola.technetis.net']]);

        $this->get('http://www.vozacka.net/skole?x=1')->assertStatus(301)->assertRedirect('https://vozacka.net/skole?x=1');
        $this->get('http://autoskola.technetis.net/')->assertStatus(301)->assertRedirect('https://vozacka.net/');
        $this->assertNotSame(301, $this->post('http://www.vozacka.net/jezik')->getStatusCode());
    }

    public function test_robots_and_sitemap_point_to_app_url_and_hide_private_areas(): void
    {
        config(['app.url' => 'https://vozacka.net']);

        $this->get('/robots.txt')->assertOk()
            ->assertSee('Sitemap: https://vozacka.net/sitemap.xml', false)
            ->assertSee('Disallow: /practice', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>https://vozacka.net/</loc>', false);
    }

    public function test_trusted_hosts_become_anchored_patterns_and_keep_healthcheck_host(): void
    {
        $patterns = (function (): array {
            putenv('TRUSTED_HOSTS=vozacka.net,www.vozacka.net');
            $_ENV['TRUSTED_HOSTS'] = 'vozacka.net,www.vozacka.net';

            return (require base_path('config/app.php'))['trusted_hosts'];
        })();
        putenv('TRUSTED_HOSTS');
        unset($_ENV['TRUSTED_HOSTS']);

        $this->assertContains('^vozacka\.net$', $patterns);
        $this->assertContains('^127\.0\.0\.1$', $patterns);
    }
}
