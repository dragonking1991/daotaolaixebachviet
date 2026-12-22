# Security

This document describes the security model of the application, the audit performed during the
PHP 8.3 upgrade, changes in the upgrade worktree, and what operators must still do. This is
an internal engineering document, not a deployment approval or a guarantee of complete coverage.

## Security model at a glance

| Area | Mechanism | Code |
|------|-----------|------|
| Admin authentication | Session (`$_SESSION[$login_admin]`) + `sessionhash = md5(sha1(password.username))` re-validated against `#_user` on every request; 24 h idle expiry | [requick.php](../../libraries/requick.php), [ajax_login.php](../../admin/ajax/ajax_login.php) |
| Admin passwords | `password_hash(PASSWORD_DEFAULT)`; legacy `md5(secret.password.salt)` still accepted once and **rehashed on login** | `hash_admin_password` / `verify_admin_password` in [class.Functions.php](../../libraries/class/class.Functions.php) |
| Login brute force | Per-IP attempts/lock in `#_user_limit`; IP from `Fly-Client-IP` → last `X-Forwarded-For` hop → `REMOTE_ADDR` | `getRealIPAddress` |
| Session fixation | `session_regenerate_id(true)` after successful login | ajax_login.php |
| Authorization | Permission strings `com_act[_type]` checked in requick.php; username `admin` and `debug-developer` bypass | see [ROLES.md](ROLES.md) |
| CSRF | Per-session 64-hex token; required for every admin POST and for write acts over GET; header `X-CSRF-Token`, field/param `_csrf` | [admin_csrf.php](../../libraries/admin_csrf.php), [admin-csrf.js](../../admin/assets/js/admin-csrf.js), [ADR 0003](adr/0003-csrf-for-all-admin-modules.md) |
| SQL | PDO prepared statements (`rawQuery($sql, $params)`); modified admin AJAX handlers restrict dynamic table names to allowlists | [class.PDODb.php](../../libraries/class/class.PDODb.php), [ajax_config.php](../../admin/ajax/ajax_config.php) |
| Output encoding | `htmlspecialchars` on output (partial coverage — legacy templates) | — |
| Public lookup abuse | File-based per-IP rate limit for failed lookups | [rate_limit.php](../../libraries/rate_limit.php) |
| File manager | elFinder behind admin login + CSRF for write commands; archive/extract/netmount disabled; no HTML uploads | [admin/index.php](../../admin/index.php), [connector.minimal.php](../../admin/elfinder/php/connector.minimal.php) |
| Web exposure of files | `.htaccess` denies `backups/ scripts/ openspec/ logs/ .git .github verification-fixtures/ mau_import_daotao/ private_upload/`, `*.sql`, and root `zip md yml yaml toml sh json xls xlsx xlsm csv` | [.htaccess](../../.htaccess) |
| Secrets | Environment variables with legacy fallbacks | [config.php](../../libraries/config.php), [ADR 0005](adr/0005-secrets-from-environment.md) |

## Audit findings (PHP 8.3 upgrade, branch `feat/php83-upgrade`)

Line numbers refer to the fixed code on the upgrade branch.

