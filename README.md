# MM International: Miner Dashboard

A small Laravel app where a logged-in customer manages their mining machines.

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

# 3. Start everything: nginx, PHP-FPM, MySQL, and a one-off frontend build.
docker compose up -d --build

# 4. Create the app key and the database tables.
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Open <http://localhost:8000> (or the `APP_PORT` you chose) and register an account.

## Run the tests

Tests run on MySQL, in a separate `mm_international_testing` database, so your app data is never touched.

```bash
docker compose exec app php artisan test
```

## What's running

| Service | What it does                                                     | Reach it at                                     |
| ------- | ---------------------------------------------------------------- | ----------------------------------------------- |
| `nginx` | Web server. Only `public/index.php` may run as PHP.              | `http://localhost:${APP_PORT}` (default `8000`) |
| `app`   | PHP-FPM 8.5 running Laravel                                      | -                                               |
| `mysql` | MySQL 8.4 with `mm_international` and `mm_international_testing` | `127.0.0.1:${DB_FORWARD_PORT}` (default `3306`) |
| `node`  | Builds the frontend once, then stops                             | -                                               |

Ports are bound to `127.0.0.1`, so they're only reachable from your own machine.

## Useful commands

```bash
docker compose ps                         # what's running
docker compose logs -f app nginx          # follow logs
docker compose up node                    # rebuild the frontend after CSS/JS changes
docker compose exec app php artisan tinker
docker compose down                       # stop (keeps database data)
docker compose down -v                    # stop and DELETE all database data
```
