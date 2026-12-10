<?php

declare(strict_types=1);

namespace Tests\Feature\Messaging;

use App\Domain\Messaging\ChannelRegistry;
use App\Domain\Messaging\Linking\LinkCodes;
use App\Models\Organization;
use App\Models\Student;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\Concerns\BuildsSchool;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;
use Tests\Support\FakeChannel;

final class BotLinkingWebhookTest extends DatabaseTestCase
{
    use BuildsSchool, ProbesRls;

    private const string VIBER_TOKEN = 'viber-auth-token';

    private Student $learner;

    private FakeChannel $telegram;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'messaging.channels.telegram.webhook_secret' => 's3cret', 'messaging.channels.telegram.bot_username' => 'VozackaBot',
            'messaging.channels.viber.auth_token' => self::VIBER_TOKEN, 'messaging.channels.viber.chat_uri' => 'vozacka',
        ]);
        $this->telegram = new FakeChannel('telegram');
        app(ChannelRegistry::class)->fake($this->telegram);
        $viber = new FakeChannel('viber');
        app(ChannelRegistry::class)->fake($viber);
        $this->school();
        [$this->learner] = $this->student();
    }

    private function telegram(array $payload, ?string $secret = 's3cret')
    {
        return $this->postJson('/webhooks/telegram', $payload, $secret === null ? [] : ['X-Telegram-Bot-Api-Secret-Token' => $secret]);
    }

    private function viber(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/webhooks/viber', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_VIBER_CONTENT_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, self::VIBER_TOKEN)], $body);
    }

    private function consent(string $channel): ?object
    {
        return DB::table('messaging_consents')->where('student_id', $this->learner->id)->where('channel', $channel)->first();
    }

    public function test_webhooks_do_not_exist_while_channels_are_disabled_and_csrf_is_exempt(): void
    {
        $this->app->forgetInstance(ChannelRegistry::class);
        $this->app->singleton(ChannelRegistry::class);
        config(['messaging.channels.telegram.enabled' => false, 'messaging.channels.viber.enabled' => false]);

        $this->postJson('/webhooks/telegram', [], ['X-Telegram-Bot-Api-Secret-Token' => 's3cret'])->assertNotFound();
        $this->postJson('/webhooks/viber', [])->assertNotFound();

        $inExcept = new ReflectionMethod(ValidateCsrfToken::class, 'inExceptArray');
        $middleware = $this->app->make(ValidateCsrfToken::class);
        foreach (['/webhooks/telegram', '/webhooks/viber', '/placanje/monri/'.$this->org->id.'/callback'] as $path) {
            $this->assertTrue($inExcept->invoke($middleware, Request::create($path, 'POST')), $path);
        }
        $this->assertFalse($inExcept->invoke($middleware, Request::create('/student/zakazivanje', 'POST')));
    }

    public function test_link_code_is_single_use_short_lived_and_stored_only_as_hash(): void
    {
        $links = app(LinkCodes::class);
        $code = $links->issue($this->learner, 'telegram');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}_[A-Za-z0-9]{24}$/', $code);
        $this->assertLessThanOrEqual(64, strlen($code));
        $secret = explode('_', $code)[1];
        $this->assertNull(DB::table('messaging_link_codes')->where('code_hash', $secret)->first());
        $this->assertSame('https://t.me/VozackaBot?start='.$code, $links->deepLink('telegram', $code));

        $this->assertFalse($links->consume($code, 'viber', 'x'));
        $this->assertTrue($links->consume($code, 'telegram', '555'));
        $this->assertFalse($links->consume($code, 'telegram', '555'));

        $second = $links->issue($this->learner, 'telegram');
        DB::table('messaging_link_codes')->update(['expires_at' => now()->subMinute(), 'used_at' => null]);
        $this->assertFalse($links->consume($second, 'telegram', '555'));
        $this->assertFalse($links->consume('garbage', 'telegram', '555'));
    }

    public function test_telegram_start_links_account_and_stop_unsubscribes(): void
    {
        $code = app(LinkCodes::class)->issue($this->learner, 'telegram');

        $this->telegram(['message' => ['text' => '/start '.$code, 'chat' => ['id' => 777001]]])->assertOk();
        $consent = $this->consent('telegram');
        $this->assertSame('777001', $consent->address);
        $this->assertNotNull($consent->opted_in_at);
        $this->assertSame('telegram_bot', $consent->source);
        $this->assertSame([['777001', __('messaging.bot.linked')]], $this->telegram->sent);

        $this->telegram(['message' => ['text' => '/start '.$code, 'chat' => ['id' => 777001]]])->assertOk();
        $this->assertSame(__('messaging.bot.invalid'), $this->telegram->sent[1][1]);

        $this->telegram(['message' => ['text' => '/stop', 'chat' => ['id' => 777001]]])->assertOk();
        $this->assertNotNull($this->consent('telegram')->opted_out_at);
        $this->assertDatabaseHas('access_audit_logs', ['action' => 'messaging.opt_out']);
    }

    public function test_telegram_rejects_missing_or_wrong_secret_without_side_effects(): void
    {
        $code = app(LinkCodes::class)->issue($this->learner, 'telegram');

        $this->telegram(['message' => ['text' => '/start '.$code, 'chat' => ['id' => 1]]], null)->assertUnauthorized();
        $this->telegram(['message' => ['text' => '/start '.$code, 'chat' => ['id' => 1]]], 'wrong')->assertUnauthorized();

        $this->assertNull($this->consent('telegram'));
        $this->assertSame([], $this->telegram->sent);
    }

    public function test_viber_signature_is_required_and_events_link_and_unlink(): void
    {
        $code = app(LinkCodes::class)->issue($this->learner, 'viber');

        $this->viber(['event' => 'conversation_started', 'context' => $code, 'user' => ['id' => 'abc123=']], str_repeat('0', 64))->assertUnauthorized();
        $this->assertNull($this->consent('viber'));

        $this->viber(['event' => 'webhook', 'timestamp' => 1])->assertOk();
        $this->viber(['event' => 'conversation_started', 'context' => $code, 'user' => ['id' => 'abc123=']])->assertOk();
        $this->assertSame('abc123=', $this->consent('viber')->address);
        $this->assertNotNull($this->consent('viber')->opted_in_at);

        $this->viber(['event' => 'message', 'sender' => ['id' => 'abc123='], 'message' => ['text' => 'stop']])->assertOk();
        $this->assertNotNull($this->consent('viber')->opted_out_at);

        $relink = app(LinkCodes::class)->issue($this->learner, 'viber');
        $this->viber(['event' => 'message', 'sender' => ['id' => 'abc123='], 'message' => ['text' => 'START '.$relink]])->assertOk();
        $this->assertNull($this->consent('viber')->opted_out_at);
        $this->viber(['event' => 'unsubscribed', 'user_id' => 'abc123='])->assertOk();
        $this->assertNotNull($this->consent('viber')->opted_out_at);
    }

    public function test_stop_only_affects_the_matching_address(): void
    {
        $other = Organization::factory()->create();
        $this->selectOrganization($this->org->id);
        $links = app(LinkCodes::class);
        $links->consume($links->issue($this->learner, 'telegram'), 'telegram', '111');
        [$second] = $this->student();
        $links->consume($links->issue($second, 'telegram'), 'telegram', '222');

        $this->assertSame(1, $links->optOutByAddress('telegram', '111'));
        $this->assertNull(DB::table('messaging_consents')->where('student_id', $second->id)->value('opted_out_at'));
        $this->assertNotNull($other->id);
    }

    public function test_portal_issues_deep_link_only_when_channel_is_usable(): void
    {
        [, , $user] = $this->student();
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])
            ->post('/student/zakazivanje/kanali/poveznica', ['channel' => 'telegram'])->assertRedirect('/student/zakazivanje')
            ->assertSessionHas('link_url');

        app(ChannelRegistry::class)->fake(new FakeChannel('telegram', usable: false));
        $this->actingAs($user)->withSession(['active_organization_id' => $this->org->id])
            ->post('/student/zakazivanje/kanali/poveznica', ['channel' => 'telegram'])->assertSessionHasErrors('address');
    }

    public function test_link_codes_are_tenant_isolated_under_restricted_role(): void
    {
        app(LinkCodes::class)->issue($this->learner, 'telegram');
        $mine = $this->org->id;
        $other = Organization::factory()->create();

        $counts = $this->asRestrictedRole(function () use ($mine, $other): array {
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $other->id]);
            $foreign = DB::table('messaging_link_codes')->count();
            DB::statement('SELECT set_config(?, ?, true)', ['autoskola.organization_id', $mine]);

            return [$foreign, DB::table('messaging_link_codes')->count()];
        });

        $this->assertSame([0, 1], $counts);
    }
}
