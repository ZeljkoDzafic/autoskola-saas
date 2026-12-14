# Plaćanja — mapa postojećeg sloja i zamjenjivi payment gateway (Vozačka)

Status: radna dokumentacija (2026-12-14). Sve ovdje je preporuka za ljudski pregled, ne pravno ni računovodstveno rješenje.
Oznaka **[PROVJERA]** = nije potvrđeno naspram dokumentacije/sandboxa provajdera.

## 1. Mapa postojećeg sloja (stanje prije ove grane)

Postoje DVA toka; Monri kod je bio samo u prvom, a drugi je bio čisto ručan.

| Tok | Ko plaća kome | Gdje je u kodu | Stanje |
|---|---|---|---|
| **A. Online plaćanje računa polaznika** (T-27) | polaznik → škola | `App\Domain\Payments\{PaymentGateway, MonriGateway, OnlinePayments, RefundGateway, MonriRefundGateway, FakeRefundGateway, RefundService}`, `PaymentIntent`, `Payment`, `Http\Controllers\Student\Invoices`, `Http\Controllers\Payments\MonriCallback` (`POST /placanje/monri/{organization}/callback`), `config/payments.php` (`monri.*`, `refund_driver`), testovi `MonriTest`, `PayOnlineAndRefundTest` | Isključeno dok nisu `MONRI_ENABLED` + kredencijali. Callback `WP3-callback {ts} {digest}`, tolerancija vremena, idempotentno po intentu, `access_audit_logs` za neslaganje iznosa. Povrat nije implementiran (`not_confirmed`). Bez Monri-ja stranica računa kaže „Uplatite u školi“ (`payonline.unavailable`). |
| **B. Pretplata škole platformi** (T-26) | škola → platforma | `organizations.subscription_*` (migracija 028), `EntitlementService`/`PlanCatalog` (`config/plans.php`), Filament `Practice\Pages\SchoolSubscription`, `Platform\Resources\Organizations\OrganizationResource` (admin ručno podešava plan, iznos, valutu, status, kraj perioda), `plans:expire-trials`, flag `PLANS_SELF_SERVE_BILLING` (isključen) | **Nije bilo naplate:** platformski admin je ručno mijenjao status; nema modela uplate, webhooka ni provajdera. Fail-closed: istekao trial/otkaz/nepoznat plan → `free`. |

Ostalo relevantno: RLS (FORCE) na svim tabelama sa `organization_id` (`TenantTablesRlsTest`), platformski kontekst `autoskola.platform_operations`, `access_audit_logs`, fiskalizacija (`FiscalizationRouter`, sve isključeno; B2B račun za pretplatu je otvoreno pitanje i ne diramo ga).

## 2. Novi sloj: `PaymentGateway` (naplata pretplate škole) + izbor drivera

```
PAYMENTS_DRIVER=manual|monri|stripe   (zadano: manual)
```

- Interfejs `App\Domain\Payments\Gateway\PaymentGateway`: `driver()`, `isActive()`, `supports($feature)`, `createCheckout()`, `handleWebhook()` (verifikacija potpisa nad sirovim tijelom), `refund()`, `status()`. Driveri u `App\Domain\Payments\Gateway\Drivers`: `ManualGateway`, `MonriGateway`, `StripeGateway`, `DisabledGateway`.
- `PaymentGatewayManager` bira driver iz `config/payments.php`. **Fail-closed:** nepoznat driver ili driver bez ključeva/podataka vraća `null`; ništa se ne aktivira, korisnik vidi samo opštu poruku, nikad sirovu grešku provajdera.
- **Isti `PAYMENTS_DRIVER` upravlja i tokom A** (online plaćanje računa polaznika): Monri za račune je dostupan samo kad je `PAYMENTS_DRIVER=monri` (uz postojeće `MONRI_ENABLED` + ključeve). Uz `manual`/`stripe` polaznik vidi „Online plaćanje trenutno nije dostupno. Uplatite u školi.“ (račune ne plaćamo Stripe-om: tok A i dalje nema drugog provajdera; to je otvoreno pitanje). Zbog toga su `MonriTest` i `PayOnlineAndRefundTest` dobili jedan red `payments.driver => monri` u konfiguraciji testa; ponašanje Monri koda je nepromijenjeno.
- Jedinstven interni model: `subscription_payments` (status `pending|paid|failed|cancelled|refunded`, iznos u minor jedinicama, valuta, `plan_code`, `period_months`, `reference_number` = poziv na broj, `driver`, `provider_reference`, `due_on`, `paid_at`, `confirmed_by_user_id`, `confirmation_note`, `refunded_amount_minor`; FORCE RLS, platformski kontekst za webhook/admina/podsjetnik; najviše jedan `pending` po školi) i `payment_webhook_events` (jedinstveno `(driver, event_id)` = idempotencija).
- `App\Domain\Payments\SubscriptionPayments` je jedino mjesto koje mijenja status uplate i aktivira pretplatu (`organizations.subscription_status='active'`, plan iz naloga, kraj perioda = max(danas, vrijedeći kraj) + `period_months` mjeseci). Aktivacija samo nakon (a) ručne potvrde platformskog admina za `manual` nalog ili (b) potpisanog, neduplog webhooka čija referenca, iznos i valuta odgovaraju nalogu.
- **Cijena nije izmišljena:** nalog nastaje samo kad je platformski admin na školi podesio plan, iznos i valutu (`OrganizationResource`) i status je `trial|active|past_due`. Inače „Cijena pretplate još nije određena“.
- Događaj `App\Domain\Payments\Events\PaymentConfirmed` (`payment.confirmed`) nakon potvrde: **hook za fiskalni sloj** (fiskalizacija B2B računa je otvoreno pitanje i nije implementirana). Nosi samo identifikatore i iznos.
- `PLANS_SELF_SERVE_BILLING` ostaje za samostalni **izbor/promjenu plana**; plaćanje plana koji je admin podesio ne zavisi od njega.

