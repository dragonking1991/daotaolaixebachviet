# Coding Conventions

Conventions actually observed in the code base (not aspirational rules). When editing, match the
style of the surrounding file. See [ARCHITECTURE.md](ARCHITECTURE.md) for the request flow and
[EXTENSIONS.md](EXTENSIONS.md) for step-by-step recipes.

## 1. Files and directories

| Kind | Convention | Example |
|---|---|---|
| Admin controller | `admin/sources/<com>.php`; big modules split into `admin/sources/<com>/<topic>.php` and `require_once`d by the dispatcher | [admin/sources/daotao.php](../../admin/sources/daotao.php) → [admin/sources/daotao/khoa.php](../../admin/sources/daotao/khoa.php) |
| Admin template | `admin/templates/<com>/<kind>/<name>_tpl.php`; `$template` is set **without** the `_tpl.php` suffix | `$template = "news/man/items"` → [items_tpl.php](../../admin/templates/news/man/items_tpl.php) |
| Public controller | `sources/<source>.php` | [sources/tracuu_daotao.php](../../sources/tracuu_daotao.php) |
| Public template | `templates/<area>/<name>_tpl.php`; shared parts in `templates/layout/*.php` (no suffix) | [templates/daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) |
| Class | `libraries/class/class.<ClassName>.php` (required by the autoloader) | [class.FileCache.php](../../libraries/class/class.FileCache.php) |
| Feature library | `libraries/<feature>_lib.php`, `<feature>_config.php` | [lichon_lib.php](../../libraries/lichon_lib.php), [xangdau_config.php](../../libraries/xangdau_config.php) |
| Content-type config | `libraries/type/config-type-<table>.php` | [config-type-news.php](../../libraries/type/config-type-news.php) |
| AJAX | `ajax/<name>.php` / `admin/ajax/ajax_<name>.php` | [admin/ajax/ajax_status.php](../../admin/ajax/ajax_status.php) |
| Migration | Root `migration_<feature>.sql` | [migration_daotao.sql](../../migration_daotao.sql) |
| Regression test | `scripts/regression_<feature>.php` (or `.sh`) | [regression_lichon.php](../../scripts/regression_lichon.php) |
| Spec / change proposal | `openspec/changes/<kebab-case-change>/` | [add-vehicle-repair-log](../../openspec/changes/add-vehicle-repair-log/) |

Source and library files start with a direct-access guard, e.g.
`if(!defined('SOURCES')) die("Error");` ([static.php](../../admin/sources/static.php)) or
`if(!defined('LIBRARIES')) die("Error");` ([config.php](../../libraries/config.php)).

## 2. Code style

- Indentation is mostly **tabs**; some files (e.g. [index.php](../../index.php),
  [autoload.php](../../libraries/autoload.php)) use 4 spaces. Keep the file's existing style.
- Braces: Allman style for `if`/`function` blocks in legacy files; one-line `if(...) statement;` is
  common in newer daotao/xangdau code.
- Procedural functions with a **module prefix** rather than classes or namespaces:

| Prefix | Area | Example location |
|---|---|---|
| `dt_` | Training management (`daotao`) | [admin/sources/daotao/](../../admin/sources/daotao/), [daotao_lib.php](../../libraries/daotao_lib.php) |
| `xd_` | Fuel-cost management (`xangdau`) | [admin/sources/xangdau/](../../admin/sources/xangdau/) |
| `ik_` | Shared import kit | [import_kit.php](../../libraries/import_kit.php) |
| `lo_` | Revision schedule (`lịch ôn`) | [lichon_lib.php](../../libraries/lichon_lib.php) |
| `cabin_` | Cabin schedule | [cabin_config.php](../../libraries/cabin_config.php) |
| `season_theme_` | Seasonal theme | [season_theme.php](../../libraries/season_theme.php) |
| `admin_csrf_` | Admin CSRF | [admin_csrf.php](../../libraries/admin_csrf.php) |
| `rate_limit_` | Public lookup throttling | [rate_limit.php](../../libraries/rate_limit.php) |
| `payrollMonthly*` (camelCase) | Monthly payroll | [payroll_monthly.php](../../libraries/payroll_monthly.php) |

- Globals are the dependency mechanism: functions start with `global $d, $func, $config, ...;`.
- Actions end with `$func->transfer($message, $url, $success)` (renders a message page and exits) or
  `$func->redirect($url)`.
- Comments and user-facing strings are Vietnamese. Some comments in
  [class.PDODb.php](../../libraries/class/class.PDODb.php) are mojibake (double-encoded UTF-8); do not
  "fix" them as part of unrelated changes.
- Feature libraries guard redeclaration with `if(!function_exists('...'))` where they may be included
  twice ([xangdau_config.php](../../libraries/xangdau_config.php)).

### 2.1 Line endings (must preserve)

