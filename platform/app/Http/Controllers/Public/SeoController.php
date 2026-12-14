<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Directory\ProfileDirectory;
use App\Domain\Directory\SchoolDirectory;
use App\Http\Controllers\Controller;
use App\Support\Legal\LegalPages;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** robots.txt i sitemap.xml za javni dio (kanonski domen iz APP_URL). */
final class SeoController extends Controller
{
    public function robots(): Response
    {
        $base = rtrim(config()->string('app.url'), '/');
        $body = "User-agent: *\nAllow: /\nDisallow: /practice\nDisallow: /platform\nDisallow: /student\nDisallow: /instruktor\nDisallow: /kalendar\nDisallow: /api\nDisallow: /demo-test/zavrseno\nDisallow: /demo-test/rezultat\nDisallow: /profil/*/\n\nSitemap: {$base}/sitemap.xml\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $base = rtrim(config()->string('app.url'), '/');
        $urls = [$base.'/', $base.'/kako-radi', $base.'/kontakt', $base.'/skole', $base.'/cijene', $base.'/student/prijava', $base.'/demo-test'];
        // Pravne stranice su u sitemap-u tek kad su pravno pregledane (inače su noindex).
        if ((bool) config('legal.reviewed')) {
            foreach (LegalPages::keys() as $legalKey) {
                $urls[] = LegalPages::url($legalKey);
            }
        }
        // Imenik: stranica po gradu i profil svake aktivne skole.
        $cities = collect([...app(SchoolDirectory::class)->cities(), ...app(ProfileDirectory::class)->cities()])->map(fn (string $c): string => Str::slug($c))->unique();
        foreach ($cities as $slug) {
            $urls[] = $base.'/autoskole/'.$slug;
        }
        foreach (app(SchoolDirectory::class)->search() as $school) {
            $urls[] = $base.'/skole/'.$school->id;
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.e($url).'</loc></url>';
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
