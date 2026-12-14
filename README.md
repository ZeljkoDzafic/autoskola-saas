# Vozačka

Regionalna, multi-tenant platforma za upravljanje autoškolom. Proizvod se zove **Vozačka** (vozacka.net); ime repozitorija i interni identifikatori ostaju `autoskola-saas`.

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
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Redoslijed izdanja, DB role, MFA, fiskalizacija i `deploy:check` release gate |
| [docs/MAIL-ROTATION.md](docs/MAIL-ROTATION.md) | Rotacija besplatnih SMTP provajdera (`MAIL_MAILER=rotating`): kvote, circuit breaker, stranica "Pošta"; samo transakcione poruke |
| [docker-compose.yml](docker-compose.yml) | Lokalni Docker servisi |
| `platform/db/schema.sql` | Pregledni PostgreSQL DDL snapshot |
| `platform/tests/` | Testovi (tenant izolacija, feature, unit) |

## Lokalni start

Iz korijena repozitorija pokreni:

```sh
sh scripts/local-up.sh
```

Skripta priprema `platform/.env`, instalira zavisnosti iz `composer.lock`, generiše ključ ako nedostaje i izvršava migracije. Ponovni start koristi postojeći ključ i podatke iz PostgreSQL volumena. Ako su portovi PostgreSQL-a ili Redisa zauzeti, podesi `HOST_POSTGRES_PORT` i `HOST_REDIS_PORT` u root `.env` prema [.env.example](.env.example). Servisi međusobno i dalje koriste portove 5432 i 6379.

