<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Instructors;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Instructor;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.instructor.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.instructor.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.instructor.plural');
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
            'index' => \App\Filament\Practice\Resources\Instructors\Pages\ListInstructors::route('/'),
        ];
    }
}
