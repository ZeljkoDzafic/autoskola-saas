# Preostale cjeline za spremnost proizvoda

| Cjelina | Scenario i autorizacija | Podaci i audit | Acceptance i migracija |
|---|---|---|---|
| Dnevni rad škole | Osoblje s dozvolom za raspored bira dan i instruktora, vidi praktičnu i teorijsku nastavu i otvara postojeće module. | Postojeći termini i resursi u aktivnoj organizaciji. Evidentira se `practice.day_viewed`. | Dan i instruktor filtriraju oba tipa termina. Tuđi instruktor daje prazan prikaz ili odbijanje. Bez migracije. |
| Paket praktične obuke | Osoblje s dozvolom za upis ugovara minute. Polaznik vidi vlastito stanje. | Nullable broj ugovorenih minuta na upisu. Održani praktični čas troši trajanje, zaokruženo naviše na punu minutu. Otkazani i opravdano propušteni časovi ne troše paket. Izmjene upisa i časova ostaju u postojećem auditu. | Ugovoreno 180 min i održano 45 min daje 135 min. Promjena trajanja ili otkazivanje odmah koriguje saldo. Aditivna migracija, prethodni upisi zadržavaju stanje bez paketa. |

Raspored, matična knjiga, obavijesti, izvještaji i probni testovi već imaju lokalne tokove. Preostaju zadaci po grupi, nastavni materijali, obrasci po tržištu, pružalac naplate SaaS pretplate i klijentska integracija simulatora i push poruka.

## Nastavni zadaci po grupi

- **Scenario** — predavač zadaje zadatak polaznicima prijavljenim na teorijski čas. Zadatak ima uputu, opcionalni HTTPS link na materijal i rok. Polaznik označi završetak, a predavač vidi broj predaja.
- **Autorizacija** — osoblje koristi pravo upravljanja sadržajem ispita. Polaznik pristupa zadatku samo preko svoje prijave na teorijski čas i može upisati samo vlastitu predaju.
- **Model podataka** — tenant zadatak povezan s postojećim teorijskim časom i jedna predaja po polazniku.
- **Audit** — izmjene zadataka i predaje imaju identitet aktera i organizacije.
- **Acceptance i migracija** — zadatak se prikazuje prijavljenom polazniku, drugi polaznik ga ne može predati, a ponovljena potvrda ne duplira predaju. Nove tabele i RLS, bez izmjene postojećih prijava.

## Potvrda čitanja obavijesti

- **Scenario i autorizacija** — polaznik potvrđuje čitanje vidljive poruke. To vrijedi samo za njegovu organizaciju i promocije na koje je pristao. Platform administrator vidi zbir.
- **Podaci i audit** — jedna potvrda po poruci i korisniku. Audit `announcement.read` bilježi samo prvu potvrdu.
- **Acceptance i migracija** — ponovljeni klik ostavlja isti zbir. Povučena ili nedostupna promocija ne može dobiti potvrdu. Nova tabela s RLS.

## Otvaranje autoškole i poziv vlasniku

- **Scenario** — platform administrator otvara novu autoškolu i dobija jednokratni link za prvog vlasnika. Škola može uređivati svoje podatke, a javni direktorij prikazuje je tek nakon zasebne aktivacije.
- **Autorizacija** — otvaranje je dostupno samo platform administratoru. Novi vlasnik mora dokazati posjedovanje poziva. Ako e-mail već postoji, korisnik se prvo prijavljuje na taj račun.
- **Model podataka i audit** — organizacija, poziv s hashom tajnog dijela i rokom, te postojeće članstvo. Evidentira se izdavanje i prihvatanje.
- **Acceptance i migracija** — vlasnik dobija pristup samo novoj školi. Iskorišten, istekao ili nevažeći link se odbija. Nova tabela za pozive, bez izmjene postojećih računa.
