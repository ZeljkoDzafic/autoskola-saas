<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\PriceItems;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\PriceItems\Pages\ListPriceItems;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\PriceItem;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class PriceItemResource extends PracticeResource
{
    protected static ?string $model = PriceItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.price_item.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.price_item.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.price_item.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('code')->label(__('practice.fields.code'))->required()->maxLength(40)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('organization_id', app(TenantContext::class)->id())),
            TextInput::make('name')->label(__('practice.fields.name'))->required()->maxLength(160),
            static::choice('category', LicenseCategory::cases()),
            TextInput::make('amount')->label(__('practice.fields.amount'))->required()->numeric()->minValue(0)->maxValue(9999999999.99)->step('0.01'),
            static::choice('currency', ['BAM', 'EUR', 'RSD', 'MKD'])->required(),
            Toggle::make('active')->label(__('practice.fields.active'))->default(true),
            Toggle::make('show_public')->label(__('gallery.show_public'))->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('code')->label(__('practice.fields.code'))->searchable(),
            TextColumn::make('name')->label(__('practice.fields.name'))->searchable(),
            TextColumn::make('category')->label(__('practice.fields.category')),
            TextColumn::make('amount')->label(__('practice.fields.amount'))->formatStateUsing(
                fn (string $state, PriceItem $record): string => trim($state.' '.$record->currency),
            ),
            IconColumn::make('active')->label(__('practice.fields.active'))->boolean(),
            IconColumn::make('show_public')->label(__('gallery.price_col'))->boolean(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPriceItems::route('/'),
        ];
    }
}
