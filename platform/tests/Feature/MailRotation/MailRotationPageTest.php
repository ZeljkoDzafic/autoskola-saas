<?php

declare(strict_types=1);

namespace Tests\Feature\MailRotation;

use App\Filament\Platform\Pages\MailRotationPage;
use App\Models\User;
use App\Support\MailRotation\CircuitBreaker;
use App\Support\MailRotation\MessagePriority;
use App\Support\MailRotation\StatsRecorder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\DatabaseTestCase;

/** Optional Filament part of the port: platform administrators only, secrets never rendered. */
final class MailRotationPageTest extends DatabaseTestCase
{
    private function admin(bool $platformAdmin = true, string $email = 'padmin@example.test'): User
    {
        return User::factory()->create(['email' => $email, 'is_platform_admin' => $platformAdmin]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::store('array')->flush();
        config([
            'mail_rotation.cache_store' => 'array',
            'mail_rotation.providers' => ['brevo' => [
                'enabled' => true, 'host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'loginname',
                'password' => 'topsecretpassword', 'from_address' => 'mail@example.test', 'from_name' => 'X',
                'limits' => ['day' => 300], 'weight' => 1, 'priority' => 1,
            ]],
            'mail_rotation.stats.enabled' => true,
        ]);
        Filament::setCurrentPanel('platform');
    }

    public function test_only_platform_admins_can_open_the_page(): void
    {
        $this->assertFalse(MailRotationPage::canAccess(), 'guest');

        $this->actingAs($this->admin(false, 'other@example.test'));
        $this->assertFalse(MailRotationPage::canAccess());

        $this->actingAs($this->admin());
        $this->assertTrue(MailRotationPage::canAccess());
    }

    public function test_the_route_is_registered_in_the_platform_panel_and_closed_to_non_admins(): void
    {
        $this->actingAs($this->admin(false, 'other@example.test'))->get('/platform/mail-rotation')->assertForbidden();

        $this->actingAs($this->admin())->get('/platform/mail-rotation')->assertOk()->assertSee('Pošta');
    }

    public function test_page_shows_usage_but_never_the_secret(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)
            ->assertSee('brevo')
            ->assertSee('0 / 300')
            ->assertDontSee('topsecretpassword')
            ->assertDontSee('loginname');
    }

    public function test_page_shows_thirty_day_history_and_chart(): void
    {
        app(StatsRecorder::class)->record('brevo', 'sent', MessagePriority::Normal, 5);
        app(StatsRecorder::class)->record('brevo', 'failed_transient', MessagePriority::Normal, 5);
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)
            ->assertSee('Zadnjih 30 dana')
            ->assertSee('Poslato: 1, greške: 1')
            ->assertSeeHtml('<svg viewBox="0 0 420 90"')
            ->assertSeeHtml('data-day="'.now('UTC')->format('Y-m-d').'"');
    }

    public function test_admin_can_switch_a_provider_off_and_on(): void
    {
        $this->actingAs($this->admin());
        $page = Livewire::test(MailRotationPage::class);

        $page->call('toggleProvider', 'brevo');
        $this->assertTrue(app(CircuitBreaker::class)->isManuallyDisabled('brevo'));
        $page->call('toggleProvider', 'brevo');
        $this->assertFalse(app(CircuitBreaker::class)->isManuallyDisabled('brevo'));
    }

    public function test_a_user_who_lost_platform_access_cannot_toggle_providers_or_send(): void
    {
        config(['mail.mailers.rotating' => ['transport' => 'array']]);
        Mail::purge('rotating');
        $admin = $this->admin();
        $this->actingAs($admin);
        $page = Livewire::test(MailRotationPage::class);

        $admin->forceFill(['is_platform_admin' => false])->save();
        $this->actingAs($admin->fresh());

        foreach (['toggleProvider' => ['brevo'], 'sendTest' => []] as $action => $args) {
            try {
                $page->call($action, ...$args);
            } catch (\Throwable) {
                // refused with an exception: equally fine
            }
        }

        $this->assertFalse(app(CircuitBreaker::class)->isManuallyDisabled('brevo'));
        $this->assertCount(0, Mail::mailer('rotating')->getSymfonyTransport()->messages());
    }

    public function test_test_message_goes_to_the_admins_own_address_only(): void
    {
        config(['mail.mailers.rotating' => ['transport' => 'array']]);
        Mail::purge('rotating');
        $this->actingAs($this->admin());

        Livewire::test(MailRotationPage::class)->call('sendTest');

        $messages = Mail::mailer('rotating')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $to = $messages[0]->getEnvelope()->getRecipients();
        $this->assertCount(1, $to);
        $this->assertSame('padmin@example.test', $to[0]->getAddress());
    }
}
