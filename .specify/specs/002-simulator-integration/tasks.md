# Zadaci 002: Integracija simulatora i evidencija vožnje

Oznake: `[x]` urađeno u kodu i testirano, `[ ]` nije urađeno, `OTVORENO` = čeka odluku, pravnu provjeru ili treću stranu.

| ID | Opis | Status |
|---|---|---|
| SI-01 | Migracija 080: `simulator_scenarios`, `simulator_assignments`, `simulator_sessions`, `simulator_violations`, `driving_sessions`, `real_exam_records`; FORCE RLS + politika; `db/schema.sql` sekcija 80 | [x] `SimulatorIsolationTest`, `TenantTablesRlsTest` |
| SI-02 | Katalog scenarija po školi (kopija početnog kataloga iz `config/simulator.php`, ogledalo `shared/` iz repoa simulatora) sa ugrađenim pravilima (verzija, prag, tipovi prekršaja) | [x] `SimulatorApiTest` |
| SI-03 | SSO: jednokratni kod iz portala -> token sa ability `simulator`; `POST /simulator/v1/token/exchange` | [x] `SimulatorApiTest` |
| SI-04 | `GET /simulator/v1/assignments`, `GET /simulator/v1/appointments/{id}` | [x] `SimulatorApiTest` |
| SI-05 | `POST /simulator/v1/sessions`: idempotentno po `sessionId`, validacija veličine/granica, serverski bodovi i `passed`, replay metapodaci bez videa, `contentHash` | [x] `SimulatorApiTest` |
| SI-06 | API kokpit stanice (`simulator:station`): polaznici (skraćeno ime), dodjele, razmjena koda konzole, termini, prijem rezultata pojedinačno i grupno (offline red do 50) | [x] `SimulatorApiTest` |
| SI-07 | OpenAPI: nove rute u izvoru i servisiranoj kopiji (`/api-docs`), test usklađenosti; `vozacka-api.v1.yaml` u repou simulatora (lokalna grana `docs/vozacka-api-v1`, nije pushano) | [x] `ApiKeyTest`. OTVORENO: klijentska strana (simulator) mora preći na v1 |
| SI-08 | Vožnja u stvarnom autu: datum, trajanje, instruktor, vozilo, rute/teme, ocjene vještina 1-5, napomene, potpis instruktora (SHA-256 sažetak) i potvrda polaznika; potpisan zapis nepromjenjiv | [x] `DrivingAndExamTest`, `SimulatorPortalTest` |
| SI-09 | Sati: vožnja bez termina i sesije kokpita bez termina ulaze u uslove za ispit, vezani zapisi se ne dupliraju; novi uslov položenih sesija simulatora | [x] `DrivingAndExamTest` |
| SI-10 | Evidencija pravog ispita (škola, nije službeni dokument): ishod, oznaka komisije bez ličnih podataka, automatski redni broj pokušaja | [x] `DrivingAndExamTest` |
| SI-11 | Panel: dodjele, rezultati po polazniku (grafikon, najčešći prekršaji, preporuke), vožnje, pravi ispiti, konzola kokpita, spremnost proširena | [x] `DrivingAndExamTest` |
| SI-12 | Portal polaznika: web simulator u okviru, CSP `frame-src` samo konfigurisani izvor, moje sesije i prekršaji, preporuke, vožnja i potvrda | [x] `SimulatorPortalTest` |
| SI-13 | Privatnost: izvoz podataka i brisanje naloga obuhvataju nove podatke; sesije bez ličnih podataka | [x] `SimulatorPrivacyTest` |
| SI-14 | Lokalizacija `simulator.php` na 6 jezika; termin umjesto "čas" | [x] `TerminologyTest`, `LocaleTest` |
| SI-15 | Veza preporuka sa temama modula za učenje: prekršaj -> slug teme (`simulator.violation_lessons`, ili `lesson` u pravilu prekršaja scenarija koje ima prednost); polje `lesson` je `{id, slug, title}` kad tema sa tim slugom postoji i objavljena je za polaznika, inače `null`; link u portalu simulatora; link "Nazad na temu" poslije kviza teme (stranica pokušaja i historija na `/student/testovi`). Ugovor v1 ne nosi `lesson` (rule payload se čisti) | [x] `SimulatorPortalTest`, `LearningPortalTest` |
| SI-16 | Skrbnik (T-22): prikaz simulatora i vožnje u roditeljskom pregledu | [x] već u `/roditelj/{token}` (sažetak simulatora i vožnje, samo čitanje, bez imena i bodova po prekršaju); dodan test `GuardianAccessTest` |
| SI-17 | Pravila bodovanja iz službenih izvora, priznavanje simulatora u satnici, obavijest o privatnosti, rok čuvanja rezultata | OTVORENO (stručnjak, pravni pregled Z4) |

