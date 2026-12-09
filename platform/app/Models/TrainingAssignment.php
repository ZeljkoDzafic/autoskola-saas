<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class TrainingAssignment extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $fillable = ['organization_id', 'theory_class_id', 'title', 'instructions', 'material_url', 'due_at', 'published'];

    protected function casts(): array
    {
        return ['due_at' => 'immutable_datetime', 'published' => 'boolean'];
    }

    public function theoryClass(): BelongsTo
    {
        return $this->belongsTo(TheoryClass::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TrainingSubmission::class, 'assignment_id');
    }
}
