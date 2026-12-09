<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\QuestionBanks\Pages;

use App\Filament\Practice\Resources\QuestionBanks\QuestionBankResource;
use Filament\Resources\Pages\ListRecords;

final class ListQuestionBanks extends ListRecords
{
    protected static string $resource = QuestionBankResource::class;
}
