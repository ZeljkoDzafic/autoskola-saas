# Dnevnik izmjena

Sažetak spojenih PR-ova, najnovije prvo. Izvor su git istorija i opisi PR-ova; ovo je pregled, ne zamjena za istoriju.

## Fiskalizacija RS preko OFS-a (grana `feat/fiscal-payments`, nespojeno)
- Fiskalizacija Republike Srpske preko OFS ESIR API-ja preneseno iz pilota (dental-saas): `app/Support/Fiscal/*`, `app/Domain/Billing/Fiscalization/Ofs/*`, tabele `fiscal_settings`, `fiscal_outbox`, `fiscal_receipts`, `fiscal_item_codes` (migracija 091, FORCE RLS, `db/schema.sql`), `fiscal:process` / `fiscal:reconcile`, stranica "Fiskalizacija", `InvoiceFiscalObserver`, fiskalna refundacija uz puni povrat. Isključeno zadano, neprovjereno na uređaju. Vidi [FISCALIZATION-RS-OFS.md](FISCALIZATION-RS-OFS.md), [ADR-0002](adr/0002-fiskalizacija-rs-ofs-outbox.md).
- Raniji RS/FBiH skeleti sa izmišljenim putanjama zamijenjeni; jurisdikcija: ručni izbor, inače grad iz geo liste, inače neodrediva (fail-closed).

## Zamjenjivi payment gateway (grana `feat/payment-gateways`, nespojeno)
- `PAYMENTS_DRIVER=manual|monri|stripe` (zadano `manual`, fail-closed) upravlja i pretplatom škole i online plaćanjem računa polaznika; interfejs `PaymentGateway`, `PaymentGatewayManager`, jedinstven model `subscription_payments` + idempotentan webhook, događaj `payment.confirmed`. Vidi [PAYMENTS.md](PAYMENTS.md).
- Ručno plaćanje pretplate: nalog sa pozivom na broj i podacima iz `LEGAL_COMPANY_*`, rok, podsjetnik (`payments:remind-subscriptions`), platformska stranica „Uplate pretplata“ sa akcijom „Označi plaćeno“ i audit zapisom.
## Rotacija e-pošte (grana `feat/mail-rotation`, nespojeno)
- `MAIL_MAILER=rotating`: rotacija besplatnih SMTP provajdera sa kvotama po satu/danu/mjesecu, rezervom za kritične poruke, circuit breakerom i trajnim agregatima (`mail_rotation_stats`, migracija 082); komande `mail:rotation:status` i `mail:rotation:check`; stranica "Pošta" u panelu Platforma. Preuzeto iz veterinar-saas, vidi [MAIL-ROTATION.md](MAIL-ROTATION.md).
- Oznake prioriteta na postojećim porukama (kod za potvrdu naloga i zahtjeve za brisanje/izvoz = kritično, obavijesti = normalno); Filament poruke za prijavu kodom i reset lozinke se označavaju kao kritične.

## Zatvaranje preostalih kodnih stavki (grana `feat/finish-all`, nespojeno)
- Gradske stranice `/autoskole/{grad}` za poznate gradove bez škola (prazno stanje, noindex, van sitemap-a) umjesto 404.
- `scripts/simulator-web-sync.sh`: kopira build web simulatora u `public/simulator`; `SimulatorClientFlowTest` (tok portal -> razmjena koda -> dodjele -> sesija iz klijentskog payload-a).
- Test prijevoda teme kroz admin formu; PHPStan baseline 491 -> 424; audit preostalih stavki u [tasks.md](../.specify/specs/001-competitive-parity/tasks.md).

## Usklađivanje servera i klijenata simulatora (grana `feat/close-final-2`, nespojeno)
- Katalog simulatora iz zajedničkog izvora: kopija `shared/` iz repoa simulatora (`database/simulator-catalog`, manifest sa commitom i SHA-256), 13 scenarija i ruleset v1 (23 tipa prekršaja); komande `simulator:catalog-import` i `simulator:catalog-load`.
- Verzionisanje kataloga (migracija 081): starija izdanja ostaju prihvatljiva za stare klijente i boduju se po svojim pravilima; škole sa v0 katalogom se podižu u mjestu.
- Server boduje po pravilima poslate verzije (kritičan prekršaj ili prag); prevodi za nove tipove prekršaja; portal predaje klijentu adresu API-ja.

