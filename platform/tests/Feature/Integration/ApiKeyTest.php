<?php

declare(strict_types=1);

namespace Tests\Feature\Integration;

use App\Domain\Integration\ApiKeyService;
use App\Models\ApiKey;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Support\Api\OpenApiContract;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class ApiKeyTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    /** @return array{0: ApiKey, 1: string} */
    private function key(array $scopes = ApiKeyService::SCOPES, int $days = 90, ?int $limit = null): array
    {
        $this->school();
        $issued = app(ApiKeyService::class)->issue('Partner', $scopes, $this->staff(), $days, $limit ?? 60);
        $this->selectOrganization($this->org->id);

        return [$issued['key'], $issued['secret']];
    }

    private function api(string $path, string $secret)
    {
        return $this->withHeader('Authorization', 'Bearer '.$secret)->getJson($path);
    }

    public function test_secret_is_shown_once_only_hash_is_stored_and_issue_is_audited_without_it(): void
    {
        [$key, $secret] = $this->key();
        $parts = explode('.', $secret);

        $this->assertSame('vzk', $parts[0]);
        $this->assertSame(hash('sha256', $parts[3]), $key->key_hash);
        $this->assertStringNotContainsString($parts[3], json_encode(DB::table('api_keys')->get(), JSON_THROW_ON_ERROR) ?: '');
        $this->assertStringNotContainsString($parts[3], json_encode(DB::table('access_audit_logs')->get(), JSON_THROW_ON_ERROR) ?: '');
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'api_key.created', 'resource_id' => $key->id]);
        $this->assertArrayNotHasKey('key_hash', $key->toArray());
    }

    public function test_valid_key_reads_lessons_without_student_names_and_scope_is_enforced(): void
    {
        [, $secret] = $this->key([ApiKeyService::SCOPE_LESSONS]);
        $instructor = $this->instructor('Amar');
        $vehicle = $this->vehicle();
        [$student, $enrollment] = $this->student();
        $student->forceFill(['first_name' => 'Tajna', 'last_name' => 'Osoba'])->save();
        $at = CarbonImmutable::now()->addDay()->setTime(10, 0);
        Lesson::create(['organization_id' => $this->org->id, 'enrollment_id' => $enrollment->id, 'instructor_id' => $instructor->id, 'vehicle_id' => $vehicle->id, 'starts_at' => $at, 'ends_at' => $at->addHour(), 'lesson_status' => 'scheduled']);

        $response = $this->api('/integration/lessons?from='.now()->toDateString().'&to='.now()->addDays(3)->toDateString(), $secret)->assertOk();
        $this->assertSame('Amar', $response->json('data.0.instructor'));
        $this->assertStringNotContainsString('Tajna', $response->getContent());
        $this->api('/integration/vehicles', $secret)->assertForbidden();
        $this->api('/integration/lessons?from=2027-01-01&to=2029-01-01', $secret)->assertStatus(422);
    }

    public function test_every_failure_is_the_same_401_and_keys_never_cross_schools(): void
    {
        [$key, $secret] = $this->key();
        [$org, $id, $s] = [explode('.', $secret)[1], explode('.', $secret)[2], explode('.', $secret)[3]];
        $other = Organization::factory()->create();

        $this->getJson('/integration/vehicles')->assertUnauthorized();
        $bodies = [
            $this->api('/integration/vehicles', 'vzk.'.$org.'.'.$id.'.'.str_repeat('a', 48))->assertUnauthorized()->getContent(),
            $this->api('/integration/vehicles', 'vzk.'.$other->id.'.'.$id.'.'.$s)->assertUnauthorized()->getContent(),
            $this->api('/integration/vehicles', 'garbage')->assertUnauthorized()->getContent(),
        ];
        $this->assertCount(1, array_unique($bodies));

        $this->selectOrganization($this->org->id);
        $key->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->api('/integration/vehicles', $secret)->assertUnauthorized();
    }

    public function test_rotation_keeps_old_key_for_grace_only_and_revocation_is_immediate_and_audited(): void
    {
        [$old, $secret] = $this->key();
        $service = app(ApiKeyService::class);
        $this->selectOrganization($this->org->id);
        $new = $service->rotate($old, $this->staff());
        $this->selectOrganization($this->org->id);

        $this->assertSame($old->id, $new['key']->rotated_from_id);
        $this->assertLessThanOrEqual(24 * 3600 + 5, $old->fresh()->expires_at->diffInSeconds(now()));
        $this->api('/integration/vehicles', $secret)->assertOk();
        $this->api('/integration/vehicles', $new['secret'])->assertOk();

        $service->revoke($new['key']->fresh(), $this->staff());
        $this->api('/integration/vehicles', $new['secret'])->assertUnauthorized();
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'api_key.rotated']);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'api_key.revoked']);
    }

    public function test_rate_limit_is_per_key_and_plan_without_api_access_is_forbidden(): void
    {
        [, $secret] = $this->key(limit: 2);
        $this->api('/integration/vehicles', $secret)->assertOk();
        $this->api('/integration/vehicles', $secret)->assertOk();
        $this->api('/integration/vehicles', $secret)->assertStatus(429)->assertHeader('Retry-After');

        config(['plans.unsubscribed_plan' => 'free']);
        [, $secret2] = $this->key();
        $this->api('/integration/vehicles', $secret2)->assertForbidden();
    }

    public function test_api_keys_are_tenant_isolated_under_restricted_role(): void
    {
        $this->key();
        $mine = $this->org->id;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('api_keys')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine]);

            return [$foreign, DB::table('api_keys')->count()];
        });
        $this->assertSame([0, 1], $counts);
        $this->assertNull(app(TenantContext::class)->id() === null ? 'x' : null);
    }

    public function test_openapi_contract_matches_routes_and_public_docs_and_served_copy(): void
    {
        $this->assertFileEquals(OpenApiContract::sourcePath(), OpenApiContract::servedPath());

        $documented = collect(OpenApiContract::operations())->map(fn (array $o): string => $o['method'].' '.OpenApiContract::normalize($o['path']))->sort()->values()->all();
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r): bool => str_starts_with($r->uri(), 'integration/') || str_starts_with($r->uri(), 'public/student/learning') || (str_starts_with($r->uri(), 'simulator/v1/') && ! str_contains($r->uri(), 'license')) || in_array($r->uri(), ['public/schools', 'public/student/deadlines', 'public/student/exam-readiness', 'public/student/review', 'public/student/skills', 'public/student/leaderboard'], true))
            ->map(fn ($r): string => strtolower($r->methods()[0]).' '.OpenApiContract::normalize('/'.$r->uri()))->sort()->values()->all();
        $this->assertNotEmpty($routes);
        $this->assertSame($routes, $documented, 'ugovor i rute integracionog API-ja moraju biti usklađeni u oba smjera');

        $page = $this->get('/api-docs')->assertOk();
        foreach (OpenApiContract::operations() as $op) {
            $page->assertSee('data-operation="'.$op['method'].' '.$op['path'].'"', false);
        }
        $this->get('/api-docs/openapi.yaml')->assertOk()->assertHeader('Content-Type', 'application/yaml; charset=utf-8');
    }

    public function test_api_keys_page_renders_for_school_admin(): void
    {
        $this->school();
        $owner = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $this->org->id, 'user_id' => $owner->id, 'role' => 'owner', 'permissions' => ['student.read', 'lesson.manage']]);

        $this->actingAs($owner)->withSession(['active_organization_id' => $this->org->id])->get('/practice/api-pristup')->assertOk()->assertSee(__('apikeys.title'));
    }
}
