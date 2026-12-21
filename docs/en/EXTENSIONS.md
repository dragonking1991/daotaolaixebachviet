# Extension Guide

Step-by-step recipes for adding features in the style the code base already uses. Read
[ARCHITECTURE.md](ARCHITECTURE.md) (request flow) and [CONVENTIONS.md](CONVENTIONS.md) (naming,
CSRF, permissions, CRLF) first. All paths are relative to the repository root.

> General rules
> - Keep each file's existing line endings (many PHP files are CRLF) and indentation.
> - Use `#_` table names and `?` placeholders with `$d->rawQuery*()`; whitelist any identifier.
> - Escape output with `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`.
> - Add a `scripts/regression_<feature>.php` for non-trivial logic.

## 1. Add an admin module (`com`)

Admin requests are dispatched by [libraries/requick.php](../../libraries/requick.php) to
`admin/sources/<com>.php`, which sets `$template`; [admin/index.php](../../admin/index.php) then
includes `admin/templates/<template>_tpl.php`. A compact reference implementation is
[admin/sources/kysathach.php](../../admin/sources/kysathach.php) with templates in
[admin/templates/kysathach/](../../admin/templates/kysathach/).

### 1.1 Controller

Create `admin/sources/<com>.php` (name must match `^[a-zA-Z_]*$`):

```php
<?php
if(!defined('SOURCES')) die("Error");

switch($act)
{
	case "man":
		if(mymod_permission_denied(array('mymod_man'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		mymod_list();
		$template = "mymod/man/items";
		break;
	case "save":
		if(mymod_permission_denied(array('mymod_man'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		mymod_save();
		break;
	default:
		$template = "404";
}
```

- The permission helper in `kysathach.php` (`kysathach_permission_denied()`) returns `false` when
  `$func->check_permission()` is false (user `admin` / developer mode) and otherwise checks
  `$_SESSION['list_quyen']`.
- [requick.php](../../libraries/requick.php) already rejects users lacking `<com>_<act>[_<type>]`
  when `$config['permission']` is true ([config-type.php](../../libraries/config-type.php)). If your
  module uses a single permission for several acts (like `kysathach_man`), add an alias block in
  `requick.php` next to the existing `cabin`/`hoadon`/`xangdau`/`daotao` ones; otherwise users need
  one permission per act. Note that requick.php skips its own check for the acts `saveImages` and
  `uploadExcel`, so those acts must be guarded inside the controller (kysathach does this).
- Finish write actions with `$func->transfer(<message>, "index.php?com=mymod&act=man", true)`.
- Name write acts `save…`, `delete…`, `capnhat`: these clear the file cache automatically
  (`$cacheAction` list in requick.php) and the `save*` acts inherit add/edit permissions.

### 1.2 Templates

Create `admin/templates/<com>/man/items_tpl.php` (list) and `item_add_tpl.php` (form). Copy the
markup of an existing module (AdminLTE cards, `.card-footer` buttons). Forms POST to
`index.php?com=<com>&act=save`; the CSRF token is injected by
[admin-csrf.js](../../admin/assets/js/admin-csrf.js), but adding
`<input type="hidden" name="_csrf" value="<?=admin_csrf_token()?>">` explicitly is harmless.

### 1.3 CSRF

- Legacy modules are covered by the `admin_csrf_guard()` call in requick.php: all POSTs and GET acts
  starting with `save|delete|create|sync|upload[A-Z]` need the token. Avoid state-changing GET acts
  with other names.
- If the module should use the stricter daotao/xangdau model (every act needs a token unless it is
  listed as read-only), add it to `admin_csrf_modules()` in
  [libraries/admin_csrf.php](../../libraries/admin_csrf.php). requick.php then skips its generic
  guard for that `com` automatically (`if(!isset($csrfModules[$com])) admin_csrf_guard(...)`), so you
  must call `admin_csrf_guard('<com>', $act)` at the top of the controller as
  [daotao.php](../../admin/sources/daotao.php) does. Add a case to
  [regression_security_hardening.php](../../scripts/regression_security_hardening.php).

### 1.4 Menu

Add an entry to [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php), following
the `kysathach` block. `$func->check_access($com, $act, $type, null, 'phrase-1')` returns **true when
the user lacks** `<com>_<act>[_<type>]`; the menu uses it to add `d-none` when `$kiemtra` is true
(set by requick.php for restricted users).

### 1.5 Permission checkbox

Add `<input type="checkbox" name="dataQuyen[]" value="mymod_man">` cards to
[admin/templates/user/admin/permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php)
(see the `kysathach` and `xangdau` cards). Values are stored in `#_permission` per permission group
and reloaded into `$_SESSION['list_quyen']` by requick.php on every admin request. Document new keys
in [ROLES.md](ROLES.md).

