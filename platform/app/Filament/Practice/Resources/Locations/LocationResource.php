<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Locations;

use App\Filament\Practice\Resources\Locations\Pages\ListLocations;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Location;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LocationResource extends PracticeResource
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
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('practice.fields.name'))->required()->maxLength(255),
            TextInput::make('timezone')->label(__('practice.fields.timezone'))->required()->default(config('app.timezone'))->rule('timezone'),
            TextInput::make('address.street')->label(__('practice.fields.address.street'))->maxLength(255),
            TextInput::make('address.city')->label(__('practice.fields.address.city'))->maxLength(120),
            Toggle::make('active')->label(__('practice.fields.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('name')->label(__('practice.fields.name')),
            TextColumn::make('timezone')->label(__('practice.fields.timezone')),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
        ];
    }
}
