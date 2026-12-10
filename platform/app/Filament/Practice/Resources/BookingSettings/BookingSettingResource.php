<?php

declare(strict_types=1);

namespace App\Filament\Practice\Resources\BookingSettings;

use App\Filament\Practice\Resources\BookingSettings\Pages\ListBookingSettings;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Filament\Practice\Support\PracticeResource;
use App\Models\BookingSetting;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Jedan red po skoli: pravila samozakazivanja (min. najava, horizont, rokovi, limiti, odobravanje). */
class BookingSettingResource extends PracticeResource
{
    protected static ?string $model = BookingSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Schedule;

    protected static ?string $slug = 'pravila-zakazivanja';

    public static function getNavigationLabel(): string
    {
        return __('selfbooking.settings.nav');
    }

    public static function getModelLabel(): string
    {
        return __('selfbooking.settings.nav');
    }

    public static function getPluralModelLabel(): string
    {
        return __('selfbooking.settings.nav');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Toggle::make('self_booking_enabled')->label(__('selfbooking.settings.self_booking_enabled'))->columnSpanFull(),
            Toggle::make('requires_approval')->label(__('selfbooking.settings.requires_approval'))->columnSpanFull(),
            Toggle::make('waitlist_enabled')->label(__('selfbooking.settings.waitlist_enabled'))->columnSpanFull(),
            TextInput::make('min_notice_minutes')->label(__('selfbooking.settings.min_notice_minutes'))->integer()->minValue(0)->maxValue(100000)->required(),
            TextInput::make('horizon_days')->label(__('selfbooking.settings.horizon_days'))->integer()->minValue(1)->maxValue(365)->required(),
            TextInput::make('cancel_notice_hours')->label(__('selfbooking.settings.cancel_notice_hours'))->integer()->minValue(0)->maxValue(720)->required(),
            TextInput::make('max_active_per_student')->label(__('selfbooking.settings.max_active_per_student'))->integer()->minValue(1)->maxValue(50)->required(),
            TextInput::make('slot_minutes')->label(__('selfbooking.settings.slot_minutes'))->integer()->minValue(15)->maxValue(240)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return static::editable($table)->columns([
            IconColumn::make('self_booking_enabled')->label(__('selfbooking.settings.self_booking_enabled'))->boolean(),
            IconColumn::make('requires_approval')->label(__('selfbooking.settings.requires_approval'))->boolean(),
            TextColumn::make('min_notice_minutes')->label(__('selfbooking.settings.min_notice_minutes')),
            TextColumn::make('horizon_days')->label(__('selfbooking.settings.horizon_days')),
            TextColumn::make('slot_minutes')->label(__('selfbooking.settings.slot_minutes')),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBookingSettings::route('/')];
    }
}
