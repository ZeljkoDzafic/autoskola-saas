# Specifikacija 001: Paritet s konkurencijom i pilot u BiH

Status: prijedlog (2026-12-10). Izvor: `PLAN-KONKURENCIJA-2026-12.md` (analiza `main` grane od 10. 12. 2026), provjereno u kodu. Ovo je preporuka za ljudski pregled, ne definitivan zaključak. Podaci o konkurenciji su sa javnih stranica i mogu biti zastarjeli.

## Problem

Vozačka ima cjelovit tok polaznika (upis, rate, minute paketa, portal, ICS kalendar, probni testovi, simulator s licencom uređaja, šest jezika, RLS izolacija), ali konkurenti (e-Instruktor, Vozač.rs, Autoškola.hr, 4driving, E-Autoškola, Vozački PRO) nude stvari koje nama fale za prodaju prvim školama: online naplatu, samozakazivanje, službene obrasce, podsjetnike, instruktorski pogled i izvještaj prolaznosti. Dodatno, javni tekst ne smije obećavati ono što proizvod ne radi.

## Korisnici

- **Vlasnik/administrator škole** — finansije, izvještaji, vozila, usklađenost s pravilnikom.
- **Referent/osoblje** — upisi, raspored, uplate, dokumenta.
- **Instruktor** — vlastiti raspored, evidencija održanih termina.
- **Polaznik** — termini, probni testovi, napredak, obavijesti.
- **Platform admin** — škole, pretplate, podrška.

## Korisničke priče

| ID | Priča | Prioritet |
|---|---|---|
| US-01 | Kao škola ne vidim u javnom tekstu obećanja fiskalizacije, službene matične knjige ni samozakazivanja koja proizvod ne ispunjava. | P0 |
| US-02 | Kao referent vodim vozilo (servis, gorivo, registracija) i dobijem upozorenje 30 dana prije isteka registracije. | P0 |
| US-03 | Kao polaznik biram slobodan termin vožnje i on se potvrđuje bez ručnog odobrenja. | P1 |
| US-04 | Kao polaznik/instruktor dobijem SMS podsjetnik za termin. | P1 |
| US-05 | Kao instruktor vidim svoj dnevni i sedmični raspored i označavam održane termine. | P1 |
| US-06 | Kao vlasnik vidim izvještaj prolaznosti po periodu, kategoriji i instruktoru. | P1 |
| US-07 | Kao škola vodim dnevnike i matičnu knjigu u obliku koji traži pravilnik (nakon pravnog odgovora). | P1 |
| US-08 | Kao škola vidim servis i trošak goriva po vozilu. | P1 |
| US-09 | Kao polaznik plaćam rate online, uz povrat. | P2 |
| US-10 | Kao škola izdajem fiskalni račun u jednoj ovjerenoj jurisdikciji. | P2 |
| US-11 | Kao roditelj maloljetnog polaznika imam pregled napretka. | P2 |
| US-12 | Kao škola uređujem banku pitanja sa izvorom i pravnim osnovom korištenja. | P2 |

## Funkcionalni zahtjevi

- FR-01 Javni tekst (landing, portal, lang bs/sr/hr/sl/mk/en) ne sadrži tvrdnje o fiskalizaciji, službenoj matičnoj knjizi ni samozakazivanju. Test to čuva.
- FR-02 Forma vozila u Practice panelu pokriva registraciju (`registration_expiry`), servis (`last_service_date`, `next_service_date`, `service_cost`) i gorivo (`fuel_capacity`, `current_fuel`, `fuel_cost`); kolone već postoje, bez migracije.
- FR-03 Vozilo sa registracijom koja ističe u narednih 30 dana (ili je istekla) označeno je upozorenjem u listi.
- FR-04 Samozakazivanje po slobodnim terminima poštuje postojeću provjeru preklapanja (instruktor, vozilo, polaznik) i minute paketa.
- FR-05 Podsjetnici idu kroz SMS provajdera uz opt-out i audit slanja.
- FR-06 Dnevnici i matična knjiga prate pravilnik (vidi Pravni zahtjevi).
- FR-07 Svaka funkcionalnost ima svih šest stavki iz `AGENTS.md` (scenario, autorizacija, model, audit, acceptance test, migracija).

## Pravni zahtjevi (BiH pravilnik) — NEPOTVRĐENO

Sljedeće proizlazi iz analize konkurencije, nije pravni savjet i nije potvrđeno advokatom. Tačan tekst članova treba provjeriti u važećem pravilniku prije implementacije.

