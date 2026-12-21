# UI / UX structure

This file describes the two user interfaces:
- the **admin panel** (`/admin/`, used by staff);
- the **public website** (students, teachers, employees, visitors).

It covers layouts, asset libraries, recurring patterns, the season theme, accessibility gaps and recommendations. For module behaviour see MODULES.md. For the request pipeline see ARCHITECTURE.md.

---

## 1. Admin panel

### 1.1 Framework and page shell

- **Base**: AdminLTE (Bootstrap 4) styling and behaviour:
  - [admin/assets/css/adminlte.css](../../admin/assets/css/adminlte.css)
  - [adminlte-style.css](../../admin/assets/css/adminlte-style.css)
  - [admin/assets/js/adminlte.js](../../admin/assets/js/adminlte.js)
  - [bootstrap.bundle.js](../../admin/assets/js/bootstrap.bundle.js)
  - The exact AdminLTE version is not determined because the files carry no version banner.
- **Shell**: [admin/index.php](../../admin/index.php).
  - The `<body>` classes are `sidebar-mini hold-transition text-sm com-<com>` plus the season class. `login-page` is added when the user is logged out.
  - The `com-<com>` class lets module stylesheets scope their rules, e.g. `body.com-daotao`, `body.com-hoadon`.
  - When logged in, the page renders:
    1. `.wrapper`
    2. [layout/header.php](../../admin/templates/layout/header.php): top navbar
    3. [layout/menu.php](../../admin/templates/layout/menu.php): left sidebar, which includes [daotao_menu.php](../../admin/templates/layout/daotao_menu.php)
    4. `.content-wrapper` containing:
       - the optional multi-login warning (`alert-warning`);
       - the optional import result banner ([import_result.php](../../admin/templates/layout/import_result.php));
       - the page template `<template>_tpl.php`.
    5. [footer.php](../../admin/templates/layout/footer.php) (empty)
    6. [assets/js/myscript.php](../../admin/assets/js/myscript.php): shared inline JS
  - When logged out, only [user/login_tpl.php](../../admin/templates/user/login_tpl.php) is rendered.
- **Viewport**: `width=device-width, initial-scale=1`; zoom is allowed.
- **Font**: Source Sans Pro, loaded from Google Fonts.

### 1.2 Sidebar and navigation

- The sidebar uses AdminLTE `nav-sidebar` tree menus (`has-treeview`, `menu-open`, `active`).
- When the permission flag is on, items the user is not allowed to use are hidden with `d-none`. The flag is `true` in [config-type.php](../../libraries/config-type.php).
- The training menu ([daotao_menu.php](../../admin/templates/layout/daotao_menu.php)):
  - groups items under the headings "Hồ sơ & nguồn lực", "Quá trình học", "Lịch ôn & sát hạch", "Kiểm tra & hoàn tất", "Tài chính" and "Quản trị";
  - marks the current page with `aria-current="page"`;
  - hides groups that have no permitted items.
- **Breadcrumbs**: content headers start with a "Bảng điều khiển" (dashboard) breadcrumb.
- **Top bar**:
  - a notification dropdown "Thông báo" with red `badge-danger` counters for contacts, orders and newsletter;
  - the user menu: "Thông tin admin", "Đổi mật khẩu", "Đăng xuất";
  - "Xóa bộ nhớ tạm" (clear cache);
  - "Quản lý ngôn ngữ" (languages).

### 1.3 Libraries loaded in the admin `<head>` / footer

| Concern | Library / file |
|---|---|
| Icons | Font Awesome 5 (`assets/fontawesome512/all-admin.css`), auto-replaced by **Lucide** through [lucide-shim.js](../../admin/assets/lucide/) (maps `fa-*` classes to Lucide icons; keeps AdminLTE `fa-angle-left` tree arrows) |
| Dialogs | SweetAlert2 ([admin/assets/sweetalert2/](../../admin/assets/sweetalert2/)): `notifyDialog()` in [myscript.php](../../admin/assets/js/myscript.php); styled delete confirms in [daotao.js](../../admin/assets/js/daotao.js) |
| Loading overlay | HoldOn ([admin/assets/holdon/](../../admin/assets/holdon/)) |
| Selects | Select2, SumoSelect; [course-select.js](../../admin/assets/js/course-select.js) enhances course pickers on `com-daotao`/`com-xangdau` |
| Dates | moment, datetimepicker, daterangepicker |
| Inputs | priceFormat (money), jscolor (colours), ion.rangeSlider |
| Upload | jquery.filer ([admin/assets/filer/](../../admin/assets/filer/)), drag-and-drop dropzone in [daotao-import.js](../../admin/assets/js/daotao-import.js) |
| Ordering | Sortable ([admin/assets/sortable/](../../admin/assets/sortable/)) |
| Charts | ApexCharts ([admin/assets/apexcharts/](../../admin/assets/apexcharts/)) |
| Rich text | CKEditor (skin `moono-lisa`, language `vi`) + elFinder file manager |
| CSRF | [admin-csrf.js](../../admin/assets/js/admin-csrf.js) exposes `window.ADMIN_CSRF` and adds the token to forms and AJAX |
| Module themes | [daotao-theme.css](../../admin/assets/css/daotao-theme.css) (scoped to `body.com-daotao`), [hoadon-theme.css](../../admin/assets/css/hoadon-theme.css) (`body.com-hoadon`), [import-kit.css](../../admin/assets/css/import-kit.css), [lichon.css](../../admin/assets/css/lichon.css) + [lichon.js](../../admin/assets/js/lichon.js) (loaded only by the review-schedule templates) |
| Motion | [admin-motion.css](../../admin/assets/css/admin-motion.css) / [admin-motion.js](../../admin/assets/js/admin-motion.js): cards rise in on page load, plus a page-transition progress bar; skipped under `prefers-reduced-motion: reduce` |

