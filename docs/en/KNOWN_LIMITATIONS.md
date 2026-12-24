# Known Limitations

Known issues, technical debt and untested areas. Keep this list honest: add items when you find
them, remove them only when fixed and verified.

## Runtime / platform

- **PHP 8.3 upgrade not yet validated against a staging database or browser.** PHP lint, selected
  DB-free regressions and Excel fixture comparisons passed. That is not a full regression run;
  DB-backed and UI workflows remain pending. See [ROADMAP.md](ROADMAP.md#staging-checklist).
- **PDO error mode** is not set explicitly; PHP 8 throws `PDOException` where PHP 7.4 returned
  `false`. Previously silent SQL errors can now surface as 500 errors.
- **Production hides all errors** (`error_reporting(0)` unless `error-reporting` is enabled in
  [config.php](../../libraries/config.php)); there is no central error log.
- **Single container runs both Apache and MariaDB.** No replica, no managed DB; backups depend on
  Fly volume snapshots and in-app dumps.
- **MariaDB 10.5 → 10.11 upgrade is one-way** for the data directory. Snapshot before deploying the
  Bookworm image.
- **Runtime uploads are not persistent** on Fly/Render (only `/var/lib/mysql` is a volume).
- **512 MB VM**: large Excel imports (PHPExcel loads whole workbooks) and LibreOffice conversions
  can hit memory limits (`memory_limit=256M`).
- **Cold starts**: `min_machines_running = 0` means the first request after idle also starts MariaDB.

## Third-party libraries

- **PHPExcel** (abandoned upstream) is vendored and patched locally for PHP 8; behaviour is
  verified with fixtures but untested formats may still raise deprecations.
  See [ADR 0006](adr/0006-keep-phpexcel-for-now.md).
- **PHPWord** is an old vendored version, patched only for the string-offset syntax.
- **elFinder 2.1.57** is affected by CVE-2021-32682; mitigated by disabling `archive`, `extract`
  and `netmount`. Upgrade recommended.
- No Composer: libraries are copied under [libraries/](../../libraries/) and `admin/`; there is no
  automated dependency vulnerability scanning.

## Security

- Member (`#_member`) passwords and front-end account passwords ([sources/user.php](../../sources/user.php)) still use md5.
- Legacy `APP_SECRET`/`APP_SALT` must stay set until every admin has logged in once after the
  upgrade (needed to verify and migrate md5 hashes).
- Old secrets and personal-data files remain in **git history** until purged.
- Output escaping in legacy templates is incomplete; there is no Content-Security-Policy.
- The payroll employee lookup code defaults to the employee's CCCD (ID number). Rate limiting
  reduces enumeration but anyone who knows a CCCD can view that employee's payroll. Encourage
  employees to change their lookup code.
- The new per-IP limiter covers failed attempts on two lookup endpoints, not all public lookups.
  Counters are local to the container's temporary filesystem, are not shared across instances,
  and can be lost when the container is replaced. Concurrent requests are not counted atomically.
- Client-IP selection assumes the deployment proxy sets or sanitizes forwarding headers. Verify
  this in staging and prevent direct access to the origin before relying on IP-based throttling.
- The admin CSRF layer relies on `admin-csrf.js` to add tokens to links, forms and AJAX. Pages
  that build requests without jQuery or outside the observed DOM may need the token added manually
  (`window.adminCsrfUrl(url)`).
- `check_permission()` bypasses all checks for the username `admin` and when `debug-developer` is on.
- The router also exempts `saveImages` and `uploadExcel` from its permission check. Confirm the
  intended module-level permissions, particularly for payroll imports, before deployment.

## Code base

- No framework, no autoloader for app code beyond `libraries/autoload.php`; global variables
  (`$d`, `$func`, `$config`, `$lang`, `$com`, `$act`) are shared across includes.
- Many PHP files use **CRLF** line endings; editors must preserve them to keep diffs clean.
- Several root-level scratch scripts (`xd_*.php`, `test_xd_*.php`) are empty placeholders; they
  are excluded from the image.
- `backups/` contains SQL dumps committed to git (excluded from the image and blocked over HTTP).
- An exploratory PHP 8.3 run reported errors in `regression_htkh.php`, `regression_kythi_roster.php`
  and `regression_xe_suachua.php`. The missing `dt_finance_block_delete()` helper in the vehicle
  repair regression also failed at the compatibility baseline. Do not count these runs as passes.
- `.github/workflows/deploy.yml` runs PHP lint and PHPCompatibility 8.3 checks on pushes to
  `dev`, then deploys through FTP if checks pass. The compatibility scan excludes bundled
  upstream elFinder, PHPMailer, PHPExcel and PHPWord code; these libraries are not covered by
  that CI gate. Other application regressions remain manual (see [CONVENTIONS.md](CONVENTIONS.md)).
