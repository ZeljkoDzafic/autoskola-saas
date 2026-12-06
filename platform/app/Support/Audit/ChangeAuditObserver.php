<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AccessAuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Auditira PISANJE (create/update/delete) nad modelom.
 */
final class ChangeAuditObserver
{
    public function saved(Model $model): void
    {
        $this->write($model, 'updated');
    }

    public function created(Model $model): void
    {
        $this->write($model, 'created');
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted');
    }

    private function write(Model $model, string $action): void
    {
        DB::table('access_audit_logs')->insert([
            'actor_user_id' => null,
            'acting_organization_id' => app(TenantContext::class)->id(),
            'action' => $action.'.'.$model->getTable(),
            'resource_type' => $model->getTable(),
            'resource_id' => $model->getKey() ?? null,
            'result' => 'ok',
            'context' => ['model_class' => $model::class],
            'created_at' => now()->toDateTimeString(),
        ]);
    }
}