| Odredba | Šta se pretpostavlja | Status |
|---|---|---|
| čl. 29 | Matična knjiga kandidata | Nepotvrđeno, čeka pravni odgovor |
| čl. 15-16 | Dnevnici rada/evidencije | Nepotvrđeno, čeka pravni odgovor |
| čl. 31/2 | Elektronska matična knjiga ima pravnu težinu tek uz odluku nadležnog organa | Nepotvrđeno |
| Ostale države (HR, RS, SI, MK, CG) | Obrasci i pravila se razlikuju | Nepotvrđeno, nema implementacije prije pravnog pregleda po državi |

Do potvrde, proizvod ne tvrdi da je matična knjiga službena ni da je fiskalizacija aktivna (fiskalizacija je fail-closed, `enabled=false`).

## Nefunkcionalni zahtjevi

- NFR-01 Tenant izolacija: svaki upit ima `organization_id` + RLS; test izolacije za nove tabele/resurse.
- NFR-02 Audit je append-only; nove akcije bilježe događaj.
- NFR-03 Kod na engleskom, dokumentacija na bosanskom, UI lokalizovan na šest jezika (termin, ne čas).
- NFR-04 Stack zaključan (Laravel 12, Filament 4, PostgreSQL 17); novi paket traži ADR.
- NFR-05 Pint, PHPStan i testovi zeleni; CI mora raditi (Z1).
- NFR-06 Lični podaci (JMBG, ljekarsko uvjerenje) tek nakon pregleda advokata (Z4).

## Pametne dorade (TOP 5, Vozačka)

Scenario / autorizacija / model / audit / test / migracija po funkciji:
- Rokovi polaznika i podsjetnici: osoblje sa `student.write` unosi rok; polaznik vidi svoje; model `student_deadlines`; audit kroz `ChangeAuditObserver`; `StudentDeadlinesTest`; migr. 067. Poruke su neutralne i idu samo kroz opt-in kanale.
- Podsjetnici na rate i dospjele uplate: `billing.read`; izvedeno iz rata i uplata; `message_log` dedupe; audit `overdue.viewed`; `InstallmentRemindersTest`.
- Školski dashboard: samo osoblje škole (ne instruktor ograničen na svoje); agregati sa minimalnim uzorkom; audit `dashboard.viewed`; `SchoolDashboardTest`.
- Razmaknuto ponavljanje: polaznik, samo vlastito stanje (`student_question_state`); brisanje i izvoz naloga; `SpacedRepetitionTest`.
- Uslovi za ispit: `exam_requirement_settings` po kategoriji, potpis na upisu sa auditom `enrollment.requirements_signed_off`; interna evidencija, ne službeni propis; `ExamRequirementsTest`.
- Indikator spremnosti: transparentna heuristika (konfigurabilni pragovi), uvijek sa napomenom "procjena na osnovu vježbi, ne garancija ispita"; `ExamReadinessTest`.

## Kriteriji prihvatanja

- Landing i portal na svih šest jezika ne sadrže zabranjene tvrdnje (automatski test).
- Vozilo se može kreirati i urediti sa servisom, gorivom i registracijom; upozorenje se pojavi za registraciju koja ističe unutar 30 dana, ne pojavi se za kasniju.
- Pilot u 2-3 škole u BiH radi bez ručnog obilaženja baze; svaka P1 priča ima acceptance test.
- Pravne stavke nisu označene kao "gotove" dok nema pisanog odgovora advokata.

## Van opsega (ova specifikacija)

- Obrasci i matična knjiga za HR, Srbiju, SI, MK, CG prije pravnog pregleda.
- Mobilna aplikacija.
- Integracija s regionalnim sistemima (npr. Tuzla) — samo odluka, ne implementacija.
- Fiskalizacija prije ovjere kod ovlaštenog servisera.
- Cjenovna odluka i akvizicija škola.

## Talas 4 (feat/wave4)

Rokovi vezani za ispit, ICS rokova i obavijest skrbniku (uz pristanak) zatvaraju S-10. Dodano: serije termina vožnje, obavijest instruktoru o polaznicima u riziku, opcioni podsjetnik za ponavljanje, ocjena vještina po terminu, serija dana/značke/pseudonimna rang lista (opt-in, bez maloljetnika, minimalna grupa) i udaljenost škola u imeniku bez vanjskog provajdera. Scenariji, autorizacija, model podataka (migr. 068), audit događaji i testovi su u tasks.md (W-01 do W-09).

