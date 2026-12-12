<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

use App\Models\User;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Izvoz podataka polaznika (B1) kao JSON: profil, upisi, termini, ispiti, racuni i uplate, testovi, rokovi, stanje ponavljanja pitanja, kanali poruka, pristanci, roditeljske veze.
 * Bez tajni (hashevi, tokeni), bez podataka drugih osoba i bez internih biljeski osoblja. Skup podataka je preporuka za pravni pregled.
 */
final class StudentDataExport
{
    public function __construct(private readonly TenantContext $tenant, private readonly SetsPostgresTenantVariable $variable) {}

    /** @return array<string, mixed> */
    public function build(User $user): array
    {
        $schools = [];
        foreach (DB::table('organization_memberships')->where('user_id', $user->id)->where('role', 'student')->distinct()->pluck('organization_id') as $organizationId) {
            if (! is_string($organizationId)) {
                continue;
            }
            $schools[] = DB::transaction(fn (): array => $this->tenant->runFor($organizationId, fn (): array => $this->school($organizationId, $user)));
        }
        DB::table('access_audit_logs')->insert(['actor_user_id' => $user->id, 'action' => 'account.export_built', 'resource_type' => 'user', 'resource_id' => $user->id, 'result' => 'ok']);

        return [
            'exported_at' => now()->toIso8601String(), 'format_version' => 1,
            'account' => ['email' => $user->email, 'phone' => $user->phone, 'locale' => $user->locale],
            'schools' => $schools,
        ];
    }

    /** @return array<string, mixed> */
    private function school(string $organizationId, User $user): array
    {
        $this->variable->set($organizationId);
        $table = static fn (string $name) => DB::table($name)->where('organization_id', $organizationId);
        $student = $table('students')->where('user_id', $user->id)->first(['id', 'first_name', 'last_name', 'email', 'phone', 'jmbg', 'date_of_birth', 'locale', 'created_at']);
        $studentId = $student?->id;
        $enrollmentIds = $studentId === null ? [] : $table('enrollments')->where('student_id', $studentId)->pluck('id')->all();
        $invoiceIds = $studentId === null ? [] : $table('invoices')->where('student_id', $studentId)->pluck('id')->all();

        return [
            'school' => DB::table('organizations')->where('id', $organizationId)->value('public_name'),
            'profile' => $student,
            'enrollments' => $table('enrollments')->where('student_id', $studentId)->get(['category', 'status', 'enrolled_on', 'training_minutes']),
            'lessons' => $table('lessons')->whereIn('enrollment_id', $enrollmentIds)->orderBy('starts_at')->get(['starts_at', 'ends_at', 'lesson_status', 'attendance_status']),
            'exams' => $table('exams')->where('student_id', $studentId)->orderBy('scheduled_at')->get(['exam_type', 'exam_status', 'scheduled_at', 'score', 'max_score']),
            'invoices' => $table('invoices')->where('student_id', $studentId)->orderBy('issued_on')->get(['invoice_number', 'invoice_status', 'issued_on', 'due_on', 'amount', 'currency']),
            'payments' => $table('payments')->whereIn('invoice_id', $invoiceIds)->orderBy('paid_on')->get(['payment_status', 'amount', 'paid_on', 'reference']),
            'practice_tests' => $table('test_attempts')->where('student_id', $studentId)->get(['status', 'started_at', 'finished_at', 'score', 'max_score']),
            'deadlines' => $table('student_deadlines')->where('student_id', $studentId)->orderBy('due_on')->get(['kind', 'label', 'due_on', 'done_at']),
            'question_review' => $table('student_question_state')->where('student_id', $studentId)->get(['question_id', 'box', 'due_on', 'times_correct', 'times_wrong', 'last_answered_at']),
            'learning_progress' => $table('learning_progress')->where('student_id', $studentId)->get(['lesson_id', 'lesson_version', 'started_at', 'last_opened_at', 'read_at', 'quiz_attempts', 'quiz_best_percent', 'quiz_passed_at']),
            'learning_assignments' => $table('learning_assignments')->where('student_id', $studentId)->get(['lesson_id', 'due_on', 'note', 'created_at']),
            'simulator_sessions' => $table('simulator_sessions')->where('student_id', $studentId)->orderBy('started_at')->get(['id', 'source', 'scenario_key', 'ruleset_key', 'ruleset_version', 'started_at', 'duration_s', 'points', 'passed']),
            'simulator_violations' => DB::table('simulator_violations')->join('simulator_sessions', 'simulator_sessions.id', '=', 'simulator_violations.session_id')
                ->where('simulator_violations.organization_id', $organizationId)->where('simulator_sessions.organization_id', $organizationId)->where('simulator_sessions.student_id', $studentId)
                ->orderBy('simulator_sessions.started_at')->get(['simulator_violations.session_id', 'simulator_violations.type', 'simulator_violations.t_s', 'simulator_violations.points']),
            'simulator_assignments' => $table('simulator_assignments')->where('student_id', $studentId)->get(['scenario_id', 'due_on', 'required_passes', 'status', 'created_at']),
            'driving_sessions' => $table('driving_sessions')->where('student_id', $studentId)->orderBy('driven_on')->get(['driven_on', 'duration_minutes', 'topics', 'skill_ratings', 'instructor_signed_at', 'student_signed_at']),
            'real_exam_records' => $table('real_exam_records')->where('student_id', $studentId)->orderBy('taken_on')->get(['kind', 'attempt_no', 'taken_on', 'result', 'score']),
            'messaging_channels' => $table('messaging_consents')->where('student_id', $studentId)->get(['channel', 'address', 'opted_in_at', 'opted_out_at', 'source']),
            'marketing_consents' => $table('marketing_consents')->where('student_id', $studentId)->orderBy('granted_at')->get(['purpose', 'source', 'notice_version', 'granted_at', 'revoked_at']),
            'guardian_links' => $table('guardian_links')->where('student_id', $studentId)->get(['guardian_name', 'relationship', 'consent_basis', 'expires_at', 'revoked_at', 'created_at']),
        ];
    }
}
