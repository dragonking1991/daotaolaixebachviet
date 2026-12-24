# Architecture

This document describes how the Bách Việt driving-school code base is put together: entry points,
request lifecycle, bootstrap, data access, caching, sessions, uploads, document generation and the
split between the public site and the admin panel. Every statement links to the file it was verified
against. Related documents: [MODULES.md](MODULES.md), [DATABASE.md](DATABASE.md),
[SECURITY.md](SECURITY.md), [INFRASTRUCTURE.md](INFRASTRUCTURE.md), [CONVENTIONS.md](CONVENTIONS.md).

## 1. Summary

- Plain PHP (no framework, no Composer). Classes are loaded by a tiny custom autoloader
  ([autoload.php](../../libraries/autoload.php)); feature code is mostly procedural functions in
  `admin/sources/**` and `libraries/*.php`.
- Two independent front controllers: the public site [index.php](../../index.php) and the admin panel
  [admin/index.php](../../admin/index.php). Both share `libraries/`.
- AJAX endpoints are standalone scripts in [ajax/](../../ajax/) (public) and
  [admin/ajax/](../../admin/ajax/) (admin). Each bootstraps itself through an `ajax_config.php`.
- MySQL/MariaDB through a PDO wrapper ([class.PDODb.php](../../libraries/class/class.PDODb.php));
  table names are written with the `#_` placeholder, replaced by the prefix `table_`
  ([config.php](../../libraries/config.php)).
- Runtime target: PHP 8.3 on `php:8.3-apache-bookworm` with LibreOffice headless installed for
  document conversion ([Dockerfile](../../Dockerfile)).

## 2. Entry points

