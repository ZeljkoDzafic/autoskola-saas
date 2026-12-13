<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningAssignments;

use App\Domain\Learning\LearningAssignments;
use App\Domain\Learning\LearningScope;
use App\Filament\Practice\Resources\LearningAssignments\Pages\ListLearningAssignments;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\LearningAssignment;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\Student;
use App\Models\User;
use App\Support\Cast;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Obavezne teme koje skola dodjeljuje polazniku (cijela tema ili svi objavljeni sadrzaj kursa). */
final class LearningAssignmentResource extends PracticeResource
{
    protected static ?string $model = LearningAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'ucenje-obavezne-teme';

    public static function getNavigationLabel(): string
    {
        return __('learning.assign.nav');
    }

    public static function getModelLabel(): string
    {
        return __('learning.assign.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('learning.assign.nav');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['student', 'lesson']);
    }

    /** @return array<string, string> */
    public static function lessonOptions(): array
    {
        return LearningScope::publishedLessons()->with('course')->get()->mapWithKeys(fn (LearningLesson $l): array => [$l->id => $l->course->title.' · '.$l->title])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            self::tenantSelect('student_id', Student::class, 'full_name')->required(),
            Select::make('lesson_id')->label(__('learning.assign.lesson'))->options(fn (): array => self::lessonOptions())->searchable()->required(),
            DatePicker::make('due_on')->label(__('learning.assign.due_on')),
            TextInput::make('note')->label(__('learning.assign.note'))->maxLength(200),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('student.full_name')->label(__('practice.fields.student_id'))->searchable(['first_name', 'last_name']),
            TextColumn::make('lesson.title')->label(__('learning.assign.lesson'))->wrap(),
            TextColumn::make('due_on')->label(__('learning.assign.due_on'))->date('d.m.Y.')->sortable()->placeholder('—'),
            TextColumn::make('note')->label(__('learning.assign.note'))->limit(60)->toggleable(),
        ])->defaultSort('created_at', 'desc')->headerActions([
            CreateAction::make()->using(function (array $data): Model {
                $student = Student::query()->findOrFail(Cast::str($data['student_id'] ?? null));
                $lesson = LearningScope::publishedLessons()->findOrFail(Cast::str($data['lesson_id'] ?? null));
                $user = auth()->user();
                abort_unless($user instanceof User, 403);

                return app(LearningAssignments::class)->assign($student, $lesson, $user, isset($data['due_on']) ? CarbonImmutable::parse(Cast::str($data['due_on'])) : null, is_string($data['note'] ?? null) ? $data['note'] : null);
            }),
            Action::make('assignCourse')->label(__('learning.assign.course_action'))->icon(Heroicon::OutlinedRectangleStack)
                ->schema([
                    self::tenantSelect('student_id', Student::class, 'full_name')->required(),
                    Select::make('course_id')->label(__('learning.lesson.course'))->options(fn (): array => LearningScope::publishedCourses()->pluck('title', 'id')->all())->required(),
                    DatePicker::make('due_on')->label(__('learning.assign.due_on')),
                ])->action(function (array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    $count = app(LearningAssignments::class)->assignCourse(
                        Student::query()->findOrFail(Cast::str($data['student_id'] ?? null)), LearningCourse::query()->findOrFail(Cast::str($data['course_id'] ?? null)), $user,
                        isset($data['due_on']) ? CarbonImmutable::parse(Cast::str($data['due_on'])) : null,
                    );
                    Notification::make()->success()->title(__('learning.assign.course_done', ['count' => $count]))->send();
                }),
        ])->recordActions([DeleteAction::make()->button()], position: RecordActionsPosition::BeforeColumns);
    }

    public static function getPages(): array
    {
        return ['index' => ListLearningAssignments::route('/')];
    }
}
