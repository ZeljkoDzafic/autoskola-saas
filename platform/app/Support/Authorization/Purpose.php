<?php

declare(strict_types=1);

namespace App\Support\Authorization;

enum Purpose: string
{
    case Scheduling = 'scheduling';
    case Billing = 'billing';
    case Audit = 'audit';
    case Verification = 'verification';
    case Treatment = 'treatment';
    case StudentSelfService = 'student_self_service';
    case BreakGlass = 'break_glass';
}
