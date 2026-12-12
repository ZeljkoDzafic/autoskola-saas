<?php

declare(strict_types=1);

namespace App\Domain\Leaderboard;

use App\Models\LeaderboardParticipant;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Cast;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Serija dana i znacke (licno) te sedmicna rang lista pod pseudonimom (opt-in).
 *
 * Privatnost: lista pokazuje samo pseudonim i bodove, nikad ime, fotografiju ni skolu; prikazuje se tek kad ima bar `min_participants`
 * ucesnika (pseudonim je prepoznatljiv u maloj grupi); prikazuje se samo vrh i vlastiti polozaj, bez isticanja zadnjih. Maloljetnici ne
 * ucestvuju dok to ne dozvoli konfiguracija (odluka vlasnika/pravnika, Z4). Izlazak brise pseudonim i zapis.
 * Bodovi: tacni odgovori zavrsenih pokusaja u tekucoj sedmici (od ponedjeljka), uz dnevni plafon.
 */
final class Leaderboard
{
    private const array ADJECTIVES = ['Brzi', 'Mirni', 'Pazljivi', 'Mudri', 'Hrabri', 'Uporni', 'Vedri', 'Budni', 'Sigurni', 'Strpljivi', 'Tihi', 'Vjesti'];

    private const array NOUNS = ['Znak', 'Semafor', 'Volan', 'Kruzni', 'Put', 'Kilometar', 'Zebra', 'Raskrsnica', 'Tunel', 'Most', 'Bicikl', 'Kompas'];

    public function __construct(private readonly AuditLogger $audit) {}

    public static function minParticipants(): int
    {
        return max(2, Cast::config('training.leaderboard.min_participants', 10));
    }

    /** Smije li polaznik uci u listu (nalog postoji, a maloljetnici samo ako je konfiguracijom dozvoljeno). */
    public static function eligible(Student $student): bool
    {
        if ($student->user_id === null) {
            return false;
        }
        if ($student->date_of_birth !== null && $student->date_of_birth->age < 18 && ! (bool) config('training.leaderboard.allow_minors')) {
            return false;
        }

        return true;
    }

    public function participant(Student $student): ?LeaderboardParticipant
    {
        return LeaderboardParticipant::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->first();
    }

    /** @throws LeaderboardRejected */
    public function join(Student $student): LeaderboardParticipant
    {
        if (! self::eligible($student)) {
            throw new LeaderboardRejected('not_eligible');
        }
        $current = $this->participant($student);
        if ($current !== null) {
            return $current;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $pseudonym = self::ADJECTIVES[array_rand(self::ADJECTIVES)].' '.self::NOUNS[array_rand(self::NOUNS)].' '.random_int(10, 99);
            try {
                $participant = DB::transaction(fn (): LeaderboardParticipant => LeaderboardParticipant::create([
                    'organization_id' => $student->organization_id, 'student_id' => $student->id, 'pseudonym' => $pseudonym, 'opted_in_at' => now(),
                ]));
            } catch (QueryException $e) {
                if ($e->getCode() === '23505') {
                    // Utrka ili zauzet pseudonim: ako je polaznik vec upisan, vrati to; inace probaj drugi.
                    $existing = $this->participant($student);
                    if ($existing !== null) {
                        return $existing;
                    }

                    continue;
                }
                throw $e;
            }
            $this->record('leaderboard.joined', $student);

            return $participant;
        }

        throw new LeaderboardRejected('pseudonym');
    }

    public function leave(Student $student): void
    {
        $deleted = LeaderboardParticipant::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->delete();
        if ($deleted > 0) {
            $this->record('leaderboard.left', $student);
        }
    }

