<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LearningCourse;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;
use App\Support\Tenancy\TenantContext;

/**
 * Sadrzaj ucenja skole vodi osoblje sa pravom upravljanja ispitima (kao banka pitanja). Globalni paket platforme (organization_id NULL)
 * skola moze samo citati i kopirati; mijenja ga platforma kroz svoj panel.
 */
final class LearningCoursePolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::ExamManage, Purpose::Scheduling);
    }

    public function view(User $user, LearningCourse $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, LearningCourse $record): bool
    {
        return $record->organization_id !== null && $record->organization_id === app(TenantContext::class)->id() && $this->viewAny($user);
    }

    public function delete(User $user, LearningCourse $record): bool
    {
        return $this->update($user, $record);
    }
}
