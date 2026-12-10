<?php

declare(strict_types=1);

namespace App\Filament\Practice\Support;

use App\Domain\Billing\Plans\PlanLimitExceeded;
use App\Models\Enrollment;
use App\Support\Tenancy\TenantContext;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

abstract class PracticeResource extends Resource
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where((new (static::getModel()))->qualifyColumn('organization_id'), app(TenantContext::class)->id());
    }

    protected static function editable(Table $table): Table
    {
        return $table
            ->headerActions([
                CreateAction::make()->mutateDataUsing(function (array $data): array {
                    $data['organization_id'] = app(TenantContext::class)->id();

                    return $data;
                })->using(function (array $data, string $model): Model {
                    try {
                        /** @var Model $created */
                        $created = $model::create($data);

                        return $created;
                    } catch (PlanLimitExceeded $e) {
                        // T-26: ogranicenje plana je poslovna poruka, ne greska servera.
                        Notification::make()->danger()->title($e->getMessage())->send();

                        throw new Halt;
                    }
                }),
            ])
            ->recordActions([EditAction::make()->button()], position: RecordActionsPosition::BeforeColumns);
    }

    /** @param class-string<Model> $model */
    protected static function tenantSelect(string $name, string $model, string $title): Select
    {
        return Select::make($name)
            ->label(__('practice.fields.'.$name))
            ->options(static function () use ($model, $title): array {
                $query = $model::query()->where('organization_id', app(TenantContext::class)->id());

                if ($model === Enrollment::class) {
                    return $query->with('student')->get()->mapWithKeys(
                        static fn (Enrollment $enrollment): array => [
                            $enrollment->getKey() => ($enrollment->student?->full_name ?? $enrollment->getKey()).' · '.$enrollment->category,
                        ],
                    )->all();
                }

                if ($title === 'full_name') {
                    return $query->orderBy('last_name')->get()->mapWithKeys(
                        static fn (Model $record): array => [$record->getKey() => $record->getAttribute('full_name')],
                    )->all();
                }

                return $query->orderBy($title)->pluck($title, 'id')->all();
            })
            ->searchable()
            ->rules(fn (): array => [
                'bail', 'uuid',
                Rule::exists((new $model)->getTable(), 'id')->where('organization_id', app(TenantContext::class)->id()),
            ]);
    }

    /** @param array<\BackedEnum|string> $values */
    protected static function choice(string $name, array $values, ?string $translations = null): Select
    {
        $options = [];

        foreach ($values as $value) {
            $key = $value instanceof \BackedEnum ? $value->value : $value;
            $options[$key] = $translations === null ? $key : __($translations.'.'.$key);
        }

        return Select::make($name)->label(__('practice.fields.'.$name))->options($options);
    }
}
