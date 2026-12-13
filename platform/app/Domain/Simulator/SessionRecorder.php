<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Models\SimulatorAssignment;
use App\Models\SimulatorBooking;
use App\Models\SimulatorScenario;
use App\Models\SimulatorSession;
use App\Models\SimulatorViolation;
use App\Support\Cast;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Prijem rezultata sesije simulatora (ugovor vozacka-api.v1). Klijentu se ne vjeruje: server provjerava granice, da scenarij i pravila
 * postoje u katalogu skole (u trenutnoj ili starijoj prihvatljivoj verziji), da su tipovi prekrsaja iz pravila te verzije, i sam racuna bodove i `passed` (kriticni prekrsaj ili prag).
 * Idempotentno po (skola, sessionId): isti sessionId + isti contentHash vraca postojeci zapis; isti sessionId sa drugim sadrzajem je sukob (409).
 */
final class SessionRecorder
{
    public function __construct(private readonly TenantContext $tenant, private readonly ScenarioCatalog $catalog) {}

    /**
     * @param  array<string, mixed>  $input  zahtjev klijenta (camelCase, ugovor v1)
     * @return array{status: 'created'|'duplicate', session: SimulatorSession, adjusted: bool}
     */
    public function record(array $input, string $studentId, string $source, ?string $actorUserId = null): array
    {
        $organizationId = (string) $this->tenant->id();
        $limits = (array) config('simulator.limits', []);

        $validator = Validator::make($input, [
            'sessionId' => ['required', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'client' => ['required', 'string', 'in:'.$source],
            'appointmentId' => ['nullable', 'uuid'],
            'scenarioId' => ['required', 'string', 'max:80'],
            'scenarioVersion' => ['required', 'string', 'max:20'],
            'rulesetId' => ['required', 'string', 'max:80'],
            'rulesetVersion' => ['required', 'string', 'max:20'],
            'startedAt' => ['required', 'date'],
            'durationS' => ['required', 'numeric', 'min:0', 'max:'.Cast::int($limits['max_duration_s'] ?? 7200)],
            'points' => ['required', 'integer', 'min:0', 'max:10000'],
            'passed' => ['required', 'boolean'],
            'contentHash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'stationId' => [$source === 'cockpit' ? 'required' : 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'violations' => ['present', 'array', 'max:'.Cast::int($limits['max_violations'] ?? 200)],
            'violations.*.type' => ['required', 'string', 'max:60'],
            'violations.*.t' => ['required', 'numeric', 'min:0', 'max:'.(Cast::int($limits['max_duration_s'] ?? 7200) + 60)],
            'violations.*.z' => ['nullable', 'numeric', 'between:-1000000,1000000'],
            'violations.*.note' => ['nullable', 'string', 'max:200'],
            'replayRef' => ['nullable', 'string', 'max:200'],
            'replay' => ['nullable', 'array'],
        ]);
        if ($validator->fails()) {
            /** @var array<string, list<string>> $errors */
            $errors = $validator->errors()->toArray();
            throw new SessionRejected('invalid', $errors);
        }

        $started = CarbonImmutable::parse(Cast::str($input['startedAt']));
        if ($started->greaterThan(now()->addMinutes(Cast::int($limits['max_future_skew_minutes'] ?? 10))) || $started->lessThan(now()->subDays(Cast::int($limits['max_age_days'] ?? 90)))) {
            throw new SessionRejected('invalid', ['startedAt' => ['out_of_range']]);
        }

        $scenario = $this->catalog->find(Cast::str($input['scenarioId']));
        if (! $scenario instanceof SimulatorScenario) {
            throw new SessionRejected('invalid', ['scenarioId' => ['unknown_scenario']]);
        }
        // Pravila po verziji koju je klijent poslao: trenutna ili starija prihvatljiva (stari klijenti); nepoznata verzija je version_mismatch.
        $rules = $this->catalog->rulesFor($scenario, Cast::str($input['scenarioVersion']), Cast::str($input['rulesetId']), Cast::str($input['rulesetVersion']));
        if ($rules === null) {
            throw new SessionRejected('invalid', ['rulesetVersion' => ['version_mismatch']]);
        }

        $replayMeta = $this->replayMeta($input);

        $points = 0;
        $critical = false;
        $violations = [];
        foreach (array_values((array) $input['violations']) as $index => $violation) {
            $violation = (array) $violation;
            $rule = $rules['violation_rules'][Cast::str($violation['type'] ?? '')] ?? null;
            if (! is_array($rule)) {
                throw new SessionRejected('invalid', ['violations.'.$index.'.type' => ['unknown_type']]);
            }
            $points += (int) $rule['points'];
            $critical = $critical || (bool) $rule['critical'];
            $violations[] = ['type' => Cast::str($violation['type']), 't_s' => round(Cast::float($violation['t']), 2), 'z_m' => isset($violation['z']) ? round(Cast::float($violation['z']), 2) : null, 'points' => (int) $rule['points'], 'note' => $violation['note'] ?? null];
        }
        // Isto kao klijenti (web evaluator, kokpit Evaluator): kriticni prekrsaj ili prag bodova je pad. Server ne vidi `finished`, pa klijentova tvrdnja
        // `passed = false` (prekinuta voznja) se postuje; `passed = true` se nikad ne prihvata bez server-izracunatog prolaza.
        $computed = ! $critical && $points < $rules['fail_at_points'];
        $claimed = filter_var($input['passed'], FILTER_VALIDATE_BOOLEAN);
        $passed = $computed && $claimed;
        $adjusted = $points !== Cast::int($input['points']) || $passed !== $claimed;

        $existing = SimulatorSession::query()->where('organization_id', $organizationId)->where('client_session_id', Cast::str($input['sessionId']))->first();
        if ($existing instanceof SimulatorSession) {
            return $this->duplicate($existing, $studentId, Cast::str($input['contentHash']), $adjusted);
        }

        $bookingId = $this->bookingId($input, $studentId, $organizationId);
        $assignment = SimulatorAssignment::query()->where('organization_id', $organizationId)->where('student_id', $studentId)->where('scenario_id', $scenario->id)->where('status', 'active')->orderBy('created_at')->first();

        try {
            $session = DB::transaction(function () use ($organizationId, $studentId, $scenario, $rules, $assignment, $bookingId, $input, $source, $started, $points, $passed, $replayMeta, $violations): SimulatorSession {
                $session = SimulatorSession::create([
                    'organization_id' => $organizationId, 'student_id' => $studentId, 'scenario_id' => $scenario->id, 'assignment_id' => $assignment?->id, 'simulator_booking_id' => $bookingId,
                    'client_session_id' => Cast::str($input['sessionId']), 'source' => $source, 'station_id' => $source === 'cockpit' ? Cast::str($input['stationId']) : null,
                    'scenario_key' => $scenario->key, 'scenario_version' => $rules['scenario_version'], 'ruleset_key' => $rules['ruleset_key'], 'ruleset_version' => $rules['ruleset_version'],
                    'started_at' => $started, 'duration_s' => (int) ceil(Cast::float($input['durationS'])), 'points' => $points, 'passed' => $passed,
                    'content_hash' => Cast::str($input['contentHash']), 'replay_meta' => $replayMeta,
                ]);
                foreach ($violations as $violation) {
                    SimulatorViolation::create(['organization_id' => $organizationId, 'session_id' => $session->id] + $violation);
                }

                return $session;
            });
        } catch (UniqueConstraintViolationException) {
            // Utrka sa istim sessionId: pobjednik je vec upisan.
            $existing = SimulatorSession::query()->where('organization_id', $organizationId)->where('client_session_id', Cast::str($input['sessionId']))->firstOrFail();

            return $this->duplicate($existing, $studentId, Cast::str($input['contentHash']), $adjusted);
        }

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $actorUserId, 'acting_organization_id' => $organizationId, 'action' => 'simulator.session_recorded', 'resource_type' => 'simulator_session', 'resource_id' => $session->id,
            'result' => 'ok', 'context' => json_encode(['source' => $source, 'scenario' => $scenario->key, 'passed' => $passed, 'adjusted' => $adjusted], JSON_THROW_ON_ERROR),
        ]);

