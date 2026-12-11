<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\QuestionBanks;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\QuestionBanks\Pages\ListQuestionBanks;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\QuestionBank;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class QuestionBankResource extends PracticeResource
{
    protected static ?string $model = QuestionBank::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('training.bank');
    }

    public static function getPluralModelLabel(): string
    {
        return __('training.banks');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label(__('training.name'))->required()->maxLength(255),
            self::choice('category', LicenseCategory::cases())->required()->default('B'),
            Textarea::make('description')->label(__('practice.fields.description'))->maxLength(4000),
            Toggle::make('is_active')->label(__('practice.fields.active'))->default(true),
            Select::make('source_type')->label(__('questionbank.fields.source_type'))->required()->default('school_own')
                ->options(collect(QuestionBank::SOURCE_TYPES)->mapWithKeys(fn (string $t): array => [$t => __('questionbank.types.'.$t)])->all())->live(),
            TextInput::make('source_name')->label(__('questionbank.fields.source_name'))->required()->maxLength(200)->helperText(__('questionbank.not_official')),
            TextInput::make('license_name')->label(__('questionbank.fields.license_name'))->maxLength(200)
                ->required(fn (callable $get): bool => $get('source_type') !== 'school_own'),
            TextInput::make('source_version')->label(__('questionbank.fields.source_version'))->maxLength(40),
            TextInput::make('exam_question_count')->label(__('questionbank.fields.exam_question_count'))->numeric()->minValue(5)->maxValue(100)->default(20)->required(),
            TextInput::make('exam_minutes')->label(__('questionbank.fields.exam_minutes'))->numeric()->minValue(1)->maxValue(180)->default(50)->required(),
            Toggle::make('allow_multiple_correct')->label(__('questionbank.fields.allow_multiple_correct'))->default(false)->helperText(__('questionbank.multiple_help')),
            Toggle::make('weighted_scoring')->label(__('questionbank.fields.weighted_scoring'))->default(false)->helperText(__('questionbank.weighted_help')),
            TextInput::make('pass_percent')->label(__('questionbank.fields.pass_percent'))->numeric()->minValue(50)->maxValue(100)->default(90)->required()->helperText(__('questionbank.exam_help')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('name')->label(__('training.name'))->weight('semibold'),
            TextColumn::make('category')->label(__('practice.fields.category')),
            TextColumn::make('source_type')->label(__('questionbank.fields.source_type'))->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'unspecified' ? __('questionbank.source.unspecified') : __('questionbank.types.'.$state))
                ->color(fn (string $state): string => $state === 'unspecified' ? 'warning' : 'gray'),
            TextColumn::make('source_name')->label(__('questionbank.fields.source_name'))->placeholder('-'),
            TextColumn::make('version')->label(__('questionbank.fields.version'))->prefix('v'),
            IconColumn::make('is_active')->label(__('practice.fields.active'))->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionBanks::route('/')];
    }
}
