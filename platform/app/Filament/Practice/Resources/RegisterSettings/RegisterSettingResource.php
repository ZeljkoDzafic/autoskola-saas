<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\RegisterSettings;

use App\Filament\Practice\Resources\RegisterSettings\Pages\ListRegisterSettings;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\RegisterSetting;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Jedan red po skoli: status odluke o elektronskom vođenju (čl. 31 st. 2) i trajanje časa za dnevnik instruktora. */
class RegisterSettingResource extends PracticeResource
{
    protected static ?string $model = RegisterSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected static ?string $slug = 'postavke-evidencija';

    public static function getNavigationLabel(): string
    {
        return __('registers.settings.nav');
    }

    public static function getModelLabel(): string
    {
        return __('registers.settings.nav');
    }

    public static function getPluralModelLabel(): string
    {
        return __('registers.settings.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('electronic_decision_status')->label(__('registers.settings.status'))->required()->default('pending')
                ->options(['pending' => __('registers.settings.pending'), 'approved' => __('registers.settings.approved')]),
            TextInput::make('decision_reference')->label(__('registers.settings.reference'))->maxLength(200)
                ->required(fn ($get): bool => $get('electronic_decision_status') === 'approved'),
            DatePicker::make('decided_on')->label(__('registers.settings.decided_on')),
            TextInput::make('class_hour_minutes')->label(__('registers.settings.class_hour_minutes'))->integer()->minValue(10)->maxValue(120)->default(45)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            TextColumn::make('electronic_decision_status')->label(__('registers.settings.status'))->formatStateUsing(fn (string $state): string => __('registers.settings.'.$state)),
            TextColumn::make('decision_reference')->label(__('registers.settings.reference')),
            TextColumn::make('class_hour_minutes')->label(__('registers.settings.class_hour_minutes')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRegisterSettings::route('/')];
    }
}
