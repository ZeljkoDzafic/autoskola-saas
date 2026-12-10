# ADR 0001: Zavisnosti uz zatvaranje kodnih zadataka

Status: predloženo (za ljudski pregled). Stack iz AGENTS.md ostaje nepromijenjen.

## Odluka
- **Nema novih Composer paketa.** TOTP koristi Filament `AppAuthentication` i `pragmarx/google2fa` koji je već u `composer.lock` kao zavisnost Filamenta. PDF i ostalo ostaje kako je bilo.
- **Nova statička sredstva:** `fira-sans-extra-condensed-cyrillic-700/800-normal.woff2` (SIL OFL 1.1, preuzeto kao nepromijenjeni subset iz Fontsource, licenca u `public/fonts/OFL-FiraSansExtraCondensed.txt`). Učitava se samo kad se ćirilica pojavi (unicode-range). Alternativa (Google Fonts CDN) odbačena zbog privatnosti i pravila self-hosta.
- **Nema YAML biblioteke:** OpenAPI ugovor se čita jednostavnim čitačem po redovima (`App\Support\Api\OpenApiContract`); test provjerava oblik ugovora i usklađenost sa rutama u oba smjera.
- **Nova konfiguracija:** `config/plans.php`, `config/privacy.php`, dodatne env varijable u `platform/.env.example`; sve rizične funkcije su iza zastavica i podrazumijevano isključene.

## Posljedice i rizici
- Fira Sans Extra Condensed je zamjena samo za ćirilične glife; izgled makedonskih naslova treba vizuelno pregledati.
- Pravni rokovi, pristanci i obaveze čuvanja nisu potvrđeni; sve ovo je preporuka za ljudski pregled, ne pravni zaključak.
