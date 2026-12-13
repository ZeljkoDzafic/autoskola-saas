# Deploy i release gate

Ovaj dokument opisuje produkcijski deploy Vozačke (vozacka.net) (Coolify, `docker-compose.prod.yml`) i provjere koje se rade prije puštanja stvarnih podataka. Sve ocjene su preporuke za ljudski pregled, ne konačan sigurnosni ili pravni zaključak.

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

## Web simulator (public/simulator)

Izgrađeni web simulator se servira kao `/simulator/index.html` (`SIMULATOR_WEB_URL` zadano pokazuje tu). Build nije u git-u (osim placeholdera `index.html`). Prije izgradnje Docker slike (ili ručno na hostu) pokreni:

```
SIM_BUILD=1 scripts/simulator-web-sync.sh      # gradi ../autoskola-simulator sa VITE_BASE=/simulator/ i kopira dist
scripts/simulator-web-sync.sh [putanja/do/dist] # samo kopira postojeći dist
```

Skripta staje bez izmjena ako dist ne postoji. Poslije izdanja simulatora pokreni i `php artisan simulator:catalog-load` (vidi CF2-03). Provjera sa stvarnim preglednikom ostaje ručna (CF2-08); tok razmjena koda, dodjele i slanje sesije iz klijentskog payload-a pokriva `SimulatorClientFlowTest`.

## Poznata ograničenja

- Starije tenant tabele nemaju `FORCE ROW LEVEL SECURITY` (novije imaju). Zaštita se oslanja na to da aplikacijska rola nije vlasnik, što `deploy:check` provjerava.
- Fiskalni HTTP poziv se izvršava dok je red fakture zaključan; prekid nakon uspješnog poziva a prije commita zahtijeva rekonsilijaciju sa dnevnim izvještajem uređaja.
- `phpstan-baseline.neon` bilježi zatečene PHPStan nalaze; nove greške obaraju CI.

## Prebacivanje na vozacka.net

Koraci za vlasnika. Ime servisa (`autoskola-*`), repozitorij i baza ostaju isti; mijenja se samo javni domen i ime proizvoda ("Vozačka"). Ovo je preporuka za ljudski pregled, ne zamjena za provjeru kod registra domena i pružaoca e-pošte.

1. **DNS za `vozacka.net`**: `A` (i `AAAA` ako server ima IPv6) zapis za `@` na IP Coolify servera; `CNAME` (ili `A`) za `www` na `vozacka.net`. Smanji TTL dan ranije, a stari zapis za `autoskola.technetis.net` ostavi dok preusmjerenje ne proradi.
2. **Coolify**: u resursu Docker Compose, servisu `autoskola-app` (port 80) u polje *Domains* upiši `https://vozacka.net,https://www.vozacka.net`. Uključi automatski Let's Encrypt certifikat. Preusmjerenje `www` na `vozacka.net` radi aplikacija (301, middleware `CanonicalHost`).
3. **Env varijable** (vidi `platform/.env.production.example`): `APP_URL=https://vozacka.net`, `APP_BRAND_DOMAIN=vozacka.net`, `TRUSTED_HOSTS=vozacka.net,www.vozacka.net`, `LEGACY_HOSTS=autoskola.technetis.net` (301 na novi domen), `SESSION_DOMAIN=vozacka.net`, `SANCTUM_STATEFUL_DOMAINS=vozacka.net,www.vozacka.net`, `MAIL_FROM_ADDRESS=noreply@vozacka.net`, `MAIL_FROM_NAME=Vozačka`, `APP_NAME=Vozačka`. Nakon promjene `APP_URL` svi postojeći ICS linkovi (`/kalendar/{token}.ics`) rade na novom domenu, a polaznici se ponovo prijavljuju jer se cookie domena mijenja.
4. **E-pošta za `vozacka.net`** (kod pružaoca SMTP-a dodaj domen i prepiši zapise koje on izda): `SPF` kao `TXT` na `@` (`v=spf1 include:<pružalac> ~all`), `DKIM` kao `TXT`/`CNAME` na selektoru koji izda pružalac, `DMARC` kao `TXT` na `_dmarc` (npr. `v=DMARC1; p=none; rua=mailto:dmarc@vozacka.net`, pooštri na `quarantine` nakon sedmicu bez grešaka). Zatim provjeri slanje na `noreply@vozacka.net`.
5. **Provjere nakon prelaska**: `https://vozacka.net/up`, `/robots.txt`, `/sitemap.xml`, prijava osoblja i polaznika, `curl -I https://www.vozacka.net/` i `curl -I https://autoskola.technetis.net/` vraćaju 301 na `https://vozacka.net/`, zatim `php artisan deploy:check`.
6. **Vanjski servisi**: u Monri/SMS/Viber/Telegram postavkama zamijeni callback URL-ove u obliku `https://vozacka.net/placanje/monri/{organizacija}/callback` i ažuriraj domenu u Sentry projektu.

## Promjene od zadnjeg deploya (provjera main-a, 2026-12-12)

Preporuka za ljudski pregled; nastalo poređenjem `config/*.php`, `routes/console.php` i migracija na main-u sa ovim dokumentom, bez pokretanja na živoj instanci.

- Nove opcione env varijable (dodane u `platform/.env.production.example`, sve isključene/prazne): `OWNER_TOTP_REQUIRED`, `PLANS_UNSUBSCRIBED_PLAN`, `PLANS_SELF_SERVE_BILLING`, `PRIVACY_ERASURE_GRACE_DAYS`, `PRIVACY_ERASURE_CLEARS_REGISTER`, `PRIVACY_EXAM_MESSAGES_REQUIRE_CONSENT`, `REMINDER_HOURS_BEFORE`, `REMINDER_SEND_FROM_HOUR`, `REMINDER_SEND_UNTIL_HOUR`, `DEADLINE_ALERTS_ENABLED`, `DEADLINE_WARNING_DAYS`, `MONRI_*`, `PAYMENTS_REFUND_DRIVER`, `INFOBIP_*`, `TELEGRAM_*`, `VIBER_*`; fiskalizacijski `FISCALIZATION_<BA_FBIH|BA_SRP|RS|MK>_*` ključevi samo pri uključivanju zemlje. Nijedna nije obavezna za start.
- Pažnja: u `.env` prazna vrijednost (`VAR=`) pregazi default iz koda; zato su varijable sa defaultom u primjeru zakomentarisane.
- Migracije: seriju `0001_01_01_0000xx` do `…067` (smart top5, više odgovora i težinsko bodovanje, API ključevi, TOTP, mjere privatnosti, force RLS na legacy tabelama `…051`, registri, poruke, naplata, refund). Poseban oprez: `force_rls_on_legacy_tables` i `enable_rls_on_remaining_tenant_tables` mijenjaju RLS politike; poslije migracije obavezno `php artisan deploy:check`. Backup baze prije `migrate`.
- Seederi: bez novih obaveznih; `DemoSeeder` ostaje isključen (`DEMO_SEED_ENABLED=false`).
- Scheduler (`routes/console.php`): `lessons:send-reminders`, `reminders:send`, `plans:expire-trials`, `accounts:process-erasures`, `retention:review`, `vehicles:notify-alerts`, `demo:prune`, `deadlines:notify`. Servis `autoskola-scheduler` mora raditi.
- Nije verifikovano: koje su migracije već izvršene na živoj instanci i stvarna vrijednost `.env` u Coolify-ju.