    /**
     * @return array{shown: bool, participants: int, needed: int, top: list<array{rank: int, pseudonym: string, points: int, me: bool}>, me: array{rank: int, pseudonym: string, points: int}|null}
     */
    public function weekly(Student $student, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $tz = config()->string('app.timezone');
        $weekStart = $now->setTimezone($tz)->startOfWeek();
        $cap = max(1, Cast::config('training.leaderboard.daily_cap', 100));
        $orgId = $student->organization_id;

        $participants = LeaderboardParticipant::query()->where('organization_id', $orgId)->get();
        $result = ['shown' => false, 'participants' => $participants->count(), 'needed' => self::minParticipants(), 'top' => [], 'me' => null];
        $mine = $participants->firstWhere('student_id', $student->id);
        if ($mine === null || $participants->count() < self::minParticipants()) {
            return $result;
        }

        $points = DB::table('test_answers')
            ->join('test_attempts', fn (JoinClause $j) => $j->on('test_attempts.id', '=', 'test_answers.test_attempt_id')->on('test_attempts.organization_id', '=', 'test_answers.organization_id'))
            ->where('test_answers.organization_id', $orgId)->where('test_attempts.organization_id', $orgId)->where('test_attempts.status', 'completed')
            ->whereIn('test_attempts.student_id', $participants->pluck('student_id'))->where('test_answers.is_correct', true)
            ->where('test_attempts.finished_at', '>=', $weekStart)->where('test_attempts.finished_at', '<', $weekStart->addWeek())
            ->selectRaw('test_attempts.student_id, (test_attempts.finished_at AT TIME ZONE ?)::date as day, count(*) as correct', [$tz])
            ->groupBy('test_attempts.student_id', 'day')->get();

        $totals = [];
        foreach ($points as $row) {
            $totals[Cast::str($row->student_id)] = ($totals[Cast::str($row->student_id)] ?? 0) + min($cap, Cast::int($row->correct));
        }

        $ranked = $participants->map(fn (LeaderboardParticipant $p): array => ['student_id' => $p->student_id, 'pseudonym' => $p->pseudonym, 'points' => $totals[$p->student_id] ?? 0])
            ->sort(fn (array $a, array $b): int => [$b['points'], $a['pseudonym']] <=> [$a['points'], $b['pseudonym']])->values();

        $top = Cast::config('training.leaderboard.top', 10);
        $result['shown'] = true;
        foreach ($ranked as $i => $row) {
            $entry = ['rank' => $i + 1, 'pseudonym' => $row['pseudonym'], 'points' => $row['points']];
            if ($i < $top) {
                $result['top'][] = $entry + ['me' => $row['student_id'] === $student->id];
            }
            if ($row['student_id'] === $student->id) {
                $result['me'] = $entry;
            }
        }

        return $result;
    }

    /** Serija dana: uzastopni dani (do danas, ili do jucer ako danas jos nije vjezbao) sa bar jednim zavrsenim pokusajem. */
    public function streak(Student $student, ?CarbonImmutable $now = null): int
    {
        $tz = config()->string('app.timezone');
        $today = ($now ?? CarbonImmutable::now())->setTimezone($tz)->startOfDay();
        $days = DB::table('test_attempts')->where('organization_id', $student->organization_id)->where('student_id', $student->id)->where('status', 'completed')
            ->whereNotNull('finished_at')->where('finished_at', '>=', $today->subDays(400))
            ->selectRaw('distinct (finished_at AT TIME ZONE ?)::date as day', [$tz])->pluck('day')->map(fn ($d): string => Cast::str($d))->flip();

        $cursor = $days->has($today->toDateString()) ? $today : $today->subDay();
        $streak = 0;
        while ($days->has($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * Znacke za savladane oblasti: bar `min_answers` odgovora i bar `min_percent` tacnih (licno, bez poredjenja).
     *
     * @return list<array{area: string, percent: int}>
     */
    public function badges(Student $student): array
    {
        $min = max(1, Cast::config('training.badges.min_answers', 20));
        $percent = max(1, Cast::config('training.badges.min_percent', 85));
        $rows = DB::table('test_answers')
            ->join('test_attempts', fn (JoinClause $j) => $j->on('test_attempts.id', '=', 'test_answers.test_attempt_id')->on('test_attempts.organization_id', '=', 'test_answers.organization_id'))
            ->join('questions', fn (JoinClause $j) => $j->on('questions.id', '=', 'test_answers.question_id')->on('questions.organization_id', '=', 'test_answers.organization_id'))
            ->where('test_answers.organization_id', $student->organization_id)->where('test_attempts.organization_id', $student->organization_id)->where('questions.organization_id', $student->organization_id)
            ->where('test_attempts.student_id', $student->id)->where('test_attempts.status', 'completed')->groupBy('questions.area')
            ->havingRaw('count(*) >= ?', [$min])
            ->selectRaw('questions.area as area, count(*) as answered, sum(case when test_answers.is_correct then 1 else 0 end) as correct')->get();

        $badges = [];
        foreach ($rows as $row) {
            $p = (int) round(Cast::int($row->correct) / max(1, Cast::int($row->answered)) * 100);
            if ($p >= $percent) {
                $badges[] = ['area' => Cast::str($row->area), 'percent' => $p];
            }
        }

        return $badges;
    }

    private function record(string $action, Student $student): void
    {
        $this->audit->record(new AuditEvent(action: $action, resourceType: 'students', resourceId: $student->id, actorUserId: $student->user_id, actingOrganizationId: $student->organization_id));
        $this->audit->flush();
    }
}
