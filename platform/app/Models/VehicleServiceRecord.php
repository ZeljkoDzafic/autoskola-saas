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
final class VehicleServiceRecord extends Model
{
    use BelongsToTenant, HasUuids;

    protected $table = 'vehicle_service_records';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'vehicle_id', 'serviced_on', 'odometer_km', 'description', 'cost', 'currency'];

    protected static function booted(): void
    {
        // Servis azurira stanje vozila: zadnji servis (datum, km) i kilometrazu (nikad unazad).
        self::created(function (self $record): void {
            $vehicle = Vehicle::query()->where('organization_id', $record->organization_id)->whereKey($record->vehicle_id)->lockForUpdate()->first();
            if ($vehicle === null) {
                return;
            }
            if ($vehicle->last_service_date === null || $record->serviced_on->gte($vehicle->last_service_date)) {
                $vehicle->last_service_date = $record->serviced_on;
                $vehicle->last_service_km = $record->odometer_km ?? $vehicle->last_service_km;
            }
            if ($record->odometer_km !== null && $record->odometer_km > (int) $vehicle->odometer_km) {
                $vehicle->odometer_km = $record->odometer_km;
            }
            $vehicle->save();
        });
    }

    protected function casts(): array
    {
        return ['serviced_on' => 'date', 'cost' => 'decimal:2', 'odometer_km' => 'integer'];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
