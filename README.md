# AutoSkola SaaS

Regionalna, multi-tenant platforma za upravljanje autoskom. Radni naziv projekta je **AutoSkola**.

Platforma spaja:
- evidenciju polaznika, instruktora, vozila i kategorija vozačke dozvole;
- zakazivanje lekcija vožnje i polaganje testova (teoretski i praktični ispiti);
- više lokacija, instruktora i vozila po jednoj autoskoli;
- studentski portal sa istorijom polaganja i saglasnostima;
- javni direktorijum autoskola;
- dokumente, fakture i uplate.

## Ključna odluka

Svaka autoskola je zasebni tenant (organizacija). Polaznik ima jedan identitet na platformi, ali njegov rekord (upis, istorija testova) pripada jednoj autoskoli. Svaki pristup se evidentira.

## Tehnologije

- Laravel 12, PHP 8.4
- Filament 4 za autoskolski i platformski backoffice
- PostgreSQL 17
- Redis za cache, queue i kratkotrajne zaključavanja
- S3-kompatibilan object storage za dokumente
- Docker; FrankenPHP; Laravel Horizon
- Javni web (Blade + Alpine) + PWA nad istim javnim API-jem

## Dokumentacija

| Dokument | Sadržaj |
|---|---|
| [AGENTS.md](AGENTS.md) | Kanonski izvor pravila za AI agente |
| [docker-compose.yml](docker-compose.yml) | Lokalni deployment (8 servisa) |
| `platform/db/schema.sql` | Pregledni PostgreSQL DDL snapshot |
| `platform/tests/` | Testovi (tenant izolacija, feature, unit) |

## Lokalni start

```bash
cp platform/.env.example platform/.env   # aplikacioni env
cp .env.example .env                     # samo ako standardni portovi nisu slobodni
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Provjera prije commita (isto što pokreće CI):

```bash
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app php artisan test
```

## Status

Projekt je u fazi početne implementacije. Backend je modularni monolit sa multi-tenant izolacijom, Filament panelima za upravljanje autoskom i javnim API-jem za polaganje testova.
