<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

use App\Models\User;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Anonimizacija naloga polaznika (B1). Cisti PRISTUP i licne podatke naloga: e-mail, telefon i lozinka korisnika, tokeni, sesije,
 * kalendar veza, kanali poruka, marketinski pristanci, roditeljske veze, kodovi za vezivanje, ime/kontakt/JMBG/datum rodjenja/ljekarsko u
 * evidenciji polaznika. ZADRZAVA (zakonska obaveza cuvanja nije potvrdjena, advokat): upise, termine, ispite, racune i uplate bez
 * identiteta, te maticnu knjigu (osim ako config privacy.erasure_clears_register_entries). Audit je append-only i ostaje. Nalog osoblja se ne brise ovdje.
 */
final class AccountErasure
{
    public function __construct(private readonly TenantContext $tenant, private readonly SetsPostgresTenantVariable $variable) {}

    public static function isErasable(User $user): bool
    {
        if ($user->is_platform_admin) {
            return false;
        }
        $memberships = DB::table('organization_memberships')->where('user_id', $user->id)->pluck('role');

        return $memberships->isNotEmpty() && $memberships->every(static fn ($role): bool => $role === 'student');
    }

    /** @return array{organizations: int, students: int} */
    public function execute(User $user): array
    {
        if (! self::isErasable($user)) {
            throw new \DomainException('not_erasable');
        }

        $students = 0;
        $organizations = DB::table('organization_memberships')->where('user_id', $user->id)->distinct()->pluck('organization_id');
        foreach ($organizations as $organizationId) {
            $students += is_string($organizationId) ? $this->anonymizeIn($organizationId, $user) : 0;
        }

        DB::transaction(function () use ($user, $students): void {
            DB::table('personal_access_tokens')->where('tokenable_id', (string) $user->id)->delete();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            // Isti obrazac kao ostali nalozi: red ostaje (FK iz audita), ali bez e-maila, telefona i mogucnosti prijave.
            DB::table('users')->where('id', $user->id)->update(['email' => null, 'phone' => null, 'password_hash' => bcrypt(Str::random(64)), 'mfa_required' => false]);
            DB::table('organization_memberships')->where('user_id', $user->id)->update(['active_until' => now()->toDateString()]);
            DB::table('access_audit_logs')->insert([
                'actor_user_id' => $user->id, 'action' => 'account.erasure_executed', 'resource_type' => 'user', 'resource_id' => $user->id, 'result' => 'ok',
                'context' => json_encode(['students' => $students], JSON_THROW_ON_ERROR),
            ]);
        });

        return ['organizations' => $organizations->count(), 'students' => $students];
    }

    private function anonymizeIn(string $organizationId, User $user): int
    {
        return DB::transaction(fn (): int => $this->tenant->runFor($organizationId, function () use ($organizationId, $user): int {
            $this->variable->set($organizationId);
            $students = DB::table('students')->where('organization_id', $organizationId)->where('user_id', $user->id)->get(['id', 'medical_certificate_path']);
            foreach ($students as $student) {
                if (is_string($student->medical_certificate_path) && $student->medical_certificate_path !== '') {
                    Storage::delete($student->medical_certificate_path);
                }
                DB::table('students')->where('id', $student->id)->update([
                    'first_name' => __('privacy.erased_first_name', [], 'sr'), 'last_name' => __('privacy.erased_last_name', [], 'sr'),
                    'email' => null, 'phone' => null, 'jmbg' => null, 'date_of_birth' => null, 'medical_certificate_path' => null, 'calendar_token_hash' => null,
                ]);
                DB::table('messaging_consents')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('student_deadlines')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('student_question_state')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('learning_progress')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('learning_assignments')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                // Simulator: rezultati i dodjele se brisu (prekrsaji kaskadno); voznja i ispiti ostaju kao skolska evidencija, ali bez slobodnog teksta.
                DB::table('simulator_assignments')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('simulator_sessions')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('driving_sessions')->where('organization_id', $organizationId)->where('student_id', $student->id)->update(['route_notes' => null, 'notes' => null]);
                DB::table('real_exam_records')->where('organization_id', $organizationId)->where('student_id', $student->id)->update(['committee_ref' => null, 'note' => null]);
                DB::table('messaging_link_codes')->where('organization_id', $organizationId)->where('student_id', $student->id)->delete();
                DB::table('guardian_links')->where('organization_id', $organizationId)->where('student_id', $student->id)->update(['guardian_name' => '-', 'guardian_email' => null, 'revoked_at' => now()]);
                DB::table('marketing_consents')->where('organization_id', $organizationId)->where('student_id', $student->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                if ((bool) config('privacy.erasure_clears_register_entries')) {
                    DB::table('enrollment_register_entries')->where('organization_id', $organizationId)
                        ->whereIn('enrollment_id', DB::table('enrollments')->where('organization_id', $organizationId)->where('student_id', $student->id)->select('id'))
                        ->update(['father_name' => null, 'birth_place' => null, 'residence_address' => null]);
                }
                DB::table('access_audit_logs')->insert([
                    'actor_user_id' => $user->id, 'acting_organization_id' => $organizationId, 'action' => 'student.anonymized', 'resource_type' => 'student',
                    'resource_id' => $student->id, 'result' => 'ok',
                ]);
            }

            return $students->count();
        }));
    }
}
