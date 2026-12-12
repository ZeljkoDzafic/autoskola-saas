<?php

declare(strict_types=1);

namespace App\Domain\Simulator;

use App\Models\Student;

/** Zapisi dodijeljenih scenarija za klijente simulatora (web i kokpit), isti oblik na oba puta. */
final class AssignmentPayloads
{
    public function __construct(private readonly SimulatorInsights $insights) {}

    /** @return list<array<string, mixed>> */
    public function forStudent(Student $student): array
    {
        $out = [];
        foreach ($this->insights->assignments($student) as $row) {
            $assignment = $row['assignment'];
            $out[] = [
                'assignmentId' => $assignment->id, 'dueOn' => $assignment->due_on?->toDateString(), 'requiredPasses' => $assignment->required_passes,
                'passes' => $row['passes'], 'completed' => $row['completed'], 'note' => $assignment->note, 'appointmentId' => $assignment->simulator_booking_id,
            ] + ScenarioCatalog::payload($row['scenario']);
        }

        return $out;
    }
}
