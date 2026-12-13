<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningLessons;

use App\Domain\Learning\ContentStatus;
use App\Filament\Practice\Resources\LearningCourses\LearningCourseResource;
use App\Filament\Practice\Resources\LearningLessons\Pages\CreateLearningLesson;
use App\Filament\Practice\Resources\LearningLessons\Pages\EditLearningLesson;
use App\Filament\Practice\Resources\LearningLessons\Pages\ListLearningLessons;
use App\Filament\Practice\Support\ContentActions;
use App\Filament\Practice\Support\LessonBlocksField;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\LearningChapter;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Teme (lekcije teorije) sa blokovima sadrzaja. Izmjena sadrzaja podize verziju i vraca temu na nacrt; objava tek poslije strucnog pregleda
 * i bez oznake [PROVJERA]. Pocetni paket platforme je samo za citanje (kopira se kurs u skolu).
 */
final class LearningLessonResource extends PracticeResource
{
    protected static ?string $model = LearningLesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?string $slug = 'ucenje-teme';

    public static function getNavigationLabel(): string
    {
        return __('learning.lesson.nav');
    }

    public static function getModelLabel(): string
    {
        return __('learning.lesson.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('learning.lesson.nav');
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Model> $query */
        $query = LearningLesson::query()->with('course');

        return $query;
    }

    /** @return array<string, string> */
    private static function courseOptions(): array
    {
        $options = [];
        foreach (LearningCourse::query()->where('organization_id', app(TenantContext::class)->id())->orderBy('title')->get() as $course) {
            $options[$course->id] = $course->title;
        }

        return $options;
    }

    /** @return list<string> oblasti pitanja koje skola vec koristi (prijedlozi za povezivanje sa bankom pitanja) */
    private static function areaSuggestions(): array
    {
        /** @var list<string> $areas */
        $areas = DB::table('questions')->where('organization_id', app(TenantContext::class)->id())->distinct()->orderBy('area')->limit(60)->pluck('area')->map(fn (mixed $a): string => Cast::str($a))->all();

        return $areas;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make(fn (?LearningLesson $record): string => $record !== null && $record->needsVerification() ? (string) __('learning.lesson.needs_verification') : '')
                ->color('danger')->columnSpanFull()->visible(fn (?LearningLesson $record): bool => $record !== null && $record->needsVerification()),
            Select::make('course_id')->label(__('learning.lesson.course'))->options(fn (): array => self::courseOptions())->required()->live()->searchable(),
            Select::make('chapter_id')->label(__('learning.lesson.chapter'))->searchable()
                ->options(fn (Get $get): array => $get('course_id') ? LearningChapter::query()->where('organization_id', app(TenantContext::class)->id())->where('course_id', $get('course_id'))->orderBy('sort_order')->pluck('title', 'id')->all() : []),
            TextInput::make('title')->label(__('learning.fields.title'))->required()->maxLength(200)->columnSpanFull(),
            Textarea::make('summary')->label(__('learning.fields.summary'))->rows(2)->maxLength(1000)->columnSpanFull(),
            TextInput::make('estimated_minutes')->label(__('learning.lesson.minutes'))->numeric()->minValue(1)->maxValue(240),
            TextInput::make('sort_order')->label(__('learning.fields.sort_order'))->numeric()->default(0),
            TagsInput::make('question_areas')->label(__('learning.lesson.areas'))->helperText(__('learning.lesson.areas_hint'))->suggestions(fn (): array => self::areaSuggestions())->columnSpanFull(),
            Select::make('prerequisite_ids')->label(__('learning.lesson.prerequisites'))->multiple()->searchable()->helperText(__('learning.lesson.prerequisites_hint'))
                ->options(fn (Get $get, ?LearningLesson $record): array => $get('course_id')
                    ? LearningLesson::query()->where('organization_id', app(TenantContext::class)->id())->where('course_id', $get('course_id'))
                        ->when($record !== null, fn (Builder $q) => $q->where('id', '!=', $record?->id))->orderBy('sort_order')->pluck('title', 'id')->all() : [])
                ->columnSpanFull(),
            TextInput::make('simulator_scenario')->label(__('learning.lesson.simulator'))->helperText(__('learning.lesson.simulator_hint'))->maxLength(60)->regex('/^[a-z0-9._-]+$/')->columnSpanFull(),
            LessonBlocksField::make('blocks')->columnSpanFull(),
            Textarea::make('review_note')->label(__('learning.lesson.review_note'))->rows(2)->maxLength(2000)->columnSpanFull(),
            Section::make(__('learning.fields.translations'))->description(__('learning.fields.translations_hint'))->columnSpanFull()->collapsed()->schema([
                Tabs::make('translations')->tabs(array_map(
                    fn (string $locale, string $name): Tab => Tab::make($name)->schema([
                        TextInput::make('translations.'.$locale.'.title')->label(__('learning.fields.title'))->maxLength(200),
                        Textarea::make('translations.'.$locale.'.summary')->label(__('learning.fields.summary'))->rows(2)->maxLength(1000),
                        LessonBlocksField::make('translations.'.$locale.'.blocks')->collapsed(),
                    ]),
                    array_keys(LearningCourseResource::localeTabs()), array_values(LearningCourseResource::localeTabs()),
                )),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label(__('learning.fields.title'))->searchable()->wrap(),
            TextColumn::make('course.title')->label(__('learning.lesson.course'))->wrap(),
            TextColumn::make('status')->label(__('learning.fields.status'))->badge()
                ->formatStateUsing(fn (string $state): string => ContentStatus::from($state)->label())->color(fn (string $state): string => ContentStatus::from($state)->color()),
            TextColumn::make('version')->label(__('learning.lesson.version'))->prefix('v'),
            TextColumn::make('verification')->label(__('learning.lesson.verification'))->state(fn (LearningLesson $record): string => $record->needsVerification() ? (string) __('learning.lesson.verification_open') : '—')
                ->badge()->color(fn (LearningLesson $record): string => $record->needsVerification() ? 'danger' : 'gray'),
            TextColumn::make('source')->label(__('learning.fields.source'))->state(fn (LearningLesson $record): string => $record->organization_id === null ? __('learning.fields.platform') : __('learning.fields.school'))->toggleable(),
        ])->defaultSort('sort_order')->filters([
            SelectFilter::make('status')->label(__('learning.fields.status'))->options(ContentStatus::options())->default(null),
            SelectFilter::make('course_id')->label(__('learning.lesson.course'))->options(fn (): array => LearningCourse::query()->orderBy('title')->pluck('title', 'id')->all()),
        ])->recordActions([
            EditAction::make()->button()->visible(fn (LearningLesson $record): bool => $record->organization_id !== null),
            Action::make('preview')->label(__('learning.lesson.preview'))->icon(Heroicon::OutlinedEye)->modalSubmitAction(false)->modalCancelActionLabel(__('learning.lesson.close'))
                ->modalHeading(fn (LearningLesson $record): string => $record->title)->modalWidth('3xl')
                ->modalContent(fn (LearningLesson $record) => view('filament.practice.learning-preview', ['lesson' => $record])),
            ActionGroup::make(ContentActions::make()),
        ], position: RecordActionsPosition::BeforeColumns);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLearningLessons::route('/'),
            'create' => CreateLearningLesson::route('/create'),
            'edit' => EditLearningLesson::route('/{record}/edit'),
        ];
    }
}
