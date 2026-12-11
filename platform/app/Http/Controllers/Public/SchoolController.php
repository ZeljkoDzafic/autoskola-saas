<?php

namespace App\Http\Controllers\Public;

use App\Domain\Directory\SchoolDirectory;
use App\Domain\Directory\SchoolGallery;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;

/**
 * Javni imenik auto-škola — bez auth/tenant middleware-a. Samo aktivne škole, rangirane po ocjenama polaznika
 * (Bayesov prosjek) i prolaznosti praktičnog ispita; filteri: grad i kategorija.
 */
final class SchoolController extends Controller
{
    public function __invoke(Request $request, SchoolDirectory $directory)
    {
        $request->validate([
            'city' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:10'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', SchoolDirectory::SORTS)],
        ]);
        $filters = ['city' => $request->string('city')->trim()->toString(), 'category' => $request->string('category')->trim()->toString()];
        $sort = $request->string('sort', 'rating')->toString() ?: 'rating';
        $schools = $directory->search($filters['city'], $filters['category'], $sort);

        // Preglednik dobija stranicu imenika; API klijenti (Accept: application/json) dobijaju JSON.
        if ($request->route()?->getName() === 'schools.directory' && $request->prefers(['text/html', 'application/json']) === 'text/html') {
            $categories = $directory->search()->flatMap(fn (object $s): array => $s->categories)->unique()->sort()->values()->all();

            return response()->view('public.schools', [
                'schools' => $schools, 'cities' => $directory->cities(), 'categories' => $categories,
                'filters' => $filters + ['sort' => $sort],
            ]);
        }

        return response()->json([
            'data' => $schools,
            'meta' => ['count' => $schools->count(), 'sort' => $sort],
        ]);
    }

    /** Stranica imenika po gradu (/autoskole/{grad}): kanonski URL za SEO; nepoznat grad je 404. */
    public function city(Request $request, SchoolDirectory $directory, string $city): Response
    {
        $name = collect($directory->cities())->first(fn (string $c): bool => Str::slug($c) === $city);
        abort_if($name === null, 404);
        $category = $request->string('category')->trim()->toString();
        $sort = in_array($request->string('sort')->toString(), SchoolDirectory::SORTS, true) ? $request->string('sort')->toString() : 'rating';
        $categories = $directory->search()->flatMap(fn (object $s): array => $s->categories)->unique()->sort()->values()->all();

        return response()->view('public.schools', [
            'schools' => $directory->search($name, $category, $sort), 'cities' => $directory->cities(), 'categories' => $categories,
            'filters' => ['city' => $name, 'category' => $category, 'sort' => $sort],
        ]);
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
