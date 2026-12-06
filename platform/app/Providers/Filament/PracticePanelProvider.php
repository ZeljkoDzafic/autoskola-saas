<?php

namespace App\Providers\Filament;

use App\Filament\Practice\Resources\Locations\LocationResource;
use App\Filament\Practice\Resources\Instructors\InstructorResource;
use App\Filament\Practice\Resources\Vehicles\VehicleResource;
use App\Filament\Practice\Resources\Students\StudentResource;
use App\Filament\Practice\Resources\Enrollments\EnrollmentResource;
use App\Filament\Practice\Resources\Lessons\LessonResource;
use App\Filament\Practice\Resources\Exams\ExamResource;
use App\Filament\Practice\Resources\Invoices\InvoiceResource;
use Filament\Panel;
use Filament\PanelProvider;

class PracticePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('practice')
            ->path('practice')
            ->login()
            ->profile()
            ->resources([
                LocationResource::class,
                InstructorResource::class,
                VehicleResource::class,
                StudentResource::class,
                EnrollmentResource::class,
                LessonResource::class,
                ExamResource::class,
                InvoiceResource::class,
            ]);
    }
}