| Entry point | Purpose | Bootstrap |
|---|---|---|
| [index.php](../../index.php) | Public website, lookups (tra cứu), cabin registration, teacher portal (`cong-giao-vien`) | `config.php` → `autoload.php` → services → [router.php](../../libraries/router.php) → [templates/index.php](../../templates/index.php) |
| [admin/index.php](../../admin/index.php) | Admin CMS and management modules (`daotao`, `xangdau`, `hoadon`, `cabin`, …) | `config.php` → `autoload.php` → `admin_csrf.php`, `import_kit.php` → `config-type.php` → [requick.php](../../libraries/requick.php) → layout + `TEMPLATE.$template."_tpl.php"` |
| [ajax/*.php](../../ajax/) | Public AJAX (cart, district/ward dropdowns, lookups, cabin registration, QR image) | [ajax/ajax_config.php](../../ajax/ajax_config.php) |
| [admin/ajax/*.php](../../admin/ajax/) | Admin AJAX (status toggle, sort order, slug check, uploads, copy, category dropdowns, login) | [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) (login + CSRF header required) |
| [paging_ajax/ajax_paging.php](../../paging_ajax/ajax_paging.php) | Legacy AJAX product paging | includes `../ajax/ajax_config.php` |
| `admin/index.php?elfinder=1` | elFinder file-manager connector used by CKEditor | [admin/index.php](../../admin/index.php) requires `elfinder/php/connector.minimal.php` after a login + CSRF check |
| [scripts/*.php](../../scripts/) | CLI regression and maintenance scripts (blocked from the web by [.htaccess](../../.htaccess)) | each script defines `LIBRARIES`/`SOURCES` and requires `config.php` itself |

Apache rewrites every non-file, non-directory request to `index.php`, rewrites `cong-giao-vien` to
`index.php`, and returns 403 for `backups/`, `scripts/`, `openspec/`, `logs/`, `.git`,
`verification-fixtures/`, `mau_import_daotao/`, `private_upload/`, `*.sql`, and root-level
`*.md|*.json|*.xlsx|…` files ([.htaccess](../../.htaccess)).

Root files `xd_*.php` and `test_xd_*.php` are empty and excluded from the Docker image by
[.dockerignore](../../.dockerignore). [lock.php](../../lock.php) is a static "notification / coming soon"
page; whether it is used is not determined.

## 3. Bootstrap

### 3.1 Constants defined by each entry point

| Constant | Public (`index.php`) | Admin (`admin/index.php`) |
|---|---|---|
| `LIBRARIES` | `./libraries/` | `../libraries/` |
| `SOURCES` | `./sources/` | `./sources/` (i.e. `admin/sources/`) |
| `TEMPLATE` | `./templates/` (defined in `router.php`) | `./templates/` (i.e. `admin/templates/`) |
| `LAYOUT` | `layout/` | `layout/` |
| `THUMBS` / `WATERMARK` | `thumbs` / `watermark` | `../thumbs` / `../watermark` |

### 3.2 `libraries/config.php`

[config.php](../../libraries/config.php) refuses direct access (`if(!defined('LIBRARIES')) die`),
sets the timezone to `Asia/Ho_Chi_Minh`, and builds `$config`:

- `database`: host/user/password/name/port from `MYSQLHOST`, `MYSQLUSER`, `MYSQLPASSWORD`,
  `MYSQLDATABASE`, `MYSQLPORT` env vars with local defaults; `prefix => 'table_'`, `charset => 'utf8'`.
- `website`: `secret`/`salt` (env `APP_SECRET`/`APP_SALT`) for legacy MD5 admin hashes, debug
  flags, upload max size, language arrays (see [I18N.md](I18N.md)).
- `login`: session keys `LoginAdmin` / `LoginMember`, attempt/delay limits.
- `googleAPI.recaptcha` and `oneSignal` keys (env overridable).
- Reverse-proxy detection (`X-Forwarded-Proto`, `Fly-Forwarded-Proto`) and a validated host
  (`APP_HOST` or a regex-checked `Host` header) produce `$config_base` / `$config_url`.
- Finally requires [constant.php](../../libraries/constant.php), which creates `upload/` and its
  sub-folders and defines `UPLOAD_<NAME>` / `UPLOAD_<NAME>_L` path constants (see §8).

### 3.3 Autoloader and core classes

[autoload.php](../../libraries/autoload.php) registers an `spl_autoload_register` callback that maps
class `X` to `libraries/class/class.X.php`. Classes in [libraries/class/](../../libraries/class/):

| Class | Role |
|---|---|
| `PDODb` | DB wrapper (raw queries + query builder), see §5 |
| `Functions` | Grab-bag helper: login checks, password hashing, permissions (`check_access`, `check_permission`), uploads, thumbnails, slugs (`changeTitle`), pagination, money/date formatting, redirects (`transfer`, `redirect`) |
| `FileCache` | File-based query cache, see §6 |
| `Seo`, `BreadCrumbs`, `Statistic` | Public-site SEO metadata, breadcrumbs, visitor counter |
| `AltoRouter` | URL router for the public site |
| `AntiSQLInjection` | Instantiated on the public site (`$injection`); its constructor scans `$_SERVER['QUERY_STRING']` against a keyword blacklist |
| `Email` | Mail sending (uses [PHPMailer](../../libraries/PHPMailer/)) |
| `Cart`, `AddonsOnline`, `MobileDetect` | Legacy shop cart, add-on widgets, device detection |
| `CssMinify`, `JsMinify` | Asset bundling controlled by `debug-css` / `debug-js` |
| `PaginationsAjax` | AJAX pagination helper |

Feature libraries that are not classes are loaded with `require_once` where needed, e.g.
[daotao_lib.php](../../libraries/daotao_lib.php), [import_kit.php](../../libraries/import_kit.php),
[xangdau_config.php](../../libraries/xangdau_config.php), [payroll_monthly.php](../../libraries/payroll_monthly.php),
[lichon_lib.php](../../libraries/lichon_lib.php), [xe_suachua_lib.php](../../libraries/xe_suachua_lib.php),
[qr_helper.php](../../libraries/qr_helper.php), [rate_limit.php](../../libraries/rate_limit.php),
[season_theme.php](../../libraries/season_theme.php).

## 4. Request lifecycle and routing

### 4.1 Public site

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as Apache (.htaccess)
    participant I as index.php
    participant R as libraries/router.php
    participant S as sources/<source>.php
    participant T as templates/index.php
    B->>A: GET /tin-tuc
    A->>I: rewrite to index.php
    I->>I: session_start, config.php, AutoLoad, new PDODb/Functions/...
    I->>R: require router.php
    R->>R: checkHTTP, checkUrl, checkLogin
    R->>R: AltoRouter match -> $com
    R->>R: load #_setting (FileCache 7200s), set $lang, require lang/lang$lang.php
    R->>R: require sources/allpage.php (logo, counters, newsletter POST)
    R->>R: $requick slug lookup (news/static) -> $_GET[id], $com
    R->>R: switch($com) -> $source, $template, $type, SEO type
    R->>S: include SOURCES.$source.".php"
    S-->>R: sets $items, $row_detail, ...
    I->>T: include TEMPLATE."index.php"
    T->>T: layout parts + include TEMPLATE.$template."_tpl.php"
    T-->>B: HTML
```

Details from [router.php](../../libraries/router.php):

1. AltoRouter routes: `''`/`index.php` → `index`, `sitemap.xml`, `[a:com]`, `[a:com]/[a:lang]/`,
   `[a:com]/[a:action]`, plus closures for on-demand thumbnails `thumbs/{w}x{h}x{z}/{src}` and
   watermarks. `admin`/`admin/` redirect to `admin/index.php`. No match → `404.php`.
2. `$com` is `htmlspecialchars`-escaped. The special case `index.php?com=cong-giao-vien` maps to the
   teacher portal.
3. `$requick` maps slugs (`tenkhongdau<lang>`) of `news_list`, `news` and `static` rows to
   canonical `$com` values (`tin-tuc`, `dao-tao`, `chieu-sinh-dao-tao`, `tai-lieu`, `chinh-sach`,
   `gioi-thieu`, `lien-he`).
4. A `switch($com)` sets `$source` (file in [sources/](../../sources/)), `$template` (path under
   [templates/](../../templates/) without `_tpl.php`), `$type` and the SEO type. Lookup pages:
   `tra-cuu-thong-tin`, `tra-cuu-qr-thanh-toan`, `tra-cuu-nhan-vien`, `dang-ky-hoc-cabin`,
   `tra-cuu-xang-dau`, `tra-cuu-qua-trinh-hoc`, `ly-thuyet-online`, `cong-giao-vien`.
5. [templates/index.php](../../templates/index.php) renders `layout/head.php`, `css.php`, `seo.php`,
   `header.php`, slider or breadcrumb, the page template, then `footer.php`, `copy.php`, `addon.php`,
   `modal.php`, `js.php`.

The output is filtered by [wejnswpwhitespacefix.php](../../libraries/wejnswpwhitespacefix.php), an
output buffer that strips leading whitespace from text/HTML/XML responses.

### 4.2 Admin panel

```mermaid
flowchart TD
    A[admin/index.php?com=X&act=Y&type=Z] --> B[config.php + AutoLoad]
    B --> C[admin_csrf.php + import_kit.php]
    C --> D[new PDODb, Seo, Email, Functions, FileCache]
    D --> E[checkHTTP + config-type.php]
    E --> F[load #_setting]
    F --> G[requick.php]
    G --> G1[sanitize com/act/type/id...]
    G1 --> G2[single-session check: password hash + user_token, 24h idle]
    G2 --> G3{permission enabled and not super-admin?}
    G3 -- yes --> G4[build list_quyen from permission group, check com_act_type + aliases]
    G3 -- no --> G5
    G4 --> G5[require login unless com=user&act=login]
    G5 --> G6[admin_csrf_guard unless com is daotao/xangdau]
    G6 --> G7[delete cache if act is save*/delete*/capnhat]
    G7 --> H[include admin/sources/X.php]
    H --> I{switch act}
    I --> J[sets $template or streams file / transfer]
    J --> K[admin/index.php HTML: header, menu, TEMPLATE.$template._tpl.php, footer]
