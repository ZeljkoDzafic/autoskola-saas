# Pravne stranice: šta je gdje, šta čeka advokata, kako uključiti LEGAL_REVIEWED

> Preporuka za ljudski pregled, ne pravni savjet i ne konačan zaključak. Tekstovi su NACRT. Struktura i inventar obrade slijede `/PRAVNI-PAKET-2026-12.md` (odjeljci 4 do 8). Ništa ovdje nije pregledao advokat.

## 1. Šta je gdje

| Stranica | URL (isti u svih šest proizvoda) | Šta prikazuje |
|---|---|---|
| Uslovi korištenja | `/uslovi-koristenja` | tekst iz `platform/lang/*/legal.php` (`pages.terms`) |
| Politika privatnosti | `/politika-privatnosti` | tekst + tabela obrade (`inventory.rows`) + podobrađivači generisani iz konfiguracije |
| Politika kolačića | `/politika-kolacica` | tabela generisana iz stvarno korištenih kolačića (`App\Support\Legal\Cookies`) |
| Obrada podataka (DPA/obavijest o obradi) | `/obrada-podataka` | javna obavijest o ulozi obrađivača, mjere, podobrađivači (nije potpisan ugovor) |
| Pravne informacije | `/pravne-informacije` | podaci o izdavaocu iz `LEGAL_COMPANY_*` |
| Zahtjev za podatke | `/zahtjev-podataka` | uputa + e-mail forma koja šalje na `LEGAL_PRIVACY_EMAIL` |

Kod: `config/legal.php`, `App\Support\Legal\{LegalPages,Subprocessors,Cookies,LegalAcceptance}`, `App\Http\Controllers\Public\LegalPageController`, Blade komponente `<x-legal.document>` i `<x-legal.links>`, view `public/legal/show.blade.php`, stil `public/css/legal.css`, testovi `tests/Feature/LegalPagesTest.php`.

Linkovi: podnožje početne stranice i (kroz `x-layouts.app`) svih javnih stranica i portala; pri registraciji obavezna kvačica uz linkove na uslove i politiku privatnosti na dva mjesta: besplatna registracija demo testa (`/demo-test/zavrseno`) i prihvatanje pozivnice vlasnika škole (`/skola/poziv/...`). Polaznike otvara škola (nema samoregistracije), pa se za njih kvačica ne prikazuje.

## 2. Jezici

Repo ima `sr` (zadano, ekavica, latinica, "termin"), `bs`, `hr`, `sl`, `mk`, `en` (nema `sr-Cyrl`). `sr` je pisan ručno. `en` je strojni prijevod; `bs` i `hr` su izvedeni zamjenom riječi i **nisu jezički pregledani**. `sl` i `mk` imaju samo prevedene naslove, navigaciju, baner i tekst pristanka pri registraciji; ostalo pada na srpski (`array_replace_recursive` sa `sr/legal.php`) dok se ne prevede poslije pravnog pregleda. Svaki fajl na vrhu nosi komentar "STROJNI PRIJEVOD". Test provjerava iste ključeve u svim lokalima.

## 3. Zastavica LEGAL_REVIEWED

`config('legal.reviewed')` / `LEGAL_REVIEWED` (zadano `false`).

- `false`: svaka pravna stranica prikazuje baner "Nacrt dokumenta, nije pravno pregledan" i `<meta name="robots" content="noindex,follow">`; stranice nisu u `/sitemap.xml`; u produkciji oba admin panela (`/practice`, `/platform`) prikazuju upozorenje na vrhu sadržaja.
- `true`: baner, noindex i upozorenje nestaju; stranice ulaze u sitemap.
- Oznaka `[ČEKA PRAVNI PREGLED]` u tekstu ne zavisi od zastavice: uklanja se ručno iz `lang/*/legal.php` tek kad advokat potvrdi konkretnu klauzulu.

Uključivanje: tek poslije PISANOG odobrenja advokata postaviti `LEGAL_REVIEWED=true` u produkciji, ukloniti potvrđene oznake `[ČEKA PRAVNI PREGLED]`, osvježiti prevode i `config('legal.version')`.

## 4. Podaci o izdavaocu

`LEGAL_COMPANY_NAME`, `_ADDRESS`, `_ID` (JIB), `_VAT`, `_REGISTRATION`, `_REPRESENTATIVE`, `_EMAIL`, `_PHONE`, te `LEGAL_PRIVACY_EMAIL`. Prazno polje se prikazuje kao `[POPUNITI]`. Zadane vrijednosti (Technetis s.p., adresa, JIB, e-pošta, telefon) preuzete su iz repoa Moj Zubar i NađiTermin; vlasnik ih potvrđuje prije objave `[PROVJERA]`. `LEGAL_PRIVACY_EMAIL` je zadano e-pošta firme.

## 5. Sadržaj iz konfiguracije

