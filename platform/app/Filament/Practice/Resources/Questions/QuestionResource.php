<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Questions;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\Questions\Pages\ListQuestions;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Question;
use App\Models\QuestionBank;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class QuestionResource extends PracticeResource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('training.question');
    }

    public static function getPluralModelLabel(): string
    {
        return __('training.questions');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('question_bank_id', QuestionBank::class, 'name')->label(__('training.bank'))->required(),
            self::choice('category', LicenseCategory::cases())->required()->default('B'),
            TextInput::make('area')->label(__('training.area'))->required()->maxLength(255),
            Textarea::make('question_text')->label(__('training.question_text'))->required()->maxLength(4000)->columnSpanFull(),
            TextInput::make('correct_answer')->label(__('training.correct'))->required()->maxLength(1000),
            Textarea::make('explanation')->label(__('training.explanation'))->maxLength(4000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('question_text')->label(__('training.question_text'))->limit(100),
            TextColumn::make('questionBank.name')->label(__('training.bank')),
            TextColumn::make('area')->label(__('training.area')),
            TextColumn::make('options_count')->label(__('training.options'))->counts('options'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestions::route('/')];
    }
}