```

[requick.php](../../libraries/requick.php) reads `com` (must match `^[a-zA-Z_]*$`, otherwise
`index`), `act`, `type`, `kind`, `val`, `idc`, `id`, `p`, then performs the session, permission,
login and CSRF checks shown above and includes `admin/sources/$com.php` if it exists (otherwise
`$template = "index"`). Each source file `switch`es on `$act`, sets `$template` (e.g.
`news/man/items`) and global variables consumed by the template. `daotao` and `xangdau` are
dispatcher files that `require_once` many sub-files from
[admin/sources/daotao/](../../admin/sources/daotao/) and [admin/sources/xangdau/](../../admin/sources/xangdau/)
and call `admin_csrf_guard()` themselves ([daotao.php](../../admin/sources/daotao.php),
[xangdau.php](../../admin/sources/xangdau.php)).

When no admin is logged in, [admin/index.php](../../admin/index.php) renders
`templates/user/login_tpl.php`; login is posted to [ajax_login.php](../../admin/ajax/ajax_login.php).

### 4.3 AJAX

- Public: [ajax/ajax_config.php](../../ajax/ajax_config.php) starts the session, defaults
  `$_SESSION['lang']` to `vi` when unset, creates `$d`, `$func`, `$cache`, `$cart`, loads the language
  file and cached `#_setting`. There is no CSRF layer; the CCCD and employee lookups use per-IP
  rate limiting ([rate_limit.php](../../libraries/rate_limit.php)).
