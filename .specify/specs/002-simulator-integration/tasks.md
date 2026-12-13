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
