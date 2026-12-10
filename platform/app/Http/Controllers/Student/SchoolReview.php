<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Directory\SchoolReviewEligibility;
use App\Domain\Platform\Operations;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Polaznik ocjenjuje svoju auto-školu (jedna ocjena po polazniku i školi; nova zamjenjuje staru). */
final class SchoolReview
{
    public function store(Request $request, SchoolReviewEligibility $eligibility, Operations $ops): RedirectResponse
    {
        $organization = app(TenantContext::class)->id();
        $user = $request->user();
        abort_if($organization === null || $user === null, 403);
        $student = Student::query()->where('organization_id', $organization)->where('user_id', $user->id)->first(['id']);
        abort_if($student === null, 403);
        abort_unless($eligibility->canReview($organization, $student->id), 403, __('directory.review.not_eligible'));

        $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:1000'],
        ]);
        $rating = $request->integer('rating');
        $body = $request->string('body')->trim()->toString() ?: null;

        $id = DB::transaction(function () use ($organization, $student, $user, $rating, $body): string {
            $existing = DB::table('school_reviews')->where('organization_id', $organization)->where('student_id', $student->id)->lockForUpdate()->value('id');
            if ($existing !== null) {
                // Nova ocjena polaznika zamjenjuje staru; sakrivena (moderisana) ostaje sakrivena.
                DB::table('school_reviews')->where('organization_id', $organization)->where('id', $existing)
                    ->update(['rating' => $rating, 'body' => $body, 'user_id' => $user->id, 'updated_at' => now()]);

                return is_scalar($existing) ? (string) $existing : '';
            }

            $id = DB::table('school_reviews')->insertGetId([
                'organization_id' => $organization, 'student_id' => $student->id, 'user_id' => $user->id,
                'rating' => $rating, 'body' => $body,
            ], 'id');

            return (string) $id;
        });
        $ops->audit('school_review.submitted', 'school_review', $id, $organization);

        return to_route('student.portal', status: 303)->with('status', __('directory.review.saved'));
    }
}
