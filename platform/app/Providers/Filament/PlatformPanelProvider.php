<?php

namespace App\Providers\Filament;

use App\Filament\Platform\Pages\DirectoryRequests;
use App\Filament\Platform\Pages\LearningStarterPack;
use App\Filament\Platform\Pages\MailRotationPage;
use App\Filament\Platform\Pages\PlatformOperations;
use App\Filament\Platform\Pages\RetentionOverview;
use App\Filament\Platform\Pages\SubscriptionPayments;
use App\Filament\Platform\Resources\Organizations\OrganizationResource;
use App\Filament\Platform\Resources\SchoolReviews\SchoolReviewResource;
use App\Filament\Platform\Resources\Users\UserResource;
use App\Filament\Platform\Widgets\PricingOverviewWidget;
use App\Filament\Shared\Pages\Profile;
use App\Support\Authorization\StaffMfa;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PlatformPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return AutoskolaBrand::apply($panel, 'platform-operations', 'css/platform-operations.css')
            ->brandName('Vozačka · Platforma')
            ->id('platform')
            ->path('platform')
            ->login()
            // Dvostepena prijava osoblja (kod na e-mail); obavezna kad je STAFF_MFA_REQUIRED ukljucen.
            ->multiFactorAuthentication(
                [
                    EmailAuthentication::make()->codeExpiryMinutes(10),
                    // TOTP (B3): QR kod, recovery kodovi, ugradjeno ogranicenje pokusaja.
                    AppAuthentication::make()->recoverable()->brandName(config()->string('app.name')),
                ],
                isRequired: fn (): bool => StaffMfa::required(),
            )
            ->profile(Profile::class, isSimple: false)
            ->widgets([PricingOverviewWidget::class])
            ->pages([Dashboard::class, PlatformOperations::class, RetentionOverview::class, DirectoryRequests::class, LearningStarterPack::class, SubscriptionPayments::class, MailRotationPage::class])
            ->middleware([
                'web',
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class], isPersistent: true)
            ->resources([
                OrganizationResource::class,
                SchoolReviewResource::class,
                UserResource::class,
            ]);
    }
}
