<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/**
 * Granularne dozvole. Svaka dozvola nosi svoju "prirodnu" kategoriju podataka (record_scope)
 * i skup svrha za koje se smije koristiti (purpose).
 */
enum Permission: string
{
    case StudentRead = 'student.read';
    case StudentWrite = 'student.write';
    case LessonManage = 'lesson.manage';
    case ExamManage = 'exam.manage';
    case BillingRead = 'billing.read';
    case BillingManage = 'billing.manage';
    case AuditRead = 'audit.read';
    case VehicleManage = 'vehicle.manage';
    case InstructorManage = 'instructor.manage';
    case CategoryManage = 'category.manage';
    case SimulatorManage = 'simulator.manage';
    case TheoryClassManage = 'theoryclass.manage';
    case QuestionBankManage = 'questionbank.manage';
    case TestAttemptRead = 'testattempt.read';
    case TestAttemptWrite = 'testattempt.write';
    case ProgressRead = 'progress.read';
    case ProgressWrite = 'progress.write';

    public function defaultScope(): RecordScope
    {
        return match ($this) {
            self::StudentRead, self::StudentWrite => RecordScope::Administrative,
            self::LessonManage, self::ExamManage => RecordScope::Scheduling,
            self::BillingRead, self::BillingManage => RecordScope::Billing,
            self::AuditRead => RecordScope::Audit,
            self::VehicleManage, self::InstructorManage, self::CategoryManage => RecordScope::Scheduling,
            self::SimulatorManage, self::TheoryClassManage => RecordScope::Scheduling,
            self::QuestionBankManage => RecordScope::Scheduling,
            self::TestAttemptRead, self::TestAttemptWrite => RecordScope::Administrative,
            self::ProgressRead, self::ProgressWrite => RecordScope::Administrative,
        };
    }

    /** @return list<Purpose> */
    public function allowedPurposes(): array
    {
        return match ($this) {
            self::StudentRead => [Purpose::Treatment, Purpose::Scheduling, Purpose::StudentSelfService, Purpose::BreakGlass],
            self::StudentWrite => [Purpose::Treatment],
            self::LessonManage => [Purpose::Scheduling, Purpose::Treatment],
            self::ExamManage => [Purpose::Scheduling, Purpose::Treatment],
            self::BillingRead, self::BillingManage => [Purpose::Billing],
            self::AuditRead => [Purpose::Audit],
            self::VehicleManage, self::InstructorManage, self::CategoryManage => [Purpose::Scheduling],
            self::SimulatorManage => [Purpose::Scheduling],
            self::TheoryClassManage => [Purpose::Scheduling],
            self::QuestionBankManage => [Purpose::Scheduling],
            self::TestAttemptRead => [Purpose::StudentSelfService, Purpose::Scheduling],
            self::TestAttemptWrite => [Purpose::StudentSelfService],
            self::ProgressRead => [Purpose::StudentSelfService, Purpose::Scheduling],
            self::ProgressWrite => [Purpose::StudentSelfService],
        };
    }

    public function isStudentScoped(): bool
    {
        return match ($this) {
            self::StudentRead, self::StudentWrite,
            self::TestAttemptRead, self::TestAttemptWrite,
            self::ProgressRead, self::ProgressWrite => true,
            default => false,
        };
    }
}
