<?php

namespace App\Http\Controllers\Public;

use App\Domain\Directory\ProfileDirectory;
use App\Domain\Directory\SchoolDirectory;
use App\Domain\Directory\SchoolGallery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Javni imenik auto-škola — bez auth/tenant middleware-a. Samo aktivne škole, rangirane po ocjenama polaznika
 * (Bayesov prosjek) i prolaznosti praktičnog ispita; filteri: grad i kategorija.
 */
final class SchoolController extends Controller
{
    public function __invoke(Request $request, SchoolDirectory $directory, ProfileDirectory $profiles)
    {
        $request->validate([
            'city' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:10'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', SchoolDirectory::SORTS)],
            'q' => ['nullable', 'string', 'max:80'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'near_lat' => ['nullable', 'numeric', 'between:-90,90'], 'near_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $filters = [
            'city' => $request->string('city')->trim()->toString(), 'category' => $request->string('category')->trim()->toString(),
            'q' => $request->string('q')->trim()->toString(), 'max_price' => $request->filled('max_price') ? $request->string('max_price')->trim()->toString() : '',
        ];
        [$nearLat, $nearLng] = $this->near($request);
        $sort = $request->string('sort', 'rating')->toString() ?: 'rating';
        // Sortiranje po udaljenosti ima smisla samo uz koordinate posjetioca (iz preglednika, ne cuvaju se).
        $sort = $sort === 'distance' && $nearLat === null ? 'rating' : $sort;
        $schools = $directory->search($filters['city'], $filters['category'], $sort, $filters['q'], $filters['max_price'] === '' ? null : (float) $filters['max_price'], $nearLat, $nearLng);

        // Preglednik dobija stranicu imenika; API klijenti (Accept: application/json) dobijaju JSON.
        if ($request->route()?->getName() === 'schools.directory' && $request->prefers(['text/html', 'application/json']) === 'text/html') {
            $categories = $directory->search()->flatMap(fn (object $s): array => $s->categories)->unique()->sort()->values()->all();

            return response()->view('public.schools', [
                'schools' => $schools, 'cities' => $this->cities($directory, $profiles), 'categories' => $categories,
                'filters' => $filters + ['sort' => $sort], 'unclaimed' => $this->unclaimed($profiles, $filters), 'near' => $nearLat === null ? null : [$nearLat, $nearLng],
            ]);
        }

        return response()->json([
            'data' => $schools,
            'meta' => ['count' => $schools->count(), 'sort' => $sort],
        ]);
    }

    /** Stranica imenika po gradu (/autoskole/{grad}): kanonski URL za SEO; nepoznat grad je 404. */
    public function city(Request $request, SchoolDirectory $directory, ProfileDirectory $profiles, string $city): Response
    {
        $request->validate([
            'category' => ['nullable', 'string', 'max:10'], 'q' => ['nullable', 'string', 'max:80'], 'max_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', SchoolDirectory::SORTS)],
            'near_lat' => ['nullable', 'numeric', 'between:-90,90'], 'near_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        $cities = $this->cities($directory, $profiles);
        $name = null;
        foreach ($cities as $candidate) {
            if (Str::slug($candidate) === $city) {
                $name = $candidate;
                break;
            }
        }
        $known = false;
        if ($name === null) {
            // Poznat grad bez skola: stranica sa praznim stanjem (noindex), ne 404; nepoznat grad je i dalje 404.
            foreach ((array) config('directory.known_cities', []) as $candidate) {
                if (is_string($candidate) && Str::slug($candidate) === $city) {
                    $name = $candidate;
                    $known = true;
                    break;
                }
            }
        }
        abort_if($name === null, 404);
        $filters = [
            'city' => $name, 'category' => $request->string('category')->trim()->toString(), 'q' => $request->string('q')->trim()->toString(),
            'max_price' => $request->filled('max_price') ? $request->string('max_price')->trim()->toString() : '',
        ];
        $sort = in_array($request->string('sort')->toString(), SchoolDirectory::SORTS, true) ? $request->string('sort')->toString() : 'rating';
        $categories = $directory->search()->flatMap(fn (object $s): array => $s->categories)->unique()->sort()->values()->all();
        [$nearLat, $nearLng] = $this->near($request);
        $sort = $sort === 'distance' && $nearLat === null ? 'rating' : $sort;
        $schools = $directory->search($name, $filters['category'], $sort, $filters['q'], $filters['max_price'] === '' ? null : (float) $filters['max_price'], $nearLat, $nearLng);

        $response = response()->view('public.schools', [
            'schools' => $schools, 'cities' => $cities, 'categories' => $categories,
            'filters' => $filters + ['sort' => $sort], 'unclaimed' => $this->unclaimed($profiles, $filters), 'seoCity' => $name, 'near' => $nearLat === null ? null : [$nearLat, $nearLng],
        ]);

        return $known ? $response->header('X-Robots-Tag', 'noindex') : $response;
    }

    /** @return array{0: float|null, 1: float|null} koordinate posjetioca (obje ili nijedna); samo za racunanje udaljenosti, ne cuvaju se */
    private function near(Request $request): array
    {
        if (! $request->filled('near_lat') || ! $request->filled('near_lng')) {
            return [null, null];
        }

        return [round((float) $request->query('near_lat'), 3), round((float) $request->query('near_lng'), 3)];
    }

    /**
     * Gradovi iz imenika preuzetih skola i neprezetih profila, bez duplikata.
     *
     * @return list<string>
     */
    private function cities(SchoolDirectory $directory, ProfileDirectory $profiles): array
    {
        $unique = [];
        foreach ([...$directory->cities(), ...$profiles->cities()] as $city) {
            $unique[mb_strtolower($city)] ??= $city;
        }
        $cities = array_values($unique);
        natcasesort($cities);

        return array_values($cities);
    }

    /**
     * Neprezeti profili nemaju cijene ni ocjene, pa se ne prikazuju kad je trazen filter po cijeni.
     *
     * @param  array<string, string>  $filters
     * @return Collection<int, \stdClass>
     */
    private function unclaimed(ProfileDirectory $profiles, array $filters): Collection
    {
        return $filters['max_price'] !== '' ? new Collection : $profiles->unclaimed($filters['city'], $filters['category'], $filters['q']);
    }

    public function show(SchoolDirectory $directory, SchoolGallery $gallery, string $organization): Response
    {
        $school = $directory->search()->firstWhere('id', $organization);
        abort_if($school === null, 404);

        return response()->view('public.school', [
            'school' => $school, 'reviews' => $directory->reviews($organization),
            'gallery' => $gallery->forSchool($organization), 'prices' => $directory->prices($organization),
        ]);
    }

    /** Javna slika iz galerije aktivne skole; sadrzaj je ponovo kodiran JPEG, pa je sigurno servirati ga inline. */
    public function image(SchoolGallery $gallery, string $organization, string $image): HttpResponse
    {
        $contents = $gallery->publicContents($organization, $image);
        abort_if($contents === null, 404);

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline',
            'Cache-Control' => 'public, max-age=3600', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
