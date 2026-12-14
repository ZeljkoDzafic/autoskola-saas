<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Training\DemoEmailVerification;
use App\Domain\Training\DemoTest;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Cast;
use App\Support\Legal\LegalAcceptance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Javni demo test bez prijave. Pitanja su vlastiti primjeri (config/demo_test.php), jasno oznaceni kao demo. Rezultat se vidi
 * tek nakon besplatne registracije ili prijave; to se kaze prije pocetka. Marketinski pristanak je zasebno, neoznaceno polje i
 * registracija ne zavisi od njega. Anonimni pokusaj nosi samo tajni token (sesija + kolacic), bez licnih podataka.
 */
final class DemoTestController extends Controller
{
    private const string COOKIE = 'demo_attempt';

    public function intro(DemoTest $demo): View
    {
        return view('public.demo-intro', ['count' => count($demo->questions())]);
    }

    public function start(DemoTest $demo): RedirectResponse
    {
        $token = $demo->start();
        session()->put(self::COOKIE, $token);

        return to_route('demo.questions', status: 303)->withCookie(cookie(self::COOKIE, $token, 60 * 24 * 7, httpOnly: true, sameSite: 'lax'));
    }

    public function questions(Request $request, DemoTest $demo): View|RedirectResponse
    {
        $attempt = $demo->find($this->token($request));
        if ($attempt === null) {
            return to_route('demo.intro', status: 303);
        }
        if ($attempt->completed_at !== null) {
            return to_route('demo.finished', status: 303);
        }

        // Tacni odgovori se ne salju pregledniku.
        $questions = array_map(fn (array $q): array => array_diff_key($q, ['correct' => 1, 'explanation' => 1]), $demo->questions());

        return view('public.demo-questions', ['questions' => $questions]);
    }

    public function submit(Request $request, DemoTest $demo): RedirectResponse
    {
        $token = $this->token($request);
        abort_if($token === null || $demo->find($token) === null, 404);
        $request->validate(['answers' => ['required', 'array'], 'answers.*' => ['required', 'string', 'max:1']]);
        if (! $demo->complete($token, $request->array('answers'))) {
            throw ValidationException::withMessages(['answers' => __('training.complete_answers')]);
        }

        return to_route('demo.finished', status: 303);
    }

    /** "Test je zavrsen": rezultat je iza registracije. Prijavljen korisnik dobija rezultat odmah. */
    public function finished(Request $request, DemoTest $demo): View|RedirectResponse
    {
        $token = $this->token($request);
        $attempt = $demo->find($token);
        if ($attempt === null || $attempt->completed_at === null) {
            return to_route('demo.intro', status: 303);
        }
        $user = $request->user();
        if ($user instanceof User && $token !== null) {
            $demo->link($token, $user);

            return to_route('demo.result', status: 303);
        }

        return view('public.demo-finished');
    }

    public function register(Request $request, DemoTest $demo, DemoEmailVerification $verification): RedirectResponse
    {
        $token = $this->token($request);
        $attempt = $demo->find($token);
        abort_if($token === null || $attempt === null || $attempt->completed_at === null, 404);

        $request->validate([
            'email' => ['required', 'email:rfc', 'max:160'],
            'password' => ['required', 'string', Password::min(10)->max(128)],
            'marketing' => ['nullable', 'boolean'],
            'accept_legal' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ], ['accept_legal.accepted' => __('legal.register_required')]);

        $email = $request->string('email')->toString();
        if (User::query()->where('email', $email)->exists()) {
            // Isti odgovor kao za neispravne podatke: ne otkrivamo koje adrese imaju nalog; korisnik se moze prijaviti.
            throw ValidationException::withMessages(['email' => __('training.demo.email_unavailable')]);
        }

        $user = User::create([
            'email' => $email, 'password_hash' => Hash::make($request->string('password')->toString()), 'locale' => app()->getLocale(),
            'mfa_required' => false, 'is_platform_admin' => false, 'has_email_authentication' => false,
        ]);
        LegalAcceptance::record($user->id, 'demo_registration');
        if ($request->boolean('marketing')) {
            DB::table('users')->where('id', $user->id)->update(['marketing_opt_in_at' => now()]);
        }

        $verification->markPending($user);
        $verification->send($user);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::COOKIE, $token);
        $demo->link($token, $user, registered: true);

        return to_route('demo.verify', status: 303);
    }

    public function login(Request $request, DemoTest $demo): RedirectResponse
    {
        $token = $this->token($request);
        $attempt = $demo->find($token);
        abort_if($token === null || $attempt === null || $attempt->completed_at === null, 404);
        $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials = ['email' => $request->string('email')->toString(), 'password' => $request->string('password')->toString()];

        $key = 'demo-login|'.mb_strtolower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('portal.too_many_attempts')]);
        }
        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('portal.invalid_credentials')]);
        }
        $user = Auth::user();
        // Isto pravilo kao portal polaznika: osoblje i platformski admini ne ulaze samo lozinkom.
        if ($user instanceof User && ($user->requiresLoginOtp() || $user->is_platform_admin)) {
            Auth::logout();
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('portal.invalid_credentials')]);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(self::COOKIE, $token);
        if ($user instanceof User) {
            $demo->link($token, $user);
        }

        return to_route('demo.result', status: 303);
    }

    public function result(Request $request, DemoTest $demo, DemoEmailVerification $verification): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if ($verification->needsVerification($user)) {
            return to_route('demo.verify', status: 303);
        }
        $attempt = $demo->forUser($user);
        abort_if($attempt === null, 404);

        $answers = json_decode(Cast::str($attempt->answers), true);

        return view('public.demo-result', ['attempt' => $attempt, 'answers' => is_array($answers) ? $answers : [], 'questions' => $demo->questions()]);
    }

    /** Stranica "potvrdi e-mail": rezultat se otvara tek poslije potvrde adrese. */
    public function verifyNotice(Request $request, DemoEmailVerification $verification): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if (! $verification->needsVerification($user)) {
            return to_route('demo.result', status: 303);
        }

        return view('public.demo-verify', ['email' => $user->email]);
    }

    public function verifyResend(Request $request, DemoEmailVerification $verification): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        if (! $verification->needsVerification($user)) {
            return to_route('demo.result', status: 303);
        }
        $sent = $verification->send($user);

        return to_route('demo.verify', status: 303)->with($sent ? 'verify_sent' : 'verify_limited', true);
    }

    /** Potpisana veza iz poruke; radi i iz drugog preglednika (nije potrebna prijava). */
    public function verifyConfirm(Request $request, string $user, string $hash, DemoEmailVerification $verification): RedirectResponse
    {
        $account = User::query()->find($user);
        abort_unless($account instanceof User && $account->email_verification_pending && $verification->verify($account, $hash), 403);

        $current = $request->user();

        return $current instanceof User && $current->id === $account->id
            ? to_route('demo.result', status: 303)
            : to_route('demo.finished', status: 303)->with('verified', true);
    }

    private function token(Request $request): ?string
    {
        $token = $request->session()->get(self::COOKIE) ?? $request->cookie(self::COOKIE);

        return is_string($token) && preg_match('/^[a-f0-9]{40}$/', $token) === 1 ? $token : null;
    }
}
