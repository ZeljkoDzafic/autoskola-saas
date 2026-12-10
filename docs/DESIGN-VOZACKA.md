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

## Hibrid: najbolje od oba dizajna (odluka vlasnika, grana `close-code-tasks`)
Osnova je svijetli amber dizajn iz prve verzije (main). Iz redizajna su vraćeni elementi u svijetlom jeziku; tokeni su u `public/css/brand.css` (svijetla i tamna paleta), fontovi u `public/css/fonts.css`.

| Element | Odakle |
|---|---|
| Svijetle površine, amber akcent, zaobljene kartice i dugmad, SEO/OG, javni imenik sa ocjenama, foto auta u hero-u, volan wordmark (`x-brand-logo`) | prvi dizajn (main) |
| Statusi kao znak + tekst (`x-sign`) | main (restilizovano), oblik krug/trougao/osmougao zadržan |
| Brzinomjer minuta (`x-gauge`), traka puta (`x-road-progress`), zastavica cilja u portalu | redizajn |
| Putokaz-navigacija (`.signpost`, ključne radnje u amber `signpost-go`) u portalu | redizajn |
| Isprekidana linija puta (`.road-line`) kao razdjelnik sekcija | redizajn |
| Dispečerske trake (dnevna po instruktorima, sedmična po vozilima), vremenska traka dana u `/instruktor` sa crvenom linijom "sada" | redizajn, u svijetlom stilu (`.dispatch*`, `.timeline*`) |
| Naslovi Barlow Condensed 700/800 + tijelo Public Sans (latin-ext za š, đ, č, ć, ž), self-host OFL | redizajn |
| Ćirilica za makedonski naslove: Fira Sans Extra Condensed 700/800 (OFL) kroz `unicode-range` na porodici Barlow | redizajn (ova grana) |
| Tamna tema kao ravnopravna: asfalt `#1a1c20` + signalna žuta `#ffc400`; prati OS (`prefers-color-scheme`), klasu `.dark` ili `data-theme="dark"`; `data-theme="light"` forsira svijetlu | redizajn paleta u main strukturi tokena |
| Jedna tamna "asfaltna" sekcija na naslovnoj ("Položi iz prve." sa tablom termina) unutar svijetle stranice | redizajn |

Wordmark: zadržan je volan iz maina (jedan, bez miješanja). Novi ekrani (roditeljski pregled, računi, privatnost, plan, API pristup, retention, profil škole) koriste postojeće klase (`feature-card`, `portal-grid`, `button`, `x-sign`, `practice-register-table`).

## Provjera
Headless Chrome (1280 px svijetlo i tamno za naslovnu, imenik, profil škole, portal, /instruktor; 360 px pokušaj) sačuvano u `scratchpad/shots-vhybrid`. Ograničenja: 360 px snimci iz headless Chromea mogu imati širinu veću od 360 (naslovna je izgledala odsječeno zdesno, treba provjeriti na stvarnom uređaju); Practice stranice (Pregled dana, sedmica po vozilima) snimljene su kao statični HTML pa je sadržaj panela ostao prazan, dakle NISU vizuelno provjerene; Lighthouse/axe nisu pokrenuti.
