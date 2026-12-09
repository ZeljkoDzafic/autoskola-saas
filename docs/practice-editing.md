# Uređivanje podataka u Practice OS-u

- **Scenario** — osoblje dodaje i uređuje lokacije, instruktore, vozila, polaznike, upise, časove, ispite i fakture. Za praktični čas korisnik bira upis polaznika, instruktora, vozilo i termin te evidentira dolazak. Status časa i prisustvo su odvojeni.
- **Autorizacija** — svaka operacija prolazi postojeće policy provjere. Aktivna organizacija se određuje iz članstva. Povezani zapisi se učitavaju i provjeravaju po `organization_id`. Vlasnik zapisa se određuje na serveru.
- **Model podataka** — jedna praktična lekcija pripada jednom upisu. Prisustvo se evidentira na lekciji. Instruktor ima kontakt, podatke o licenci i napomene, a faktura ima valutu, opis, datume, iznos i status.
- **Audit** — upisi i izmjene bilježe se u `access_audit_logs`, u istoj transakciji, s identitetom aktera i organizacije.
- **Acceptance provjera** — korisnik može kreirati i urediti podatke, zabilježiti dolazak ili izostanak i ponovo učitati ekran. Nevažeći termin i zapis druge organizacije moraju biti odbijeni. Izmjena mora ostaviti audit događaj.
- **Migracija** — dodati polja uz kompatibilne početne vrijednosti. Postojeći no-show časovi vode se kao izostanak. Ostali postojeći časovi imaju neevidentirano prisustvo do pregleda osoblja. Ažurirati SQL snapshot.

Grupna teorijska nastava koristi postojeći model termina i prijava. Osoblje s dozvolom za raspored uređuje termin i evidentira pojedinačno prisustvo. Postojeće potvrđeno prisustvo prelazi u status „prisustvovao“, a ostale postojeće prijave u „nije evidentirano“. Upis po polazniku je jedinstven, a novo kreiranje poštuje kapacitet termina. I prijava i izmjena prisustva idu u audit. Provjera uključuje jedan grupni termin s više demo prijava.
