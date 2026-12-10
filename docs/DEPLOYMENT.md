# Deploy i release gate

Ovaj dokument opisuje produkcijski deploy AutoŠkole (Coolify, `docker-compose.prod.yml`) i provjere koje se rade prije puštanja stvarnih podataka. Sve ocjene su preporuke za ljudski pregled, ne konačan sigurnosni ili pravni zaključak.

## Redoslijed izdanja

1. CI na `main` mora biti zelen: Composer audit, Pint, PHPStan, PHPUnit i skeniranje tajni (`.github/workflows/ci.yml`).
2. Napravi backup baze.
3. Deploy kroz Coolify. Servis `migrate` izvršava migracije kao zaseban korak, a `app`, `worker` i `scheduler` čekaju njegov uspješan završetak.
4. U terminalu aplikacije pokreni `php artisan deploy:check`. Izlazni kod 1 znači da release gate nije prošao i izdanje se ne smije otvoriti korisnicima.
5. Provjeri `/up`, Horizon (`horizon:status`) i prijavu s testnim računima na stagingu, uključujući tenant izolaciju (osoblje škole A ne vidi podatke škole B).

## Dvije DB role

- **Migracijska rola** (`DB_MIGRATION_USERNAME`) je vlasnik šeme i pokreće samo servis `migrate`.
- **Aplikacijska rola** (`DB_USERNAME`) nije vlasnik tabela, nije superuser i nema `BYPASSRLS`. Dobija samo potrebne grantove (`SELECT/INSERT/UPDATE/DELETE`), a za `access_audit_logs` samo `SELECT` i `INSERT`. Grantove za nove tabele pripremi prije puštanja verzije.
- Ako aplikacija radi kao superuser ili vlasnik tabela, PostgreSQL RLS politike ne štite tenante. `deploy:check` ovo prijavljuje kao FAIL.

## Šta provjerava `deploy:check`

| Oblast | Uslov |
|---|---|
| Konfiguracija | `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE`, `STAFF_MFA_REQUIRED=true`, rok API tokena, `QUEUE_CONNECTION=redis` |
| Preporuke (WARN) | Redis za cache i sesije, pravi `MAIL_MAILER`, `SENTRY_LARAVEL_DSN` |
| DB rola | nije superuser, nema `BYPASSRLS` |
| RLS | svaka tabela sa `organization_id` ima RLS i politiku (uz `FORCE` ako je rola vlasnik) |
| Fail-closed | čitanje `students` bez tenant konteksta vraća 0 redova |
| Fiskalizacija | ukljucena jurisdikcija mora imati endpoint |
| Redis | odgovara na PING |

## Jezik

Podrazumijevani jezik je srpski (latinica): `APP_LOCALE=sr` i `APP_FALLBACK_LOCALE=sr` (vidi `.env.production.example`). Redoslijed odabira po zahtjevu: sesija, cookie `ui_locale`, `Accept-Language` (samo podržani jezici `sr, bs, hr, sl, mk, en`), pa `sr`. Oznake poput `sr-Cyrl-RS` svode se na `sr` (latinica); Filament prijevodi za `sr` dolaze iz `sr_Latn`.

## Dvostepena prijava osoblja

`STAFF_MFA_REQUIRED=true` traži kod poslan na e-mail pri prijavi u Practice i Platform panel. Zahtijeva ispravan SMTP (`MAIL_MAILER=smtp`), inače se osoblje ne može prijaviti. Osoblje i administratori ne mogu dobiti API token niti se prijaviti u portal polaznika samo lozinkom.

## Fiskalizacija

Svih četiri jurisdikcija (`ba-fbih`, `ba-srp`, `rs`, `mk`) imaju `enabled=false`. Dok jurisdikcija nije ukljucena, akcija "Fiskalizuj" na plaćenoj fakturi ne uspijeva i faktura ostaje nefiskalizovana, umjesto da se tiho označi kao prijavljena. Fiskalni račun nosi samo iznos, valutu, vrijeme i ID; za Srbiju se šalje jedna neutralna stavka `Usluga/Obuka`, nikad naziv stavke cjenovnika.

**Ono što nije verifikovano:** nazivi polja, oznake poreskih stopa, zaglavlja i postupak storniranja su integracijski skelet, nisu potvrđeni zvaničnom dokumentacijom poreskih uprava ni stvarnim uređajem. Prije ukljucivanja bilo koje jurisdikcije potrebna je ovjera kod ovlaštenog servisera (za Srbiju sertifikacija ESIR-a) i poresko/pravno mišljenje o stopi i itemizaciji. Brčko distrikt i ostale države nisu podržani i rezultiraju greškom.

## Kanali poruka, online naplata i obavještenja o vozilima (iza zastavica)

Sve je isključeno dok zastavica i ključevi nisu postavljeni (fail-closed). Tajne samo u secrets manageru; ne upisivati u repo.

| Funkcija | Zastavice i ključevi (`platform/config/messaging.php`, `payments.php`, `training.php`) | Napomena |
|---|---|---|
| SMS (Infobip) | `MESSAGING_SMS_ENABLED`, `INFOBIP_API_KEY`, `INFOBIP_BASE_URL`, `INFOBIP_SMS_SENDER` | Treći procesor: potreban DPA i registrovan sender ID (Z3) |
| Viber | `MESSAGING_VIBER_ENABLED`, `VIBER_AUTH_TOKEN`, `VIBER_SENDER_NAME` | Traži odobren Public Account / partnera |
| Telegram | `MESSAGING_TELEGRAM_ENABLED`, `TELEGRAM_BOT_TOKEN` | `chat_id` nastaje tek kad polaznik pošalje `/start` botu (webhook je otvoren zadatak) |
| E-mail poruke | `MESSAGING_EMAIL_ENABLED` | Termini vožnje i dalje šalje `lessons:send-reminders` |
| Online naplata (Monri) | `MONRI_ENABLED`, `MONRI_AUTHENTICITY_TOKEN`, `MONRI_MERCHANT_KEY`, `MONRI_BASE_URL` | Callback: `POST /placanje/monri/{organization}/callback`; potpis je nepotvrđen prema sandboxu |
| Obavještenja o rokovima vozila | `VEHICLE_ALERTS_ENABLED` | Dnevni e-mail adminima škole; traži pravi mailer |

Scheduler (`routes/console.php`): `reminders:send` svakih 10 minuta (bez omogućenog kanala ne radi ništa), `vehicles:notify-alerts` dnevno u 07:00. Migracija 046 traži ekstenziju `btree_gist` (`CREATE EXTENSION`); ako postojeći podaci imaju preklapanja instruktora ili vozila, migracija pada i podaci se prvo moraju ispraviti.

## Poznata ograničenja

- Starije tenant tabele nemaju `FORCE ROW LEVEL SECURITY` (novije imaju). Zaštita se oslanja na to da aplikacijska rola nije vlasnik, što `deploy:check` provjerava.
- Fiskalni HTTP poziv se izvršava dok je red fakture zaključan; prekid nakon uspješnog poziva a prije commita zahtijeva rekonsilijaciju sa dnevnim izvještajem uređaja.
- `phpstan-baseline.neon` bilježi zatečene PHPStan nalaze; nove greške obaraju CI.