## Zatvaranje kodnih stavki (grana `feat/close-final`, nespojeno)
- PHPStan: modul za učenje očišćen, `phpstan-baseline-learning.neon` obrisan; zajednički baseline manji za 174 linije.
- Preporuke simulatora vezane za teme učenja po slugu; "Nazad na temu" poslije kviza; kopiranje kursa na drugu kategoriju (oznaka [PROVJERA] na svakoj temi).
- Test "Moj dan" deterministički + test zone škole; testovi radnji panela učenja i roditeljskog pregleda sa simulatorom.
- 360 px provjera u headless Chromium-u (108 provjera), popravljen skrol na `/api-docs` i koracima kursa; screenshotovi u `marketing/screenshots/`.

## Talas 4 (grana `feat/wave4`, nespojeno)
- Rokovi: veza sa ispitom, ICS, obavijest skrbniku uz pristanak; obavijest instruktoru o polaznicima u riziku; opcioni dnevni podsjetnik za ponavljanje.
- Serije termina vožnje, ocjena vještina po terminu, serija dana, značke i rang lista pod pseudonimom (opt-in), udaljenost škola u imeniku bez provajdera mape; migracija 068 (četiri nove tabele, FORCE RLS); dvije nove API rute i parametri imenika u OpenAPI ugovoru.
- 360 px provjera proširena novim stranicama. Detalji: [tasks.md](../.specify/specs/001-competitive-parity/tasks.md) (W-01 do W-09).

## Modul za učenje (grana `feat/learning-module`, nespojeno)
- Kursevi, poglavlja i teme teorije sa blokovima (tekst, vlastiti crteži znakova i šema, "zapamti"), verzije i tok odobravanja (neobjavljeno dok stručnjak ne odobri), panel škole i platforme, početni paket od 12 tema (nacrt sa oznakama [PROVJERA]).
- Portal polaznika (napredak, preduslovi, kviz teme, preporuke "ponovi temu"), obavezne teme i izvještaj za školu, API za mobilnu aplikaciju (6 ruta u OpenAPI ugovoru); migracija 070 (6 novih tabela, FORCE RLS).
## Integracija simulatora i evidencija vožnje (grana `feat/simulator-integration`, nespojeno)
- API za simulator (`/simulator/v1`): jednokratni kod iz portala -> token samo za simulator; dodijeljeni scenariji sa pravilima; rezultat sesije idempotentno po `sessionId` sa serverskim bodovima i `passed`; kokpit stanica sa API ključem škole (`simulator:station`) i offline sinhronizacijom. Ugovor u OpenAPI-ju i `/api-docs`; v1 ugovor kopiran u repo simulatora (lokalna grana).
- Šest novih tabela (migracija 080, FORCE RLS): katalog scenarija, dodjele, sesije, prekršaji, vožnja u stvarnom autu (ocjene vještina, potpisi), evidencija pravog ispita (školska evidencija, ne službeni dokument).
- Panel: dodjele, rezultati po polazniku (grafikon, najčešći prekršaji, preporuke), vožnje, pravi ispiti, konzola kokpita; spremnost za ispit proširena simulatorom i vožnjom. Portal: web simulator u okviru sa CSP `frame-src`, moje sesije, preporuke, potvrda vožnje.
- Detalji i otvorene stavke: [spec](../.specify/specs/002-simulator-integration/spec.md), [tasks](../.specify/specs/002-simulator-integration/tasks.md).

## Pametne dorade TOP 5 (grana `feat/smart-top5`, nespojeno)
- Rokovi polaznika i podsjetnici (polaznik, škola), podsjetnici na rate i pregled dospjelih uplata.
- Školski dashboard, razmaknuto ponavljanje grešaka ("Za danas"), interni uslovi za ispit sa potpisom, indikator spremnosti za teorijski ispit; migracija 067 (tri nove tabele, FORCE RLS); tri nove API rute u OpenAPI ugovoru.
- Detalji i otvorene stavke: [tasks.md](../.specify/specs/001-competitive-parity/tasks.md) (S-01 do S-10).

## Preostali kodni zadaci (grana `feat/remaining-code-tasks`, nespojeno)
- Imenik: galerija škole (do 8 slika, ponovno kodiranje, RLS, javna ruta) i javne cijene (`show_public`); migracija 062.
- 360 px: popravljen vodoravni skrol u Practice panelu; skripta `scripts/check-360px.mjs`.
- Terminologija "termin" u preostalim bs/sr/mk/sl tekstovima i API poruci; `TerminologyTest`.
- CSV izvoz računa i uplata; `SchemaSnapshotTest` i dopuna `db/schema.sql`; `config/filesystems.php`.
- Razvrstavanje ne-kodnih stavki (odluka / podešavanje / treća strana) u [tasks.md](../.specify/specs/001-competitive-parity/tasks.md).

