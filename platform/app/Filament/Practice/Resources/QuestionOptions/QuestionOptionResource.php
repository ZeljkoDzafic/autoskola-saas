<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\QuestionOptions;

use App\Filament\Practice\Resources\QuestionOptions\Pages\ListQuestionOptions;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Question;
use App\Models\QuestionOption;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class QuestionOptionResource extends PracticeResource
{
    protected static ?string $model = QuestionOption::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('training.option');
    }

    public static function getPluralModelLabel(): string
    {
        return __('training.options');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('question_id', Question::class, 'question_text')->label(__('training.question'))->required()->disabledOn('edit'),
            TextInput::make('option_text')->label(__('training.option_text'))->required()->maxLength(1000),
            Toggle::make('is_correct')->label(__('training.is_correct')),
            TextInput::make('sort_order')->label(__('training.sort_order'))->required()->integer()->minValue(0)->maxValue(100)->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('question.question_text')->label(__('training.question'))->limit(80),
            TextColumn::make('option_text')->label(__('training.option_text'))->limit(100),
            IconColumn::make('is_correct')->label(__('training.is_correct'))->boolean(),
            TextColumn::make('sort_order')->label(__('training.sort_order')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionOptions::route('/')];
    }
}