- Admin: [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) dies unless logged in, then
  calls `admin_csrf_ajax_guard()` (token in `X-CSRF-Token`, `_csrf` POST/GET). It also exposes
  `admin_ajax_table_allowed()` / `admin_ajax_list_tables()`, a whitelist of tables that
  `ajax_status`, `ajax_stt` and `ajax_copy` may touch.

## 5. Database layer

[class.PDODb.php](../../libraries/class/class.PDODb.php) (a PDO port of the MysqliDb API, see
[Readme-PDOBb.md](../../libraries/Readme-PDOBb.md)):

- Connection string `mysql:host=…;dbname=…;port=…;charset=utf8` built in `connect()`.
- `rawQuery($sql, $params)`, `rawQueryOne()`, `rawQueryValue()` replace `#_` with the prefix and
  bind `?` parameters. Builder methods (`where`, `get`, `getOne`, `insert`, `update`, `delete`,
  `orderBy`, `join`, `paginate`, transactions) also exist and are used for inserts/updates.
- The constructor calls `getAllSchema()`, which reads `information_schema.columns` for the whole
  database on every request.
- Any raw query containing `delete` is logged through `createlogs()` to a `logs/` folder under the
  document root (blocked from the web by `.htaccess`).
- Feature modules create or alter their own tables idempotently at runtime, e.g.
  `dt_ensure_tables()` in [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php)
  (`CREATE TABLE IF NOT EXISTS table_dt_* … utf8mb4`) and
  [admin/sources/xangdau/schema.php](../../admin/sources/xangdau/schema.php). Root-level
  `migration_*.sql` files hold the original DDL. Details: [DATABASE.md](DATABASE.md).

## 6. Caching

[class.FileCache.php](../../libraries/class/class.FileCache.php) stores serialized
`[expiry, data]` arrays in `caches/cache_<md5(sql)>`. `getCache($sql, 'fetch'|'result', $ttl)` runs
`rawQueryOne`/`rawQuery` on a miss. The `#_setting` row is cached for 7200 s on the public site and
in public AJAX. The admin wipes the whole cache folder (`DeleteCache()`) on any `save*`, `delete*`
or `capnhat` act ([requick.php](../../libraries/requick.php)), in the admin AJAX endpoints `ajax_status`, `ajax_stt`, `ajax_copy` and `ajax_filer`, and via
`com=cache&act=delete` ([admin/sources/cache.php](../../admin/sources/cache.php)).

Static assets: `CssMinify`/`JsMinify` bundle CSS/JS (debug flags in `config.php`); admin assets use
`?v=filemtime(...)` cache-busting ([admin/index.php](../../admin/index.php)). Thumbnails are generated
on demand by `Functions::createThumb()` via the `thumbs/…` route.

## 7. Sessions

Native PHP sessions (`session_start()` at the top of every entry point). Keys observed:

| Key | Owner |
|---|---|
| `$_SESSION['LoginAdmin']` (`$login_admin`) | Admin login: `active`, `id`, `username`, `login_session`, `login_token` |
| `$_SESSION['list_quyen']` | Admin permission strings for the current request |
| `$_SESSION['admin_csrf']` | Admin CSRF token ([admin_csrf.php](../../libraries/admin_csrf.php)) |
| `$_SESSION['lang']` | Current front-end language (forced to `vi`) |
| `$_SESSION['dt_gv']`, `dt_gv_csrf` | Teacher portal login and CSRF ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) |
| `dt_*_csrf`, `xd_*_csrf` | Feature-specific form tokens in training / fuel modules |
| `ik_stage`, `dt_import_notice`, `dt_undo` | Import-kit staging, import result banner, undo buffer |
| `employee_lookup_tokens` | Employee payroll lookup |
| `cart`, `sanphamyeuthich` | Legacy shop features |

Admin sessions are invalidated when the stored password hash changes or after 24 h without
activity, and a fresh `user_token` is rotated on every request to detect concurrent logins
([requick.php](../../libraries/requick.php)).

## 8. File uploads and private files

