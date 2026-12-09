<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Scheduling\StudentCalendar;
use App\Models\Student;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Pretplata na kalendar termina (ICS). Veza je tajna; u bazi je samo hash, a ponovno izdavanje
 * opoziva staru vezu.
 */
final class CalendarFeed
{
    /** Izdavanje nove veze za prijavljenog polaznika (prikazuje se jednom). */
    public function issue(Request $request): RedirectResponse
    {
        $organizationId = app(TenantContext::class)->id();
        $student = Student::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $request->user()?->id)
            ->firstOrFail();

        $token = StudentCalendar::issueToken($student);

        app(AuditLogger::class)->record(new AuditEvent(
            action: 'student.calendar_token_issued',
            resourceType: 'students',
            resourceId: $student->id,
            actorUserId: $request->user()?->id,
            actingOrganizationId: $student->organization_id,
        ));

        return to_route('student.portal')->with('calendar_url', route('student.calendar.feed', ['token' => $token]));
    }

    /** Javni ICS prikaz; ne postoji sesija, pa se tenant postavlja iz organizacije u tokenu. */
    public function show(string $token): Response
    {
        $parsed = StudentCalendar::parseToken($token);
        abort_if($parsed === null, 404);
        [$organizationId, $secret] = $parsed;

        $body = DB::transaction(fn (): ?string => app(TenantContext::class)->runFor($organizationId, function () use ($organizationId, $secret): ?string {
            app(SetsPostgresTenantVariable::class)->set($organizationId);

            $student = Student::query()
                ->where('organization_id', $organizationId)
                ->where('calendar_token_hash', hash('sha256', $secret))
                ->first();

            return $student instanceof Student ? StudentCalendar::render($student) : null;
        }));

        abort_if($body === null, 404);

        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
