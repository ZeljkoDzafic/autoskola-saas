<?php

declare(strict_types=1);

namespace Tests\Feature\Directory;

use App\Domain\Directory\ProfileDirectory;
use App\Domain\Directory\SchoolDirectory;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

/** Filteri po cijeni i nazivu, SEO stranice po gradu, neprezeti profili, zahtjevi za preuzimanje/uklanjanje i prijava sadrzaja. */
final class DiscoveryAndClaimsTest extends DatabaseTestCase
{
    use ProbesRls;

    private const string CSV_HEADER = "name,city,municipality,entity,canton,address,phone,email,website,categories\n";

    private function priced(string $name, string $city, float $amount, string $category = 'B'): Organization
    {
        $org = Organization::factory()->create(['public_name' => $name, 'city' => $city]);
        $this->selectOrganization($org->id);
        DB::table('price_items')->insert([
            'organization_id' => $org->id, 'code' => 'P1', 'name' => 'Upis', 'category' => $category, 'amount' => $amount, 'currency' => 'BAM',
            'active' => true, 'show_public' => true,
        ]);
        DB::table('price_items')->insert([
            'organization_id' => $org->id, 'code' => 'P2', 'name' => 'Skriveno', 'category' => $category, 'amount' => 1, 'currency' => 'BAM',
            'active' => true, 'show_public' => false,
        ]);

        return $org;
    }

    private function profile(array $attrs = []): string
    {
        $id = (string) Str::uuid();
        DB::table('directory_profiles')->insert($attrs + ['id' => $id, 'name' => 'Primjer autoskola', 'city' => 'Zenica', 'categories' => '{"B"}']);

        return $id;
    }

    public function test_price_from_uses_only_public_items_and_filters_and_sorts_by_price(): void
    {
        $this->priced('Skupa', 'Mostar', 900);
        $this->priced('Jeftina', 'Mostar', 500);
        Organization::factory()->create(['public_name' => 'Bez cijene', 'city' => 'Mostar']);
        $dir = app(SchoolDirectory::class);

        $all = $dir->search(sort: 'price');
        $this->assertSame(['Jeftina', 'Skupa', 'Bez cijene'], $all->pluck('public_name')->all());
        $this->assertSame(500.0, $all->first()->price_from);
        $this->assertSame(['Jeftina'], $dir->search(maxPrice: 600)->pluck('public_name')->all());
        $this->assertSame(['Skupa'], $dir->search(query: 'skup')->pluck('public_name')->all());
        $this->assertSame([], $dir->search(query: '%')->pluck('public_name')->all(), 'wildcards in the query are escaped');

        $this->get('/skole?max_price=600&sort=price')->assertOk()->assertSee('Jeftina')->assertDontSee('Skupa')->assertSee('500,00 BAM');
        $this->get('/skole?max_price=abc')->assertSessionHasErrors('max_price');
        $this->getJson('/public/schools?sort=price')->assertOk()->assertJsonPath('data.0.price_from', 500);
    }

    public function test_city_page_is_seo_ready_with_title_description_and_item_list(): void
    {
        $this->priced('Skola Mostar', 'Mostar', 500);

        $this->get('/autoskole/mostar')->assertOk()->assertSee('<title>Auto-škole: Mostar | ', false)
            ->assertSee('<meta name="description"', false)->assertSee('ItemList', false)->assertSee('Skola Mostar')
            ->assertSee('<link rel="canonical" href="'.rtrim(config('app.url'), '/').'/autoskole/mostar">', false);
        $this->get('/autoskole/nepoznat')->assertNotFound();
        $empty = $this->get('/autoskole/tuzla')->assertOk()->assertSee('Tuzla');
        $this->assertSame('noindex', $empty->headers->get('X-Robots-Tag'));
        $this->assertNull($this->get('/autoskole/mostar')->headers->get('X-Robots-Tag'));
        $this->get('/sitemap.xml')->assertDontSee('/autoskole/tuzla', false);
        $this->get('/sitemap.xml')->assertSee('/autoskole/mostar', false);
    }

    public function test_unclaimed_profiles_are_listed_marked_unverified_and_get_a_city_page(): void
    {
        $id = $this->profile(['phone' => '+387 32 000 000', 'website' => 'https://example.test']);

        $this->get('/skole')->assertOk()->assertSee('Primjer autoskola')->assertSee(__('profile.badge'))->assertSee(__('profile.claim_link'));
        $this->get('/autoskole/zenica')->assertOk()->assertSee('Primjer autoskola');
        $this->get('/skole?city=Zenica&category=B')->assertSee('Primjer autoskola');
        $this->get('/skole?category=C')->assertDontSee('Primjer autoskola');
        $this->get('/skole?max_price=100')->assertDontSee('Primjer autoskola');
        $this->get('/profil/'.$id)->assertOk()->assertSee(__('profile.not_verified'))->assertSee('+387 32 000 000')->assertSee(__('profile.claim_link'));
        $this->get('/sitemap.xml')->assertSee('/autoskole/zenica', false);
        $this->get('/profil/00000000-0000-4000-8000-000000000000')->assertNotFound();
    }

