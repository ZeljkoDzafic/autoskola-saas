<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Instructors;

use App\Filament\Shared\Support\StatusTone;
use App\Enums\InstructorStatus;
use App\Filament\Practice\Resources\Instructors\Pages\ListInstructors;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Instructor;
use App\Models\Location;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InstructorResource extends PracticeResource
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
        return $schema->columns(2)->components([
            TextInput::make('display_name')->label(__('practice.fields.display_name'))->required()->maxLength(255),
            static::tenantSelect('location_id', Location::class, 'name'),
            TextInput::make('email')->label(__('practice.fields.email'))->email()->maxLength(255),
            TextInput::make('phone')->label(__('practice.fields.phone'))->tel()->maxLength(50),
            TextInput::make('license_number')->label(__('practice.fields.license_number'))->maxLength(100),
            DatePicker::make('license_expires_on')->label(__('practice.fields.license_expires_on')),
            DatePicker::make('hired_on')->label(__('practice.fields.hired_on')),
            static::choice('status', InstructorStatus::cases(), 'practice.status')->required()->default('active'),
            Textarea::make('notes')->label(__('practice.fields.notes'))->maxLength(4000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('display_name')->label(__('practice.fields.display_name'))->weight('semibold')->description(fn (Instructor $record): ?string => $record->email),
            TextColumn::make('status')->label(__('practice.fields.status'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))->formatStateUsing(fn (string $state): string => __('practice.status.'.$state)),
            TextColumn::make('location.name')->label(__('practice.fields.location_id')),
            TextColumn::make('phone')->label(__('practice.fields.phone')),
            TextColumn::make('license_number')->label(__('practice.fields.license_number')),
            TextColumn::make('license_expires_on')->label(__('practice.fields.license_expires_on'))->date('d.m.Y.'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstructors::route('/'),
        ];
    }
}
