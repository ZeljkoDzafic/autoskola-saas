<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Exams;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Exam;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencil;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.exam.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.exam.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.exam.plural');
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
            'index' => \App\Filament\Practice\Resources\Exams\Pages\ListExams::route('/'),
        ];
    }
}