- [Vozačka](http://localhost:8092/)
- [Prijava polaznika](http://localhost:8092/student/prijava)
- [Platform panel](http://localhost:8092/platform/login) i [Practice panel](http://localhost:8092/practice/login)
- [Mailpit](http://localhost:8027/)
- [Provjera aplikacije i baze](http://localhost:8092/up)

Lokalno se koristi Laravelov `local` disk. Za testiranje S3 integracije podesi vanjski bucket u `platform/.env` i postavi `FILESYSTEM_DISK=s3`. ClamAV se može pokrenuti sa `docker compose --profile scanning up -d clamav`.

```sh
docker compose ps
docker compose logs --tail=100 app worker scheduler
docker compose exec app composer validate --strict
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app php artisan test
```

### Demo računi

Demo podaci su sintetički. Učitaj ih u lokalnu bazu nakon migracija:

```sh
docker compose exec app php artisan db:seed --class=DemoSeeder --no-interaction
```

| Uloga | E-mail | Prijava |
|---|---|---|
| Administrator platforme | `admin@vozacka.test` | [Platform panel](http://localhost:8092/platform/login) |
| Osoblje autoškole | `osoblje@vozacka.test` | [Practice OS](http://localhost:8092/practice/login) |
| Polaznik | `polaznik@vozacka.test` | [Portal polaznika](http://localhost:8092/student/prijava) |

Sva tri računa koriste lozinku `Vozacka-Demo-2026!`. Seeder radi samo u Laravel okruženju `local`. Za promjenu uloge odjavi se na početnoj ili otvori zaseban privatni prozor. Izbor jezika je uz prijavu na početnoj stranici. Podrazumijevani jezik je srpski (latinica, `sr`; `APP_LOCALE=sr`), a podržani su još `bs`, `hr`, `sl`, `mk` i `en`. Ćirilični srpski (`sr-Cyrl`) nije podržan: takve oznake (npr. iz `Accept-Language`) se mapiraju na latinicu.



### Šta isprobati u demu

- Osoblje škole može otvoriti [internu matičnu knjigu](http://localhost:8092/practice/maticna-knjiga), izveziti upise i otvoriti karton za štampu. [Periodični izvještaji](http://localhost:8092/practice/izvjestaji) prikazuju upise, održane časove, ishode ispita i potvrđene uplate po valuti, prema pravima računa.
- Polaznik može riješiti [demo probni test](http://localhost:8092/student/testovi) i [zatražiti termin](http://localhost:8092/student/termini). Osoblje dodjeljuje instruktora i vozilo kroz [zahtjeve za termine](http://localhost:8092/practice/lesson-requests).
- Administrator platforme uređuje uslove pretplate u [listi autoškola](http://localhost:8092/platform/organizations), a predstavnik škole ih vidi u [Practice panelu](http://localhost:8092/practice/pretplata).
- Mailpit služi za probnu dostavu. Zakazani e-mail podsjetnici mogu se uključiti varijablom `LESSON_REMINDERS_ENABLED=true` uz podešen SMTP. Za lokalnu ručnu provjeru koristi `docker compose exec -e LESSON_REMINDERS_ENABLED=true app php artisan lessons:send-reminders`.


### Operacije platforme

[Administratorski panel operacija](http://localhost:8092/platform/operacije) prikazuje bazu, Redis, link na Horizon, pregled rada odabrane škole, obavijesti i licence simulatora. Servisne poruke pojavljuju se u portalu polaznika, a promocije nakon pristanka polaznika. Životni ciklus licence i ugovor za budući simulator opisani su u [operativnoj dokumentaciji](docs/platform-operations.md).

### Dnevni rad i priprema škole

- [Dnevni pregled](http://localhost:8092/practice/danas) filtrira praktične i teorijske časove i ispite po datumu i instruktoru. U [upisu](http://localhost:8092/practice/enrollments) možeš upisati paket praktične obuke u minutama.
- Osoblje objavljuje [zadatke](http://localhost:8092/practice/training-assignments) za teorijski čas. Prijavljeni polaznici otvaraju zadatak i potvrđuju završetak u [portalu](http://localhost:8092/student/zadaci).
- Platform administrator otvara školu i kopira jednokratni poziv vlasniku u [Operacijama](http://localhost:8092/platform/operacije). Vlasnik može odabrati školu kada upravlja s više organizacija.

Testovi rabe zasebnu PostgreSQL bazu. Pri prvom lokalnom pokretanju testova kreiraj je ako već ne postoji:

```sh
docker compose exec postgres createdb -U autoskola autoskola_test
docker compose exec app php artisan test
```

## Coolify

1. U Git aplikaciji izaberi **Docker Compose**, postavi **Base Directory** na `/` i **Docker Compose Location** na `/docker-compose.prod.yml`. Domen dodijeli servisu `app` na internom portu 80. Coolify završava HTTPS. [Coolify dokumentacija](https://coolify.io/docs/applications/builds/docker-compose)
2. Pripremi PostgreSQL 17, Redis i privatni S3-kompatibilni bucket. Ako su PostgreSQL ili Redis zasebni resursi na istom Coolify odredištu, uključi **Connect to predefined network** i provjeri stvarna DNS imena servisa.
3. Unesi runtime varijable u Coolify prema [produkcijskom predlošku](platform/.env.production.example). Za novu instalaciju generiši ključ komandom `docker compose exec app php artisan key:generate --show`. Isti ključ zadrži pri narednim izdanjima. Postavi javni HTTPS URL kao `APP_URL`.
4. Koristi migracijski račun sa pravima za šemu i potrebne PostgreSQL ekstenzije (`pgcrypto`, `btree_gist`, `citext`). Aplikacijskom računu dodijeli pristup potrebnim tabelama bez vlasništva, superuser i `BYPASSRLS` prava. Za `access_audit_logs` dozvoli samo potrebna prava čitanja i umetanja. Pripremi grantove za nove tabele prije puštanja verzije.
5. Nakon deploya pokreni `php artisan deploy:check` (release gate, vidi [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)). Napravi backup baze prije deploya. Servis `migrate` izvršava migracije kao zaseban korak. Aplikacija, Horizon i scheduler čekaju uspješan završetak. Nakon deploya provjeri izlaz migracijskog servisa, `/up`, javni direktorij i status Horizona. Provjeri prijavu i tenant izolaciju s testnim računima na stagingu prije rada sa stvarnim podacima.

## Kontinuirana integracija

`.github/workflows/ci.yml` pokreće Composer audit, Pint, PHPStan (Larastan, uz `phpstan-baseline.neon`), PHPUnit nad PostgreSQL 17 i skeniranje tajni. Lokalno: `docker compose exec app vendor/bin/pint --test && docker compose exec app vendor/bin/phpstan analyse && docker compose exec app php artisan test`.

## Status

Projekt je u fazi početne implementacije. Backend je modularni monolit sa multi-tenant izolacijom, Filament panelima za upravljanje autoškolom i javnim API-jem za polaganje testova.
