<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\TheoryAttendees;

use App\Filament\Shared\Support\StatusTone;
use App\Filament\Practice\Resources\TheoryAttendees\Pages\ListTheoryAttendees;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Student;
use App\Models\TheoryClass;
use App\Models\TheoryClassAttendee;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

final class TheoryAttendeeResource extends PracticeResource
{
    protected static ?string $model = TheoryClassAttendee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('practice.theory.registration');
    }

    public static function getPluralModelLabel(): string
    {
        return __('practice.theory.roster');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('theory_class_id', TheoryClass::class, 'title')->required()->disabledOn('edit'),
            self::tenantSelect('student_id', Student::class, 'full_name')->required()->disabledOn('edit'),
            self::choice('attendance_status', ['pending', 'present', 'absent', 'excused'], 'practice.attendance')->required()->default('pending'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return self::editable($table)
            ->columns([
                TextColumn::make('theoryClass.title')->label(__('practice.theory.class')),
                TextColumn::make('student.full_name')->label(__('practice.fields.student_id'))->weight('semibold'),
                TextColumn::make('attendance_status')->label(__('practice.fields.attendance_status'))
                    ->badge()->color(fn (mixed $state): string => StatusTone::color($state))
                    ->formatStateUsing(fn (string $state): string => __('practice.attendance.'.$state)),
            ])
            ->filters([
                SelectFilter::make('theory_class_id')->label(__('practice.theory.class'))->options(
                    fn (): array => TheoryClass::query()
                        ->where('organization_id', app(TenantContext::class)->id())
                        ->orderBy('starts_at')->pluck('title', 'id')->all(),
                ),
            ])
            ->headerActions([CreateAction::make()->using(static function (array $data, CreateAction $action): TheoryClassAttendee {
                $organizationId = app(TenantContext::class)->id();
                $class = TheoryClass::query()
                    ->where('organization_id', $organizationId)
                    ->lockForUpdate()
                    ->findOrFail($data['theory_class_id']);
                $attendees = $class->attendees()->where('organization_id', $organizationId);

                if ((clone $attendees)->where('student_id', $data['student_id'])->exists()) {
                    Notification::make()->danger()->title(__('practice.theory.duplicate'))->send();
                    $action->halt();
                }

                if ($attendees->count() >= $class->capacity) {
                    Notification::make()->danger()->title(__('practice.theory.full'))->send();
                    $action->halt();
                }

                return $attendees->create($data + ['organization_id' => $organizationId]);
            })]);
    }

    public static function getPages(): array
    {
        return ['index' => ListTheoryAttendees::route('/')];
    }
}
