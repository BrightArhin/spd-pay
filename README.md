#BANK ADVICE APPLICATION
# spd-pay

## Local database (MySQL in Docker)

`docker-compose.mysql.yml` runs a standalone MySQL 8.0 container (`spdpay-mysql`) using the `DB_*` values from `.env`
(`DB_PASSWORD` must stay single-quoted so Docker Compose doesn't treat `$` as a variable).

```
docker compose -f docker-compose.mysql.yml up -d
php artisan migrate
php artisan passport:install   # first time only: OAuth keys + clients for API login
php artisan serve              # http://127.0.0.1:8000
```

Reset the database: `docker compose -f docker-compose.mysql.yml down -v`
