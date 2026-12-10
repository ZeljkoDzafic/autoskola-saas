# ADR 0001: Zavisnosti uz zatvaranje kodnih zadataka

Status: predloženo (za ljudski pregled). Stack iz AGENTS.md ostaje nepromijenjen.

## Odluka
- **Nema novih Composer paketa.** TOTP koristi Filament `AppAuthentication` i `pragmarx/google2fa` koji je već u `composer.lock` kao zavisnost Filamenta. PDF i ostalo ostaje kako je bilo.
- **Nema novih statičkih sredstava ni fontova.** Ćirilični display font je razmatran i odbačen nakon odluke vlasnika o povratku prvog dizajna (sistemski font).
- **Nema YAML biblioteke:** OpenAPI ugovor se čita jednostavnim čitačem po redovima (`App\Support\Api\OpenApiContract`); test provjerava oblik ugovora i usklađenost sa rutama u oba smjera.
- **Nova konfiguracija:** `config/plans.php`, `config/privacy.php`, dodatne env varijable u `platform/.env.example`; sve rizične funkcije su iza zastavica i podrazumijevano isključene.

## Posljedice i rizici
- Pravni rokovi, pristanci i obaveze čuvanja nisu potvrđeni; sve ovo je preporuka za ljudski pregled, ne pravni zaključak.
