<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\SimulatorAssignments\Pages;

use App\Filament\Practice\Resources\SimulatorAssignments\SimulatorAssignmentResource;
use Filament\Resources\Pages\ListRecords;

class ListSimulatorAssignments extends ListRecords
{
    protected static string $resource = SimulatorAssignmentResource::class;
}
