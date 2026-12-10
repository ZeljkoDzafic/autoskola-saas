<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Linking\LinkCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Viber webhook (T-28). Potpis: zaglavlje X-Viber-Content-Signature = HMAC-SHA256(tijelo, auth_token) heksadecimalno (hash_equals).
 * Bez kanala ili sa lošim potpisom nista se ne obradjuje. NEPOTVRDJENO prema odobrenom Viber nalogu (Z3).
 * Dogadjaji: webhook (provjera), conversation_started sa `context` = kod (opt-in), message "STOP" i unsubscribed (odjava).
 */
final class ViberWebhook
{
    public function __invoke(Request $request, ChannelRegistry $channels, LinkCodes $links): JsonResponse
    {
        $channel = $channels->get('viber');
        abort_unless($channel->isUsable(), 404);

        $token = (string) config('messaging.channels.viber.auth_token');
        $signature = $request->header('X-Viber-Content-Signature');
        if (! is_string($signature) || ! hash_equals(hash_hmac('sha256', $request->getContent(), $token), strtolower($signature))) {
            return response()->json(['status' => 'invalid'], 401);
        }

        $event = (string) $request->input('event', '');
        $userId = $request->input('user.id', $request->input('user_id', $request->input('sender.id')));
        $userId = is_string($userId) && preg_match('/^[A-Za-z0-9+\/=_-]{1,100}$/', $userId) === 1 ? $userId : null;

        if ($userId !== null) {
            match (true) {
                $event === 'conversation_started' && is_string($context = $request->input('context')) => $links->consume($context, 'viber', $userId),
                $event === 'unsubscribed' => $links->optOutByAddress('viber', $userId),
                $event === 'message' && strtoupper(trim((string) $request->input('message.text', ''))) === 'STOP' => $links->optOutByAddress('viber', $userId),
                $event === 'message' && preg_match('/^START\s+(\S{1,64})$/i', trim((string) $request->input('message.text', '')), $m) === 1 => $links->consume($m[1], 'viber', $userId),
                default => null,
            };
        }

        return response()->json(['status' => 0, 'status_message' => 'ok']);
    }
}
