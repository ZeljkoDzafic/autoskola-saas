Ovdje se postavlja build web simulatora (repo autoskola-simulator: `npm run build`, sadrzaj direktorija `dist`).
Portal polaznika ga otvara u okviru na /student/simulator; adresa se moze promijeniti sa SIMULATOR_WEB_URL (https izvor, CSP frame-src dopusta samo taj izvor).

Ugovor klijenta (shared/contracts/vozacka-api.v1.yaml):
 1. Kod za prijavu stize u fragmentu adrese: location.hash = "#code=<40 znakova>" (fragment ne ide na server). Odmah ga ukloni iz adrese (history.replaceState).
 2. POST /simulator/v1/token/exchange {code} -> Bearer token (ability simulator) + organizationId.
 3. Uz svaki zahtjev salji Authorization: Bearer <token> i X-Organization-ID: <organizationId>.
 4. GET /simulator/v1/assignments -> dodijeljeni scenariji i pravila; POST /simulator/v1/sessions -> rezultat (idempotentno po sessionId).
Ako je simulator na drugom izvoru, dodaj taj izvor u SIMULATOR_ALLOWED_ORIGINS (CORS).

Objava produkcijskog builda: `php artisan simulator:publish-build <zip>` (docs/DEPLOY-SIMULATOR-BUILD.md). Build ide u public/simulator/<verzija>/ uz pokazivac `current`; servira se kroz /simulator-app (zaglavlja i cache politika).
