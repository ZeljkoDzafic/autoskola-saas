<?php

declare(strict_types=1);

namespace App\Domain\Training;

use App\Models\Question;
use App\Models\QuestionImportBatch;
use App\Support\Audit\AuditEvent;
use App\Support\Audit\AuditLogger;

/**
 * Brzo skidanje pitanja iz objave (pojedinacno, grupno ili cijela serija uvoza) i vracanje. Podaci se nikad ne brisu:
 * skinuto pitanje ima `is_published = false` i ne ulazi ni u jedan test; vracanje je isto tako jedan korak. Svaka radnja se audituje.
 */
final class QuestionPublication
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param iterable<array-key, Question> $questions */
    public function unpublish(iterable $questions, string $reason = 'manual'): int
    {
        return $this->set($questions, false, $reason);
    }

    /** @param iterable<array-key, Question> $questions */
    public function republish(iterable $questions): int
    {
        return $this->set($questions, true, 'restore');
    }

    public function unpublishBatch(QuestionImportBatch $batch): int
    {
        $questions = Question::query()->where('organization_id', $batch->organization_id)->where('import_batch_id', $batch->id)->where('is_published', true)->get();
        $count = $this->set($questions, false, 'batch');
        $this->record('question_batch.unpublished', 'question_import_batch', $batch->id, $batch->organization_id, ['count' => $count]);

        return $count;
    }

    public function republishBatch(QuestionImportBatch $batch): int
    {
        $questions = Question::query()->where('organization_id', $batch->organization_id)->where('import_batch_id', $batch->id)->where('is_published', false)->get();
        $count = $this->set($questions, true, 'batch_restore');
        $this->record('question_batch.republished', 'question_import_batch', $batch->id, $batch->organization_id, ['count' => $count]);

        return $count;
    }

    /** @param iterable<array-key, Question> $questions */
    private function set(iterable $questions, bool $published, string $reason): int
    {
        $count = 0;
        foreach ($questions as $question) {
            if ($question->is_published === $published) {
                continue;
            }
            $question->update(['is_published' => $published, 'unpublished_at' => $published ? null : now()]);
            $this->record($published ? 'question.republished' : 'question.unpublished', 'question', $question->id, $question->organization_id, ['reason' => $reason]);
            $count++;
        }

        return $count;
    }

    /** @param array<string, mixed> $context */
    private function record(string $action, string $type, string $id, string $organizationId, array $context): void
    {
        $this->audit->record(new AuditEvent(
            action: $action, resourceType: $type, resourceId: $id, context: $context,
            actorUserId: auth()->id() !== null ? (string) auth()->id() : null, actingOrganizationId: $organizationId,
        ));
        $this->audit->flush();
    }
}
