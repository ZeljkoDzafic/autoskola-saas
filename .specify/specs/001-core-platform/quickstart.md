# Quickstart za razvoj — AutoSkola SaaS

Sve komande se pokreću iz root-a repoa (`./platform` je bind-mountan na `/app` u kontejneru).

```bash
cp platform/.env.example platform/.env
cp .env.example .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Verify prije commita (isto što CI):

```bash
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse
docker compose exec app php artisan test
```

Javni API je dostupan na `http://localhost:8092/public/schools`.
Studentski portal na `http://localhost:8092/student/prijava`.
Filament Practice panel na `http://localhost:8092/practice`.
Filament Platform panel na `http://localhost:8092/platform`.
