<?php

declare(strict_types=1);

namespace App\Http\Controllers\Platform;

use App\Domain\Platform\Operations;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ManageOperations
{
    public function issue(Request $request, Operations $ops)
    {
        abort_unless(Operations::allowed(), 403);
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'label' => ['required', 'string', 'max:100'],
            'days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $key = $ops->run(fn (): string => $this->createLicense(
            $ops, $data['organization_id'], $data['label'], CarbonImmutable::now()->addDays((int) $data['days']),
        ));

        return $this->showKey($key);
    }

    public function rotate(Operations $ops, string $organization, string $license)
    {
        $key = $ops->run(function () use ($ops, $organization, $license): string {
            $query = DB::table('simulator_licenses')->where('organization_id', $organization)->where('id', $license);
            $previous = (clone $query)->whereNull('revoked_at')->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_if($previous === null, 404);

            $query->update(['revoked_at' => now()]);
            $ops->audit('simulator.license_rotated', 'simulator_license', $license, $organization);

            return $this->createLicense($ops, $organization, $previous->label, CarbonImmutable::parse($previous->expires_at));
        });

        return $this->showKey($key);
    }

    public function revoke(Operations $ops, string $organization, string $license)
    {
        $ops->run(function () use ($ops, $organization, $license): void {
            $updated = DB::table('simulator_licenses')->where('organization_id', $organization)->where('id', $license)
                ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            abort_unless($updated === 1, 404);
            $ops->audit('simulator.license_revoked', 'simulator_license', $license, $organization);
        });

        return to_route('filament.platform.pages.operacije', status: 303);
    }

    public function publish(Request $request, Operations $ops)
    {
        abort_unless(Operations::allowed(), 403);
        $data = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'kind' => ['required', 'in:service,promotion'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'duration' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $ops->run(function () use ($data, $ops): void {
            $id = (string) Str::uuid();
            $now = CarbonImmutable::now();
            DB::table('platform_announcements')->insert([
                'id' => $id, 'organization_id' => $data['organization_id'], 'kind' => $data['kind'],
                'title' => $data['title'], 'body' => $data['body'], 'published_at' => $now,
                'expires_at' => $now->addDays((int) $data['duration']),
            ]);
            $ops->audit('platform.announcement_published', 'announcement', $id, $data['organization_id']);
        });

        return to_route('filament.platform.pages.operacije', status: 303);
    }

    public function withdraw(Operations $ops, string $organization, string $announcement)
    {
        $ops->run(function () use ($ops, $organization, $announcement): void {
            $updated = DB::table('platform_announcements')->where('organization_id', $organization)->where('id', $announcement)
                ->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
            abort_unless($updated === 1, 404);
            $ops->audit('platform.announcement_withdrawn', 'announcement', $announcement, $organization);
        });

        return to_route('filament.platform.pages.operacije', status: 303);
    }
    private function createLicense(Operations $ops, string $organization, string $label, CarbonImmutable $end): string
    {
        $now = CarbonImmutable::now();
        abort_unless($end->isAfter($now), 409);
        $id = (string) Str::uuid();
        $secret = bin2hex(random_bytes(32));
        DB::table('simulator_licenses')->insert([
            'id' => $id, 'organization_id' => $organization, 'label' => $label,
            'secret_hash' => hash('sha256', $secret), 'issued_at' => $now, 'expires_at' => $end,
        ]);
        $ops->audit('simulator.license_issued', 'simulator_license', $id, $organization);

        return $organization.'.'.$id.'.'.$secret;
    }

    private function showKey(string $key)
    {
        return response()->view('filament.platform.license-issued', ['key' => $key], headers: ['Cache-Control' => 'no-store, private']);
    }

}
