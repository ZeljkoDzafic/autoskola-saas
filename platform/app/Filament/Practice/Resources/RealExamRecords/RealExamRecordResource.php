<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RealExamRecords;

use App\Filament\Practice\Resources\RealExamRecords\Pages\ListRealExamRecords;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Enrollment;
use App\Models\RealExamRecord;
use App\Models\Student;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Evidencija pravog ispita koju vodi skola (datum, rezultat, oznaka komisije, pokusaj). To je SKOLSKA EVIDENCIJA, nije sluzbeni dokument i ne zamjenjuje
 * zapisnik nadleznog organa. Oznaka komisije ne smije sadrzati imena ni druge licne podatke.
 */
class RealExamRecordResource extends PracticeResource
{
    protected static ?string $model = RealExamRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'pravi-ispiti';

    public static function getNavigationLabel(): string
    {
        return __('simulator.exam.nav');
    }

    public static function getModelLabel(): string
    {
        return __('simulator.exam.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('simulator.exam.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make(__('simulator.exam.disclaimer'))->columnSpanFull(),
            static::tenantSelect('student_id', Student::class, 'full_name')->required(),
            static::tenantSelect('enrollment_id', Enrollment::class, 'category'),
            Select::make('kind')->label(__('simulator.exam.kind'))->options(['theory' => __('simulator.exam.kind_theory'), 'driving' => __('simulator.exam.kind_driving')])->required(),
            DatePicker::make('taken_on')->label(__('simulator.exam.taken_on'))->required()->maxDate(now()->addDay()),
            Select::make('result')->label(__('simulator.exam.result'))->options(['passed' => __('simulator.exam.result_passed'), 'failed' => __('simulator.exam.result_failed'), 'absent' => __('simulator.exam.result_absent')])->required(),
            TextInput::make('attempt_no')->label(__('simulator.exam.attempt'))->integer()->minValue(1)->maxValue(50)->helperText(__('simulator.exam.attempt_hint')),
            TextInput::make('score')->label(__('simulator.exam.score'))->integer()->minValue(0)->maxValue(100000),
            TextInput::make('committee_ref')->label(__('simulator.exam.committee'))->helperText(__('simulator.exam.committee_hint'))->maxLength(60)->regex('/^[\p{L}\p{N} ._\/-]+$/u'),
            TextInput::make('note')->label(__('simulator.assignments.note'))->maxLength(300)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('taken_on')->label(__('simulator.exam.taken_on'))->date('d.m.Y.')->sortable(),
            TextColumn::make('student.full_name')->label(__('practice.fields.student_id')),
            TextColumn::make('kind')->label(__('simulator.exam.kind'))->formatStateUsing(fn (string $state): string => (string) __('simulator.exam.kind_'.$state)),
            TextColumn::make('attempt_no')->label(__('simulator.exam.attempt')),
            TextColumn::make('result')->label(__('simulator.exam.result'))->badge()->formatStateUsing(fn (string $state): string => (string) __('simulator.exam.result_'.$state))
                ->color(fn (string $state): string => ['passed' => 'success', 'failed' => 'danger', 'absent' => 'gray'][$state]),
            TextColumn::make('score')->label(__('simulator.exam.score'))->placeholder('-'),
            TextColumn::make('committee_ref')->label(__('simulator.exam.committee'))->placeholder('-'),
        ])->defaultSort('taken_on', 'desc')->filters([
            SelectFilter::make('kind')->label(__('simulator.exam.kind'))->options(['theory' => __('simulator.exam.kind_theory'), 'driving' => __('simulator.exam.kind_driving')]),
            SelectFilter::make('result')->label(__('simulator.exam.result'))->options(['passed' => __('simulator.exam.result_passed'), 'failed' => __('simulator.exam.result_failed'), 'absent' => __('simulator.exam.result_absent')]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRealExamRecords::route('/')];
    }
}