## Dodatno u grani `feat/close-final` (kod)

| ID | Opis | Status |
|---|---|---|
| CF-01 | PHPStan (max level): modul za učenje očišćen (87 nalaza: tipovi nizova, `Cast`, generički `Operations::run`), `phpstan-baseline-learning.neon` obrisan; ispravan tip `BelongsToTenant::withoutTenantScope()` uklonio je i 174 linije zajedničkog baseline-a. Zajednički `phpstan-baseline.neon` ostaje (registri, izvještaji, samo-zakazivanje i dr. izvan modula za učenje) | [x] cijela analiza čista |
| CF-02 | Test `InstructorViewTest` (stranica "Moj dan") fiksira podne po vremenu škole; novi test dokazuje da "danas" na stranici prati zonu škole (00:30 lokalno = prethodni dan po UTC). Stvarni kod je ispravan (koristi `app.timezone`), nije bio defekt | [x] `InstructorViewTest` |
| CF-03 | Provjera 360 px u headless Chromium-u (Docker, `puppeteer-core`): `scripts/check-360px.mjs` pokriva učenje (kurs i tema), simulator portal, rokove, dashboard škole, spremnost, imenik, demo-test, panel učenja/simulatora i "Moj dan"; 108 provjera bez vodoravnog skrola poslije popravki (`/api-docs`, oznake koraka kursa); screenshotovi u `marketing/screenshots/`; demo podaci: `DemoShowcaseSeeder` | [x] ručni pregled na uređaju ostaje |
| CF-04 | Ugovor v1: pregledane su rute `/simulator/v1` (token/exchange, assignments, sessions, appointments, station/*) prema `shared/contracts/vozacka-api.v1.yaml` (lokalna grana repoa simulatora, nije mijenjana); nema odstupanja koja traže izmjenu ugovora. Na strani Vozačke payload pravila šalje samo `points` i `critical` (interna veza `lesson` ne curi u ugovor). `/simulator/v1/license/verify` je namjerno izvan v1 (provjera licence) | [x] `SimulatorPortalTest`, `ApiKeyTest`. OTVORENO: klijent (simulator) mora preći na v1 |
| CF-05 | Test praznine: radnje panela učenja kroz Livewire/Filament (poslati na pregled, odobriti, objaviti, skinuti sa objave, blokada [PROVJERA], kopiranje paketa u školu, kopiranje na drugu kategoriju, platformska instalacija i povratak paketa) | [x] `LearningPanelActionsTest` |

## Dodatno u grani `feat/close-final-2` (kod): usklađivanje servera i klijenata simulatora

| ID | Opis | Status |
|---|---|---|
| CF2-01 | Katalog scenarija i pravila iz zajedničkog izvora: `database/simulator-catalog` je kopija `shared/scenarios` + `shared/rulesets` iz repoa simulatora (komanda `simulator:catalog-import <shared>` kopira bajt po bajt i piše `manifest.json` sa repoom, commitom i SHA-256 po fajlu); 13 scenarija ruleset v1 (23 tipa prekršaja, prag 5) + stariji v0 (001, 4 tipa). Učitavanje strogo validira (kontrolni zbir, tipovi, prag, par scenarij/ruleset), `config/simulator.php default_scenarios` uklonjen | [x] `SimulatorCatalogTest` |
| CF2-02 | Verzionisanje: migracija 081 `simulator_scenario_versions` (FORCE RLS); `simulator_scenarios` drži trenutno izdanje, starija izdanja ostaju prihvatljiva za sesije starih klijenata i boduju se po SVOJIM pravilima; nepoznata verzija je i dalje `version_mismatch`. Škola sa v0 katalogom se podiže u mjestu (dodjele i sesije ostaju); red sa nepoznatom (školskom) verzijom se ne dira | [x] `SimulatorCatalogTest` |
| CF2-03 | Komanda `simulator:catalog-load [--organization] [--dry-run]` za produkciju poslije izdanja simulatora (inače se katalog dopunjuje pri prvoj upotrebi škole) | [x] `SimulatorCatalogTest` |
| CF2-04 | Bodovanje na serveru: svih 23 tipova iz v1; `passed` = nema kritičnog prekršaja i bodovi < prag (kao web evaluator i kokpit Evaluator), klijentov `passed = false` (prekinuta vožnja) se poštuje | [x] `SimulatorCatalogTest` (po tipu, prag 4/5, kritičan ispod praga, v0 vs v1) |
| CF2-05 | Prevodi (6 jezika) za 18 novih tipova prekršaja i 3 nove teme preporuka (`parking`, `basics`, `safety`); `violation_topics` pokriva svih 23 tipova | [x] testovi panela/portala |
| CF2-06 | Portal predaje web klijentu i adresu API-ja (`#code=...&api=...`, `SIMULATOR_API_URL` ili APP_URL + `/simulator/v1`); bez toga klijent nije znao kome da šalje rezultat | [x] `SimulatorCatalogTest` |
| CF2-07 | Repo simulatora (grana `feat/close-final-2`): web klijent šalje stvarni ugovor (camelCase, ravno tijelo, `contentHash`, odgovori u `{data}`, 409 = odbijeno), isti SHA-256 `contentHash` kao C# uz zajedničke vektore, `shared/contracts/vozacka-api.v1.yaml` prepisan, ADR 0009 | [x] vitest |
| CF2-08 | Poslije spajanja oba repoa: na produkciji pokrenuti `php artisan simulator:catalog-load` (ili čekati prvu upotrebu škole) i provjeriti sa stvarnim web klijentom end-to-end (razmjena koda, dodjele, slanje sesije) | [x] kod: tok iz klijentskog payload-a pokriva `SimulatorClientFlowTest`; skripta `scripts/simulator-web-sync.sh` kopira build u `public/simulator` (`docs/DEPLOYMENT.md`). OTVORENO (deploy): pokrenuti skriptu, `simulator:catalog-load` i provjeriti stvarnim preglednikom |
| CF2-09 | Pragovi i bodovi pravila v1 su ILUSTRATIVNI; službeni izvor i pravni pregled ostaju kao u SI-17 | OTVORENO (stručnjak) |

## Produkcijsko izdanje web simulatora (grana `feat/simulator-production`)

| ID | Opis | Status |
|---|---|---|
| SP-01 | Komanda `simulator:publish-build {zip\|dir}`: SHA-256, manifest, kompatibilnost sa katalogom, `public/simulator/<verzija>/`, pokazivač `current`, zadržavanje prethodne 2 verzije, `--rollback` | [x] `SimulatorBuildTest` |
| SP-02 | Ruta `/simulator-app/{path}` (zaglavlja: immutable za hash fajlove, no-cache za index/manifest, CSP bez inline skripti, `X-Frame-Options: SAMEORIGIN`); portal učitava `current` i prosljeđuje `parent_origin` | [x] `SimulatorBuildTest` |
| SP-03 | `token_expired` -> `POST /student/simulator/kod` -> `vozacka:init` sa novim kodom | [x] `SimulatorBuildTest` (serverska strana); skripta u iframe-u provjerena u pregledniku samo u simulatoru sa lažnim roditeljem |
| SP-04 | E2E tok: portal kod -> razmjena -> zadaci -> POST sesije (idempotentno) -> rezultat u portalu | [x] `SimulatorBuildTest::test_end_to_end_*` |
| SP-05 | Objava builda na produkciji i ručni test (laptop, volan, Safari) | OTVORENO (ti) |
