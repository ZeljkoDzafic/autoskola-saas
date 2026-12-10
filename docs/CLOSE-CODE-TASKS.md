# Zatvaranje kodnih zadataka (grana `feature/close-code-tasks`)

Ovo je pregled za ljudski pregled, nije konačan zaključak. Pravne tvrdnje nisu potvrđene; sve stavke koje diraju lične podatke, maloljetnike, pristanke ili naplatu traže advokata prije produkcije. Statusi se ažuriraju kako se stavke zatvaraju.

| ID | Kodno izvodljivo | Šta traži čovjeka ili treću stranu i zašto |
|---|---|---|
| T-22 Roditeljski pristup | Da: pristanak, token s istekom (hash), read-only napredak i termini, audit, opoziv | Pravni osnov i dob maloljetnika po državi (advokat); verifikacija da je pristanak dao zakonski staratelj (škola, operativno) |
| T-23 Banka pitanja | Da: polja izvor/licenca/verzija, oznaka u UI, CSV uvoz s validacijom | Pravni osnov za sam sadržaj pitanja (licenca/ovlaštenje izdavača), nikako "službena pitanja" bez dokaza |
| T-26 Planovi, trial, limiti | Da: `config/plans.php`, `EntitlementService` (fail-closed na Free), trial 30 dana, limiti, stranica Plan i potrošnja, admin, `plans:expire-trials` | Konačne cijene i pragovi (vlasnik); automatska naplata pretplate ostaje iza zastavice (treba provajder i ugovor) |
| T-27 Plati online i povrat | Da: portalska stranica, `RefundGateway` (fake + Monri koji baca `RefundFailedException`) | Monri dokumentacija povrata i sandbox potvrda potpisa; merchant ugovor (Z7) |
| T-28 Telegram i Viber | Da: `/start` vezivanje i Viber webhook (potpis, opt-in, STOP) iza zastavica | Bot token, Viber nalog i odobrenje (Z3), DPA |
| T-29 FORCE RLS | Da: migracija 051, test pod ograničenom ulogom | Provjera na produkcijskoj bazi pod nesuperuser ulogom (deploy), seeder i onboarding pod tom ulogom |
| Dispečerska tabla po vozilima | Da: sedmični prikaz u istom vizuelnom jeziku | Pregled vlasnika (dizajn) |
| Ćirilični display font (mk) | Samo ako je OFL font dostupan za self-host; vidi ishod u CHANGELOG-u | Vlasnik odobrava font i licencu |
| B1 Brisanje i izvoz naloga | Da: zahtjev, grace period, anonimizacija, izvoz | Pravni rokovi i obaveze čuvanja (matična knjiga, računi) potvrđuje advokat |
| B2 Marketinški pristanak | Da: tabela, RLS, opoziv, audit, verzija teksta | Tekst pristanka i pravni osnov (advokat) |
| B3 TOTP osoblja | Da: Filament AppAuthentication, recovery kodovi, politika za vlasnika | Operativna politika škola |
| B4 API ključevi i OpenAPI | Da: ključevi po školi, scope, istek, rotacija, audit, rate limit, javna dokumentacija | Odluka koje resurse izlagati partnerima |
| B5 Retention | Da: izvještaj, review komanda, admin pregled | Rokovi čuvanja po državi (advokat) |

Mapa prenosa iz dental-saas: [PORT-FROM-DENTAL.md](PORT-FROM-DENTAL.md).
