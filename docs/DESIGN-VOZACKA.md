# Dizajn: Vozačka

> **Odluka vlasnika (2026-12-10):** tamni dizajn "put, znakovi, brzinomjer" opisan ispod je povučen. Vraćen je prvi
> dizajn (svijetli, topli amber, sistemski font, volan u znaku, fotografija auta na početnoj; commitovi 675ae9d, d314218,
> c4a554c), sa nazivom Vozačka. Zadržane su funkcije iz redizajna (dispečerska tabla, oznake statusa `x-sign`), ali u
> stilu prvog dizajna. Ostatak dokumenta je istorija.

## Istorija: povučeni pravac (put, znakovi, brzinomjer)

Pravac: energično i jasno, "položi iz prve". Ovo je preporuka za pregled vlasnika, ne konačna odluka.

## Tokeni (`platform/public/css/brand.css`)
- Asfalt `#1a1c20` / `#2b2e34`, signalna žuta `#ffc400`, bijela oznaka kolovoza, papir `#f4f4f1`; tamni mod: papir `#111215`, površina `#1a1c20`.
- Znakovi: plava `#1d5fbf`, crvena `#c4281c`, zelena `#1b7a3a`.
- Tipografija: **Barlow Condensed** 700/800 (naslovi, brojevi, putokazi) + **Public Sans** (tijelo), self-host u `public/fonts` (latin i latin-ext, OFL licence). Ni jedan nema ćirilicu: makedonski koristi sistemski sans kao fallback.
- Oblik: oštriji uglovi (6/10/14 px), obrub umjesto sjene, isprekidana linija puta (`.road-line`) kao razdjelnik.

## Komponente (Blade)
- `x-sign`: status kao znak. Krug = zakazano/potvrđeno/završeno, trougao = čeka/pažnja, osmougao = otkazano/nije položeno. Uvijek uz tekst (znak + tekst, ne samo boja).
- `x-gauge`: brzinomjer za minute obuke.
- `x-road-progress`: traka puta do cilja (upis, teorija, vožnja, ispit).
- `.signpost`: putokaz sa smjerom za navigaciju.
- Dispečerska tabla (`.dispatch*`) u Practice "Pregled dana" i vremenska traka (`.timeline*`) u `/instruktor`.
- Filament značke (`.fi-badge`) dobijaju oblik znaka prema boji; `App\Filament\Shared\Support\StatusTone` mapira statuse na boje.

## Pristupačnost
- Kontrasti (AA, izračunati): ink/paper 16.3, ink-2/paper 7.8, amber-text/paper 5.2, asfalt/žuta 10.7, bijelo/plava 6.1, bijelo/crvena 5.7, bijelo/zelena 5.4; tamni mod ink-2/paper 8.1, žuta/paper 11.7.
- Fokus: 3 px obrub (plav u svijetlom, žut u tamnom), skip-link na svim stranicama, `prefers-reduced-motion` poštovan.
- Performanse: bez JS biblioteka za dizajn, ~100 kB fontova (woff2, preload samo dva), `font-display: swap`.

## Ostaje
- Ćirilični display font za makedonski.
- Dispečerska tabla za sedmični raspored po vozilima (sada samo dnevna po instruktorima).
- Vlasnik treba pregledati ikonu i boje prije produkcije; Lighthouse/axe nisu pokrenuti.

## Novi ekrani u grani `close-code-tasks` (u prvom, svijetlom stilu)
Sedmična tabla po vozilima (`.dispatch-week`, `.dispatch-chip`: ista lijeva boja statusa kao `.dispatch-block`), roditeljski pregled, "Računi i plaćanje", "Privatnost", "Plan i potrošnja", "API pristup" i "Retention" koriste postojeće klase (`feature-card`, `portal-grid`, `button`, `x-sign`, `x-gauge`, `x-road-progress`, `practice-register-table`) i sistemski font. Makedonski koristi sistemski font; ćirilični display font nije dodan. Vizuelno nisu provjereni u pregledniku.
