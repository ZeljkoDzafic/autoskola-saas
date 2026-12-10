<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use App\Models\Student;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Opt-in/opt-out evidencija po kanalu. Odjava je odmah efektivna i cuva se istorija (vremena, izvor). */
final class ConsentService
{
    public const array CHANNELS = ['sms', 'viber', 'telegram', 'email'];

    public function optIn(Student $student, string $channel, ?string $address, string $source = 'portal'): void
    {
        $this->assertChannel($channel);
        if ($channel !== 'email' && (trim((string) $address) === '' || mb_strlen((string) $address) > 100)) {
            throw new InvalidArgumentException('address');
        }
        DB::table('messaging_consents')->upsert([[
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'channel' => $channel,
            'address' => $address, 'opted_in_at' => now(), 'opted_out_at' => null, 'source' => $source,
        ]], ['organization_id', 'student_id', 'channel'], ['address', 'opted_in_at', 'opted_out_at', 'source']);
        $this->audit($student, 'messaging.opt_in', $channel);
    }

    public function optOut(Student $student, string $channel, string $source = 'portal'): void
    {
        $this->assertChannel($channel);
        DB::table('messaging_consents')->upsert([[
            'organization_id' => $student->organization_id, 'student_id' => $student->id, 'channel' => $channel,
            'address' => null, 'opted_in_at' => null, 'opted_out_at' => now(), 'source' => $source,
        ]], ['organization_id', 'student_id', 'channel'], ['opted_out_at', 'source']);
        $this->audit($student, 'messaging.opt_out', $channel);
    }

    private function assertChannel(string $channel): void
    {
        if (! in_array($channel, self::CHANNELS, true)) {
            throw new InvalidArgumentException('channel');
        }
    }

    private function audit(Student $student, string $action, string $channel): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $student->organization_id, 'action' => $action,
            'resource_type' => 'student', 'resource_id' => $student->id, 'result' => 'ok',
            'context' => json_encode(['channel' => $channel], JSON_THROW_ON_ERROR),
        ]);
    }
}
