<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payments;

use App\Domain\Payments\InvalidCallback;
use App\Domain\Payments\OnlinePayments;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\PaymentRejected;
use App\Domain\Payments\PaymentsDisabled;
use App\Models\Organization;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Javni callback (bez sesije). Tenant dolazi iz URL-a, ali se nista ne mijenja bez validnog potpisa; dupli callback = 200 bez nove uplate.
 */
final class MonriCallback
{
    public function __invoke(Request $request, string $organization, PaymentGateway $gateway, OnlinePayments $payments, TenantContext $tenant, SetsPostgresTenantVariable $postgres): JsonResponse
    {
        try {
            $result = $gateway->parseCallback($request->getContent(), $request->header('Authorization'));
        } catch (PaymentsDisabled) {
            return response()->json(['status' => 'disabled'], 404);
        } catch (InvalidCallback) {
            return response()->json(['status' => 'invalid'], 401);
        }

        abort_unless(Organization::query()->whereKey($organization)->where('status', 'active')->exists(), 404);

        try {
            $outcome = $tenant->runFor($organization, fn (): string => DB::transaction(function () use ($organization, $postgres, $payments, $result): string {
                $postgres->set($organization);

                return $payments->complete($organization, $result);
            }));
        } catch (PaymentRejected) {
            return response()->json(['status' => 'unknown_order'], 404);
        }

        return response()->json(['status' => $outcome]);
    }
}
