<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Questions;

use App\Domain\Training\QuestionPublication;
use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\Questions\Pages\ListQuestions;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Question;
use App\Models\QuestionBank;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
            TextInput::make('image')->label(__('questionbank.fields.image'))->maxLength(120)->regex('/^[a-z0-9][a-z0-9_-]*\.(svg|png)$/')
                ->helperText(__('questionbank.image_help')),
            TextInput::make('points')->label(__('questionbank.fields.points'))->numeric()->minValue(1)->maxValue(5)->default(1)->required(),
            Toggle::make('is_published')->label(__('questionbank.fields.is_published'))->default(true),
            Toggle::make('legal_review')->label(__('questionbank.fields.legal_review'))->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('question_text')->label(__('training.question_text'))->limit(100),
            TextColumn::make('questionBank.name')->label(__('training.bank')),
            TextColumn::make('area')->label(__('training.area')),
            TextColumn::make('options_count')->label(__('training.options'))->counts('options'),
            IconColumn::make('is_published')->label(__('questionbank.fields.is_published'))->boolean(),
            IconColumn::make('legal_review')->label(__('questionbank.fields.legal_review'))->boolean()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            TernaryFilter::make('is_published')->label(__('questionbank.fields.is_published')),
            TernaryFilter::make('legal_review')->label(__('questionbank.fields.legal_review')),
            Filter::make('pending_review')->label(__('questionbank.review.pending'))
                ->query(fn (Builder $query): Builder => $query->where('is_published', false)->whereNull('unpublished_at')),
        ])->recordActions([
            EditAction::make()->button(),
            Action::make('unpublish')->label(__('questionbank.takedown.action'))->color('danger')->requiresConfirmation()
                ->visible(fn (Question $record): bool => $record->is_published)
                ->action(function (Question $record, QuestionPublication $publication): void {
                    $publication->unpublish([$record]);
                }),
            Action::make('approve')->label(__('questionbank.review.approve'))->color('success')->requiresConfirmation()
                ->visible(fn (Question $record): bool => self::pendingReview($record))
                ->action(function (Question $record, QuestionPublication $publication): void {
                    $publication->republish([$record]);
                }),
            Action::make('republish')->label(__('questionbank.takedown.restore'))->color('gray')
                ->visible(fn (Question $record): bool => ! $record->is_published && ! self::pendingReview($record))
                ->action(function (Question $record, QuestionPublication $publication): void {
                    $publication->republish([$record]);
                }),
        ], position: RecordActionsPosition::BeforeColumns)->toolbarActions([
            BulkActionGroup::make([
                BulkAction::make('unpublishMany')->label(__('questionbank.takedown.action'))->color('danger')->requiresConfirmation()
                    ->action(function (Collection $records, QuestionPublication $publication): void {
                        /** @var list<Question> $list */
                        $list = array_values($records->all());
                        $publication->unpublish($list, 'bulk');
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('republishMany')->label(__('questionbank.takedown.restore'))->color('gray')
                    ->action(function (Collection $records, QuestionPublication $publication): void {
                        /** @var list<Question> $list */
                        $list = array_values($records->all());
                        $publication->republish($list);
                    })->deselectRecordsAfterCompletion(),
            ]),
        ]);
    }

    /** Neobjavljeno pitanje koje nikad nije skidano (npr. nacrt iz uvoza) ceka strucni pregled. */
    public static function pendingReview(Question $question): bool
    {
        return ! $question->is_published && $question->unpublished_at === null;
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestions::route('/')];
    }
}