243 of the 748 tracked `*.php` files use **CRLF** line endings (measured with `file` on
`git ls-files '*.php'`), including [admin/index.php](../../admin/index.php),
[admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php), most legacy `admin/sources/*.php`
(`news`, `product`, `static`, `excel`, `word`, …) and many legacy templates. There is no
`.gitattributes` or `.editorconfig` in the repository, so nothing normalises them. When editing a
file, keep its existing line endings; a mixed or converted file produces a whole-file diff.

## 3. Request parameters: `com`, `act`, `type`

Admin URLs have the form `admin/index.php?com=<module>&act=<action>&type=<content-type>&id=<id>&p=<page>`.

- `com` selects `admin/sources/<com>.php`; it must match `^[a-zA-Z_]*$`, otherwise it becomes
  `index` ([requick.php](../../libraries/requick.php)).
- `act` is the `switch` key inside the source. Legacy CRUD modules use `man` (list), `add`, `edit`,
  `save`, `delete`, `capnhat` (update single/static record), with suffixes for levels: `man_list`,
  `man_cat`, `man_item`, `man_sub`, `save_list`, `delete_cat`, … The daotao/xangdau modules use
  camelCase acts (`khoaAdd`, `uploadHocvienExcel`, `exportTaichinh`, `crudDeleteSelected`).
- `type` selects a configured content type (e.g. `tin-tuc`, `gplx`, `logo`) declared in
  `$config[<com>][<type>]` (see [EXTENSIONS.md](EXTENSIONS.md#2-add-a-content-type)).
- Other request vars read centrally: `kind`, `val`, `idc`, `id`, `p` (`$curPage`).
- On the public site `$com` is a slug (`tin-tuc`, `tra-cuu-qua-trinh-hoc`, …) resolved by
  [router.php](../../libraries/router.php).

## 4. Database access

- Always write table names with the `#_` placeholder: `select * from #_setting`.
  `PDODb::rawQuery()` replaces it with the configured prefix `table_`
  ([class.PDODb.php](../../libraries/class/class.PDODb.php), [config.php](../../libraries/config.php)).
  Exception: `CREATE TABLE IF NOT EXISTS table_dt_…` DDL in
  [daotao/schema.php](../../admin/sources/daotao/schema.php) uses the literal prefix.
- Bind values with `?` placeholders:
  `$d->rawQueryOne("select id from #_user where id = ? limit 0,1", array($id))`.
- For `IN (...)` lists, build placeholders: `implode(',', array_fill(0, count($v), '?'))`
  ([ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php)).
- Identifiers (table/column names) cannot be bound; they are validated against whitelists instead,
  e.g. `admin_ajax_table_allowed()` and `in_array($loai, array('hienthi','noibat'), true)` in
  [ajax_status.php](../../admin/ajax/ajax_status.php).
- Integer ids are cast with `(int)` before use.
- Inserts/updates frequently use the builder: `$d->where('id', $id); $d->update($table, $data);`,
  `$d->insert('table', $data)` (prefix added automatically).
- Legacy limit syntax `limit 0,1` is ubiquitous.
- Common column names: `id`, `type`, `stt` (sort order), `hienthi` (visible flag), `noibat`
  (featured), `ngaytao`/`ngaysua` (created/updated, Unix time ints in legacy tables),
  `ten<lang>`, `tenkhongdau<lang>`, `mota<lang>`, `noidung<lang>`, `photo`, `options` (JSON).

## 5. Escaping and input handling

- Central request vars are passed through `htmlspecialchars()` on input in
  [requick.php](../../libraries/requick.php) and [router.php](../../libraries/router.php). This is
  input sanitising, not a substitute for output escaping.
- Newer code escapes on output with explicit flags:
  `htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8')` — e.g. `ik_esc()` in
  [import_kit.php](../../libraries/import_kit.php) and the `$e` closure in
  [ajax/tracuu.php](../../ajax/tracuu.php). Templates under `admin/templates/daotao/` call
  `htmlspecialchars()` inline (over 400 occurrences).
- JSON embedded in HTML uses `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`
  ([admin/index.php](../../admin/index.php)).
- Shell commands quote every argument with `escapeshellarg()`
  ([excel_convert.php](../../admin/sources/xangdau/excel_convert.php),
  [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php)).
- Comparisons of secrets use `hash_equals()` ([admin_csrf.php](../../libraries/admin_csrf.php)).

## 6. CSRF protection

Admin: [libraries/admin_csrf.php](../../libraries/admin_csrf.php) + [admin/assets/js/admin-csrf.js](../../admin/assets/js/admin-csrf.js).

- One token per session: `$_SESSION['admin_csrf']` (`admin_csrf_token()`), accepted from
  `$_POST['_csrf']`, `$_GET['_csrf']` or the `X-CSRF-Token` header (`admin_csrf_valid()`).
- `admin_csrf_modules()` lists the **read-only GET acts** of `daotao` and `xangdau`. For these two
  modules every POST and every GET act *not* in the list requires the token — so a new act is
  protected by default. Their dispatchers call `admin_csrf_guard('daotao'|'xangdau', $act)` themselves.
- All other modules: [requick.php](../../libraries/requick.php) calls `admin_csrf_guard()`; every POST
  (except `com=user&act=login`) needs the token, and a GET needs it when the act matches
  `^(save|delete|create|sync|upload[A-Z])`.
- `admin/ajax/*` endpoints require the token via `admin_csrf_ajax_guard()` in
  [ajax_config.php](../../admin/ajax/ajax_config.php).
- The JS injects the token automatically into same-origin forms, links, `data-url` attributes,
  dynamically added nodes (MutationObserver), `formaction` submits, and jQuery AJAX (`X-CSRF-Token`
  header). The read-only list is passed to JS as `window.ADMIN_CSRF.readOnly`, so PHP and JS agree.
- Some daotao/xangdau screens and the teacher portal also keep feature-specific tokens
  (`dt_gv_csrf`, `dt_finance_csrf`, `xd_course_csrf`, …) in the session
  ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)).
