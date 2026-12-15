# Release checklist: Vozačka (vozacka.net)

Datum: 2026-12-12. Ovo je preporuka za ljudski pregled, nije definitivan zaključak. Izvor: `PLAN-DEPLOY-OBJAVA-2026-12.md` (odjeljak 2.5) i dokumenti u ovom repou. Web je već deployed (Hetzner Coolify + Cloudflare); lista služi za verifikaciju žive instance i za otvaranje prema pravim korisnicima.

Vlasnik stavke: **ti**, **ja-kod**, **treća strana**.

## A. Spremno u kodu
- [x] Škola: raspored, matična knjiga, obavijesti, izvještaji, probni testovi, self-booking, fakture na rate, javni direktorij škola — `docs/spremnost-proizvoda.md`, `docs/preostali-moduli.md`
- [x] Dvije DB role (migraciona/aplikaciona), RLS + FORCE RLS, MFA osoblja e-mailom, `deploy:check` — `docs/DEPLOYMENT.md`
- [x] Privatnost: brisanje računa sa rokom, retention review, pristanak za poruke — `config/privacy.php`
- [x] Fiskalizacija (BA FBiH/SRP, RS, MK), Monri, Infobip, Viber, Telegram: sve iza zastavica, isključeno
- [x] Dizajn (`docs/DESIGN-VOZACKA.md`), preimenovanje (`docs/RENAME-VOZACKA.md`), PWA manifesti učenika i instruktora
- [x] `scripts/smoke.sh <URL>` (health, glavna, prijava, manifesti, zaglavlja)
- [x] Klijentska integracija simulatora: server (`/simulator/v1`) i web klijent (repo simulatora, grana `feat/close-final-2`) usklađeni, tok pokriva `SimulatorClientFlowTest`; build se kopira skriptom `scripts/simulator-web-sync.sh`
- [ ] Preostalo (`docs/spremnost-proizvoda.md`): push poruke — ja-kod, kasnije (zavisi od odluke o nativnoj aplikaciji, odjeljak F)

## B. Za live instancu: verifikacija i redeploy
- [ ] Pročitati "Promjene od zadnjeg deploya" u `docs/DEPLOYMENT.md`; novi env u `platform/.env.production.example` — ti
- [ ] Backup baze prije deploya — ti
- [ ] Deploy; servis `autoskola-migrate` izvršava migracije (serija do `0001_01_01_000067`) — ti
- [ ] `php artisan deploy:check` prolazi (naročito poslije `force_rls_on_legacy_tables`) — ti
- [ ] Migracija 046 traži `btree_gist` i pada na preklapanju instruktora/vozila: provjeriti podatke prije — ti
- [ ] `DEMO_SEED_ENABLED=false`; DemoSeeder nikad — ti
- [ ] Timezone: `APP_TIMEZONE=Europe/Sarajevo`, DB sesijska zona nije eksplicitna: provjeriti pomak termina 1-2 h (NEPROVJERENO) — ti
- [ ] Filament assets bez 404 (`/css/filament`, `/js/filament`) — ti
- [ ] Prebacivanje na vozacka.net: koraci 1-6 iz `docs/DEPLOYMENT.md` izvršeni (APP_URL, TRUSTED_HOSTS, SESSION_DOMAIN, SANCTUM_STATEFUL_DOMAINS, 301 sa starog hosta) — ti
- [ ] `scripts/smoke.sh https://vozacka.net` bez FAIL — ti

- [ ] Objavi simulator build: `php artisan simulator:publish-build vozacka-simulator-X.Y.Z.zip` (prije toga `simulator:catalog-load`; vidi `docs/DEPLOY-SIMULATOR-BUILD.md`), provjeri `/simulator-app/index.html` (200, `X-Frame-Options: SAMEORIGIN`) i jedan prolaz u portalu — ti
- [ ] Ručni test simulatora na laptopu/volanu/Safari (FPS, osjećaj vožnje) — ti

