# Javni sajt: Vozačka: šta ima, šta je dodano

Pregled javnog sajta proizvoda po checklisti (stanje na grani `feat/how-it-works`, 2026-12-14). "Ima" = već postojalo na `main`; "dodano" = uvedeno u ovoj grani; "link" = pripada drugom agentu, ovdje samo povezano; "nema" = ne postoji. Prevodi koje je izveo agent (sve osim izvornog `sr`) su mašinski i označeni za lekturu.

| Stavka | Stanje | Napomena |
|---|---|---|
| Početna sa jasnom vrijednošću | ima | Landing (hero, platforma, imenik). |
| /kako-radi (koraci, screenshotovi, video, FAQ, CTA) | dodano | `/kako-radi`: 5 koraka za kandidate i 2 za škole (7 telefonskih screenshotova 360 px), Wistia video, FAQ (5), CTA, `HowTo` + `FAQPage` JSON-LD. |
| /cijene | link | nema stranice. nema na main (uvodi ga drugi agent: grana `feat/pricing-page`, `route('pricing')`, `/cijene`). Link je uvjetan (`Route::has('pricing')`) ili vodi na postojeću sekciju sa cijenama, pa nema konflikta pri merge-u. |
| Mogućnosti / funkcije | ima | Sekcija `#platforma` na početnoj, imenik, demo test, API docs. |
| FAQ | dodano | FAQ nije postojao: 5 pitanja na `/kako-radi`. |
| Kontakt | dodano | `/kontakt`: forma samo uz `CONTACT_EMAIL`; honeypot, vremenski pečat, `throttle:contact`, validacija. |
| Podrška / pomoć | dodano | "Brzi odgovori" na `/kontakt` (FAQ, kako radi, zahtjev za izvoz/brisanje podataka). |
| O nama / pravne informacije | nema | Nema pravnih stranica na main; uvodi ih treći agent (`feat/legal-pages`). Footer će dobiti linkove tamo. Forma kontakta linkuje politiku privatnosti samo ako ruta `legal.privacy`/`legal.privatnost` postoji. |
| Stranice 404 / 500 / 503 sa brendom | dodano | Nije postojalo. `errors/{403,404,419,429,500,503}` samostalan layout, 6 jezika, `noindex`. |
| robots.txt | ima | `SeoController::robots`. |
| sitemap.xml sa svim javnim stranicama | ima + dodano | `SeoController::sitemap`; dodane `/kako-radi` i `/kontakt`. |
| canonical | ima | `partials/brand-head.blade.php`. |
| Open Graph / Twitter, slika 1200x630 | ima | `images/og-vozacka.png` 1200x630 + Twitter card u `brand-head`. |
| favicon / manifest | ima | `favicon.svg`, ikone, manifesti (student, instruktor). |
| hreflang | nema (nije primjenjivo) | Jezik u sesiji i kolačiću (`POST /jezik`). |
| Structured data (Organization, SoftwareApplication; Offer samo uz cijenu) | dodano | Početna: Organization, WebSite, SoftwareApplication (bez Offer); profili škola su već imali JSON-LD; `/kako-radi`: HowTo + FAQPage. |
| Skip-link i pristupačnost | ima | `skip-link` i `id="main"` postoje; novi header ima `aria-current`. |
| Brzina (lazy slike, webp) | dodano | Lazy slike, webp; poster jpg 960 px. |

## Provjera

Testovi: `HowItWorksPageTest` i `ContactPageTest` (200 na svim lokalima, CSP samo uz postavljen video, nema zahtjeva prije klika, fallback lokala na video, sitemap, 404, kontakt validacija i rate limit). Pokretanje i detalji su u `docs/HOW-IT-WORKS.md`.

## Poznata ograničenja

- Prevodi (osim `sr`) i prijevod na ćirilicu (gdje postoji) nisu lektorisani.
- Vizuelno nije provjereno u pregledaču sa pokrenutom aplikacijom (ekrani su statične slike; stilovi su pisani prema tokenima repoa).
- Cijene i pravne stranice dolaze iz grana `feat/pricing-page` i `feat/legal-pages` (drugi agenti); ovdje su samo uvjetno povezane.