### 1.6 Database tables

- Legacy modules ship a root SQL file (e.g. [migration_daotao.sql](../../migration_daotao.sql)).
- Newer modules create/upgrade tables at runtime with `CREATE TABLE IF NOT EXISTS` +
  column checks: `dt_ensure_tables()` in
  [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) (called by `dt_guard()`)
  and [admin/sources/xangdau/schema.php](../../admin/sources/xangdau/schema.php). Use
  `utf8mb4` for new tables as these do. See [DATABASE.md](DATABASE.md).

### 1.7 Adding a section inside `daotao`

1. Implement `admin/sources/daotao/<section>.php` with `dt_<section>_*()` functions and
   `require_once` it at the top of [daotao.php](../../admin/sources/daotao.php).
2. Add `case` lines using `dt_guard(dt_p('<section>', 'view|edit|delete|import|export'))` and set
   `$template = 'daotao/<section>/items'`.
3. Add read-only GET acts to the `daotao` list in `admin_csrf_modules()`; every other act will then
   require the token.
4. Add the section to `$dt_perm_sections` in
   [permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php) so
   `daotao_<section>_<action>` checkboxes are generated.
5. Add a menu link; the training menu is covered by
   [regression_training_menu.php](../../scripts/regression_training_menu.php).
6. For Excel imports, add a spec to `ik_specs()` in
   [libraries/import_kit.php](../../libraries/import_kit.php) (title, section, upload/list URLs,
   required/optional columns, sample row, notes); this gives the template download, preview, history
   and error file features of the import kit.

## 2. Add a content type

Generic modules (`product`, `news`, `static`, `photo`, `newsletter`) are driven by
`$config[<module>][<type>]` arrays loaded by [libraries/config-type.php](../../libraries/config-type.php)
from:

| File | Module | Existing types |
|---|---|---|
| [config-type-product.php](../../libraries/type/config-type-product.php) | `product` | `gplx`, `nhan-vien`, `gxn`, `qr`, `cabin` |
| [config-type-news.php](../../libraries/type/config-type-news.php) | `news` | `chieu-sinh-dao-tao`, `tin-tuc`, `dao-tao`, `tai-lieu`, `cam-nhan`, … |
| [config-type-static.php](../../libraries/type/config-type-static.php) | `static` | `gioi-thieu`, `lien-he`, `tra-cuu`, `tra-cuu-nhan-vien`, `footer` |
| [config-type-photo.php](../../libraries/type/config-type-photo.php) | `photo` (`photo_static`, `man_photo`) | `logo`, `favicon`, `slide`, `doitac`, … |
| [config-type-newsletter.php](../../libraries/type/config-type-newsletter.php) | `newsletter` | see file |

Steps:

1. Copy an existing block and change `$nametype`:

   ```php
   $nametype = "my-type";
   $config['news'][$nametype]['title_main'] = "Tiêu đề quản trị";
   $config['news'][$nametype]['dropdown'] = false;  // group under a dropdown in the menu
   $config['news'][$nametype]['list'] = false;      // level-1 categories (news_list)
   $config['news'][$nametype]['slug'] = true;       // tenkhongdau<lang> field
   $config['news'][$nametype]['images'] = true;
   $config['news'][$nametype]['mota'] = true;
   $config['news'][$nametype]['noidung'] = true;
   $config['news'][$nametype]['noidung_cke'] = true; // CKEditor
   $config['news'][$nametype]['seo'] = true;
   $config['news'][$nametype]['width'] = 400; $config['news'][$nametype]['height'] = 300;
   $config['news'][$nametype]['thumb'] = '100x70x1';
   $config['news'][$nametype]['img_type'] = '.jpg|.gif|.png|.jpeg';
   ```

2. The admin menu iterates `$config['news']` (and the other module arrays) automatically
   ([menu.php](../../admin/templates/layout/menu.php)); types present in its `$disabled` array are
   skipped. Admin sources reject types not present in `$config` (e.g. the check at the top of
   [news.php](../../admin/sources/news.php)).
3. Permissions are `news_man_my-type`, `news_add_my-type`, … (generated from the type).
4. For SEO landing pages add the type to `$config['seopage']['page']` in
   [config-type.php](../../libraries/config-type.php).
5. To expose it publicly, follow section 3 (add a `case` and, for slug URLs, a `$requick` row).

## 3. Add a public page / route