## C. Odluke vlasnika
- [ ] Planovi, cijene i probni period; `PLANS_SELF_SERVE_BILLING` (zadano false) — ti. Javna stranica `/cijene` postoji i čita `config/pricing.php`; cijene su postavljene kao PREPORUKA od 2026-12-14 (start 69 KM (35 EUR), pro 139 KM (71 EUR), business 249 KM (127 EUR) mjesečno; izvor `CIJENE-TRZISTE-2026-12.md`). Prije objave: potvrda cijena (preporuka, nije konačna odluka), `SALES_CONTACT_EMAIL`, provjera PDV/fiskalne napomene [PROVJERA]. Vidi `docs/PRICING.md`.
- [ ] Koji se kanali uključuju (SMS, Viber, Telegram); zadano ništa — ti
- [ ] Monri: ugovor i potvrda potpisa callbacka; `MONRI_ENABLED` ostaje false do tada — ti
- [ ] Fiskalizacija po zemlji: uključiti tek uz pravnu potvrdu — ti
- [ ] Fiskalizacija RS (OFS): zadano ISKLJUČENA (`FISCALIZATION_BA_SRP_ENABLED=false`), implementirana kao pilot i **nije provjerena na uređaju ni u sandboxu PURS** ([FISCALIZATION-RS-OFS.md](FISCALIZATION-RS-OFS.md)); preduslovi: odgovor PURS-a, ugovor/test uređaj OFS-a — ti, treća strana
- [ ] Školama u BiH upisati entitet (`organizations.subdivision_code`: `BA-SRP` ili `BA-BIH`) ili grad iz geo liste; bez toga je jurisdikcija neodrediva i fiskalizacija pada (fail-closed) — ti
- [ ] Rate (plan rata) NISU u OFS toku (`FiscalAdvanceGuard`) [PROVJERA]: ne uključivati mod `required` za škole koje koriste rate dok PURS ne odgovori — ti
- [ ] `OWNER_TOTP_REQUIRED` (TOTP za vlasnike škola) — ti
- [ ] ADR-0014 (provajderi integracija) ako postoji u ovom repou: nije pronađen u `docs/adr` (postoji samo 0001); odluke o provajderima dokumentovati — ti

## D. Podešavanje
- [ ] Coolify: backup baze (S3, odvojen nalog), volumeni, uptime na `/up`, Horizon (`horizon:status`) — ti
- [ ] Mail: SMTP + SPF/DKIM/DMARC (obavezan jer MFA osoblja ide e-mailom) — ti
- [ ] Sentry/log retention — ti
- [ ] Cloudflare: Full (strict), WAF/rate limit na prijavu — ti
- [ ] Opcionalno kanali (kredencijali samo u Coolify secrets) — ti
- [ ] Restore drill — ti

## E. Treće strane i pravno
- [x] Javne pravne stranice `/uslovi-koristenja`, `/politika-privatnosti`, `/politika-kolacica`, `/obrada-podataka`, `/pravne-informacije`, `/zahtjev-podataka`, linkovi u podnožju i kvačica pri registraciji (demo test, pozivnica škole) postoje kao NACRT; vidi `docs/LEGAL.md` — gotovo u kodu
- [ ] Popuniti/potvrditi `LEGAL_COMPANY_*` i `LEGAL_PRIVACY_EMAIL` u produkciji; `LEGAL_REVIEWED=true` TEK poslije pisanog odobrenja advokata (dok je false: baner, noindex, upozorenje u admin panelu) — ti
- [ ] Advokat: uslovi, privatnost, DPA sa autoškolama, pristanci (marketing, poruke o ispitu), roditeljski pregled, imenik, simulator (spisak u `docs/LEGAL.md` §8) — treća strana
- [ ] Stručni pregled sadržaja: pitanja za teoriju, lekcije, upute, znakovi (usklađenost sa važećim propisima po zemlji) — treća strana
- [ ] Provajderi: Monri, Infobip, Viber, Telegram — ugovori — treća strana
- [ ] DPIA (podaci maloljetnika/kandidata, matična knjiga) — treća strana
- [ ] Fiskalizacija: sertifikacija/uređaj po zemlji — treća strana

## F. Mobilna aplikacija
Nema mobilnog klijenta; Vozačka je web + PWA (manifesti učenika i instruktora). Nije potrebno: Play, Data safety, keystore, AppGallery, Apple. Ako se kasnije odluči za nativnu aplikaciju, otvoriti novu listu.
- [ ] Odluka: PWA dovoljna za prvu objavu — ti

## G. Marketing spremnost
- [ ] `marketing/` (brand, copy, screenshots, videos/manifest.md) popunjen: copy je trenutno prazan — ti
- [ ] Copy i kalendar iz `MARKETING-PLAN-2026-12.md` — ti
- [ ] Screenshotovi samo iz demo okoline — ti
- [ ] Video uputstva (sr/en): skripte i titlovi; video fajlovi se hostuju vani — ti

## H. Poslije release-a
- [ ] Monitoring prvih 7 dana (uptime, queue, scheduler, greške) — ti
- [ ] Prva pilot autoškola, sintetički podaci za demo — ti
- [ ] Povratne informacije i lista popravki — ti