- **Podobrađivači** (`Subprocessors::active()`): hosting (`LEGAL_HOSTING_PROVIDERS`, zadano Hetzner i Cloudflare prema deploy dokumentaciji, regije nepotvrđene), SMTP provajder prepoznat po `mail.mailers.smtp.host` (Brevo, Resend, Mailjet, SendPulse, Mailtrap, inače generička stavka; nije naveden pri `MAIL_MAILER=log/array`), Telegram i Viber samo ako je `MESSAGING_*_ENABLED` uključen i postoje ključevi, Infobip SMS (uključen kanal + ključ + base URL), Monri (`MONRI_ENABLED` + ključevi), fiskalni organi za uključene jurisdikcije (`fiscalization.jurisdictions.*.enabled`; napomena: fiskalni račun ide preko lokalnog uređaja ili ovlaštenog servisera, ne direktno organu).
- **Kolačići**: sesija (naziv i rok iz `session.*`), `XSRF-TOKEN`, `ui_locale` (godinu dana, samo kad korisnik izabere jezik), `demo_attempt` (7 dana, samo uz pokrenut demo test). Aplikacija nema lokalnog skladišta ni service workera, analitike ni marketinga: nema banera, samo informacija. Ako se uvede neesencijalan kolačić, treba dodati baner i evidenciju saglasnosti.
- **Rokovi iz koda**: `privacy.erasure_grace_days` (14), `privacy.link_ttl_hours` (24), `privacy.retention.*` (dnevnik poruka 12 mj., kodovi kanala 1 mj., roditeljske veze 3 mj. pregled, zahtjevi 12 mj., neaktivni polaznici 60 mj. označeno "unconfirmed"), `GuardianAccess::MAX_DAYS` (180) i `DEFAULT_DAYS` (90), `training.leaderboard.min_participants` (10). Ostalo piše "prema propisima [ČEKA PRAVNI PREGLED]".

## 6. Evidencija pristanka

Repo ima `marketing_consents` (samo namjena `exam_messages`, po školi, sa `notice_version`) i `messaging_consents`; oba su pristanak za poruke, ne za uslove. Nije duplirano: dodana je globalna identitetska tabela `legal_acceptances` (migracija 084, `db/schema.sql`) sa `user_id`, `version`, `documents`, `source` (`demo_registration`, `school_invite`), `accepted_at`. Bez RLS, po konvenciji repoa za tabele vezane za nalog (`users`, `account_requests`); red ne sadrži lične podatke i briše se kaskadno s nalogom. Upis radi `App\Support\Legal\LegalAcceptance`.

## 7. Zahtjevi ispitanika

Repo ima tok brisanja/izvoza naloga (`account_requests`, `/zahtjev-za-podatke/{brisanje|izvoz}`, potpisana jednokratna veza, rok opoziva 14 dana); `/zahtjev-podataka` ga navodi kao brzi put i ne duplira. Tabela `data_requests` ne postoji, pa se ostali zahtjevi (pristup, ispravka, prigovor) šalju e-poštom na `LEGAL_PRIVACY_EMAIL` i ne upisuju u bazu. Ispravka/uklanjanje profila u imeniku ide postojećim `/profil/{profil}/ukloni`.

## 8. Šta čeka advokata (sažetak; potpun spisak su oznake `[ČEKA PRAVNI PREGLED]` u tekstu)

1. Zakon BiH 12/25 naveden samo kao pretpostavka `[PROVJERA]`.
2. Uloge za portal polaznika i imenik; pravni osnov i izvor podataka za nepreuzete profile škola, rok odgovora (interna pretpostavka `LEGAL_REQUEST_RESPONSE_DAYS`=30), anonimnost i moderacija ocjena.
3. Rok čuvanja matične knjige i evidencije obuke (`erasure_clears_register_entries=false` do odluke), rok za neaktivne polaznike (60 mj. nepotvrđeno), računovodstveni rokovi.
4. Maloljetnici: granica punoljetstva po državi, starosna granica za usluge informacionog društva (16 prema 12/25 `[PROVJERA]`), pravni osnov i saglasnost za roditeljski pregled, rang lista za maloljetnike (isključena zadano).
5. Simulator: osnov i rok za rezultate, slobodan tekst napomene (do 200 znakova) kao lični podatak, da li se snimci/telemetrija šalju van uređaja (`[PROVJERA]`: u ovom repou nije potvrđeno).
6. Poruke o ispitu uz zadano uključen pristanak (`exam_messages_require_consent`): servisna poruka ili izričit pristanak.
7. JMBG i datoteka lekarskog uvjerenja: posebna kategorija ili ne.
8. Mehanizam prenosa van BiH, lokacije podobrađivača, DPA (potpisan ugovor), mjere sigurnosti, revizija, odgovornost, mjerodavno pravo, potrošačke odredbe (rate, online naplata), DPO i predstavnik u EU, obavještavanje o povredi (72 h kao pretpostavka).
9. Jezičke verzije bs/hr/sl/mk/en.