## Zatvaranje kodnih zadataka (grana `feature/close-code-tasks`, spojeno u PR #11)
- T-29: FORCE RLS na 20 starih tabela, politike sa NULLIF (prazna sesijska varijabla daje 0 redova, ne grešku); migracije 052-060.
- T-23: izvor, licenca i verzija banke pitanja, oznaka u portalu, CSV uvoz sve-ili-ništa; bez tvrdnje "službena pitanja".
- T-22: roditeljski pristup maloljetnom polazniku (read-only, token s istekom, pristanak, opoziv, audit); pravno nepotvrđeno.
- T-26: planovi, trial 30 dana, limiti i funkcije po planu, fail-closed na Free, stranica Plan i potrošnja, `plans:expire-trials`.
- T-27: portal "Računi i plaćanje", povrat cijele online uplate preko `RefundGateway` (Monri adapter baca `not_confirmed` dok API nije potvrđen); popravljen CSRF izuzetak za Monri callback i CSP `form-action` samo na stranici preusmjerenja.
- T-28: Telegram `/start` vezivanje i `/stop`, Viber webhook (potpis, opt-in, STOP) iza zastavica.
- Sedmična tabla po vozilima u svijetlom (amber) dizajnu. Makedonski ostaje na sistemskom fontu (ćirilični font nije dodan jer je main odlučio bez self-host fontova).
- Iz dental-saas: brisanje i izvoz naloga, marketinški pristanak, TOTP, API ključevi + OpenAPI dokumentacija, retention pregled; vidi [PORT-FROM-DENTAL.md](PORT-FROM-DENTAL.md) i [CLOSE-CODE-TASKS.md](CLOSE-CODE-TASKS.md).
- Hibridni dizajn: svijetli amber + putokaz navigacija, brzinomjer, traka puta, linija puta, dispečerske trake, vremenska traka sa linijom "sada", Barlow Condensed + Public Sans (+ Fira ćirilica), tamna tema asfalt + signalna žuta; vidi [DESIGN-VOZACKA.md](DESIGN-VOZACKA.md).
- Imenik: javni profil škole (opis, kontakt, radno vrijeme, migracija 061), oznaka "verifikovana škola" (platform admin), stranice `/autoskole/{grad}`, schema.org DrivingSchool, sitemap sa školama, teaser na naslovnoj.
- Poruke o ispitu idu samo uz marketinški pristanak (`PRIVACY_EXAM_MESSAGES_REQUIRE_CONSENT`, podrazumijevano uključeno).

## Vozačka: prvi dizajn vraćen + imenik sa rangiranjem (grana `feature/prvi-dizajn-direktorijum`)
- Vraćen prvi (svijetli, amber) dizajn javnih stranica, portala i panela uz naziv Vozačka; tamni "putokaz" stil i fontovi uklonjeni, PWA/OG slike ponovo iscrtane u prvom stilu.
- Javni imenik `/skole` sa rangiranjem: ocjene polaznika (samo polaznici sa odrađenim časom ili ispitom, jedna ocjena po polazniku), Bayesov prosjek za poredak, prolaznost praktičnog ispita (zadnjih 12 mjeseci, od 5 ispita), filteri grad/kategorija, profil škole `/skole/{id}`; JSON `/public/schools` vraća iste brojke.
- Migracija 051: `organizations.city`, `school_reviews` (RLS + javno čitanje objavljenih), funkcija `public_school_stats()`; moderacija ocjena u platform panelu.

## Vozačka: preimenovanje i redizajn (grana `feature/vozacka-brand-design`, nespojeno)
- Proizvod se zove Vozačka (vozacka.net): naslovi, meta/OG, PWA, ICS, e-mail potpis, PDF podnožje, config i demo podaci; pregled u [RENAME-VOZACKA.md](RENAME-VOZACKA.md).
- Konfiguracija za vozacka.net: kanonski host i 301 za www/stare hostove, `TRUSTED_HOSTS`, `robots.txt`, `sitemap.xml`, koraci u [DEPLOYMENT.md](DEPLOYMENT.md).
- Novi vizuelni identitet (put, znakovi, brzinomjer), wordmark, favicon, PWA i OG slike, Barlow Condensed + Public Sans; vidi [DESIGN-VOZACKA.md](DESIGN-VOZACKA.md).
- Statusi kao znakovi, traka puta i brzinomjer u portalu, vremenska traka u `/instruktor`, dispečerska tabla u pregledu dana, HTML imenik škola na `/skole`.

