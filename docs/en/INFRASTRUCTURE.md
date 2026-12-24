# Infrastructure

## Overview

The application ships as **one Docker image** that contains Apache + PHP and, in production,
a MariaDB server started inside the same container. Persistent data lives on a Fly.io volume.

```mermaid
flowchart LR
  U[Browser] -->|HTTPS| FLY[Fly.io edge<br/>force_https]
  FLY -->|:10000| AP[Apache 2 + mod_php 8.3<br/>php:8.3-apache-bookworm]
  AP --> APP[/var/www/html<br/>PHP app/]
  APP -->|unix socket /run/mysqld/mysqld.sock| DB[(MariaDB 10.11<br/>same container)]
  DB --- VOL[(Fly volume mysql_data<br/>/var/lib/mysql)]
  APP --> LO[LibreOffice headless<br/>xlsb → xlsx, docx → pdf]
```

## Image ([Dockerfile](../../Dockerfile))

| Layer | Details |
|-------|---------|
| Base | `php:8.3-apache-bookworm` (Debian 12). See [ADR 0002](adr/0002-debian-bookworm-base-image.md). |
| Apache modules | `rewrite headers expires deflate`; `AllowOverride All` so the root [.htaccess](../../.htaccess) applies. |
| PHP extensions | `pdo pdo_mysql mysqli gd(freetype,jpeg) curl zip intl mbstring exif calendar` (+ bundled defaults). `calendar` provides `cal_days_in_month()` for the admin dashboard. |
| Database | `mariadb-server` from Debian (10.11 on Bookworm). |
| Office | `libreoffice-calc libreoffice-writer libreoffice-core` + `fonts-dejavu fonts-liberation`, installed without recommends. Used to read `.xlsb` fuel-training imports and to render Mẫu 03/BV documents to PDF. |
| PHP ini | `upload_max_filesize=64M`, `post_max_size=64M`, `memory_limit=256M`, `max_execution_time=300`, `date.timezone=Asia/Ho_Chi_Minh`, `pdo_mysql.default_socket=/run/mysqld/mysqld.sock`. |
| Port | `ENV PORT=10000`, `EXPOSE 10000`. |
| Entrypoint | [start.sh](../../start.sh) |

Verified build (upgrade branch): PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7.

### Build context exclusions ([.dockerignore](../../.dockerignore))

Excluded from the image: `.git`, `.DS_Store`, compose/fly files, READMEs, `docs/`, logs, caches,
thumbs, `backups/`, `*.zip`, `openspec/`, `verification-fixtures/`, `mau_import_daotao/`, `*.xlsx`,
`*.xls`, `*.csv`, the root debug scripts `xd_*.php` / `test_xd_*.php`, and the git-ignored local
folders `node_modules/`, `.npm-cache/`, `.venv/` and `dist/` (`dist/` holds production update SQL).
The seed dump `daotaola6686_db.sql` and `migration_*.sql` are included. `start.sh` imports only
the dump and `migration_kysathach.sql` when the embedded database has fewer than five tables.

## Startup sequence ([start.sh](../../start.sh))

1. Rewrite Apache `Listen` and the default vhost to `$PORT` (default 10000).
2. **External DB mode** — if `MYSQLHOST` is set and is not `localhost`/`127.0.0.1`
   (docker-compose), wait up to 60 s for it and start Apache. No local MariaDB.
3. **Embedded DB mode** (Fly/Render):
   1. `mysql_install_db` if `/var/lib/mysql/mysql` is missing.
   2. Clean stale pid/socket, fix ownership, start `mysqld` in the background. The ownership step
      is required for the Bookworm upgrade: `mysql` is UID 101 in the Bullseye image and UID 100 in
      Bookworm. Without it, MariaDB 10.11 fails on an old volume with
      `Can't create/write to file './ddl_recovery.log' (Errcode: 13)`. This was verified on a
      disposable 10.5 → 10.11 rehearsal.
   3. Wait up to 60 s for `mysqladmin ping`.
   4. `mariadb-upgrade -u root --silent` — upgrades system tables when the data directory was
      created by an older MariaDB (10.5 from the Bullseye image). Startup currently logs a warning
      and continues if the upgrade command fails; inspect the logs before accepting the instance.
   5. Create database `daotaola6686_db` (utf8mb4_unicode_ci) and user `daotaola6686_db@localhost`
      with password `${MYSQLPASSWORD:-localpass123}`.
   6. If the schema has fewer than 5 tables, import `daotaola6686_db.sql` and
      `migration_kysathach.sql`.
4. `apache2-foreground`.

> `CREATE USER IF NOT EXISTS` does not change the password of an existing user. When rotating
> `MYSQLPASSWORD` on an existing volume, run `ALTER USER 'daotaola6686_db'@'localhost' IDENTIFIED BY '…';`
> manually (see [SECURITY.md](SECURITY.md)).

## Environment variables