- elFinder: non-read-only commands require login + a valid token ([admin/index.php](../../admin/index.php)).

## 7. Permissions

- Permission strings follow **`<com>_<act>_<type>`** or `<com>_<act>` when there is no type
  ([requick.php](../../libraries/requick.php)), e.g. `news_man_tin-tuc`, `product_man_gplx`,
  `static_capnhat_gioi-thieu`.
- `save*` acts are accepted with the corresponding `add`/`edit`/`capnhat` permission.
- Module-level aliases exist for `cabin`, `hoadon`, `xangdau`, `daotao` (e.g. `daotao_man`,
  `xangdau_view`, `product_man_cabin`).
- Training uses finer keys `daotao_<section>_<action>` (`view|edit|delete|import|export`, plus
  finance-specific `tamung|thanhtoan|change|cauhinh`; finance `approve` resolves to `daotao_man`
  only), resolved by `dt_p($section, $action)` and checked by `dt_guard()` /
  `dt_can()` in [admin/sources/daotao.php](../../admin/sources/daotao.php).
- The user named `admin` (or `debug-developer` mode) bypasses checks
  (`Functions::check_permission()`). Menu items are hidden with `check_access()`
  ([menu.php](../../admin/templates/layout/menu.php)). Full matrix: [ROLES.md](ROLES.md).

## 8. Vietnamese identifier glossary

| Identifier | Vietnamese | English meaning |
|---|---|---|
| `daotao`, `dt_` | đào tạo | training (driving-course management module) |
| `xangdau`, `xd_` | xăng dầu | fuel; fuel-cost reimbursement module |
| `hocvien`, `hv` | học viên | student / trainee |
| `giaovien`, `gv` | giáo viên | instructor / teacher |
| `khoa` | khóa (học) | course / cohort (`ma_khoa` = course code) |
| `hang` | hạng (GPLX) | licence class (B, C1, CE, …) |
| `xe` | xe | training vehicle |
| `xe_suachua`, `suachua` | sửa chữa | vehicle repair log |
| `thanhly` | thanh lý | vehicle disposal |
| `lythuyet` | lý thuyết | theory lessons/results |
| `mophong` | mô phỏng | simulation (hazard-perception) test |
| `cabin`, `cabinkq` | cabin (kết quả) | cabin simulator sessions (results) |
| `hinh`, `thuchanh_hinh` | thực hành trong hình | yard (closed-course) practice |
| `dat` | DAT | on-road practice tracked by DAT device (hours/km) |
| `tonghop` | tổng hợp | summary / eligibility overview |
| `kythi` | kỳ thi | internal exam session |
| `sathach`, `kysathach` | (kỳ) sát hạch | official licensing test (period) |
| `lichon` | lịch ôn | revision / practice schedule before the test |
| `ketquadaotao`, `ketqua` | kết quả | results |
| `htkh` | hoàn thành khóa học | course-completion certificate |
| `luutru` | lưu trữ | archive (import archive) |
| `thongke` | thống kê | statistics |
| `taichinh` | tài chính | finance |
| `tamung` | tạm ứng | advance payment |
| `thanhtoan`, `thanh_toan` | thanh toán | payment / settlement |
| `duyet` | duyệt | approve |
| `ketoan` | kế toán | accountant (check) |
| `hoadon` | hóa đơn | invoice |
| `bangke` | bảng kê | itemised statement |
| `quyettoan` | quyết toán | final settlement |
| `dinh_muc` | định mức | allowance quota |
| `loc` | lọc | filter (payment filtering screen) |
| `xuat` | xuất | export |
| `tracuu` | tra cứu | public lookup |
| `dangky` | đăng ký | registration |
| `nhanvien` | nhân viên | employee (payroll lookup) |
| `cccd` | căn cước công dân | national citizen ID number |
| `gplx` | giấy phép lái xe | driving licence |
| `gxn` | giấy xác nhận | confirmation certificate |
| `conggv`, `cong-giao-vien` | cổng giáo viên | teacher portal |
| `quyen`, `nhomquyen` | quyền, nhóm quyền | permission, permission group |
| `hienthi` | hiển thị | visible flag |
| `noibat` | nổi bật | featured flag |
| `stt` | số thứ tự | sort order |
| `ten`, `hoten` | tên, họ tên | name, full name |
| `tenkhongdau` | tên không dấu | ASCII slug |
| `mota`, `noidung` | mô tả, nội dung | description, content |
| `ngaytao`, `ngaysua` | ngày tạo/sửa | created / updated time |
| `ngaysinh` | ngày sinh | birth date |
| `capnhat` | cập nhật | update (single-record edit act) |
| `man` | (quản lý) | list/manage act |
| `chieu-sinh` | chiêu sinh | enrolment / admissions |
| `so_thanh_chu` | số thành chữ | number to Vietnamese words |

