<?php

declare(strict_types=1);

namespace App\Support\Authorization;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;

/**
 * Global scope: prijavljeni korisnik sa ulogom instruktora (bez uloge admina/recepcije) vidi samo redove
 * vezane za sebe. Nije zamjena za policy ni RLS (AGENTS.md pravilo 1); dodatna je linija odbrane.
 *
 * Mode 'column': red ima instructor_id. Mode 'student': polaznik vidljiv ako ima termin vožnje ili predavanje kod instruktora.
 * Mode 'enrollment': upis vidljiv ako ima termin vožnje kod instruktora ili polaznik slusa njegovo predavanje.
 */
final class InstructorVisibilityScope implements Scope
{
    public function __construct(private readonly string $mode = 'column') {}

    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();
        if ($user === null || ! InstructorScope::restricted($user)) {
            return;
        }
        $own = InstructorScope::instructorId($user);
        $table = $model->getTable();

        if ($own === null) {
            $builder->whereRaw('false');

            return;
        }

        match ($this->mode) {
            'column' => $builder->where($table.'.instructor_id', $own),
            'student' => $builder->where(fn (Builder $q) => $q
                ->whereIn($table.'.id', DB::table('enrollments')->join('lessons', 'lessons.enrollment_id', '=', 'enrollments.id')->where('lessons.instructor_id', $own)->select('enrollments.student_id'))
                ->orWhereIn($table.'.id', DB::table('theory_class_attendees')->join('theory_classes', 'theory_classes.id', '=', 'theory_class_attendees.theory_class_id')->where('theory_classes.instructor_id', $own)->select('theory_class_attendees.student_id'))),
            default => $builder->where(fn (Builder $q) => $q
                ->whereIn($table.'.id', DB::table('lessons')->where('instructor_id', $own)->select('enrollment_id'))
                ->orWhereIn($table.'.student_id', DB::table('theory_class_attendees')->join('theory_classes', 'theory_classes.id', '=', 'theory_class_attendees.theory_class_id')->where('theory_classes.instructor_id', $own)->select('theory_class_attendees.student_id'))),
        };
    }
}
