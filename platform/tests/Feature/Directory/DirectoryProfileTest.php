<?php

declare(strict_types=1);

namespace Tests\Feature\Directory;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;

final class DirectoryProfileTest extends DatabaseTestCase
{
    private function school(array $attrs = []): Organization
    {
        return Organization::factory()->create($attrs + ['city' => 'Sarajevo']);
    }

    public function test_school_profile_shows_verified_badge_contact_jsonld_and_booking_button_without_learner_data(): void
    {
        $school = $this->school();
        DB::table('organizations')->where('id', $school->id)->update([
            'description' => 'Autoskola u centru.', 'contact_phone' => '+387 33 123 456', 'contact_email' => 'info@skola.test',
            'opening_hours' => 'Pon-Pet 8-16', 'verified_at' => now(),
        ]);

        $html = $this->get('/skole/'.$school->id)->assertOk()->assertSee(__('hybrid.verified'))->assertSee('Autoskola u centru.')
            ->assertSee('Pon-Pet 8-16')->assertSee(__('hybrid.book'))->getContent();

        $this->assertStringContainsString('"@type":"DrivingSchool"', (string) $html);
        $this->assertStringContainsString('"addressLocality":"Sarajevo"', (string) $html);
        $this->assertStringNotContainsString('ratingValue', (string) $html, 'no rating markup without reviews');
    }

    public function test_unverified_school_has_no_badge_and_empty_profile_has_no_contact_block(): void
    {
        $school = $this->school();

        $this->get('/skole/'.$school->id)->assertOk()->assertDontSee(__('hybrid.verified'))->assertDontSee(__('hybrid.contact'));
    }

    public function test_city_page_filters_by_city_and_unknown_city_is_404(): void
    {
        $sarajevo = $this->school(['public_name' => 'Skola Sarajevo']);
        $this->school(['public_name' => 'Skola Tuzla', 'city' => 'Tuzla']);

        $this->get('/autoskole/sarajevo')->assertOk()->assertSee('Skola Sarajevo')->assertDontSee('Skola Tuzla');
        $this->get('/autoskole/nepostoji')->assertNotFound();
        $this->assertNotNull($sarajevo->id);
    }

    public function test_sitemap_lists_city_and_school_pages_and_json_api_exposes_profile_fields(): void
    {
        $school = $this->school();
        DB::table('organizations')->where('id', $school->id)->update(['verified_at' => now()]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/autoskole/sarajevo', (string) $xml);
        $this->assertStringContainsString('/skole/'.$school->id, (string) $xml);

        $json = $this->getJson('/public/schools')->assertOk()->json('data.0');
        $this->assertTrue($json['verified']);
    }

    public function test_landing_highlights_directory_and_school_profile_edit_page_is_for_owners_only(): void
    {
        $school = $this->school();
        $this->get('/')->assertOk()->assertSee(__('hybrid.directory.title'));

        $owner = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $school->id, 'user_id' => $owner->id, 'role' => 'owner', 'permissions' => ['student.read', 'lesson.manage']]);
        $this->actingAs($owner)->withSession(['active_organization_id' => $school->id])->get('/practice/profil-skole')->assertOk()->assertSee(__('hybrid.profile.title'));

        $staff = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $school->id, 'user_id' => $staff->id, 'role' => 'instructor', 'permissions' => ['student.read', 'lesson.manage']]);
        $this->actingAs($staff)->withSession(['active_organization_id' => $school->id])->get('/practice/profil-skole')->assertForbidden();
    }
}
