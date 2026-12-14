# Stranica "Kako radi" (/kako-radi)

Javna stranica proizvoda Vozačka: koraci sa screenshotovima (kandidati i auto-škole), video (Wistia, učitava se na klik), poziv na akciju i FAQ. Referentna implementacija je `veterinar-saas` (PR #32 i grana `feat/wistia-video`); isti obrazac se prenosi u ostale proizvode.

## Šta gdje živi

| Dio | Putanja (u `platform/`) |
|---|---|
| Ruta `how-it-works` (`/kako-radi`) | `routes/web.php` (`/kako-radi`), `app/Http/Controllers/Public/HowItWorksController.php` |
| Pogled | `resources/views/public/how-it-works.blade.php`, `partials/site-header|site-footer.blade.php` |
| Tekstovi (sr, bs, hr, en, sl, mk) | `lang/<locale>/how_it_works.php`; meni `landing.how` |
| Konfiguracija (video, screenshotovi) | `config/how_it_works.php` |
| Video komponenta | `app/View/Components/VideoEmbed.php`, `resources/views/components/video-embed.blade.php`, `public/js/video-embed.js`, `public/css/video-embed.css` |
| CSP | `app/Http/Middleware/VideoEmbedCsp.php` (registrovan u `bootstrap/app.php`); globalni `SecurityHeaders` sam gradi CSP i ZAMJENJUJE postojeći header, zato middleware predaje host kroz atribut zahtjeva `csp_frame_src` |
| Stil stranice | `public/css/how-it-works.css` (tokeni iz `brand.css`, tamni mod radi) |
| Screenshotovi | `public/brand/how-it-works/<ime>-{1280,640}.webp`, izvor i skripta: `scripts/how-it-works-optimize.mjs` |
| Posteri videa | `public/brand/video/<proizvod>-<jezik>-poster.jpg` |
| Testovi | `tests/Feature/Public/HowItWorksPageTest.php` |

Sadržaj opisuje samo ono što aplikacija radi (provjereno u kodu). Kad se funkcija promijeni, ažurirajte korak u svim jezičnim fajlovima (test provjerava da imaju iste ključeve). Koristi se riječ "termin". Prevodi koji nisu izvorni (sr) su mašinski pripremljeni i označeni za lekturu.

## Zamjena ili dodavanje screenshota

1. Snimite ekran iz demo okruženja (izmišljeni podaci, nikad stvarni lični podaci), svijetla tema, širina 1280.
2. Sačuvajte PNG u ``marketing/screenshots/` (snimci 360 px, `ekran-<naziv>-360-svijetlo.png`)`.
3. U `scripts/how-it-works-optimize.mjs` upišite fajl u `SOURCES`, pa iz korijena repoa: `npm i --no-save sharp && node scripts/how-it-works-optimize.mjs`. Nastaju `-1280.webp` i `-640.webp`; ispisane dimenzije upišite u `config/how_it_works.php` (`images`), jer se koriste kao `width`/`height` radi sprečavanja pomjeranja izgleda.
4. Za novi ili izmijenjen korak ažurirajte `steps` (naslov, tekst, `alt`) u svim jezičnim fajlovima.

Slike se učitavaju lijeno (`loading="lazy"`, `srcset` 640/1280).

## Video

Jedan video po proizvodu i jeziku, hostovan na Wistia (javni `hashed_id`, nisu tajne). Fajlovi videa ne idu u repo (izvor: `videos/` van repoa, `videos/README.md`); u repou su samo ID-evi i posteri. Atribucija muzike (CC BY 4.0) je obavezna i prikazana ispod playera. Slike su 360 px mobilni snimci (nema 1280 varijante), pa se prikazuju u okviru telefona.

1. `config/how_it_works.php`, ključ `video`: `provider` (`wistia`), `ids` po jeziku videa (`sr`, `en`, `sl`, `mk`), `locale_map` (lokal sajta u jezik videa) i `fallback` (`en`) za lokal koji nije u mapi. Prazan `ids` ili neispravan ID prikazuje "Video uskoro", bez iframea, skripte i CSP zaglavlja.
2. Poster: `public/brand/video/<proizvod>-<jezik>-poster.jpg` (960x540, kopija postera iz `videos/<proizvod>/`, smanjena sa `sips -Z 960`). Lokalna slika, pa se prije klika ne šalje nijedan zahtjev ka Wistia.
3. Atribucija muzike (CC BY 4.0) je ispod playera (`how_it_works.video_music`, naslov numere u `video.music`). Tačan tekst i uslovi: `videos/MUSIC-LICENSES.md`.
4. Opcionalno `HOW_IT_WORKS_TRANSCRIPT` (https URL ili putanja). Titlovi su ugrađeni u sliku videa; Wistia titlovi postoje samo ako su uploadovani.
5. `php artisan config:clear` (ili ponovni deploy ako je konfiguracija keširana).

Ponašanje i CSP: do klika nema iframea ni zahtjeva ka Wistia (poster je lokalan). Klik pravi iframe `https://fast.wistia.net/embed/iframe/<id>?autoPlay=true`. Stranica sa videom dobija `frame-src https://fast.wistia.net` i ništa više (u ovom repou globalni `SecurityHeaders` sam gradi CSP i zamjenjuje postojeći header: `VideoEmbedCsp` zato postavlja atribut zahtjeva `csp_frame_src`, a `SecurityHeaders` ga upisuje kao `frame-src`; rezultat je `frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'; frame-src https://fast.wistia.net`). Provjereno u headless Chromeu 2026-12-14 (net-log i puppeteer klik protiv strogog `default-src 'self'` + `frame-src https://fast.wistia.net`: nula zahtjeva ka Wistia prije klika, iframe se učitava, nema CSP grešaka): učitavanje embed URL-a traži `fast.wistia.net`, `fast.wistia.com`, `embed-cloudfront.wistia.com`, `distillery.wistia.com` i `pipedream.wistia.com`, ali sve iz dokumenta unutar iframea, na koji se CSP stranice-roditelja ne primjenjuje; zato script-src/connect-src/media-src/img-src za Wistia na našoj stranici nisu potrebni. (Ako se ikad pređe na `wistia-player` web komponentu sa skriptama direktno na našoj stranici, tada treba dodati te direktive.) YouTube je i dalje podržan u komponenti (`provider="youtube"`). Postojeća CSP politika se samo proširi, nikad ne zamijeni.

Komponenta: `<x-video-embed provider="wistia" :id="$id" :title="$title" :poster="$url" :credit="$text" :lang="app()->getLocale()" />`. Wistia ID ima 10 malih slova/cifara.

## SEO

Naslov, opis, canonical, Open Graph i Twitter meta; `HowTo` JSON-LD za svaku publiku (koraci sa slikama); ruta je u sitemapu i linkovana iz navigacije i podnožja. Layout `partials/brand-head.blade.php` već ima canonical i OG/Twitter (`images/og-vozacka.png`, 1200x630); dodan je JSON-LD na početnoj.

## Poziv na akciju

CTA vodi na prijavu kandidata, imenik auto-škola, demo test i prijavu osoblja; cijene: `route('pricing')` kad grana `feat/pricing-page` bude spojena (dugme se pojavljuje tek tada).
