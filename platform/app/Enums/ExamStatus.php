<?php

declare(strict_types=1);

namespace App\Enums;

enum ExamStatus: string
{
    case Scheduled = 'scheduled';
    case Passed = 'passed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
}
