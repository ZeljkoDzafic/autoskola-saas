# Specifikacija zahtjeva — AutoSkola SaaS (001-core-platform)

Regionalna, multi-tenant platforma za upravljanje autoskom sa opcijom polaganja testova (teoretski i praktični ispiti).

## Akteri

| Akter | Opis |
|-------|------|
| Platform admin | Upravlja svim autoskolama, korisnicima, pretplatama na platformskom panelu |
| Škola admin | Upravlja jednim tenantom: lokacije, instruktori, vozila, polaznici, upisi, lekcije, ispiti, fakture |
| Instruktor | Vidi svoje polaznike, zakazuje lekcije, beleži rezultate ispita |
| Recepcionist | Upisuje polaznike, zakazuje lekcije, izdaje fakture |
| Polaznik (student) | Registruje se, prijavlja se, prati svoj progres, vidi termine vožnje, teorijske nastave i simulatora, polaganje testova kroz Flutter aplikaciju i web portal |

## Funkcionalni zahtjevi (FR)

### FR-001: Evidencija autoskola (tenant)
Platform admin može kreirati, brisati i suspendovati autoskole. Svaka autoskola ima pravno i javno ime, zemlju, status.

### FR-002: Lokacije i vozila
Škola admin dodaje lokacije (granе) autoskole i vozila (registarska oznaka, marka, model, kategorija, dupla kontrola, status).

### FR-003: Instruktori
Dodavanje instruktora povezanih sa lokacijom i korisničkim nalogom, sa statusom (aktivan/neaktivan/suspendovan) i brojem vozačke dozvole.

### FR-004: Polaznici i upisi (FR za „upravljanje i vodjenje autoskole“)
Upis polaznika u kategoriju vozačke dozvole (A, A1, A2, B, BE, C, ...). Polaznik ima ime, email, telefon, JMBG, datum rođenja, zdravstvenu bilješku. Upis pripada jednoj autoskoli.

### FR-005: Lekcije vožnje (zakazivanje)
Zakazivanje lekcije sa instruktorom i vozilom u određenom vremenskom okviru. Lekcija ima status: zakazana, u toku, završena, otkazana, ništa nisu izašli.

### FR-006: Ispiti / testovi za polaganje (ključna opcija)
Kreiranje ispita za polaganje (teoretski ili praktičan) vezan za upis i polaznika. Ispit ima:
- tip (teorija/praksa),
- status (zakazan, položen, pao, otkazan, ništa nisu izašli),
- instruktor, vozilo,
- termin,
- bodovi / maksimalni bodovi,
- napomena,
- da li je potvrda izdana.

Polaznik kroz Flutter aplikaciju vidi svoje ispite i rezultate.

### FR-007: Fakture i uplate
Izdavanje računa polazniku, evidencija uplata, status računa (kreiran, izdan, plaćen, kasni, otkazan).

### FR-008: Saglasnosti i dokumenti
Elektronske saglasnosti (npr. za obradu podataka, zdravstvenu bilješku), upload dokumenata (medicinska potvrda, identitet).

### FR-009: Studentski portal i Flutter aplikacija
Polaznik se prijavlja, vidi svoje lekcije, ispite, rezultate, račune i saglasnosti. Flutter aplikacija koristi isti javan API kao i web.

### FR-010: Javni direktorijum autoskola
Javni spisak aktivnih autoskola bez prijave.

### FR-011: Lokalizacija
UI i korisnički tekstovi: bs, sr, sr-Cyrl, hr, sl, mk, en. Ćirilica/latinica prelazak.

### FR-012: Registracija i prijava polaznika
Polaznik se samostalno registruje kroz Flutter aplikaciju ili web portal (email + lozinka, opcioni OTP). Nakon registracije kreira studentski profil. Prijava kroz Sanctum token (API) ili sesiju (web).

### FR-013: Polaznici i upisi u kategoriju
Upis polaznika u kategoriju vozačke dozvole (A, A1, A2, B, BE, C, CE, D, DE, F, G, traktor). Polaznik ima ime, email, telefon, JMBG, datum rođenja, zdravstvenu bilješku. Upis pripada jednoj autoskoli.

### FR-014: Lekcije vožnje (zakazivanje i praćenje)
Zakazivanje lekcije sa instruktorom i vozilom u određenom vremenskom okviru. Lekcija ima status: zakazana, u toku, završena, otkazana, ništa nisu izašli. Polaznik vidi svoje zakazane i prošle lekcije u Flutter aplikaciji.

