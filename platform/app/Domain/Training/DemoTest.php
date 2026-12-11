<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\User;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;

/**
 * Javni demo test bez prijave. Pokusaj se cuva pod tajnim tokenom (u bazi samo SHA-256, bez licnih podataka); rezultat se
 * otkriva tek nakon besplatne registracije/prijave, kad se pokusaj veze za nalog. Anonimni pokusaji se brisu nakon 30 dana.
 * Konverzija se mjeri audit dogadjajima `demo_test.completed` i `demo_test.linked` (bez dodatne analitike).
 */
final class DemoTest
{
    /** @return list<array{id: string, text: string, image: ?string, options: array<string, string>, correct: string, explanation: string}> */
    public function questions(): array
    {
        /** @var list<array{id: string, text: string, image: ?string, options: array<string, string>, correct: string, explanation: string}> $questions */
        $questions = config('demo_test.questions');

        return $questions;
    }

    /** Vraca neobradjeni token koji ide u sesiju/kolacic. */
    public function start(): string
    {
        $token = bin2hex(random_bytes(20));
        DB::table('demo_attempts')->insert(['token_hash' => hash('sha256', $token)]);

        return $token;
    }

    public function find(?string $token): ?object
    {
        if ($token === null || $token === '') {
            return null;
        }

        return DB::table('demo_attempts')->where('token_hash', hash('sha256', $token))->first();
    }

    /**
     * @param  array<array-key, mixed>  $answers  pitanje => izabrana opcija
     * @return bool false ako je pokusaj vec zavrsen ili odgovori nisu potpuni
     */
    public function complete(string $token, array $answers): bool
    {
        $attempt = $this->find($token);
        if ($attempt === null || $attempt->completed_at !== null) {
            return false;
        }
        $score = 0;
        $clean = [];
        foreach ($this->questions() as $question) {
            $given = $answers[$question['id']] ?? null;
            if (! is_string($given) || ! array_key_exists($given, $question['options'])) {
                return false;
            }
            $clean[$question['id']] = $given;
            $score += (int) ($given === $question['correct']);
        }

        DB::table('demo_attempts')->where('id', $attempt->id)->whereNull('completed_at')->update([
            'answers' => json_encode($clean, JSON_THROW_ON_ERROR), 'score' => $score, 'total' => count($this->questions()), 'completed_at' => now(),
        ]);
        $this->audit('demo_test.completed', Cast::str($attempt->id), null, ['score' => $score]);

        return true;
    }

    /** Veze zavrsen pokusaj za nalog (jednom); sljedeci put je no-op. */
    public function link(string $token, User $user, bool $registered = false): bool
    {
        $attempt = $this->find($token);
        if ($attempt === null || $attempt->completed_at === null || $attempt->user_id !== null) {
            return false;
        }
        DB::table('demo_attempts')->where('id', $attempt->id)->whereNull('user_id')->update(['user_id' => $user->id, 'linked_at' => now()]);
        $this->audit('demo_test.linked', Cast::str($attempt->id), $user->id, ['registered' => $registered]);

        return true;
    }

    public function forUser(User $user): ?object
    {
        return DB::table('demo_attempts')->where('user_id', $user->id)->whereNotNull('completed_at')->orderByDesc('completed_at')->first();
    }

    /**
     * Konverzija: zavrseni demo testovi -> vezani za nalog u zadnjih N dana.
     *
     * @return array{completed: int, linked: int, registered: int}
     */
    public function conversion(int $days = 30): array
    {
        $count = fn (string $action, ?string $registered = null): int => (int) DB::table('access_audit_logs')->where('action', $action)
            ->where('created_at', '>=', now()->subDays($days))
            ->when($registered !== null, fn ($q) => $q->whereRaw("context->>'registered' = ?", [$registered]))->count();

        return ['completed' => $count('demo_test.completed'), 'linked' => $count('demo_test.linked'), 'registered' => $count('demo_test.linked', 'true')];
    }

    public function prune(): int
    {
        return DB::table('demo_attempts')->whereNull('user_id')
            ->where('created_at', '<', now()->subDays(config()->integer('demo_test.retention_days')))->delete();
    }

    /** @param array<string, mixed> $context */
    private function audit(string $action, string $id, ?string $userId, array $context): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $userId, 'action' => $action, 'resource_type' => 'demo_attempt', 'resource_id' => $id,
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
        ]);
    }
}
