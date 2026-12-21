# Roadmap

## 1. PHP 7.4 → 8.3 upgrade (in progress)

Branch `feat/php83-upgrade`. Rollback tag: `backup/pre-php83-e72c9b4` (code before any upgrade work).
Decision records: [ADR 0001](adr/0001-upgrade-php-8.3.md), [ADR 0002](adr/0002-debian-bookworm-base-image.md).

### Phase status

| Phase | Scope | Status | Evidence |
|-------|-------|--------|----------|
| 0. Baseline | Lint all PHP files on 7.4/8.3, PHPCompatibility scan, fixtures captured | ✅ Done | 14 files failed on 8.x before fixes |
| 1. Blockers | Parse error in `libraries/type/config-type-newsletter.php` (blocked admin bootstrap); PHPExcel `{}` string offsets (fatal) | ✅ Done (commit `0afc5c6`) | — |
| 2. Deprecations / TypeErrors | optional-before-required params, dynamic property, Excel5 autofilter TypeError, `strftime`, `utf8_decode` | ✅ Done (commit `0afc5c6`) | 12 Excel fixtures byte-identical 7.4 vs 8.3 |
| 3. Runtime image | `php:8.3-apache-bookworm`, LibreOffice from Debian, `mariadb-upgrade` in start.sh | ✅ Done | Image builds: PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7 |
| 4. Security hardening | Implemented mitigations and remaining findings — see [SECURITY.md](SECURITY.md) | In review | DB-free checks pass on 7.4 and 8.3; failed-lookup limits cover public exam, payroll, training, fuel-training, and cabin identity checks; image excludes `docs/`; DB/browser staging is pending |
| 5. Staging (DB + browser) | Full workflows against an isolated, sanitized database | Pending | — |
| 6. Production cut-over | Volume snapshot, secrets, deploy | ⏳ Pending | — |

### What changed for PHP 8 compatibility (no behaviour change intended)

- `$s{0}` → `$s[0]` in 12 PHPExcel files and the PHPWord ZipStreamWrapper (removed in PHP 8.0).
- Optional parameters before required ones: defaults removed where PHP already treated them as
  required (`PDODb::createlogs`, `pushOnesignal`, `phpqrcode`, PHPExcel).
- `PHPExcel_Calculation::$_debugLog` declared (dynamic properties deprecated in 8.2).
- PHPExcel Excel5 writer autofilter double `stringFromColumnIndex` call fixed (TypeError in 8).
- Admin dashboard/SEO: `strftime` → `date`, `utf8_decode` length → `mb_strlen`.

### PHP 8 behaviour differences to keep in mind

| Change in PHP 8.x | Risk here |
|-------------------|-----------|
| PDO default error mode is `ERRMODE_EXCEPTION` | Queries that silently failed on 7.4 now throw. `class.PDODb.php` sets no explicit mode. Watch logs on staging. |
| `0 == "abc"` is now `false` | Loose comparisons of ids/strings in legacy code (e.g. `if($x == 0)`). |
| Arithmetic/`count()` on non-countable/null throws `TypeError` | Unset arrays passed to `count()` in templates. |
| Undefined array key/variable → warning (was notice) | Hidden in production (`error_reporting` 0) but logged if enabled. |
| `htmlspecialchars` default flags now include `ENT_QUOTES` | Single quotes now encoded; output may differ slightly in attributes. |

### Staging checklist

Use an isolated database with synthetic or sanitized fixtures. Never point a regression script
at production; `--local-db` is an opt-in flag, not a connection safety check.

- [ ] Admin login with an existing (md5) account → succeeds and hash in `table_user.password` becomes `$2y$…`.
- [ ] Every admin list view with keyword search and filters (news, product, order, contact, places, tags, users).
- [ ] Delete / delete-all / status toggles / ordering (CSRF token attached by `admin-csrf.js`).
- [ ] Legacy forms that post via plain HTML (save in each module), large upload > 64 MB shows the "too large" message.
- [ ] elFinder from CKEditor: browse, upload, rename, delete.
- [ ] Non-admin user with a permission group: add/edit/save in each granted module.
- [ ] Training (`daotao`): student import from Excel, exam session import (`.xls` results), HTKH Word/PDF export, backups.
- [ ] Fuel training (`xangdau`): `.xlsb` import via LibreOffice, invoices, payments, exports.
- [ ] Public lookups: exam lookup by CCCD, payroll employee lookup and reference update, rate-limit message after repeated failures.
- [ ] Teacher portal (`cong-giao-vien`) login and pages.
- [ ] Run each applicable DB-backed regression using its documented arguments and the isolated DB.
- [ ] Verify which migrations are required on a restored schema; startup does not apply all migrations.
- [ ] Verify that limited admin roles cannot import payroll or upload images without the intended permissions.
- [ ] Keep engineering docs out of the web-served image and verify that they are not publicly reachable.

## 2. Next (after cut-over)

| Priority | Item | Why |
|----------|------|-----|
| High | Rotate leaked keys, purge personal data from git history | See [SECURITY.md](SECURITY.md#required-operator-actions) |
| High | Persistent storage for `upload/` (Fly volume or object storage) | Runtime uploads are lost on redeploy |
| High | Upgrade elFinder ≥ 2.1.62 | CVE-2021-32682 mitigated only by disabling commands |
| Medium | Migrate PHPExcel → PhpSpreadsheet ([ADR 0006](adr/0006-keep-phpexcel-for-now.md)) | PHPExcel is abandoned; patched copy only |
| Medium | Member/front-end passwords → `password_hash` | Still md5 |
| Medium | Explicit PDO error mode + central logging | Predictable error handling on PHP 8 |
| Medium | Composer for third-party libraries | Libraries are vendored by hand under `libraries/` |
| Low | Content-Security-Policy and template output escaping audit | Defense in depth against XSS |
| Low | Plan PHP 8.4 (PHP 8.3 security support ends 31 Dec 2027) | Lifecycle |