Public URLs are resolved by [libraries/router.php](../../libraries/router.php): AltoRouter maps
`/<com>` to `$com`, `$requick` resolves slugs of records, then `switch($com)` sets `$source`,
`$template`, `$type`. [index.php](../../index.php) includes `sources/<source>.php`, and
[templates/index.php](../../templates/index.php) renders `templates/<template>_tpl.php` in the layout.

1. Add a case (existing example: `tra-cuu-xang-dau`):

   ```php
   case 'my-page':
       $source = "my_page";
       $template = "mypage/mypage";
       $type = 'my-page';
       $seo->setSeo('type','article');
       $title_crumb = 'Tiêu đề trang';
       break;
   ```

2. Create `sources/my_page.php` (guard with `if(!defined('SOURCES')) die("Error");`), set SEO
   (`$seo->setSeo('h1'|'title'|'url', …)`) and breadcrumbs as in
   [sources/tracuu_xangdau.php](../../sources/tracuu_xangdau.php), and load data.
3. Create `templates/mypage/mypage_tpl.php`.
4. If records of a table should be reachable by their slug (`/<tenkhongdauvi>`), add a row to
   `$requick` (`tbl`, `field`, `source`, `com`, `type`, `menu`).
5. If the page contains a form, add reCAPTCHA v3 like the contact/newsletter forms
   (`$func->checkRecaptcha()` in [sources/allpage.php](../../sources/allpage.php), script in
   [templates/layout/js.php](../../templates/layout/js.php)).
6. Add the menu link in `templates/layout/` and, if needed, `.htaccess` rules (see
   [INFRASTRUCTURE.md](INFRASTRUCTURE.md)).

## 4. Add an AJAX endpoint

### 4.1 Public (`ajax/`)

```php
<?php
	include "ajax_config.php";             // session, $d, $func, $cache, $lang, $setting
	require_once __DIR__.'/../libraries/rate_limit.php';

	if(rate_limit_exceeded('my_lookup', 10, 900)) { http_response_code(429); exit; }
	$keyword = trim((string)($_POST['keyword'] ?? ''));
	$row = $d->rawQueryOne("select id, ten$lang as ten from #_product where type = ? and ma_tra_cuu = ? and hienthi = 1 limit 0,1", array('nhan-vien', $keyword));
	if(!$row) rate_limit_hit('my_lookup', 900);
	echo htmlspecialchars($row['ten'] ?? '', ENT_QUOTES, 'UTF-8');
```

- [ajax/ajax_config.php](../../ajax/ajax_config.php) has **no CSRF and no authentication**: only
  expose public, read-only data. Lookups returning personal data must throttle with
  [libraries/rate_limit.php](../../libraries/rate_limit.php) (`rate_limit_exceeded($bucket, $max, $window)`
  / `rate_limit_hit($bucket, $window)`), as in [ajax/tracuu.php](../../ajax/tracuu.php) and
  [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php).
- Require an exact identifier (CCCD, lookup code) instead of fuzzy search when returning personal data.
- The `ajax/` folder is a public URL; it is not blocked by `.htaccess`.

### 4.2 Admin (`admin/ajax/`)

```php
<?php
	include "ajax_config.php";   // login check + admin_csrf_ajax_guard() + table whitelist helpers

	$table = (string)($_POST['table'] ?? '');
	admin_ajax_table_allowed($table, admin_ajax_list_tables());
	$d->where('id', (int)($_POST['id'] ?? 0));
	$d->update($table, array('stt' => (int)($_POST['value'] ?? 0)));
	$cache->DeleteCache();
```

- [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) dies when not logged in and
  validates the CSRF token (POST field `_csrf` or `X-CSRF-Token` header — the jQuery prefilter in
  [admin-csrf.js](../../admin/assets/js/admin-csrf.js) adds it automatically).
- It does **not** check module permissions; do so yourself (`$_SESSION['list_quyen']`) for
  anything beyond the generic list helpers.
- Never take table/column names from the request without a whitelist; extend
  `admin_ajax_list_tables()` only for tables that are safe to toggle/sort/copy.
- Call `$cache->DeleteCache()` after writes that affect cached queries.
- daotao/xangdau-specific AJAX acts are usually implemented as acts of the module itself
  (e.g. `ajaxData` in kysathach, JSON acts in daotao) so they reuse its permission and CSRF logic.

## 5. Add a regression script

Create `scripts/regression_<feature>.php` following
[regression_lichon.php](../../scripts/regression_lichon.php) (pure logic) or
[regression_xd_roster.php](../../scripts/regression_xd_roster.php) (DB):

