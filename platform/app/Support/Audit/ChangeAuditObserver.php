<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Auditira PISANJE (create/update/delete) nad modelom.
 */
final class ChangeAuditObserver
{
    public function updated(Model $model): void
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
            'actor_user_id' => auth()->id(),
            'acting_organization_id' => $model->getAttributes()['organization_id'] ?? app(TenantContext::class)->id(),
            'action' => $action.'.'.$model->getTable(),
            'resource_type' => $model->getTable(),
            'resource_id' => $model->getKey() ?? null,
            'result' => 'ok',
            'context' => json_encode(['model_class' => $model::class, 'fields' => array_keys($model->getChanges())], JSON_THROW_ON_ERROR),
            'created_at' => now()->toDateTimeString(),
        ]);
    }
}
