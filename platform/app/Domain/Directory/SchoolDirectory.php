<?php

declare(strict_types=1);

namespace App\Domain\Directory;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Javni imenik auto-škola sa rangiranjem.
 *
 * Ocjena za rang je Bayesov prosjek: (PRIOR_WEIGHT * PRIOR_MEAN + zbir ocjena) / (PRIOR_WEIGHT + broj ocjena), pa škola sa
 * jednom ocjenom 5 ne preskače školu sa 40 ocjena prosjeka 4,8. Prolaznost praktičnog ispita (zadnjih 365 dana) se
 * prikazuje tek od MIN_EXAMS ispita, da mali uzorak ne izgleda kao 100 %.
 */
final class SchoolDirectory
{
    public const float PRIOR_MEAN = 4.0;

    public const int PRIOR_WEIGHT = 5;

    public const int MIN_EXAMS = 5;

    /** @var list<string> */
    public const array SORTS = ['rating', 'pass_rate', 'name', 'city', 'price', 'distance'];

    /**
     * @return Collection<int, SchoolListing>
     */
    public function search(?string $city = null, ?string $category = null, string $sort = 'rating', ?string $query = null, ?float $maxPrice = null, ?float $nearLat = null, ?float $nearLng = null): Collection
    {
        $needle = $query === null ? '' : mb_strtolower(trim($query));
        // Najniza javno objavljena cijena po skoli (u kategoriji ako je izabrana); skole bez objavljene cijene nemaju `price_from`.
        /** @var array<string, array{amount: float, currency: string}> $prices */
        $prices = [];
        foreach (DB::table('price_items')->where('show_public', true)->where('active', true)
            ->when($category !== null && $category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('amount')->get(['organization_id', 'amount', 'currency']) as $row) {
            $prices[self::str($row, 'organization_id')] ??= ['amount' => (float) self::str($row, 'amount'), 'currency' => self::str($row, 'currency')];
        }

        /** @var array<string, array{count: int, sum: int}> $ratings */
        $ratings = [];
        foreach (DB::table('school_reviews')->where('status', 'published')->groupBy('organization_id')
            ->selectRaw('organization_id, count(*) as rating_count, sum(rating) as rating_sum')->get() as $row) {
            $ratings[self::str($row, 'organization_id')] = ['count' => self::int($row, 'rating_count'), 'sum' => self::int($row, 'rating_sum')];
        }

        /** @var array<string, array{categories: list<string>, passed: int, failed: int}> $stats */
        $stats = [];
        foreach (DB::select('SELECT organization_id, categories, exams_passed, exams_failed FROM public_school_stats()') as $row) {
            if (! is_object($row)) {
                continue;
            }
            $stats[self::str($row, 'organization_id')] = [
                'categories' => self::categories($row->categories ?? null),
                'passed' => self::int($row, 'exams_passed'), 'failed' => self::int($row, 'exams_failed'),
            ];
        }

        $schools = DB::table('organizations')->where('status', 'active')
            ->when($city !== null && $city !== '', fn ($q) => $q->whereRaw('lower(city) = lower(?)', [$city]))
            ->when($needle !== '', fn ($q) => $q->whereRaw('lower(public_name) like ?', ['%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $needle).'%']))
            ->select('id', 'legal_name', 'public_name', 'country_code', 'city', 'created_at', 'description', 'contact_phone', 'contact_email', 'opening_hours', 'verified_at', 'latitude', 'longitude')
            ->get()
            ->map(function (object $row) use ($ratings, $stats, $prices, $nearLat, $nearLng): SchoolListing {
                $id = self::str($row, 'id');
                ['count' => $count, 'sum' => $sum] = $ratings[$id] ?? ['count' => 0, 'sum' => 0];
                ['categories' => $categories, 'passed' => $passed, 'failed' => $failed] = $stats[$id] ?? ['categories' => [], 'passed' => 0, 'failed' => 0];
                $exams = $passed + $failed;
                $lat = isset($row->latitude) && is_numeric($row->latitude) ? (float) $row->latitude : null;
                $lng = isset($row->longitude) && is_numeric($row->longitude) ? (float) $row->longitude : null;
                $distance = $lat !== null && $lng !== null && $nearLat !== null && $nearLng !== null ? self::distanceKm($nearLat, $nearLng, $lat, $lng) : null;
                $city = isset($row->city) && is_string($row->city) && $row->city !== '' ? $row->city : null;

                return new SchoolListing(
                    id: $id,
                    public_name: self::str($row, 'public_name'),
                    legal_name: self::str($row, 'legal_name'),
                    country_code: self::str($row, 'country_code'),
                    city: $city,
                    created_at: self::str($row, 'created_at'),
                    rating_count: $count,
                    rating_avg: $count > 0 ? round($sum / $count, 1) : null,
                    score: $count > 0 ? round((self::PRIOR_WEIGHT * self::PRIOR_MEAN + $sum) / (self::PRIOR_WEIGHT + $count), 3) : null,
                    exams_total: $exams,
                    pass_rate: $exams >= self::MIN_EXAMS ? round($passed / $exams * 100, 1) : null,
                    categories: $categories,
                    description: self::nullable($row, 'description'),
                    contact_phone: self::nullable($row, 'contact_phone'),
                    contact_email: self::nullable($row, 'contact_email'),
                    opening_hours: self::nullable($row, 'opening_hours'),
                    verified: self::nullable($row, 'verified_at') !== null,
                    price_from: $prices[$id]['amount'] ?? null,
                    price_currency: $prices[$id]['currency'] ?? null,
                    latitude: $lat, longitude: $lng, distance_km: $distance,
                );
            })
            ->when($category !== null && $category !== '', fn (Collection $c) => $c->filter(fn (SchoolListing $s): bool => in_array($category, $s->categories, true)))
            ->when($maxPrice !== null, fn (Collection $c) => $c->filter(fn (SchoolListing $s): bool => $s->price_from !== null && $s->price_from <= $maxPrice));

        $byName = fn (SchoolListing $a, SchoolListing $b): int => strnatcasecmp($a->public_name, $b->public_name);
        $sorted = match (in_array($sort, self::SORTS, true) ? $sort : 'rating') {
            'pass_rate' => $schools->sort(fn (SchoolListing $a, SchoolListing $b): int => self::desc($a->pass_rate, $b->pass_rate) ?: self::desc($a->score, $b->score) ?: $byName($a, $b)),
            'price' => $schools->sort(fn (SchoolListing $a, SchoolListing $b): int => self::asc($a->price_from, $b->price_from) ?: self::desc($a->score, $b->score) ?: $byName($a, $b)),
            'distance' => $schools->sort(fn (SchoolListing $a, SchoolListing $b): int => self::asc($a->distance_km, $b->distance_km) ?: self::desc($a->score, $b->score) ?: $byName($a, $b)),
            'name' => $schools->sort($byName),
            'city' => $schools->sort(fn (SchoolListing $a, SchoolListing $b): int => strcasecmp($a->city ?? "\u{FFFF}", $b->city ?? "\u{FFFF}") ?: $byName($a, $b)),
            default => $schools->sort(fn (SchoolListing $a, SchoolListing $b): int => self::desc($a->score, $b->score) ?: self::desc($a->pass_rate, $b->pass_rate) ?: $byName($a, $b)),
        };

        return $sorted->values();
    }

    /** @return list<string> */
    public function cities(): array
    {
        return array_values(DB::table('organizations')->where('status', 'active')->whereNotNull('city')->where('city', '!=', '')
            ->distinct()->orderBy('city')->pluck('city')->filter(fn (mixed $c): bool => is_string($c))->all());
    }

    /**
     * @return Collection<int, \stdClass>
     */
    public function reviews(string $organizationId, int $limit = 20): Collection
    {
        return DB::table('school_reviews')->where('organization_id', $organizationId)->where('status', 'published')
            ->orderByDesc('created_at')->limit($limit)->get(['rating', 'body', 'created_at']);
    }

    /**
     * Cijene koje je skola izricito objavila (stavka aktivna i oznacena `show_public`).
     *
     * @return Collection<int, \stdClass>
     */
    public function prices(string $organizationId): Collection
    {
        return DB::table('price_items')->where('organization_id', $organizationId)->where('show_public', true)->where('active', true)
            ->orderBy('category')->orderBy('name')->get(['name', 'category', 'amount', 'currency']);
    }

    /** Udaljenost zracnom linijom u km (haversine), zaokruzena na 0,1; racuna se bez vanjskog provajdera. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round(6371.0 * 2 * asin(min(1.0, sqrt($a))), 1);
    }

    /** Rastuce, sa praznim vrijednostima (bez objavljene cijene) na kraju. */
    private static function asc(?float $a, ?float $b): int
    {
        return match (true) {
            $a === null && $b === null => 0,
            $a === null => 1,
            $b === null => -1,
            default => $a <=> $b,
        };
    }

    /** Silazno, sa praznim vrijednostima (bez ocjena / premalo ispita) na kraju. */
    private static function desc(?float $a, ?float $b): int
    {
        return match (true) {
            $a === null && $b === null => 0,
            $a === null => 1,
            $b === null => -1,
            default => $b <=> $a,
        };
    }

    private static function str(object $row, string $key): string
    {
        $value = $row->{$key} ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    private static function nullable(object $row, string $key): ?string
    {
        $value = self::str($row, $key);

        return $value === '' ? null : $value;
    }

    private static function int(object $row, string $key): int
    {
        $value = $row->{$key} ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    /** @return list<string> */
    private static function categories(mixed $raw): array
    {
        if (! is_string($raw) || $raw === '{}' || $raw === '') {
            return [];
        }

        return array_values(array_filter(array_map(fn (string $v): string => trim($v, '"'), explode(',', trim($raw, '{}')))));
    }
}
