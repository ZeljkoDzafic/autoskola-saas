# Dnevnik izmjena

Sažetak spojenih PR-ova, najnovije prvo. Izvor su git istorija i opisi PR-ova; ovo je pregled, ne zamjena za istoriju.

## PR #3 — Deploy i demo (spojeno 2026-12-10)
- Servisi u `docker-compose.prod.yml` imaju prefiks `autoskola-` (zajednička Coolify mreža).
- `STAFF_MFA_REQUIRED` se čita iz okruženja.
- Uputstvo za Coolify i demo: [deploy-coolify.md](deploy-coolify.md).

## PR #2 — Brend i lokalizacija (spojeno 2026-12-10)
- Brend: logotip (volan), favicon, PWA ikone, dizajn tokeni.
- Redizajn landing stranice i portala polaznika; Filament tema za Practice i Platform panel.
- Srpska latinica kao podrazumijevani jezik, `APP_LOCALE` u env primjerima.

## PR #1 — Produkcijska spremnost (spojeno 2026-12-09)
- GitHub Actions CI (Composer audit, Pint, PHPStan, PHPUnit, gitleaks), Larastan s baselinom.
- Pooštrena autentikacija, API tokeni i tenant izolacija; e-mail MFA za osoblje.
- Fiskalizacijski sloj koji je fail-closed (`enabled=false` do ovjere) i cjenovnik s neutralnom stavkom.
- `deploy:check` release gate i dokumentacija deploya.
- ICS kalendar polaznika, planovi rata, PWA manifest, termin "termin" u korisničkom tekstu.

## Spec-kit (ova grana)
- Uvedena struktura `.specify/` sa specifikacijom 001 (paritet s konkurencijom). Vidi [konkurencija.md](konkurencija.md).
