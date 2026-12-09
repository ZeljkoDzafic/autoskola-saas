<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\DatabaseTestCase;

final class PanelSmokeTest extends DatabaseTestCase
{
    public function test_login_pages_and_public_routes_render(): void
    {
        foreach (['/practice/login', '/platform/login', '/student/prijava', '/', '/skole', '/up'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_panels_redirect_guests_to_login(): void
    {
        $this->get('/practice')->assertRedirect();
        $this->get('/platform')->assertRedirect();
    }
}
