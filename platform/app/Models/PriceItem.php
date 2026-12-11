<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Stavka cjenovnika autoskole (usluga ili paket obuke).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string|null $category
 * @property string $amount
 * @property string $currency
 * @property bool $active
 * @property bool $show_public
 */
class PriceItem extends Model
{
    use BelongsToTenant, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['organization_id', 'code', 'name', 'category', 'amount', 'currency', 'active', 'show_public'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'active' => 'boolean', 'show_public' => 'boolean'];
    }
}
