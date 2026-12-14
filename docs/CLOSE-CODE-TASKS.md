# Zatvaranje kodnih zadataka (grana `feature/close-code-tasks`)

Ovo je pregled za ljudski pregled, nije konačan zaključak. Pravne tvrdnje nisu potvrđene; sve stavke koje diraju lične podatke, maloljetnike, pristanke ili naplatu traže advokata prije produkcije. Svaka stavka ima kod i testove u ovoj grani; "kod gotov" znači da je kodni dio zatvoren, a ostatak čeka čovjeka ili treću stranu (kolona desno).

| ID | Kodno izvodljivo | Šta traži čovjeka ili treću stranu i zašto |
|---|---|---|
| T-22 Roditeljski pristup | Da: pristanak, token s istekom (hash), read-only napredak i termini, audit, opoziv | Pravni osnov i dob maloljetnika po državi (advokat); verifikacija da je pristanak dao zakonski staratelj (škola, operativno) |
| T-23 Banka pitanja | Da: polja izvor/licenca/verzija, oznaka u UI, CSV uvoz s validacijom | Pravni osnov za sam sadržaj pitanja (licenca/ovlaštenje izdavača), nikako "službena pitanja" bez dokaza |
| T-26 Planovi, trial, limiti | Da: `config/plans.php`, `EntitlementService` (fail-closed na Free), trial 30 dana, limiti, stranica Plan i potrošnja, admin, `plans:expire-trials` | Konačne cijene i pragovi (vlasnik; javni `/cijene` prikazuje "Cijena na upit" dok se ne upišu u `config/pricing.php`); automatska naplata pretplate ostaje iza zastavice (treba provajder i ugovor) |
| T-27 Plati online i povrat | Da: portalska stranica, `RefundGateway` (fake + Monri koji baca `RefundFailedException`) | Monri dokumentacija povrata i sandbox potvrda potpisa; merchant ugovor (Z7) |
| T-28 Telegram i Viber | Da: `/start` vezivanje i Viber webhook (potpis, opt-in, STOP) iza zastavica | Bot token, Viber nalog i odobrenje (Z3), DPA |
| T-29 FORCE RLS | Da: migracija 052, test pod ograničenom ulogom | Provjera na produkcijskoj bazi pod nesuperuser ulogom (deploy), seeder i onboarding pod tom ulogom |
| Dispečerska tabla po vozilima | Da: sedmični prikaz u istom vizuelnom jeziku | Pregled vlasnika (dizajn) |
| Ćirilični display font (mk) | Samo ako je OFL font dostupan za self-host; vidi ishod u CHANGELOG-u | Vlasnik odobrava font i licencu |
| B1 Brisanje i izvoz naloga | Da: zahtjev, grace period, anonimizacija, izvoz | Pravni rokovi i obaveze čuvanja (matična knjiga, računi) potvrđuje advokat |
| B2 Marketinški pristanak | Da: tabela, RLS, opoziv, audit, verzija teksta | Tekst pristanka i pravni osnov (advokat) |
| B3 TOTP osoblja | Da: Filament AppAuthentication, recovery kodovi, politika za vlasnika | Operativna politika škola |
| B4 API ključevi i OpenAPI | Da: ključevi po školi, scope, istek, rotacija, audit, rate limit, javna dokumentacija | Odluka koje resurse izlagati partnerima |
| B5 Retention | Da: izvještaj, review komanda, admin pregled | Rokovi čuvanja po državi (advokat) |

Mapa prenosa iz dental-saas: [PORT-FROM-DENTAL.md](PORT-FROM-DENTAL.md).

## Šta je verifikovano, a šta nije
- Verifikovano: puni PHPUnit suite, Pint, PHPStan (level max); RLS i izolacija tenanta za svaku novu tenant tabelu (`guardian_links`, `payment_refunds`, `messaging_link_codes`, `marketing_consents`, `api_keys`) pod ograničenom ulogom.
- Neverifikovano: stvarni Monri sandbox (potpis, povrat), Telegram/Viber živi webhookovi, slanje e-maila (provajder), FORCE RLS pod nesuperuser ulogom na produkcijskoj bazi (deploy, seederi), vizuelni izgled (sedmična tabla, makedonski naslovi, nove stranice), pristupačnost (axe/Lighthouse).
- Pravno nepotvrđeno: roditeljski pristup i punoljetstvo po državi, brisanje i čuvanje evidencija (matična knjiga, računi), marketinški pristanak, retention rokovi, izvor i licenca pitanja.
- Poznati rizici: postojeće škole bez konfigurisane pretplate su po defaultu na Free limitima (admin ih mora postaviti na plan prije puštanja u produkciju); poruke o ispitu traže pristanak (isključivo `PRIVACY_EXAM_MESSAGES_REQUIRE_CONSENT=false`); PHPStan baseline +3 unosa (`withoutTenantScope` za nove modele, ista konvencija kao ostali modeli).
