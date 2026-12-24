# Deploy PHP 8.3 to the DirectAdmin dev subdomain

Step-by-step guide for putting the PHP 8.3 branch on
`https://dev.daotaolaixebachviet.edu.vn` (DirectAdmin shared hosting, account
`daotaola6686`) so the [staging checklist](ROADMAP.md#staging-checklist) can be run on
the real hosting stack before any production change.

| Item | Value (from the DirectAdmin panel) |
|------|------------------------------------|
| Subdomain | `dev.daotaolaixebachviet.edu.vn` |
| Document root | `/home/daotaola6686/domains/dev.daotaolaixebachviet.edu.vn/public_html` |
| PHP version shown at the start | PHP 7.4 (must become 8.3) |
| Docroot content at the start | `cgi-bin/`, `index.html` (DirectAdmin placeholder) |

> **Ground rules.** Touch only the `dev` subdomain, its own database and its own files.
> Never edit the parent domain, its `public_html`, its PHP version or the production
> database (`daotaola6686_db`). Never import a production dump into dev. This is a
> manual deployment: do not run Docker, `start.sh` or `mariadb-upgrade` on the host.
> Menu names below follow the DirectAdmin *Evolution* skin; other skins use similar labels.

---

## 0. What you need before starting

- [ ] The commit to deploy, already verified locally (section 1).
- [ ] DirectAdmin login for the hosting account.
- [ ] A way to transfer files: DirectAdmin **File Manager**, or SFTP/FTPS (never plain FTP).
- [ ] Fresh dev-only secrets (generated in section 4). Do **not** reuse production values.
- [ ] 60–90 minutes, plus time for the full staging checklist.

---

## 1. Verify the release locally

From the repository root on the branch you are deploying (PHP is not needed on the host;
everything runs in the PHP 8.3 image built from the [Dockerfile](../../Dockerfile)):

```bash
git status --short          # must be empty: deploy committed code only
git rev-parse --short HEAD  # write this down as the release id
docker build -t bv-php83-bookworm:test .

# Lint every tracked PHP file on 8.3 and run the DB-free regressions
docker run --rm --network none -v "$PWD":/app:ro -w /app --entrypoint sh bv-php83-bookworm:test -c '
  fail=0
  for f in $(find . -name "*.php" -not -path "./node_modules/*" -not -path "./.git/*" -not -path "./.npm-cache/*"); do
    php -d error_reporting=-1 -l "$f" >/dev/null 2>&1 || { echo "LINT FAIL $f"; fail=1; }
  done
  php scripts/regression_security_hardening.php && php scripts/regression_php83_runtime.php && exit $fail'
```

Both scripts must print `OK`. `regression_php83_runtime.php` guards the router crash that
made every public page return HTTP 500 on PHP 8 (see [ROADMAP.md](ROADMAP.md)).

---

## 2. Build the upload package

Docker's [.dockerignore](../../.dockerignore) does **not** apply to manual uploads, so
build the package explicitly from the committed tree (untracked folders such as
`node_modules/`, `.npm-cache/`, `.venv/` and `dist/` are never included this way):

```bash
REL_ID=$(git rev-parse --short HEAD)
WORK=$(mktemp -d) && mkdir "$WORK/release"
git archive --format=tar HEAD | tar -x -C "$WORK/release"
cd "$WORK/release"

# Remove everything that must not be on a web server
rm -rf .git* .github .vscode .impeccable .dockerignore docs openspec scripts backups logs \
       verification-fixtures mau_import_daotao private_upload upload/elfinder/.trash dist
rm -f  *.sql *.md *.xlsx *.json *.yml *.yaml *.toml *.sh Dockerfile xd_*.php test_xd_*.php
find . -name .DS_Store -delete

# Empty private folders the app writes to (blocked from the web by .htaccess)
mkdir -p backups private_upload

# Sanity checks: no dumps, spreadsheets or env files may remain
find . \( -iname '*.sql' -o -iname '*.xls*' -o -iname '*.csv' -o -iname '*.env' \) \
       -not -path './admin/elfinder/*'
ls -A       # expect: .htaccess 404.php admin ajax assets backups caches index.php libraries
            #         lock.php paging_ajax private_upload robots.txt sources templates thumbs upload watermark

cd .. && zip -qr "bv-dev-$REL_ID.zip" release && ls -lh "bv-dev-$REL_ID.zip"
```

Verified result for this layout: about 2,400 files / 100 MB, and all 706 PHP files lint
clean on PHP 8.3. The only `.sql` left is `admin/elfinder/php/MySQLStorage.sql` (vendor
sample; `.htaccess` returns 403 for every `*.sql`).

**Review the bundled images** in `upload/elfinder/`, `upload/news/` and `upload/photo/`
before uploading: some exam-notice images may contain learner names. Remove any you do not
want on a dev host.

---

## 3. Prepare the dev subdomain in DirectAdmin

1. **Switch PHP to 8.3 for `dev` only.** *Account Manager → Subdomain Management*: click
   the pencil next to `PHP 7.4` in the `dev` row (or *Document Root Override → PHP
   Version Selector*), choose **8.3**, save. If 8.3 is not offered, ask the provider; do
   not change the parent domain as a workaround. Reference:
   [DirectAdmin multiple PHP versions](https://docs.directadmin.com/webservices/php/multiple-php.html).
2. **TLS.** *Security → SSL Certificates*: confirm the certificate covers
   `dev.daotaolaixebachviet.edu.vn`; if not, issue a Let's Encrypt certificate that
   includes that name. Leave the parent domain's certificate settings unchanged.
3. **Restrict access before the first upload.** *Advanced Features → Password Protected
   Directories*: protect `domains/dev.daotaolaixebachviet.edu.vn/public_html` with a
   dev-only user, or ask the provider for an IP allowlist. `robots.txt` is not an access
   control. Check in a private window that both `/` and `/admin/` ask for credentials.
4. **Back up the current dev docroot** (*File Manager* → select all in the dev
   `public_html` → *Compress*), then move the archive outside the docroot, e.g. to
   `/home/daotaola6686/dev-backups/`.

---

## 4. Create the dev database and secrets

### 4.1 Database and user

*Account Manager → MySQL Management → Create new Database*:

- Database: e.g. `daotaola6686_dev`; user: e.g. `daotaola6686_devu` (DirectAdmin adds the
  `daotaola6686_` prefix). Use a strong random password. Never reuse `daotaola6686_db`.
- Note the host shown by the panel (usually `localhost`).

### 4.2 Data: schema plus public content only

Make the import file locally in a disposable, network-less container. The production
data never leaves your machine; only the schema and public-content tables are exported:

```bash
docker run -d --name bv-export --network none -e PORT=8080 bv-php83-bookworm:test
# wait until the base dump has been imported (start.sh prints "Database imported.")
until docker logs bv-export 2>&1 | grep -q "Database imported"; do sleep 3; done

docker exec bv-export sh -c 'cd /var/www/html && for f in migration_daotao migration_xangdau \
  migration_cabin migration_hoadon migration_payroll_employee; do \
  mysql daotaola6686_db < $f.sql || echo "FAILED $f"; done'

# The seed dump holds the real SMTP passwords in table_setting.options. Blank them so the
# dev copy can neither leak nor send mail; the query must print 0.
docker exec bv-export mysql daotaola6686_db -e "update table_setting
  set options=json_set(options,'$.password_gmail','','$.password_host','') where json_valid(options);
  select count(*) as not_blanked from table_setting
  where json_unquote(json_extract(options,'$.password_gmail'))<>''
     or json_unquote(json_extract(options,'$.password_host'))<>''"

docker exec bv-export mysqldump --no-data --skip-comments daotaola6686_db > dev_schema.sql
docker exec bv-export mysqldump --no-create-info --skip-comments daotaola6686_db \
  table_setting table_static table_photo table_seo table_seopage table_lang table_tags \
  table_news table_news_list table_news_cat table_news_item table_news_sub table_gallery \
  table_city table_district table_wards table_street table_status \
  table_permission_group table_permission > dev_public_content.sql
docker rm -f bv-export
```

Rehearsed on 2026-12-22: 60 tables in `dev_schema.sql`, rows only for the listed tables,
SMTP passwords empty. Review `dev_public_content.sql` and remove anything that is not public.
`table_setting.analytics`, `headjs` and `bodyjs` hold the production tracking scripts; empty
them in the dev database if dev traffic must not reach production analytics.

The first line of a dump made by MariaDB 10.11 is `/*M!999999\- enable the sandbox mode */`.
phpMyAdmin and MariaDB servers ignore it, but an old `mysql` command-line client fails on it
with `Unknown command '\-'`; delete that line if you import with such a client.

Learner, staff, payroll, finance, member, order, contact and log tables
are exported **empty** on purpose. The training (`dt_*`) and fuel (`xd_*`) tables that
are created at runtime are rebuilt by `admin/sources/daotao/schema.php` and
`admin/sources/xangdau/schema.php` on the first admin request.

Import both files into the dev database with *phpMyAdmin* (schema first), then delete the
local files.

### 4.3 Dev super admin

The super admin is the `table_user` row with username `admin` ([ROLES.md](ROLES.md)).
Admin passwords use `password_hash()`. Generate a hash locally:

```bash
docker run --rm --network none --entrypoint php bv-php83-bookworm:test \
  -r 'echo password_hash(trim(fgets(STDIN)), PASSWORD_DEFAULT), "\n";'
# type the dev-only password, press Enter, copy the $2y$... line
```

In phpMyAdmin, on the dev database only:

```sql
INSERT INTO table_user (id, username, password, ten, hienthi, id_nhomquyen)
VALUES (1, 'admin', '<paste $2y$ hash>', 'Dev admin', 1, 0);
```

Create a second, limited user through the admin UI later to test permissions.

### 4.4 Configuration through `SetEnv`

[libraries/config.php](../../libraries/config.php) reads its settings with `getenv()` and
falls back to built-in defaults. Those defaults point at the production database name, so
dev **must** provide every value below. On DirectAdmin, set them with `SetEnv` in a block
at the **top** of the dev `public_html/.htaccess`. This block exists only on the server:
never commit it and keep a private copy outside the docroot.

```apache
# ---- dev-only settings (server copy only; never commit) ----
SetEnv MYSQLHOST localhost
SetEnv MYSQLPORT 3306
SetEnv MYSQLDATABASE daotaola6686_dev
SetEnv MYSQLUSER daotaola6686_devu
SetEnv MYSQLPASSWORD "<dev db password>"
SetEnv APP_HOST dev.daotaolaixebachviet.edu.vn
SetEnv APP_SECRET "<random 32+ chars>"
SetEnv APP_SALT "<random 32+ chars>"
SetEnv RECAPTCHA_SITEKEY "<key valid for the dev host>"
SetEnv RECAPTCHA_SECRET "<matching secret>"
SetEnv ONESIGNAL_APP_ID "<isolated test app, or leave a dummy value>"
SetEnv ONESIGNAL_REST_KEY "<isolated test key, or leave a dummy value>"
# ---- end dev-only settings ----
```

Notes:

- Generate secrets with `openssl rand -base64 32` (strip `"` characters).
- Apache denies `/.htaccess` by default (verified: HTTP 403). Section 6 checks this on the host.
- `SetEnv` reaches `getenv()` under mod_php (verified locally), PHP-FPM through
  `mod_proxy_fcgi` and LiteSpeed. Section 5.3 proves it on the real host. If the probe
  shows `MISSING`, stop and ask the provider for a per-vhost environment mechanism; do
  **not** let the app run on fallbacks.
- OneSignal is disabled in config (`'active' => false`), but still use non-production keys.

---

## 5. Upload and configure files

### 5.1 Upload

1. *System Info & Files → File Manager* → `domains/dev.daotaolaixebachviet.edu.vn/`.
   Upload `bv-dev-<id>.zip` **next to** `public_html` (not inside it), then *Extract*.
2. Move the placeholder `public_html/index.html` out of the docroot, e.g. into
   `/home/daotaola6686/dev-backups/`. Keep `cgi-bin/`.
3. Move the contents of the extracted `release/` folder into `public_html/`. Include the
   hidden `.htaccess` files: the root one and `upload/.htaccess`.
4. Merge the `SetEnv` block from 4.4 into the top of `public_html/.htaccess`.
5. Delete the zip and the empty `release/` folder.

For subsequent code updates, the [GitHub Actions workflow](../../.github/workflows/deploy.yml)
uses **explicit FTPS on port 21** with certificate verification. Set `FTP_SERVER` to the
provider's FTP hostname (without a scheme, port or path) that matches the TLS certificate.
`FTP_USERNAME_DEV` and `FTP_PASSWORD_DEV` must belong to a DirectAdmin FTP account rooted at
the dev docroot (*Account Manager → FTP Management*), not the main hosting account.

Complete the manual bootstrap first: CI does not sync `.htaccess` (including dev `SetEnv` and
access rules), `config.php`, uploads, writable runtime directories, database dumps or test
data. Apply any later `.htaccess` or `config.php` changes manually without overwriting dev
settings.

The workflow checks DNS, TCP port 21 and the FTP greeting, then `AUTH TLS` and the certificate
before the upload. This check uses no FTP credentials and transfers no files. If it fails:

| Last reported stage | What to check |
|---|---|
| DNS lookup | Compare `FTP_SERVER` with the provider's hostname or the host in a working explicit-FTPS client. |
| TCP port 21 / FTP greeting | Ask the provider to check the FTP service and firewall logs for the GitHub-hosted runner at the failed run's UTC time. |
| AUTH TLS / certificate verification | Check explicit FTPS support and the certificate chain and hostname. Do not disable verification. |

If all three stages pass but the upload action still fails, investigate login and FTP session
setup separately. The preflight does not check credentials, permissions or passive data ports.

### 5.2 Permissions

| Path (inside `public_html`) | Mode | Why |
|-----------------------------|------|-----|
| directories | `755` | default |
| files | `644` | default |
| `caches/`, `thumbs/`, `watermark/` | `755` (writable by the PHP user) | page cache, generated thumbnails |
| `upload/` and all its subfolders | `755` (writable) | admin uploads; [constant.php](../../libraries/constant.php) creates missing subfolders |
| `backups/`, `private_upload/` | `755` (writable) | pre-delete JSON backups, private vehicle-repair files |

On DirectAdmin, PHP normally runs as the account user, so `755` is enough. Never use
`777`. If writes fail, ask the provider which user PHP runs as.

### 5.3 Prove the runtime before opening the app

Create `public_html/zz-probe-<random>.php` with exactly this content:

```php
<?php header('Content-Type: text/plain');
echo 'PHP ', PHP_VERSION, ' (', PHP_SAPI, ")\n";
foreach (['pdo_mysql','mysqli','gd','curl','zip','intl','mbstring','exif','fileinfo','calendar',
          'dom','SimpleXML','xml','xmlreader','xmlwriter','openssl','session'] as $m)
    echo str_pad($m, 12), extension_loaded($m) ? 'ok' : 'MISSING', "\n";
foreach (['MYSQLHOST','MYSQLPORT','MYSQLDATABASE','MYSQLUSER','MYSQLPASSWORD','APP_HOST',
          'APP_SECRET','APP_SALT','RECAPTCHA_SITEKEY','RECAPTCHA_SECRET'] as $k)
    echo str_pad($k, 18), getenv($k) === false ? 'MISSING' : 'set', "\n";
echo 'db=', getenv('MYSQLDATABASE') === 'daotaola6686_db' ? 'PRODUCTION NAME - STOP' : 'dev', "\n";
echo 'upload_max_filesize=', ini_get('upload_max_filesize'), ' post_max_size=', ini_get('post_max_size'),
     ' memory_limit=', ini_get('memory_limit'), ' max_execution_time=', ini_get('max_execution_time'), "\n";
echo 'soffice=', trim((string)@shell_exec('command -v soffice libreoffice 2>/dev/null')) ?: 'not found', "\n";
```

Open it once in the browser, then **delete it immediately**. Required result:

- `PHP 8.3.x`; every extension `ok`. `calendar` is used by the admin dashboard.
- Every variable `set`, `db=dev`.
- Limits at least `64M` / `64M` (`post_max_size` ≥ `upload_max_filesize`), `256M`, `300`.
  Change them in *Advanced Features → PHP Settings* (or `.user.ini`) if lower.
- `soffice`: if `not found` (common on shared hosting), `.xlsb` fuel imports and the
  LibreOffice-based PDF exports cannot work on this host. Record it; test those paths on
  Docker staging instead. Other imports and exports do not need it.

---

## 6. Smoke tests

Run from your machine. Add `-u user:pass` while the directory is password protected.

```bash
H=https://dev.daotaolaixebachviet.edu.vn
for p in / /gioi-thieu /tin-tuc /lien-he /cong-giao-vien /admin/; do
  printf '%s %s\n' "$(curl -s -o /dev/null -w '%{http_code}' "$H$p")" "$p"; done
# expected: 200 for pages, 302 for /admin/ (redirect to the login page)

for p in /.htaccess /backups/ /private_upload/ /scripts/ /docs/ /daotaola6686_db.sql \
         /admin/elfinder/php/MySQLStorage.sql /upload/.htaccess /zz-probe.php; do
  printf '%s %s\n' "$(curl -s -o /dev/null -w '%{http_code}' "$H$p")" "$p"; done
# expected: 403 or 404 for every line, never 200
```

Then in a browser, using only synthetic records:

| Check | Expected result |
|-------|-----------------|
| Home, news, contact, teacher portal | Real pages (not the placeholder), no PHP errors, links stay on `dev` |
| Admin login (`admin` + dev password) | Login works; dashboard calendar renders |
| Admin limited user | Allowed modules open; forbidden actions are refused; save/delete work with CSRF tokens |
| Training → Finance (`com=daotao&act=taichinh`) | List renders (was HTTP 500 before the SQL fix) |
| Public exam/fuel lookup, cabin booking/cancel | Match/no-match fixtures behave; the 11th wrong attempt in 15 minutes is rate-limited |
| Excel import, Word/PDF export, image upload | Work with synthetic files; `.xlsb`/LibreOffice paths only if `soffice` exists |
| Server error log (*System Info & Files → Error Log*, `dev` domain) | No PHP fatal errors |

Record the date, release id, PHP version from the probe and every failure in
[ROADMAP.md](ROADMAP.md#staging-checklist). A green local run does not sign off DirectAdmin.

---

## 7. Rollback (dev only)

1. In *File Manager*, empty the dev `public_html` (keep `cgi-bin/`) and extract the backup
   archive from step 3.4, or restore `index.html` for a placeholder.
2. If the database is broken, drop and recreate the dev database and import 4.2 again.
3. Optionally set the `dev` PHP version back to 7.4.
4. Confirm the parent site `https://daotaolaixebachviet.edu.vn` was never touched.

---

## 8. Troubleshooting

| Symptom | Likely cause | Fix |
|---------|--------------|-----|
| Every public page returns HTTP 500 on PHP 8 | Release older than the AltoRouter fix | Deploy a commit where `scripts/regression_php83_runtime.php` passes |
| Database error page or wrong data | `SetEnv` not reaching PHP | Re-run the probe; check variable names and quotes |
| Dashboard stops half-way | `calendar` extension missing | Enable it in the PHP selector/extension list for 8.3 |
| Friendly URLs return 404 | `.htaccess` missing or `mod_rewrite` disabled | Upload the hidden `.htaccess`; ask the provider |
| Images or uploads fail | Folder not writable by PHP | Section 5.2 |
| `.xlsb` import fails | No LibreOffice on host | Expected on shared hosting; use Docker staging |
