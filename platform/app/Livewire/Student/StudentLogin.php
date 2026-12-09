<?php

namespace App\Livewire\Student;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class StudentLogin extends Component
{
    public string $email = '';

    public string $password = '';

    public function login(): void
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = 'student-login|'.mb_strtolower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('portal.too_many_attempts'),
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($key, 60);
            $this->addError('email', __('portal.invalid_credentials'));

            return;
        }

        // Sesija je zajednicka sa panelima: osoblje i platformski administratori se ne smiju
        // prijaviti samo lozinkom ovdje, jer bi time zaobisli dvostepenu prijavu panela.
        $user = Auth::user();
        if ($user instanceof User && ($user->requiresLoginOtp() || $user->is_platform_admin)) {
            Auth::logout();
            RateLimiter::hit($key, 60);
            $this->addError('email', __('portal.invalid_credentials'));

            return;
        }

        RateLimiter::clear($key);
        request()->session()->regenerate();

        $this->redirect('/student', navigate: true);
    }

    public function render()
    {
        return view('livewire.student.student-login');
    }
}
