<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\Organizations;

use App\Domain\Billing\Plans\PlanCatalog;
use App\Filament\Platform\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Shared\Support\StatusTone;
use App\Models\Organization;
use App\Support\Geo\Filament\GeoFields;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class OrganizationResource extends Resource
{
    protected static ?string $model = Organization::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    public static function getNavigationLabel(): string
    {
        return 'Organizations';
    }

    public static function getModelLabel(): string
    {
        return 'Organization';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Organizations';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            ...GeoFields::city('city', 'city_id', null, null, 80),
            Select::make('subscription_plan')->label(__('subscription.plan'))->options(fn (): array => collect(app(PlanCatalog::class)->codes())->mapWithKeys(fn (string $c): array => [$c => $c])->all())->in(fn (): array => app(PlanCatalog::class)->codes()),
            Select::make('subscription_status')->label(__('practice.fields.status'))
                ->options(collect(['unconfigured', 'trial', 'active', 'past_due', 'cancelled'])
                    ->mapWithKeys(fn (string $status): array => [$status => __('subscription.status.'.$status)])->all())
                ->required(),
            TextInput::make('subscription_amount')->label(__('subscription.monthly'))->numeric()->minValue(0)
                ->maxValue(99999999.99)->rule('decimal:0,2')->step('0.01')->requiredWith('subscription_currency'),
            Select::make('subscription_currency')->label(__('practice.fields.currency'))
                ->options(['BAM' => 'BAM', 'RSD' => 'RSD', 'EUR' => 'EUR', 'MKD' => 'MKD'])->requiredWith('subscription_amount'),
            DatePicker::make('subscription_period_ends_on')->label(__('subscription.period_ends')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->recordActions([
            Action::make('verify')->label(fn (Organization $record): string => ($record->verified_at === null ? '' : '✗ ').__('hybrid.verified'))
                ->requiresConfirmation()->authorize('update')
                ->action(function (Organization $record): void {
                    $verified = $record->verified_at === null;
                    DB::table('organizations')->where('id', $record->id)->update(['verified_at' => $verified ? now() : null]);
                    DB::table('access_audit_logs')->insert([
                        'actor_user_id' => auth()->id(), 'acting_organization_id' => $record->id, 'action' => $verified ? 'school.verified' : 'school.unverified',
                        'resource_type' => 'organization', 'resource_id' => $record->id,
                    ]);
                }),
            Action::make('activate')->label(__('onboarding.activate'))->requiresConfirmation()->authorize('update')
                ->visible(fn (Organization $record): bool => $record->status === 'pending')
                ->action(fn (Organization $record): bool => $record->update(['status' => 'active'])),
            EditAction::make()->label(__('subscription.title'))->button()->mutateRecordDataUsing(
                fn (array $data, Organization $record): array => $data + $record->only([
                    'city', 'city_id', 'subscription_plan', 'subscription_status', 'subscription_amount', 'subscription_currency', 'subscription_period_ends_on',
                ]),
            ),
        ])->columns([
            TextColumn::make('public_name')->label(__('practice.fields.public_name')),
            TextColumn::make('city')->label(__('directory.city'))->placeholder('—'),
            TextColumn::make('country_code')->label(__('practice.fields.country_code')),
            TextColumn::make('status')->label(__('practice.fields.status')),
            TextColumn::make('subscription_status')->label(__('subscription.title'))->badge()->color(fn (mixed $state): string => StatusTone::color($state))
                ->formatStateUsing(fn (string $state): string => __('subscription.status.'.$state)),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizations::route('/'),
        ];
    }
}
