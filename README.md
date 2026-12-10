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

## Deploying the security fixes

Back up the database first, then:

```
php artisan uploads:make-private             # moves uploaded files out of the public folder
php artisan optimize:clear
```

## Security settings on the server

In the server's `.env`:

```
APP_ENV=production
APP_DEBUG=false
TRUSTED_HOSTS=spdpay.cocobod.net
```

- `TRUSTED_HOSTS` is the list of names the site answers to (comma separated). Requests sent to the
  server's bare IP address or with any other host name are refused.
- `APP_DEBUG` must be `false` on the live server: with it on, an error page shows passwords and keys.
- The server should accept web traffic from Cloudflare only, not directly on its public IP address.
- Accounts are created by an Admin under Access > Users. There is no sign-up, on the site or the API.
- Signing in is not enough on its own: each page names the roles that do that job. An account with
  the default "User" role sees only the dashboard, advice register, reports and guide.
- Uploaded files (signature pictures, cheque collection scans) are shown to signed-in staff only.
  Their address is still `/storage/uploads/<name>`, but the application answers it, not the web
  server: `public/.htaccess` has the rule, and `uploads:make-private` keeps the files in
  `storage/app/uploads`, outside the public folder. On a web server that does not read `.htaccess`
  (nginx), running that command is what closes the folder.
- After the first deploy of this, clear Cloudflare's cache (Caching > Configuration > Purge
  Everything) if the site is behind it: it may hold copies of the old signature pictures.
