<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\Enrollments;

use App\Enums\LicenseCategory;
use App\Filament\Practice\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Practice\Support\PracticeLang;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\Enrollment;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EnrollmentResource extends PracticeResource
{
    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    public static function getNavigationLabel(): string
    {
        return PracticeLang::t('practice.enrollment.nav');
    }

    public static function getModelLabel(): string
    {
        return PracticeLang::t('practice.enrollment.label');
    }

    public static function getPluralModelLabel(): string
    {
        return PracticeLang::t('practice.enrollment.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            static::tenantSelect('student_id', Student::class, 'full_name')->required(),
            static::choice('category', LicenseCategory::cases())->required()->default('B'),
            static::choice('status', ['active', 'completed', 'cancelled'], 'practice.status')->required()->default('active'),
            TextInput::make('training_minutes')->label(__('readiness.training_minutes'))->integer()->minValue(0)->maxValue(2147483647),
            DateTimePicker::make('enrolled_on')->label(__('practice.fields.enrolled_on'))->required()->default(now())->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withTrainingBalance(app(TenantContext::class)->id()))
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data): array => [
                    ...$data, 'organization_id' => app(TenantContext::class)->id(),
                ]),
                Action::make('export')->label(__('scheduling.export_enrollments'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->schema([
                        TextInput::make('year')->label(__('scheduling.export_year'))
                            ->required()->integer()->minValue(1900)->maxValue(2100)->default(today()->year),
                    ])
                    ->action(fn (array $data) => redirect()->route('practice.enrollments.export', ['year' => $data['year']])),
            ])
            ->columns([
                TextColumn::make('training_minutes')->label(__('readiness.training_minutes')),
                TextColumn::make('consumed_minutes')->label(__('readiness.used'))->default(0),
                TextColumn::make('balance')->label(__('readiness.remaining'))->state(
                    fn (Enrollment $record): ?int => $record->training_minutes === null ? null : $record->training_minutes - ($record->consumed_minutes ?? 0),
                ),
                TextColumn::make('category')->label(__('practice.fields.category')),
                TextColumn::make('status')->label(__('practice.fields.status')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnrollments::route('/'),
        ];
    }
}
