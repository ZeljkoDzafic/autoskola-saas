<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\LessonRequest;
use App\Models\User;
use App\Support\Authorization\EvaluatesAccess;
use App\Support\Authorization\Permission;
use App\Support\Authorization\Purpose;

final class LessonRequestPolicy
{
    use EvaluatesAccess;

    public function viewAny(User $user): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling);
    }

    public function update(User $user, LessonRequest $request): bool
    {
        return $this->decide($user, Permission::LessonManage, Purpose::Scheduling, $request);
    }
}
