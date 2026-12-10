<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\SchoolReviews;

use App\Domain\Platform\Operations;
use App\Filament\Platform\Resources\SchoolReviews\Pages\ListSchoolReviews;
use App\Models\SchoolReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

/**
 * Moderacija ocjena iz javnog imenika. Lista prikazuje objavljene ocjene (javna RLS politika); sakrivanje ide u
 * tenant kontekstu škole kojoj ocjena pripada, jer tenant politika dozvoljava izmjenu samo tako.
 */
class SchoolReviewResource extends Resource
{
    protected static ?string $model = SchoolReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function getNavigationLabel(): string
    {
        return __('directory.moderation.title');
    }

    public static function getModelLabel(): string
    {
        return __('directory.rating');
    }

    public static function getPluralModelLabel(): string
    {
        return __('directory.moderation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([])->statePath('data');
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('organization.public_name')->label(__('directory.school')),
            TextColumn::make('rating')->label(__('directory.rating'))->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state)),
            TextColumn::make('body')->label(__('directory.review.body'))->wrap()->limit(200)->placeholder('—'),
            TextColumn::make('created_at')->label(__('directory.moderation.date'))->dateTime('d.m.Y. H:i'),
        ])->recordActions([
            Action::make('hide')->label(__('directory.moderation.hide'))->color('danger')->requiresConfirmation()->authorize('update')
                ->action(function (SchoolReview $record): void {
                    DB::transaction(function () use ($record): void {
                        DB::select("SELECT set_config('autoskola.organization_id', ?, true)", [$record->organization_id]);
                        DB::table('school_reviews')->where('organization_id', $record->organization_id)->where('id', $record->id)
                            ->update(['status' => 'hidden', 'updated_at' => now()]);
                    });
                    app(Operations::class)->audit('school_review.hidden', 'school_review', $record->id, $record->organization_id);
                }),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSchoolReviews::route('/'),
        ];
    }
}
