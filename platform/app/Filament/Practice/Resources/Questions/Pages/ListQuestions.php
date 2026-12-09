<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Questions\Pages;

use App\Filament\Practice\Resources\Questions\QuestionResource;
use Filament\Resources\Pages\ListRecords;

final class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;
}
