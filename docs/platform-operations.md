# Operacije platforme i simulator

## Poređenje

| Referenca | Šta je korisno za AutoŠkolu |
|---|---|
| [4driving](https://4driving.net/services) | Operativni pregled resursa, rasporeda, registracija i održavanja. Kod AutoŠkole sljedeće unapređenje su alarmi za isteke i pregled po lokaciji. |
| [EKRA Drive App](https://www.ekra.it/en/driving-school-management) | Operativne poruke kod rezervacije, promjene i pred čas. Promocije treba odvojiti od servisnih obavijesti. |
| [Drive Scout](https://drivescout.com/features/) | Zakazivanje, podsjetnici, administracija osoblja i rad s više lokacija. Naredni korak su izvještaji po instruktoru i lokaciji. |
| [Firebase Release Monitoring](https://firebase.google.com/docs/release/release-monitoring) | Prikaz stabilnosti po verziji nakon što klijent počne slati događaje. Trenutno postoje samo podaci koje šalje licencni API. |
| [myDRIVESCHOOL](https://mydriveschool.com/wp-content/uploads/2025/08/MDS_USER_GUIDE_2025.pdf) | Vježbe simulatora, administracija i serverski napredak. Prva integracija AutoŠkole je provjera licence prije pokretanja vježbe. |

## Checklist

| Funkcija | Scenario i autorizacija | Podaci i audit | Acceptance i migracija |
|---|---|---|---|
| Dijagnostika | Platform administrator provjerava bazu i Redis i vidi zbirne operativne podatke. | Koristi postojeće agregate, bilježi `platform.diagnostics_viewed`. | Redovni korisnik nema pristup. Prikaz ne izlaže konfiguraciju ni stack trace. Bez migracije. |
| Poruke | Platform administrator objavi servisnu poruku ili promociju jednoj organizaciji. Polaznik vidi samo objavljene poruke aktivne organizacije. | Poruke sa statusom i rokom. Promocije uz pristanak, početno isključene. Audit objave, opoziva i pristanka. | Provjeriti pristanak, odbijanje pristupa druge organizacije i isticanje. Aditivna migracija. |
| Licence | Platform administrator izda licencu školi, jednom preuzme ključ i može ga opozvati. Klijent provjerava licencu i veže je za instalaciju. | Tenant licence, hash tajnog dijela ključa, rok, opoziv, vezana instalacija i posljednja provjera. Audit izdavanja, aktivacije i opoziva. | Potvrditi prihvat jedne instalacije i odbijanje druge, opozvane i istekle licence. Aditivna migracija. |

## Ugovor za budući simulator

Prije pokretanja vježbe klijent šalje `POST /simulator/v1/license/verify`, s ključem u `Authorization: Bearer …`, JSON poljem `installation_id` (lokalno generisan i trajno sačuvan UUID) i opcionalnim poljem `version`. Prva uspješna provjera veže licencu za tu instalaciju. Odgovor 200 sadrži `valid: true` i `check_again_by`, najkasnije pet minuta ili do isteka licence. Klijent mora odbiti pokretanje ili nastavak nakon isteka tog roka ako nema novu uspješnu provjeru. Odbijena, opozvana i istekla licenca vraća 403. Transport u produkciji koristi HTTPS. Ključ se ne šalje kroz URL i ne smije ulaziti u logove. Datum provjere i verzija služe kao signal dostupnosti, uz naknadnu integraciju stvarne telemetrije klijenta.

### Podrška za instalaciju

- **Scenario i autorizacija.** Platform administrator vidi posljednju provjeru i posljednje legitimno odbijanje licence. Izgubljeni ključ ili zamjena instalacije rješava se rotacijom ključa. Novi ključ zadržava prvobitni datum isteka.
- **Podaci i audit.** Evidencija odbijanja pamti kod razloga i vrijeme tek nakon potvrde tajnog dijela. Rotacija u istoj transakciji opoziva stari ključ, izdaje novi i upisuje audit za oba događaja.
- **Acceptance i migracija.** Stari ključ se odbija poslije rotacije. Novi se može vezati za drugu instalaciju. Posljednja greška je vidljiva bez IP adrese i sirovog ključa. Dodati dva nullable tehnička polja.

## Razlike koje vrijedi pretvoriti u zahtjeve

| Oblast | Dokaz iz ponude | Konkretna praznina u AutoŠkoli |
|---|---|---|
| Radni dan škole | [e-Instruktor](https://www.e-instruktor.com/) na istom ekranu prikazuje predstojeće časove, ispite i stanje naplate, uz brze akcije. | Practice ima raspored i izvještaje. Sljedeća cjelina je dnevni pregled za voditelja škole s filtrima lokacije i instruktora, uz brze akcije. |
| Obračun praktičnih sati | [4driving](https://4driving.net/hr/cesta-pitanja) prikazuje preostale sate paketa i obračunava trajanje potvrđene vožnje. | Nedostaju paketi minuta, pravilo kada se troše i saldo na kartonu upisa. Storno ili promjena trajanja treba ostaviti trag. |
| Učenje i usvajanje | [Autoškola.hr](https://autoskola.hr/cjenik/) navodi grupe, aktivnost kandidata, zadatke, nastavne materijale i push. | Probni testovi i rezultati već postoje. Nedostaju zadaci za grupu, materijali, pregled aktivnosti po grupi i distribucija na budući klijent. |
| Podrška i stabilnost | [Firebase Release Monitoring](https://firebase.google.com/docs/release/release-monitoring) prikazuje stabilnost po verziji kada aplikacija šalje podatke. | Panel prikazuje verziju posljednje provjere licence. Budući klijent treba slati sesije i anonimizirane tehničke greške kako bi panel mogao razlikovati mrežni prekid od rušenja. |
| Poruke i marketing | [EKRA](https://www.ekra.it/en/driving-school-management) opisuje automatizirane poruke oko rezervacije. [RevenueWell](https://help.revenuewell.com/hc/en-us/articles/46046170263835-Insights-Communication-Analytics) pokazuje kategorije komunikacije i odjave, kao primjer iz drugog sektora. | Portal sada prima servisne poruke i promocije uz pristanak. Dodati predloške, statuse dostave, broj pregledanih poruka i izvještaj odjava kad postoje kanali i klijenti za mjerenje. |
| Operacije simulatora | [myDRIVESCHOOL](https://mydriveschool.com/wp-content/uploads/2025/08/MDS_USER_GUIDE_2025.pdf) opisuje pokretanje vježbi online i prijenos rezultata. | Sljedeća cjelina je licencirani početak sesije, ponovna provjera tokom rada i historija vježbi po polazniku i uređaju. |

Prioritet za proizvod je zatvoriti radni dan škole i stanje minuta obuke, potom povezati simulator s licencom i historijom vježbi. Mjerenje rušenja, distribucija verzija i push ulaze kad budu dostupni klijent, servisni račun i potvrđen način slanja.
