<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

final class Operations
{
    public static function allowed(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_platform_admin === true;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function run(Closure $work): mixed
    {
        abort_unless(self::allowed(), 403);

        return DB::transaction(function () use ($work) {
            DB::selectOne("select set_config('autoskola.platform_operations', 'enabled', true)");

            return $work();
        });
    }

    public function audit(string $event, string $resource, ?string $id = null, ?string $organization = null): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => auth()->id(), 'acting_organization_id' => $organization,
            'action' => $event, 'resource_type' => $resource, 'resource_id' => $id,
        ]);
    }
}
