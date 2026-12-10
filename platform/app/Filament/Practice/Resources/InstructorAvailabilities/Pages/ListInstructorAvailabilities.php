<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\InstructorAvailabilities\Pages;

use App\Filament\Practice\Resources\InstructorAvailabilities\InstructorAvailabilityResource;
use Filament\Resources\Pages\ListRecords;

class ListInstructorAvailabilities extends ListRecords
{
    protected static string $resource = InstructorAvailabilityResource::class;
}
