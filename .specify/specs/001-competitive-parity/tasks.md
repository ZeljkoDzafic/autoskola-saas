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
| T-20 | P2 | Online naplata uz povrat (Monri, Z7) | 10 | K + T | Dupli callback = jedna uplata | [~] gateway, namjera plaćanja, potpisani idempotentan callback, fake test (`MonriTest`), isključeno bez kredencijala. portalska stranica "Plati online" i povrat cijele uplate su urađeni u T-27. OTVORENO (treća strana, Z7): provjera potpisa prema Monri sandboxu, dokumentacija povrata, merchant ugovor |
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

## Dodatno u grani `feat/smart-top5` (kod; izvor: PAMETNE-DORADE-2026-12, Vozačka, TOP 5)

Svi pragovi i rokovi su konfigurabilni (`config/reminders.php`, `config/training.php`, postavke škole); ništa nije hardkodirano kao službeni propis. Nove tabele (sve FORCE RLS + politika, test izolacije): `student_deadlines`, `student_question_state`, `exam_requirement_settings` (migr. 067, `db/schema.sql` sekcija 67).

| ID | Opis | Status |
|---|---|---|
| S-01 | Rokovi polaznika (`student_deadlines`: tip iz konfiguracije, datum, bilješka bez zdravstvenih podataka, riješeno); stanje izvedeno iz datuma (`DeadlineService`), lista "ističe uskoro" u panelu, prikaz u portalu i API `GET /public/student/deadlines`; izvoz i brisanje naloga ih obuhvataju | [x] `StudentDeadlinesTest` |
| S-02 | Podsjetnici na rokove: neutralna poruka bez tipa roka (osjetljivi tipovi se ne imenuju), po jedan za najmanji prozor (7 pa 1 dan), dedupe, dnevni satni prozor, kroz `StudentMessenger` (kanali + pristanci); dnevni e-mail školskim adminima (`deadlines:notify`, iza `DEADLINE_ALERTS_ENABLED`, jednom po stanju soon/expired) | [x] `StudentDeadlinesTest`. Stvarna dostava traži Z3 |
| S-03 | Podsjetnici na rate: 3 dana prije i 1 dan poslije dospijeća (konfigurabilno), bez iznosa i broja računa, link na `/student/racuni`, dedupe po stavci/datumu/prozoru, staje poslije `overdue_notice_max_days`; radi i bez online plaćanja | [x] `InstallmentRemindersTest` |
| S-04 | Pregled "Dospjele uplate" u panelu po polazniku (zbir po valuti, najstarije kašnjenje); stanje iz datuma rata i potvrđenih uplata (`OverdueReport`) | [x] `InstallmentRemindersTest` |
| S-05 | Školski dashboard "Pregled škole": prolaznost, slabe oblasti cijele škole, najteža pitanja, polaznici bez vježbe 14+ dana (uz najbliži teorijski ispit), pad rezultata, popunjenost termina (zakazano / dostupnost instruktora); minimalni uzorci; bez automatskih odluka; nije dostupno instruktoru ograničenom na svoje | [x] `SchoolDashboardTest`. Obavijest instruktoru o polaznicima u riziku: vidi W-02 |
| S-06 | Razmaknuto ponavljanje pogrešnih pitanja (Leitner, `student_question_state`): kutije 1-5 sa razmacima 1/3/7/14/30 dana, tačan odgovor naprijed, pogrešan na početak, "savladano" od kutije 4; režim testa "Za danas" (`due`, najviše 20), popunjavanje iz istorije grešaka, "savladano X od Y" u portalu, API `GET /public/student/review`; radi i s malom bankom | [x] `SpacedRepetitionTest`. Opcioni dnevni podsjetnik: vidi W-03 |
| S-07 | Praćenje sati i uslova za ispit: postavke škole po kategoriji (vožnja min, teorija sati, simulator min, položeni probni testovi, potpis), stanje po upisu, potpis/oznaka "uslovi interno ispunjeni" sa auditom, stranica "Spremnost za ispit", prikaz u portalu; označeno kao interni uslov škole, ne službeni propis | [x] `ExamRequirementsTest`. Vrijednosti traže pravnu provjeru (unosi ih škola) |
| S-08 | Indikator spremnosti za teorijski ispit: tri uslova (prosjek zadnjih ispitnih pokušaja >= prag banke + margina, nijedna oblast ispod praga, pokrivenost banke), ishod Spremno/Skoro/Treba vježbe/Nema dovoljno podataka sa razlozima, "procjena na osnovu vježbi, ne garancija ispita"; portal, instruktorski pogled, panel, API `GET /public/student/exam-readiness` | [x] `ExamReadinessTest`. OTVORENO: kalibracija pragova prema stvarnoj prolaznosti škole |
| S-09 | OpenAPI: tri nove rute polaznika (tag `student`) u ugovoru i servisiranoj kopiji; test usklađenosti proširen; API početak testa prima `mode` i `area` | [x] `ApiKeyTest` |
| S-10 | Veza roka sa konkretnim ispitom (`student_deadlines.exam_id`: datum prati ispit, održan ispit zatvara rok), ICS za rokove (cjelodnevni događaji u kalendaru polaznika; osjetljivi tip se ne imenuje; rok vezan za ispit se ne duplira), obavijest skrbniku maloljetnika (e-pošta, samo uz pristanak `guardian_links.notify_deadlines` zabilježen pri izdavanju veze, neutralna poruka, jednom po roku i datumu, iza `DEADLINE_GUARDIAN_EMAILS_ENABLED`) | [x] `DeadlineExamGuardianTest`. Stvarna dostava traži Z3; pravni osnov obavijesti skrbniku traži Z4 |

