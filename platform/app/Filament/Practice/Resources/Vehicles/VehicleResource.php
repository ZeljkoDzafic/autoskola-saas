<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Vehicles;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCar;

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
        return $schema->components([])->statePath('data');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Practice\Resources\Vehicles\Pages\ListVehicles::route('/'),
        ];
    }
}
