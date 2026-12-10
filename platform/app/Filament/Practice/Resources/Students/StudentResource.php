<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Students;

use App\Filament\Practice\Resources\Students\Pages\ListStudents;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Http\Middleware\SetUiLocale;
use App\Models\Student;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class StudentResource extends PracticeResource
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
        return $schema->columns(2)->components([
            TextInput::make('first_name')->label(__('practice.fields.first_name'))->required()->maxLength(255),
            TextInput::make('last_name')->label(__('practice.fields.last_name'))->required()->maxLength(255),
            TextInput::make('email')->label(__('practice.fields.email'))->email()->maxLength(255),
            TextInput::make('phone')->label(__('practice.fields.phone'))->tel()->maxLength(50),
            DatePicker::make('date_of_birth')->label(__('practice.fields.date_of_birth'))->beforeOrEqual('today'),
            static::choice('locale', SetUiLocale::SUPPORTED)->required()->default(SetUiLocale::DEFAULT),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('first_name')->label(__('practice.fields.first_name')),
            TextColumn::make('last_name')->label(__('practice.fields.last_name')),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
        ];
    }
}
