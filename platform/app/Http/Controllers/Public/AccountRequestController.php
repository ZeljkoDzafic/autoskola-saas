<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Privacy\AccountRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Javni zahtjevi za brisanje/izvoz naloga (B1). Zahtjev uvijek vraca isti odgovor; GET na potpisanu vezu samo prikazuje stranicu,
 * a radnju izvrsava tek POST (zastita od skenera veza i prefetch-a).
 */
final class AccountRequestController
{
    private const array KINDS = ['brisanje' => 'erasure', 'izvoz' => 'export'];

    public function form(string $kind): Response
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return $this->page('privacy.request', ['kind' => self::KINDS[$kind], 'slug' => $kind]);
    }

    public function submit(Request $request, string $kind, AccountRequests $requests): Response
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        $requests->request(is_string($data['email']) ? $data['email'] : '', self::KINDS[$kind]);

        // Isti odgovor za svaku adresu: postojeci nalog, nepostojeci, osoblje, ogranicenje broja zahtjeva.
        return $this->page('privacy.requested', ['kind' => self::KINDS[$kind]]);
    }

    public function confirmPage(string $accountRequest, string $secret, AccountRequests $requests): Response
    {
        $kind = $requests->peek($accountRequest, $secret);

        return $kind === null ? $this->page('privacy.invalid', [], 410) : $this->page('privacy.confirm', ['kind' => $kind, 'days' => config()->integer('privacy.erasure_grace_days')]);
    }

    public function confirm(string $accountRequest, string $secret, AccountRequests $requests): Response
    {
        $result = $requests->confirm($accountRequest, $secret);
        if ($result === null) {
            return $this->page('privacy.invalid', [], 410);
        }
        if ($result['kind'] === 'export') {
            return response(json_encode($result['data'], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
                'Content-Type' => 'application/json; charset=utf-8', 'Content-Disposition' => 'attachment; filename="vozacka-podaci.json"',
                'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex',
            ]);
        }

        return $this->page('privacy.scheduled', ['date' => $result['scheduled_for']]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data, int $status = 200): Response
    {
        return response()->view($view, $data, $status)->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
