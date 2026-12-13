<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Leaderboard\Leaderboard;
use App\Domain\Leaderboard\LeaderboardRejected;
use App\Domain\Skills\SkillRatings;
use App\Domain\Training\ReviewReminders;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Napredak polaznika: mapa vjestina, serija dana i znacke, opt-in rang lista pod pseudonimom i podsjetnik za ponavljanje. */
final class Progress
{
    public function skills(Request $request, SkillRatings $skills): View
    {
        $student = $this->student($request);
        $maps = [];
        foreach ($skills->categoriesOf($student) as $category) {
            $maps[$category] = $skills->mapFor($student, $category);
        }

        return view('student.skills', compact('maps'));
    }

    public function leaderboard(Request $request, Leaderboard $board): View
    {
        $student = $this->student($request);

        return view('student.leaderboard', [
            'eligible' => Leaderboard::eligible($student), 'joined' => $board->participant($student), 'board' => $board->weekly($student),
            'streak' => $board->streak($student), 'badges' => $board->badges($student),
        ]);
    }

    public function join(Request $request, Leaderboard $board): RedirectResponse
    {
        try {
            $board->join($this->student($request));
        } catch (LeaderboardRejected $e) {
            return to_route('student.leaderboard', status: 303)->withErrors(['leaderboard' => __('wave4.leaderboard.rejected.'.$e->reason)]);
        }

        return to_route('student.leaderboard', status: 303)->with('status', __('wave4.leaderboard.joined_ok'));
    }

    public function leave(Request $request, Leaderboard $board): RedirectResponse
    {
        $board->leave($this->student($request));

        return to_route('student.leaderboard', status: 303)->with('status', __('wave4.leaderboard.left_ok'));
    }

    public function reviewReminder(Request $request, ReviewReminders $reminders): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $reminders->setOptIn($this->student($request), (bool) $data['enabled']);

        return to_route('student.tests.index', status: 303)->with('status', __($data['enabled'] ? 'wave4.review_reminder.on' : 'wave4.review_reminder.off'));
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())->where('user_id', $request->user()?->id)->firstOrFail();
    }
}