| # | Severity | File | Lines | Vulnerability | Confidence | Fix |
|---|----------|------|-------|---------------|------------|-----|
| 1 | 🔴 CRITICAL | libraries/requick.php | 188 | Login check skipped for **any** `act=login`, allowing unauthenticated access to admin modules | 9/10 | Exemption limited to `com=user&act=login` |
| 2 | 🔴 CRITICAL | libraries/requick.php | 4 | Local file inclusion via `com` (path built from user input) | 9/10 | `com` must match `^[a-zA-Z_]*$`, else `index` |
| 3 | 🔴 CRITICAL | admin/index.php, admin/elfinder/php/connector.minimal.php | 37-48, 2, 158 | elFinder connector reachable without login; archive/extract RCE (CVE-2021-32682); FTP netmount | 9/10 | Login gate, CSRF on write cmds, `archive/extract/netmount` disabled, `text/html` upload removed |
| 4 | 🔴 CRITICAL | ajax/tracuu.php | 25 | Public SQL injection via CCCD + reflected/stored XSS in lookup output | 9/10 | Bound parameters, escaped output, empty input short-circuit |
| 5 | 🟠 HIGH | admin/ajax/ajax_status.php, ajax_stt.php, ajax_copy.php, ajax_category.php, ajax_place.php | various | SQL injection through table/column names and ids in admin AJAX | 8/10 | Table/column whitelists (`admin_ajax_table_allowed`), int casts |
| 6 | 🟠 HIGH | admin/sources/*.php (12 files) | list views | SQL injection through `keyword` and filter params | 8/10 | `LIKE ?` with bound params, int casts |
| 7 | 🟠 HIGH | libraries/admin_csrf.php, libraries/requick.php | 49-76, 195 | No CSRF protection outside the daotao/xangdau modules (delete links, saves) | 8/10 | Global guard for all admin modules and admin AJAX |
| 8 | 🟠 HIGH | admin/ajax/ajax_login.php, admin/sources/user.php | 69-76 | Admin passwords stored as unsalted-per-user md5 | 9/10 | `password_hash` + transparent rehash on login |
| 9 | 🟠 HIGH | libraries/config.php | 39-91 | Hard-coded secrets (salt/secret, reCAPTCHA, OneSignal REST key, master `pass_admin`) | 9/10 | Env vars; `pass_admin` removed. **Keys still need rotation** |
| 10 | 🟠 HIGH | ajax/ajax_phantrang.php, ajax_run_slick*.php, ajax_product.php, paging_ajax/ajax_paging_loc.php | — | Unused public endpoints with SQL injection | 8/10 | Deleted (no references) |
| 11 | 🟡 MEDIUM | libraries/class/class.Functions.php | `getRealIPAddress` | Login throttling depends on trusted client IP information | 8/10 | `Client-IP` is ignored; the remaining forwarding headers still require a trusted proxy boundary |
| 12 | 🟡 MEDIUM | libraries/class/class.Functions.php | `uploadImage` | Extension check by substring (e.g. `.pn`, `.jp` passed) | 7/10 | Exact match against allowed list |
| 13 | 🟡 MEDIUM | ajax/tracuu.php, ajax/tracuu_nhanvien.php, ajax/tracuu_daotao.php, ajax/tracuu_xangdau.php, ajax/cabin_dangky.php | lookup handlers | Enumeration of public exam, payroll, training, fuel-training, and cabin identity lookups | 7/10 | Per-IP failed-attempt limits: exam 30/10 min; payroll, training, fuel-training, and cabin 10/15 min |
| 14 | 🟡 MEDIUM | .htaccess, .dockerignore, repository | — | Personal-data spreadsheets/fixtures served from web root and baked into the image | 8/10 | Blocked over HTTP and excluded from image. **Still in git history** |
| 15 | 🟡 MEDIUM | libraries/config.php | 117 | Client-supplied host can influence absolute URLs | 7/10 | Set `APP_HOST` in production; fallback validation checks syntax, not ownership |
| 16 | ⚪ LOW | libraries/requick.php, admin/ajax/ajax_login.php | 34 | Predictable session/login token `md5(time())` | 6/10 | `bin2hex(random_bytes(16))` |
| 17 | ⚪ LOW | Dockerfile | 1 | Unsupported PHP 7.4 runtime and manually installed LibreOffice packages | 8/10 | `php:8.3-apache-bookworm`, LibreOffice from Debian repo |
| 18 | 🟠 HIGH | daotaola6686_db.sql | `table_setting` row | Tracked seed dump contains the live SMTP passwords (`password_gmail`, `password_host` in `options`) | 9/10 | Open: blocked over HTTP and blanked in the dev export ([DEPLOY_DIRECTADMIN_DEV.md](DEPLOY_DIRECTADMIN_DEV.md#42-data-schema-plus-public-content-only)). **Rotate both passwords; still in git history** |

Tests: [scripts/regression_security_hardening.php](../../scripts/regression_security_hardening.php)
passed on PHP 7.4 and 8.3 without a database. Selected checks also failed against the pre-hardening
baseline. [scripts/regression_security_audit.php](../../scripts/regression_security_audit.php)
requires `--local-db`; the full DB-backed run and browser checks are pending.

## Required operator actions

1. **Set secrets** on Fly: `APP_SECRET`, `APP_SALT` (keep the *current* values until all admins have
   logged in once, because legacy md5 hashes need them), `RECAPTCHA_SITEKEY`, `RECAPTCHA_SECRET`,
   `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_KEY`, `APP_HOST`, `MYSQLPASSWORD`.
2. **Rotate** reCAPTCHA and OneSignal keys — the old ones are in git history. Rotate the two SMTP
   mailbox passwords stored in `table_setting.options` too (finding 18), then update them in the admin settings.
3. **Change admin passwords** that may have been exposed; each admin's hash migrates to bcrypt on next login.
4. If `MYSQLPASSWORD` changes on an existing volume, run `ALTER USER` (see [INFRASTRUCTURE.md](INFRASTRUCTURE.md)).
5. **Purge personal data from git history** (`backups/*.sql`, `*.xlsx` with student lists,
   `verification-fixtures/`) using `git filter-repo`, then force-push and re-clone. Coordinate with all clones.
6. Upgrade elFinder to ≥ 2.1.62 (current bundled version 2.1.57; dangerous commands are disabled as a mitigation).

## Not covered yet

See [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md#security). Summary: member (`#_member`) and
front-end account passwords still use md5; teacher-portal and public-site forms rely on their own
protections, not the admin CSRF layer; output escaping in legacy templates is incomplete; no Content-Security-Policy.

## Reporting

Report suspected vulnerabilities privately to the maintainers; do not open public issues with
exploit details.
