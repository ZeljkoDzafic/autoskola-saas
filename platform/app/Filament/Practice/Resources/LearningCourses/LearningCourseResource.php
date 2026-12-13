<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\LearningCourses;

use App\Domain\Learning\ContentStatus;
use App\Domain\Learning\CourseCloner;
use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\LearningCourses\Pages\CreateLearningCourse;
use App\Filament\Practice\Resources\LearningCourses\Pages\EditLearningCourse;
use App\Filament\Practice\Resources\LearningCourses\Pages\ListLearningCourses;
use App\Filament\Practice\Support\ContentActions;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\LearningCourse;
use App\Models\User;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Kursevi ucenja (teorija) po kategoriji. Skola vodi svoj sadrzaj; pocetni paket platforme se samo cita i moze se kopirati u skolu kao nacrt.
 * Neobjavljeno dok ne prodje strucni pregled (ContentWorkflow).
 */
final class LearningCourseResource extends PracticeResource
{
    protected static ?string $model = LearningCourse::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?string $slug = 'ucenje-kursevi';

    public static function getNavigationLabel(): string
    {
        return __('learning.course.nav');
    }

    public static function getModelLabel(): string
    {
        return __('learning.course.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('learning.course.nav');
    }

    /** Skolski kursevi i objavljeni globalni paket (RLS i scope modela); platformski se samo citaju. */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Model> $query */
        $query = LearningCourse::query();

        return $query;
    }

    /** @return array<string, string> */
    public static function localeTabs(): array
    {
        return ['bs' => 'Bosanski', 'hr' => 'Hrvatski', 'sl' => 'Slovenščina', 'mk' => 'Македонски', 'en' => 'English'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label(__('learning.fields.title'))->required()->maxLength(200),
            Select::make('category')->label(__('learning.fields.category'))->options(collect(LicenseCategory::cases())->mapWithKeys(fn (LicenseCategory $c): array => [$c->value => $c->value])->all())->required()->default('B'),
            Textarea::make('summary')->label(__('learning.fields.summary'))->rows(3)->maxLength(2000)->columnSpanFull(),
            TextInput::make('sort_order')->label(__('learning.fields.sort_order'))->numeric()->default(0),
            Section::make(__('learning.fields.chapters'))->columnSpanFull()->schema([
                Repeater::make('chapters')->relationship('chapters')->label(__('learning.fields.chapters'))->orderColumn('sort_order')->addActionLabel(__('learning.fields.add_chapter'))
                    ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => $data + ['organization_id' => app(TenantContext::class)->id(), 'slug' => Str::limit(Str::slug(Cast::str($data['title'] ?? 'poglavlje')), 70, '').'-'.Str::lower(Str::random(4))])
                    ->schema([
                        TextInput::make('title')->label(__('learning.fields.title'))->required()->maxLength(200),
                        Textarea::make('summary')->label(__('learning.fields.summary'))->rows(2)->maxLength(1000),
                    ])->itemLabel(fn (array $state): ?string => is_string($state['title'] ?? null) ? $state['title'] : null)->collapsible()->columnSpanFull(),
            ]),
            Section::make(__('learning.fields.translations'))->description(__('learning.fields.translations_hint'))->columnSpanFull()->collapsed()->schema([
                Tabs::make('translations')->tabs(array_map(
                    fn (string $locale, string $name): Tab => Tab::make($name)->schema([
                        TextInput::make('translations.'.$locale.'.title')->label(__('learning.fields.title'))->maxLength(200),
                        Textarea::make('translations.'.$locale.'.summary')->label(__('learning.fields.summary'))->rows(2)->maxLength(2000),
                    ]),
                    array_keys(self::localeTabs()), array_values(self::localeTabs()),
                )),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label(__('learning.fields.title'))->searchable()->wrap(),
            TextColumn::make('category')->label(__('learning.fields.category'))->badge(),
            TextColumn::make('status')->label(__('learning.fields.status'))->badge()
                ->formatStateUsing(fn (string $state): string => ContentStatus::from($state)->label())->color(fn (string $state): string => ContentStatus::from($state)->color()),
            TextColumn::make('source')->label(__('learning.fields.source'))->state(fn (LearningCourse $record): string => $record->organization_id === null ? __('learning.fields.platform') : __('learning.fields.school')),
            TextColumn::make('lessons_count')->label(__('learning.fields.lessons'))->counts('lessons'),
        ])->defaultSort('sort_order')->filters([
            SelectFilter::make('status')->label(__('learning.fields.status'))->options(ContentStatus::options()),
            SelectFilter::make('category')->label(__('learning.fields.category'))->options(collect(LicenseCategory::cases())->mapWithKeys(fn (LicenseCategory $c): array => [$c->value => $c->value])->all()),
        ])->recordActions([
            EditAction::make()->button()->visible(fn (LearningCourse $record): bool => $record->organization_id !== null),
            Action::make('clone')->label(__('learning.course.clone'))->icon(Heroicon::OutlinedDocumentDuplicate)->requiresConfirmation()->modalDescription(__('learning.course.clone_hint'))
                ->visible(fn (LearningCourse $record): bool => $record->organization_id === null)
                ->action(function (LearningCourse $record): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(CourseCloner::class)->clone($record, (string) app(TenantContext::class)->id(), $user);
                    Notification::make()->success()->title(__('learning.course.cloned'))->send();
                }),
            Action::make('copy_category')->label(__('learning.course.copy_category'))->icon(Heroicon::OutlinedSquare2Stack)->modalDescription(__('learning.course.copy_category_hint'))
                ->visible(fn (LearningCourse $record): bool => $record->status === ContentStatus::Published->value)
                ->schema([Select::make('category')->label(__('learning.fields.category'))->required()
                    ->options(collect(LicenseCategory::cases())->mapWithKeys(fn (LicenseCategory $c): array => [$c->value => $c->value])->all())])
                ->action(function (LearningCourse $record, array $data): void {
                    $user = auth()->user();
                    abort_unless($user instanceof User, 403);
                    app(CourseCloner::class)->clone($record, (string) app(TenantContext::class)->id(), $user, is_string($data['category'] ?? null) ? $data['category'] : null);
                    Notification::make()->success()->title(__('learning.course.cloned'))->send();
                }),
            ActionGroup::make(ContentActions::make()),
        ], position: RecordActionsPosition::BeforeColumns);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLearningCourses::route('/'),
            'create' => CreateLearningCourse::route('/create'),
            'edit' => EditLearningCourse::route('/{record}/edit'),
        ];
    }
}
