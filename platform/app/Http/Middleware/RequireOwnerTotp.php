<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\OrganizationMembership;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * B3: kad security.owner_totp_required trazi, korisnik sa aktivnom rolom `owner` mora imati TOTP. Do podesavanja smije samo na profil
 * (gdje ga ukljucuje) i odjavu; sve ostalo u panelu skole se preusmjerava na profil.
 */
final class RequireOwnerTotp
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if (! (bool) config('security.owner_totp_required') || ! $user instanceof User || $user->hasAppAuthentication() || ! $this->isOwner($user)) {
            return $next($request);
        }

        $panel = Filament::getCurrentPanel();
        $profile = $panel?->getProfileUrl();
        $allowed = array_filter([$profile, $panel?->getLogoutUrl()]);
        if (in_array($request->url(), $allowed, true) || $request->routeIs('filament.*.auth.*') || $request->is('livewire/*')) {
            return $next($request);
        }

        return redirect()->to(is_string($profile) ? $profile : url('/'));
    }

    private function isOwner(User $user): bool
    {
        $today = now()->toDateString();

        return OrganizationMembership::query()->where('user_id', $user->id)->where('role', 'owner')->where('active_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', $today))->exists();
    }
}
