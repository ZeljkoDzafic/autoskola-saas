<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LessonRequests;

use App\Domain\Scheduling\SaveClass;
use App\Filament\Practice\Resources\LessonRequests\Pages\ListLessonRequests;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Filament\Shared\Support\StatusTone;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\LessonRequest;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class LessonRequestResource extends PracticeResource
{
    protected static ?string $model = LessonRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    public static function getModelLabel(): string
    {
        return __('booking.request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('booking.title');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('enrollment.student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('enrollment.category')->label(__('practice.fields.category')),
            TextColumn::make('starts_at')->label(__('practice.fields.starts_at'))->dateTime('d.m.Y. H:i'),
            TextColumn::make('ends_at')->label(__('practice.fields.ends_at'))->dateTime('d.m.Y. H:i'),
            TextColumn::make('status')->label(__('practice.fields.status'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))
                ->formatStateUsing(fn (string $state): string => __('booking.status.'.$state)),
        ])->defaultSort('created_at', 'desc')->recordActions([
            Action::make('approve')->label(__('booking.approve'))->button()
                ->authorize('update')
                ->visible(fn (LessonRequest $record): bool => $record->status === 'pending')
                ->schema([
                    self::tenantSelect('instructor_id', Instructor::class, 'display_name')->required(),
                    self::tenantSelect('vehicle_id', Vehicle::class, 'license_plate')->required(),
                ])
                ->action(static function (LessonRequest $record, array $data, Action $action): void {
                    $request = self::lockPending($record);
                    $organizationId = $request->organization_id;
                    $enrollment = Enrollment::query()->where('organization_id', $organizationId)
                        ->where('student_id', $request->student_id)->where('status', 'active')
                        ->lockForUpdate()->find($request->enrollment_id);
                    $vehicle = Vehicle::query()->where('organization_id', $organizationId)
                        ->where('status', 'active')->find($data['vehicle_id']);
                    $instructor = Instructor::query()->where('organization_id', $organizationId)
                        ->where('status', 'active')->find($data['instructor_id']);
                    if ($enrollment === null || $vehicle === null || $instructor === null
                        || $vehicle->category !== $enrollment->category || ! $request->starts_at->isFuture()) {
                        Notification::make()->danger()->title(__('booking.unavailable'))->send();
                        $action->halt();
                    }

                    $lesson = app(SaveClass::class)->handle(new Lesson, $data + [
                        'enrollment_id' => $enrollment->id, 'lesson_status' => 'scheduled',
                        'starts_at' => $request->starts_at, 'ends_at' => $request->ends_at,
                    ], $action);
                    $request->update([
                        'status' => 'approved', 'lesson_id' => $lesson->id,
                        'reviewed_at' => now(), 'reviewed_by' => auth()->id(),
                    ]);
                    Notification::make()->success()->title(__('booking.status.approved'))->send();
                }),
            Action::make('reject')->label(__('booking.reject'))->button()->color('gray')->requiresConfirmation()
                ->authorize('update')
                ->visible(fn (LessonRequest $record): bool => $record->status === 'pending')
                ->action(fn (LessonRequest $record): bool => self::lockPending($record)->update([
                    'status' => 'rejected', 'reviewed_at' => now(), 'reviewed_by' => auth()->id(),
                ])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLessonRequests::route('/')];
    }

    private static function lockPending(LessonRequest $record): LessonRequest
    {
        $request = LessonRequest::query()->where('organization_id', app(TenantContext::class)->id())
            ->lockForUpdate()->findOrFail($record->id);
        Gate::authorize('update', $request);
        abort_unless($request->status === 'pending', 409);

        return $request;
    }
}
