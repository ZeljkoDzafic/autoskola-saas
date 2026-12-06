<?php

namespace App\Livewire\Student;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\Student;

class StudentPortal extends Component
{
    public function render()
    {
        $user = Auth::user();
        $student = $user ? Student::query()->where('user_id', $user->id)->first() : null;

        return view('livewire.student.student-portal', [
            'student' => $student,
        ]);
    }
}
