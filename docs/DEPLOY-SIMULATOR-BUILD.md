# Objava builda web simulatora

Vozačka servira web simulator (repo `autoskola-simulator`, `docs/RELEASE.md`) iz `platform/public/simulator/<verzija>/` iza Laravel rute `/simulator-app/{path}`. Portal polaznika (`/student/simulator`) učitava **current** verziju u iframe (isti origin).

## Objava

1. U repou simulatora: `scripts/release.sh` (ili preuzmi artefakt iz release-a): `vozacka-simulator-X.Y.Z.zip` + `.sha256`.
2. Katalog scenarija/pravila u Vozačka mora odgovarati buildu (`simulator:catalog-import`, `simulator:catalog-load`), inače objava pada sa porukom `Incompatible` (sesije bi server odbio sa `version_mismatch`).
3. `php artisan simulator:publish-build vozacka-simulator-X.Y.Z.zip [--sha256=<hash>]` (hash se čita i iz `<zip>.sha256` pored zip-a; za direktorij `dist/` hash zip-a se ne traži). Komanda provjerava: SHA-256 zip-a, `manifest.json` (ime, protokol `vozacka-api-v1`, SHA-256 i veličina svakog fajla, bez dodatnih fajlova), da `index.html` nema inline skripte, kompatibilnost sa katalogom (`--allow-legacy` dozvoljava stariju verziju pravila), sigurnost putanja u zip-u i veličinu (64 MB).
4. Rezultat: `public/simulator/<verzija>/`, pokazivač `public/simulator/current` (tekst sa verzijom), zadržavaju se trenutna i prethodne dvije verzije; starije se brišu. `--force` zamjenjuje već objavljenu verziju.
5. Rollback: `php artisan simulator:publish-build --rollback` vraća pokazivač na prethodno objavljenu verziju (bez novog uploada).

`SIMULATOR_BUILDS_PATH` mijenja direktorij (zadano `public/simulator`). `SIMULATOR_API_URL` (ako je API na drugom hostu) ulazi u `connect-src`. Dok ništa nije objavljeno, vrijedi `SIMULATOR_WEB_URL` (placeholder ili vanjski https izvor).

## Zaglavlja i cache (ugovorom ispitano u `SimulatorBuildTest`)

| Resurs | Cache-Control | Ostalo |
|---|---|---|
| `assets/*-<hash>.*` | `public, max-age=31536000, immutable` | `X-Content-Type-Options: nosniff` |
| `index.html`, `manifest.json` | `no-cache` | |
| svi odgovori `/simulator-app` | | `X-Frame-Options: SAMEORIGIN`; CSP `default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self' [API]; frame-ancestors 'self'` |
| ostatak aplikacije | | `X-Frame-Options: DENY`, `frame-ancestors 'none'` |

Stranica portala ima `frame-src 'self'` (ili tačan https origin ako je `SIMULATOR_WEB_URL` vanjski). Fajlovi u `public/simulator/<verzija>/` bi se mogli servirati i direktno web serverom (bez ovih zaglavlja); koristi se samo ruta `/simulator-app`, a web server ne smije imati vlastito pravilo za `/simulator/*` koje bi izlagalo zaglavlja drugačije.

## Token istekao u iframe-u

Simulator pri 401/403 šalje `token_expired` (postMessage); portal (skripta na stranici) traži `POST /student/simulator/kod` i vraća iframe-u `vozacka:init` sa novim jednokratnim kodom. Rezultat se u međuvremenu čuva u redu simulatora i šalje poslije.

## Šta ovo ne dokazuje
FPS na stvarnom laptopu, volan/gamepad, Safari: ručni test (`RELEASE-CHECKLIST.md`). Bodovi i pragovi pravila su ilustrativni [PROVJERA].
