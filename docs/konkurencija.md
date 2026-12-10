# Pregled konkurencije i plan za AutoŠkolu

Pregled javno opisanih funkcija, 8. decembar 2026.

| Oblast | Javno opisane funkcije | AutoŠkola |
|---|---|---|
| Kandidati i dokumenti | Matična knjiga, ugovori, štampane uplatnice, prijave, potvrde, uvjerenja i putni nalozi. [E-Autoškola](https://e-autoskola.ba/) | Dostupni su polaznici, upisi, ispiti i godišnji CSV upisa. Preostaju matična knjiga i predlošci dokumenata. |
| Finansije | Rate, evidencija plaćanja, prikaz obaveza i periodični izvještaji. [E-Autoškola](https://e-autoskola.ba/), [e-Instruktor](https://www.e-instruktor.com/) | Dostupni su fakture, ručno knjiženje uplata i saldo. Preostaju planovi rata, periodični izvještaji i online naplata. |
| Raspored i resursi | Dnevni i sedmični prikaz, sprječavanje duplih termina, samo­zakazivanje, podsjetnici i obavijesti. [Vozački PRO](https://vozacki.online/bs/softver-za-autoskole/), [Drive Scout](https://drivescout.com/features/) | Dostupni su sedmični raspored, prisustvo i provjera preklapanja. Preostaju samozakazivanje i obavijesti. |
| Učenje i napredak | Probni testovi, rezultati, evidencija napretka, materijali i saradnja s instruktorima. [Vozač](https://vozac.rs/), [Vozački.online](https://vozacki.online/bs/) | Postoje API i modeli za testove, pitanja i napredak. Potrebni su uređivanje sadržaja i kompletan tok u portalu. |
| Izvještaji i integracije | Prolaznost, finansijski i instruktorski izvještaji, internetska plaćanja i veza sa sajtom škole. [e-Instruktor](https://www.e-instruktor.com/), [Drive Scout](https://drivescout.com/features/) | Potrebni su izvještaji po periodu, prikladni formati izvoza i integracije ugovorenih pružalaca usluga. |

## Plan i prioriteti (ažurirano 10. 12. 2026)

Detalji su u [specifikaciji 001](../.specify/specs/001-competitive-parity/spec.md), [planu](../.specify/specs/001-competitive-parity/plan.md) i [zadacima](../.specify/specs/001-competitive-parity/tasks.md). Ovo je preporuka za ljudski pregled; podaci o konkurenciji mogu biti zastarjeli.

- **Prepoznate praznine:** online naplata, samozakazivanje po slobodnim terminima (danas zahtjev i odobrenje), službeni obrasci i matična knjiga, SMS/Viber podsjetnici, pogled za instruktora, izvještaj prolaznosti, forma vozila (servis, gorivo, registracija), banka pitanja bez polja izvora/licence.
- **Mogući diferencijatori:** simulator s licencom uređaja, šest jezika, sigurnosni model (RLS), cjelovit tok polaznika (rate, minute paketa, portal, ICS). Cjenovno sidro konkurencije: 1-49 EUR mjesečno.
- **P0 (sedmica):** javni tekst bez fiskalizacije, službene matične knjige i samozakazivanja; forma vozila s upozorenjem 30 dana prije isteka registracije.
- **P1 (30 dana):** samozakazivanje, SMS podsjetnici, instruktorski pogled, izvještaj prolaznosti, servis i gorivo po vozilu, dnevnici i matična knjiga (nakon pravnog odgovora), pilot u 2-3 škole u BiH.
- **P2 (90 dana):** online naplata, fiskalizacija jedne jurisdikcije, roditeljski pristup, banka pitanja s pravnim osnovom, obrasci za ostale države nakon pravnog pregleda.
- **Pravno (nepotvrđeno):** BiH pravilnik čl. 29 (matična knjiga), čl. 15-16 (dnevnici), čl. 31/2 (elektronski oblik ima pravnu težinu tek uz odluku nadležnog organa). Za ostale države nema potvrde. Treba advokat.

Redoslijed rada: finansije i raspored, zatim dosje i dokumenti, portal i testovi, izvještaji i integracije. Službeni predlošci i integracije vode se po konkretnom tržištu i nadležnom organu.

## Uplate i saldo

- **Scenario** — osoblje knjiži jednu ili više uplata po fakturi i vidi zbir potvrđenih uplata i saldo.
- **Autorizacija** — postojeće dozvole za finansije. Veza na fakturu i svi iznosi filtriraju se po aktivnoj organizaciji.
- **Model podataka** — postojeće tabele faktura i uplata. Knjiženje koristi valutu fakture. Pozitivan saldo je iznos za uplatu, a negativan iznos predstavlja preplatu.
- **Audit** — postojeći događaji `created.payments` i `updated.payments` bilježe aktera i izmijenjena polja.
- **Acceptance provjera** — faktura 150 BAM s potvrđenom uplatom 50 BAM prikazuje saldo 100 BAM. Uplata na čekanju ne mijenja saldo. Veza s fakturom druge organizacije se odbija.
- **Plan migracije** — koristi postojeću šemu i RLS. Stare fakture bez dodijeljene valute prikazuju postojeće podatke, a valuta se mora unijeti prije nove uplate.

## Preklapanje termina

- **Scenario** — osoblje zakazuje ili pomjera čas. Instruktor, vozilo i praktični termin polaznika ne mogu biti dvostruko zauzeti. Uzastopni termini smiju dodirivati granice.
- **Autorizacija** — postojeća dozvola za raspored i ograničenje na aktivnu organizaciju.
- **Model podataka** — koristi postojeće praktične i teorijske časove. Otkazani praktični časovi izuzeti su iz provjere.
- **Audit** — uspješan upis ili izmjena koristi postojeće audit događaje modela.
- **Acceptance provjera** — preklapanje instruktora između teorijskog i praktičnog časa daje jasnu grešku. Termin koji počinje kada prethodni završava smije se sačuvati.
- **Plan migracije** — bez promjene šeme. Postojeći termini se ne pomjeraju. Snimanje iz panela serijalizira se po organizaciji, uz ponovnu provjeru preklapanja u istoj transakciji.

## Sedmični raspored

- **Scenario** — osoblje bira sedmicu i vidi praktične i teorijske termine po danima.
- **Autorizacija** — postojeći pristup evidenciji časa u aktivnoj organizaciji.
- **Model podataka** — pregled koristi postojeće termine i veze s instruktorima, vozilima i polaznicima.
- **Audit** — `schedule.viewed` bilježi aktera, organizaciju i početak sedmice. Uređivanje se otvara u postojećim resursima i koristi njihov audit.
- **Acceptance provjera** — radna sedmica prikazuje oba tipa termina. Prethodna i naredna sedmica imaju stabilne linkove. Tuđi termini se ne učitavaju.
- **Plan migracije** — koriste se postojeće tabele.

## CSV izvoz upisa

- **Scenario** — osoblje bira godinu i preuzima upise iz te godine radi internog pregleda.
- **Autorizacija** — koristi se pravo čitanja upisa i aktivno članstvo osoblja.
- **Model podataka** — postojeći upisi i ime polaznika. Izvoz uključuje datum, ime, kategoriju i status.
- **Audit** — `enrollments.exported` bilježi aktera, organizaciju, godinu i broj redova.
- **Acceptance provjera** — preuzimanje sadrži samo upise odabrane godine i aktivne organizacije. Vrijednost koja izgleda kao formula izvozi se kao tekst.
- **Plan migracije** — bez izmjene šeme.
