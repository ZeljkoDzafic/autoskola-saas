<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jedna serija uvoza pitanja (za grupno skidanje pitanja iz objave).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $question_bank_id
 * @property string $label
 * @property int $rows_imported
 * @property string|null $created_by
 */
final class QuestionImportBatch extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'question_bank_id', 'label', 'rows_imported', 'created_by'];

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'import_batch_id');
    }
}
