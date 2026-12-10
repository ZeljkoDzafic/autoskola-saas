# Preimenovanje proizvoda u Vozačka

Proizvod se u aplikaciji zove **Vozačka** (domen `vozacka.net`). Riječ "autoškola" ostaje kao opis djelatnosti ("softver za autoškole", "vaša autoškola"). Ovo je pregled za ljudsku provjeru, ne zamjena za nju.

## Zamijenjeno
- `<title>`, meta/OG/canonical, wordmark i logo (`x-brand-logo`, `public/images/vozacka-wordmark.svg`), favicon, PWA ikone, OG slika, footer.
- PWA manifesti (student i instruktor): `name`, `short_name`, ikone, boje.
- E-mail potpis ("— Vozačka (vozacka.net)", `App\Support\Brand`), `MAIL_FROM_NAME`, `MAIL_FROM_ADDRESS` (`noreply@vozacka.net`), SMS/Viber/Telegram predlošci ne nose ime proizvoda (nose naziv škole), pa se nisu mijenjali.
- ICS `PRODID` (`-//Vozačka//vozacka.net//EN`) i `UID` (`...@vozacka.net`).
- Filament brand name (`Vozačka`, `Vozačka · Practice OS`, `Vozačka · Platforma`), PDF zaglavlje/podnožje evidencija.
- Config defaulti (`config/app.php`: `name`, `domain`, `legacy_hosts`, `trusted_hosts`), `.env*.example`, `docker-compose.prod.yml` (`APP_NAME`, domen, mail), lang paketi (naslov i opis naslovne u svih 6 jezika).
- Seeder demo škola ("Vozačka Demo"), demo e-mailovi (`@vozacka.test`), lozinka demo naloga, `composer.json` (`name`, `description`), OpenAPI naslov, `.specify` naslovi, README, AGENTS, docs, `docker-compose.yml` (tag lokalne slike `vozacka-local`), `/up` (`service: vozacka`).

## Namjerno ostavljeno (razlog)
- Nazivi baze, korisnika i `autoskola_test` (DB i migracije, CI): promjena traži migraciju podataka i izmjenu deploya.
- GUC `autoskola.organization_id` i `autoskola.platform_operations` i RLS politike: sigurnosni kod, ne dirati.
- PHP namespace, nazivi klasa (`AutoskolaBrand`), ključevi lang fajlova, nazivi CSS/asset handle-ova (`autoskola-brand`).
- Imena servisa u `docker-compose.prod.yml` (`autoskola-app`, `autoskola-migrate`, ...): na Coolifyju je domen vezan za ime servisa i mreža `coolify` ih dijeli; preimenovanje traži ručno prevezivanje domena. Preporuka: uraditi pri sljedećem planiranom deployu.
- Opis djelatnosti u tekstovima ("autoškola", "autoškole", labela polja "Autoškola" u evidencijama), imena konkurenata u docs (E-Autoškola, Autoškola.hr).
- Naziv repozitorija `autoskola-saas`.

## Dokaz (grep)
```
git grep -n -E "AutoSkola|AutoŠkola|Autoškola SaaS|AutoSkola SaaS" -- . ':!docs/RENAME-VOZACKA.md'
```
Preostala pojavljivanja su isključivo imena konkurenata (docs) i labela polja "Autoškola" kao opis entiteta škole u evidencijama.
