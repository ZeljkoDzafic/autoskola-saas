<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\Simulator\AssignmentPayloads;
use App\Domain\Simulator\LaunchCodes;
use App\Domain\Simulator\SessionRecorder;
use App\Domain\Simulator\SessionRejected;
use App\Http\Controllers\Controller;
use App\Models\SimulatorAssignment;
use App\Models\SimulatorBooking;
use App\Models\Student;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API kokpit stanice u autoskoli (ugovor vozacka-api.v1, tag station). Autentikacija API kljucem skole sa dozvolom `simulator:station`
 * (jedan kljuc po stanici; rotacija i opoziv kao kod ostalih kljuceva). Stanica vidi samo skracena imena polaznika svoje skole radi izbora na konzoli.
 * Rezultati stizu pojedinacno ili u grupi (offline red): svaka stavka se obradjuje zasebno i idempotentno, pa kasna sinhronizacija ne pravi duplikate.
 */
final class SimulatorStationController extends Controller
{
    public function students(Request $request): JsonResponse
    {
        $q = trim(Cast::str($request->query('q')));
        $query = Student::query()->where('organization_id', $this->org())->orderBy('last_name')->orderBy('first_name')->limit(50);
        if ($q !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(mb_substr($q, 0, 40))).'%';
            $query->where(fn ($w) => $w->whereRaw('lower(first_name) like ?', [$like])->orWhereRaw('lower(last_name) like ?', [$like]));
        }

        return response()->json(['data' => $query->get()->map(fn (Student $s): array => [
            'studentId' => $s->id, 'label' => $this->label($s),
            'activeAssignments' => SimulatorAssignment::query()->where('organization_id', $this->org())->where('student_id', $s->id)->where('status', 'active')->count(),
        ])->values()]);
    }

    public function assignments(string $student, AssignmentPayloads $payloads): JsonResponse
    {
        $found = Student::query()->where('organization_id', $this->org())->whereKey($student)->firstOrFail();

        return response()->json(['data' => $payloads->forStudent($found)]);
    }

    /** Razmjena koda koji je instruktor pripremio u panelu (konzola kokpita): vraca polaznika i dodijeljeni scenarij za start sesije. */
    public function launch(Request $request, LaunchCodes $codes, AssignmentPayloads $payloads): JsonResponse
    {
        $code = $request->input('code');
        $payload = is_string($code) ? $codes->redeem('station', $code) : null;
        if (! is_array($payload) || ($payload['organization_id'] ?? null) !== $this->org()) {
            return response()->json(['message' => 'Invalid or expired code'], 404);
        }
        $student = Student::query()->where('organization_id', $this->org())->whereKey(Cast::str($payload['student_id']))->firstOrFail();
        $assignmentId = Cast::str($payload['assignment_id'] ?? '');
        $assignment = collect($payloads->forStudent($student))->firstWhere('assignmentId', $assignmentId);
        abort_if($assignment === null, 404);

        return response()->json(['data' => ['studentId' => $student->id, 'label' => $this->label($student), 'assignment' => $assignment]]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $date = $request->query('date');
        $day = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : now()->toDateString();
        $bookings = SimulatorBooking::query()->where('organization_id', $this->org())->where('status', '!=', 'cancelled')
            ->whereDate('starts_at', $day)->with('student')->orderBy('starts_at')->limit(100)->get();

        return response()->json(['data' => $bookings->map(fn (SimulatorBooking $b): array => [
            'id' => $b->id, 'startsAt' => $b->starts_at->toIso8601String(), 'endsAt' => $b->ends_at->toIso8601String(), 'status' => $b->status,
            'studentId' => $b->student_id, 'label' => $this->label($b->student),
        ])->values()]);
    }

    public function storeSessions(Request $request, SessionRecorder $recorder): JsonResponse
    {
        abort_if(strlen($request->getContent()) > Cast::int(config('simulator.limits.max_body_bytes', 65536)) * 4, 413, 'Payload too large');
        $body = $request->json()->all();
        $items = is_array($body['sessions'] ?? null) ? array_values($body['sessions']) : [$body];
        abort_if(count($items) > Cast::int(config('simulator.limits.max_batch', 50)), 422, 'Too many sessions');

        $results = [];
        foreach ($items as $item) {
            $item = is_array($item) ? $item : [];
            $key = is_string($item['sessionId'] ?? null) ? $item['sessionId'] : null;
            $studentId = is_string($item['studentId'] ?? null) ? $item['studentId'] : '';
            try {
                $student = Student::query()->where('organization_id', $this->org())->whereKey($studentId)->first();
                if (! $student instanceof Student) {
                    throw new SessionRejected('invalid', ['studentId' => ['unknown_student']]);
                }
                /** @var array<string, mixed> $item */
                $result = $recorder->record($item, $student->id, 'cockpit');
                $results[] = ['sessionId' => $key, 'status' => $result['status'], 'id' => $result['session']->id, 'points' => $result['session']->points, 'passed' => $result['session']->passed, 'adjusted' => $result['adjusted']];
            } catch (SessionRejected $e) {
                $results[] = ['sessionId' => $key, 'status' => 'rejected', 'reason' => $e->reason, 'errors' => $e->errors];
            }
        }

        if (is_array($body['sessions'] ?? null)) {
            return response()->json(['data' => $results]);
        }

        $single = $results[0];
        $status = match ($single['status']) {
            'created' => 201,
            'duplicate' => 200,
            default => $single['reason'] === 'session_id_conflict' ? 409 : 422,
        };

        return response()->json(['data' => $single], $status);
    }

    private function label(Student $student): string
    {
        return trim($student->first_name.' '.mb_substr($student->last_name, 0, 1).'.');
    }

    private function org(): string
    {
        return (string) app(TenantContext::class)->id();
    }
}
