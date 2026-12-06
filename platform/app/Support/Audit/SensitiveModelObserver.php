<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Models\AccessAuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Auditira CITANJE osjetljivih modela (agregirano po upitu, ne po redu).
 */
final class SensitiveModelObserver
{
    public function retrieved(Model $model): void
    {
        // Sensitive reads are aggregated by ReadAuditAggregator; per-row read audit is
        // intentionally not written here to avoid log explosion.
    }
}
