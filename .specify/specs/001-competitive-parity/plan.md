# Plan 001: Paritet s konkurencijom

Zahtjevi: [spec.md](spec.md). Zadaci: [tasks.md](tasks.md). Opšta pravila: [`AGENTS.md`](../../../AGENTS.md). Procjene su grube (radni dani, 1 inženjer), nisu validirane; ovo je preporuka za ljudski pregled.

## Arhitektura

Modularni monolit Laravel 12 + Filament 4 (`platform/`), bez promjene stacka.

| Oblast | Gdje živi |
|---|---|
| Vozila (forma, upozorenje) | `app/Filament/Practice/Resources/Vehicles/`, `lang/*/practice.php`, tabela `vehicles` (kolone postoje) |
| Samozakazivanje | danas `lesson_requests` + odobrenje; nadogradnja nad `app/Domain/Scheduling/SaveClass.php` i provjerom preklapanja |
| Podsjetnici | postojeći marker `lesson reminder` (migracija 031); novi SMS kanal iza interfejsa |
| Instruktorski pogled i izvještaji | `app/Filament/Practice/Pages/{WeeklySchedule,SchoolReports}.php` |
| Dnevnici i matična knjiga | nova domena, tek nakon pravnog odgovora; `EnrollmentRegister` je interni pregled, ne službena knjiga |
| Naplata i fiskalizacija | `app/Domain/Billing/*`; fiskalizacija fail-closed |

Načela: UI piše kroz domenske servise; tenant-scoped upiti sa `organization_id`; migracija i `db/schema.sql` zajedno.

## Faze

### P0 (ova sedmica, do pilota)
- Javni tekst bez fiskalizacije, službene matične knjige i samozakazivanja (T-01).
- Forma vozila + upozorenje 30 dana (T-02, T-03).
- Ispravke iz Codex pregleda (docs/CODEX_REVIEW_2026-12.md).
- Z1 CI/billing, Z2 infrastruktura, Z3 zahtjevi za provajdere, Z4 advokat (zajedničke stavke, vlasnik čovjek).

### P1 (30 dana)
Samozakazivanje (8 d), dnevnici i matična knjiga (5 + 4 d, nakon pravnog odgovora), SMS podsjetnici (4 d), instruktorski pogled (7 d), izvještaj prolaznosti (3 d), servis i gorivo po vozilu (4 d), pilot u 2-3 škole u BiH.

### P2 (90 dana)
Online naplata (10 d), fiskalizacija jedne jurisdikcije (15+ d), roditeljski pristup (5 d), banka pitanja s pravnim osnovom (8 d), obrasci za HR/Srbiju/SI/MK nakon pravnog pregleda, odluka o regionalnim integracijama.

## Zavisnosti

- Matična knjiga i dnevnici zavise od pisanog odgovora advokata (Z4) i, za pravnu težinu, od odluke nadležnog organa.
- SMS zavisi od Infobip naloga (Z3); Viber/WhatsApp imaju sedmice čekanja.
- Online naplata zavisi od Monri merchant toka (Z7); fiskalizacija od memoa po jurisdikciji (Z5) i ovlaštenog servisera.
- Pilot zavisi od deploya (Z2) i zelenog CI-ja (Z1).

## Rizici

| Rizik | Ublažavanje |
|---|---|
| Pravilnik se tumači pogrešno | Ništa se ne objavljuje kao službeno bez advokata; stavke označene nepotvrđeno |
| Javni tekst obećava više nego proizvod | Test zabranjenih tvrdnji, pregled prije objave |
| Cjenovna i regulatorna odluka kasne | Odluke vlasnika su blokeri, ne kod |
| Treće strane (SMS, Monri, serviser) kasne | Zahtjevi se podnose odmah (P0) |
| Procjene truda netačne | Revizija nakon pilota |
| VM/CI opterećenje usporava provjere | Pokretati ciljane testove, pun suite prije merge-a |
