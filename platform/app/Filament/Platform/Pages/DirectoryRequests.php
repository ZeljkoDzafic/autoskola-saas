<?php

declare(strict_types=1);

namespace App\Filament\Platform\Pages;

use App\Domain\Platform\Operations;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Pregled zahtjeva imenika: preuzimanje profila, uklanjanje/ispravka i prijave sadrzaja. Samo platformski admin. */
final class DirectoryRequests extends Page
{
    protected static ?string $slug = 'imenik-zahtjevi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected string $view = 'filament.platform.directory-requests';

    public static function canAccess(): bool
    {
        return Operations::allowed();
    }

    public static function getNavigationLabel(): string
    {
        return __('profile.admin.title');
    }

    public function getTitle(): string
    {
        return __('profile.admin.title');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);

        /** @var array<string, mixed> $data */
        $data = app(Operations::class)->run(fn (): array => [
            'claims' => DB::table('profile_claims as c')->join('directory_profiles as p', 'p.id', '=', 'c.profile_id')
                ->where('c.status', 'pending')->orderBy('c.created_at')->limit(100)
                ->get(['c.id', 'c.contact_name', 'c.contact_email', 'c.contact_phone', 'c.proof', 'c.created_at', 'p.name as profile_name', 'p.city', 'p.phone as public_phone', 'p.email as public_email']),
            'changes' => DB::table('profile_removal_requests as r')->join('directory_profiles as p', 'p.id', '=', 'r.profile_id')
                ->where('r.status', 'pending')->orderBy('r.created_at')->limit(100)
                ->get(['r.id', 'r.profile_id', 'r.kind', 'r.contact_email', 'r.message', 'r.created_at', 'p.name as profile_name', 'p.city', 'p.status as profile_status']),
            'reports' => DB::table('content_reports')->where('status', 'pending')->orderBy('created_at')->limit(100)->get(),
            'schools' => DB::table('organizations')->orderBy('public_name')->get(['id', 'public_name']),
        ]);

        return $data;
    }
}