## Paritet s konkurencijom, kod (grana `feature/competitive-parity-code`, nespojeno)
- Zaštita od dvostruke registracije listenera/observera (test; nema `app/Listeners`, observeri se registruju jednom).
- Samozakazivanje termina vožnje po slobodnim terminima: raspoloživost instruktora, vozila po kategoriji i registraciji, pravila škole (najava, horizont, rok otkaza/pomjeranja, limit, minute paketa, opciono odobravanje osoblja), lista čekanja, advisory lock + `EXCLUDE USING gist` protiv preklapanja.
- Poruke: SMS (Infobip), Viber, Telegram iza zastavica, fail-closed bez ključeva, opt-in/opt-out evidencija, dnevnik poruka, podsjetnici na termin vožnje, ispit i predavanje (`reminders:send`).
- Interne evidencije po BiH Pravilniku (Sl. glasnik BiH 46/12 i izmjene): matična knjiga (čl. 29, polja a-h), dnevnik teorijske nastave (čl. 15, Prilog 6), dnevnik rada instruktora (čl. 16, Prilog 7); PDF A4 i CSV; oznaka NEPOTVRĐENO/INTERNO dok nadležni organ ne odluči o elektronskom vođenju (čl. 31 st. 2); šablon po državi (BiH, ostale prazan okvir). Nisu službeni obrasci; pravno nepotvrđeno.
- Instruktorski pogled `/instruktor` (moj dan/sedmica, prisustvo, bilješke, km, evidencija održanog termina, PWA manifest); instruktor vidi samo svoje (global scope + policy).
- Izvještaj prolaznosti (tip ispita, kategorija, instruktor, mjesečni trend, nedolasci) s CSV izvozom.
- Vozila: evidencija servisa i goriva s troškom, tehnički i osiguranje, servis po datumu i km, upozorenja na dnevnom pregledu i dnevni e-mail (iza zastavice), izvještaj troška po vozilu.
- Online naplata (Monri) iza zastavice: namjera plaćanja, potpisani idempotentan callback, provjera iznosa i valute; potpis nepotvrđen prema sandboxu.
- Migracije 046-050 (sve nove tenant tabele imaju RLS + FORCE RLS), `TenantTablesRlsTest`, `dompdf/dompdf`.
- Otvoreno: vidi T-20, T-22, T-23, T-26 do T-29 u [tasks.md](../.specify/specs/001-competitive-parity/tasks.md).

## PR #3 — Deploy i demo (spojeno 2026-12-10)
- Servisi u `docker-compose.prod.yml` imaju prefiks `autoskola-` (zajednička Coolify mreža).
- `STAFF_MFA_REQUIRED` se čita iz okruženja.
- Uputstvo za Coolify i demo: [deploy-coolify.md](deploy-coolify.md).

## PR #2 — Brend i lokalizacija (spojeno 2026-12-10)
- Brend: logotip (volan), favicon, PWA ikone, dizajn tokeni.
- Redizajn landing stranice i portala polaznika; Filament tema za Practice i Platform panel.
- Srpska latinica kao podrazumijevani jezik, `APP_LOCALE` u env primjerima.

## PR #1 — Produkcijska spremnost (spojeno 2026-12-09)
- GitHub Actions CI (Composer audit, Pint, PHPStan, PHPUnit, gitleaks), Larastan s baselinom.
- Pooštrena autentikacija, API tokeni i tenant izolacija; e-mail MFA za osoblje.
- Fiskalizacijski sloj koji je fail-closed (`enabled=false` do ovjere) i cjenovnik s neutralnom stavkom.
- `deploy:check` release gate i dokumentacija deploya.
- ICS kalendar polaznika, planovi rata, PWA manifest, termin "termin" u korisničkom tekstu.

## Spec-kit (ova grana)
- Uvedena struktura `.specify/` sa specifikacijom 001 (paritet s konkurencijom). Vidi [konkurencija.md](konkurencija.md).
