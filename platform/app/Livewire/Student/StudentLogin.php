<?php

namespace App\Livewire\Student;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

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

        $key = mb_strtolower($this->email).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts('student-login', $key)) {
            throw ValidationException::withMessages([
                'email' => 'Previše pokušaja prijave. Pokušajte ponovo za par minuta.',
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit('student-login', $key);
            $this->addError('email', 'Pogrešan email ili lozinka.');
            return;
        }

        RateLimiter::clear('student-login', $key);

        $this->redirect('/student', navigate: true);
    }

    public function render()
    {
        return view('livewire.student.student-login');
    }
}
