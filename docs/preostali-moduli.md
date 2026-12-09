# Dodatni moduli AutoŠkole

| Funkcionalnost | Scenario i autorizacija | Model podataka i audit | Acceptance i plan migracije |
|---|---|---|---|
| Probni testovi | Polaznik u svojoj aktivnoj autoškoli pokreće test i vidi svoje rezultate. Osoblje s dozvolom za ispite uređuje sadržaj. | Postojeće banke, pitanja, opcije, pokušaji i odgovori. Pokušaj čuva verziju upitnika. Audit bilježi nastanak i završetak. | Tačni odgovori skriveni prije predaje, rezultat i historija nakon predaje, tuđi pokušaj nedostupan. Dodati tenant opcijama i snapshot pokušaju. |
| Periodični izvještaj | Ovlašteno osoblje bira period i vidi naplatu po valuti, upise, praktične termine i položene ispite u okviru dozvola. | Postojeće tabele i audit `reports.viewed`. | Demo podaci daju očekivane zbirove, period i prava ograničavaju prikaz. Bez migracije. |
| Matična knjiga | Ovlašteno osoblje vidi godišnji pregled upisa i status obuke u aktivnoj autoškoli. | Postojeći upisi i polaznici, audit `register.viewed`. Pregled služi kao interna evidencija. | Provjeriti granice godine, izolaciju i vezu s postojećim CSV izvozom. Bez migracije. |
| Interno zakazivanje iz portala | Polaznik traži termin za svoj aktivni upis. Ovlašteno osoblje odlučuje o zahtjevu. | Tenant zahtjev za termin, postojeći praktični čas, audit zahtjeva i odluke. | Polaznik šalje i vidi samo vlastiti zahtjev. Odobrenje ne smije izazvati preklapanje. Aditivna migracija. |
| Dokumenti i naplata | Ovlašteno osoblje radi s predlošcima i fakturama svoje autoškole. | Predlošci se uvode po tržištu, pristup i izdavanje se auditiraju. Online naplata zavisi od ugovorenog pružaoca i potvrde kroz webhook. | Potvrditi službene obrasce, izdanje i porijeklo. Plaćanje provjeriti u sandboxu pružaoca prije aktivacije. |

## Pretplata autoškole

- **Scenario** — administrator platforme evidentira dogovoreni plan, mjesečni iznos, valutu i kraj trenutnog perioda. Ovlašteni predstavnik škole vidi uslove za svoju organizaciju.
- **Autorizacija** — platform admin uređuje preko postojeće Organization policy. Za čitanje u Practice panelu potrebno je aktivno članstvo u ulozi `owner` ili `admin`.
- **Model podataka** — trenutni ugovoreni uslovi na organizaciji. Naplata kandidata ostaje u tabelama faktura i uplata autoškole. Evidencija pretplate ne mijenja pristup postojećim organizacijama.
- **Audit** — postojeći `updated.organizations` bilježi aktera i nazive izmijenjenih polja.
- **Acceptance** — izmjena plana iz Platform panela vidljiva je ovlaštenom predstavniku te škole. Kandidat i drugi tenant nemaju pristup tom podatku.
- **Plan migracije** — aditivna migracija s praznim iznosom i statusom bez konfiguracije za postojeće škole.

BiH, Srbija i Hrvatska dijele operativne potrebe, dok se dokumenti prilagođavaju tržištu. Za poslovni model autoškola je kupac. Cenovnici i tokovi za autoškole su vidljivi kod hrvatskog Autoškola.hr i srpskog Vozača. [Autoškola.hr](https://autoskola.hr/cjenik/) · [Vozač](https://vozac.rs/) · [E-Autoškola BiH](https://e-autoskola.ba/) · [4driving Hrvatska](https://4driving.net/hr/cesta-pitanja)

## Podsjetnik u portalu i pregled upisa za štampu

- **Scenario** — polaznik na portalu vidi sljedeći zakazani čas unutar 24 sata. Osoblje otvara interni karton upisa, koji može sačuvati kao PDF iz preglednika.
- **Autorizacija** — podsjetnik koristi isti vlasnički upit kao portal. Pristup kartonu provjerava postojeća policy za upis i aktivno članstvo škole.
- **Model podataka** — postojeći termini, upis, polaznik i organizacija.
- **Audit** — otvaranje kartona bilježi događaj `enrollments.printed`. Podsjetnik je dio redovnog portala.
- **Acceptance** — zakazani čas unutar 24 sata vidljiv je vlasniku. Karton sadrži stvarne podatke upisa i oznaku interne evidencije.
- **Plan migracije** — bez izmjene šeme. Dostava podsjetnika van portala uvodi se posebno.

Postojeći polaznici povezani s korisničkim računom dobijaju odgovarajuće studentsko članstvo ako ga već nemaju. To članstvo se koristi za pristup vlastitim probnim testovima i zahtjevima za termin. Uloga osoblja se ne dodaje. Novi API upis kreira isto članstvo i studentski profil u jednoj transakciji.

## E-mail podsjetnici za čas

- **Scenario** — kada je dostava uključena, scheduler šalje podsjetnik polazniku sa povezanim korisničkim e-mailom za zakazani čas u naredna 24 sata.
- **Autorizacija** — sistemski posao ulazi u svaku aktivnu autoškolu zasebno i postavlja njen PostgreSQL kontekst. Sadržaj je ograničen na naziv škole i termin vlastitog časa.
- **Model podataka** — čas pamti datum termina za koji je podsjetnik već poslan. Promjena termina omogućava novi podsjetnik.
- **Audit** — uspješna dostava bilježi `lesson.reminder_sent`. Neuspjela SMTP dostava ostavlja termin podobnim za ponovni pokušaj.
- **Acceptance** — lokalni Mailpit dobija podsjetnik, a drugi prolaz za isti termin ne šalje ponovo.
- **Plan migracije** — dodati nullable oznaku na čas. Dostava je isključena dok se izričito ne podesi SMTP i uključi `LESSON_REMINDERS_ENABLED`.

Provjera API-ja obuhvata prijavu s UUID korisnikom i ponovljenu predaju istog testa. Migracija za Sanctum zadržava postojeće identifikatore tokena, prilagođava polimorfni ključ UUID korisnicima i dodaje vrijeme izmjene koje Sanctum koristi.
