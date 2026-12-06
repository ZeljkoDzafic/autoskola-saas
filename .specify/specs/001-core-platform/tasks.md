# Task backlog — AutoSkola SaaS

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

- [ ] T001 Kreirati organizacije + članstva (migration, model, policy, RLS)
- [ ] T002 TenantContext + ResolveTenant middleware + BelongsToTenant trait
- [ ] T003 AccessEvaluator + Permission/Role/RolePermissionMap + politiche
- [ ] T004 AccessAuditLog + AuditLogger + ChangeAuditObserver (append-only)
- [ ] T005 Filament Platform panel (OrganizationResource, UserResource)
- [ ] T006 Filament Practice panel (osnovni resursi)
- [ ] T007 Javni web (welcome, skole, student login/portal)
- [ ] T008 Testovi: tenant izolacija (TenantIsolationTest)

## T1xx — Lokacije, instruktori, vozila

- [ ] T101 Lokacije: migration, model, policy, Filament resurs
- [ ] T102 Instruktori: migration, model, policy, Filament resurs
- [ ] T103 Vozila: migration, model, policy, Filament resurs
- [ ] T104 Testovi: CRUD + tenant izolacija za lokacije/instruktore/vozila

## T2xx — Polaznici, upisi, lekcije

- [ ] T201 Polaznici: migration, model, policy, Filament resurs
- [ ] T202 Upisi: migration, model, policy, Filament resurs
- [ ] T203 Lekcije: migration, model, policy, Filament resurs (zakazivanje, resursi)
- [ ] T204 Testovi: polaznik/upis/lekcija tenant izolacija

## T3xx — Ispiti / testovi za polaganje (ključna opcija)

- [ ] T301 Exams tabela: migration, model, policy, RLS
- [ ] T302 ExamResource u Practice panelu (pregled, kreiranje, status)
- [ ] T303 Javni API: GET /public/student/exams, GET /.../{id}, POST /.../{id}/result
- [ ] T304 Testovi: ExamTest (kreiranje, tenant izolacija, passed/failed)

## T4xx — Fakture i uplate

- [ ] T401 Invoices: migration, model, policy, Filament resurs
- [ ] T402 Payments: migration, model, policy, Filament resurs
- [ ] T403 Testovi: fakture/uplate tenant izolacija

## T5xx — Studentski portal + Flutter

- [ ] T501 Student login + portal (Blade + Livewire)
- [ ] T502 Flutter aplikacija (polaznik: moji ispiti, lekcije, fakture)
- [ ] T503 Flutter nad istim `/public/*` API-jem (Sanctum tokeni)
- [ ] T504 Saglasnosti i upload dokumenata (medicinska potvrda)

## T15xx — Studenti: registracija i profil

- [ ] T1501 Students tabela: migration, model, policy, RLS (user_id, locale)
- [ ] T1502 Registracija/prijava endpointi (email + lozinka, OTP)
- [ ] T1503 Testovi: registracija i profil tenant izolacija

## T16xx — Banke pitanja i testovi

- [ ] T1601 QuestionBanks: migration, model, policy, Filament resurs
- [ ] T1602 Questions + QuestionOptions: migration, model, policy
- [ ] T1603 TestAttempts + TestAnswers: migration, model, policy
- [ ] T1604 Javni API: probni testovi (start, answer, result)
- [ ] T1605 Testovi: banke pitanja i test pokusaji tenant izolacija

## T17xx — Teorijska nastava

- [ ] T1701 TheoryClasses: migration, model, policy, Filament resurs
- [ ] T1702 TheoryClassAttendees: migration, model, policy
- [ ] T1703 Javni API: prijava na teorijski čas, raspored
- [ ] T1704 Testovi: teorijska nastava tenant izolacija

## T18xx — Simulator vožnje

- [ ] T1801 Simulators: migration, model, policy, Filament resurs
- [ ] T1802 SimulatorBookings: migration, model, policy
- [ ] T1803 Javni API: rezervacija termina simulatora
- [ ] T1804 Testovi: simulator tenant izolacija

## T19xx — Praćenje progresa

- [ ] T1901 StudentProgress: migration, model, policy
- [ ] T1902 Javni API: studenti progres (odometar)
- [ ] T1903 Testovi: progres tenant izolacija

## T6xx — Javni direktorijum + lokalizacija

- [ ] T601 GET /public/schools (javni spisak autoskola)
- [ ] T602 Lokalizacija: bs, sr, sr-Cyrl, hr, sl, mk, en

## T7xx — Operacije

- [ ] T701 Docker compose lokalni start (8 servisa)
- [ ] T702 CI: pint, phpstan, phpunit, schema drift check
- [ ] T703 Deploy gate: RLS na svim tabelama, DB rola bez SUPERUSER
- [ ] T704 Backup/restore drill
- [ ] T705 Pentest

## Obavezan dokaz za svaki task

Svaki task koji dodaje ili menja tenant-scoped tabelu mora imati acceptance test koji dokazuje da tenant A ne može čitati ni mijenjati podatke tenanta B (Ustav §3). Task se Označava `[x]` tek kad verify prođe (pint, phpstan, test).