Razvrstavanje (nije kod): rokovi i minimumi sati po državi/entitetu = pravna provjera (Z4); retencija ljekarskog uvjerenja i obavijest o privatnosti za profilisanje polaznika = Z4; ton i učestalost opomena za dug = advokat; vrijednost učenja zavisi od banke pitanja i njenog pravnog osnova (T-23).

## Dodatno u grani `feat/wave4` (kod; izvor: PAMETNE-DORADE-2026-12 prijedlozi 7-9 i ostatak TOP 5, VOZACKA-KONKURENCIJA-TESTOVI)

Nove tabele (sve FORCE RLS + politika + test izolacije): `instructor_risk_notices`, `lesson_series`, `lesson_skill_ratings`, `leaderboard_participants`; nove kolone `student_deadlines.exam_id/guardian_notified_at`, `guardian_links.notify_deadlines`, `students.review_reminder_opt_in`, `lessons.series_id`, `organizations.latitude/longitude` (migr. 068, `db/schema.sql` sekcija 68). Tekstovi u 6 jezika (`lang/*/wave4.php`).

| ID | Opis | Status |
|---|---|---|
| W-01 | Serije termina vožnje (prijedlog 7): `LessonSeriesService` + stranica "Serije termina" u panelu; sedmični termini na izabrane dane, provjera instruktora/vozila/polaznika/ispita/predavanja pod istim advisory lock-om kao `SaveClass` (+ DB exclusion), preskočeni termini u izvještaju, serija staje kad se potroši paket minuta, otkazivanje preostalih termina serije, audit | [x] `LessonSeriesTest`. ICS polaznika već uključuje nove termine |
| W-02 | Obavijest instruktoru o njegovim polaznicima u riziku (bez vježbe 14+ dana ili pad rezultata; isti pragovi kao dashboard), e-pošta sedmično (`instructors:notify-risk`, iza `INSTRUCTOR_RISK_ALERTS_ENABLED`), isti polaznik najviše jednom u 14 dana; informacija za razgovor, ne odluka | [x] `InstructorRiskAndReviewReminderTest`. Stvarna dostava traži Z3; obavijest o privatnosti za profilisanje (Z4) |
| W-03 | Opcioni dnevni podsjetnik za ponavljanje: uključuje polaznik sam (portal, audit), samo kad ima pitanja na redu, neutralna poruka, jedan dnevno, kroz `StudentMessenger` (kanali i pristanci) | [x] `InstructorRiskAndReviewReminderTest` |
| W-04 | Ocjena vještina po terminu (prijedlog 8): fiksna lista vještina po kategoriji u `config/training.php` (8 za B), instruktor ocjenjuje u `/instruktor` (0 nije počeo, 1 uči, 2 samostalno), mapa u portalu `/student/vjestine`, roditeljskom pregledu i API `GET /public/student/skills`; interna evidencija, ne službena | [x] `SkillsLeaderboardDirectoryTest`. Listu vještina treba potvrditi instruktori/škola |
| W-05 | Serija dana, značke i sedmična rang lista pod pseudonimom (prijedlog 9): serija i značke su lični; rang lista je opt-in, pseudonim bez imena, prikaz tek od 10 učesnika (konfigurabilno), samo vrh i vlastito mjesto, izlazak briše pseudonim; maloljetnici ne učestvuju (`LEADERBOARD_ALLOW_MINORS`, odluka); API `GET /public/student/leaderboard` | [x] `SkillsLeaderboardDirectoryTest`. Odluka o maloljetnicima i pravni pregled (Z4) otvoreni |
| W-06 | Imenik: udaljenost bez provajdera mape (opcione koordinate škole u profilu, `near_lat/near_lng` iz preglednika samo na klik i bez čuvanja, haversine, poredak "Najbliže meni", veza na OpenStreetMap tek na klik); OpenAPI ugovor (izvor i servirana kopija) | [x] `SkillsLeaderboardDirectoryTest`, `ApiKeyTest`. Koordinate škola nisu uvezene (unosi ih škola) |
| W-07 | Provjera 360 px: nove stranice dodate u `scripts/check-360px.mjs` (vještine, rang lista, serije termina, imenik uz udaljenost); skripta pokrenuta na demo podacima u headless Chrome-u | [x] vidi rezultat u dnevniku izmjena; ručni pregled na uređaju ostaje |
| W-08 | Težinsko bodovanje po kategoriji, recenzije škola | [x] već postoje (D-12 `questions.points` + prag po težini; `school_reviews` sa moderacijom, `SchoolReview`, Bayesov prosjek u imeniku); nije dupliran kod |
| W-09 | Offline vježba u PWA (prijedlog 10) | [ ] odgođeno: traži pravni osnov za sadržaj pitanja (T-23); 165 originalnih nacrta pitanja ostaju neobjavljena do stručnog pregleda, vanjska polovina banke čeka fajl |

