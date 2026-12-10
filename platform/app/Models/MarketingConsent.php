<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $purpose
 * @property string $source
 * @property string $notice_version
 * @property CarbonImmutable $granted_at
 * @property CarbonImmutable|null $revoked_at
 */
final class MarketingConsent extends Model
{
    use BelongsToTenant, HasUuids;

    public const string PURPOSE_EXAM_MESSAGES = 'exam_messages';

    public const string SOURCE_PORTAL = 'student_portal';

    public const string SOURCE_SCHOOL = 'in_school';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'student_id', 'purpose', 'source', 'notice_version', 'recorded_by_user_id', 'granted_at', 'revoked_at', 'revoked_by_user_id'];

    protected function casts(): array
    {
        return ['granted_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }

    /** @param Builder<MarketingConsent> $query
     * @return Builder<MarketingConsent>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
