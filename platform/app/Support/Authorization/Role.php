<?php

declare(strict_types=1);

namespace App\Support\Authorization;

enum Role: string
{
    case PlatformAdmin = 'platform_admin';
    case SchoolAdmin = 'school_admin';
    case Instructor = 'instructor';
    case Receptionist = 'receptionist';
    case Student = 'student';
}
