<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ocjena auto-škole od polaznika (javni imenik). Objavljene ocjene su javne (RLS politika school_reviews_public_read);
 * upis i izmjena idu samo u tenant kontekstu škole.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $student_id
 * @property string $user_id
 * @property int $rating
 * @property string|null $body
 * @property string $status
 */
class SchoolReview extends Model
{
    use HasUuids;

    protected $table = 'school_reviews';

    protected $fillable = ['rating', 'body', 'status'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