### 1.4 Recurring screen patterns

- **List screen** (`…/man/items_tpl.php`, `daotao/*/items_tpl.php`):
  - A card containing a toolbar: "Thêm" (`bg-gradient-primary`), "Import" (`bg-gradient-success`), "Xuất Excel" (`bg-gradient-info`), "Xóa mục đã chọn".
  - A filter or search form ("Lọc", "Tìm", "Bỏ lọc").
  - A `table` wrapped in `table-responsive`; the class appears in 95 places under `admin/templates`.
  - Row checkboxes plus a "select all" box.
  - Inline toggles for `hienthi` through [ajax_status.php](../../admin/ajax/ajax_status.php), and inline sort numbers through [ajax_stt.php](../../admin/ajax/ajax_stt.php).
- **Floating bulk-action bar**: [admin-bulk-bar.js](../../admin/assets/js/admin-bulk-bar.js) shows the form's bulk buttons at the bottom of the screen once rows are ticked, so you do not have to scroll up. The fuel payment-filter screens have their own variant, [xangdau-bulk.js](../../admin/assets/js/xangdau-bulk.js).
- **Edit form** (`item_add_tpl.php`, [daotao/crud_form_tpl.php](../../admin/templates/daotao/crud_form_tpl.php)):
  - Bootstrap form groups with `<label for>`; 779 of the 922 `<label>` tags in `admin/templates` have `for=`.
  - Save and back buttons.
  - Language tabs where multilingual fields exist.
- **Tabs and status filters**: the fuel payment filter uses three status tabs ("Chưa kiểm tra", "Chờ duyệt", "Đã thanh toán"). Lists show "Tổng / Chưa thanh toán / Đã thanh toán" counters.
- **Import flow**, shared by the import kit:
  1. file picker or dropzone;
  2. "Xem trước" preview with a column-mapping table and new/update/error counts;
  3. confirm;
  4. result banner;
  5. "Lịch sử import" history page.
  The upload size limit is shown in the browser through `window.IK_MAX_UPLOAD`.
- **Confirmations**:
  - Destructive actions use a native `confirm()` in many templates, e.g. the "Lọc thanh toán" and "Hóa đơn XD" buttons.
  - Training screens use SweetAlert2 dialogs that tell you a backup will be made first ("Hệ thống sẽ sao lưu trước khi xóa.").
- **Feedback after POST**: the server calls `$func->transfer()`, which renders [layout/transfer.php](../../admin/templates/layout/transfer.php):
  - a centred card with a success or error icon and the message;
  - an automatic redirect after 2 s on success or 8 s on error;
  - only internal `index.php…` URLs are allowed, and the text is HTML-escaped.
- **Grid editor**: in the review-schedule grid ([lichon.js](../../admin/assets/js/lichon.js)) you pick a teacher as a "brush", then click or drag across cells; "Tẩy" (eraser) clears cells.

### 1.5 Responsive behaviour (admin)

- AdminLTE's `sidebar-mini` collapses the sidebar into an off-canvas menu on small screens.
- Wide tables scroll horizontally through `table-responsive`.
- [daotao-theme.css](../../admin/assets/css/daotao-theme.css) has extra breakpoints at 991, 767 and 575 px.
- The admin is still designed mainly for desktop use, given the very wide training and fuel tables. Mobile usability was not tested.

---

## 2. Public website

### 2.1 Page shell

