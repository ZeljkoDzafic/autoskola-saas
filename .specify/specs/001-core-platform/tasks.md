# Task backlog — Vozačka

## Mapa grupa

| Grupa | Opis |
|-------|------|
| T0xx | Platform osnovi (tenancy, auth, audit, Filament paneli) |
| T1xx | Domena: lokacije, instruktori, vozila |
| T2xx | Domena: polaznici, upisi, lekcije |
| T3xx | Ispiti / testovi za polaganje (ključna opcija) |
| T4xx | Fakture i uplate |
| T5xx | Studentski portal + Flutter |
| T15xx | Studenti: registracija i profil |
| T16xx | Banke pitanja i testovi |
| T17xx | Teorijska nastava |
| T18xx | Simulator vožnje |
| T19xx | Praćenje progresa |
| T6xx | Javni direktorijum + lokalizacija |
| T7xx | Operacije: deploy, backup, pentest |

## T0xx — Platform osnovi

- [x] T001 Kreirati organizacije + članstva (migration, model, policy, RLS)
- [x] T002 TenantContext + ResolveTenant middleware + BelongsToTenant trait
- [x] T003 AccessEvaluator + Permission/Role/RolePermissionMap + politiche
- [x] T004 AccessAuditLog + AuditLogger + ChangeAuditObserver (append-only)
- [x] T005 Filament Platform panel (OrganizationResource, UserResource)
- [x] T006 Filament Practice panel (osnovni resursi)
- [x] T007 Javni web (welcome, skole, student login/portal)
- [x] T008 Testovi: tenant izolacija (TenantIsolationTest)

## T1xx — Lokacije, instruktori, vozila

- [x] T101 Lokacije: migration, model, policy, Filament resurs
- [x] T102 Instruktori: migration, model, policy, Filament resurs
- [x] T103 Vozila: migration, model, policy, Filament resurs
- [x] T104 Testovi: CRUD + tenant izolacija za lokacije/instruktore/vozila

## T2xx — Polaznici, upisi, lekcije

- [x] T201 Polaznici: migration, model, policy, Filament resurs
- [x] T202 Upisi: migration, model, policy, Filament resurs
- [x] T203 Lekcije: migration, model, policy, Filament resurs (zakazivanje, resursi)
- [x] T204 Testovi: polaznik/upis/lekcija tenant izolacija

## T3xx — Ispiti / testovi za polaganje (ključna opcija)

- [x] T301 Exams tabela: migration, model, policy, RLS
- [x] T302 ExamResource u Practice panelu (pregled, kreiranje, status)
- [x] T303 Javni API: GET /public/student/exams, GET /.../{id}, POST /.../{id}/result
- [x] T304 Testovi: ExamTest (kreiranje, tenant izolacija, passed/failed)

## T4xx — Fakture i uplate

- [x] T401 Invoices: migration, model, policy, Filament resurs
- [x] T402 Payments: migration, model, policy, Filament resurs
- [x] T403 Testovi: fakture/uplate tenant izolacija

## T5xx — Studentski portal + Flutter

- [x] T501 Student login + portal (Blade + Livewire)
- [-] T502: Flutter aplikacija (polaznik: moji ispiti, lekcije, fakture) — Odluka: Flutter je zaseban projekat izvan ovog repoa; isporučeni su PWA (portal, `/instruktor`) i API. Odlučuje vlasnik (mobilna aplikacija, Z6).
- [x] T503 API za klijente (Sanctum tokeni, `/public/*`, `StudentApiTest`); sam Flutter klijent vidi T502
- [~] T504: Saglasnosti i upload dokumenata (medicinska potvrda) — Odluka/pravno: kolona `students.medical_certificate_path` i brisanje pri anonimizaciji postoje; upload i čuvanje zdravstvene potvrde ne grade se bez pravnog osnova i odluke o skeniranju (ClamAV) i roku čuvanja (Z4). Saglasnosti: vidi B2.

## T15xx — Studenti: registracija i profil

- [x] T1501 Students tabela: migration, model, policy, RLS (user_id, locale)
- [x] T1502 Registracija/prijava endpointi (email + lozinka, OTP)
- [x] T1503 Testovi: registracija i profil tenant izolacija

## T16xx — Banke pitanja i testovi

- [x] T1601 QuestionBanks: migration, model, policy, Filament resurs
- [x] T1602 Questions + QuestionOptions: migration, model, policy
- [x] T1603 TestAttempts + TestAnswers: migration, model, policy
- [x] T1604 Javni API: probni testovi (start, answer, result)
- [x] T1605 Testovi: banke pitanja i test pokusaji tenant izolacija

## T17xx — Teorijska nastava

- [x] T1701 TheoryClasses: migration, model, policy, Filament resurs
- [x] T1702 TheoryClassAttendees: migration, model, policy
- [x] T1703 Javni API: prijava na teorijski čas, raspored
- [x] T1704 Testovi: teorijska nastava tenant izolacija

## T18xx — Simulator vožnje

- [x] T1801 Simulators: migration, model, policy, Filament resurs
- [x] T1802 SimulatorBookings: migration, model, policy
- [x] T1803 Javni API: rezervacija termina simulatora
- [x] T1804 Testovi: simulator tenant izolacija

## T19xx — Praćenje progresa

- [x] T1901 StudentProgress: migration, model, policy
- [x] T1902 Javni API: studenti progres (odometar)
- [x] T1903 Testovi: progres tenant izolacija

## T6xx — Javni direktorijum + lokalizacija

- [x] T601 GET /public/schools (javni spisak autoskola)
- [x] T602: Lokalizacija: bs, sr, sr-Cyrl, hr, sl, mk, en — bs, sr (latinica), hr, sl, mk, en. Ćirilični `sr-Cyrl` namjerno nije isporučen (srpska latinica je zadana; test `LocaleTest`).

## T7xx — Operacije

- [x] T701 Docker compose lokalni start (8 servisa)
- [x] T702: CI: pint, phpstan, phpunit, schema drift check — CI (Composer audit, Pint, PHPStan, PHPUnit, gitleaks) + `SchemaSnapshotTest` (tabele i kolone u `db/schema.sql`). CI trenutno ne radi dok se ne riješi GitHub Billing (Z1, čovjek).
- [x] T703 Deploy gate: RLS na svim tabelama, DB rola bez SUPERUSER
- [ ] T704: Backup/restore drill — Podešavanje (čovjek): restore drill na managed bazi (Z2); skripta i uputa u docs/DEPLOYMENT.md.
- [ ] T705: Pentest — Treća strana: pentest i remedijacija.

## Obavezan dokaz za svaki task

Svaki task koji dodaje ili menja tenant-scoped tabelu mora imati acceptance test koji dokazuje da tenant A ne može čitati ni mijenjati podatke tenanta B (Ustav §3). Task se Označava `[x]` tek kad verify prođe (pint, phpstan, test).


## Stanje (11. 12. 2026.)

Kodne stavke su provjerene prema stvarnom kodu i testovima u `main` + grani `feat/remaining-code-tasks`; `[x]` znači da postoje model/ruta/resurs i acceptance test (izolacija tenanta pokrivena `TenantIsolationTest` i `TenantTablesRlsTest`). `[~]` i `[-]` imaju obrazloženje u istoj liniji. Ovo je pregled za ljudsku provjeru, ne zamjena za izvršavanje testova.
