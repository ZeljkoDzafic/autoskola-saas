<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Students;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Student;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.student.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.student.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.student.plural');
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
            'index' => \App\Filament\Practice\Resources\Students\Pages\ListStudents::route('/'),
        ];
    }
}
