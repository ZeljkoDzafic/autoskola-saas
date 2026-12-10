<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Linking\LinkCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Telegram webhook (T-28). Vjerodostojnost: zaglavlje X-Telegram-Bot-Api-Secret-Token mora biti jednako secretu iz setWebhook-a
 * (hash_equals); bez kanala i secreta endpoint je 404. NEPOTVRDJENO prema zivom botu. Podrzano: `/start <kod>` (opt-in) i `/stop` (odjava).
 */
final class TelegramWebhook
{
    public function __invoke(Request $request, ChannelRegistry $channels, LinkCodes $links): JsonResponse
    {
        $channel = $channels->get('telegram');
        $secret = config('messaging.channels.telegram.webhook_secret');
        abort_unless($channel->isUsable() && is_string($secret) && $secret !== '', 404);

        $header = $request->header('X-Telegram-Bot-Api-Secret-Token');
        if (! is_string($header) || ! hash_equals($secret, $header)) {
            return response()->json(['ok' => false], 401);
        }

        $text = trim((string) $request->input('message.text', ''));
        $chatId = $request->input('message.chat.id');
        if (! is_int($chatId) && ! (is_string($chatId) && preg_match('/^-?\d{1,20}$/', $chatId) === 1)) {
            return response()->json(['ok' => true]);
        }
        $chatId = (string) $chatId;

        $reply = null;
        if (preg_match('#^/start(?:@\w+)?\s+(\S{1,64})$#', $text, $m) === 1) {
            $reply = $links->consume($m[1], 'telegram', $chatId) ? 'linked' : 'invalid';
        } elseif (preg_match('#^/stop(?:@\w+)?$#i', $text) === 1) {
            $links->optOutByAddress('telegram', $chatId);
            $reply = 'stopped';
        } elseif (preg_match('#^/start(?:@\w+)?$#', $text) === 1) {
            $reply = 'how_to';
        }

        if ($reply !== null) {
            try {
                $channel->send($chatId, (string) __('messaging.bot.'.$reply));
            } catch (Throwable) {
                // Odgovor korisniku je best-effort; webhook uvijek vraca 200 da Telegram ne ponavlja isporuku.
            }
        }

        return response()->json(['ok' => true]);
    }
}