- **Shell**: [templates/index.php](../../templates/index.php). It renders, in order:
  1. [head.php](../../templates/layout/head.php)
  2. [css.php](../../templates/layout/css.php)
  3. the season theme head
  4. `<body class="season-… src-<source>">`
  5. [seo.php](../../templates/layout/seo.php)
  6. [header.php](../../templates/layout/header.php), which includes [menu.php](../../templates/layout/menu.php) and the mobile menu [mmenu.php](../../templates/layout/mmenu.php)
  7. on the home page, the slider [slider_slick.php](../../templates/layout/slider_slick.php); on other pages (except `lythuyet_online`), [breadcrumb.php](../../templates/layout/breadcrumb.php)
  8. the page template
  9. [footer.php](../../templates/layout/footer.php)
  10. [copy.php](../../templates/layout/copy.php)
  11. [addon.php](../../templates/layout/addon.php): floating hotline, contact and Zalo buttons
  12. [modal.php](../../templates/layout/modal.php)
  13. [js.php](../../templates/layout/js.php)
- **CSS** ([css.php](../../templates/layout/css.php)): the files are bundled and cached by the `$css` helper:
  - Bootstrap 4 (`assets/bootstrap/bootstrap.css`)
  - Font Awesome (`assets/css/all.css`)
  - Fancybox 3, Slick, Fotorama
  - [style.css](../../assets/css/style.css) (main styles, about 1,470 lines)
  - [media.css](../../assets/css/media.css) (responsive rules)
- **JS** ([js.php](../../templates/layout/js.php)):
  - jQuery, which is loaded in `css.php`;
  - Bootstrap, Slick, Fotorama, Fancybox;
  - [functions.js](../../assets/js/functions.js) and [apps.js](../../assets/js/apps.js);
  - reCAPTCHA v3 and the OneSignal SDK, each only when enabled in config.
  - Many other bundled libraries (WOW, magiczoomplus, datetimepicker, lazyload…) are present in `assets/` but commented out.
- **UX layer**: [ux-motion.css](../../assets/css/ux-motion.css) / [ux-motion.js](../../assets/js/ux-motion.js) add reveal-on-scroll, a page-transition progress bar and smooth scrolling. All of it respects `prefers-reduced-motion`.
- **Inherited CMS blocks**: [left.php](../../templates/layout/left.php), [spbanchay.php](../../templates/layout/spbanchay.php), [doitac.php](../../templates/layout/doitac.php), [tintuc.php](../../templates/layout/tintuc.php), [video.php](../../templates/layout/video.php) and others. Which ones are rendered on the live site was not determined.

### 2.2 Self-service lookup pages

All these pages share the same pattern:
1. a single form (CCCD or reference code);
2. an AJAX POST to `ajax/*.php`;
3. the result is rendered into the page.

| Page | Template | Key controls |
|---|---|---|
| `/tra-cuu-thong-tin`, `/tra-cuu-qr-thanh-toan` | [tracuu/](../../templates/tracuu/) | CCCD box, "Tra cứu" |
| `/tra-cuu-nhan-vien` | [tracuu/nhanvien_tpl.php](../../templates/tracuu/nhanvien_tpl.php) | lookup + reference-code update form |
| `/tra-cuu-xang-dau` | [xangdau/tracuu_tpl.php](../../templates/xangdau/tracuu_tpl.php) | "Số CCCD hoặc Mã tra cứu", "Từ ngày", "Đến ngày", Excel download |
| `/tra-cuu-qua-trinh-hoc` | [daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) | "Số CCCD", "Tra cứu" |
| `/dang-ky-hoc-cabin` | [cabin/cabin_tpl.php](../../templates/cabin/cabin_tpl.php) | shift grid, "Xác nhận đăng ký ca học" confirmation |
| `/cong-giao-vien` | [daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php) | login / password reset, tabbed dashboard (Đào tạo, Kết quả sát hạch, Thanh toán XD, Lương, Xe phụ trách, review-hour registration via [giaovien_lichon_tpl.php](../../templates/daotao/giaovien_lichon_tpl.php)) |

### 2.3 Responsive behaviour (frontend)

- [media.css](../../assets/css/media.css) has nine `@media` blocks, at breakpoints 1199/961, 1024, 960, 800, 700, 603 and 490 px.
- Below 960 px the desktop menu is replaced by the mobile bar in [mmenu.php](../../templates/layout/mmenu.php), which holds the logo, a hamburger icon and a search box.
- The viewport is `width=device-width, initial-scale=1.0, user-scalable=no` ([head.php](../../templates/layout/head.php)), which **disables pinch-zoom**.

---

## 3. Season theme (Noel / Tết)