Razvrstavanje (nije kod): odluka o maloljetnicima na rang listi i granica punoljetstva = Odluka + Z4; pravni osnov obavijesti skrbniku i obavijest o profilisanju = Z4; lista vještina po kategoriji = instruktori/škola; koordinate škola = škole ili Odluka o izvoru; mail provajder za sve e-poruke = Z3; stručni pregled pitanja = Treća strana.
## Dodatno u grani `feat/learning-module` (kod; spec: `.specify/specs/002-learning-module`)

Nove tabele (sve FORCE RLS + politika, test izolacije): `learning_courses`, `learning_chapters`, `learning_lessons`, `learning_lesson_revisions`, `learning_progress`, `learning_assignments` (migr. 070, `db/schema.sql` sekcija 70).

| ID | Opis | Status |
|---|---|---|
| L-01 | Kursevi po kategoriji, poglavlja, teme sa blokovima, redoslijed i preduslovi, verzije sa historijom, status nacrt → čeka pregled → stručno pregledano → objavljeno (+ arhivirano), blokada oznakom [PROVJERA], prijevodi po jeziku, audit | [x] `LearningContentTest` |
| L-02 | Panel (Practice): kursevi, teme (Builder blokova, SafeSvg), pregled, radnje odobravanja, kopiranje početnog paketa u školu; panel platforme: pregled i odobravanje paketa | [x] `LearningPanelTest` |
| L-03 | Početni paket: 12 tema kategorije B (znakovi po grupama, prvenstvo, raskrsnice/kružni tok/semafor/ovlašćeno lice, brzina i zaustavni put, preticanje, parkiranje, vozač i vozilo, odgovornost, prva pomoć, ekološka vožnja), 24 vlastita crteža; sve nacrt sa [PROVJERA] | [x] ucitavanje i idempotentnost; OTVORENO: stručni pregled teksta i crteža po državi/entitetu/kantonu prije objave |
| L-04 | Portal polaznika: kursevi, napredak po temi, nastavak, preporuke "ponovi temu", kviz teme (probni test u režimu vježbe), vježba iz iste oblasti, placeholder simulatora iza zastavice | [x] `LearningPortalTest` |
| L-05 | Škola: obavezne teme (rok), izvještaj napretka po polazniku, CSV | [x] `LearningPanelTest` |
| L-06 | API (Sanctum, polaznik): kursevi, kurs, tema, napredak, upis napretka, pokretanje kviza; OpenAPI izvor i servirana kopija, test usklađenosti obuhvata rute | [x] `LearningApiTest`, `ApiKeyTest` |
| L-07 | Privatnost: izvoz i brisanje naloga obuhvataju napredak i dodjele | [x] `LearningPanelTest` |
| L-08 | Prijevodi sadržaja (osim UI) i kopiranje paketa na druge kategorije (A, C...), veza sa stvarnim scenarijima web simulatora | [x] kod: kopiranje kursa na drugu kategoriju (`app/Domain/Learning/CourseCloner.php`, radnja "Kopiraj na drugu kategoriju", svaka tema [PROVJERA], `LearningPanelActionsTest`); admin UI za prijevode po jeziku za kurs i temu (`LearningCourseResource`, `LearningLessonResource`, kartice jezika; sačuvanje i čitanje pokriva `LearningPanelActionsTest::test_translations_are_edited_per_topic...`, API `?lang=` u `LearningApiTest`); veza prekršaja sa temom (SI-15). OTVORENO (stručnjak): stvarni tekst za kategorije A/C i prijevod samog sadržaja (nije kodni zadatak) |