        return ['status' => 'created', 'session' => $session, 'adjusted' => $adjusted];
    }

    /** @return array{status: 'duplicate', session: SimulatorSession, adjusted: bool} */
    private function duplicate(SimulatorSession $existing, string $studentId, string $hash, bool $adjusted): array
    {
        if ($existing->student_id !== $studentId || $existing->content_hash !== $hash) {
            throw new SessionRejected('session_id_conflict', ['sessionId' => ['conflict']], 409);
        }

        return ['status' => 'duplicate', 'session' => $existing, 'adjusted' => $adjusted];
    }

    /** @param array<string, mixed> $input */
    private function bookingId(array $input, string $studentId, string $organizationId): ?string
    {
        $id = $input['appointmentId'] ?? null;
        if (! is_string($id) || $id === '') {
            return null;
        }
        $exists = SimulatorBooking::query()->where('organization_id', $organizationId)->where('student_id', $studentId)->where('id', $id)->exists();
        if (! $exists) {
            throw new SessionRejected('invalid', ['appointmentId' => ['unknown_appointment']]);
        }

        return $id;
    }

    /**
     * Opcioni metapodaci snimka (bez videa): samo dozvoljeni kljucevi, skalarne vrijednosti, mali JSON.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, scalar>|null
     */
    private function replayMeta(array $input): ?array
    {
        $meta = [];
        foreach ((array) ($input['replay'] ?? []) as $key => $value) {
            if (! in_array($key, (array) config('simulator.replay_meta_keys', []), true) || ! is_scalar($value) || (is_string($value) && mb_strlen($value) > 200)) {
                throw new SessionRejected('invalid', ['replay.'.$key => ['not_allowed']]);
            }
            $meta[(string) $key] = $value;
        }
        if (is_string($input['replayRef'] ?? null) && $input['replayRef'] !== '') {
            $meta['storage_ref'] = $input['replayRef'];
        }

        return $meta === [] ? null : $meta;
    }
}