Abbreviation `CE` is a licence class (truck with trailer), not an acronym in code; it appears in
`xd_ce_*` tables and `ce` acts ([README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md)).

## 9. Regression tests

There is no PHPUnit. Each `scripts/regression_*.php` is a standalone CLI script that:

- refuses non-CLI execution (`PHP_SAPI !== 'cli'`) and the folder is web-blocked by
  [.htaccess](../../.htaccess);
- defines `LIBRARIES`/`SOURCES`, requires the real libraries/sources it tests, and stubs what it
  does not need (e.g. a fake `$func` whose `transfer()` throws);
- asserts with a local helper that throws `RuntimeException`, prints `PASS …`/`OK …` and exits
  non-zero on failure ([regression_xd_roster.php](../../scripts/regression_xd_roster.php),
  [regression_security_hardening.php](../../scripts/regression_security_hardening.php));
- when touching the DB, clones tables into `CREATE TEMPORARY TABLE` copies so live data is not
  changed ([regression_xd_roster.php](../../scripts/regression_xd_roster.php)).

PHP is not required on the host; run inside the web container (service `web`, container
`bachviet_web` in [docker-compose.yml](../../docker-compose.yml)):

```bash
docker compose exec -T web php scripts/regression_lichon.php
docker compose exec -T web php scripts/regression_xd_roster.php --local-db
```

| Group | Scripts |
|---|---|
| Require `--local-db` (connect to the configured DB) | `regression_dat_eligibility`, `regression_finance_payment_common`, `regression_finance_source`, `regression_import_kit`, `regression_security_audit`, `regression_tonghop_quahan`, `regression_xd_ce_settlement`, `regression_xd_courses`, `regression_xd_roster` |
| `--local-db` plus a fixture file | `regression_kythi_outcomes --local-db <result.xls>`, `regression_kythi_ttsh --local-db <Mau_TTSH.xls>`, `regression_sathach_summary --local-db <summary.xlsx> [oto.xlsm moto.xlsm]` (or `--selected-period-only`), `regression_update8 --local-db [samples-dir] [--payments-only]` |
| Connect to the DB without a flag | `regression_gv_sathach`, `regression_gv_xd_payment` |
| Other arguments | `regression_hinh admin\|portal`, `regression_htkh [output-directory]` |
| No direct DB connection | all others (e.g. `regression_lichon`, `regression_season_theme`, `regression_security_hardening`, `regression_course_options`, `regression_xd_loc_*`) |
| Shell (Docker-driven) | `regression_import_gplx_gxn_qr.sh`, `regression_payroll_employee_v2.sh` (`bash scripts/<name>.sh`) |

## 10. Commits and change management

From `git log` (149 commits on this branch):

- Most common style is Conventional-Commits-like: `feat: …` (40), `feat(<scope>): …` with scopes
  such as `xangdau`, `cabin`, `tracuu`, `kysathach`, `employee`, `finance`, and `fix: …`.
- Many older commits use free text starting with `Add`, `Enhance`, `Refactor`, `Implement`,
  `update`, `Fix:`. No enforcement (no commit hooks for messages found).
- Messages are mostly English; feature docs and comments are Vietnamese.
- Larger features are specified first under [openspec/changes/](../../openspec/changes/)
  (`proposal.md`, `design.md`, `tasks.md`, `specs/`), configured by
  [openspec/config.yaml](../../openspec/config.yaml).
- User-facing behaviour changes are recorded in the Vietnamese READMEs
  ([README-ADMIN.md](../../README-ADMIN.md) "Update N" sections,
  [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md)).