- **Logic**: [libraries/season_theme.php](../../libraries/season_theme.php).
- **Modes**, stored in `#_setting.options['theme_mua']`:
  - `default`
  - `noel`: "Giáng sinh (Noel)"
  - `tet`: "Tết Nguyên Đán"
  - `auto`: Noel from 1 to 31 December. Tết from 15 January until 14 days after Lunar New Year; the Tết date is computed with a built-in lunar-calendar algorithm.
- **Preview**: a logged-in admin can append `?season=noel|tet|default`.
- **Integration**:
  - `season_theme_body_class()` adds `season-on season-noel|season-tet` or `season-off`.
  - `season_theme_head()` injects [assets/season/season.css](../../assets/season/season.css), `window.SEASON_THEME = {theme, context}` and [season.js](../../assets/season/season.js).
  - It is used by both shells: the public site (`context: site`) and the admin (`context: admin`, with path prefix `../`).
- **Effects** (season.js): falling particles, fireworks, string lights and greetings. The code is plain JS with no jQuery, and every overlay lets clicks pass through.
- **Accessibility and performance safeguards**:
  - effects stop under `prefers-reduced-motion: reduce` (in both CSS and JS);
  - effects pause when the tab is hidden (`visibilitychange`);
  - all overlays are hidden by `@media print`.

---

## 4. Icons, colours, notifications

- **Icons**:
  - Admin: Font Awesome 5 markup, rendered as Lucide SVGs by the shim.
  - Public site: Font Awesome 5 (`assets/css/all.css`, `assets/webfonts/`).
- **Colours**:
  - Admin: AdminLTE gradients (`bg-gradient-primary/success/info/warning/danger`). The `com-daotao` and `com-hoadon` themes add a softer card style (rounded corners, light shadows, `#f6f8fc` background).
  - Public site: `ux-motion.css` defines `--ux-accent` with a fallback of `#244AFC`.
- **Notifications**:
  - transfer page: server redirect message;
  - SweetAlert2 dialogs: client-side validation such as "Bạn hãy chọn ít nhất 1 mục để xóa" (select at least one item);
  - Bootstrap alerts: multi-login warning, import results;
  - navbar badge counters;
  - no toast or real-time push in the admin. OneSignal exists but is disabled.

---

## 5. Accessibility gaps (observed)

| Gap | Evidence |
|---|---|
| Pinch-zoom disabled on public site and transfer page | `user-scalable=no` in [head.php](../../templates/layout/head.php) and [transfer.php](../../admin/templates/layout/transfer.php) |
| Invalid document language | `<html lang="<?=$config['website']['lang-doc']?>">` with `lang-doc` = `'vi|en'` ([libraries/config.php](../../libraries/config.php)), which is not a valid BCP-47 tag |
| Images without `alt` | 22 of 31 `<img>` tags in `templates/` have no `alt` attribute (static grep count) |
| Non-semantic controls | The mobile menu toggle is a `<p class="icon_menu_mobi">` and the search trigger is a `<p onclick>` ([mmenu.php](../../templates/layout/mmenu.php)), so they cannot be reached by keyboard. In contrast, the desktop search is a `<button aria-label="Tìm kiếm">` |
| Auto-redirecting notice | [transfer.php](../../admin/templates/layout/transfer.php) redirects after 2–8 s via meta refresh, which may be too fast for screen-reader users |
| Icon-only buttons | Many row actions in the fuel and training lists are icon-only with a `title` but no `aria-label` |
| Native `confirm()` dialogs | Plain browser confirms with no consistent wording, mixed with SweetAlert dialogs |
| ARIA coverage | About 357 `aria-*` attributes in `admin/templates` and 93 in `templates/`. Coverage is uneven; only the training menu uses `aria-current` |

Strengths:
- the reduced-motion handling is consistent;
- most admin labels are tied to their inputs (`for=`);
- the daotao sidebar has a clear grouped structure.

---

## 6. Recommendations

1. Remove `user-scalable=no` and set `lang="vi"` in [templates/index.php](../../templates/index.php).
2. Replace clickable `<p>`/`<span>` elements with `<button type="button">` and add `aria-label`s to icon-only buttons.
3. Add `alt` text to every content image. Logos should carry the school name.
4. Make the transfer page stay until the user acts, or add a visible "continue" button with a longer delay on success.
5. Standardise destructive confirmations on SweetAlert2 using the training-module wording, which mentions the automatic backup.
6. Make sure wide admin tables have sticky headers and column priorities for tablet use.
7. Prune unused libraries from `assets/` (magiczoomplus, WOW, textillate…) to reduce maintenance surface.
8. Record AdminLTE and Bootstrap versions somewhere, because the bundled files carry no version banner.
9. Fix README-FRONTEND.md, which lists AJAX files that no longer exist (see MODULES.md §9).
