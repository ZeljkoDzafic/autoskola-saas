<?php

declare(strict_types=1);

namespace App\Filament\Practice\Pages;

use App\Domain\Registers\RegisterTemplates;
use App\Filament\Practice\Support\PracticeNavigationGroup;
use App\Models\Enrollment;
use App\Models\Instructor;
use App\Models\Organization;
use App\Models\TheoryClass;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

final class Registers extends Page
{
    protected static ?string $slug = 'evidencije';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = PracticeNavigationGroup::Students;

    protected string $view = 'filament.practice.registers';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Enrollment::class) || Gate::allows('viewAny', TheoryClass::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('registers.ui.nav');
    }

    public function getTitle(): string
    {
        return __('registers.ui.nav');
    }

    protected function getViewData(): array
    {
        abort_unless(self::canAccess(), 403);
        $orgId = app(TenantContext::class)->id();
        $user = auth()->user();
        $instructors = Instructor::query()->where('organization_id', $orgId)
            ->when(InstructorScope::restricted($user), fn ($q) => $q->where('user_id', $user->id))->orderBy('display_name')->get(['id', 'display_name']);
        $template = RegisterTemplates::forCountry((string) Organization::query()->whereKey($orgId)->value('country_code'));

        return [
            'instructors' => $instructors,
            'templateCode' => $template->code(),
            'canMatricna' => Gate::allows('viewAny', Enrollment::class),
            'canTheory' => Gate::allows('viewAny', TheoryClass::class),
            'from' => today()->startOfYear()->toDateString(),
            'to' => today()->toDateString(),
        ];
    }
}
