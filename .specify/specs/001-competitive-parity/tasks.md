# Zadaci 001: Paritet s konkurencijom

Zahtjevi: [spec.md](spec.md). Plan: [plan.md](plan.md). Vlasnik: **K** = kod (AI/inženjer), **Č** = čovjek (Željko/operativa), **T** = treća strana (advokat, provajder). Trud u radnim danima, grubo. Status: `[ ]` slobodno, `[x]` završeno i verifikovano.

| ID | Faza | Opis | Trud | Vlasnik | Kriterij | Status |
|---|---|---|---|---|---|---|
| T-01 | P0 | Ukloniti iz javnog teksta fiskalizaciju, službenu matičnu knjigu i samozakazivanje + test | 0,5 | K | Test prolazi na 6 jezika | [x] |
| T-02 | P0 | Forma vozila: servis, gorivo, registracija | 1 | K | Kreiranje i izmjena sa svim poljima, test | [x] |
| T-03 | P0 | Upozorenje 30 dana prije isteka registracije | 0,5 | K | Test granice (30. dan da, 31. ne) | [x] |
| T-04 | P0 | Ispraviti nalaze Codex pregleda PR #1-#3 | 0,5 | K | docs/CODEX_REVIEW_2026-12.md | [x] |
| Z1 | P0 | Riješiti GitHub Billing, CI zelen | 0,5-2 | Č, zatim K | CI zelen na `main` | [ ] |
| Z2 | P0 | Coolify, domen, TLS, managed PG/Redis, backup + restore, monitor, Sentry | 3-4 | Č | `/health` 200, restore uspješan | [ ] |
| Z3 | P0 | E-mail provider, Infobip SMS, zahtjevi za Viber/WhatsApp | 1 + čekanje | Č + T | Test poruke stižu | [ ] |
| Z4 | P0 | Advokat: uvjeti, privatnost, DPA, pravilnik (čl. 29, 15, 16, 31/2) | 2-5 kal. | T | Pisani odgovor | [ ] |
| T-10 | P1 | Samozakazivanje po slobodnim terminima | 8 | K | Slobodan termin se potvrđuje bez odobrenja, bez preklapanja | [x] kod i testovi (`SelfBookingTest`); odobravanje osoblja je opcija škole; ostaje pregled UI-a u pilotu |
| T-11 | P1 | SMS podsjetnici | 4 | K + T | Poruka stiže, opt-out radi | [~] kod gotov (Infobip SMS, Viber, Telegram adapteri iza zastavica, opt-in, scheduler, `MessagingTest`); stvarna dostava čeka Z3 (nalozi, DPA, sender ID) |
| T-12 | P1 | Instruktorski pogled | 7 | K | Instruktor vidi samo svoje termine | [x] `/instruktor` (PWA manifest), scope + policy + `InstructorViewTest` |
| T-13 | P1 | Izvještaj prolaznosti | 3 | K | Po periodu, kategoriji, instruktoru; CSV | [x] `PassRateTest` |
| T-14 | P1 | Servis i gorivo po vozilu (evidencija, izvještaj) | 4 | K | Trošak po vozilu i periodu | [x] evidencija, upozorenja (registracija, tehnički, osiguranje, servis po datumu i km), dnevni pregled, dnevni e-mail iza zastavice, izvještaj troška (`FleetTest`) |
| T-15 | P1 | Dnevnici prema pravilniku | 5 | K | Nakon Z4; acceptance po pravilniku | [~] kod gotov (čl. 15/16, Prilozi 6 i 7, PDF A4 + CSV, oznaka NEPOTVRĐENO/INTERNO); pravna potvrda (Z4) otvorena |
| T-16 | P1 | Matična knjiga prema pravilniku | 4 | K | Nakon Z4; ne tvrditi službenost bez odluke organa (čl. 31/2) | [~] polja a-h (čl. 29), PDF/CSV, interni izlaz; pravna potvrda (Z4) otvorena |
| T-17 | P1 | Pilot u 2-3 škole u BiH | — | Č | Škole rade tok od upisa do ispita | [ ] |
| T-20 | P2 | Online naplata uz povrat (Monri, Z7) | 10 | K + T | Dupli callback = jedna uplata | [~] gateway, namjera plaćanja, potpisani idempotentan callback, fake test (`MonriTest`), isključeno bez kredencijala. OTVORENO: portalska stranica "Plati online" (forma preusmjerenja), povrat (refund), provjera potpisa prema Monri sandboxu, merchant ugovor (Z7); ~4 d |
| T-21 | P2 | Fiskalizacija jedne jurisdikcije (Z5) | 15+ | K + T | Ovjera kod servisera | [ ] |
| T-22 | P2 | Roditeljski pristup | 5 | K | Roditelj vidi napredak maloljetnika | [~] kod gotov: `guardian_links` (RLS), pristanak, token s istekom (SHA-256), read-only `/roditelj/{token}`, opoziv, prestanak punoljetstvom, audit, `GuardianAccessTest`. OTVORENO: pravni osnov i granica punoljetstva po državi (Z4) |
| T-23 | P2 | Banka pitanja: izvor i pravni osnov | 8 | K + T | Polje izvora/licence obavezno | [~] kod gotov: polja izvora/licence/verzije (migr. 053), oznaka u portalu, CSV uvoz sve-ili-ništa (`QuestionBankSourceTest`). OTVORENO: pravni osnov za sadržaj pitanja (T) |
| T-24 | P2 | Obrasci HR/Srbija/SI/MK nakon pravnog pregleda | — | T + K | Pregled po državi | [ ] |
| T-25 | P2 | Odluka o regionalnim integracijama (npr. Tuzla) | — | Č | Zapisana odluka | [ ] |
| T-26 | P2 | SaaS planovi, trial i limiti (`EntitlementService`, fail-closed, po uzoru na termini-saas) | 4 | K | Škola bez plana ne dobija plaćene module; trial istječe | [~] kod gotov: `config/plans.php`, `EntitlementService` (fail-closed na Free), trial 30 dana, limiti, stranica Plan i potrošnja, admin izbor plana, `plans:expire-trials` (`EntitlementTest`). OTVORENO: cijene i pragovi (vlasnik), automatska naplata pretplate (iza `PLANS_SELF_SERVE_BILLING`, nije implementirana) |
| T-27 | P2 | Portal: stranica za online uplatu računa i rata (Monri forma), pregled računa polaznika | 3 | K | Polaznik plaća fakturu/ratu, dupli callback = jedna uplata | [~] kod gotov: portal `/student/racuni` (pregled, rate, "Plati online"), povrat cijele uplate preko `RefundGateway` (fake + Monri koji baca `not_confirmed`), `payment_refunds` (RLS), ispravljen CSRF izuzetak za callback (`PayOnlineAndRefundTest`). OTVORENO: Monri dokumentacija povrata i sandbox potvrda potpisa (Z7) |
| T-28 | P2 | Obavijest o oslobođenom terminu i podsjetnici: opt-in stranica u portalu za SMS/Viber/Telegram je dodana na stranicu zakazivanja; webhook za Telegram `/start` i Viber subscriber ID | 2 | K + T | Polaznik se sam prijavljuje preko bota | [~] kod gotov: Telegram `/start` vezivanje i `/stop`, Viber webhook (HMAC potpis, `conversation_started`, STOP), jednokratni kodovi 15 min, iza zastavica (`BotLinkingWebhookTest`). OTVORENO: bot token, Viber nalog i potvrda prema živim servisima (Z3) |
| T-29 | P1 | FORCE ROW LEVEL SECURITY na starim tabelama (instructors, students, lessons, ...) | 1 | K | `TenantTablesRlsTest` bez liste izuzetaka | [x] migracija 051: FORCE RLS na 20 starih tabela, politike s NULLIF, `TenantTablesRlsTest` bez liste izuzetaka + test pod ograničenom ulogom. Preporuka: provjeriti deploy/seed pod nesuperuser ulogom |

