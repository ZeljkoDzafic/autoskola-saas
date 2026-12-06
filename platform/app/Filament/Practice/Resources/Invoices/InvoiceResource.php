<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Invoices;

use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Billing;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.invoice.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.invoice.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.invoice.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([])->statePath('data');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Practice\Resources\Invoices\Pages\ListInvoices::route('/'),
        ];
    }
}
