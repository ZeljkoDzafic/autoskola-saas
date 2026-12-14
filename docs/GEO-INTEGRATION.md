# Geo: integracija u ovom repou

Opšti opis modula: `docs/GEO.md`.

## Šta je povezano (Vozačka)

* Migracija `0001_01_01_000082_add_city_id_to_organizations_and_directory_profiles`: opcioni `city_id` na `organizations` i `directory_profiles`; tekstualni `city` ostaje.
* Forme: platforma (`OrganizationResource`) i profil škole (`SchoolProfile`) koriste `GeoFields::city()`; zapisuje se kanonski naziv grada, pa filter imenika škola (koji lista postojeće vrijednosti `city`) postepeno dobija jedinstvena imena.
* Backfill: `php artisan geo:backfill organizations --country-column=country_code`, i `directory_profiles`.
* Nije urađeno: filter imenika i dalje poredi tekst (`lower(city)`), a ne `city_id`.