## Dodatno zatvoreno u grani `close-code-tasks` (kod)

| ID | Opis | Status |
|---|---|---|
| D-01 | Sedmična dispečerska tabla po vozilima (`/practice/sedmica-vozila`) | [x] `VehicleWeekBoardTest` |
| D-02 | Ćirilični display font za makedonski | [-] Ne radi se: vlasnik je vratio prvi dizajn bez self-host fontova (PR #9); makedonski koristi sistemski font |
| B1 | Brisanje i izvoz naloga polaznika (grace period, anonimizacija, javna veza) | [~] kod gotov (`AccountPrivacyTest`); rokovi i obaveza čuvanja nepotvrđeni (Z4) |
| B2 | Marketinški pristanak; poruke o ispitu samo uz pristanak | [~] kod gotov; tekst pristanka i osnov nepotvrđeni |
| B3 | TOTP za osoblje, recovery kodovi, politika za vlasnika | [x] kod (`StaffTotpTest`); politika iza `OWNER_TOTP_REQUIRED` |
| B4 | API ključevi po školi + javna API dokumentacija iz OpenAPI | [x] kod (`ApiKeyTest`) |
| B5 | Retention pregled i admin stranica (bez brisanja) | [~] kod gotov (`RetentionReportTest`); rokovi su placeholderi (Z4) |

## Dodatno zatvoreno u grani `feat/remaining-code-tasks` (kod)

| ID | Opis | Status |
|---|---|---|
| D-03 | Galerija škole u javnom imeniku (`school_gallery_images`, RLS + FORCE + javna SELECT politika, GD ponovno kodiranje bez EXIF-a, najviše 8 slika, 5 MB, javna ruta samo za aktivne škole, upravljanje u Profilu škole, audit) | [x] `GalleryAndPricesTest` |
| D-04 | Javne cijene u imeniku: stavka cjenovnika se objavljuje samo uz `show_public` (politika `price_items_public_read`), prikaz na profilu škole | [x] `GalleryAndPricesTest`; cijene su informativne, škola potvrđuje iznos |
| D-05 | Provjera 360 px: izmjereno headless Chrome-om (javne stranice, portal, panel, svijetla i tamna tema); popravljen vodoravni skrol u panelu (lista termina, vozila, sedmična tabla, cjenovnik) | [x] `scripts/check-360px.mjs`, `PanelMobileCssTest`; stranice iza prijave koje nisu u demo toku (npr. `/instruktor` kao instruktor) nisu mjerene |
| D-06 | Terminologija: "termin" umjesto "čas/lekcija" u bs/sr/hr/mk/sl tekstu i API poruci; izuzetak `registers.php` (nazivi iz Pravilnika) | [x] `TerminologyTest` |
| D-07 | CSV izvoz računa i uplata po godini za knjigovodstvo (pravo `BillingRead`, audit `finance.exported`, zaštita od formula injectiona) | [x] `FinanceExportTest` |
| D-08 | Provjera odstupanja `db/schema.sql` od migracija (T702); dopunjene 6 tabela koje su nedostajale | [x] `SchemaSnapshotTest` |
| D-09 | `config/filesystems.php` (privatni `local` disk; ranije fajl nije postojao pa `Storage` nije imao konfigurisan disk) | [x] pokriveno testom galerije |

## Razvrstavanje preostalog (nije kod)

Odluka = vlasnik odlučuje; Podešavanje = čovjek radi operativno/konfiguraciju; Treća strana = advokat, provajder, serviser, regulator.

| Stavka | Razvrstavanje | Šta tačno |
|---|---|---|
| Z1 GitHub Billing, CI zelen | Podešavanje | Riješiti billing, pokrenuti CI (lokalni Docker rezultati nisu zamjena) |
| Z2 Coolify, domen, TLS, managed PG/Redis, backup/restore, monitor, Sentry | Podešavanje | Domen `vozacka.net`, DNS, restore drill (T704) |
| Z3 e-mail, Infobip SMS, Viber, WhatsApp, Telegram bot (T-11, T-28) | Podešavanje + Treća strana | Nalozi, sender ID, DPA, odobrenja Viber/WhatsApp |
| Z4 advokat (T-15, T-16, T-22, T-23, B1, B2, B5, T504) | Treća strana | Pisani odgovor; zatim `LEGAL_REVIEWED=true` |
| T-17 pilot u 2-3 škole | Podešavanje | Operativa |
| T-20/T-27 Monri sandbox, povrat, merchant ugovor (Z7) | Treća strana | Dokumentacija povrata i potvrda potpisa |
| T-21 fiskalizacija (Z5) | Treća strana + Odluka | Prva jurisdikcija, serviser, ovjera |
| T-24 obrasci HR/RS/SI/MK | Treća strana | Pravni pregled po državi |
| T-25 regionalne integracije (Tuzla) | Odluka | Zapisati odluku |
| T-26 cijene i pragovi planova; automatska naplata pretplate | Odluka + Treća strana | Cijene (vlasnik), provajder naplate |
| Z6 Play Console / mobilna aplikacija (T502) | Odluka + Podešavanje | PWA je isporučen; Flutter je zasebna odluka |
| T705 pentest | Treća strana | Eksterni pentest i remedijacija |
| Vizuelni pregled u pravom preglednik na uređaju, pristupačnost (axe/Lighthouse) | Podešavanje | Ručna provjera vlasnika; 360 px je izmjeren samo headless Chrome-om |

## Dodatno u grani `feat/competitor-tests-directory` (kod)

Analiza konkurencije: `VOZACKA-KONKURENCIJA-TESTOVI-2026-12.md` (izvan repoa). Sadržaj pitanja i podaci o školama NISU uvezeni (vidi Razvrstavanje).

| ID | Opis | Status |
|---|---|---|
| C-01 | Režimi testa: ispit (vrijeme + prag iz postavki banke), vježba po oblasti, 10 nasumičnih, moje greške; provjera odgovora uz objašnjenje; neobjavljena pitanja se nikad ne koriste (migr. 063) | [x] `PracticeModesTest` |
| C-02 | Statistika napretka polaznika (prosjek, trend, tačnost po oblasti, pitanja s greškom) | [x] `ProgressStats`, `PracticeModesTest` |
| C-03 | Banka pitanja: CSV/JSON uvoz i izvoz (isti format), serije uvoza, verzija banke, polje slike (samo vlastite), `legal_review` interna oznaka, bez source URL polja i bez javnog prikaza izvora | [x] `QuestionBankToolsTest` |
| C-04 | Skidanje pitanja iz objave (pojedinačno, grupno, po seriji uvoza), reverzibilno, s audit zapisom; javna forma "Prijavi sadržaj" -> pregled u platformi | [x] `QuestionBankToolsTest`, `DiscoveryAndClaimsTest` |
| C-05 | Originalna serija pitanja `original-v1` (nacrt, ceka strucni pregled): `questions:import-seed {path} --bank= --label= --draft` kroz `QuestionImporter`, filter "Ceka strucni pregled" + akcija "Odobri objavu" po pitanju i po seriji (admin) | [x] `QuestionSeedImportTest`. OTVORENO: pregled licenciranog instruktora prije objave; vanjska pitanja samo iz fajla/izvoza koji dobije vlasnik proizvoda od vlasnika sadrzaja |
| C-05 | Javni demo test (5 vlastitih primjera, oznaka DEMO), rezultat iza besplatne registracije, token (SHA-256) bez ličnih podataka, vezivanje za nalog, marketing zasebno i neoznačeno, brisanje anonimnih nakon 30 dana, konverzija iz audita (`demo:prune --stats`) | [x] `DemoTestTest`. Verifikacija e-maila je zatvorena u D-11. OTVORENO: uvjeti/obavijest o privatnosti za registraciju (Z4) |
| C-06 | Imenik: pretraga po nazivu, filter najviše cijene, poredak po cijeni, "cijene od", SEO stranice po gradu (title, description, canonical, ItemList) | [x] `DiscoveryAndClaimsTest`. Mapa/udaljenost: NE (nema koordinata/provajdera) |
| C-07 | Neprezeti profili škola (javni, minimalni, označeni "nije verifikovano"), zahtjev za preuzimanje (ručna provjera, odobrenje veže organizaciju), uklanjanje odmah bez prepreka, ispravka, CSV uvoz profila u platformi, nijedna automatska poruka (migr. 064, FORCE RLS) | [x] `DiscoveryAndClaimsTest`. Podaci o školama nisu uvezeni |

Nove tabele (sve FORCE RLS): `question_import_batches` (tenant), `demo_attempts`, `directory_profiles`, `profile_claims`, `profile_removal_requests`, `content_reports` (globalne, politike po obrascu javne forme / `platform_operations`).

Razvrstavanje (nije kod): pravni osnov i uvjeti za pitanja iz zvaničnog kataloga (mo.ks.gov.ba nije bio dostupan, HTTP 503) = Treća strana; izvor podataka o školama BiH i pravni osnov (zaštita podataka, prava baze podataka) = Odluka; outreach školama = ručno, Odluka vlasnika; verifikacija e-maila za demo registracije i 360 px provjera novih stranica su zatvoreni kodom u grani `feat/finish-images-and-rest` (D-11, D-13).

## Dodatno u grani `feat/finish-images-and-rest` (kod)

| ID | Opis | Status |
|---|---|---|
| D-10 | 14 vlastitih SVG slika za pitanja seeda `original-v1` (`public/img/questions/znak-*.svg`, 512x512, bez fontova i vanjskih veza); `App\Support\SafeSvg` (bijela lista elemenata/atributa, bez script/style/foreignObject/vanjskih veza); `questions:import-seed` kopira slike iz `images/` pored seeda ili `--images=` (samo sigurne), upozorava na nedostajuće; prikaz u testu i demo testu provjeren | [x] `QuestionSeedImportTest`, `SafeSvgTest`, `PracticeModesTest`. Slike je nacrtao AI po opisu pitanja i opšte poznatim oblicima; OTVORENO: stručni pregled usklađenosti s važećim znakovima (npr. znak "slijepa ulica") prije objave pitanja |
| D-11 | E-mail verifikacija naloga iz demo registracije: `users.email_verified_at` i `email_verification_pending` (migr. 065), potpisana veza 48 h vezana za adresu, ograničenje slanja 3/h, rezultat se otvara tek poslije potvrde; nalozi koje otvara škola se ne diraju; audit `demo_test.email_verified` | [x] `DemoEmailVerificationTest`. Mail provajder (Z3) je potreban za stvarnu dostavu |
| D-12 | Opcije banke, zadano isključene: više tačnih odgovora u pitanju (uvoz `correct = a,c`, tačno samo cijeli skup) i težinsko bodovanje (`questions.points` 1-5, prag po težini); migr. 066; portal (checkboxovi, provjera, rezultat), API (`option_ids`), uvoz/izvoz (`points`) | [x] `MultiAnswerWeightedTest` |
| D-13 | Provjera 360 px: imenik (pretraga, filter cijene, poredak, grad, profil, preuzimanje, uklanjanje), prijava sadržaja, demo test kroz cijeli tok, pokušaj testa (ispit i vježba), banke i pitanja u panelu; svijetla i tamna tema, bez vodoravnog skrola; popravljeno skupljanje radio/checkbox kontrole uz dug tekst | [x] `scripts/check-360px.mjs`; ostaje ručni pregled na uređaju |
| D-14 | Javni imenik škola (`GET /public/schools`) dodat u OpenAPI ugovor i `/api-docs`; test usklađenosti obuhvata i tu rutu | [x] `ApiKeyTest`. Javni API test banke NIJE dodat: pitanja su iza prijave polaznika, a demo rezultat iza registracije; mobilna aplikacija (Z6) je odluka |
