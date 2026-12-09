<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\TheoryAttendees\Pages;

use App\Filament\Practice\Resources\TheoryAttendees\TheoryAttendeeResource;
use Filament\Resources\Pages\ListRecords;

final class ListTheoryAttendees extends ListRecords
{
    protected static string $resource = TheoryAttendeeResource::class;
}
