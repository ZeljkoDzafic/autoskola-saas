<?php

declare(strict_types=1);

namespace App\Domain\Requirements;

use App\Models\Enrollment;
use App\Models\ExamRequirementSetting;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Interni uslovi skole za prijavu ispita po upisu: vozne minute, odslusana teorija (sati), simulator, polozeni probni testovi i potpis.
 * Pragovi dolaze iskljucivo iz postavki skole (ExamRequirementSetting po kategoriji); nista nije hardkodirano ni prikazano kao sluzbeni propis.
 * Rezultat je interna evidencija skole: ne utice na pravo prijave ispita i ne zamjenjuje odluku skole.
 *
 * Izvori: voznja = zavrseni termini upisa bez izostanaka (isto kao paket minuta) + zapisi voznje u autu BEZ termina (`driving_sessions` sa `lesson_id`
 * se ne sabiraju: termin ih vec nosi); teorija = prisustvo na predavanjima iste kategorije; simulator = zavrseni termini simulatora + sesije kokpita bez termina
 * (web sesije su vjezba kod kuce i ne ulaze u sate; polozene sesije su zaseban uslov); probni testovi = polozeni ispitni pokusaji (mode exam) u bankama te kategorije.
 */
final class ExamRequirements
{
    /**
     * @return array{
     *   configured: bool, ready: bool, signed_off: bool,
     *   conditions: list<array{key: string, current: float|int, required: float|int, met: bool}>
     * }
     */
    public function forEnrollment(Enrollment $enrollment): array
    {
        $org = $enrollment->organization_id;
        $setting = ExamRequirementSetting::query()->where('organization_id', $org)->where('category', $enrollment->category)->first();
        $signedOff = $enrollment->requirements_signed_off_at !== null;
        if ($setting === null) {
            return ['configured' => false, 'ready' => false, 'signed_off' => $signedOff, 'conditions' => []];
        }

        $conditions = [];
        if ($setting->min_driving_minutes !== null) {
            $current = (int) DB::table('lessons')->where('organization_id', $org)->where('enrollment_id', $enrollment->id)->where('lesson_status', 'completed')
                ->whereNotIn('attendance_status', ['absent', 'excused'])->sum(DB::raw('ceil(extract(epoch from ends_at - starts_at) / 60)'));
            $current += (int) DB::table('driving_sessions')->where('organization_id', $org)->where('enrollment_id', $enrollment->id)->whereNull('lesson_id')->sum('duration_minutes');
            $conditions[] = $this->condition('driving_minutes', $current, $setting->min_driving_minutes);
        }
        if ($setting->min_theory_hours !== null) {
            $seconds = (float) DB::table('theory_class_attendees')->join('theory_classes', 'theory_classes.id', '=', 'theory_class_attendees.theory_class_id')
                ->where('theory_class_attendees.organization_id', $org)->where('theory_classes.organization_id', $org)
                ->where('theory_class_attendees.student_id', $enrollment->student_id)->where('theory_classes.category', $enrollment->category)
                ->where(fn (Builder $q) => $q->where('theory_class_attendees.attended', true)->orWhere('theory_class_attendees.attendance_status', 'present'))
                ->sum(DB::raw('extract(epoch from theory_classes.ends_at - theory_classes.starts_at)'));
            $conditions[] = $this->condition('theory_hours', round($seconds / 3600, 1), (float) $setting->min_theory_hours);
        }
        if ($setting->min_simulator_minutes !== null) {
            $minutes = (int) DB::table('simulator_bookings')->where('organization_id', $org)->where('student_id', $enrollment->student_id)->where('status', 'completed')
                ->sum(DB::raw('ceil(extract(epoch from ends_at - starts_at) / 60)'));
            $minutes += (int) ceil((int) DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $enrollment->student_id)
                ->where('source', 'cockpit')->whereNull('simulator_booking_id')->sum('duration_s') / 60);
            $conditions[] = $this->condition('simulator_minutes', $minutes, $setting->min_simulator_minutes);
        }
        if ($setting->min_simulator_passed_sessions !== null) {
            $passes = DB::table('simulator_sessions')->where('organization_id', $org)->where('student_id', $enrollment->student_id)->where('passed', true)->count();
            $conditions[] = $this->condition('simulator_passes', $passes, $setting->min_simulator_passed_sessions);
        }
        if ($setting->min_passed_practice_tests !== null) {
            $passed = DB::table('test_attempts')->join('question_banks', 'question_banks.id', '=', 'test_attempts.question_bank_id')
                ->where('test_attempts.organization_id', $org)->where('question_banks.organization_id', $org)->where('test_attempts.student_id', $enrollment->student_id)
                ->where('question_banks.category', $enrollment->category)->where('test_attempts.mode', 'exam')->where('test_attempts.passed', true)->count();
            $conditions[] = $this->condition('passed_tests', $passed, $setting->min_passed_practice_tests);
        }
        if ($setting->require_signoff) {
            $conditions[] = $this->condition('signoff', $signedOff ? 1 : 0, 1);
        }

        $ready = $conditions !== [] && ! in_array(false, array_column($conditions, 'met'), true);

        return ['configured' => true, 'ready' => $ready, 'signed_off' => $signedOff, 'conditions' => $conditions];
    }

    /** Potpis/oznaka "uslovi interno ispunjeni" na upisu (instruktor ili osoblje); trag u audit logu. */
    public function signOff(Enrollment $enrollment, string $userId, bool $signed = true): void
    {
        DB::table('enrollments')->where('organization_id', $enrollment->organization_id)->where('id', $enrollment->id)->update([
            'requirements_signed_off_at' => $signed ? now() : null, 'requirements_signed_off_by' => $signed ? $userId : null,
        ]);
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $userId, 'acting_organization_id' => $enrollment->organization_id,
            'action' => $signed ? 'enrollment.requirements_signed_off' : 'enrollment.requirements_sign_off_revoked',
            'resource_type' => 'enrollment', 'resource_id' => $enrollment->id, 'result' => 'ok',
            'context' => json_encode(['category' => $enrollment->category], JSON_THROW_ON_ERROR),
        ]);
    }

    /** @return array{key: string, current: float|int, required: float|int, met: bool} */
    private function condition(string $key, float|int $current, float|int $required): array
    {
        return ['key' => $key, 'current' => $current, 'required' => $required, 'met' => $current >= $required];
    }
}
