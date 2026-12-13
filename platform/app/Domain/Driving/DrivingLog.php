<?php

declare(strict_types=1);

namespace App\Domain\Driving;

use App\Models\DrivingSession;
use App\Models\Student;
use App\Models\User;
use App\Support\Cast;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Evidencija voznje u stvarnom autu: potpisi i pregled. Instruktor potpisuje sadrzaj (SHA-256 otisak sazetka), pa se potpisan zapis vise ne mijenja;
 * polaznik potvrdjuje tek poslije instruktora. Minute iz zapisa vezanog za termin (`lesson_id`) se ne sabiraju ponovo (termin ih vec nosi).
 */
final class DrivingLog
{
    public function signAsInstructor(DrivingSession $session, User $actor): void
    {
        if ($session->isSigned()) {
            throw new DomainException('already_signed');
        }
        $session->forceFill(['instructor_signed_at' => now(), 'instructor_signed_by' => $actor->id, 'signature_hash' => $this->digest($session)])->save();
        $this->audit($session, 'driving_session.instructor_signed', $actor);
    }

    public function signAsStudent(DrivingSession $session, User $actor): void
    {
        if (! $session->isSigned() || $session->student_signed_at !== null) {
            throw new DomainException('not_signable');
        }
        $session->forceFill(['student_signed_at' => now(), 'student_signed_by' => $actor->id])->save();
        $this->audit($session, 'driving_session.student_signed', $actor);
    }

    /** Sazetak sadrzaja koji instruktor potpisuje (stabilan redoslijed kljuceva). */
    public function digest(DrivingSession $session): string
    {
        $skills = $session->skill_ratings;
        ksort($skills);
        $topics = $session->topics;
        sort($topics);

        return hash('sha256', json_encode([
            $session->id, $session->student_id, $session->driven_on->toDateString(), $session->duration_minutes, $session->instructor_id, $session->vehicle_id,
            $session->route_notes, $topics, $skills, $session->notes,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * Sazetak voznje polaznika: minute (samo zapisi bez termina, da se ne dupliraju), zadnji potpisani zapisi i prosjek po vjestini.
     *
     * @return array{sessions: int, standalone_minutes: int, unsigned: int, average: float|null, skills: array<string, float>}
     */
    public function summary(Student $student, int $considered = 3): array
    {
        $org = $student->organization_id;
        $base = fn () => DB::table('driving_sessions')->where('organization_id', $org)->where('student_id', $student->id);

        $recent = $base()->whereNotNull('instructor_signed_at')->orderByDesc('driven_on')->orderByDesc('created_at')->limit($considered)->pluck('skill_ratings');
        $sums = [];
        $counts = [];
        foreach ($recent as $json) {
            foreach ((array) json_decode(Cast::str($json), true) as $skill => $rating) {
                $sums[$skill] = ($sums[$skill] ?? 0) + Cast::int($rating);
                $counts[$skill] = ($counts[$skill] ?? 0) + 1;
            }
        }
        $skills = [];
        foreach ($sums as $skill => $sum) {
            $skills[(string) $skill] = round($sum / $counts[$skill], 1);
        }

        return [
            'sessions' => (int) $base()->count(),
            'standalone_minutes' => (int) $base()->whereNull('lesson_id')->sum('duration_minutes'),
            'unsigned' => (int) $base()->whereNull('instructor_signed_at')->count(),
            'average' => $skills === [] ? null : round(array_sum($skills) / count($skills), 1),
            'skills' => $skills,
        ];
    }

    private function audit(DrivingSession $session, string $action, User $actor): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $actor->id, 'acting_organization_id' => $session->organization_id, 'action' => $action, 'resource_type' => 'driving_session',
            'resource_id' => $session->id, 'result' => 'ok',
        ]);
    }
}
