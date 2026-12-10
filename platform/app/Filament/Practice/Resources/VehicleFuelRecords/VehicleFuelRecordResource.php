<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\VehicleFuelRecords;

use App\Filament\Practice\Resources\VehicleFuelRecords\Pages\ListVehicleFuelRecords;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Vehicle;
use App\Models\VehicleFuelRecord;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VehicleFuelRecordResource extends PracticeResource
{
    protected static ?string $model = VehicleFuelRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Fleet;

    protected static ?string $slug = 'gorivo-vozila';

    public static function getNavigationLabel(): string
    {
        return __('fleet.fuel.nav');
    }

    public static function getModelLabel(): string
    {
        return __('fleet.fuel.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('fleet.fuel.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('vehicle_id', Vehicle::class, 'license_plate')->required(),
            DatePicker::make('filled_on')->label(__('fleet.date'))->required()->default(today()),
            TextInput::make('odometer_km')->label(__('fleet.odometer_km'))->integer()->minValue(0)->maxValue(9999999),
            TextInput::make('liters')->label(__('fleet.liters'))->numeric()->minValue(0.01)->required(),
            TextInput::make('cost')->label(__('fleet.cost'))->numeric()->minValue(0)->default(0)->required(),
            TextInput::make('currency')->label(__('fleet.currency'))->required()->length(3)->default('BAM')->dehydrateStateUsing(fn (string $state): string => strtoupper($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('filled_on')->label(__('fleet.date'))->date('d.m.Y.')->sortable(),
            TextColumn::make('vehicle.license_plate')->label(__('practice.fields.vehicle_id')),
            TextColumn::make('odometer_km')->label(__('fleet.odometer_km')),
            TextColumn::make('liters')->label(__('fleet.liters')),
            TextColumn::make('cost')->label(__('fleet.cost'))->suffix(fn (): string => ' '.$record->currency),
        ])->defaultSort('filled_on', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListVehicleFuelRecords::route('/')];
    }
}
