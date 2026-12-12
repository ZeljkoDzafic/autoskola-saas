<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningAssignments\Pages;

use App\Filament\Practice\Resources\LearningAssignments\LearningAssignmentResource;
use Filament\Resources\Pages\ListRecords;

class ListLearningAssignments extends ListRecords
{
    protected static string $resource = LearningAssignmentResource::class;
}
