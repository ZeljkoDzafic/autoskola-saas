<?php

declare(strict_types=1);

namespace App\Filament\Shared\Pages;

use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

/**
 * Profil u panelima: korisnik sam ukljucuje ili iskljucuje dvostepenu prijavu (kod na e-mail).
 * Polja imena, e-pošte i lozinke iz Filamentove stranice se ne nude: nalog nema kolonu `name`,
 * lozinka je `password_hash`, a promjena e-pošte ide kroz podršku.
 */
class Profile extends EditProfile
{
    public function content(Schema $schema): Schema
    {
        return $schema->components(Arr::wrap($this->getMultiFactorAuthenticationContentComponent()));
    }
}
