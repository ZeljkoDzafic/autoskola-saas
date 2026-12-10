<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\Concerns\BuildsSchool;
use Tests\DatabaseTestCase;

/** Smoke: stranice resursa koje su mijenjane (akcije, polja izvora) renderuju se za osoblje bez greske. */
final class PracticeResourcePagesTest extends DatabaseTestCase
{
    use BuildsSchool;

    public function test_changed_resource_pages_render(): void
    {
        $this->school();
        $staff = $this->staff('admin');
        $this->student();

        foreach (['students', 'payments', 'question-banks', 'questions', 'vehicles', 'instructors'] as $slug) {
            $this->actingAs($staff)->withSession(['active_organization_id' => $this->org->id])->get('/practice/'.$slug)->assertOk();
        }
    }
}
