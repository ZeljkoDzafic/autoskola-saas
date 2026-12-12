# Specifikacija 002: Integracija simulatora i evidencija vožnje

Vozačka je cjelovit sistem: učenje, teorija, **web simulator vožnje** (raskrsnice i ostalo) u portalu polaznika, **pravi simulator (kokpit)** u samoj autoškoli, te testiranje i vožnja na stvarnim testovima i u stvarnom autu. Ovaj dokument pokriva backend/portal integraciju simulatora i evidenciju vožnje; sam simulator je u zasebnom repou (`autoskola-simulator`, ADR 0002, `shared/contracts/vozacka-api.v1.yaml`).

Sve je preporuka za ljudski pregled, ne definitivan zaključak: simulator je vježba i dopuna stvarnoj vožnji, rezultat ne garantuje prolaz ispita, a pravila bodovanja su **ilustrativna** dok ih škola/stručnjak ne potvrdi. Evidencija pravog ispita je školska evidencija, ne službeni dokument.

## Checklist funkcionalnosti (AGENTS.md)

| Funkcionalnost | Scenario | Autorizacija | Model podataka | Audit događaj | Acceptance test | Plan migracije |
|---|---|---|---|---|---|---|
| API za simulator (web) | Portal izdaje jednokratni kod; simulator ga mijenja za token (ability `simulator`), čita dodjele, šalje rezultat | Token samo `simulator` (ne otvara rute polaznika), samo vlastiti podaci, tenant:student | `simulator_scenarios`, `simulator_assignments`, `simulator_sessions`, `simulator_violations` | `simulator.token_issued`, `simulator.session_recorded` | `SimulatorApiTest` | migr. 080 |
| API za kokpit stanicu | Stanica (API ključ škole, dozvola `simulator:station`) bira polaznika, razmjenjuje kod iz konzole, šalje rezultate pojedinačno ili iz offline reda | Ključ po stanici, skraćena imena, samo svoja škola | iste tabele | `simulator.session_recorded` (source cockpit) | `SimulatorApiTest` | migr. 080 |
| Vožnja u stvarnom autu | Instruktor unosi datum, trajanje, vozilo, rute/teme, ocjene vještina 1-5, napomene; potpisuje; polaznik potvrđuje | `lesson.manage`; instruktor samo svoje; potpisan zapis se ne mijenja | `driving_sessions` | `driving_session.instructor_signed`, `driving_session.student_signed`, `created.driving_sessions` | `DrivingAndExamTest`, `SimulatorPortalTest` | migr. 080 |
| Evidencija pravog ispita | Škola bilježi datum, ishod, oznaku komisije (bez ličnih podataka), pokušaj | `exam.manage`, instruktor ograničen na svoje ne unosi | `real_exam_records` | `created.real_exam_records` | `DrivingAndExamTest` | migr. 080 |
| Panel: dodjela, rezultati, konzola, spremnost | Dodjela scenarija; grafikon kroz vrijeme i najčešći prekršaji; konzola kokpita; spremnost proširena | `lesson.manage` / policy | bez novih | `simulator.results_viewed`, `simulator.console_launch_prepared` | `DrivingAndExamTest` | - |
| Portal polaznika | Pokretanje web simulatora u okviru, moje sesije, preporuke, vožnja u autu | tenant:student, samo vlastito | bez novih | `simulator.token_issued` | `SimulatorPortalTest` | - |

## Odluke

- **SSO**: kratkotrajan jednokratan kod (40 znakova, 5 min, kešira se kao SHA-256 ključ, troši se pri prvoj razmjeni) u fragmentu URL-a okvira (`#code=`), pa ne ide u server logove. Razmjena daje Sanctum token sa jedinom ability `simulator` (2 h). Odgovor je isti za nepostojeći, istekao i iskorišten kod.
- **Stanica**: API ključ škole sa novom dozvolom `simulator:station` (`ApiKeyService::SCOPE_SIMULATOR_STATION`); traži plan sa funkcijom `api_access` kao i ostali ključevi. Odluka vlasnika: da li stanica treba zasebnu funkciju plana.
- **Idempotentnost**: jedinstven `(organization_id, client_session_id)`. Isti `sessionId` + isti `contentHash` = duplikat (200); isti `sessionId` sa drugim sadržajem ili polaznikom = sukob (409).
- **Klijentu se ne vjeruje**: server provjerava da scenarij i pravila (ID + verzija) postoje u katalogu škole, da su tipovi prekršaja iz pravila, granice (trajanje do 7200 s, do 200 prekršaja, 64 KB, vrijeme ne u budućnosti i ne starije od 90 dana), i sam računa bodove i `passed` prema pragu (`failAtPoints`); razlika se javlja kao `adjusted`. Potpuna anti-cheat zaštita nije cilj.
- **Replay**: samo metapodaci (`format`, `frames`, `size_bytes`, `storage_ref`, `camera`, `duration_s`), nikad video; ključevi van liste se odbijaju.
- **Sati**: `driving_sessions` vezan za termin (`lesson_id`) ne dodaje minute ponovo (termin ih nosi). Samostalni zapisi (bez termina) se sabiraju u uslov "vožnja (min)" po upisu. Simulator minute = završeni termini simulatora + sesije kokpita bez termina; web sesije su vježba kod kuće i ne ulaze u sate. Novi uslov "položene sesije simulatora" (`min_simulator_passed_sessions`) je opcionalan i prazan po defaultu.
- **Privatnost**: sesije i prekršaji nose samo `student_id` (bez imena, e-maila, JMBG); polje `note` prekršaja je ograničeno na 200 znakova. Stanica vidi samo skraćeno ime ("Amir H."). Oznaka komisije ne smije sadržavati imena. Izvoz podataka polaznika i brisanje naloga obuhvataju nove podatke. Maloljetnici: postojeći roditeljski pristup (T-22) ostaje read-only; pristup simulatoru ne traži novi pravni osnov, ali obavijest o privatnosti za profilisanje vježbe treba pravni pregled (Z4).
- **CSP**: stranica portala sa okvirom dobija `frame-src` samo za izvor iz `SIMULATOR_WEB_URL` (`'self'` za lokalni build u `public/simulator`, tačan `https` origin za vanjski, inače `'none'`). Okvir koristi `sandbox`. CORS za `simulator/v1/*` samo za izvore iz `SIMULATOR_ALLOWED_ORIGINS` (zadano nijedan).
- **Preporuke**: tema se preporučuje kad je u zadnjih 10 sesija bar 3 prekršaja te teme (konfigurabilno); povezanost sa lekcijama modula za učenje dolazi naknadno (polje `lesson` je zasad `null`).

## Otvoreno

- Pravila bodovanja i kriteriji prolaza su ilustrativni; ne tvrdi se zvanični propis. Provjera: stručnjak/škola.
- Da li propisi priznaju simulator u satnici obuke: ne tvrdi se; minute simulatora škola sama uslovljava kroz postavke.
- Obavijest o privatnosti i rok čuvanja rezultata simulatora (Z4).
- Plan: da li kokpit zahtijeva zasebnu funkciju plana.
- Snimci sesija (video): nisu podržani; samo metapodaci i referenca.
