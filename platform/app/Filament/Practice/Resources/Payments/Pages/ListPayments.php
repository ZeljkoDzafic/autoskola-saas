<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Payments\Pages;

use App\Filament\Practice\Resources\Payments\PaymentResource;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('finance.export_payments'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->schema([TextInput::make('year')->label(__('finance.year'))->required()->integer()->minValue(1900)->maxValue(2100)->default(today()->year)])
                ->action(fn (array $data) => redirect()->route('practice.reports.finance', ['kind' => 'payments', 'year' => $data['year']])),
        ];
    }
}
