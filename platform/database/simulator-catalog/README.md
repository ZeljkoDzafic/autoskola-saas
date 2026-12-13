# Katalog simulatora (seed)

Kopija zajedničkog izvora iz repoa simulatora (`shared/scenarios`, `shared/rulesets`). **Fajlovi `scenarios/` i `rulesets/` se ne uređuju ručno**: `manifest.json` nosi repo, commit i SHA-256 svakog fajla, a učitavanje odbija fajl koji se ne poklapa.

Jedini ručno vođen fajl je `scenario-meta.json` (kategorija za preporuke i težina 1-3, koje izvorni scenariji ne nose).

## Ažuriranje poslije izdanja simulatora

```
docker compose exec app php artisan simulator:catalog-import /putanja/do/autoskola-simulator/shared   # kopira i piše manifest (commit se čita iz git-a ili --commit=SHA)
docker compose exec app php artisan simulator:catalog-load --dry-run                                    # validira i ispisuje izdanja
docker compose exec app php artisan simulator:catalog-load                                              # učitava u kataloge svih aktivnih škola
```

Par `scenarios/<id>.vN.json` + `rulesets/<ruleset>.vN.json` je jedno izdanje; najveći `N` po scenariju je trenutno, starija ostaju prihvatljiva za sesije starih klijenata (tabela `simulator_scenario_versions`). Škola koja ima poznato starije izdanje se podiže u mjestu (dodjele ostaju); red sa nepoznatom verzijom (školska izmjena) se ne dira.

Pravila (bodovi, kritičnost, prag) su ILUSTRATIVNA dok ih stručnjak ne potvrdi; vidi `.specify/specs/002-simulator-integration/tasks.md` (SI-17).
