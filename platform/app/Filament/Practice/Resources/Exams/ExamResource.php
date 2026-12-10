<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Exams;

use App\Enums\ExamStatus;
use App\Enums\ExamType;
use App\Filament\Practice\Resources\Exams\Pages\ListExams;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Filament\Shared\Support\StatusTone;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExamResource extends PracticeResource
{
    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencil;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.exam.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.exam.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.exam.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('enrollment_id', Enrollment::class, 'id')->required(),
            static::tenantSelect('instructor_id', Instructor::class, 'display_name'),
            static::tenantSelect('vehicle_id', Vehicle::class, 'license_plate'),
            static::choice('exam_type', ExamType::cases(), 'portal.exam_type')->required()->default('theory'),
            static::choice('exam_status', ExamStatus::cases(), 'portal.status')->required()->default('scheduled'),
            DateTimePicker::make('scheduled_at')->label(__('practice.fields.scheduled_at'))->required()->seconds(false),
            DateTimePicker::make('taken_at')->label(__('practice.fields.taken_at'))->seconds(false),
            TextInput::make('score')->label(__('practice.fields.score'))->integer()->minValue(0)->lte('max_score'),
            TextInput::make('max_score')->label(__('practice.fields.max_score'))->integer()->minValue(1)->requiredWith('score'),
            Toggle::make('certificate_issued')->label(__('practice.fields.certificate_issued'))->default(false),
            Textarea::make('result_notes')->label(__('practice.fields.result_notes'))->maxLength(4000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('exam_type')->label(__('practice.fields.exam_type'))->formatStateUsing(fn (BackedEnum $state): string => __('portal.exam_type.'.$state->value)),
            TextColumn::make('exam_status')->label(__('practice.fields.exam_status'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))->formatStateUsing(fn (BackedEnum $state): string => __('portal.status.'.$state->value)),
            TextColumn::make('scheduled_at')->label(__('practice.fields.scheduled_at'))->dateTime('d.m.Y. H:i'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExams::route('/'),
        ];
    }
}
