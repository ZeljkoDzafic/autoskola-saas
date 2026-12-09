<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use App\Enums\LessonStatus;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\TheoryClass;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class SaveClass
{
    public function handle(Lesson|TheoryClass $record, array $data, Action $action): Lesson|TheoryClass
    {
        $organizationId = app(TenantContext::class)->id();
        abort_unless($organizationId !== null, 403);

        return DB::transaction(function () use ($record, $data, $organizationId, $action): Lesson|TheoryClass {
            DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['training-schedule:'.$organizationId]);

            if (! $record instanceof Lesson || $data['lesson_status'] !== LessonStatus::Cancelled->value) {
                $conflict = $this->findConflict($record, $data, $organizationId);
                if ($conflict !== null) {
                    Notification::make()->danger()->title(__('scheduling.'.$conflict))->send();
                    $action->halt(shouldRollBackDatabaseTransaction: true);
                }
            }

            $record->fill($data);
            $record->organization_id = $organizationId;
            $record->save();

            return $record;
        });
    }

    private function findConflict(Lesson|TheoryClass $record, array $data, string $organizationId): ?string
    {
        $withinWindow = static fn (Builder $query): Builder => $query
            ->where('organization_id', $organizationId)
            ->where('starts_at', '<', $data['ends_at'])
            ->where('ends_at', '>', $data['starts_at']);

        $lessons = $withinWindow(Lesson::query())
            ->where('lesson_status', '!=', LessonStatus::Cancelled->value);
        $theory = $withinWindow(TheoryClass::query());

        if ($record->exists) {
            if ($record instanceof Lesson) {
                $lessons->whereKeyNot($record->getKey());
            } else {
                $theory->whereKeyNot($record->getKey());
            }
        }

        if ((clone $lessons)->where('instructor_id', $data['instructor_id'])->exists()
            || $theory->where('instructor_id', $data['instructor_id'])->exists()) {
            return 'instructor_busy';
        }

        if ($record instanceof TheoryClass) {
            return null;
        }

        if ((clone $lessons)->where('vehicle_id', $data['vehicle_id'])->exists()) {
            return 'vehicle_busy';
        }

        $enrollment = Enrollment::query()->where('organization_id', $organizationId)->findOrFail($data['enrollment_id']);

        return $lessons->whereHas('enrollment', static fn (Builder $query): Builder => $query
            ->where('organization_id', $organizationId)
            ->where('student_id', $enrollment->student_id))->exists() ? 'student_busy' : null;
    }
}
