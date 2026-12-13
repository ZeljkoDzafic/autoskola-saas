<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Driving\DrivingLog;
use App\Domain\Guardians\GuardianAccess;
use App\Domain\Skills\SkillRatings;
use App\Domain\Simulator\SimulatorInsights;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\Student;
use App\Support\Tenancy\SetsPostgresTenantVariable;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Javni read-only pregled za roditelja/staratelja (T-22). Bez sesije: tenant dolazi iz tokena, nista se ne mijenja, svaki neuspjeh je isti 404. */
final class GuardianView
{
    public function __invoke(string $token, GuardianAccess $access): Response
    {
        $parsed = GuardianAccess::parseToken($token);
        abort_if($parsed === null, 404);
        [$organizationId, $secret] = $parsed;

        $data = DB::transaction(fn (): ?array => app(TenantContext::class)->runFor($organizationId, function () use ($organizationId, $secret, $access): ?array {
            app(SetsPostgresTenantVariable::class)->set($organizationId);
            $link = $access->resolve($organizationId, $secret);
            if ($link === null) {
                return null;
            }
            $student = $link->student;
            abort_if($student === null, 404);

            return [
                'link' => $link,
                'student' => $student,
                'packages' => Enrollment::query()->where('organization_id', $organizationId)->where('student_id', $student->id)
                    ->whereNotNull('training_minutes')->withTrainingBalance($organizationId)->latest('enrolled_on')->limit(5)->get(),
                'lessons' => Lesson::query()->where('organization_id', $organizationId)->where('starts_at', '>=', now()->subDays(30))
                    ->whereHas('enrollment', fn ($q) => $q->where('organization_id', $organizationId)->where('student_id', $student->id))
                    ->orderBy('starts_at')->limit(20)->get(),
                'skills' => $this->skillMaps($student),
                'sim' => app(SimulatorInsights::class)->summary($student, 1),
                'driving' => app(DrivingLog::class)->summary($student),
                'exams' => Exam::query()->where('organization_id', $organizationId)->where('student_id', $student->id)->orderBy('scheduled_at')->limit(10)->get(),
            ];
        }));
        abort_if($data === null, 404);

        return response()->view('guardian.progress', $data)->withHeaders([
            'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer',
        ]);
    }

    /** @return array<string, list<array{skill: string, level: int|null}>> mapa vjestina po kategoriji (zadnja ocjena instruktora) */
    private function skillMaps(Student $student): array
    {
        $skills = app(SkillRatings::class);
        $maps = [];
        foreach ($skills->categoriesOf($student) as $category) {
            $maps[$category] = $skills->mapFor($student, $category);
        }

        return $maps;
    }
}
