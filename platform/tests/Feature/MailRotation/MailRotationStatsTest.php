<?php

declare(strict_types=1);

namespace Tests\Feature\MailRotation;

use App\Support\MailRotation\MessagePriority;
use App\Support\MailRotation\ProviderConfig;
use App\Support\MailRotation\ProviderTransportFactory;
use App\Support\MailRotation\StatsReader;
use App\Support\MailRotation\StatsRecorder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\Concerns\ProbesRls;
use Tests\DatabaseTestCase;

/** Durable aggregates (needs the database; the rotation core tests do not). */
final class MailRotationStatsTest extends DatabaseTestCase
{
    use ProbesRls;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-03-10 12:30:00');
        config(['mail_rotation.stats.enabled' => true, 'mail_rotation.timezone' => 'UTC']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_outcomes_are_aggregated_per_hour_provider_class_and_outcome(): void
    {
        $r = app(StatsRecorder::class);
        $r->record('brevo', 'sent', MessagePriority::Critical, 100);
        $r->record('brevo', 'sent', MessagePriority::Critical, 300);
        $r->record('brevo', 'failed_transient', MessagePriority::Normal, 50);
        $r->record('-', 'all_unavailable', MessagePriority::Normal, 0);

        $this->assertSame(2, DB::table('mail_rotation_stats')->count());
        $sent = DB::table('mail_rotation_stats')->where('outcome', 'sent')->first();
        $this->assertSame(2, (int) $sent->count);
        $this->assertSame(400, (int) $sent->duration_ms_total);
        $this->assertSame(['id', 'provider', 'bucket_hour', 'priority', 'outcome', 'count', 'duration_ms_total', 'created_at', 'updated_at'], array_keys((array) $sent), 'no recipient or content column');
    }

    public function test_history_reads_the_aggregates_back(): void
    {
        $r = app(StatsRecorder::class);
        $r->record('brevo', 'sent', MessagePriority::Normal, 10);
        Carbon::setTestNow('2026-03-09 08:00:00');
        $r->record('resend', 'sent', MessagePriority::Critical, 10);
        $r->record('resend', 'failed_auth', MessagePriority::Critical, 10);
        $r->record('resend', 'failed_rejected', MessagePriority::Normal, 10);
        Carbon::setTestNow('2026-03-10 12:30:00');

        $h = app(StatsReader::class)->history(30);

        $this->assertCount(30, $h['days']);
        $this->assertSame(['brevo', 'resend'], $h['providers']);
        $this->assertSame(['sent' => 2, 'failed' => 1, 'rejected' => 1], $h['totals']);
        $today = $h['days'][29];
        $this->assertSame('2026-03-10', $today['date']);
        $this->assertSame(1, $today['providers']['brevo']['sent']);
        $this->assertSame(['sent' => 1, 'failed' => 1], $h['by_priority']['critical']);
        $this->assertSame(['brevo' => ['hour' => 1, 'day' => 1, 'month' => 1], 'resend' => ['hour' => 0, 'day' => 0, 'month' => 1]], app(StatsReader::class)->sentNow());
    }

    public function test_the_rotator_records_every_send_and_failover_attempt(): void
    {
        config(['mail_rotation.cache_store' => 'array', 'mail_rotation.providers' => [
            'a' => ['enabled' => true, 'host' => 'a', 'port' => 587, 'username' => 'u', 'password' => 'p', 'from_address' => 'x@a.example.test', 'priority' => 1],
            'b' => ['enabled' => true, 'host' => 'b', 'port' => 587, 'username' => 'u', 'password' => 'p', 'from_address' => 'x@b.example.test', 'priority' => 2],
        ]]);
        $this->app->instance(ProviderTransportFactory::class, new class extends ProviderTransportFactory
        {
            public function make(ProviderConfig $p): TransportInterface
            {
                return new class($p->host) implements TransportInterface
                {
                    public function __construct(private string $n) {}

                    public function send(RawMessage $m, ?Envelope $e = null): ?SentMessage
                    {
                        if ($this->n === 'a') {
                            throw new TransportException('Connection timed out');
                        }

                        return new SentMessage($m, $e ?? Envelope::create($m));
                    }

                    public function __toString(): string
                    {
                        return 'fake';
                    }
                };
            }
        });

        Mail::mailer('rotating')->raw('x', fn ($m) => $m->to('someone@recipient.example.test')->subject('s'));

        $this->assertSame(['failed_transient' => 1, 'sent' => 1], DB::table('mail_rotation_stats')->pluck('count', 'outcome')->map(fn ($c) => (int) $c)->sortKeys()->all());
        $this->assertSame(0, DB::table('mail_rotation_stats')->where('provider', 'like', '%recipient%')->count());
    }

    public function test_a_stats_failure_never_breaks_sending(): void
    {
        DB::statement('DROP TABLE mail_rotation_stats');
        app(StatsRecorder::class)->record('brevo', 'sent', MessagePriority::Normal, 1);
        $this->addToAssertionCount(1);
    }

    public function test_old_aggregates_can_be_pruned(): void
    {
        $r = app(StatsRecorder::class);
        Carbon::setTestNow('2025-01-01 00:00:00');
        $r->record('brevo', 'sent', MessagePriority::Normal, 1);
        Carbon::setTestNow('2026-03-10 12:30:00');
        $r->record('brevo', 'sent', MessagePriority::Normal, 1);

        $this->assertSame(1, $r->prune(400));
        $this->assertSame(1, DB::table('mail_rotation_stats')->count());
    }

    public function test_the_restricted_database_role_can_record_read_and_prune_the_stats_without_tenant_context(): void
    {
        $r = app(StatsRecorder::class);

        $this->asRestrictedRole(function () use ($r): void {
            DB::statement("SELECT set_config('autoskola.organization_id', '', true)");
            $r->record('brevo', 'sent', MessagePriority::Critical, 5);
            $r->record('brevo', 'sent', MessagePriority::Critical, 5);
            Carbon::setTestNow('2025-01-01 00:00:00');
            $r->record('brevo', 'sent', MessagePriority::Normal, 5);
            Carbon::setTestNow('2026-03-10 12:30:00');

            $this->assertSame(2, (int) DB::table('mail_rotation_stats')->where('priority', 'critical')->value('count'));
            $this->assertSame(2, app(StatsReader::class)->history(30)['totals']['sent']);
            $this->assertSame(1, $r->prune(400));
        });
    }
}
