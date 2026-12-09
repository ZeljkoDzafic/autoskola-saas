<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\TrainingAssignments;

use App\Filament\Practice\Resources\TrainingAssignments\Pages\ListTrainingAssignments;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\TheoryClass;
use App\Models\TrainingAssignment;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class TrainingAssignmentResource extends PracticeResource
{
    protected static ?string $model = TrainingAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('assignments.item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('assignments.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('theory_class_id', TheoryClass::class, 'title')->label(__('practice.theory.class'))->required()->disabledOn('edit'),
            TextInput::make('title')->label(__('training.name'))->required()->maxLength(140),
            Textarea::make('instructions')->label(__('assignments.instructions'))->required()->maxLength(8000)->columnSpanFull(),
            TextInput::make('material_url')->label(__('assignments.material'))->url()->rule('url:https')->maxLength(2000),
            DateTimePicker::make('due_at')->label(__('assignments.due'))->seconds(false),
            Toggle::make('published')->label(__('assignments.published')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('title')->label(__('training.name')),
            TextColumn::make('theoryClass.title')->label(__('practice.theory.class')),
            TextColumn::make('due_at')->label(__('assignments.due'))->dateTime('d.m.Y. H:i'),
            IconColumn::make('published')->label(__('assignments.published'))->boolean(),
            TextColumn::make('submissions_count')->label(__('assignments.submissions'))->counts('submissions'),
        ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListTrainingAssignments::route('/')];
    }
}
