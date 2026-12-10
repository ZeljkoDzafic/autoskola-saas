# Prenos iz dental-saas u Vozačku

Izvor: `/Users/zeljkodzafic/Documents/work/dental-saas` (samo čitano, nije mijenjano). Prenesena je ideja i obrazac, ne kod jedan-na-jedan: tabele, imena, RLS varijabla (`autoskola.organization_id`), uloge i jezici su prilagođeni Vozačkoj. Ovo je pregled za ljudski pregled; pravno nepotvrđeno.

| Funkcija u dental-saas | Status u Vozačkoj | Šta je urađeno / razlog |
|---|---|---|
| Brisanje naloga pacijenta (`PatientAccountDeletionService`) | Prenijeto i prilagođeno | `AccountErasure`: anonimizacija naloga i ličnih podataka polaznika, ostaju evidencije škole bez identiteta; grace period i opoziv (dental briše odmah). Matična knjiga ostaje dok advokat ne potvrdi (`privacy.erasure_clears_register_entries`) |
| Javna stranica zahtjeva za brisanje (`/brisanje-naloga`, statična) | Prenijeto i prošireno | `/zahtjev-za-podatke/{brisanje\|izvoz}`: isti odgovor za svaku adresu, potpisana i jednokratna veza, GET samo prikazuje stranicu, radnju izvršava POST |
| Izvoz podataka pacijenta (`PatientExportController`) | Prenijeto | `StudentDataExport` (JSON), preko javne veze i iz portala (`/student/privatnost`); bez tajni |
| Marketinški pristanak (`MarketingConsentService`, tabela `marketing_consents`) | Prenijeto | `marketing_consents` (RLS + FORCE), opoziv čuva red, verzija teksta, audit; poruke o ispitu samo uz pristanak (`exam_messages`) |
| TOTP za osoblje (Filament `AppAuthentication`) + recovery kodovi | Prenijeto | Migracija 058, `User` implementira interfejse, šifrovana tajna i kodovi, audit bez tajni; obje panele |
| Politika TOTP za vlasnika (`RequireOwnerTotp`) | Prenijeto | Rola `owner`, iza `OWNER_TOTP_REQUIRED` (podrazumijevano isključeno) |
| API ključevi po ordinaciji (scope, istek, rotacija, audit, rate limit) | Prenijeto | `api_keys` (RLS + FORCE), format `vzk.<org>.<id>.<tajna>`, scope `lessons:read` i `vehicles:read`, plan mora imati `api_access` |
| Javna API dokumentacija iz OpenAPI + test usklađenosti | Prenijeto | `/api-docs` generisan iz `integration-openapi.yaml`; test pada ako se rute i ugovor razilaze u bilo kom smjeru ili se servirana kopija razlikuje od izvora |
| Retention (`RetentionPolicyService`, `RetentionReport`, review komanda, admin pregled) | Prenijeto i prilagođeno | `RetentionReport`, `retention:review` (samo izvještaj, ništa se ne briše), platformska stranica `Retention`; dental označava dokumente, Vozačka broji kandidate po klasi |
| Rođendanske čestitke / recall | Ne primjenjuje se | Nema ekvivalenta u autoškoli |
| Klinički AI (triage, `PiiRedactor`, `HelpAssistant`) | Ne primjenjuje se | Van opsega proizvoda |
| Medicinski kartoni, dokumenti, DICOM, laboratorij | Ne primjenjuje se | Nema kliničkih podataka |
| Fiskalizacija adapteri (FBiH, RS, MK) | Već postoji (fail-closed) | Vozačka ima `FiscalizationRouter`; ovjera kod servisera ostaje T-21 |
| Planovi i trial (`EntitlementService`) | Već preneseno u T-26 | Iz termini-saas/dental obrasca |
| Kanali poruka (Telegram, Viber, SMS) i opt-in | Već postoji | Dodani webhookovi i vezivanje (T-28) |
| Mail transporti (Brevo, SendGrid, Mailgun, Mailchimp) | Nije prenijeto | Provajder se bira u Z3; Laravel SMTP je dovoljan do tada |
| Pacijentski portal OTP prijava | Nije prenijeto | Portal polaznika već ima prijavu; promjena je izvan opsega |
