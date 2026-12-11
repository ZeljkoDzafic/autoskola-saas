<?php

declare(strict_types=1);

namespace Tests\Feature\Directory;

use App\Domain\Directory\SchoolGallery;
use App\Filament\Practice\Pages\SchoolProfile;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PriceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

final class GalleryAndPricesTest extends DatabaseTestCase
{
    use ProbesRls;

    private function png(int $w = 40, int $h = 30): string
    {
        $img = imagecreatetruecolor($w, $h);
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_gallery_image_is_reencoded_listed_and_served_publicly(): void
    {
        $school = Organization::factory()->create(['city' => 'Sarajevo']);
        $id = app(SchoolGallery::class)->add($school->id, $this->png(1700, 1000), 'Vozni park');

        $row = DB::table('school_gallery_images')->where('id', $id)->first();
        $this->assertSame('image/jpeg', $row->mime);
        $this->assertSame(SchoolGallery::MAX_EDGE, $row->width, 'longest edge is capped');
        $this->assertTrue(Storage::disk('local')->exists($row->path));

        $this->get('/skole/'.$school->id)->assertOk()->assertSee('Vozni park')->assertSee('/skole/'.$school->id.'/galerija/'.$id);
        $response = $this->get('/skole/'.$school->id.'/galerija/'.$id)->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith("\xFF\xD8", (string) $response->getContent());
    }

    public function test_non_images_oversize_and_over_limit_are_rejected(): void
    {
        $school = Organization::factory()->create();
        $gallery = app(SchoolGallery::class);

        foreach (['<?php echo 1;', 'GIF89a<script>alert(1)</script>'] as $junk) {
            try {
                $gallery->add($school->id, $junk);
                $this->fail('junk accepted');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('not_an_image', $e->getMessage());
            }
        }
        try {
            $gallery->add($school->id, str_repeat('a', SchoolGallery::MAX_UPLOAD_BYTES + 1));
            $this->fail('oversize accepted');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('too_large', $e->getMessage());
        }
        for ($i = 0; $i < SchoolGallery::MAX_IMAGES; $i++) {
            $gallery->add($school->id, $this->png());
        }
        $this->expectExceptionMessage('limit_reached');
        $gallery->add($school->id, $this->png());
    }

    public function test_inactive_school_image_is_404_and_foreign_image_id_is_404(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        $id = app(SchoolGallery::class)->add($a->id, $this->png());

        $this->get('/skole/'.$b->id.'/galerija/'.$id)->assertNotFound();
        DB::table('organizations')->where('id', $a->id)->update(['status' => 'suspended']);
        $this->get('/skole/'.$a->id.'/galerija/'.$id)->assertNotFound();
    }

    public function test_removing_an_image_deletes_row_and_file_but_only_for_the_owner_school(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        $id = app(SchoolGallery::class)->add($a->id, $this->png());
        $path = DB::table('school_gallery_images')->where('id', $id)->value('path');

        $this->assertFalse(app(SchoolGallery::class)->remove($b->id, $id));
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertTrue(app(SchoolGallery::class)->remove($a->id, $id));
        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertSame(0, DB::table('school_gallery_images')->count());
    }

    public function test_only_explicitly_public_active_prices_are_shown(): void
    {
        $school = Organization::factory()->create();
        $make = fn (string $code, string $name, array $extra = []) => PriceItem::withoutGlobalScopes()->create([
            'organization_id' => $school->id, 'code' => $code, 'name' => $name, 'category' => 'B', 'amount' => '850.00', 'currency' => 'BAM',
        ] + $extra);
        $this->selectOrganization($school->id);
        $make('A', 'Paket B javni', ['show_public' => true]);
        $make('B', 'Paket interni');
        $make('C', 'Paket neaktivan', ['show_public' => true, 'active' => false]);

        $this->get('/skole/'.$school->id)->assertOk()->assertSee('Paket B javni')->assertSee('850,00 BAM')
            ->assertDontSee('Paket interni')->assertDontSee('Paket neaktivan');
    }

    public function test_rls_isolates_gallery_writes_and_hides_non_public_prices_under_restricted_role(): void
    {
        $a = Organization::factory()->create();
        $b = Organization::factory()->create();
        $this->selectOrganization($a->id);
        PriceItem::withoutGlobalScopes()->create(['organization_id' => $a->id, 'code' => 'X', 'name' => 'Interni', 'amount' => '1', 'currency' => 'BAM']);
        PriceItem::withoutGlobalScopes()->create(['organization_id' => $a->id, 'code' => 'Y', 'name' => 'Javni', 'amount' => '2', 'currency' => 'BAM', 'show_public' => true]);

        $result = $this->asRestrictedRole(function () use ($a, $b): array {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $noContextPrices = DB::table('price_items')->pluck('name')->all();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $b->id]);
            $asB = DB::table('price_items')->pluck('name')->all();
            $blocked = false;
            DB::statement('SAVEPOINT s');
            try {
                DB::table('school_gallery_images')->insert(['organization_id' => $a->id, 'path' => 'x/y.jpg', 'mime' => 'image/jpeg', 'width' => 1, 'height' => 1, 'bytes' => 1]);
            } catch (\Throwable) {
                $blocked = true;
                DB::statement('ROLLBACK TO SAVEPOINT s');
            }

            return [$noContextPrices, $asB, $blocked];
        });

        $this->assertSame(['Javni'], $result[0], 'without tenant context only public prices are visible');
        $this->assertSame(['Javni'], $result[1], 'another tenant sees only public prices, never internal ones');
        $this->assertTrue($result[2], 'cross-tenant gallery insert is blocked by RLS');
    }

    public function test_owner_can_remove_gallery_image_from_panel_and_action_is_audited_but_instructor_cannot(): void
    {
        $school = Organization::factory()->create();
        $other = Organization::factory()->create();
        $mine = app(SchoolGallery::class)->add($school->id, $this->png());
        $foreign = app(SchoolGallery::class)->add($other->id, $this->png());
        $owner = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $school->id, 'user_id' => $owner->id, 'role' => 'owner', 'permissions' => []]);
        $instructor = User::factory()->create();
        OrganizationMembership::create(['organization_id' => $school->id, 'user_id' => $instructor->id, 'role' => 'instructor', 'permissions' => []]);

        $this->actingAs($owner)->withSession(['active_organization_id' => $school->id])->get('/practice/profil-skole')->assertOk()->assertSee('/galerija/'.$mine);
        $this->selectOrganization($school->id);
        Livewire::actingAs($owner)->test(SchoolProfile::class)->call('removeImage', $foreign)->call('removeImage', $mine);

        $this->assertDatabaseMissing('school_gallery_images', ['id' => $mine]);
        $this->assertDatabaseHas('school_gallery_images', ['id' => $foreign]);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'school.gallery_image_removed', 'resource_id' => $mine]);

        $this->actingAs($instructor)->withSession(['active_organization_id' => $school->id])->get('/practice/profil-skole')->assertForbidden();
    }
}
