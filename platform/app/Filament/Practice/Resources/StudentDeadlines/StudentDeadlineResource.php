<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\StudentDeadlines;

use App\Domain\Deadlines\DeadlineService;
use App\Filament\Practice\Resources\StudentDeadlines\Pages\ListStudentDeadlines;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Student;
use App\Models\StudentDeadline;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Rokovi polaznika (ljekarsko uvjerenje, upis, rokovi ispita...). Datume i tipove unosi skola; sistem ne tvrdi koliko vazi koji dokument.
 * Ne unositi zdravstvene podatke u biljesku: cuva se samo datum roka.
 */
class StudentDeadlineResource extends PracticeResource
{
    protected static ?string $model = StudentDeadline::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'rokovi-polaznika';

    public static function getNavigationLabel(): string
    {
        return __('smart.deadline.nav');
    }

    public static function getModelLabel(): string
    {
        return __('smart.deadline.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('smart.deadline.nav');
    }

    /** @return array<string, string> */
    public static function kindOptions(): array
    {
        $options = [];
        foreach ((array) config('reminders.deadlines.kinds', []) as $kind) {
            $options[Cast::str($kind)] = __('smart.deadline.kind.'.Cast::str($kind));
        }

        return $options;
    }

    /** @return array<string, string> predstojeci ispiti izabranog polaznika (rok vezan za ispit prati njegov datum) */
    public static function examOptions(string $studentId): array
    {
        $organizationId = app(TenantContext::class)->id();
        if ($studentId === '' || $organizationId === null) {
            return [];
        }
        $options = [];
        foreach (Exam::query()->where('organization_id', $organizationId)->where('student_id', $studentId)->where('exam_status', 'scheduled')->orderBy('scheduled_at')->limit(50)->get() as $exam) {
            $options[$exam->id] = $exam->scheduled_at->setTimezone(config()->string('app.timezone'))->format('d.m.Y. H:i').' - '.__('wave4.deadline.exam_type.'.$exam->exam_type->value);
        }

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('student_id', Student::class, 'full_name')->required(),
            static::tenantSelect('enrollment_id', Enrollment::class, 'category'),
            Select::make('kind')->label(__('smart.deadline.kind_label'))->options(static::kindOptions())->required()->default('other'),
            TextInput::make('label')->label(__('smart.deadline.custom_label'))->maxLength(80),
            Select::make('exam_id')->label(__('wave4.deadline.exam'))->helperText(__('wave4.deadline.exam_hint'))->live()->searchable()
                ->options(fn (Get $get): array => static::examOptions(Cast::str($get('student_id'))))->nullable(),
            DatePicker::make('due_on')->label(__('smart.deadline.due_on'))->required(fn (Get $get): bool => blank($get('exam_id')))->disabled(fn (Get $get): bool => filled($get('exam_id'))),
            TextInput::make('note')->label(__('smart.deadline.note'))->helperText(__('smart.deadline.note_hint'))->maxLength(200),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('due_on')->label(__('smart.deadline.due_on'))->date('d.m.Y.')->sortable(),
            TextColumn::make('student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('kind')->label(__('smart.deadline.kind_label'))->formatStateUsing(fn (StudentDeadline $record): string => $record->label ?: (string) __('smart.deadline.kind.'.$record->kind)),
            TextColumn::make('status')->label(__('smart.deadline.status_label'))->state(fn (StudentDeadline $record): string => (string) __('smart.deadline.status.'.DeadlineService::status($record)))
                ->badge()->color(fn (StudentDeadline $record): string => match (DeadlineService::status($record)) {
                    'expired' => 'danger', 'soon' => 'warning', 'done' => 'gray', default => 'success',
                }),
        ])->defaultSort('due_on')->filters([
            Filter::make('attention')->label(__('smart.deadline.filter_soon'))->default()
                ->query(fn (Builder $query): Builder => $query->whereNull('done_at')->where('due_on', '<=', today()->addDays(DeadlineService::warningDays())->toDateString())),
            SelectFilter::make('kind')->label(__('smart.deadline.kind_label'))->options(static::kindOptions()),
        ])->pushRecordActions([
            Action::make('done')->label(__('smart.deadline.mark_done'))->icon(Heroicon::OutlinedCheck)
                ->visible(fn (StudentDeadline $record): bool => $record->done_at === null)
                ->action(fn (StudentDeadline $record) => $record->update(['done_at' => now()])),
            Action::make('reopen')->label(__('smart.deadline.reopen'))->icon(Heroicon::OutlinedArrowUturnLeft)
                ->visible(fn (StudentDeadline $record): bool => $record->done_at !== null)
                ->action(fn (StudentDeadline $record) => $record->update(['done_at' => null])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStudentDeadlines::route('/')];
    }
}