    public function test_claim_request_is_stored_for_review_and_sends_nothing(): void
    {
        Mail::fake();
        $id = $this->profile();

        $this->get('/profil/'.$id.'/preuzmi')->assertOk();
        $this->post('/profil/'.$id.'/preuzmi', ['contact_name' => 'A B', 'contact_email' => 'vlasnik@example.test', 'proof' => 'Direktor skole, poziv na javni broj'])
            ->assertRedirect('/profil/'.$id);
        $this->post('/profil/'.$id.'/preuzmi', ['contact_name' => 'A B', 'contact_email' => 'x@example.test', 'proof' => 'kratko'])->assertSessionHasErrors('proof');
        $this->post('/profil/'.$id.'/preuzmi', ['contact_name' => 'A B', 'contact_email' => 'x@example.test', 'proof' => 'dovoljno dugacak dokaz', 'website' => 'bot'])->assertSessionHasErrors('website');

        $claim = DB::table('profile_claims')->sole();
        $this->assertSame('pending', $claim->status);
        $this->assertNull($claim->organization_id);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        $this->get('/profil/'.$id)->assertSee(__('profile.not_verified'));
    }

    public function test_removal_request_hides_the_profile_immediately_without_obstacles_and_correction_keeps_it(): void
    {
        $id = $this->profile();
        $other = $this->profile(['name' => 'Druga skola']);

        $this->post('/profil/'.$other.'/ukloni', ['kind' => 'correction', 'message' => 'Pogresan telefon'])->assertRedirect('/skole');
        $this->assertSame('published', DB::table('directory_profiles')->where('id', $other)->value('status'));

        $this->post('/profil/'.$id.'/ukloni', ['kind' => 'removal'])->assertRedirect('/skole');
        $this->assertSame('removed', DB::table('directory_profiles')->where('id', $id)->value('status'));
        $this->get('/profil/'.$id)->assertNotFound();
        $this->get('/skole')->assertDontSee('Primjer autoskola')->assertSee('Druga skola');
        $this->assertSame(2, DB::table('profile_removal_requests')->count());
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'directory_profile.removal_requested', 'resource_id' => $id]);
        $this->post('/profil/'.$id.'/ukloni', ['kind' => 'removal'])->assertNotFound();
    }

    public function test_platform_admin_approves_a_claim_which_links_the_profile_and_removes_it_from_unclaimed(): void
    {
        $id = $this->profile();
        $this->post('/profil/'.$id.'/preuzmi', ['contact_name' => 'A B', 'contact_email' => 'v@example.test', 'proof' => 'Direktor skole, poziv na javni broj']);
        $claim = DB::table('profile_claims')->sole();
        $org = Organization::factory()->create();
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $plain = User::factory()->create();

        $this->actingAs($plain)->post('/platform/imenik/preuzimanje/'.$claim->id.'/odobri', ['organization_id' => $org->id])->assertForbidden();
        $this->actingAs($admin)->post('/platform/imenik/preuzimanje/'.$claim->id.'/odobri', ['organization_id' => $org->id])->assertRedirect();

        $this->assertSame('approved', DB::table('profile_claims')->where('id', $claim->id)->value('status'));
        $profile = DB::table('directory_profiles')->where('id', $id)->first();
        $this->assertSame($org->id, $profile->claimed_organization_id);
        $this->assertNotNull($profile->verified_at);
        $this->assertSame([], app(ProfileDirectory::class)->unclaimed()->all());
        $this->actingAs($admin)->post('/platform/imenik/preuzimanje/'.$claim->id.'/odobri', ['organization_id' => $org->id])->assertStatus(409);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'directory_profile.claim_approved', 'resource_id' => $claim->id]);
    }

    public function test_platform_admin_can_reject_claims_handle_requests_and_restore_a_removed_profile(): void
    {
        $id = $this->profile();
        $this->post('/profil/'.$id.'/preuzmi', ['contact_name' => 'A B', 'contact_email' => 'v@example.test', 'proof' => 'Direktor skole, poziv na javni broj']);
        $this->post('/profil/'.$id.'/ukloni', ['kind' => 'removal']);
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $claim = DB::table('profile_claims')->sole();
        $change = DB::table('profile_removal_requests')->sole();

        $this->actingAs($admin)->post('/platform/imenik/preuzimanje/'.$claim->id.'/odbij')->assertRedirect();
        $this->assertSame('rejected', DB::table('profile_claims')->where('id', $claim->id)->value('status'));
        $this->actingAs($admin)->post('/platform/imenik/profil/'.$id.'/vrati')->assertRedirect();
        $this->assertSame('published', DB::table('directory_profiles')->where('id', $id)->value('status'));
        $this->actingAs($admin)->post('/platform/imenik/uklanjanje/'.$change->id.'/gotovo')->assertRedirect();
        $this->assertSame('done', DB::table('profile_removal_requests')->where('id', $change->id)->value('status'));
    }

    public function test_profile_import_is_all_or_nothing_deduplicates_and_keeps_only_business_fields(): void
    {
        $profiles = app(ProfileDirectory::class);
        $ok = self::CSV_HEADER."Autoskola A,Tuzla,Tuzla,FBiH,Tuzlanski,Ulica 1,+387 35 111 222,info@a.example.test,https://a.example.test,B;C\nAutoskola A,Tuzla,,,,,,,,B\n";

        $this->assertSame(['imported' => 1, 'skipped' => 1, 'errors' => []], $profiles->import($ok));
        $row = DB::table('directory_profiles')->sole();
        $this->assertSame('{B,C}', $row->categories);

        $bad = $profiles->import(self::CSV_HEADER."Autoskola B,Zenica,,,,,,not-an-email,,B\n");
        $this->assertSame([['line' => 2, 'key' => 'email']], $bad['errors']);
        $this->assertSame(1, DB::table('directory_profiles')->count());
        $this->assertSame([['line' => 1, 'key' => 'header']], $profiles->import("name,city,jmbg\nA,B,123\n")['errors']);
    }

    public function test_content_report_form_stores_a_pending_report_and_validates(): void
    {
        $this->get('/prijavi-sadrzaj')->assertOk()->assertSee(__('profile.report_title'));
        $this->post('/prijavi-sadrzaj', ['kind' => 'copyright', 'reference' => '/student/testovi', 'message' => 'Ovo pitanje je preuzeto bez dozvole.', 'contact_email' => 'autor@example.test'])
            ->assertRedirect('/prijavi-sadrzaj');
        $this->post('/prijavi-sadrzaj', ['kind' => 'nesto', 'reference' => 'x', 'message' => 'kratko', 'contact_email' => 'x'])->assertSessionHasErrors(['kind', 'reference', 'message', 'contact_email']);

        $this->assertSame('pending', DB::table('content_reports')->sole()->status);
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $report = DB::table('content_reports')->sole();
        $this->actingAs($admin)->post('/platform/imenik/prijave/'.$report->id.'/gotovo')->assertRedirect();
        $this->assertSame('done', DB::table('content_reports')->sole()->status);
    }

    public function test_rls_public_role_reads_only_published_unclaimed_profiles_and_only_inserts_pending_requests(): void
    {
        $visible = $this->profile(['name' => 'Vidljiva']);
        $this->profile(['name' => 'Uklonjena', 'status' => 'removed']);
        $this->profile(['name' => 'Preuzeta', 'claimed_organization_id' => Organization::factory()->create()->id]);
        DB::table('profile_claims')->insert(['profile_id' => $visible, 'contact_name' => 'A', 'contact_email' => 'a@example.test', 'proof' => 'dokaz dokaz dokaz']);

        $result = $this->asRestrictedRole(function () use ($visible): array {
            $names = DB::table('directory_profiles')->pluck('name')->all();
            $claimsVisible = DB::table('profile_claims')->count();
            $attempt = function (callable $fn): int|bool {
                try {
                    return DB::transaction($fn) ?: 0;
                } catch (QueryException) {
                    return false;
                }
            };
            $insertPending = $attempt(fn () => DB::table('profile_claims')->insert(['profile_id' => $visible, 'contact_name' => 'B', 'contact_email' => 'b@example.test', 'proof' => 'dokaz dokaz dokaz']));
            $insertApproved = $attempt(fn () => DB::table('profile_claims')->insert(['profile_id' => $visible, 'contact_name' => 'C', 'contact_email' => 'c@example.test', 'proof' => 'dokaz dokaz dokaz', 'status' => 'approved']));
            $rename = $attempt(fn () => DB::table('directory_profiles')->where('id', $visible)->update(['name' => 'Hakovana']));
            $hideWithoutTicket = $attempt(fn () => DB::table('directory_profiles')->where('id', $visible)->update(['status' => 'removed']));
            $hide = $attempt(function () use ($visible) {
                DB::selectOne("select set_config('autoskola.profile_removal', ?, true)", [$visible]);

                return DB::table('directory_profiles')->where('id', $visible)->update(['status' => 'removed']);
            });
            $unremove = $attempt(fn () => DB::table('directory_profiles')->where('name', 'Uklonjena')->update(['status' => 'published']));
            $deleteClaims = DB::table('profile_claims')->delete();

            return compact('names', 'claimsVisible', 'insertPending', 'insertApproved', 'rename', 'hideWithoutTicket', 'hide', 'unremove', 'deleteClaims');
        });

        $this->assertSame(['Vidljiva'], $result['names']);
        $this->assertSame(0, $result['claimsVisible'], 'claims are never readable by the public');
        $this->assertTrue((bool) $result['insertPending']);
        $this->assertFalse($result['insertApproved'], 'a public caller cannot self-approve');
        $this->assertContains($result['rename'], [0, false], 'public cannot edit profile data');
        $this->assertContains($result['hideWithoutTicket'], [0, false], 'removal needs the per-profile ticket');
        $this->assertSame(1, $result['hide'], 'public removal of exactly that profile is allowed');
        $this->assertContains($result['unremove'], [0, false], 'public cannot restore a removed profile');
        $this->assertSame(0, $result['deleteClaims']);
    }
}
