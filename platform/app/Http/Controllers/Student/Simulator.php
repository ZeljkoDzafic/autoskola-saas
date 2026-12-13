<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Driving\DrivingLog;
use App\Domain\Simulator\BuildPublisher;
use App\Domain\Simulator\LaunchCodes;
use App\Domain\Simulator\SimulatorInsights;
use App\Models\DrivingSession;
use App\Models\SimulatorSession;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Portal polaznika: pokretanje web simulatora (iframe sa jednokratnim kodom), pregled mojih sesija i prekrsaja, preporuke i voznja u stvarnom autu
 * (pregled i potvrda polaznika). Samo vlastiti podaci. Rezultat simulatora je vjezba i ne garantuje prolaz ispita.
 */
final class Simulator
{
    public function index(Request $request, SimulatorInsights $insights, DrivingLog $driving): Response
    {
        return $this->render($request, $insights, $driving, null);
    }

    public function start(Request $request, SimulatorInsights $insights, DrivingLog $driving, LaunchCodes $codes, BuildPublisher $builds): Response
    {
        $student = $this->student($request);
        $code = $codes->issue('portal', ['user_id' => $request->user()?->id, 'organization_id' => $student->organization_id]);
        $base = $builds->webUrl();

        // Klijent dobija i adresu API-ja (ugovor v1 `/simulator/v1`); bez nje ne bi znao kome da posalje rezultat. Kod ide u fragment, ne u query.
        // parent_origin: iframe ima referrerpolicy=no-referrer, pa klijent inace ne bi znao kome smije slati poruke (ready/finished/token_expired).
        return $this->render($request, $insights, $driving, $base.'#code='.$code.'&api='.rawurlencode($this->apiUrl()).'&parent_origin='.rawurlencode($request->getSchemeAndHttpHost()), $base);
    }

    /** Novi jednokratni kod za iframe kad token istekne (klijent salje `token_expired`; portal odgovara porukom `vozacka:init`). */
    public function code(Request $request, LaunchCodes $codes): JsonResponse
    {
        $student = $this->student($request);

        return response()->json(['code' => $codes->issue('portal', ['user_id' => $request->user()?->id, 'organization_id' => $student->organization_id]), 'apiUrl' => $this->apiUrl()], headers: ['Cache-Control' => 'private, no-store']);
    }

    private function apiUrl(): string
    {
        $api = config('simulator.api_url');

        return is_string($api) && $api !== '' ? $api : url('/simulator/v1');
    }

    public function sign(Request $request, string $session, DrivingLog $driving): RedirectResponse
    {
        $student = $this->student($request);
        $record = DrivingSession::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->findOrFail($session);
        try {
            $driving->signAsStudent($record, $request->user() ?? abort(403));
        } catch (DomainException) {
            abort(422);
        }

        return to_route('student.simulator.index', status: 303);
    }

    private function render(Request $request, SimulatorInsights $insights, DrivingLog $driving, ?string $launchUrl, ?string $base = null): Response
    {
        $student = $this->student($request);
        if ($launchUrl !== null) {
            // CSP stranice dopusta okvir samo za izvor web simulatora (lokalni build ili URL iz konfiguracije).
            $request->attributes->set('csp_frame_src', self::frameSource($base ?? config()->string('simulator.web_url')));
        }

        return response()->view('student.simulator', [
            'student' => $student, 'launchUrl' => $launchUrl, 'summary' => $insights->summary($student), 'recommendations' => $insights->recommendations($student),
            'assignments' => $insights->assignments($student),
            'sessions' => SimulatorSession::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->with('violations')->orderByDesc('started_at')->limit(10)->get(),
            'drivingSessions' => DrivingSession::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->with('instructor')->orderByDesc('driven_on')->limit(10)->get(),
            'drivingSummary' => $driving->summary($student),
        ], headers: ['Cache-Control' => 'private, no-store']);
    }

    /** Izvor za `frame-src`: 'self' za lokalnu putanju, inace tacan https origin; nista drugo. */
    public static function frameSource(string $url): string
    {
        if (str_starts_with($url, '/')) {
            return "'self'";
        }
        $parts = parse_url($url);

        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && isset($parts['host']) ? 'https://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : "'none'";
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
