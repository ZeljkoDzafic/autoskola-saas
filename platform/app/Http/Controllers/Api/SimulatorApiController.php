<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Simulator\AssignmentPayloads;
use App\Domain\Simulator\LaunchCodes;
use App\Domain\Simulator\SessionRecorder;
use App\Domain\Simulator\SessionRejected;
use App\Http\Controllers\Controller;
use App\Models\SimulatorBooking;
use App\Models\Student;
use App\Models\User;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * API simulatora za web klijent (ugovor vozacka-api.v1, tag simulator). Token ima SAMO ability `simulator` (ne otvara ostale rute polaznika),
 * kratko traje i dobija se razmjenom jednokratnog koda iz portala. Samo vlastiti podaci polaznika.
 */
final class SimulatorApiController extends Controller
{
    public const string DISCLAIMER_KEY = 'simulator.disclaimer';

    public function exchange(Request $request, LaunchCodes $codes): JsonResponse
    {
        $code = $request->input('code');
        $payload = is_string($code) ? $codes->redeem('portal', $code) : null;
        $user = is_array($payload) && is_string($payload['user_id'] ?? null) ? User::query()->find($payload['user_id']) : null;
        if (! $user instanceof User || ! is_array($payload)) {
            // Isti odgovor za nepostojeci, istekao i iskoristen kod.
            return response()->json(['message' => 'Invalid or expired code'], 401);
        }

        $minutes = max(1, Cast::int(config('simulator.token_ttl_minutes', 120)));
        $token = $user->createToken('simulator-web', ['simulator'], now()->addMinutes($minutes));
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $user->id, 'acting_organization_id' => Cast::str($payload['organization_id']), 'action' => 'simulator.token_issued',
            'resource_type' => 'user', 'resource_id' => $user->id, 'result' => 'ok',
        ]);

        return response()->json(['data' => [
            'token' => $token->plainTextToken, 'tokenType' => 'Bearer', 'expiresAt' => now()->addMinutes($minutes)->toIso8601String(),
            'organizationId' => Cast::str($payload['organization_id']), 'role' => 'student',
        ]]);
    }

    public function assignments(Request $request, AssignmentPayloads $payloads): JsonResponse
    {
        return response()->json(['data' => $payloads->forStudent($this->student($request))]);
    }

    public function storeSession(Request $request, SessionRecorder $recorder): JsonResponse
    {
        $student = $this->student($request);
        $this->guardBodySize($request);

        try {
            $result = $recorder->record($request->json()->all(), $student->id, 'web', $request->user()?->id);
        } catch (SessionRejected $e) {
            return response()->json(['message' => $e->reason, 'errors' => $e->errors], $e->status);
        }

        return response()->json(['data' => [
            'sessionId' => $result['session']->client_session_id, 'id' => $result['session']->id, 'status' => $result['status'], 'points' => $result['session']->points,
            'passed' => $result['session']->passed, 'adjusted' => $result['adjusted'],
        ]], $result['status'] === 'created' ? 201 : 200);
    }

    public function appointment(Request $request, string $id): JsonResponse
    {
        $student = $this->student($request);
        $booking = SimulatorBooking::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->whereKey($id)->firstOrFail();

        return response()->json(['data' => [
            'id' => $booking->id, 'startsAt' => $booking->starts_at->toIso8601String(), 'endsAt' => $booking->ends_at->toIso8601String(), 'status' => $booking->status,
            'assignments' => array_values(array_filter(app(AssignmentPayloads::class)->forStudent($student), static fn (array $a): bool => $a['appointmentId'] === $booking->id)),
        ]]);
    }

    private function guardBodySize(Request $request): void
    {
        abort_if(strlen($request->getContent()) > Cast::int(config('simulator.limits.max_body_bytes', 65536)), 413, 'Payload too large');
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
