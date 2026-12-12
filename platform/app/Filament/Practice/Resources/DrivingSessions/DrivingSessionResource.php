<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\DrivingSessions;

use App\Domain\Driving\DrivingLog;
use App\Filament\Practice\Resources\DrivingSessions\Pages\ListDrivingSessions;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\DrivingSession;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Vehicle;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Voznja u stvarnom autu: datum, trajanje, instruktor, vozilo, rute i teme, ocjene vjestina 1-5, napomene i potpisi.
 * Zapis vezan za termin ne dodaje minute drugi put (termin ih vec nosi). Potpisan zapis se ne mijenja.
 */
class DrivingSessionResource extends PracticeResource
{
    protected static ?string $model = DrivingSession::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'voznje';

    public static function getNavigationLabel(): string
    {
        return __('simulator.driving.nav');
    }

    public static function getModelLabel(): string
    {
        return __('simulator.driving.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('simulator.driving.nav');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();
        if ($user !== null && InstructorScope::restricted($user)) {
            $query->where('instructor_id', InstructorScope::instructorId($user) ?? '00000000-0000-0000-0000-000000000000');
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $ratings = [];
        /** @var list<string> $skills */
        $skills = config()->array('simulator.skills', []);
        foreach ($skills as $skill) {
            $ratings[] = Select::make('skill_ratings.'.$skill)->label(__('simulator.skills.'.$skill))->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])->placeholder('-');
        }
        $topics = [];
        /** @var list<string> $topicKeys */
        $topicKeys = config()->array('simulator.driving_topics', []);
        foreach ($topicKeys as $topic) {
            $topics[$topic] = __('simulator.driving_topics.'.$topic);
        }

        return $schema->columns(2)->components([
            static::tenantSelect('student_id', Student::class, 'full_name')->required()->live(),
            static::tenantSelect('enrollment_id', Enrollment::class, 'category'),
            static::tenantSelect('instructor_id', Instructor::class, 'display_name')->required()
                ->default(fn (): ?string => ($user = auth()->user()) === null ? null : InstructorScope::instructorId($user)),
            static::tenantSelect('vehicle_id', Vehicle::class, 'license_plate'),
            DatePicker::make('driven_on')->label(__('simulator.driving.driven_on'))->required()->default(now())->maxDate(now()->addDay()),
            TextInput::make('duration_minutes')->label(__('simulator.driving.duration'))->integer()->minValue(1)->maxValue(600)->required(),
            Select::make('lesson_id')->label(__('simulator.driving.lesson'))->helperText(__('simulator.driving.lesson_hint'))->searchable()->columnSpanFull()
                ->options(function (Get $get): array {
                    $studentId = $get('student_id');
                    if (! is_string($studentId) || $studentId === '') {
                        return [];
                    }

                    return Lesson::query()->where('organization_id', app(TenantContext::class)->id())->where('lesson_status', 'completed')
                        ->whereHas('enrollment', fn ($q) => $q->where('student_id', $studentId))->orderByDesc('starts_at')->limit(50)->get()
                        ->mapWithKeys(fn (Lesson $l): array => [$l->id => $l->starts_at->format('d.m.Y. H:i')])->all();
                }),
            TextInput::make('route_notes')->label(__('simulator.driving.route'))->maxLength(300)->columnSpanFull(),
            CheckboxList::make('topics')->label(__('simulator.driving.topics'))->options($topics)->columns(4)->columnSpanFull(),
            Section::make(__('simulator.driving.skills'))->description(__('simulator.driving.skills_hint'))->columns(4)->columnSpanFull()->schema($ratings),
            Textarea::make('notes')->label(__('simulator.driving.notes'))->maxLength(1000)->columnSpanFull(),
            Text::make(__('simulator.driving.sign_note'))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('driven_on')->label(__('simulator.driving.driven_on'))->date('d.m.Y.')->sortable(),
            TextColumn::make('student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('instructor.display_name')->label(__('practice.fields.instructor_id'))->placeholder('-'),
            TextColumn::make('duration_minutes')->label(__('simulator.driving.duration')),
            TextColumn::make('average')->label(__('simulator.driving.average'))->state(fn (DrivingSession $record): string => $record->averageRating() === null ? '-' : $record->averageRating().' / 5'),
            TextColumn::make('lesson_id')->label(__('simulator.driving.lesson'))->formatStateUsing(fn (?string $state): string => $state === null ? '-' : '✓'),
            TextColumn::make('signed')->label(__('simulator.driving.signatures'))->badge()
                ->state(fn (DrivingSession $record): string => $record->student_signed_at !== null ? 'both' : ($record->isSigned() ? 'instructor' : 'none'))
                ->formatStateUsing(fn (string $state): string => (string) __('simulator.driving.sig_'.$state))
                ->color(fn (string $state): string => ['both' => 'success', 'instructor' => 'info', 'none' => 'warning'][$state]),
        ])->defaultSort('driven_on', 'desc')->pushRecordActions([
            Action::make('sign')->label(__('simulator.driving.sign'))->icon(Heroicon::OutlinedPencilSquare)->requiresConfirmation()->modalDescription(__('simulator.driving.sign_confirm'))
                ->visible(fn (DrivingSession $record): bool => ! $record->isSigned() && Gate::allows('update', $record))
                ->action(fn (DrivingSession $record) => app(DrivingLog::class)->signAsInstructor($record, auth()->user() ?? abort(403))),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDrivingSessions::route('/')];
    }
}
