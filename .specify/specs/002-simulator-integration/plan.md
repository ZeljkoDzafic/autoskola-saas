# Plan 002: Integracija simulatora i evidencija vožnje

Migracija **080** (prefiks 080+ rezervisan za ovu granu; 068-069 wave4, 070+ modul za učenje): šest tabela + kolona `exam_requirement_settings.min_simulator_passed_sessions`. Sve nove tabele: `organization_id`, RLS + FORCE RLS + politika `NULLIF(current_setting('autoskola.organization_id', true), '')::uuid`, `db/schema.sql` sekcija 80, test izolacije (`SimulatorIsolationTest`) i opšti `TenantTablesRlsTest`.

## Slojevi
- `App\Domain\Simulator`: `ScenarioCatalog` (katalog po školi iz `config/simulator.php`, ogledalo `shared/scenarios` i `shared/rulesets`), `LaunchCodes`, `SessionRecorder` (validacija + idempotentan upis), `SimulatorInsights` (sažetak, grafikon, prekršaji, preporuke, napredak dodjela), `AssignmentPayloads`.
- `App\Domain\Driving\DrivingLog`: potpisi i sažetak vožnje; `ExamRequirements` proširen (vožnja bez termina, kokpit bez termina, položene sesije).
- API: `routes/api.php` prefiks `simulator/v1` (web: `auth:sanctum` + `ability:simulator` + `tenant:student`; stanica: `api.key:simulator:station`). Ugovor: `.specify/specs/001-competitive-parity/contracts/integration-openapi.yaml` (izvor) i `resources/api/openapi.yaml` (servirana kopija); `ApiKeyTest` provjerava usklađenost ruta i ugovora u oba smjera.
- Panel (Practice): resursi `Dodjele simulatora`, `Vožnje`, `Pravi ispiti`; stranice `Rezultati simulatora`, `Konzola kokpita`; `Spremnost za ispit` proširena kolonama simulator i vožnja.
- Portal polaznika: `/student/simulator` (okvir, sesije, preporuke, vožnja, potvrda polaznika).
- Lokalizacija: `lang/{bs,sr,hr,sl,mk,en}/simulator.php`.

## Rizici
- Lažni rezultati: server računa bodove i `passed`; potpuna zaštita nije cilj MVP-a.
- Krađa koda/tokena: kratak rok, jednokratnost, fragment URL-a, samo ability `simulator`.
- Okvir: CSP `frame-src` samo konfigurisani izvor, `sandbox`.
