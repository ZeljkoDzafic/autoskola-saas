<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\SchoolReviews\Pages;

use App\Filament\Platform\Resources\SchoolReviews\SchoolReviewResource;
use Filament\Resources\Pages\ListRecords;

class ListSchoolReviews extends ListRecords
{
    protected static string $resource = SchoolReviewResource::class;
}
