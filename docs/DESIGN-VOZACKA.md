# Dizajn: Vozačka (put, znakovi, brzinomjer)

Pravac: energično i jasno, "položi iz prve". Ovo je preporuka za pregled vlasnika, ne konačna odluka.

## Tokeni (`platform/public/css/brand.css`)
- Asfalt `#1a1c20` / `#2b2e34`, signalna žuta `#ffc400`, bijela oznaka kolovoza, papir `#f4f4f1`; tamni mod: papir `#111215`, površina `#1a1c20`.
- Znakovi: plava `#1d5fbf`, crvena `#c4281c`, zelena `#1b7a3a`.
- Tipografija: **Barlow Condensed** 700/800 (naslovi, brojevi, putokazi) + **Public Sans** (tijelo), self-host u `public/fonts` (latin i latin-ext, OFL licence). Ni jedan nema ćirilicu: za makedonske naslove ćirilične glifove daje Fira Sans Extra Condensed (`fira-sans-extra-condensed-cyrillic-700/800`, OFL), a tijelo teksta sistemski sans.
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
- Ćirilica: naslovi za makedonski koriste Fira Sans Extra Condensed (OFL, self-host, unicode-range na porodici "Barlow Condensed"); tijelo teksta je i dalje sistemski sans (Public Sans nema ćirilicu). Vizuelni pregled makedonskog nije rađen.
- Sedmična tabla po vozilima postoji (`/practice/sedmica-vozila`, klase `.dispatch-week`, `.dispatch-chip`); nije vizuelno provjerena u pregledniku.
- Vlasnik treba pregledati ikonu i boje prije produkcije; Lighthouse/axe nisu pokrenuti.
