# Codex pregled PR-ova #1-#3 (decembar 2026)

Izvor: komentari `chatgpt-codex-connector[bot]` na PR #1, #2, #3 (inline komentari, reviews i issue komentari, pročitano preko GitHub API-ja). Ovo je preporuka za ljudski pregled, ne definitivan zaključak.

## Nalazi

| # | Nalaz | PR | Fajl | Severity | Status |
|---|---|---|---|---|---|
| 1 | Procedura demo seedinga ne radi na dokumentovanom Coolify deployu: `APP_ENV=production` je zakucan u `docker-compose.prod.yml`, a `DemoSeeder` je tražio `isLocal()`, pa `db:seed --class=DemoSeeder` pada prije upisa. | #3 | `docs/deploy-coolify.md:30` | P2 | Ispravljeno: `DEMO_SEED_ENABLED=true` za staging/demo, seeder odbija bazu s tuđim organizacijama, dokumentovano; testovi `DemoSeederTest` |
| 2 | Codex review nije završen: "Failed" na commitu `e849506` (poruka o dostignutom limitu korištenja Codexa). Nema nalaza, nije pregledano. | #1 | — | Info | Nije pregledano; preporuka: ponoviti `@codex review` kad se limit obnovi |
| 3 | Codex review završen bez nalaza na commitu `c4a554c`. | #2 | — | Info | Nema akcije |
| 4 | Sažetak review-a za PR #3 potvrđuje da je nalaz #1 jedini otvoren. | #3 | — | Info | Pokriveno nalazom #1 |

## Dodatno iz analize konkurencije (nije Codex nalaz)

| Stavka | Status |
|---|---|
| Forma vozila (servis, gorivo, registracija) i upozorenje 30 dana prije isteka registracije | Urađeno bez migracije (`VehicleFormTest`) |
| Dugme "Fiskalizuj" na plaćenim fakturama bilo je vidljivo iako je fiskalizacija fail-closed | Skriveno dok nijedna jurisdikcija nije ukljucena (`FiscalizationSettings::anyEnabled()`) |
| Javni tekst (landing, portal, booking, onboarding, 6 jezika) | Pregledano: nije nađena tvrdnja o fiskalizaciji, službenoj matičnoj knjizi ni samozakazivanju (portal nudi zahtjev i odobrenje; staff stranica se zove "Interna matična knjiga"). Dodan regresioni test `PublicClaimsTest` |
| `db/schema.sql` nije imao nove kolone vozila iz migracije | Usklađeno (bez promjene šeme) |

## Ograničenja

Pregled uključuje samo komentare koje je bot ostavio; PR #1 nije stvarno pregledan. Ostali recenzenti nisu analizirani.
