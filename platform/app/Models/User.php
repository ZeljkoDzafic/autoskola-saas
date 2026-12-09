<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Login identitet. Globalna tabela, bez organization_id: jedan korisnik moze imati
 * clanstva u vise autoskola (organization_memberships).
 *
 * @property string $id
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $password_hash
 * @property string $locale
 * @property bool $mfa_required
 * @property bool $has_email_authentication
 * @property bool $is_platform_admin
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, OrganizationMembership> $organizationMemberships
 * @property-read Instructor|null $instructor
 */
class User extends Model implements AuthenticatableContract, AuthorizableContract, FilamentUser, HasEmailAuthentication, HasName
{
    use Authenticatable;
    use Authorizable;
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasUuids;
    use Notifiable;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $hidden = ['password_hash'];

    /** @var list<string> */
    protected $fillable = [
        'email', 'phone', 'password_hash', 'locale', 'mfa_required', 'is_platform_admin', 'has_email_authentication',
    ];

    protected function casts(): array
    {
        return [
            'mfa_required' => 'boolean',
            'has_email_authentication' => 'boolean',
            'is_platform_admin' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function getFilamentName(): string
    {
        return $this->email ?? $this->phone ?? 'Korisnik';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'practice' => $this->hasActiveOrganizationMembership(),
            'platform' => (bool) $this->is_platform_admin,
            default => false,
        };
    }

    public function hasActiveOrganizationMembership(): bool
    {
        $today = CarbonImmutable::now()->toDateString();

        return $this->organizationMemberships()
            ->where('role', '!=', 'student')
            ->where('active_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', $today))
            ->exists();
    }

    /**
     * Da li prijava van Filament panela (portal polaznika, API token) mora traziti jednokratni kod.
     * Sesija je zajednicka (`web` guard), pa bi nalog osoblja prijavljen samo lozinkom preko
     * portala polaznika inace usao i u panel mimo dvostepene prijave.
     */
    public function requiresLoginOtp(): bool
    {
        if ($this->mfa_required) {
            return true;
        }

        return (bool) config('security.staff_mfa_required')
            && ($this->is_platform_admin || $this->hasActiveOrganizationMembership());
    }

    public function hasEmailAuthentication(): bool
    {
        return $this->has_email_authentication === true;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->forceFill(['has_email_authentication' => $condition])->save();
    }

    public function getEmailAuthenticationEmail(): string
    {
        return (string) $this->email;
    }

    /** @return HasMany<OrganizationMembership, $this> */
    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    /** @return HasOne<Instructor, $this> */
    public function instructor(): HasOne
    {
        return $this->hasOne(Instructor::class);
    }
}
