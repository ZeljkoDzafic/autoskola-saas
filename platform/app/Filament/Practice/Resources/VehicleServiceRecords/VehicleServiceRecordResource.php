<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\VehicleServiceRecords;

use App\Filament\Practice\Resources\VehicleServiceRecords\Pages\ListVehicleServiceRecords;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Vehicle;
use App\Models\VehicleServiceRecord;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VehicleServiceRecordResource extends PracticeResource
{
    protected static ?string $model = VehicleServiceRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrench;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Fleet;

    protected static ?string $slug = 'servisi-vozila';

    public static function getNavigationLabel(): string
    {
        return __('fleet.service.nav');
    }

    public static function getModelLabel(): string
    {
        return __('fleet.service.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('fleet.service.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('vehicle_id', Vehicle::class, 'license_plate')->required(),
            DatePicker::make('serviced_on')->label(__('fleet.date'))->required()->default(today()),
            TextInput::make('odometer_km')->label(__('fleet.odometer_km'))->integer()->minValue(0)->maxValue(9999999),
            Textarea::make('description')->label(__('fleet.description'))->maxLength(2000)->columnSpanFull(),
            TextInput::make('cost')->label(__('fleet.cost'))->numeric()->minValue(0)->default(0)->required(),
            TextInput::make('currency')->label(__('fleet.currency'))->required()->length(3)->default('BAM')->dehydrateStateUsing(fn (string $state): string => strtoupper($state)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('serviced_on')->label(__('fleet.date'))->date('d.m.Y.')->sortable(),
            TextColumn::make('vehicle.license_plate')->label(__('practice.fields.vehicle_id')),
            TextColumn::make('odometer_km')->label(__('fleet.odometer_km')),
            TextColumn::make('description')->label(__('fleet.description'))->limit(40)->placeholder('-'),
            TextColumn::make('cost')->label(__('fleet.cost'))->suffix(fn (): string => ' '.$record->currency),
        ])->defaultSort('serviced_on', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListVehicleServiceRecords::route('/')];
    }
}
