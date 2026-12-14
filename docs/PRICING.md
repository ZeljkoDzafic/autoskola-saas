# Javni cjenovnik (/cijene)

Stanje: 2026-12-14. Ovaj dokument je preporuka za ljudski pregled, ne konačna odluka.

## Gdje se mijenjaju cijene

- **Cijene**: isključivo `platform/config/pricing.php` (`plans.<plan>.price` po valuti `BAM`/`EUR`). Stranica `/cijene`, komponenta `<x-pricing.plans>` i platform widget čitaju samo odatle.
- **Limiti, kanali, funkcije i probni period**: `platform/config/plans.php` (T-26). Cjenovnik ih samo čita preko `plan_code`; brojevi se ne ponavljaju u `pricing.php` (test `limitsFeaturesAndTrialAreReadFromPlansConfigAndNeverDuplicated`). Probni period se prikazuje samo za `plans.signup_plan` (`trial_days => 'plans'`).
- **Nazivi planova**: kôd plana iz `config/plans.php` (Start, Pro, Business), isto kao u panelu. Nisu mijenjani.
- **Plan `free`** nije na javnoj stranici: to je fail-closed plan škole bez pretplate, a ne ponuda.
- **Šema** `config/pricing.php`: `currencies`, `default_currency` (po jeziku), `period`, `recommended` (kôd plana ili `null`), `publish_proposed` (`PRICING_PUBLISH_PROPOSED`, zadano `false`), `contact_email` (`SALES_CONTACT_EMAIL`), `cta_route`, `show_limits`, `show_features`, `show_channels`, `plans` (`plan_code`, `price`, `extra_location`, `trial_days`, `proposed`).
- **Platform admin**: widget "Cjenovnik (samo pregled)" na početnoj stranici panela `/platform` (plan, cijena iz configa, broj škola na planu). Samo čitanje.

## Šta je odlučeno

Ništa o cijenama: nijedna cijena nije odluka vlasnika proizvoda (`price => null`). Pragovi limita u `config/plans.php` su PREPORUKA za pregled vlasnika, ne konačna odluka.

## Šta je otvoreno

- Cijene po planu (BAM/EUR), preporučeni plan (`recommended`), `PLANS_SELF_SERVE_BILLING` (automatska naplata nije implementirana).
- Konačni limiti i sadržaj planova.
- PDV/fiskalni tretman: stranica ispisuje samo neutralnu napomenu iz `lang/<locale>/pricing.php` (`tax_note`). [PROVJERA] tekst i tvrdnje prije objave.
- `SALES_CONTACT_EMAIL`: bez njega se dugme "Javite nam se" ne prikazuje.

## Ponašanje dok cijena nije odlučena

Plan se prikazuje sa "Cijena na upit", bez broja, uz napomenu da su cijene u pripremi. Schema.org `Offer` se emituje samo za plan kojem je cijena postavljena u valuti stranice.

## Provođenje limita

U ovom proizvodu su limiti i funkcije planova provedeni (`EntitlementService`, fail-closed na `free`); prikazuju se samo oni koje kod stvarno provjerava (studenti, instruktori, vozila, termini mjesečno, poruke mjesečno; kanali; `self_booking`, `parent_access`, `online_payments`, `api_access`). Tekst na stranici je ipak neutralan ("Uključeno u plan").

## Jezici i navigacija

`sr` (zadano), `bs`, `hr`, `sl`, `mk`, `en` (isti skup kao `SetUiLocale::SUPPORTED`; `sr-Cyrl` ovdje ne postoji). Link "Cijene" je u zaglavlju i podnožju javnih stranica (`partials/site-header`, `partials/site-footer`), a `/cijene` je u `/sitemap.xml`.
