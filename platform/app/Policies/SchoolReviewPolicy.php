<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SchoolReview;
use App\Models\User;

/** Moderacija javnih ocjena je posao platforme, ne škole (škola ne smije sakriti lošu ocjenu). */
final class SchoolReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin === true;
    }

    public function view(User $user, SchoolReview $review): bool
    {
        return $user->is_platform_admin === true;
    }

    public function update(User $user, SchoolReview $review): bool
    {
        return $user->is_platform_admin === true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, SchoolReview $review): bool
    {
        return false;
    }
}
