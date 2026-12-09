<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Invoices\Pages;

use App\Filament\Practice\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ListRecords;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;
}
