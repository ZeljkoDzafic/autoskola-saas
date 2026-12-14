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

Stanje 2026-12-14: cijene u `platform/config/pricing.php` su PREPORUKA za vlasnika iz `CIJENE-TRZISTE-2026-12.md` (analiza tržišta, izvori s datumom), koju je vlasnik potvrdio instrukcijom "stavi cijenu" (2026-12-14). To nije konačna poslovna odluka i podložno je promjeni. Vozačka: start 69 KM (35 EUR), pro 139 KM (71 EUR), business 249 KM (127 EUR) mjesečno; probni period 30 dana (plan `start`, iz `config/plans.php`); dodatna lokacija: nema (`null`). Cijene su oko 15-30% ispod najbližih javnih evropskih cijena; lokalni (BiH/region) konkurenti nemaju javne cijene. EUR je zaokruženi ekvivalent (1 EUR = 1,95583 KM). PDV: ne tvrdi se da su iznosi sa ili bez PDV-a; stranica ima samo neutralnu napomenu (`tax_note`). Nazivi planova nisu mijenjani. Limiti u planovima ostaju PRIMJERI/preporuka i ne provode se dok je zastavica isključena (vidi "Provođenje limita").

## Šta je otvoreno

- Potvrda ili korekcija preporučenih cijena, preporučeni plan (`recommended`, ostaje `null`), `PLANS_SELF_SERVE_BILLING` (automatska naplata nije implementirana).
- Konačni limiti i sadržaj planova.
- PDV/fiskalni tretman: stranica ispisuje samo neutralnu napomenu iz `lang/<locale>/pricing.php` (`tax_note`). [PROVJERA] tekst i tvrdnje prije objave.
- `SALES_CONTACT_EMAIL`: bez njega se dugme "Javite nam se" ne prikazuje.

## Ponašanje kad cijena nije postavljena

Plan sa `price` null (npr. ako se cijena ukloni) se prikazuje sa "Cijena na upit", bez broja, uz napomenu da su cijene u pripremi. Schema.org `Offer` se emituje samo za plan kojem je cijena postavljena u valuti stranice.

## Provođenje limita

U ovom proizvodu su limiti i funkcije planova provedeni (`EntitlementService`, fail-closed na `free`); prikazuju se samo oni koje kod stvarno provjerava (studenti, instruktori, vozila, termini mjesečno, poruke mjesečno; kanali; `self_booking`, `parent_access`, `online_payments`, `api_access`). Tekst na stranici je ipak neutralan ("Uključeno u plan").

## Jezici i navigacija

`sr` (zadano), `bs`, `hr`, `sl`, `mk`, `en` (isti skup kao `SetUiLocale::SUPPORTED`; `sr-Cyrl` ovdje ne postoji). Link "Cijene" je u zaglavlju i podnožju javnih stranica (`partials/site-header`, `partials/site-footer`), a `/cijene` je u `/sitemap.xml`.
