<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\QuestionBanks;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\QuestionBanks\Pages\ListQuestionBanks;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\QuestionBank;
use BackedEnum;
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
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)->columns([
            TextColumn::make('name')->label(__('training.name'))->weight('semibold'),
            TextColumn::make('category')->label(__('practice.fields.category')),
            IconColumn::make('is_active')->label(__('practice.fields.active'))->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionBanks::route('/')];
    }
}