### FR-015: Teorijska nastava (grupni časovi)
Škola admin kreira raspored teorijske nastave (grupski časovi) sa datumom, vremenom, trajanjem, instruktorom i lokacijom. Polaznici se prijavljuju na časove. Časovi se kategoriziraju (teorija, znakovi, raskrsnice, prva pomoć).

### FR-016: Simulator vožnje (ako autoskola poseduje)
Autoskola može imati jedan ili više simulatora vožnje (fizičke uređaje). Škola admin definiše raspored dostupnosti simulatora (dani i sati). Polaznik može rezervisati termin na simulatoru. Simulator ima status (aktivan, u servisu, nedostupan).

### FR-017: Ispiti / testovi za polaganje (ključna opcija)
Kreiranje ispita za polaganje (teoretski ili praktičan) vezan za upis i polaznika. Ispit ima:
- tip (teorija/praksa),
- status (zakazan, položen, pao, otkazan, ništa nisu izašli),
- instruktor, vozilo,
- termin,
- bodovi / maksimalni bodovi,
- napomena,
- da li je potvrda izdana.

Polaznik kroz Flutter aplikaciju vidi svoje ispite i rezultate.

### FR-018: Testovi i pitanja (banza pitanja po kategorijama)
Sistem sadrži banke pitanja za teorijski ispit po kategorijama (A, B, C, D, E, F, G, traktor, prva pomoć). Svako pitanje ima:
- tekst pitanja,
- pogodne odgovore (višestruki izbor),
- tačan odgovor,
- objašnjenje,
- kategoriju,
- oblast (propisi, znakovi, raskrsnice, prva pomoć).

Polaznik može raditi probne testove (simulaciju ispita) i pratiti svoj progres (savladana pitanja, greške, statistika po oblastima).

### FR-019: Praćenje progresa polaznika
Sistem prati progres svakog polaznika po kategoriji:
- broj završenih lekcija vožnje,
- broj sati teorijske nastave,
- broj sati na simulatoru,
- broj položenih/nepoloženih testova,
- rezultate probnih testova,
- procenjena spremnost za ispit (u odometru).

Polaznik vidi svoj progres u Flutter aplikaciji (odometar progresa, lista ciò još treba naučiti).

### FR-020: Notifikacije i obavijesti
Push notifikacije (Flutter) i email obavijesti za: zakazane lekcije, teorijske časove, termine simulatora, ispite, promene rasporeda, obavijesti od instruktora.

### FR-021: Javni direktorijum autoskola
Javni spisak aktivnih autoskola bez prijave, sa informacijom da li poseduje simulator.

## Nefunkcionalni zahtjevi (NFR)

| ID | Zahtjev |
|----|---------|
| NFR-01 | Multi-tenant izolacija: tenant A ne može čitati/mijenjati podatke tenanta B (Ustav §3) |
| NFR-02 | RLS na svim tenant-tabelama kao dodatna linija odbrane |
| NFR-03 | Append-only audit log (Ustav §3) |
| NFR-04 | PHP 8.4, Laravel 12, Filament 4, PostgreSQL 17 |
| NFR-05 | Flutter klijent nad istim javnim API-jem |
| NFR-06 | Testovi: tenant izolacija, feature, unit |
| NFR-07 | Migracije su izvor istine; db/schema.sql je snapshot |
| NFR-08 | Simulator i teorijska nastava su tenant-scoped resursi (pripadaju jednoj autoskoli) |

## Autorizacija i hijerarhija uloga

| Uloga | Nasleđuje dozvole od | Dodatne mogućnosti |
|-------|----------------------|-------------------|
| Recepcionist | — | Upisuje polaznike, zakazuje lekcije, izdaje fakture |
| Instruktor | Recepcionist | Vidi svoje polaznike, zakazuje lekcije, beleži rezultate ispita, prati progres polaznika |
| Škola admin | Instruktor | Upravlja celim tenantom: lokacije, instruktori, vozila, polaznici, upisi, lekcije, ispiti, fakture, simulator, teorijska nastava, banke pitanja |
| Platform admin | Škola admin | Upravlja svim autoskolama, korisnicima, pretplatama na platformskom panelu |

Pravilo: veća uloga obuhvata sve dozvole manje uloge. Dozvola se računa kao `tenant_membership ∧ role_permission ∧ purpose ∧ record_scope` (Ustav §2).

## Granice MVP-a

MVP uključuje: autoskole, lokacije, instrumente, vozila, polaznike, upise, lekcije, ispite (teorija+praksa), teorijsku nastavu, simulator vožnje, banke pitanja i probne testove, praćenje progresa, fakture, saglasnosti, javni direktorijum, studentski portal + Flutter. DICOM/CBCT, osiguravanje, AI analiza — nisu u opsegu.
