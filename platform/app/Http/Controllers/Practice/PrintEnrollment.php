<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Models\Enrollment;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PrintEnrollment
{
    public function __invoke(string $enrollment)
    {
        $organizationId = app(TenantContext::class)->id();
        $record = Enrollment::query()->where('organization_id', $organizationId)->with('student')->findOrFail($enrollment);
        Gate::authorize('view', $record);
        $organization = Organization::query()->findOrFail($organizationId);

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organizationId,
            'action' => 'enrollments.printed', 'resource_type' => 'enrollment', 'resource_id' => $record->id,
        ]);

        return response()->view('practice.print-enrollment', compact('organization', 'record'), headers: ['Cache-Control' => 'private, no-store']);
    }
}
