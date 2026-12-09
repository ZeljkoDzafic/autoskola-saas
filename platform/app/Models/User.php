<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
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
 * @property bool $is_platform_admin
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, OrganizationMembership> $organizationMemberships
 * @property-read Instructor|null $instructor
 */
class User extends Model implements AuthenticatableContract, AuthorizableContract, FilamentUser, HasName
{
    use Authenticatable;
    use Authorizable;
    use HasApiTokens;
    use HasUuids;
    use Notifiable;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $hidden = ['password_hash'];

    /** @var list<string> */
    protected $fillable = [
        'email', 'phone', 'password_hash', 'locale', 'mfa_required', 'is_platform_admin',
    ];

    protected function casts(): array
    {
        return [
            'mfa_required' => 'boolean',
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

    private function hasActiveOrganizationMembership(): bool
    {
        $today = CarbonImmutable::now()->toDateString();

        return $this->organizationMemberships()
            ->where('role', '!=', 'student')
            ->where('active_from', '<=', $today)
            ->where(fn ($q) => $q->whereNull('active_until')->orWhere('active_until', '>=', $today))
            ->exists();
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
