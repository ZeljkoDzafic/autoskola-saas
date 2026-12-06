# Ustav projekta — AutoSkola SaaS

8 normativnih principa koji nadglasavaju sve ostalo u ovom repou. Prihvaćeni principle se ne mijenja retroaktivno; nova odluka ide u novi ADR.

## §1 — Višestruki najemnik (multi-tenant) je nepromjenjiv

Svaka autoskola je zasebni tenant (`organizations`). Svaki tenant-scoped upit mora imati `organization_id`. Laravel global scope NIJE zamjena za policy ni za PostgreSQL Row Level Security (RLS). RLS je stvarna linija odbrane na najosjetljivijim tabelama.

## §2 — Pristupna formula

Dozvola = `tenant_membership ∧ role_permission ∧ care_relationship ∧ purpose ∧ record_scope`. `tenant_membership` i `role_permission` se uzimaju iz aktivnog tenant konteksta (TenantContext), nikad iz inputa klijenta. Cross-tenant čitanje podataka polaznika ide samo uz aktivan consent grant — nikad automatski po globalnom identitetu.

## §3 — Dnevnik pristupa je append-only

Nikad se ne piše `UPDATE` ni `DELETE` nad `access_audit_logs`. Baza to blokira `BEFORE UPDATE OR DELETE` trigerom. Svaki pristup osjetljivim podacima polaznika (čitaj, izvezi, mijenjaj, potpiši) se evidentira.

## §4 — Podatak polaznika se ne briše fizički

Ispravke se verzionišu sa `supersedes_id`, autorom, razlogom i vremenom. Potvrđeni zapis (napr. potvrđeni ispit) se ne mijenja izravno.

## §5 — Rezervacija resursa je atomarna

Lekcija ili ispit se ne potvrđuje bez rezervacije svih obaveznih resursa (instruktor, vozilo, termin). Sistem ne smije potvrditi booking ako bilo koji obavezni resurs nije dostupan.

## §6 — Koordinate se ne persistuju

Koordinate korisnika/lokacije se ne loguju ni u bazu, ni u log, ni u trace atribute (ADR-0009, Ustav §7).

## §7 — Logovi ne sadrže osjetljive sadržaje

Audit log NIJE isto što i aplikacioni log. Aplikacioni log nikad ne sadrži podatke polaznika, tokenove ni signed URL-ove.

## §8 — Checklist pre koda

Svaka funkcionalnost mora imati svih šest, prije nego se piše kod:
- [ ] Scenario
- [ ] Pravilo autorizacije
- [ ] Model podataka
- [ ] Audit događaj
- [ ] Acceptance test
- [ ] Plan migracije

Ako nešto od ovih šest fali, prvo se dopuni specifikacija, pa se onda piše kod.

## Jezik

Dokumentacija je na bosanskom (latinica). Kod, identifikatori, nazivi klasa/tabela/kolona su na engleskom. Korisnički tekstovi (UI, notifikacije) su lokalizovani: bs, sr, hr, sl, mk, en.

## Klijenti

Backend je Laravel 12 modularni monolit nad istim javnim API-jem za:
- javni web (Blade + Alpine) i
- Flutter mobilnu aplikaciju (polaznik i instruktor) — nad istim `/public/*` API-jem (ADR-0016 analog).
