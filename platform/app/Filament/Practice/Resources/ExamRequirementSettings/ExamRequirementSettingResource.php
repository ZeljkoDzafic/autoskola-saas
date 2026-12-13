<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\ExamRequirementSettings;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\ExamRequirementSettings\Pages\ListExamRequirementSettings;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\ExamRequirementSetting;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;
use UnitEnum;

/**
 * Interni uslovi skole za prijavu ispita po kategoriji. Vrijednosti unosi skola prema vazecem propisu svoje drzave/entiteta;
 * aplikacija ih ne zadaje i ne tvrdi da su sluzbeni. Prazno polje = uslov se ne trazi.
 */
class ExamRequirementSettingResource extends PracticeResource
{
    protected static ?string $model = ExamRequirementSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'uslovi-za-ispit';

    public static function getNavigationLabel(): string
    {
        return __('smart.requirements.nav');
    }

    public static function getModelLabel(): string
    {
        return __('smart.requirements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('smart.requirements.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Text::make(__('smart.requirements.disclaimer'))->columnSpanFull(),
            static::choice('category', LicenseCategory::cases())->required()
                ->rules(fn (?ExamRequirementSetting $record): array => [Rule::unique('exam_requirement_settings', 'category')->where('organization_id', app(TenantContext::class)->id())->ignore($record?->id)]),
            TextInput::make('min_driving_minutes')->label(__('smart.requirements.driving_minutes'))->integer()->minValue(0)->maxValue(100000),
            TextInput::make('min_theory_hours')->label(__('smart.requirements.theory_hours'))->numeric()->minValue(0)->maxValue(1000),
            TextInput::make('min_simulator_minutes')->label(__('smart.requirements.simulator_minutes'))->integer()->minValue(0)->maxValue(100000),
            TextInput::make('min_simulator_passed_sessions')->label(__('smart.requirements.simulator_passes'))->integer()->minValue(0)->maxValue(1000),
            TextInput::make('min_passed_practice_tests')->label(__('smart.requirements.passed_tests'))->integer()->minValue(0)->maxValue(1000),
            Toggle::make('require_signoff')->label(__('smart.requirements.signoff'))->columnSpanFull(),
            TextInput::make('note')->label(__('smart.requirements.note'))->maxLength(300)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('category')->label(__('practice.fields.category'))->sortable(),
            TextColumn::make('min_driving_minutes')->label(__('smart.requirements.driving_minutes'))->placeholder('-'),
            TextColumn::make('min_theory_hours')->label(__('smart.requirements.theory_hours'))->placeholder('-'),
            TextColumn::make('min_simulator_minutes')->label(__('smart.requirements.simulator_minutes'))->placeholder('-'),
            TextColumn::make('min_simulator_passed_sessions')->label(__('smart.requirements.simulator_passes'))->placeholder('-'),
            TextColumn::make('min_passed_practice_tests')->label(__('smart.requirements.passed_tests'))->placeholder('-'),
            IconColumn::make('require_signoff')->label(__('smart.requirements.signoff'))->boolean(),
        ])->defaultSort('category');
    }

    public static function getPages(): array
    {
        return ['index' => ListExamRequirementSettings::route('/')];
    }
}
