<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Platform\Operations;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class VerifySimulatorLicense
{
    public function __invoke(Request $request, SetsPostgresTenantVariable $tenant, Operations $ops): JsonResponse
    {
        $key = $request->bearerToken();
        if ($key === null || strlen($key) !== 138) {
            return $this->denied();
        }
        [$organization, $id, $secret] = array_pad(explode('.', $key, 3), 3, '');
        if (! Str::isUuid($organization) || ! Str::isUuid($id) || ! ctype_xdigit($secret) || strlen($secret) !== 64) {
            return $this->denied();
        }

        $data = $request->validate([
            'installation_id' => ['required', 'uuid'],
            'version' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._+-]+$/D'],
        ]);

        return DB::transaction(function () use ($tenant, $ops, $organization, $id, $secret, $data): JsonResponse {
            $tenant->set($organization);
            $query = DB::table('simulator_licenses')->where('organization_id', $organization)->where('id', $id);
            $license = (clone $query)->lockForUpdate()->first();
            $now = CarbonImmutable::now();
            $installation = strtolower($data['installation_id']);

            if ($license === null || ! hash_equals($license->secret_hash, hash('sha256', $secret))) {
                return $this->denied();
            }

            $reason = match (true) {
                $license->revoked_at !== null => 'revoked',
                CarbonImmutable::parse($license->expires_at)->lessThanOrEqualTo($now) => 'expired',
                $license->installation_id !== null && $license->installation_id !== $installation => 'device_mismatch',
                default => null,
            };

            if ($reason !== null) {
                $query->update(['last_denied_at' => $now, 'last_denial_code' => $reason]);

                return $this->denied();
            }

            $query->update([
                'installation_id' => $installation, 'client_version' => $data['version'] ?? $license->client_version,
                'last_checked_at' => $now,
            ]);
            if ($license->installation_id === null) {
                $ops->audit('simulator.license_activated', 'simulator_license', $id, $organization);
            }

            $checkBy = $now->addMinutes(5)->min(CarbonImmutable::parse($license->expires_at));

            return response()->json(['valid' => true, 'check_again_by' => $checkBy->toIso8601String()], headers: ['Cache-Control' => 'no-store']);
        });
    }

    private function denied(): JsonResponse
    {
        return response()->json(['valid' => false], 403, ['Cache-Control' => 'no-store']);
    }
}
