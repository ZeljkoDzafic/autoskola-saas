<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Lessons;

use App\Filament\Shared\Support\StatusTone;
use App\Domain\Scheduling\SaveClass;
use App\Enums\LessonStatus;
use App\Filament\Practice\Resources\Lessons\Pages\ListLessons;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Vehicle;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use UnitEnum;

class LessonResource extends PracticeResource
{
    protected static ?string $model = Lesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.lesson.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.lesson.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.lesson.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('enrollment_id', Enrollment::class, 'id')->required(),
            static::tenantSelect('instructor_id', Instructor::class, 'display_name')->required(),
            static::tenantSelect('vehicle_id', Vehicle::class, 'license_plate')->required(),
            static::choice('lesson_status', LessonStatus::cases(), 'portal.status')->required()->default('scheduled'),
            DateTimePicker::make('starts_at')->label(__('practice.fields.starts_at'))->required()->seconds(false),
            DateTimePicker::make('ends_at')->label(__('practice.fields.ends_at'))->required()->seconds(false)->after('starts_at'),
            static::choice('attendance_status', ['pending', 'present', 'absent', 'excused'], 'practice.attendance')->required()->default('pending'),
            TextInput::make('training_unit')->label(__('registers.lesson.training_unit'))->maxLength(200)->columnSpanFull(),
            TextInput::make('km_start')->label(__('registers.lesson.km_start'))->integer()->minValue(0),
            TextInput::make('km_end')->label(__('registers.lesson.km_end'))->integer()->minValue(0)->gte('km_start'),
            Textarea::make('notes')->label(__('practice.fields.notes'))->maxLength(4000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->headerActions([CreateAction::make()->using(fn (array $data, CreateAction $action): Lesson => app(SaveClass::class)->handle(new Lesson, $data, $action))])->recordActions([Action::make('approve')->button()->color('success')->label(__('selfbooking.approve'))
            ->visible(fn (Lesson $record): bool => $record->lesson_status === LessonStatus::PendingApproval)
            ->authorize(fn (Lesson $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->action(function (Lesson $record): void {
                $record->forceFill(['lesson_status' => LessonStatus::Scheduled->value])->save();
                Notification::make()->success()->title(__('selfbooking.approved'))->send();
            }), EditAction::make()->button()->using(fn (Lesson $record, array $data, EditAction $action) => app(SaveClass::class)->handle($record, $data, $action))], position: RecordActionsPosition::BeforeColumns)->columns([
                TextColumn::make('enrollment.student.full_name')->label(__('practice.fields.student_id'))->weight('semibold'),
                TextColumn::make('instructor.display_name')->label(__('practice.fields.instructor_id')),
                TextColumn::make('vehicle.license_plate')->label(__('practice.fields.vehicle_id')),
                TextColumn::make('attendance_status')->label(__('practice.fields.attendance_status'))->badge()->color(fn (string $state): string => match ($state) {
                    'present' => 'success', 'absent' => 'danger', 'excused' => 'warning', default => 'gray'
                })->formatStateUsing(fn (string $state): string => __('practice.attendance.'.$state)),
                TextColumn::make('lesson_status')->label(__('practice.fields.lesson_status'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))->formatStateUsing(fn (BackedEnum $state): string => __('portal.status.'.$state->value)),
                TextColumn::make('starts_at')->label(__('practice.fields.starts_at'))->dateTime('d.m.Y. H:i'),
                TextColumn::make('ends_at')->label(__('practice.fields.ends_at'))->dateTime('d.m.Y. H:i'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLessons::route('/'),
        ];
    }
}