### Driveri

| Driver | Aktivan kad | Kartica | Webhook | Povrat |
|---|---|---|---|---|
| `manual` (zadano) | `PAYMENTS_MANUAL_BANK_ACCOUNT` + `LEGAL_COMPANY_LEGAL_NAME` + `LEGAL_COMPANY_ADDRESS` | ne | ne | ne |
| `monri` | `MONRI_ENABLED` + `MONRI_MERCHANT_KEY` + `MONRI_AUTHENTICITY_TOKEN` | da (forma, POST) | `POST /placanje/pretplata/monri/webhook` | ne ([PROVJERA]) |
| `stripe` | `STRIPE_SECRET_KEY` + `STRIPE_WEBHOOK_SECRET` | da (Checkout, redirect) | `POST /placanje/pretplata/stripe/webhook` | da (`/v1/refunds`) |

**Ručno plaćanje:** administrator škole na `/practice/pretplata` klikne „Izdaj nalog za uplatu“ → vidi uputstvo (primalac iz `LEGAL_COMPANY_*`, račun banke, iznos, poziv na broj, rok `PAYMENTS_MANUAL_DUE_DAYS`, svrha; prevedeno na bs/hr/sr/en/mk/sl) → uplati → platformski admin na stranici „Uplate pretplata“ (`/platform/uplate-pretplata`) klikne **Označi plaćeno** (potvrda, napomena, audit `subscription_payment.confirm_manual`) → pretplata je aktivna. Podsjetnik: `payments:remind-subscriptions` (dnevno 09:00) šalje e-poruku vlasnicima/adminima škole za naloge kojima rok ističe za ≤ `PAYMENTS_MANUAL_REMINDER_DAYS_BEFORE` dana ili je istekao, najviše jednom dnevno po nalogu. Format poziva na broj prema modelu banke nije propisan (koristi se naša 10-cifrena referenca) **[PROVJERA]** sa bankom/računovodstvom.

**Monri:** driver NE duplicira kriptografiju; poziva postojeći `App\Domain\Payments\MonriGateway` (isti digest forme i provjera `WP3-callback {ts} {digest}` sa tolerancijom vremena). **[PROVJERA]** oblik potpisa/polja nije provjeren naspram Monri sandboxa (Z7). Isključen dok nema ključeva.

**Stripe** (HTTP API, bez novih paketa; `stripe/stripe-php` nije u `composer.lock`), po https://docs.stripe.com: `POST /v1/checkout/sessions` (`mode=payment`, `price_data` iz internog naloga, `client_reference_id` = poziv na broj); webhook `Stripe-Signature: t=…,v1=…` = HMAC-SHA256(`webhook_secret`, `t.tijelo`) uz toleranciju (`STRIPE_WEBHOOK_TOLERANCE`, 300 s); `checkout.session.completed` sa `payment_status=paid` i `…async_payment_succeeded` = uplata, `…async_payment_failed` = neuspjeh, `…expired` se ignoriše. **[PROVJERA]** tačna imena polja i verzija API-ja nisu provjereni naspram živog naloga; provjeriti u Stripe sandboxu prije uključivanja.

### Sigurnost

- Tajne samo iz env-a, nikad u log ni u poruke grešaka; log sadrži samo driver, id uplate i ishod. CSRF izuzetak samo za `placanje/pretplata/*/webhook`.
- Webhook: nevažeći potpis → `400`; nepoznat/neaktivan driver ili driver bez webhooka → `404`; duplikat (isti event id) → `200 duplicate`; nepodudaran iznos/valuta → bez aktivacije + audit `subscription_payment.amount_mismatch` (`denied`). Povratak sa stranice procesora nije dokaz uplate.
- Ograničenje: Monri događaj bez `id` pada na `order_number` kao id događaja, pa kasniji odobren događaj za isti nalog nakon odbijenog bi bio „duplicate“; odbijen nalog je i inače konačan (`failed`), novi nalog traži novu referencu.

## 3. Otvorena pitanja

- Cijene i paketi: vlasnik proizvoda (admin ih danas upisuje po školi).
- Fiskalizacija/račun za B2B pretplatu: slušati `payment.confirmed`.
- Ugovor i sandbox sa Monri/Stripe prije uključivanja; Stripe za račune polaznika (tok A) nije napravljen.
- Ponavljajuće naplate: svaka potvrđena uplata produžava za `period_months` (zasad 1); automatska obnova ne postoji.
