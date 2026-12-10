<?php

declare(strict_types=1);

namespace App\Filament\Platform\Pages;

use App\Domain\Privacy\RetentionReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Admin pregled retention izvjestaja (B5): samo platformski administrator, samo citanje. */
final class RetentionOverview extends Page
{
    protected static ?string $slug = 'retention';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected string $view = 'filament.platform.retention-overview';

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public static function getNavigationLabel(): string
    {
        return __('retention.title');
    }

    public function getTitle(): string
    {
        return __('retention.title');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        return ['report' => app(RetentionReport::class)->build()];
    }
}
