<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\InstructorAvailabilities;

use App\Filament\Practice\Resources\InstructorAvailabilities\Pages\ListInstructorAvailabilities;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Instructor;
use App\Models\InstructorAvailability;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class InstructorAvailabilityResource extends PracticeResource
{
    protected static ?string $model = InstructorAvailability::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?string $slug = 'raspolozivost-instruktora';

    public static function getNavigationLabel(): string
    {
        return __('selfbooking.availability.nav');
    }

    public static function getModelLabel(): string
    {
        return __('selfbooking.availability.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('selfbooking.availability.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('instructor_id', Instructor::class, 'display_name')->required(),
            Select::make('weekday')->label(__('selfbooking.availability.weekday'))->required()
                ->options(collect(range(1, 7))->mapWithKeys(fn (int $d): array => [$d => __('selfbooking.availability.weekdays.'.$d)])->all()),
            TimePicker::make('starts_time')->label(__('selfbooking.availability.starts_time'))->seconds(false)->required(),
            TimePicker::make('ends_time')->label(__('selfbooking.availability.ends_time'))->seconds(false)->required()->after('starts_time'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('instructor.display_name')->label(__('practice.fields.instructor_id')),
            TextColumn::make('weekday')->label(__('selfbooking.availability.weekday'))->formatStateUsing(fn ($state): string => __('selfbooking.availability.weekdays.'.$state)),
            TextColumn::make('starts_time')->label(__('selfbooking.availability.starts_time'))->time('H:i'),
            TextColumn::make('ends_time')->label(__('selfbooking.availability.ends_time'))->time('H:i'),
        ])->defaultSort('weekday');
    }

    public static function getPages(): array
    {
        return ['index' => ListInstructorAvailabilities::route('/')];
    }
}
