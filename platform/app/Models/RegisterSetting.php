<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Status odluke nadleznog organa o elektronskom vodjenju obrazaca (čl. 31 st. 2). Zadano: pending (NEPOTVRDJENO).
 * Sistem ne provjerava odluku; unos je tvrdnja skole i ne mijenja da je izlaz interna evidencija.
 *
 * @property string $organization_id
 * @property string $electronic_decision_status
 * @property string|null $decision_reference
 * @property int $class_hour_minutes
 */
final class RegisterSetting extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'electronic_decision_status', 'decision_reference', 'decided_on', 'class_hour_minutes'];

    /** @var array<string, mixed> */
    protected $attributes = ['electronic_decision_status' => 'pending', 'class_hour_minutes' => 45];

    protected function casts(): array
    {
        return ['decided_on' => 'date', 'class_hour_minutes' => 'integer'];
    }

    public static function forOrganization(string $organizationId): self
    {
        return self::query()->where('organization_id', $organizationId)->first() ?? new self(['organization_id' => $organizationId]);
    }
}
