<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Practice\Resources\Vehicles\Pages\ListVehicles;
use App\Models\Location;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\Authorization\Permission;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

final class VehicleFormTest extends DatabaseTestCase
{
    private function vehicle(string $expiry): Vehicle
    {
        $vehicle = new Vehicle(['registration_expiry' => $expiry]);
        $vehicle->registration_expiry = CarbonImmutable::parse($expiry);

        return $vehicle;
    }

    public function test_registration_warning_starts_thirty_days_before_expiry(): void
    {
        $today = CarbonImmutable::parse('2026-12-10');

        $this->assertFalse($this->vehicle('2027-01-10')->registrationNeedsAttention($today), '31 days left');
        $this->assertTrue($this->vehicle('2027-01-09')->registrationNeedsAttention($today), '30 days left');
        $this->assertTrue($this->vehicle('2026-12-11')->registrationNeedsAttention($today));
        $this->assertTrue($this->vehicle('2026-12-09')->registrationNeedsAttention($today), 'already expired');
        $this->assertFalse($this->vehicle('2027-01-09')->registrationExpired($today));
        $this->assertTrue($this->vehicle('2026-12-09')->registrationExpired($today));
        $this->assertFalse($this->vehicle('2026-12-10')->registrationExpired($today), 'valid through expiry day');
    }

    public function test_staff_creates_vehicle_with_service_fuel_and_registration(): void
    {
        $organization = Organization::factory()->create();
        $staff = User::factory()->create();
        $this->selectOrganization($organization->id);
        OrganizationMembership::create([
            'organization_id' => $organization->id, 'user_id' => $staff->id, 'role' => 'school_admin',
            'permissions' => array_column(Permission::cases(), 'value'),
        ]);
        $location = Location::create(['organization_id' => $organization->id, 'name' => 'Sarajevo']);

        Filament::setCurrentPanel('practice');
        $this->actingAs($staff);

        Livewire::test(ListVehicles::class)
            ->callAction(TestAction::make('create')->table(), [
                'location_id' => $location->id, 'license_plate' => 'A00-A-000', 'make' => 'Skoda', 'model' => 'Fabia',
                'category' => 'B', 'status' => 'active', 'registration_expiry' => today()->addDays(20)->toDateString(),
                'last_service_date' => today()->subMonths(5)->toDateString(), 'next_service_date' => today()->addMonth()->toDateString(),
                'service_cost' => 180.5, 'fuel_capacity' => 45, 'current_fuel' => 20, 'fuel_cost' => 99.9,
            ])
            ->assertHasNoFormErrors();

        $vehicle = Vehicle::query()->where('organization_id', $organization->id)->firstOrFail();
        $this->assertSame('180.50', $vehicle->service_cost);
        $this->assertSame('45.00', $vehicle->fuel_capacity);
        $this->assertSame('20.00', $vehicle->current_fuel);
        $this->assertNotNull($vehicle->next_service_date);
        $this->assertTrue($vehicle->registrationNeedsAttention());
    }

    public function test_new_vehicle_labels_exist_in_every_locale(): void
    {
        $keys = ['practice.fields.last_service_date', 'practice.fields.next_service_date', 'practice.fields.service_cost',
            'practice.fields.fuel_capacity', 'practice.fields.current_fuel', 'practice.fields.fuel_cost',
            'practice.vehicle.registration_warning', 'practice.vehicle.registration_expired', 'practice.vehicle.fuel_over_capacity'];

        foreach (['bs', 'sr', 'hr', 'sl', 'mk', 'en'] as $locale) {
            foreach ($keys as $key) {
                $this->assertTrue(trans()->hasForLocale($key, $locale), "$locale: $key");
            }
        }
    }
}
