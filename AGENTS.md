# AGENTS.md

Ovo je jedini kanonski izvor pravila za AI agente u ovom repou. `CLAUDE.md` je pointer i ne sadrži pravila.

## Šta je ovaj projekat

Vozačka (vozacka.net; repo i interni identifikatori ostaju `autoskola-saas`) je regionalna, multi-tenant platforma za upravljanje autoškolom (BiH i region: Srbija, Hrvatska, Crna Gora, Sjeverna Makedonija, Slovenija). Tri proizvoda:
- **Practice OS** — evidencija polaznika, instruktora, vozila, kategorija, lekcija i testova;
- **pacijent/studentski portal** — istorija polaganja, saglasnosti, zakazivanje lekcija i testova;
- **javni direktorijum** autoskola.

Stack (zaključan, ne mijenjati bez novog ADR-a): **backend** Laravel 12 (PHP 8.4) modularni monolit + **Filament 4** za oba admin panela, PostgreSQL 17, Redis, S3-kompatibilan storage, Docker/FrankenPHP, Horizon; **klijenti** javni web (Blade + Alpine) + PWA nad istim javnim API-jem.

## Struktura repoa

Repo je monorepo: **`platform/`** je Laravel aplikacija, dokumentacija i specifikacije ostaju u root-u. Putanje u tabeli ispod su relativne prema `platform/`, osim `docs/`, `docker-compose*.yml`, `.env.example` (root) — ti su u root-u repoa.

Dvije stvari koje se lako previde pri radu iz root-a:
- **`docker-compose*.yml` ostaju u root-u** i pokazuju na `./platform` (build context + bind mount).
- **Postoje dva `.env` fajla**: root `.env` drži ISKLJUČIVO `HOST_POSTGRES_PORT`/`HOST_REDIS_PORT` za compose interpolaciju, a aplikacioni je `platform/.env`.

| Putanja | Sadržaj |
|---|---|
| `platform/app/` | Laravel aplikacija (Domain, Filament, Http, Models, Policies, Support, Providers) |
| `platform/database/migrations/` | Izvor istine za šemu baze |
| `platform/db/schema.sql` | Pregledni DDL snapshot, mijenjan zajedno sa migracijama |
| `platform/routes/` | HTTP ulazne tačke |
| `platform/tests/` | PHPUnit testovi |
| `docs/` | Produktna i arhitekturska dokumentacija |
| `docker-compose.yml` | Servisi: app, worker, scheduler, postgres, redis, minio, mailpit, clamav |

## Pravila koja se ne smiju prekršiti

1. Svaki tenant-scoped upit mora imati `organization_id`; Laravel global scope NIJE zamjena za policy ni za RLS.
2. Nikad ne piši `UPDATE` ili `DELETE` nad `access_audit_logs` — append-only je obaveza.
3. Migracije su izvor istine; `db/schema.sql` je snapshot i mijenja se zajedno sa migracijom.
4. Tenant A ne može čitati ni mijenjati podatke tenanta B (tenant izolacija).
5. Kod, identifikatori, nazivi klasa/tabela/kolona su na engleskom; dokumentacija je na bosanskom (latinica).

## Specifikacije

Spec-kit struktura je u `.specify/`; trenutni backlog je `.specify/specs/001-competitive-parity/` (`spec.md`, `plan.md`, `tasks.md`). Nova funkcionalnost se prvo upiše tamo.

## Obavezan checklist za svaku funkcionalnost

Svaka funkcionalnost mora imati svih šest, prije nego se piše kod:
- [ ] Scenario
- [ ] Pravilo autorizacije
- [ ] Model podataka
- [ ] Audit događaj
- [ ] Acceptance test
- [ ] Plan migracije

## Komande

Sve komande koje treba PHP/Composer/artisan runtime izvršavaju se kroz `docker compose exec app ...` iz root-a repoa:

| Komanda | Šta radi |
|---|---|
| `docker compose up -d` | Podiže `app`, `worker` (Horizon), `scheduler`, `postgres`, `redis`, `minio`, `mailpit`, `clamav`. |
| `docker compose exec app composer install` | Instalira PHP zavisnosti. |
| `docker compose exec app php artisan key:generate` | Generiše `APP_KEY`. |
| `docker compose exec app php artisan migrate` | Pokreće migracije (`--seed` za demo podatke). |
| `docker compose exec app vendor/bin/pint` | Formatira kod po Laravel presetu. |
| `docker compose exec app vendor/bin/pint --test` | Provjerava format bez izmjene (CI pokreće ovo). |
| `docker compose exec app vendor/bin/phpstan analyse` | Statička analiza (Larastan). |
| `docker compose exec app php artisan test` | Puni test suite. |
| `docker compose exec app php artisan deploy:check` | Produkcijski release gate (konfiguracija, DB rola, RLS, fiskalizacija, Redis). |

## Jezik

Dokumentacija je na bosanskom jeziku (latinica). Kod je na engleskom. Korisnički tekstovi (UI, notifikacije) su lokalizovani: bs, sr, hr, sl, mk, en. U korisničkom tekstu koristi se riječ "termin" (termin vožnje, termin predavanja, termin ispita), ne "čas".

Fiskalizacija je fail-closed: sve jurisdikcije u `config/fiscalization.php` imaju `enabled=false` dok nisu ovjerene kod ovlaštenog servisera, a fiskalni račun nikad ne nosi naziv stavke cjenovnika (neutralna stavka `Usluga/Obuka`).
