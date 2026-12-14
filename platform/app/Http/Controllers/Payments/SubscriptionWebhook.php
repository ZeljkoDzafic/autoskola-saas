<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payments;

use App\Domain\Payments\Gateway\PaymentGatewayException;
use App\Domain\Payments\SubscriptionPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /placanje/pretplata/{driver}/webhook - javan (bez sesije), potpis provajdera je jedina autorizacija. Fail-closed: nepoznat,
 * neaktivan ili driver bez webhooka -> 404; nevazeci potpis -> 400; sirova greska se nikad ne vraca. Duplikat (isti event id) ->
 * 200 bez nove aktivacije. Tijelo se cita sirovo (potpis je nad bajtovima).
 */
final class SubscriptionWebhook
{
    public function __invoke(Request $request, string $driver, SubscriptionPayments $payments): JsonResponse
    {
        $headers = [];
        foreach ($request->headers->all() as $name => $values) {
            $headers[strtolower($name)] = (string) ($values[0] ?? '');
        }
        $driver = strtolower($driver);

        try {
            $outcome = $payments->handleWebhook($driver, $request->getContent(), $headers);
        } catch (PaymentGatewayException $e) {
            Log::info('subscription_payment.webhook_rejected', ['driver' => $driver, 'reason' => $e->reason]);

            return match ($e->reason) {
                PaymentGatewayException::INVALID_SIGNATURE => response()->json(['status' => 'invalid'], 400),
                default => response()->json(['status' => 'not_found'], 404),
            };
        }

        return response()->json(['status' => $outcome]);
    }
}
