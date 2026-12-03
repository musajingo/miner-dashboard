# MM International: Miner Dashboard

A small Laravel app where a logged-in customer manages their mining machines.

**Part 2 (code review):** see [CODE_REVIEW.md](CODE_REVIEW.md).

**Part 3 (deploy and backups):** see [Deploy on Ubuntu](#part-3-deploy-on-ubuntu) and [Backups](#backups-the-web-server-cant-read-or-delete).

## Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (or Docker Engine with Compose v2).

You don't need PHP, MySQL or Node on your machine. Everything runs in containers.

## Get the code

```bash
git clone https://github.com/musajingo/miner-dashboard.git
cd miner-dashboard
```

## Quick start

```bash
# 1. Create your settings file. Change APP_PORT here if 8000 is taken.
cp .env.example .env

# 2. Install PHP packages (the frontend build needs them).
docker compose run --rm app composer install

# 3. Start everything: nginx, PHP-FPM, MySQL, Mailpit, and a one-off frontend build.
docker compose up -d --build

# 4. Create the app key and the database tables.
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Open <http://localhost:8000> (or the `APP_PORT` you chose) and register an account.

Emails (like the verify-email link) aren't really sent. Read them in Mailpit at <http://localhost:8025>. See [Email](#email).

## Run the tests

Tests run on MySQL, in a separate `mm_international_testing` database, so your app data is never touched.

```bash
docker compose exec app php artisan test
```

## What's running

| Service   | What it does                                                     | Reach it at                                                |
| --------- | ---------------------------------------------------------------- | ---------------------------------------------------------- |
| `nginx`   | Web server. Only `public/index.php` may run as PHP.              | `http://localhost:${APP_PORT}` (default `8000`)            |
| `app`     | PHP-FPM 8.5 running Laravel                                      | -                                                          |
| `mysql`   | MySQL 8.4 with `mm_international` and `mm_international_testing` | `127.0.0.1:${DB_FORWARD_PORT}` (default `3306`)            |
| `mailpit` | Catches every email the app sends                                | `http://localhost:${MAIL_DASHBOARD_PORT}` (default `8025`) |
| `node`    | Builds the frontend once, then stops                             | -                                                          |

Ports are bound to `127.0.0.1`, so they're only reachable from your own machine.

## Email

**Local development:** [Mailpit](https://mailpit.axllent.org/) runs in Docker and catches every email the app sends, so nothing reaches a real inbox. Open <http://localhost:8025> to read them. It is for non-production setups only.

**Production:** Would send email through **AWS SES** using Laravel's built-in `ses` mail driver:

- `MAIL_MAILER=ses`, with the `aws/aws-sdk-php` package installed.
- Verify the sending domain in SES and publish its SPF, DKIM and DMARC records, so emails aren't marked as spam.
- Give the server an IAM role allowed only `ses:SendEmail` / `ses:SendRawEmail`, instead of storing access keys in `.env`.
- Send bounces and complaints to an SNS topic, and stop emailing addresses that bounce.

## Useful commands

```bash
docker compose ps                         # what's running
docker compose logs -f app nginx          # follow logs
docker compose up node                    # rebuild the frontend after CSS/JS changes
docker compose exec app php artisan tinker
docker compose down                       # stop (keeps database data)
docker compose down -v                    # stop and DELETE all database data
```

## Part 3: Deploy on Ubuntu

1. **Server:** log in with SSH keys only, no root login. Turn on automatic security updates and `fail2ban`.
2. **Firewall:** only SSH, 80 and 443 are open.
    ```bash
    ufw default deny incoming && ufw allow OpenSSH && ufw allow 80,443/tcp && ufw enable
    ```
3. **PHP:** `php8.5-fpm`, with `cgi.fix_pathinfo=0` like [docker/php/php.ini](docker/php/php.ini).
4. **App:** `composer install --no-dev`, `npm run build`, `APP_DEBUG=false`, `php artisan migrate --force`. Only `storage/` and `bootstrap/cache/` are writable.
5. **nginx:** same rules as [docker/nginx/default.conf](docker/nginx/default.conf). Only `public/index.php` runs as PHP, so an uploaded PHP file can never run.
6. **SSL:** `certbot --nginx -d miners.example.com`. Free certificate, renews itself, redirects HTTP to HTTPS.

## Backups the web server can't read or delete

Every night: dump the database and copy the avatar files, then:

- **Can't read:** encrypt them with a **public key** ([age](https://age-encryption.org/)). The private key that opens them is kept offline, never on the server.
- **Can't delete:** upload them to an S3 bucket. The server's key can only upload, not read or delete.
- **Test a restore** once a month.

```bash
mysqldump --single-transaction mm_international | gzip | age -r "$BACKUP_PUBLIC_KEY" \
  | aws s3 cp - "s3://mm-backups/db/$(date +%F).sql.gz.age"
```

## Production notes

- **Real IPs in the audit log:** behind a load balancer, set `trustProxies(at: [...])` in `bootstrap/app.php` to the proxy's IPs. Never `*`, or anyone can fake their IP.
- **Audit log can't be changed:** the app's database user only gets `SELECT` and `INSERT` on `miner_change_logs`.
