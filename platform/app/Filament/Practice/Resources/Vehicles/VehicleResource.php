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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVehicles::route('/'),
        ];
    }
}