- Public media: [constant.php](../../libraries/constant.php) ensures `upload/{file,elfinder,sync,excel,seopage,photo,temp,user,product,color,news,tags}`
  exist and writes `upload/.htaccess` denying script/text extensions.
- `Functions::uploadImage()` checks `post_max_size` and an extension whitelist, avoids name
  collisions and copies/moves the file ([class.Functions.php](../../libraries/class/class.Functions.php)).
- Admin gallery/file uploads go through [admin/ajax/ajax_upload.php](../../admin/ajax/ajax_upload.php)
  and [ajax_filer.php](../../admin/ajax/ajax_filer.php) (jQuery.filer).
- elFinder root is `upload/elfinder/` with an explicit MIME allow-list
  ([connector.minimal.php](../../admin/elfinder/php/connector.minimal.php)).
- Import staging, history and backups are written to `backups/<sub>` via `ik_private_dir()`
  ([import_kit.php](../../libraries/import_kit.php)); vehicle-repair images go to
  `private_upload/daotao/xe-sua-chua/` ([xe_suachua_lib.php](../../libraries/xe_suachua_lib.php)).
  Both folders are blocked by `.htaccess` and served through admin actions.
- Upload limits in Docker: `upload_max_filesize`/`post_max_size` 64M, `memory_limit` 256M,
  `max_execution_time` 300 ([Dockerfile](../../Dockerfile)); import code raises `memory_limit` to
  512M/1024M for large workbooks.

## 9. Excel, Word and PDF generation

| Need | Implementation |
|---|---|
| Read/write `.xls`/`.xlsx` | Bundled PHPExcel ([libraries/PHPExcel.php](../../libraries/PHPExcel.php), [libraries/PHPExcel/](../../libraries/PHPExcel/)); writers `Excel2007` and `Excel5`, usually streamed to `php://output` |
| Large `.xlsx` reads | Streaming `ZipArchive` + `XMLReader` reader in [excel_stream.php](../../admin/sources/xangdau/excel_stream.php) |
| `.xlsb` / unsupported formats | Converted to `.xlsx` with LibreOffice headless (fallback Gnumeric `ssconvert`) in [excel_convert.php](../../admin/sources/xangdau/excel_convert.php) |
| Legacy order Word export | PHPWord beta 0.6.3 ([PHPWord.php](../../libraries/PHPWord.php)) with template [libraries/sample/order.docx](../../libraries/sample/order.docx) in [admin/sources/word.php](../../admin/sources/word.php) |
| HTKH certificates (`.docx`) | Hand-built OOXML zipped with `ZipArchive` in [htkh_documents.php](../../admin/sources/daotao/htkh_documents.php) |
| Exam "Mẫu 03" PDF | `.docx` built with `ZipArchive`, converted via `soffice --headless --convert-to pdf` with a per-call profile and `timeout 240` in [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) |
| QR codes | [phpqrcode.php](../../libraries/phpqrcode.php), [qr_helper.php](../../libraries/qr_helper.php), [ajax/qr_image.php](../../ajax/qr_image.php) |

The Docker image installs `libreoffice-calc`, `libreoffice-writer`, `libreoffice-core`,
`fonts-dejavu`, `fonts-liberation` for these conversions.

## 10. Front vs admin separation

```mermaid
flowchart LR
    subgraph Public
        IDX[index.php] --> RT[libraries/router.php]
        RT --> SRC[sources/*.php]
        SRC --> TPL[templates/**/_tpl.php]
        PAJ[ajax/*.php] --> PAC[ajax/ajax_config.php]
    end
    subgraph Admin
        AIDX[admin/index.php] --> RQ[libraries/requick.php]
        RQ --> ASRC[admin/sources/*.php + daotao/ + xangdau/]
        ASRC --> ATPL[admin/templates/**/_tpl.php]
        AAJ[admin/ajax/*.php] --> AAC[admin/ajax/ajax_config.php]
        AIDX --> ELF[admin/elfinder connector]
    end
    subgraph Shared[libraries/]
        CFG[config.php + constant.php]
        CLS[class/*: PDODb, Functions, FileCache, ...]
        LIB[daotao_lib, import_kit, payroll_*, lichon_lib, qr_helper, rate_limit, ...]
        TYP[config-type.php + type/*]
        XL[PHPExcel / PHPWord / PHPMailer]
    end
    RT --> CFG
    RQ --> CFG
    RT --> CLS
    RQ --> CLS
    SRC --> LIB
    ASRC --> LIB
    ASRC --> XL
    RQ -.-> TYP
    DB[(MariaDB table_*)]
    CLS --> DB
```

