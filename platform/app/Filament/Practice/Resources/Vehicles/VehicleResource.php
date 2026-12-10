<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Vehicles;

use App\Enums\LicenseCategory;
use App\Enums\VehicleStatus;
use App\Filament\Practice\Resources\Vehicles\Pages\ListVehicles;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Location;
use App\Models\Vehicle;
use BackedEnum;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VehicleResource extends PracticeResource
{
    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Fleet;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.vehicle.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.vehicle.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.vehicle.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('location_id', Location::class, 'name')->required(),
            TextInput::make('license_plate')->label(__('practice.fields.license_plate'))->required()->maxLength(30),
            TextInput::make('make')->label(__('practice.fields.make'))->required()->maxLength(80),
            TextInput::make('model')->label(__('practice.fields.model'))->required()->maxLength(80),
            static::choice('category', LicenseCategory::cases())->required()->default('B'),
            static::choice('status', VehicleStatus::cases(), 'practice.status')->required()->default('active'),
            DatePicker::make('registration_expiry')->label(__('practice.fields.registration_expiry'))->required(),
            DatePicker::make('inspection_expiry')->label(__('fleet.inspection_expiry')),
            DatePicker::make('insurance_expiry')->label(__('fleet.insurance_expiry')),
            TextInput::make('odometer_km')->label(__('fleet.odometer_km'))->integer()->minValue(0)->maxValue(9999999),
            TextInput::make('service_interval_km')->label(__('fleet.service_interval_km'))->integer()->minValue(1)->maxValue(1000000),
            TextInput::make('service_interval_days')->label(__('fleet.service_interval_days'))->integer()->minValue(1)->maxValue(3650),
            DatePicker::make('last_service_date')->label(__('practice.fields.last_service_date')),
            DatePicker::make('next_service_date')->label(__('practice.fields.next_service_date')),
            TextInput::make('service_cost')->label(__('practice.fields.service_cost'))->numeric()->minValue(0)->default(0)->required(),
            TextInput::make('fuel_capacity')->label(__('practice.fields.fuel_capacity'))->numeric()->minValue(0)->default(0)->required()
                ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if (is_numeric($get('current_fuel')) && is_numeric($value) && (float) $get('current_fuel') > (float) $value) {
                        $fail(trans('practice.vehicle.fuel_over_capacity'));
                    }
                }),
            TextInput::make('current_fuel')->label(__('practice.fields.current_fuel'))->numeric()->minValue(0)->default(0)->required(),
            TextInput::make('fuel_cost')->label(__('practice.fields.fuel_cost'))->numeric()->minValue(0)->default(0)->required(),
            Toggle::make('has_dual_controls')->label(__('practice.fields.has_dual_controls'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('license_plate')->label(__('practice.fields.license_plate')),
            TextColumn::make('make')->label(__('practice.fields.make')),
            TextColumn::make('model')->label(__('practice.fields.model')),
            TextColumn::make('category')->label(__('practice.fields.category')),
            TextColumn::make('registration_expiry')->label(__('practice.fields.registration_expiry'))->date('d.m.Y.')
                ->color(static fn (Vehicle $record): ?string => $record->registrationExpired() ? 'danger' : ($record->registrationNeedsAttention() ? 'warning' : null))
                ->icon(static fn (Vehicle $record): ?Heroicon => $record->registrationNeedsAttention() ? Heroicon::OutlinedExclamationTriangle : null)
                ->tooltip(static fn (Vehicle $record): ?string => $record->registrationExpired()
                    ? (string) __('practice.vehicle.registration_expired')
                    : ($record->registrationNeedsAttention() ? (string) __('practice.vehicle.registration_warning') : null)),
            TextColumn::make('next_service_date')->label(__('practice.fields.next_service_date'))->date('d.m.Y.')->placeholder('-'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicles::route('/'),
        ];
    }
}
