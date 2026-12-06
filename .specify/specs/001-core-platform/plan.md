# Plan implementacije — AutoSkola SaaS

Faze P0–P4, po uzoru iz dental-saas.

## P0 — Osnovi (osnova koja postoji)

- Laravel 12 monolit u `platform/`, PostgreSQL 17, Redis, Minio, Docker/FrankenPHP
- Migracije + `db/schema.sql` (izvor istine / snapshot)
- Multi-tenant: `organizations`, `organization_memberships`, RLS, `TenantContext`, `BelongsToTenant`
- Autorizacija: `Permission`, `Purpose`, `Role`, `RolePermissionMap`, `AccessEvaluator`, policies
- Audit: `access_audit_logs`, `AuditLogger`, `ChangeAuditObserver`
- Filament 4: Platform i Practice paneli
- Javni web (Blade + Alpine) + `/public/*` API

## P1 — Domena autoskole (kore funkcionalnost)

- Lokacije, instruktori, vozila (CRUD u Practice panelu)
- Polaznici i upisi u kategoriju
- Lekcije vožnje (zakazivanje, status, instruktor + vozilo)
- Fakture i uplate

## P1.5 — Studenti: registracija, progres, teorija, simulator (novo)

- Registracija i prijava polaznika (email + lozinka, OTP)
- Studentski profil (user_id vezan za students)
- Praćenje progresa (lessons_completed, theory_hours, simulator_hours, tests_passed, tests_failed)
- Teorijska nastava (theory_classes, theory_class_attendees, prijava na časove)
- Simulator vožnje (simulatori, simulator_bookings, rezervisanje termina)
- Banke pitanja i testovi (question_banks, questions, question_options, test_attempts, test_answers)
- Notifikacije (push + email)

## P2 — Ispiti / testovi za polaganje (ključna opcija)

- Kreiranje ispita (teorija/praksa) vezan za upis i polaznika
- Status ispita, bodovi, instruktor, vozilo, termin
- Potvrda o položenom ispitu (`certificate_issued`)
- Flutter/web studenti endpointi za pregled sopstvenih ispita
- Beleženje rezultata iz Practice panela / platform admina

## P3 — Studentski portal i Flutter

- Studentska prijava i portal (lekcije, ispiti, fakture, saglasnosti)
- Flutter aplikacija nad istim javnim API-jem
- Saglasnosti i upload dokumenata

## P4 — Regionalno i produkcija

- Lokalizacija bs, sr, sr-Cyrl, hr, sl, mk, en
- Javni direktorijum autoskola
- Deploy gate: RLS na svim tabelama, DB rola bez SUPERUSER, audit particije
- Hetzner + Coolify

## Tehničke odluke (ADR analog)

- ADR-001: Laravel 12 + Filament 4 modularni monolit (zaključano)
- ADR-002: PostgreSQL 17 sa RLS kao dodatna linija odbrane (zaključano)
- ADR-003: Flutter klijent nad istim `/public/*` API-jem kao web (zaključano)
- ADR-004: Migracije su izvor istine; `db/schema.sql` se mijenja zajedno sa migracijom (zaključano)
