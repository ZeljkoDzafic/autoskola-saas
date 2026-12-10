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
