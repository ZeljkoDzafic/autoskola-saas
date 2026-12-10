<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Pravila samozakazivanja jedne skole. Fail-closed: bez reda samozakazivanje je iskljuceno.
 *
 * @property string $id
 * @property string $organization_id
 * @property bool $self_booking_enabled
 * @property bool $requires_approval
 * @property int $min_notice_minutes
 * @property int $horizon_days
 * @property int $cancel_notice_hours
 * @property int $max_active_per_student
 * @property int $slot_minutes
 * @property bool $waitlist_enabled
 */
final class BookingSetting extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'self_booking_enabled', 'requires_approval', 'min_notice_minutes', 'horizon_days',
        'cancel_notice_hours', 'max_active_per_student', 'slot_minutes', 'waitlist_enabled',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'self_booking_enabled' => false, 'requires_approval' => false, 'min_notice_minutes' => 720, 'horizon_days' => 30,
        'cancel_notice_hours' => 24, 'max_active_per_student' => 3, 'slot_minutes' => 60, 'waitlist_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'self_booking_enabled' => 'boolean', 'requires_approval' => 'boolean', 'waitlist_enabled' => 'boolean',
            'min_notice_minutes' => 'integer', 'horizon_days' => 'integer', 'cancel_notice_hours' => 'integer',
            'max_active_per_student' => 'integer', 'slot_minutes' => 'integer',
        ];
    }

    public static function forOrganization(string $organizationId): self
    {
        return self::query()->where('organization_id', $organizationId)->first()
            ?? new self(['organization_id' => $organizationId]);
    }
}