- The public site never includes `admin/sources`. The teacher portal
  ([sources/cong_giaovien.php](../../sources/cong_giaovien.php)) reuses shared libraries
  (`daotao_lib.php`, `daotao_gv_auth.php`, `payroll_monthly.php`, `lichon_lib.php`) with its own
  session key and CSRF token.
- Content-type configuration ([config-type.php](../../libraries/config-type.php)) is loaded only by the
  admin; the public router hard-codes its `$requick` and `switch($com)` instead.
- Same database for both sides.

## 11. Directory map

| Path | Contents |
|---|---|
| [index.php](../../index.php), [404.php](../../404.php) | Public front controller and 404 page |
| [sources/](../../sources/) | Public page controllers (`news`, `static`, `contact`, `tracuu*`, `dangky_cabin`, `cong_giaovien`, `lythuyet_online`, …) |
| [templates/](../../templates/) | Public templates (`layout/`, `index/`, `news/`, `tracuu/`, `daotao/`, `xangdau/`, `cabin/`, …) |
| [ajax/](../../ajax/) | Public AJAX endpoints |
| [paging_ajax/](../../paging_ajax/) | Legacy AJAX paging |
| [admin/index.php](../../admin/index.php) | Admin front controller and HTML shell (CKEditor config inline) |
| [admin/sources/](../../admin/sources/) | Admin controllers; [daotao/](../../admin/sources/daotao/) (training) and [xangdau/](../../admin/sources/xangdau/) (fuel) sub-modules |
| [admin/templates/](../../admin/templates/) | Admin templates (`<com>/man/items_tpl.php`, `layout/`, `daotao/`, `xangdau/`, `import/`, `user/`) |
| [admin/ajax/](../../admin/ajax/) | Admin AJAX endpoints |
| [admin/assets/](../../admin/assets/) | AdminLTE, jQuery 3.4.1, plugins, `admin-csrf.js`, `daotao.js`, `import-kit.js`, … |
| [admin/ckeditor/](../../admin/ckeditor/), [admin/elfinder/](../../admin/elfinder/) | Rich-text editor and file manager |
| [libraries/](../../libraries/) | Config, router/requick, feature libraries, vendored PHPExcel/PHPWord/PHPMailer/phpqrcode |
| [libraries/class/](../../libraries/class/) | Autoloaded classes |
| [libraries/type/](../../libraries/type/) | Content-type declarations (`news`, `product`, `photo`, `static`, `newsletter`, `tags`) |
| [libraries/lang/](../../libraries/lang/) | Language constant files |
| [assets/](../../assets/) | Public CSS/JS/fonts/plugins, seasonal theme assets |
| `upload/`, `thumbs/`, `watermark/`, `caches/` | Runtime media, generated thumbnails, file cache |
| `backups/`, `private_upload/` | Private runtime data (web-blocked) |
| [scripts/](../../scripts/) | Regression tests and maintenance scripts (web-blocked) |
| [openspec/](../../openspec/) | Change proposals/specs (OpenSpec) |
| `migration_*.sql`, `daotaola6686_db.sql` | Schema migrations and DB dump |
| [Dockerfile](../../Dockerfile), [docker-compose.yml](../../docker-compose.yml), [start.sh](../../start.sh), [fly.toml](../../fly.toml), [render.yaml](../../render.yaml) | Container and hosting (see [INFRASTRUCTURE.md](INFRASTRUCTURE.md)) |
| `verification-fixtures/`, `mau_import_daotao/` | Sample spreadsheets for imports/tests (web-blocked) |

## 12. Known architectural characteristics

- Global state: services and request data are globals (`$d`, `$func`, `$config`, `$com`, `$act`,
  `$type`, `$template`, `$items`…) shared between sources and templates via `global`.
- No central exception handling; errors are suppressed when `website.error-reporting` is false
  (`error_reporting(0)`).
- `Functions::transfer()` includes `./templates/layout/transfer.php` relative to the entry point
  ([public](../../templates/layout/transfer.php), [admin](../../admin/templates/layout/transfer.php)) to show a message + redirect, then exits;
  it is the standard way to end an admin action.
- Schema changes are applied lazily by feature code at request time rather than through a migration
  runner.