Read in [libraries/config.php](../../libraries/config.php) via `getenv()`; each falls back to a
legacy built-in value so an unconfigured deployment keeps working.

| Variable | Purpose | Fallback |
|----------|---------|----------|
| `PORT` | Apache listen port | `10000` |
| `MYSQLHOST` | DB host; non-local value switches start.sh to external DB mode | `localhost` |
| `MYSQLPORT` | DB port | `3306` |
| `MYSQLDATABASE` | DB name | `daotaola6686_db` |
| `MYSQLUSER` | DB user | `daotaola6686_db` |
| `MYSQLPASSWORD` | DB password (app and start.sh) | legacy local value — **set in production** |
| `APP_SECRET` / `APP_SALT` | Legacy admin password hashing pepper/salt (still needed to verify not-yet-migrated md5 hashes) | legacy values |
| `APP_HOST` | Canonical host for absolute links; otherwise a validated `Host` header is used | — |
| `RECAPTCHA_SITEKEY` / `RECAPTCHA_SECRET` | Google reCAPTCHA keys | legacy keys — **rotate** |
| `ONESIGNAL_APP_ID` / `ONESIGNAL_REST_KEY` | Push notifications | legacy keys — **rotate** |

Set on Fly with `fly secrets set NAME=value -a bachviet-daotao`.

## Hosting targets

### Fly.io ([fly.toml](../../fly.toml))

- App `bachviet-daotao`, region `sin`, `internal_port = 10000`, `force_https = true`.
- Auto stop/start machines, `min_machines_running = 0` (cold starts: MariaDB startup adds seconds).
- VM `shared-cpu-1x`, 512 MB RAM — LibreOffice conversions and large Excel imports are memory-heavy.
- Volume `mysql_data` mounted at `/var/lib/mysql`. **Only the database is persistent**; files
  written to `upload/` at runtime are lost on redeploy unless stored elsewhere (see
  [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md)).

### Render ([render.yaml](../../render.yaml))

Docker web service `bachviet-daotao`, region singapore, free plan, health check `/robots.txt`,
`PORT=10000`. No persistent disk is declared, so the embedded DB is ephemeral there.

### DirectAdmin dev subdomain

`dev.daotaolaixebachviet.edu.vn` on the DirectAdmin account `daotaola6686` is a manual,
non-Docker staging target. It uses the host's own PHP 8.3 handler and web server, with a separate
database and settings passed through `SetEnv`. Follow [DEPLOY_DIRECTADMIN_DEV.md](DEPLOY_DIRECTADMIN_DEV.md).

### Local development ([docker-compose.yml](../../docker-compose.yml))

- `web`: builds the image, binds the repo to `/var/www/html`, port `8080:80`, external DB mode.
- `db`: `mysql:8.0` with `mysql_native_password`, `NO_ENGINE_SUBSTITUTION`, port `3307:3306`,
  seeds from `daotaola6686_db.sql`. Credentials there are local-only defaults.

```bash
docker compose up --build
# site:  http://localhost:8080
# admin: http://localhost:8080/admin/
```

## Running checks without a local PHP

PHP is not required on the host; use the image:

```bash
# Lint every tracked PHP file on 8.3
git ls-files '*.php' | docker run --rm -i --network none -v "$PWD:/app:ro" -w /app \
  --entrypoint sh php:8.3-cli -c 'result=0; while IFS= read -r f; do php -l "$f" >/dev/null || result=1; done; exit "$result"'

# DB-free regression tests
docker run --rm --network none -v "$PWD:/app:ro" -w /app php:8.3-cli \
  php scripts/regression_security_hardening.php
docker run --rm --network none -v "$PWD:/app:ro" -w /app php:8.3-cli \
  php scripts/regression_php83_runtime.php
```

Scripts that print `Usage: … --local-db` need a throwaway local database — never point them at
production.

## Deployment & rollback (PHP 8.3 upgrade)

1. **Snapshot the Fly volume** before the first Bookworm deploy (MariaDB 10.5 → 10.11 is a one-way
   data-directory upgrade): `fly volumes snapshots create <volume-id>`.
2. Set the secrets listed above. Do not rotate the legacy password-hash inputs until all legacy
   admin hashes have been migrated or reset. Test the volume upgrade and rollback on a disposable restore.
3. Deploy the `feat/php83-upgrade` image to a staging app first; run the checks in
   [ROADMAP.md](ROADMAP.md#staging-checklist).
4. Deploy production.
5. Rollback: redeploy the previous image **and** restore the volume snapshot (an older MariaDB
   cannot reliably open a data directory upgraded by 10.11). Code rollback point:
   git tag `backup/pre-php83-e72c9b4`.

## Backups

- In-app: the training module has backup/restore features (see [MODULES.md](MODULES.md));
  backup files are stored under `backups/`, which is denied over HTTP by `.htaccess` and excluded
  from the image.
- Infrastructure: retain Fly volume snapshots and a separately stored logical database export.
  A code tag does not back up database contents or uploaded files.
