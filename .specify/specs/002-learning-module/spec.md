# Modul za učenje (teorija) — specifikacija

Vozačka je cjelovit sistem: učenje teorije (ovaj modul), testovi (banka pitanja, probni ispit, razmaknuto ponavljanje), vožnja na pravom i web simulatoru. Ovaj modul je dio za UČENJE sa teorijom.

## Scenariji
- Škola (osoblje s pravom `exam.manage`) vodi svoje kurseve po kategoriji, poglavlja i teme (blokovi: podnaslov, tekst, lista, slika (vlastiti SVG/PNG), znak, šema, "zapamti", bilješka za provjeru). Platforma nudi početni paket (`organization_id IS NULL`) koji škola može samo čitati i kopirati kao nacrt.
- Sadržaj je neobjavljen dok ga ne odobri stručnjak: nacrt → čeka stručni pregled → stručno pregledano → objavljeno (+ arhivirano). Odobravanje i objava su blokirani dok tekst sadrži `[PROVJERA]` ili blok "za provjeru"; DB CHECK traži `reviewed_by` za status reviewed/published. Izmjena sadržaja objavljene teme diže verziju, piše snimak i vraća temu na nacrt.
- Polaznik (aktivan upis u kategoriji) vidi samo objavljen sadržaj: lista kurseva, napredak po temama (nova, započeta, pročitana, kviz položen), preduslovi (zaključano), "nastavi gdje si stao", preporuke "ponovi temu" (slabe oblasti iz probnih testova i pitanja na redu za ponavljanje), vježba pitanja iz iste oblasti, kratak kviz teme, placeholder veze sa scenarijem u web simulatoru (iza zastavice).
- Škola dodjeljuje obavezne teme (rok, napomena), vidi izvještaj napretka po polazniku i preuzima CSV.
- Mobilna aplikacija: Sanctum API (tag `learning` u OpenAPI ugovoru).

## Pravilo autorizacije
- Uređivanje: `exam.manage` u aktivnoj školi i samo redovi škole (policy `update` traži `organization_id` = kontekst). Globalni paket mijenja samo platformski admin (`autoskola.platform_operations`).
- Dodjela i izvještaj: `lesson.manage` (Scheduling).
- Polaznik: samo vlastiti napredak (upiti po `student_id` korisnika), samo objavljen sadržaj svoje kategorije.

## Model podataka (migracija 070)
`learning_courses`, `learning_chapters`, `learning_lessons`, `learning_lesson_revisions`, `learning_progress`, `learning_assignments`; `test_attempts.learning_lesson_id`. Sve FORCE RLS. Globalni redovi čitljivi svima samo kad su `published` (poglavlja preko objavljenog kursa); pisanje samo uz platformsku oznaku.

## Audit
`ChangeAuditObserver` na kurs/temu/dodjelu; eksplicitni događaji `learning.lesson.<status>`, `learning.course.<status>`, `learning.course.cloned`, `learning.assigned`, `learning.report_exported`, `learning.starter_pack_installed`.

## Početni paket
`database/seeders/data/learning/b-teorija-osnove.php` (12 tema, kategorija B, srpski latinica, originalan tekst, samo opšta pravila bez brojeva kazni, ograničenja i rokova). Učitava se komandom `php artisan learning:install-starter-pack` ili dugmetom u panelu platforme; sve teme ulaze kao nacrt "čeka stručni pregled" sa oznakama `[PROVJERA]` (razlike po entitetu/kantonu/Brčko i državi). Crteži znakova i šema su vlastiti (`LessonGraphics`, prolaze `SafeSvg`; oblici bez natpisa i brojeva, pojednostavljeni).

## Terminologija
U korisničkom tekstu se za temu koristi "tema" (ne "lekcija": `TerminologyTest` rezerviše tu riječ za termin vožnje).

## Jezici
UI na bs/sr/hr/sl/mk/en (`lang/*/learning.php`); sadržaj ima polje prevoda po jeziku, uz povratak na srpski i napomenu polazniku. Početni paket je samo na srpskom.

## Acceptance
`tests/Feature/Learning/*` (sadržaj i tok odobravanja, portal, API, RLS, panel, izvještaj, privatnost).
