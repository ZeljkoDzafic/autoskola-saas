<?php

declare(strict_types=1);

namespace App\Support\Authorization;

use App\Models\User;

/**
 * Odluka da li je dvostepena prijava obavezna u panelu. Filament ovo cita i pri registraciji
 * ruta (nema korisnika), pa se koristi samo vec razrijesen korisnik `web` guarda — guard se ne
 * pravi ovdje jer bi to otvorilo sesiju.
 */
final class StaffMfa
{
    public static function required(): bool
    {
        $auth = auth();
        $user = $auth->hasResolvedGuards() && $auth->guard('web')->hasUser() ? $auth->guard('web')->user() : null;

        return $user instanceof User
            ? $user->requiresLoginOtp()
            : (bool) config('security.staff_mfa_required');
    }
}
