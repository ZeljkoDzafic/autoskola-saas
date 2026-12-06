<?php

declare(strict_types=1);

namespace App\Support\Authorization;

/**
 * Mapira uloge na dozvole koje im pripadaju. Koristi se pri resolveru dozvola u
 * organization_memberships.permissions (JSONB polje).
 */
final class RolePermissionMap
{
    /** @return list<Permission> */
    public static function for(Role $role): array
    {
        return match ($role) {
            Role::PlatformAdmin => [
                Permission::StudentRead, Permission::StudentWrite,
                Permission::LessonManage, Permission::ExamManage,
                Permission::BillingRead, Permission::BillingManage,
                Permission::AuditRead, Permission::VehicleManage,
                Permission::InstructorManage, Permission::CategoryManage,
            ],
            Role::SchoolAdmin => [
                Permission::StudentRead, Permission::StudentWrite,
                Permission::LessonManage, Permission::ExamManage,
                Permission::BillingRead, Permission::BillingManage,
                Permission::VehicleManage, Permission::InstructorManage,
                Permission::CategoryManage,
            ],
            Role::Instructor => [
                Permission::StudentRead, Permission::LessonManage, Permission::ExamManage,
            ],
            Role::Receptionist => [
                Permission::StudentRead, Permission::StudentWrite, Permission::LessonManage,
                Permission::BillingRead,
            ],
            Role::Student => [
                Permission::StudentRead,
            ],
        };
    }
}
