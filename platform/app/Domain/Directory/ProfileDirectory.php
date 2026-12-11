<?php

declare(strict_types=1);

namespace App\Domain\Directory;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Neprezeti javni profili skola (samo poslovni podaci: naziv, grad, adresa, javni kontakt skole, kategorije). Profil nije
 * verifikovan od skole i tako je oznacen. Zahtjev za uklanjanje se izvrsava ODMAH (profil nestaje iz javnog prikaza, bez prepreka),
 * a platforma ga naknadno pregleda. Preuzimanje je zahtjev koji platforma rucno provjerava; ovdje se nikome ne salje e-mail ni poruka.
 */
final class ProfileDirectory
{
    public const array IMPORT_HEADER = ['name', 'city', 'municipality', 'entity', 'canton', 'address', 'phone', 'email', 'website', 'categories'];

    public const int IMPORT_MAX_ROWS = 2000;

    /** @return Collection<int, \stdClass> */
    public function unclaimed(?string $city = null, ?string $category = null, ?string $query = null): Collection
    {
        $needle = $query === null ? '' : mb_strtolower(trim($query));
        $rows = DB::table('directory_profiles')->where('status', 'published')->whereNull('claimed_organization_id')
            ->when($city !== null && $city !== '', fn ($q) => $q->whereRaw('lower(city) = lower(?)', [$city]))
            ->when($needle !== '', fn ($q) => $q->whereRaw('lower(name) like ?', ['%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $needle).'%']))
            ->orderBy('city')->orderBy('name')
            ->get(['id', 'name', 'city', 'municipality', 'entity', 'canton', 'address', 'phone', 'email', 'website', 'categories']);

        return $rows->map(function (\stdClass $row): \stdClass {
            $row->categories = self::categories($row->categories ?? null);

            return $row;
        })->when($category !== null && $category !== '', fn (Collection $c) => $c->filter(fn (\stdClass $r): bool => in_array($category, is_array($r->categories) ? $r->categories : [], true)))->values();
    }

    /** @return list<string> */
    public function cities(): array
    {
        return array_values(DB::table('directory_profiles')->where('status', 'published')->whereNull('claimed_organization_id')
            ->distinct()->orderBy('city')->pluck('city')->filter(fn (mixed $c): bool => is_string($c))->all());
    }

    public function find(string $id): ?object
    {
        $row = DB::table('directory_profiles')->where('status', 'published')->whereNull('claimed_organization_id')->where('id', $id)->first();
        if ($row !== null) {
            $row->categories = self::categories($row->categories ?? null);
        }

        return $row;
    }

    /** @param array{contact_name: string, contact_email: string, contact_phone?: ?string, proof: string} $data */
    public function claim(string $profileId, array $data): void
    {
        abort_if($this->find($profileId) === null, 404);
        DB::table('profile_claims')->insert([
            'profile_id' => $profileId, 'contact_name' => $data['contact_name'], 'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'] ?? null, 'proof' => $data['proof'],
        ]);
        $this->audit('directory_profile.claim_requested', $profileId);
    }

    /** Uklanjanje ide bez prepreka: profil se odmah skriva; ispravka samo biljezi zahtjev. */
    public function requestChange(string $profileId, string $kind, ?string $email, ?string $message): void
    {
        abort_unless(in_array($kind, ['removal', 'correction'], true), 422);
        abort_if($this->find($profileId) === null, 404);
        DB::transaction(function () use ($profileId, $kind, $email, $message): void {
            // Politika dozvoljava prelaz u 'removed' samo za ovaj jedan profil i samo unutar ove transakcije.
            DB::selectOne("select set_config('autoskola.profile_removal', ?, true)", [$profileId]);
            DB::table('profile_removal_requests')->insert(['profile_id' => $profileId, 'kind' => $kind, 'contact_email' => $email, 'message' => $message]);
            if ($kind === 'removal') {
                DB::table('directory_profiles')->where('id', $profileId)->where('status', 'published')->update(['status' => 'removed', 'updated_at' => now()]);
            }
        });
        $this->audit('directory_profile.'.$kind.'_requested', $profileId);
    }

    /**
     * Uvoz profila iz CSV-a (admin alat; u repou nema seed podataka o skolama). Sve ili nista, samo poslovna polja, duplikat (naziv + grad) se preskace.
     *
     * @return array{imported: int, skipped: int, errors: list<array{line: int, key: string}>}
     */
    public function import(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        $header = str_getcsv((string) array_shift($lines), ',', '"', '');
        if (array_map(static fn (?string $h): string => strtolower(trim((string) $h)), $header) !== self::IMPORT_HEADER) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [['line' => 1, 'key' => 'header']]];
        }
        $rows = [];
        $errors = [];
        foreach ($lines as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            if (count($rows) >= self::IMPORT_MAX_ROWS) {
                $errors[] = ['line' => $i + 2, 'key' => 'too_many_rows'];
                break;
            }
            $cells = array_map(static fn (?string $c): string => trim((string) $c), array_pad(str_getcsv($line, ',', '"', ''), count(self::IMPORT_HEADER), ''));
            $row = array_combine(self::IMPORT_HEADER, array_slice($cells, 0, count(self::IMPORT_HEADER)));
            $key = match (true) {
                $row['name'] === '' || mb_strlen($row['name']) > 160 => 'name',
                $row['city'] === '' || mb_strlen($row['city']) > 80 => 'city',
                $row['email'] !== '' && filter_var($row['email'], FILTER_VALIDATE_EMAIL) === false => 'email',
                $row['website'] !== '' && preg_match('#^https?://#i', $row['website']) !== 1 => 'website',
                default => null,
            };
            if ($key !== null) {
                $errors[] = ['line' => $i + 2, 'key' => $key];

                continue;
            }
            $rows[] = $row;
        }
        if ($errors !== [] || $rows === []) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => $errors === [] ? [['line' => 0, 'key' => 'empty']] : $errors];
        }

        $imported = 0;
        $skipped = 0;
        DB::transaction(function () use ($rows, &$imported, &$skipped): void {
            // Uvoz je administrativna radnja (CLI ili platformski admin); upis u globalnu tabelu trazi platformski kontekst.
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");
            foreach ($rows as $row) {
                $cats = array_values(array_filter(array_map('trim', explode(';', strtoupper($row['categories'])))));
                $inserted = DB::table('directory_profiles')->insertOrIgnore([
                    'name' => $row['name'], 'city' => $row['city'], 'municipality' => $row['municipality'] ?: null, 'entity' => $row['entity'] ?: null,
                    'canton' => $row['canton'] ?: null, 'address' => $row['address'] ?: null, 'phone' => $row['phone'] ?: null,
                    'email' => $row['email'] ?: null, 'website' => $row['website'] ?: null,
                    'categories' => '{'.implode(',', array_map(fn (string $c): string => '"'.str_replace('"', '', $c).'"', $cats)).'}',
                ]);
                $inserted > 0 ? $imported++ : $skipped++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => []];
    }

    /** Odobrenje (platforma): profil se veze za postojecu organizaciju i prestaje biti nepreuzet. */
    public function approveClaim(string $claimId, string $organizationId, string $adminId): void
    {
        abort_if(Organization::query()->whereKey($organizationId)->doesntExist(), 422);
        DB::transaction(function () use ($claimId, $organizationId, $adminId): void {
            $claim = DB::table('profile_claims')->where('id', $claimId)->where('status', 'pending')->lockForUpdate()->first();
            abort_if($claim === null, 409);
            DB::table('profile_claims')->where('id', $claimId)->update(['status' => 'approved', 'organization_id' => $organizationId, 'decided_by' => $adminId, 'decided_at' => now()]);
            DB::table('directory_profiles')->where('id', $claim->profile_id)->update(['claimed_organization_id' => $organizationId, 'verified_at' => now(), 'updated_at' => now()]);
            DB::table('access_audit_logs')->insert([
                'actor_user_id' => $adminId, 'acting_organization_id' => $organizationId, 'action' => 'directory_profile.claim_approved',
                'resource_type' => 'profile_claim', 'resource_id' => $claimId,
            ]);
        });
    }

    public function rejectClaim(string $claimId, string $adminId): void
    {
        $updated = DB::table('profile_claims')->where('id', $claimId)->where('status', 'pending')
            ->update(['status' => 'rejected', 'decided_by' => $adminId, 'decided_at' => now()]);
        abort_if($updated === 0, 409);
        DB::table('access_audit_logs')->insert(['actor_user_id' => $adminId, 'action' => 'directory_profile.claim_rejected', 'resource_type' => 'profile_claim', 'resource_id' => $claimId]);
    }

    /** Vraca skriveni profil u javni prikaz (platforma, npr. pogresno uklanjanje). */
    public function restore(string $profileId, string $adminId): void
    {
        DB::table('directory_profiles')->where('id', $profileId)->where('status', 'removed')->update(['status' => 'published', 'updated_at' => now()]);
        DB::table('access_audit_logs')->insert(['actor_user_id' => $adminId, 'action' => 'directory_profile.restored', 'resource_type' => 'directory_profile', 'resource_id' => $profileId]);
    }

    private function audit(string $action, string $profileId): void
    {
        DB::table('access_audit_logs')->insert(['action' => $action, 'resource_type' => 'directory_profile', 'resource_id' => $profileId]);
    }

    /** @return list<string> */
    private static function categories(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '{}' || $raw === '') {
            return [];
        }

        return array_values(array_filter(array_map(fn (string $v): string => trim($v, '"'), explode(',', trim($raw, '{}')))));
    }
}
