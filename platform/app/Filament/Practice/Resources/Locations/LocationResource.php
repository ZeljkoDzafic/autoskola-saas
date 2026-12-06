<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Locations;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Location;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Fleet;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.location.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.location.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.location.plural');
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
            'index' => \App\Filament\Practice\Resources\Locations\Pages\ListLocations::route('/'),
        ];
    }
}
