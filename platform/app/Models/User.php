<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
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
 * @property bool $email_verification_pending
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $app_authentication_secret
 * @property list<string>|null $app_authentication_recovery_codes
 * @property CarbonImmutable $created_at
 * @property-read Collection<int, OrganizationMembership> $organizationMemberships
 * @property-read Instructor|null $instructor
 */
class User extends Model implements AuthenticatableContract, AuthorizableContract, FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, HasName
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
            'email_verification_pending' => 'boolean',
            'email_verified_at' => 'immutable_datetime',
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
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

    /** TOTP (B3). Tajna i recovery kodovi nikad ne idu u audit ni log; audit nosi samo cinjenicu promjene. */
    public function hasAppAuthentication(): bool
    {
        return is_string($this->app_authentication_secret) && $this->app_authentication_secret !== '';
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[\SensitiveParameter] ?string $secret): void
    {
        $had = $this->hasAppAuthentication();
        $this->forceFill(['app_authentication_secret' => $secret])->save();
        if ($had !== $this->hasAppAuthentication()) {
            $this->auditSecondFactor($secret === null ? 'user.totp_disabled' : 'user.totp_enabled');
        }
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) $this->email;
    }

    /** @return list<string>|null heshirani recovery kodovi */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /** @param list<string>|null $codes */
    public function saveAppAuthenticationRecoveryCodes(#[\SensitiveParameter] ?array $codes): void
    {
        $before = $this->app_authentication_recovery_codes;
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
        if ($codes !== null && is_array($before) && count($codes) < count($before)) {
            $this->auditSecondFactor('user.totp_recovery_code_used');
        } elseif ($codes !== null && $before !== $codes && $this->hasAppAuthentication()) {
            $this->auditSecondFactor('user.totp_recovery_codes_issued');
        }
    }

    private function auditSecondFactor(string $action): void
    {
        $logger = app(AuditLogger::class);
        $logger->record(new AuditEvent(action: $action, resourceType: 'user', resourceId: (string) $this->id, actorUserId: auth()->id() !== null ? (string) auth()->id() : (string) $this->id));
        $logger->flush();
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
