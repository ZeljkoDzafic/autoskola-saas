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
| T-10 | P1 | Samozakazivanje po slobodnim terminima | 8 | K | Slobodan termin se potvrđuje bez odobrenja, bez preklapanja | [ ] |
| T-11 | P1 | SMS podsjetnici | 4 | K + T | Poruka stiže, opt-out radi | [ ] |
| T-12 | P1 | Instruktorski pogled | 7 | K | Instruktor vidi samo svoje termine | [ ] |
| T-13 | P1 | Izvještaj prolaznosti | 3 | K | Po periodu, kategoriji, instruktoru; CSV | [ ] |
| T-14 | P1 | Servis i gorivo po vozilu (evidencija, izvještaj) | 4 | K | Trošak po vozilu i periodu | [ ] |
| T-15 | P1 | Dnevnici prema pravilniku | 5 | K | Nakon Z4; acceptance po pravilniku | [ ] |
| T-16 | P1 | Matična knjiga prema pravilniku | 4 | K | Nakon Z4; ne tvrditi službenost bez odluke organa (čl. 31/2) | [ ] |
| T-17 | P1 | Pilot u 2-3 škole u BiH | — | Č | Škole rade tok od upisa do ispita | [ ] |
| T-20 | P2 | Online naplata uz povrat (Monri, Z7) | 10 | K + T | Dupli callback = jedna uplata | [ ] |
| T-21 | P2 | Fiskalizacija jedne jurisdikcije (Z5) | 15+ | K + T | Ovjera kod servisera | [ ] |
| T-22 | P2 | Roditeljski pristup | 5 | K | Roditelj vidi napredak maloljetnika | [ ] |
| T-23 | P2 | Banka pitanja: izvor i pravni osnov | 8 | K + T | Polje izvora/licence obavezno | [ ] |
| T-24 | P2 | Obrasci HR/Srbija/SI/MK nakon pravnog pregleda | — | T + K | Pregled po državi | [ ] |
| T-25 | P2 | Odluka o regionalnim integracijama (npr. Tuzla) | — | Č | Zapisana odluka | [ ] |