```php
<?php
if(PHP_SAPI !== 'cli') exit('CLI only');
require dirname(__DIR__).'/libraries/my_feature_lib.php';
function mf_check($ok, $msg) { if(!$ok) throw new RuntimeException($msg); }

mf_check(mf_parse('1,2') === array(1, 2), 'Parse list');
echo "PASS regression_my_feature\n";
```

- For DB tests: define `LIBRARIES`/`SOURCES`, set `$_SERVER['SERVER_NAME']`, require
  `libraries/config.php` and `autoload.php`, create `new PDODb($config['database'])`, gate on a
  `--local-db` argument, and work on `CREATE TEMPORARY TABLE … LIKE …` copies.
- Run in the container: `docker compose exec -T web php scripts/regression_my_feature.php`.
- The `scripts/` directory is denied over HTTP by [.htaccess](../../.htaccess) and the scripts also
  refuse non-CLI SAPIs.

## 6. Add a class or library

- Classes: `libraries/class/class.<Name>.php`, class `<Name>`; [autoload.php](../../libraries/autoload.php)
  resolves `new <Name>` to that file. No namespaces or Composer are used.
- Function libraries: `libraries/<feature>_lib.php`, required explicitly where needed.
- Vendored code is committed as-is; record local patches in an ADR (e.g.
  [0006 keep PHPExcel](adr/)).

## 7. Third-party libraries

| Library | Version | Path | Used for |
|---|---|---|---|
| PHPExcel | not determined (version placeholder `##VERSION##`); patched for PHP 8 | [libraries/PHPExcel/](../../libraries/PHPExcel/), [PHPExcel.php](../../libraries/PHPExcel.php) | Excel import/export (admin `excel*`, daotao, xangdau) |
| PHPWord | Beta 0.6.3 | [libraries/PHPWord.php](../../libraries/PHPWord.php), [PHPWord/](../../libraries/PHPWord/), samples in [libraries/sample/](../../libraries/sample/) | Word export (`word`, `wordAll`) |
| PHPMailer | 6.1.6 | [libraries/PHPMailer/](../../libraries/PHPMailer/) | Mail via `class.Email.php` |
| phpqrcode | merged single file | [libraries/phpqrcode.php](../../libraries/phpqrcode.php), [qr_helper.php](../../libraries/qr_helper.php) | QR images |
| AltoRouter | bundled | [class.AltoRouter.php](../../libraries/class/class.AltoRouter.php) | Front routing |
| MobileDetect | bundled | [class.MobileDetect.php](../../libraries/class/class.MobileDetect.php) | Device detection |
| elFinder | 2.1.57 | [admin/elfinder/](../../admin/elfinder/) | File manager for CKEditor (`?elfinder` in admin/index.php) |
| CKEditor | 4.13.1 | [admin/ckeditor/](../../admin/ckeditor/) | Rich-text fields (`noidung_cke`) |
| jQuery (admin) | 3.4.1 | [admin/assets/js/jquery.min.js](../../admin/assets/js/jquery.min.js) | Admin UI |
| jQuery (front) | 1.11.1 (version string found in file) | [assets/js/jquery.min.js](../../assets/js/jquery.min.js) | Public UI |
| AdminLTE, Bootstrap bundle, moment | not determined | [admin/assets/js/](../../admin/assets/js/) | Admin layout |
| sweetalert2, select2, sumoselect, datetimepicker, daterangepicker, ionRangeSlider, jquery.filer, HoldOn, Sortable, jscolor, apexcharts, lucide | not determined | [admin/assets/](../../admin/assets/) | Admin widgets |
| owlcarousel2, slick, fancybox3, fotorama, magiczoomplus, mmenu, photobox, wow.js, Font Awesome 5, simplyscroll, sliderengine, toc | not determined | [assets/](../../assets/) | Public widgets |
| Google reCAPTCHA v3 | API | [templates/layout/js.php](../../templates/layout/js.php), `googleAPI.recaptcha` in [config.php](../../libraries/config.php) | Public forms (score ≥ 0.5) |
| OneSignal | REST API (disabled: `oneSignal.active=false`, `$config['onesignal']=false`) | [admin/sources/pushOnesignal.php](../../admin/sources/pushOnesignal.php) | Push notifications |
| LibreOffice (Gnumeric `ssconvert` as fallback) | LibreOffice calc/writer/core installed by the [Dockerfile](../../Dockerfile); Gnumeric is not installed there | [excel_convert.php](../../admin/sources/xangdau/excel_convert.php), [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) | `.xlsb` → `.xlsx`, PDF output |

Upgrading any of these must be checked against PHP 8.3 (see [adr/](adr/) and
[INFRASTRUCTURE.md](INFRASTRUCTURE.md)).
