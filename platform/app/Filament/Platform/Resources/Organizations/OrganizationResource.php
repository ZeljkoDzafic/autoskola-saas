<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\Organizations;

use App\Models\Organization;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationLabel(): string
    {
        return 'Organizations';
    }

    public static function getModelLabel(): string
    {
        return 'Organization';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Organizations';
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
            'index' => \App\Filament\Platform\Resources\Organizations\Pages\ListOrganizations::route('/'),
        ];
    }
}
