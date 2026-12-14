<?php

// Kanonski tekst (srpski, ekavica, latinica). Nacrt: klauzule označene [ČEKA PRAVNI PREGLED] piše/potvrđuje advokat (docs/LEGAL.md).

return [
    'banner_title' => 'Nacrt dokumenta, nije pravno pregledan',
    'banner_text' => 'Ovaj tekst je radna verzija i ne smije se smatrati konačnim pravnim dokumentom. Dijelovi označeni sa :pending čekaju advokata.',
    'nav_label' => 'Pravne informacije',
    'nav' => [
        'terms' => 'Uslovi korišćenja',
        'privacy' => 'Politika privatnosti',
        'cookies' => 'Politika kolačića',
        'dpa' => 'Obrada podataka',
        'imprint' => 'Pravne informacije',
        'request' => 'Zahtev za podatke',
    ],
    'footer_label' => 'Pravno',
    'languages' => 'Jezici',
    'version_line' => 'Verzija dokumenta: :version (nacrt). Ažurirano: :date.',
    'register_accept' => 'Prihvatam :terms i potvrđujem da sam pročitao/la :privacy.',
    'register_accept_terms' => 'uslove korišćenja',
    'register_accept_privacy' => 'politiku privatnosti',
    'register_required' => 'Za nastavak je potrebno prihvatiti uslove korišćenja i politiku privatnosti.',
    'register_version' => 'Verzija dokumenata: :version.',
    'admin_warning' => 'Pravni tekstovi su nacrt i nisu pravno pregledani (LEGAL_REVIEWED=false). Ne objavljivati proizvod javno dok advokat ne odobri tekstove.',
    'processors' => [
        'head' => ['Naziv', 'Svrha', 'Kategorije podataka', 'Lokacija obrade', 'Uloga'],
        'type_processor' => 'Podobrađivač',
        'type_authority' => 'Primalac po zakonu (organ vlasti)',
        'none' => 'Nema uključenih dodatnih servisa.',
        'note' => 'Spisak se generiše iz servisa koji su u ovoj instalaciji stvarno uključeni i podešeni; isključeni kanali i provajderi se ne navode. Lokacije obrade su pretpostavke koje se potvrđuju prije objave i prilažu se uz ugovor o obradi :pending',
    ],
    'cookies' => [
        'head' => ['Naziv', 'Svrha', 'Trajanje', 'Vrsta'],
        'session' => [
            'purpose' => 'Održava prijavu (osoblje, vlasnik) i izabrani jezik prikaza.',
            'type' => 'Neophodan (sesija)',
        ],
        'xsrf' => [
            'purpose' => 'Zaštita obrazaca od lažnih zahteva (CSRF).',
            'type' => 'Neophodan (sigurnost)',
        ],
        'lang' => [
            'purpose' => 'Pamti izabrani jezik prikaza (postavlja se tek kad izaberete jezik).',
            'type' => 'Funkcionalan',
        ],
        'demo' => [
            'purpose' => 'Povezuje anonimni demo test sa vašim pregledačem (važi 7 dana, samo uz pokrenut demo test).',
            'type' => 'Funkcionalan (demo test)',
        ],
    ],
    'company' => [
        'name' => 'Naziv',
        'address' => 'Adresa',
        'id_number' => 'JIB / matični broj',
        'vat_number' => 'PDV broj',
        'registration' => 'Registracija',
        'representative' => 'Odgovorno lice',
        'email' => 'E-pošta',
        'phone' => 'Telefon',
        'privacy_email' => 'Kontakt za zaštitu podataka i zahteve',
    ],
    'request' => [
        'kind' => 'Vrsta zahteva',
        'kinds' => [
            'access' => 'Pristup mojim podacima',
            'rectification' => 'Ispravka podataka',
            'erasure' => 'Brisanje podataka',
            'objection' => 'Prigovor na obradu',
            'other' => 'Drugo',
        ],
        'name' => 'Ime i prezime',
        'contact' => 'E-pošta za odgovor',
        'details' => 'Opis zahteva (bez zdravstvenih podataka i bez lozinki)',
        'submit' => 'Pošalji zahtev',
        'sent' => 'Zahtev je poslat. Odgovor stiže na navedenu e-adresu.',
        'no_email' => 'Kontakt adresa za zahteve još nije podešena (LEGAL_PRIVACY_EMAIL). Do tada se obratite licu navedenom na stranici Pravne informacije :pending',
    ],
    'inventory' => [
        'head' => ['Kategorija podataka', 'Svrha', 'Pravni osnov', 'Rok čuvanja'],
        'rows' => [
            [
                'Polaznik: ime i prezime, e-pošta, telefon, JMBG, datum rođenja, datoteka lekarskog uverenja, upis, termini vožnje, ocene veština, ispiti, računi i uplate',
                'Evidencija obuke i vođenje škole (škola je rukovalac)',
                'Izvršenje ugovora sa polaznikom, zakonske obaveze škole :pending',
                'Određuju propisi o autoškolama i računovodstvu :pending; nalog polaznika se anonimizuje :grace dana nakon potvrđenog zahteva; neaktivni polaznici: predlog :inactive_months meseci (nepotvrđeno) :pending',
            ],
            [
                'Matična knjiga i evidencije obuke',
                'Zakonska evidencija škole',
                'Zakonska obaveza škole :pending',
                'Ne brišu se po zahtevu dok advokat ne potvrdi rok :pending',
            ],
            [
                'Maloletni polaznik i roditelj/staratelj: ime roditelja, odnos, osnov pristanka, e-pošta (opciono), tajna veza za pregled napretka',
                'Roditeljski pregled napretka (samo čitanje)',
                'Pristanak roditelja/staratelja i polaznika :pending',
                'Veza važi najviše :guardian_days dana (zadano :guardian_default_days) i prestaje opozivom, istekom ili punoletstvom; istekle veze se pregledaju nakon :guardian_months meseca',
            ],
            [
                'Rezultati simulatora: sesija, scenario, trajanje, bodovi, prekršaji (tip, vreme, položaj na putu, slobodan tekst napomene do 200 znakova), da li je položeno',
                'Obuka i ocena vožnje u simulatoru',
                'Izvršenje ugovora (škola je rukovalac) :pending',
                'Uz evidenciju polaznika :pending',
            ],
            [
                'Rang lista: pseudonim i rezultat (samo uz saglasnost)',
                'Motivacija polaznika',
                'Saglasnost',
                'Do povlačenja saglasnosti :pending',
            ],
            [
                'Saglasnost za poruke o ispitu (exam_messages) sa verzijom teksta i vremenom; povezani kanali (Telegram, Viber, telefon)',
                'Obaveštenja o ispitu i podsetnici',
                'Saglasnost',
                'Do opoziva; dnevnik poruka :msg_months meseci; kodovi za povezivanje kanala :code_months mesec',
            ],
            [
                'Nalog za demo test: e-pošta, lozinka (heširana), odgovori na demo testu, opciona saglasnost za marketing, evidencija pristanka na uslove (verzija i vreme)',
                'Besplatan demo test i pristup rezultatu',
                'Izvršenje ugovora; marketing samo uz saglasnost :pending',
                'Do brisanja naloga (/zahtjev-za-podatke/brisanje) :pending',
            ],
            [
                'Nalog osoblja škole: ime, e-pošta, uloge, drugi faktor (kod e-poštom, opciono TOTP)',
                'Pristup panelu škole',
                'Izvršenje ugovora sa školom, legitimni interes (bezbednost)',
                'Trajanje ugovora; nakon toga :pending',
            ],
            [
                'Zapisnik pristupa (audit): ko, šta i kada; bez lozinki i tokena',
                'Bezbednost i dokaz o pristupu',
                'Legitimni interes, zakonske obaveze :pending',
                'Dopisuje se i ne menja; rok nije definisan u kodu :pending',
            ],
            [
                'Javni profil škole u imeniku: naziv, grad, opština, adresa, telefon, e-pošta, veb sajt, kategorije; ocene polaznika i galerija preuzetih profila',
                'Javni imenik autoškola',
                'Legitimni interes :pending',
                'Do ispravke ili uklanjanja; zahtev za uklanjanje se obrađuje u roku od :days dana :pending',
            ],
            [
                'Zahtevi za brisanje/izvoz naloga (red bez ličnih podataka)',
                'Dokaz o izvršenju zahteva',
                'Zakonska obaveza / legitimni interes :pending',
                ':request_months meseci',
            ],
        ],
    ],
    'sub' => [
        'hetzner' => [
            'name' => 'Hetzner Online GmbH',
            'purpose' => 'Hosting servera i baze podataka',
            'data' => 'Svi podaci aplikacije',
            'location' => 'Nemačka ili Finska (zavisi od regije na kojoj je postavljen sistem) [PROVJERA lokacije]',
        ],
        'cloudflare' => [
            'name' => 'Cloudflare, Inc.',
            'purpose' => 'DNS, proxy i zaštita saobraćaja',
            'data' => 'IP adresa, tehnički podaci o saobraćaju',
            'location' => 'Globalna mreža, SAD [PROVJERA lokacije]',
        ],
        'brevo' => [
            'name' => 'Brevo (Sendinblue SAS)',
            'purpose' => 'Slanje e-pošte (kodovi za prijavu, obaveštenja)',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Francuska, EU [PROVJERA lokacije]',
        ],
        'resend' => [
            'name' => 'Resend, Inc.',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'SAD (moguć EU region) [PROVJERA lokacije]',
        ],
        'mailjet' => [
            'name' => 'Mailjet (Sinch)',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Francuska, EU [PROVJERA lokacije]',
        ],
        'sendpulse' => [
            'name' => 'SendPulse',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'mailtrap' => [
            'name' => 'Mailtrap',
            'purpose' => 'Slanje e-pošte (produkcijski nalog)',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'smtp_other' => [
            'name' => 'SMTP provajder (podešen u okruženju)',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Zavisi od provajdera [PROVJERA lokacije]',
        ],
        'telegram' => [
            'name' => 'Telegram Messenger',
            'purpose' => 'Poruke preko Telegram bota (samo uz povezan nalog)',
            'data' => 'Telegram ID, sadržaj poruke',
            'location' => 'Više regija [PROVJERA lokacije]',
        ],
        'viber' => [
            'name' => 'Viber Media S.à r.l. (Rakuten)',
            'purpose' => 'Poruke preko Viber naloga (samo uz povezan nalog)',
            'data' => 'Viber ID, sadržaj poruke',
            'location' => 'Luksemburg, Japan [PROVJERA lokacije]',
        ],
        'infobip' => [
            'name' => 'Infobip',
            'purpose' => 'SMS poruke',
            'data' => 'Broj telefona, tekst poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'fiscal_fbi' => [
            'name' => 'Poreska uprava FBiH (fiskalizacija)',
            'purpose' => 'Fiskalni računi (prijem po zakonu; škola ih šalje preko lokalnog fiskalnog uređaja ili ovlašćenog servisera)',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'BiH',
        ],
        'fiscal_rs' => [
            'name' => 'Poreska uprava Republike Srpske (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'BiH',
        ],
        'fiscal_serbia' => [
            'name' => 'Poreska uprava Srbije (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'Srbija',
        ],
        'fiscal_mk' => [
            'name' => 'Uprava za javne prihode Severne Makedonije (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'Severna Makedonija',
        ],
        'monri' => [
            'name' => 'Monri Payments',
            'purpose' => 'Kartična plaćanja školarine (samo ako je škola uključila online naplatu)',
            'data' => 'Iznos, referenca naloga, podaci o plaćanju koje unosi platilac',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
    ],
    'pages' => [
        'terms' => [
            'title' => 'Uslovi korišćenja',
            'lead' => 'Uslovi za korišćenje platforme Vozačka (autoškole, polaznici, javni imenik, demo test). Radna verzija; klauzule označene :pending piše i potvrđuje advokat.',
            'sections' => [
                [
                    'h' => '1. Ko smo i šta nudimo',
                    'p' => [
                        'Platformu izdaje :company (podaci na stranici Pravne informacije). Vozačka je softver za autoškole (evidencija polaznika, termini, ispiti, računi, simulator vožnje), portal za polaznike i javni imenik autoškola.',
                        'Platforma nije autoškola i ne izdaje dozvole: obuku sprovodi škola, a ispit polažete pred nadležnim organom. Demo test i vežbanje su pomoć u učenju i ne garantuju ishod ispita.',
                    ],
                ],
                [
                    'h' => '2. Nalog i prijava',
                    'p' => [
                        'Škola otvara naloge polaznika i osoblja. Osoblje se prijavljuje uz drugi faktor (kod e-poštom, opciono TOTP). Demo test se može raditi bez naloga; rezultat se otključava besplatnom registracijom uz potvrdu e-pošte. Čuvajte pristupne podatke; odgovorni ste za aktivnosti na svom nalogu.',
                    ],
                ],
                [
                    'h' => '3. Autoškole (poslovni korisnici)',
                    'p' => [
                        'Škola je rukovalac podacima svojih polaznika i odgovorna je za zakonitost obrade, vođenje evidencija propisanih zakonom, obaveštavanje polaznika, pristanak roditelja za maloletne polaznike i tačnost unetih podataka. Platforma je u tom odnosu obrađivač; pogledajte Obrada podataka. :pending',
                    ],
                ],
                [
                    'h' => '4. Termini i otkazivanje',
                    'p' => [
                        'Pravila termina vožnje, otkazivanja i plaćanja određuje škola. Platforma samo omogućava zakazivanje i evidenciju.',
                    ],
                ],
                [
                    'h' => '5. Plaćanja i računi',
                    'p' => [
                        'Online naplata postoji samo ako je škola uključila provajdera plaćanja; tada se kartična plaćanja obrađuju preko provajdera iz liste podobrađivača. Povraćaj, rate, potrošačka prava i fiskalni računi zavise od škole i važećih propisa. :pending',
                    ],
                ],
                [
                    'h' => '6. Simulator vožnje',
                    'p' => [
                        'Simulator beleži rezultate vožnje (bodove, prekršaje, trajanje) i prikazuje ih polazniku i školi. Rezultat u simulatoru nije zvanična ocena vožnje. Podaci simulatora su opisani u Politici privatnosti.',
                    ],
                ],
                [
                    'h' => '7. Javni imenik i ocene',
                    'p' => [
                        'Imenik sadrži javno dostupne poslovne podatke škola. Profil koji škola nije preuzela označen je kao nepotvrđen. Škola može preuzeti profil, tražiti ispravku ili uklanjanje. Sadržaj (ocene, galerija) možete prijaviti preko stranice Prijavi sadržaj. Pravila javnog sadržaja i moderacije čekaju advokata. :pending',
                    ],
                ],
                [
                    'h' => '8. Zabranjena upotreba',
                    'p' => [
                        'Zabranjeni su neovlašćen pristup, zaobilaženje zaštite, unos tuđih podataka bez ovlašćenja, lažno predstavljanje, automatizovano prikupljanje podataka i svaka upotreba protivna propisima.',
                    ],
                ],
                [
                    'h' => '9. Maloletna lica',
                    'p' => [
                        'Uslovi za korišćenje platforme od strane maloletnih lica i potrebna saglasnost roditelja ili staratelja određuju se uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '10. Cene i pretplata škola',
                    'p' => [
                        'Cene, probni period, otkazivanje i povraćaj za škole određuju se ugovorom ili ponudom. :pending',
                    ],
                ],
                [
                    'h' => '11. Odgovornost i ograničenja',
                    'p' => [
                        'Ograničenja odgovornosti, dostupnost usluge i odgovornost za fiskalne i druge greške uređuje advokat. :pending',
                    ],
                ],
                [
                    'h' => '12. Izmene uslova',
                    'p' => [
                        'Uslove možemo menjati; važeća verzija je :version. O bitnim izmenama obaveštavamo korisnike. :pending',
                    ],
                ],
                [
                    'h' => '13. Merodavno pravo i nadležnost',
                    'p' => [
                        'Merodavno pravo, nadležni sud i potrošački propisi određuju se uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '14. Kontakt',
                    'p' => ['Podaci o izdavaocu i kontakt su na stranici Pravne informacije.'],
                ],
            ],
        ],
        'privacy' => [
            'title' => 'Politika privatnosti',
            'lead' => 'Kako Vozačka obrađuje lične podatke polaznika, osoblja škola i posetilaca. Radna verzija; klauzule označene :pending potvrđuje advokat.',
            'sections' => [
                [
                    'h' => '1. Ko je rukovalac, a ko obrađivač',
                    'p' => [
                        'Za podatke polaznika koje škola vodi (upis, termini, ispiti, računi, matična knjiga, rezultati simulatora), rukovalac (kontrolor) je autoškola, a :company je obrađivač koji ih obrađuje po uputstvima škole.',
                        'Za naloge osoblja, bezbednosne zapise, naplatu pretplate, demo test, javni imenik (nepreuzeti profili) i portal polaznika (nalog), :company je rukovalac. Granica uloga za portal i imenik čeka advokata. :pending',
                        'Kontakt za zaštitu podataka: :email.',
                    ],
                ],
                [
                    'h' => '2. Koje podatke obrađujemo',
                    'p' => [
                        'Tabela navodi kategorije, svrhu, pravni osnov i rok čuvanja. Osnovi i rokovi su predlog; rokovi iz koda su navedeni brojkom, ostalo čeka advokata.',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Svrhe i pravni osnovi',
                    'p' => [
                        'Svrhe su evidencija i izvođenje obuke, prijava i bezbednost, termini, obaveštenja o ispitu (uz saglasnost), naplata, javni imenik, demo test i, uz saglasnost, marketing. Pravni osnov po svrsi je naveden u tabeli. :pending',
                        'Kao pretpostavku za advokata navodimo novi Zakon o zaštiti ličnih podataka BiH ("Sl. glasnik BiH" 12/25), usklađen sa GDPR-om :verify. Nije potvrđeno ni da li zamenjuje raniji zakon :pending',
                    ],
                ],
                [
                    'h' => '4. Posebne kategorije i osetljivi podaci',
                    'p' => [
                        'Platforma čuva JMBG, datum rođenja i datoteku lekarskog uverenja polaznika (podatak o zdravstvenoj sposobnosti). Da li i kada se na njih primenjuje poseban režim, utvrđuje advokat. :pending',
                        'Pri brisanju naloga polaznika datoteka lekarskog uverenja se briše, a JMBG i datum rođenja se uklanjaju iz evidencije polaznika.',
                    ],
                ],
                [
                    'h' => '5. Maloletni polaznici i roditeljski pregled',
                    'p' => [
                        'Škola može izdati roditelju ili staratelju tajnu vezu (/roditelj/{token}) samo za maloletnog polaznika (mlađeg od 18 godina sa upisanim datumom rođenja), uz zabeležen pristanak (pisani u dosijeu ili lično u školi). Veza je samo za čitanje, bez prijave, važi najviše :guardian_days dana (zadano :guardian_default_days) i prestaje opozivom, istekom ili punoletstvom polaznika.',
                        'Neobavezna obaveštenja roditelju o rokovima e-poštom šalju se samo uz upisanu e-poštu i zabeležen pristanak, bez navođenja vrste roka.',
                        'Granica punoletstva po državama, starosna granica za usluge informacionog društva (pretpostavka 16 godina prema Zakonu 12/25 :verify), pravni osnov pristupa roditelja i saglasnost roditelja za nalog maloletnika čekaju advokata. :pending',
                        'Rang lista i javni sadržaj: maloletnici ne učestvuju u rang listi dok vlasnik i advokat ne odluče drugačije.',
                    ],
                ],
                [
                    'h' => '6. Simulator vožnje',
                    'p' => [
                        'Simulator šalje na server rezultat sesije: oznaku sesije, scenario, trajanje, bodove, prekršaje (tip, vreme, položaj na putu, bodovi i slobodan tekst napomene do 200 znakova) i da li je vožnja položena. Napomena je slobodan tekst i može sadržati lične podatke; škola ga ne bi trebalo da unosi. Rezultate vide polaznik i njegova škola; izvoz i brisanje naloga obuhvataju podatke simulatora.',
                        'Rang lista koristi pseudonim, samo uz izričito učešće, i prikazuje se tek kad ima bar :min_leaderboard učesnika (u maloj grupi pseudonim može biti prepoznatljiv).',
                        'Da li simulator šalje snimke vožnje ili telemetriju van uređaja nije potvrđeno u ovom repou i mora se proveriti pre objave :pending :verify.',
                    ],
                ],
                [
                    'h' => '7. Poruke o ispitu i kanali',
                    'p' => [
                        'Poruke o ispitu (exam_messages) šalju se samo uz saglasnost polaznika, sa zapisanom verzijom teksta i vremenom (podešavanje je zadano uključeno; da li je to prihvatljivo kao servisna poruka ili traži izričit pristanak, čeka advokata :pending). Kanali (e-pošta, SMS, Viber, Telegram) su isključeni dok ih ne uključi škola i dok nisu podešeni; Viber i Telegram zahtevaju da polaznik sam poveže nalog. Dnevnik poruka se čuva :msg_months meseci.',
                    ],
                ],
                [
                    'h' => '8. Primaoci i podobrađivači',
                    'p' => [
                        'Lista se generiše iz servisa koji su u ovoj instalaciji uključeni i podešeni.',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '9. Prenos van BiH',
                    'p' => [
                        'Pojedini podobrađivači rade van BiH i EGP. Mehanizam prenosa i uslovi se utvrđuju uz advokata i prilažu ugovoru o obradi. :pending',
                    ],
                ],
                [
                    'h' => '10. Rokovi čuvanja',
                    'p' => [
                        'Rokovi su navedeni u tabeli iz odeljka 2. Rok čuvanja matične knjige i evidencije obuke nije potvrđen; zato se unosi u matičnu knjigu ne brišu po zahtevu polaznika dok advokat ne potvrdi rok. :pending',
                    ],
                ],
                [
                    'h' => '11. Vaša prava',
                    'p' => [
                        'Imate pravo na pristup, ispravku, brisanje, ograničenje, prenosivost i prigovor, kao i pravo da povučete saglasnost.',
                        'Polaznik može sam izvesti podatke, tražiti brisanje (sa rokom opoziva :grace dana), povući saglasnost za poruke i izaći iz rang liste u portalu (Privatnost). Bez prijave: /zahtjev-za-podatke/izvoz i /zahtjev-za-podatke/brisanje (veza za potvrdu važi :link_hours h i može se iskoristiti jednom).',
                        'Ostale zahteve podnesite preko stranice Zahtev za podatke ili na :email. Interni rok odgovora je :days dana :verify.',
                    ],
                ],
                [
                    'h' => '12. Automatizovano odlučivanje',
                    'p' => [
                        'Platforma ne donosi automatizovane odluke sa pravnim dejstvom. Pokazatelji spremnosti za ispit i rizika su pomoć osoblju škole, a ne odluka.',
                    ],
                ],
                [
                    'h' => '13. Javni imenik i nepreuzeti profili',
                    'p' => [
                        'Imenik autoškola sadrži javno dostupne poslovne podatke (naziv, adresa, telefon, e-pošta, veb sajt, kategorije). Za profile koje škola nije preuzela izvor podataka i pravni osnov (legitimni interes) čekaju advokata. :pending',
                        'Ispravka ili uklanjanje: svaki nepreuzeti profil ima vezu za ispravku/uklanjanje (/profil/{profil}/ukloni); zahtev pregleda administrator. Možete pisati i na :email. Rok za odgovor: :days dana :verify. Neprikladan sadržaj prijavite na stranici Prijavi sadržaj.',
                        'Ocene u imeniku daju polaznici škole; objavljene ocene su javne. Anonimnost autora i pravila moderacije čekaju advokata. :pending',
                    ],
                ],
                [
                    'h' => '14. Kolačići',
                    'p' => [
                        'Koristimo samo neophodne i funkcionalne kolačiće; nema analitike ni marketinških kolačića. Detalji su u Politici kolačića.',
                    ],
                ],
                [
                    'h' => '15. Sigurnost',
                    'p' => [
                        'Primenjene mere uključuju izolaciju podataka po školi na nivou baze (RLS), drugi faktor za osoblje, zapisnik pristupa koji se ne može menjati, heširane lozinke i tajne veze, ograničenje broja pokušaja. Nijedna mera ne garantuje potpunu sigurnost.',
                    ],
                ],
                [
                    'h' => '16. Pritužba nadzornom organu',
                    'p' => [
                        'Pritužbu možete podneti nadležnom nadzornom organu (Agencija za zaštitu ličnih podataka u BiH) :verify.',
                    ],
                ],
                [
                    'h' => '17. Izmene i verzija',
                    'p' => [
                        'Važeća verzija dokumenta je :version. O bitnim izmenama obaveštavamo korisnike. :pending',
                    ],
                ],
            ],
        ],
        'cookies' => [
            'title' => 'Politika kolačića',
            'lead' => 'Koje kolačiće koristi Vozačka. Nema analitike ni marketinga, zato nema ni banera za saglasnost.',
            'sections' => [
                [
                    'h' => '1. Šta koristimo',
                    'p' => [
                        'Tabela se generiše iz podešavanja aplikacije (naziv i trajanje sesije). Aplikacija ne koristi lokalno skladište preglednika ni servisne radnike.',
                    ],
                    'block' => 'cookies',
                ],
                [
                    'h' => '2. Analitika i marketing',
                    'p' => [
                        'Ne koristimo analitičke ni marketinške kolačiće i ne ugrađujemo alate trećih strana za praćenje. Zato je dovoljna ova informacija, bez banera. Ako se to promeni, dodaćemo baner i evidenciju saglasnosti pre uvođenja. :pending',
                    ],
                ],
                [
                    'h' => '3. Kako upravljati',
                    'p' => [
                        'Neophodne kolačiće nije moguće isključiti bez gubitka prijave. Kolačiće možete obrisati u podešavanjima preglednika.',
                    ],
                ],
            ],
        ],
        'dpa' => [
            'title' => 'Obrada podataka (obrađivač)',
            'lead' => 'Javno obaveštenje o odnosu obrade: autoškola je rukovalac, :company je obrađivač. Ovo nije potpisan ugovor; potpisani ugovor o obradi (DPA) traži se na :email. Radna verzija.',
            'sections' => [
                [
                    'h' => '1. Predmet, trajanje, priroda i svrha',
                    'p' => [
                        'Platforma obrađuje podatke škole o polaznicima, osoblju i obuci radi vođenja evidencija, zakazivanja, naplate, simulatora i komunikacije, u trajanju ugovora sa školom. :pending',
                    ],
                ],
                [
                    'h' => '2. Vrste podataka i kategorije lica',
                    'p' => [
                        'Kategorije podataka i lica su navedene u tabeli (polaznici, maloletni polaznici i roditelji, osoblje škole).',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Uputstva rukovaoca',
                    'p' => [
                        'Obrađivač obrađuje podatke samo po dokumentovanim uputstvima škole i ne koristi ih za sopstvene svrhe.',
                    ],
                ],
                [
                    'h' => '4. Poverljivost',
                    'p' => ['Osoblje sa pristupom je obavezno na poverljivost. :pending'],
                ],
                [
                    'h' => '5. Mere sigurnosti',
                    'p' => [
                        'Izolacija podataka po školi na nivou baze (RLS), uloge i dozvole, drugi faktor za osoblje, zapisnik pristupa koji se ne može menjati, heširane lozinke, ograničenje broja pokušaja. Potpun opis mera čeka advokata i tehnički pregled. :pending',
                    ],
                ],
                [
                    'h' => '6. Podobrađivači',
                    'p' => [
                        'Lista ispod se generiše iz servisa koji su u ovoj instalaciji uključeni. O promeni liste škole se obaveštavaju i imaju pravo prigovora. :pending',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '7. Prenos van BiH',
                    'p' => [
                        'Uslovi i mehanizam prenosa podataka podobrađivačima van BiH i EGP određuju se uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '8. Pomoć rukovaocu',
                    'p' => [
                        'Obrađivač pomaže školi oko zahteva lica na koja se podaci odnose, procene uticaja i povreda podataka. Polaznik može sam izvesti ili tražiti brisanje podataka naloga.',
                    ],
                ],
                [
                    'h' => '9. Povreda podataka',
                    'p' => [
                        'Obrađivač obaveštava školu o povredi podataka bez nepotrebnog odlaganja i u roku koji omogućava prijavu nadzornom organu u zakonskom roku (pretpostavka 72 h :verify). :pending',
                    ],
                ],
                [
                    'h' => '10. Revizija i inspekcija',
                    'p' => [
                        'Škola može tražiti informacije potrebne za dokaz usklađenosti. Način revizije čeka advokata. :pending',
                    ],
                ],
                [
                    'h' => '11. Vraćanje i brisanje po prestanku',
                    'p' => [
                        'Po prestanku ugovora podaci se vraćaju ili brišu prema ugovoru; rokovi i zakonska zadržavanja (matična knjiga, evidencija obuke) čekaju advokata. :pending',
                    ],
                ],
                [
                    'h' => '12. Odgovornost i merodavno pravo',
                    'p' => ['Čeka advokata. :pending'],
                ],
            ],
        ],
        'imprint' => [
            'title' => 'Pravne informacije',
            'lead' => 'Podaci o izdavaocu platforme Vozačka. Vrednosti dolaze iz podešavanja okruženja (LEGAL_COMPANY_*); neispunjena polja su označena sa [POPUNITI].',
            'sections' => [
                [
                    'h' => 'Izdavalac',
                    'block' => 'company',
                ],
                [
                    'h' => 'Nadzorni organ za zaštitu podataka',
                    'p' => ['Agencija za zaštitu ličnih podataka u BiH :verify. :pending'],
                ],
            ],
        ],
        'request' => [
            'title' => 'Zahtev za podatke',
            'lead' => 'Ostvarivanje prava: pristup, ispravka, brisanje, prigovor. Zahtevi idu na kontakt za zaštitu podataka.',
            'sections' => [
                [
                    'h' => 'Brzi putevi',
                    'ul' => [
                        'Izvoz podataka naloga bez prijave: /zahtjev-za-podatke/izvoz (potvrda linkom iz e-pošte).',
                        'Brisanje naloga bez prijave: /zahtjev-za-podatke/brisanje (potvrda linkom, rok opoziva :grace dana).',
                        'Prijavljeni polaznik: portal, odeljak Privatnost (izvoz, brisanje, saglasnost za poruke).',
                        'Imenik škola: ispravka ili uklanjanje profila preko veze na samom profilu; neprikladan sadržaj na stranici Prijavi sadržaj.',
                    ],
                ],
                [
                    'h' => 'Ostali zahtevi',
                    'p' => [
                        'Ako se vaš zahtev odnosi na evidenciju u školi, škola je rukovalac i može vas uputiti da zahtev podnesete njoj; mi ćemo ga proslediti kad je to potrebno. Interni rok odgovora: :days dana :verify. Zahtev se šalje e-poštom i ne čuva se u bazi.',
                    ],
                    'block' => 'request_form',
                ],
            ],
        ],
    ],
];
