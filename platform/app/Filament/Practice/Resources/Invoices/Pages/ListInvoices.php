<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Invoices\Pages;

use App\Filament\Practice\Resources\Invoices\InvoiceResource;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('finance.export_invoices'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->schema([TextInput::make('year')->label(__('finance.year'))->required()->integer()->minValue(1900)->maxValue(2100)->default(today()->year)])
                ->action(fn (array $data) => redirect()->route('practice.reports.finance', ['kind' => 'invoices', 'year' => $data['year']])),
        ];
    }
}
