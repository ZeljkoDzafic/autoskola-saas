<?php

declare(strict_types=1);

namespace App\Support\Authorization;

enum RecordScope: string
{
    case Administrative = 'administrative';
    case Scheduling = 'scheduling';
    case Billing = 'billing';
    case Audit = 'audit';
}
