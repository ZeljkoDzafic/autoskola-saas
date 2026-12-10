<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Podaci za polja matične knjige (čl. 29 st. 1 Pravilnika, Sl. glasnik BiH 46/12 i izmjene) po upisu.
 * Interna evidencija; nije službena matična knjiga.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $enrollment_id
 * @property int $register_number
 */
final class EnrollmentRegisterEntry extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'organization_id', 'enrollment_id', 'father_name', 'birth_place', 'residence_address',
        'medical_certificate_number', 'medical_certificate_issuer',
        'theory_certificate_date', 'theory_certificate_number',
        'first_aid_certificate_date', 'first_aid_certificate_number',
        'driving_certificate_date', 'driving_certificate_number', 'remark',
    ];

    protected function casts(): array
    {
        return [
            'register_number' => 'integer', 'theory_certificate_date' => 'date',
            'first_aid_certificate_date' => 'date', 'driving_certificate_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Redni broj (polje a) dodjeljuje se uzastopno po skoli; serijalizovano advisory lock-om.
        self::creating(function (self $entry): void {
            if ($entry->register_number !== null) {
                return;
            }
            DB::selectOne('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['register-number:'.$entry->organization_id]);
            $entry->register_number = (int) DB::table('enrollment_register_entries')->where('organization_id', $entry->organization_id)->max('register_number') + 1;
        });
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
