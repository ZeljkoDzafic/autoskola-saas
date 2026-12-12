<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\ExamRequirementSettings\Pages;

use App\Filament\Practice\Resources\ExamRequirementSettings\ExamRequirementSettingResource;
use Filament\Resources\Pages\ListRecords;

class ListExamRequirementSettings extends ListRecords
{
    protected static string $resource = ExamRequirementSettingResource::class;
}