Razvrstavanje (nije kod): stručni pregled i odobravanje svake teme (instruktor/pravni stručnjak po državi, entitetu, kantonu, Brčko) = Odluka/Z4; tačnost crteža znakova prema važećem pravilniku = stručni pregled; ručna provjera 360 px na uređaju.

## Dodatno u grani `feat/finish-all` (kod): audit preostalih stavki

Audit svih `[~]` i `[ ]` stavki u ovom i ostalim `tasks.md`, `docs/RELEASE-CHECKLIST.md` (A, C) i `NA-VAMA-2026-12.md`. Razvrstavanje: (a) kod sada, (b) odluka, (c) podešavanje, (d) treća strana/regulatorno, (e) već urađeno. Ovo je preporuka za ljudski pregled, ne definitivan zaključak.

| Stavka | Razvrstavanje | Ishod |
|---|---|---|
| L-08 kopiranje kursa na kategoriju (struktura i UI) | (e) | Već urađeno: `CourseCloner`, radnja u panelu, `LearningPanelActionsTest`; checkbox ispravljen |
| L-08 admin UI za prijevode sadržaja | (e) | Već urađeno (kartice jezika u resursima kursa i teme); dodan test sačuvanja i čitanja |
| L-08 tekst A/C i prijevod samog sadržaja | (d) | Stručnjak, ne kod |
| Build web simulatora u `public/simulator` | (a) | `scripts/simulator-web-sync.sh` (+ `SIM_BUILD=1`), `docs/DEPLOYMENT.md`, `.gitignore` za `public/simulator/assets/` |
| CF2-08 tok razmjena koda -> dodjele -> sesije iz klijentskog payload-a | (a) | `SimulatorClientFlowTest`; provjera stvarnim preglednikom na produkciji ostaje (c) |
| `ruleset.schema.json` drift (v1 koristi `params`) | (a) | Ažurirano u repou simulatora, lokalna grana `fix/ruleset-schema-v1` (nije pushano) |
| `/autoskole/tuzla` 404 | (a) | `config/directory.php` `known_cities`: poznat grad bez škola dobija stranicu praznog stanja (noindex, van sitemap-a); nepoznat grad je i dalje 404; test u `DiscoveryAndClaimsTest`. Podaci o školama se ne izmišljaju: popunjavaju ih uvoz profila i preuzimanje |
| PHPStan zajednički baseline | (a) | 491 -> 424 nalaza (`DownloadRegister`, `ExportPassRate`, `PassRateReport`); ostatak (`BihTemplate`, `SelfBooking`, `ManageOperations`, ...) traži veće tipiziranje ili promjenu ponašanja pa nije dirano |
| Z1-Z7, T-11, T-15, T-16, T-20, T-22, T-23, T-26, T-27, T-28, B1, B2, B5, T504 | (c)/(d) | Kod gotov; ostaje podešavanje, ugovor ili pravna potvrda kao u samim redovima |
| T-17, T-24, T-25, T-21 | (b)/(d) | Pilot, obrasci po zemlji, odluka o regionalnim integracijama, fiskalizacija: čovjek/treća strana |
| W-09 offline vježba u PWA | (b)/(d) | Čeka pravni osnov za sadržaj pitanja (T-23); ne gradi se |
| T704, T705 | (c)/(d) | Restore drill (podešavanje), pentest (treća strana) |
| CF2-09, SI-17 | (d) | Službeni izvor bodovanja, pravni pregled |
| RELEASE-CHECKLIST B, D, E, G, H | (c)/(d) | Operativno: deploy, Coolify, mail, Cloudflare, marketing, pilot |
| RELEASE-CHECKLIST C | (b) | Odluke vlasnika (planovi, kanali, Monri, fiskalizacija, TOTP, provajderi) |
