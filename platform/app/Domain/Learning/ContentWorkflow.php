<?php

declare(strict_types=1);

namespace App\Domain\Learning;

use App\Domain\Platform\Operations;
use App\Models\LearningCourse;
use App\Models\LearningLesson;
use App\Models\User;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;

/**
 * Tok odobravanja sadrzaja ucenja (kurs i tema), kao kod pitanja: nacrt -> ceka strucni pregled -> strucno pregledano -> objavljeno.
 * Polaznik vidi samo objavljeno. Odobravanje i objava traze da nema oznake [PROVJERA] i da su blokovi ispravni (siguran SVG);
 * globalni paket platforme (organization_id NULL) mijenja samo platformski administrator. Svaka radnja se audituje.
 */
final class ContentWorkflow
{
    /** @var array<string, list<string>> */
    private const array ALLOWED = [
        'draft' => ['awaiting_review', 'archived'],
        'awaiting_review' => ['reviewed', 'draft', 'archived'],
        'reviewed' => ['published', 'draft', 'archived'],
        'published' => ['reviewed', 'archived'],
        'archived' => ['draft'],
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    public function submit(LearningCourse|LearningLesson $item, User $actor): void
    {
        $this->move($item, ContentStatus::AwaitingReview, $actor);
    }

    public function approve(LearningCourse|LearningLesson $item, User $actor, ?string $note = null): void
    {
        $this->move($item, ContentStatus::Reviewed, $actor, $note);
    }

    public function publish(LearningCourse|LearningLesson $item, User $actor): void
    {
        $this->move($item, ContentStatus::Published, $actor);
    }

    /** Skida sa objave, ali zadrzava odobrenje (ponovna objava je jedan korak). */
    public function unpublish(LearningCourse|LearningLesson $item, User $actor): void
    {
        $this->move($item, ContentStatus::Reviewed, $actor);
    }

    public function returnToDraft(LearningCourse|LearningLesson $item, User $actor, ?string $note = null): void
    {
        $this->move($item, ContentStatus::Draft, $actor, $note);
    }

    public function archive(LearningCourse|LearningLesson $item, User $actor): void
    {
        $this->move($item, ContentStatus::Archived, $actor);
    }

    public function can(LearningCourse|LearningLesson $item, ContentStatus $to): bool
    {
        return in_array($to->value, self::ALLOWED[$item->status] ?? [], true);
    }

    private function move(LearningCourse|LearningLesson $item, ContentStatus $to, User $actor, ?string $note = null): void
    {
        if (! $this->can($item, $to)) {
            throw ContentTransitionException::because('transition');
        }
        if (in_array($to, [ContentStatus::Reviewed, ContentStatus::Published], true) && $item->status !== ContentStatus::Published->value) {
            $this->assertReady($item);
        }
        if ($to === ContentStatus::Reviewed && $item->status === ContentStatus::AwaitingReview->value
            && (bool) config('learning.require_separate_reviewer') && $item->created_by === $actor->id) {
            throw ContentTransitionException::because('separate_reviewer');
        }

        $changes = ['status' => $to->value];
        if ($to === ContentStatus::Reviewed && $item->status === ContentStatus::AwaitingReview->value) {
            $changes += ['reviewed_by' => $actor->id, 'reviewed_at' => now()];
        } elseif ($to === ContentStatus::Published) {
            $changes += ['published_at' => now()];
        } elseif ($to === ContentStatus::Draft || $to === ContentStatus::AwaitingReview) {
            $changes += ['reviewed_by' => null, 'reviewed_at' => null, 'published_at' => null];
        } elseif ($to === ContentStatus::Reviewed) {
            $changes += ['published_at' => null];
        }
        if ($item instanceof LearningLesson && $note !== null) {
            $changes['review_note'] = mb_substr($note, 0, 2000);
        }

        $from = $item->status;
        $write = function () use ($item, $changes): void {
            $item->forceFill($changes)->save();
        };
        $item->organization_id === null ? app(Operations::class)->run($write) : $write();

        $this->audit->record(new AuditEvent(
            action: ($item instanceof LearningLesson ? 'learning.lesson.' : 'learning.course.').$to->value, resourceType: $item->getTable(), resourceId: $item->id,
            context: ['from' => $from, 'to' => $to->value, 'version' => $item->version, 'platform_pack' => $item->organization_id === null],
            actorUserId: $actor->id, actingOrganizationId: $item->organization_id,
        ));
        $this->audit->flush();
    }

    private function assertReady(LearningCourse|LearningLesson $item): void
    {
        if ($item instanceof LearningLesson) {
            if (LessonBlocks::problems($item->blocks ?? []) !== []) {
                throw ContentTransitionException::because('invalid_blocks');
            }
            if ($item->needsVerification()) {
                throw ContentTransitionException::because('verification_marker');
            }
        } elseif (LessonBlocks::containsVerificationMarker($item->title, $item->summary, [])) {
            throw ContentTransitionException::because('verification_marker');
        }
    }
}
