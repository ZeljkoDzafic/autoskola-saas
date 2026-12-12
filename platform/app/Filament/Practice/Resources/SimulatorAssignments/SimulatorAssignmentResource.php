<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\SimulatorAssignments;

use App\Domain\Simulator\ScenarioCatalog;
use App\Filament\Practice\Resources\SimulatorAssignments\Pages\ListSimulatorAssignments;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\SimulatorAssignment;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use UnitEnum;

/** Dodjela scenarija simulatora polazniku (instruktor ili skola). Polaznik vidi dodjelu u portalu; kokpit stanica je dobija kroz API. */
class SimulatorAssignmentResource extends PracticeResource
{
    protected static ?string $model = SimulatorAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'simulator-dodjele';

    public static function getNavigationLabel(): string
    {
        return __('simulator.assignments.nav');
    }

    public static function getModelLabel(): string
    {
        return __('simulator.assignments.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('simulator.assignments.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make(__('simulator.disclaimer'))->columnSpanFull(),
            static::tenantSelect('student_id', Student::class, 'full_name')->required(),
            Select::make('scenario_id')->label(__('simulator.assignments.scenario'))->required()->searchable()
                ->options(fn (): array => app(ScenarioCatalog::class)->active()->mapWithKeys(fn ($s): array => [$s->id => $s->title.' ('.$s->category.')'])->all())
                ->rules(fn (): array => ['bail', 'uuid', Rule::exists('simulator_scenarios', 'id')->where('organization_id', app(TenantContext::class)->id())->where('is_active', true)]),
            DatePicker::make('due_on')->label(__('simulator.due')),
            TextInput::make('required_passes')->label(__('simulator.assignments.required_passes'))->integer()->minValue(1)->maxValue(20)->default(1)->required(),
            TextInput::make('note')->label(__('simulator.assignments.note'))->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('created_at')->label(__('simulator.assignments.assigned_at'))->date('d.m.Y.')->sortable(),
            TextColumn::make('student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('scenario.title')->label(__('simulator.assignments.scenario')),
            TextColumn::make('due_on')->label(__('simulator.due'))->date('d.m.Y.')->placeholder('-'),
            TextColumn::make('progress')->label(__('simulator.assignments.progress'))->state(function (SimulatorAssignment $record): string {
                $passes = (int) DB::table('simulator_sessions')->where('organization_id', $record->organization_id)->where('student_id', $record->student_id)
                    ->where('scenario_id', $record->scenario_id)->where('passed', true)->where('received_at', '>=', $record->created_at)->count();

                return $passes.' / '.$record->required_passes;
            }),
            TextColumn::make('status')->label(__('simulator.assignments.status'))->badge()->formatStateUsing(fn (string $state): string => (string) __('simulator.assignments.status_'.$state))
                ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
        ])->defaultSort('created_at', 'desc')->pushRecordActions([
            Action::make('cancel')->label(__('simulator.assignments.cancel'))->icon(Heroicon::OutlinedXMark)->requiresConfirmation()
                ->visible(fn (SimulatorAssignment $record): bool => $record->status === 'active')->action(fn (SimulatorAssignment $record) => $record->update(['status' => 'cancelled'])),
            Action::make('reactivate')->label(__('simulator.assignments.reactivate'))->icon(Heroicon::OutlinedArrowUturnLeft)
                ->visible(fn (SimulatorAssignment $record): bool => $record->status === 'cancelled')->action(fn (SimulatorAssignment $record) => $record->update(['status' => 'active'])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSimulatorAssignments::route('/')];
    }
}
