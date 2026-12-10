<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $vehicle_id
 * @property string $cost
 * @property string $currency
 */
final class VehicleFuelRecord extends Model
{
    use BelongsToTenant, HasUuids;

    protected $table = 'vehicle_fuel_records';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'vehicle_id', 'filled_on', 'odometer_km', 'liters', 'cost', 'currency'];

    protected static function booted(): void
    {
        self::created(function (self $record): void {
            if ($record->odometer_km === null) {
                return;
            }
            Vehicle::query()->where('organization_id', $record->organization_id)->whereKey($record->vehicle_id)
                ->where(fn ($q) => $q->whereNull('odometer_km')->orWhere('odometer_km', '<', $record->odometer_km))
                ->update(['odometer_km' => $record->odometer_km]);
        });
    }

    protected function casts(): array
    {
        return ['filled_on' => 'date', 'cost' => 'decimal:2', 'liters' => 'decimal:2', 'odometer_km' => 'integer'];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
