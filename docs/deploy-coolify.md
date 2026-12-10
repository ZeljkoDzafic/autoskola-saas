# Deploy na Coolify (demo i produkcija)

Isti server i obrazac kao ostale aplikacije (mojzubar): Coolify na aplikacionom serveru, baza na
DB serveru (`apps-postgres`, privatna mreža), Redis i object storage kao zasebni resursi.

## 1. Baza (DB server)

Na `apps-postgres` napraviti bazu `autoskola` i dvije uloge:

- `autoskola_migrate` — vlasnik šeme, koristi je samo servis `autoskola-migrate`;
- `autoskola_app` — aplikaciona uloga **bez** SUPERUSER i BYPASSRLS (inače RLS izolacija autoškola ne radi).

## 2. Coolify resurs

1. Coolify → novi projekat `autoskola` → **Docker Compose** iz GitHub repoa `ZeljkoDzafic/autoskola-saas`, grana `main`,
   fajl `docker-compose.prod.yml`.
2. Domen `https://vozacka.net` (i `https://www.vozacka.net`) dodijeliti servisu **`autoskola-app`**, port 80 (koraci: [Prebacivanje na vozacka.net](DEPLOYMENT.md#prebacivanje-na-vozackanet)). Stari host `autoskola.technetis.net` ostaje samo kao 301 preusmjerenje (`LEGACY_HOSTS`).
3. Env varijable (vidi `platform/.env.production.example`): `APP_KEY` (`php artisan key:generate --show`), `APP_URL`,
   `DB_HOST=10.100.0.2`, `DB_USERNAME/DB_PASSWORD` (aplikaciona uloga), `DB_MIGRATION_USERNAME/DB_MIGRATION_PASSWORD`,
   `REDIS_HOST`/`REDIS_PASSWORD`, `AWS_*` (bucket), `MAIL_*`, `SENTRY_DSN`.
4. Deploy. Servis `autoskola-migrate` pokrene migracije; tek kad uspije, kreću `autoskola-app`, `autoskola-worker` i `autoskola-scheduler`.

Imena servisa imaju prefiks `autoskola-` jer svi Coolify resursi dijele mrežu `coolify`.

## 3. Demo za pokazivanje

Za demo/staging instancu (ne produkciju sa stvarnim školama; koristi zasebnu bazu):

- `STAFF_MFA_REQUIRED=false` — demo nalozi su na `@vozacka.test` i kod za prijavu ne može stići e-mailom;
- `DEMO_SEED_ENABLED=true` — jer je `APP_ENV=production` u `docker-compose.prod.yml`, `DemoSeeder` bez ove varijable odbija rad;
- poslije prvog deploya (i restarta servisa s novim env-om), u terminalu servisa `autoskola-app`: `php artisan db:seed --class=DemoSeeder --force`.

Zaštita: seeder radi samo lokalno ili uz `DEMO_SEED_ENABLED=true`, i uvijek odbija rad ako u bazi postoji bilo koja organizacija osim demo škole. Ponovno pokretanje je bezbjedno (idempotentno). Poslije pokazivanja vrati `DEMO_SEED_ENABLED=false`.

Demo nalozi (lozinka je u `platform/database/seeders/DemoSeeder.php`, samo sintetički podaci):
`admin@vozacka.test` (platforma), `osoblje@vozacka.test` (autoškola), `polaznik@vozacka.test` (polaznik).

Za produkciju sa stvarnim autoškolama: `STAFF_MFA_REQUIRED=true` (podrazumijevano), `DEMO_SEED_ENABLED=false` (podrazumijevano) i ispravan `MAIL_*`.
