<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Enrollments\Pages;

use App\Filament\Practice\Resources\Enrollments\EnrollmentResource;
use Filament\Resources\Pages\ListRecords;

class ListEnrollments extends ListRecords
{
    protected static string $resource = EnrollmentResource::class;
}
