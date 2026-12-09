<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\QuestionOptions\Pages;

use App\Filament\Practice\Resources\QuestionOptions\QuestionOptionResource;
use Filament\Resources\Pages\ListRecords;

final class ListQuestionOptions extends ListRecords
{
    protected static string $resource = QuestionOptionResource::class;
}
