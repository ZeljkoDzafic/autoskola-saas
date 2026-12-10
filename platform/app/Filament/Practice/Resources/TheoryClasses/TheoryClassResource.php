<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\TheoryClasses;

use App\Domain\Scheduling\SaveClass;
use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\TheoryAttendees\TheoryAttendeeResource;
use App\Filament\Practice\Resources\TheoryClasses\Pages\ListTheoryClasses;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Instructor;
use App\Models\Location;
use App\Models\TheoryClass;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use UnitEnum;

final class TheoryClassResource extends PracticeResource
{
    protected static ?string $model = TheoryClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('practice.theory.class');
    }

    public static function getPluralModelLabel(): string
    {
        return __('practice.theory.classes');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(__('practice.theory.title'))->required()->maxLength(255),
            self::choice('category', LicenseCategory::cases())->required()->default('B'),
            self::tenantSelect('instructor_id', Instructor::class, 'display_name')->required(),
            self::tenantSelect('location_id', Location::class, 'name')->required(),
            DateTimePicker::make('starts_at')->label(__('practice.fields.starts_at'))->required()->seconds(false),
            DateTimePicker::make('ends_at')->label(__('practice.fields.ends_at'))->required()->seconds(false)->after('starts_at'),
            TextInput::make('group_label')->label(__('registers.theory_group'))->maxLength(60),
            TextInput::make('capacity')->label(__('practice.theory.capacity'))->required()->integer()->minValue(1)->default(20),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)
            ->columns([
                TextColumn::make('title')->label(__('practice.theory.title'))->weight('semibold'),
                TextColumn::make('instructor.display_name')->label(__('practice.fields.instructor_id')),
                TextColumn::make('location.name')->label(__('practice.fields.location_id')),
                TextColumn::make('starts_at')->label(__('practice.fields.starts_at'))->dateTime('d.m.Y. H:i'),
                TextColumn::make('attendees_count')->label(__('practice.theory.registered'))->counts('attendees')->badge(),
                TextColumn::make('capacity')->label(__('practice.theory.capacity')),
            ])
            ->recordActions([
                EditAction::make()->button()->using(fn (TheoryClass $record, array $data, EditAction $action) => app(SaveClass::class)->handle($record, $data, $action)),
                Action::make('roster')
                    ->label(__('practice.theory.roster'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->url(fn (TheoryClass $record): string => TheoryAttendeeResource::getUrl('index', [
                        'tableFilters' => ['theory_class_id' => ['value' => $record->id]],
                    ])),
            ], position: RecordActionsPosition::BeforeColumns);
    }

    public static function getPages(): array
    {
        return ['index' => ListTheoryClasses::route('/')];
    }
}
