# Module catalogue

This file lists every functional module in the Bách Việt driving-school code base:
- the admin CMS modules,
- the training-management (`daotao`) sub-modules,
- the fuel-cost (`xangdau`) sub-modules,
- the public frontend pages,
- the AJAX endpoints,
- the Excel/Word import and export tools.

Table names use the code's `#_` prefix, which is replaced at runtime by the configured DB prefix. For schemas see DATABASE.md. For permissions see ROLES.md. For the request flow see ARCHITECTURE.md.

> Conventions
> - **Admin URL**: `admin/index.php?com=<com>&act=<act>[&type=<type>]`.
> - **Template**: `admin/templates/<path>_tpl.php`.
> - **Frontend URL**: `/<slug>`, resolved by [libraries/router.php](../../libraries/router.php).
> - "not determined" means the code did not answer the question without running it.

---

## 1. How admin modules are dispatched

- **Entry point**: [admin/index.php](../../admin/index.php).
- **Routing, login and permissions**: [libraries/requick.php](../../libraries/requick.php).
  1. `com` must match `/^[a-zA-Z_]*$/`.
  2. A user who is not logged in is redirected to `com=user&act=login`.
  3. A CSRF guard runs, using [libraries/admin_csrf.php](../../libraries/admin_csrf.php) and [admin/assets/js/admin-csrf.js](../../admin/assets/js/admin-csrf.js).
  4. The file `admin/sources/<com>.php` is included. If that file does not exist, the dashboard template `index` is shown.
- **Permission flag**: `$config['permission']` is set to `true` in [libraries/config-type.php](../../libraries/config-type.php) (line 83). `README-ADMIN.md` says it is off; the code wins.
- **Permission key**: when the flag is on, each request is checked against a key `<com>_<act>[_<type>]`. Extra aliases exist for `daotao` and `xangdau`; see ROLES.md.
- **Cache**: save and delete acts clear the file cache.
- **Content types**: active "types" (news categories, photo slots and so on) are declared in [libraries/config-type.php](../../libraries/config-type.php).
- **Menu**: [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php), plus [daotao_menu.php](../../admin/templates/layout/daotao_menu.php) for training.

---

## 2. Core admin CMS modules

### 2.1 `index` – Dashboard ("Bảng điều khiển")
- **Purpose**: landing page after login. Shows a monthly visit chart with "Chọn tháng" / "Chọn năm" selectors and shortcut cards: "Cấu hình website" (site settings), "Tài khoản" (account), "Đổi mật khẩu" (change password), "Thư liên hệ" (contact mail).
- **URL**: `admin/index.php`.
- **Files**: [admin/templates/index_tpl.php](../../admin/templates/index_tpl.php). Chart assets are in `admin/assets/apexcharts/`.
- **Tables**: `#_counter` (visit statistics).

### 2.2 `user` – Login, admin accounts, members, permission groups
- **Purpose**: admin login/logout, admin profile, admin account CRUD, member CRUD, permission groups.
- **URL**: `com=user&act=login`.
- **Acts**: `login`, `logout`, `admin_edit`, `man`/`add`/`edit`/`save`/`delete` (members), `man_admin`/`add_admin`/`edit_admin`/`save_admin`/`delete_admin`, `permission_group`/`add_permission_group`/`edit_permission_group`/`save_permission_group`/`delete_permission_group`.
- **Files**: [admin/sources/user.php](../../admin/sources/user.php), [admin/templates/user/](../../admin/templates/user/) (login screen: `login_tpl.php`), [admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php).
- **Tables**: `#_user`, `#_member`, `#_permission`, `#_permission_group`. A brute-force counter is kept in `#_user_limit` (README-ADMIN).
- **Menu**: "Quản lý user" → "Thông tin admin" (admin profile), "Tài khoản admin" (admin accounts).

### 2.3 `news` – Articles with up to 4 category levels
- **Purpose**: articles for each news type. Active types: `chieu-sinh-dao-tao` (enrolment), `tin-tuc` (news), `dao-tao` (training), `tai-lieu` (documents), `cam-nhan` (testimonials), `chinh-sach` (policies).
- **URL**: `com=news&act=man&type=<type>`.
- **Acts**: `man`/`add`/`edit`/`save`/`delete`/`copy`, category levels `man_list`/`man_cat`/`man_item`/`man_sub` (each with its own add/edit/save/delete), and gallery photo acts.
- **Files**: [admin/sources/news.php](../../admin/sources/news.php), [admin/templates/news/](../../admin/templates/news/).
- **Tables**: `#_news`, `#_news_list`, `#_news_cat`, `#_news_item`, `#_news_sub`, `#_gallery`, `#_seo`.

### 2.4 `product` – Product records, reused as lookup data
- **Purpose**: generic product CRUD with 4 category levels, brand/colour/size, gallery and copy. On this site the active types hold **lookup data**, not shop items:
  - `gplx`: driving-licence lookup;
  - `nhan-vien`: employees and payroll;
  - `gxn`: certificates;
  - `qr`: payment QR, hidden from the menu;
  - `cabin`: cabin students.
- **URL**: `com=product&act=man&type=<type>`.
- **Files**: [admin/sources/product.php](../../admin/sources/product.php), [admin/templates/product/](../../admin/templates/product/).
- **Tables**: `#_product`, `#_product_list`, `#_product_cat`, `#_product_item`, `#_product_sub`, `#_product_brand`, `#_product_mau`, `#_product_size`, `#_gallery`.
- **Openspec**: [add-employee-lookup](../../openspec/changes/add-employee-lookup/), [payroll-employee-import-v2](../../openspec/changes/payroll-employee-import-v2/).

### 2.5 `static` – Static pages
- **Purpose**: one record per static type: `gioi-thieu` (about), `lien-he` (contact, labelled "Đăng ký tận nơi"), `tra-cuu` ("Tra cứu thông tin", lookup intro), `tra-cuu-nhan-vien` (employee lookup intro), `footer`.
- **URL**: `com=static&act=capnhat&type=<type>`.
- **Acts**: `capnhat`, `save`.
- **Files**: [admin/sources/static.php](../../admin/sources/static.php), [admin/templates/static/](../../admin/templates/static/).
- **Table**: `#_static`.

### 2.6 `photo` – Logo, banner, slides, gallery, video
- **Purpose**: single images (`photo_static`: logo, banner, favicon) and image lists (`man_photo`: slide, hinh-anh, mangxahoi, video).
- **URL**: `com=photo&act=photo_static&type=logo` or `com=photo&act=man_photo&type=slide`.
- **Acts**: `photo_static`, `save_static`, `man_photo`, `add_photo`, `edit_photo`, `save_photo`, `delete_photo`.
- **Files**: [admin/sources/photo.php](../../admin/sources/photo.php), [admin/templates/photo/](../../admin/templates/photo/).
- **Table**: `#_photo`.
- **Menu**: "Quản lý hình ảnh - video".

### 2.7 `gallery` – Gallery photos attached to news or products
- **Acts**: `man_photo`, `add_photo`, `edit_photo`, `save_photo`, `delete_photo`.
- **Files**: [admin/sources/gallery.php](../../admin/sources/gallery.php).
- **Table**: `#_gallery`.

### 2.8 `setting` – Site settings ("Thiết lập thông tin")
- **Purpose**: company info, contact data, analytics and head JS, options JSON (including `theme_mua`, the season theme; see UX.md).
- **URL**: `com=setting&act=capnhat`.
- **Files**: [admin/sources/setting.php](../../admin/sources/setting.php), [admin/templates/setting/](../../admin/templates/setting/).
- **Tables**: `#_setting`, `#_seo`.

### 2.9 `seopage` – SEO for list pages
- **Purpose**: SEO title, keywords and description for the `dao-tao`, `tin-tuc` and `tuyen-dung` list pages.
- **URL**: `com=seopage&act=capnhat&type=<type>`.
- **Acts**: `capnhat`, `save`.
- **Files**: [admin/sources/seopage.php](../../admin/sources/seopage.php).
- **Table**: `#_seopage`, according to README-ADMIN.

### 2.10 Other CMS modules

| com | Purpose | Acts | Main files | Tables |
|---|---|---|---|---|
| `contact` | Contact form submissions | man, edit, save, delete | [contact.php](../../admin/sources/contact.php) | `#_contact` |
| `newsletter` | Newsletter / "Thư liên hệ" (`lien-he` type) | man, add, edit, save, delete | [newsletter.php](../../admin/sources/newsletter.php) | `#_newsletter` |
| `tags` | Tags | man, add, edit, save, delete | [tags.php](../../admin/sources/tags.php) | `#_tags` |
| `lang` | Language strings | man, add, edit, save, delete, create | [lang.php](../../admin/sources/lang.php) | `#_lang` |
| `order` | Orders (shop disabled: `order.active` false) | man, edit, save, delete | [order.php](../../admin/sources/order.php) | `#_order`, `#_order_detail`, `#_status` |
| `places` | City/district/ward/street (disabled: `places.active` false) | city/district/wards/street CRUD | [places.php](../../admin/sources/places.php) | `#_city`, `#_district`, `#_wards`, `#_street` |
| `pushOnesignal` | Web push (disabled: `onesignal` false) | man, add, edit, save, delete, sync | [pushOnesignal.php](../../admin/sources/pushOnesignal.php) | `#_pushonesignal` |
| `cache` | Clear the file cache ("Xóa bộ nhớ tạm") | delete | [cache.php](../../admin/sources/cache.php) | – |

The table names `#_newsletter`, `#_tags`, `#_city`… and `#_pushonesignal` follow the naming pattern but were not individually re-verified.

---

## 3. Driving-school admin modules outside `daotao`

### 3.1 `kysathach` – Exam periods and QR lookup ("Quản lý Kỳ Sát Hạch")
- **Purpose**: create exam periods (kỳ sát hạch), upload an Excel list of candidates with QR data, and manage the uploaded rows. The public pages `tra-cuu-thong-tin` and `tra-cuu-qr-thanh-toan` read this data.
- **URL**: `com=kysathach&act=man`; upload at `com=kysathach&act=upload` (menu "Upload QR").
- **Acts**: `man`, `add`, `edit`, `save`, `delete`, `upload`, `uploadExcel`, `data`, `ajaxData`, `saveData`, `deleteData`, `deleteAllData`.
- **Files**: [admin/sources/kysathach.php](../../admin/sources/kysathach.php), [admin/templates/kysathach/](../../admin/templates/kysathach/) (`man`, `upload`, `data`).
- **Tables**: `#_kysathach`, `#_product`.
- **Migration**: [migration_kysathach.sql](../../migration_kysathach.sql).

### 3.2 `cabin` – Cabin course scheduling and registration ("Quản lý khóa học cabin")
- **Purpose**: create cabin simulator courses, import their students from Excel, and manage the shifts students book on the public page `dang-ky-hoc-cabin`.
- **URL**: `com=cabin&act=man` ("Danh sách khóa"); `com=cabin&act=upload` ("Import học viên").
- **Acts**: `man`, `add`, `edit`, `save`, `delete`, `upload`, `uploadExcel`, `data`, `ajaxData`, `saveData`, `deleteData`, `deleteAllData`, `exportExcel`, `dangky`, `add_dangky`, `edit_dangky`, `save_dangky`, `delete_dangky`, `full_dangky`, `autofill_dangky`.
- **Files**: [admin/sources/cabin.php](../../admin/sources/cabin.php), [admin/templates/cabin/](../../admin/templates/cabin/) (`man`, `upload`, `data`, `dangky` with `items`, `item_add`, `full_items`).
- **Tables**: `#_cabin_khoahoc`, `#_cabin_dangky`, `#_product` (type `cabin`).
- **Migration**: [migration_cabin.sql](../../migration_cabin.sql).
- **Openspec**: [add-cabin-schedule-registration](../../openspec/changes/add-cabin-schedule-registration/).

### 3.3 `hoadon` – Legacy invoice list ("QL Hóa đơn")
- **Purpose**: import and list invoices. This is separate from the fuel-module invoices in §5.
- **URL**: `com=hoadon&act=man` ("Danh sách hóa đơn"); `com=hoadon&act=upload` ("Import hóa đơn").
- **Acts**: `man`, `upload`, `uploadExcel`, `delete`, `deleteAll`.
- **Files**: [admin/sources/hoadon.php](../../admin/sources/hoadon.php), [admin/templates/hoadon/man/items_tpl.php](../../admin/templates/hoadon/man/items_tpl.php), and the CSS [hoadon-theme.css](../../admin/assets/css/hoadon-theme.css).
- **Table**: `#_hoadon`.
- **Migration**: [migration_hoadon.sql](../../migration_hoadon.sql).
- ⚠️ The source sets templates `hoadon/upload/items` and `hoadon/upload/preview`, but `admin/templates/hoadon/upload/` does **not** exist. The upload screen may therefore fall back to an error or 404. Runtime behaviour was not determined.

### 3.4 `payroll_config` – Payroll unit rates
- **Purpose**: edit four unit prices: `payroll_rate_td`, `payroll_rate_ss`, `payroll_rate_c1`, `payroll_rate_ce`. On success it shows "Cập nhật đơn giá thành công".
- **URL**: `com=payroll_config&act=capnhat`.
- **Acts**: `capnhat`, `save`.
- **Files**: [admin/sources/payroll_config.php](../../admin/sources/payroll_config.php), [libraries/payroll_config.php](../../libraries/payroll_config.php), [admin/templates/payroll_config/man/item_edit_tpl.php](../../admin/templates/payroll_config/man/item_edit_tpl.php).
- **Storage**: handled through `getPayrollRateConfig` / `savePayrollRateConfig`; the exact table is not determined here.
- No link to this module exists in [menu.php](../../admin/templates/layout/menu.php). Reaching it requires the direct URL; any other entry point is not determined.

---

## 4. Training management – `com=daotao`

- **Dispatcher**: [admin/sources/daotao.php](../../admin/sources/daotao.php). It includes the sub-files in [admin/sources/daotao/](../../admin/sources/daotao/) and [xangdau/daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php).
- **Default act**: the course list (`khoa`).
- **Permission guards** (see ROLES.md):
  - `dt_guard(dt_p(section, action))`, with actions `view`/`edit`/`delete`/`import`/`export`.
  - `daotao_man` is required for the dashboard, audit, backup and teacher-portal config.
  - Import undo requires an admin (`dt_admin_guard`).
- **Menu**: [daotao_menu.php](../../admin/templates/layout/daotao_menu.php), the group "QL Đào Tạo". Items the user has no permission for are hidden.
- **Templates**: [admin/templates/daotao/](../../admin/templates/daotao/). Generic edit forms use [crud_form_tpl.php](../../admin/templates/daotao/crud_form_tpl.php); import preview uses [import_preview_tpl.php](../../admin/templates/daotao/import_preview_tpl.php).
- **Migration**: [migration_daotao.sql](../../migration_daotao.sql). Schema helper: [daotao/schema.php](../../admin/sources/daotao/schema.php).
- **Openspec**: [add-student-training-management](../../openspec/changes/add-student-training-management/), [add-vehicle-repair-log](../../openspec/changes/add-vehicle-repair-log/).
- **Excel sample files**: [mau_import_daotao/](../../mau_import_daotao/).

### 4.1 Sub-module table

| Menu label (VI → EN) | Acts (`com=daotao&act=…`) | Source | Template dir | Tables |
|---|---|---|---|---|
| Tổng quan → Overview | `dashboard` | [ops.php](../../admin/sources/daotao/ops.php) | `dashboard/` | many (read-only) |
| Khóa đào tạo → Courses | `khoa`, `exportKhoa`, `khoaAdd`, `khoaEdit`, `khoaSave`, `khoaDeleteSelected`, `uploadKhoa`, `uploadKhoaExcel` | [khoa.php](../../admin/sources/daotao/khoa.php) | `khoa/` (`items`, `item_add`, `upload`) | `#_dt_khoa` |
| Học viên → Students | `hocvien`, `deleteUnassignedHocvien`, `exportHocvien`, `uploadHocvien`, `uploadHocvienExcel` | [hocvien.php](../../admin/sources/daotao/hocvien.php) | `hocvien/` | `#_dt_hocvien` |
| Giáo viên → Teachers | `giaovien`, `exportGiaovien`, `uploadGiaovien(Excel)`, `gvResetPass`, `gvThanhLy`, `gvLuong` | [giaovien.php](../../admin/sources/daotao/giaovien.php) | `giaovien/` (incl. `luong`) | `#_dt_giaovien`, `#_nhanvien_luong` |
| Xe tập lái → Training vehicles | `xe`, `exportXe`, `xeThanhLy`, `uploadXe(Excel)`, `xeSuachua`, `xeSuachuaImage`, `xeSuachuaSave`, `xeSuachuaDelete` | [xe.php](../../admin/sources/daotao/xe.php), [xe_suachua.php](../../admin/sources/daotao/xe_suachua.php) | `xe/` (`items`, `suachua`, `upload`) | `#_dt_xe`, `#_dt_xe_suachua` |
| Lưu trữ giáo vụ → Academic archive (scans) | `luutru`, `luutruUpload`, `luutruFile`, `luutruDelete` | [luutru.php](../../admin/sources/daotao/luutru.php) | `luutru/` | `#_dt_luutru_giaovu` |
| Lưu trữ import → Import history | `importHistory`, `importErrors`, `importReprint`, `importUndo`, `importTemplate` | [import_kit.php](../../libraries/import_kit.php) | [import/history_tpl.php](../../admin/templates/import/history_tpl.php) | import-kit tables (see DATABASE.md) |
| Lý thuyết → Theory (6 subjects + simulation) | `lythuyet`, `exportLythuyet`, `uploadLythuyet(Excel)`, `saveLythuyetCheck`, `saveLythuyetOnlineUrl`, `saveLythuyetHours` | [lythuyet.php](../../admin/sources/daotao/lythuyet.php), [mophong.php](../../admin/sources/daotao/mophong.php) | `lythuyet/`, `mophong/` | `#_dt_lythuyet`, `#_dt_mophong` |
| Đủ điều kiện học DAT → DAT eligibility | `dieukienDat`, `exportDieukienDat` | [dat_eligibility.php](../../admin/sources/daotao/dat_eligibility.php) | `dat_eligibility/` | reads theory tables |
| Cabin (kết quả) → Cabin results | `cabinkq`, `exportCabin`, `uploadCabin(Excel)` | [cabin_kq.php](../../admin/sources/daotao/cabin_kq.php) | `cabinkq/` | `#_dt_cabin_kq` |
| Thực hành hình → Practice-yard hours | `hinh`, `exportHinh`, `saveHinh`, `saveHinhSelected`, `hinhAutoFill`, `hinhDatAll` | [thuchanh_hinh.php](../../admin/sources/daotao/thuchanh_hinh.php) | `hinh/` | `#_dt_thuchanh_hinh` |
| DAT (trên đường) → On-road DAT sessions | `dat`, `exportDat`, `uploadDat(Excel)`, `datDatAll`, `datOverrideClear` | [dat.php](../../admin/sources/daotao/dat.php) | `dat/` | `#_dt_dat_phien`, `#_dt_dat_override` |
| Lịch ôn sát hạch → Exam review schedule | `lichon`, `lichonDetail/Save/Delete/Status/NgaySave/NgayDelete/DkSave/DkDelete/Auto/Clear/Cell`, `exportLichon`, `exportLichonDk` | [lichon.php](../../admin/sources/daotao/lichon.php), [libraries/lichon_lib.php](../../libraries/lichon_lib.php) | `lichon/` (+ [lichon.css](../../admin/assets/css/lichon.css), [lichon.js](../../admin/assets/js/lichon.js)) | `#_dt_lo_dot`, `#_dt_lo_ngay`, `#_dt_lo_dangky`, `#_dt_lo_lich` |
| Tổng hợp → Summary per student | `tonghop`, `exportTonghop` | [tonghop.php](../../admin/sources/daotao/tonghop.php) | `tonghop/` | reads all `#_dt_*` |
| Ngày kiểm tra → Exam sessions (kỳ thi) | `kythi`, `kythiDetail`, `kythiSave`, `kythiDelete`, `kythiAddEligible`, `kythiAddOne`, `kythiAddManual`, `kythiRemove`, `kythiRemoveSelected`, `kythiSyncKhoa`, `kythiClearResults`, `kythiClearHtkh`, `exportKythi`, `exportKythiMau3`, `exportKythiKetqua`, `kythiUpload`, `kythiImportExcel`, `kythiRoster`, `kythiImportRoster`, `kythiTracuu` | [kythi.php](../../admin/sources/daotao/kythi.php), [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) | `kythi/` (`items`, `detail`, `upload`, `roster`, `tracuu`; Word template `mau03_hinh.docx`) | `#_dt_ky_thi`, `#_dt_ky_thi_hv` |
| Kết quả đào tạo → Training results | `ketquadaotao`, `ketquaImport`, `ketquaImportExcel`, `exportKetqua` | [ketquadaotao.php](../../admin/sources/daotao/ketquadaotao.php) | `ketquadaotao/` | `#_dt_ky_thi_hv` and related tables (not fully determined) |
| Số giấy HTKH → Course-completion certificates | `htkh`, `saveHtkh`, `htkhCapGiay`, `htkhCapGiayKy`, `htkhScheduleSave`, `htkhPrint`, `htkhPrintKy`, `htkhExcelKy`, `htkhWordKy`, `htkhSoPrintKy`, `htkhSoExcelKy` (follow-up book, `stt_tu` start number), `uploadHtkh(Excel)`, `exportHtkh` | [htkh.php](../../admin/sources/daotao/htkh.php), [htkh_documents.php](../../admin/sources/daotao/htkh_documents.php) | `htkh/` | `#_dt_htkh`, `#_dt_setting` |
| Kết quả sát hạch → State exam results | `sathach` (falls back to look-up only without manage rights), `sathachTracuu`, `uploadSathach(Excel)`, `exportSathach`, `createSathachPeriod`, `deleteSathachPeriod(sSelected)`, `saveSathachNotes`, `sathachPending`, `saveSathachPending` | [sathach.php](../../admin/sources/daotao/sathach.php), [sathach_link.php](../../admin/sources/daotao/sathach_link.php), [sathach_summary.php](../../admin/sources/daotao/sathach_summary.php) | `sathach/` (incl. `pending`) | `#_dt_sat_hach`, `#_dt_sh_ky`, `#_dt_sh_import_row` |
| Thống kê hồ sơ → Record statistics | `thongke`, `exportThongke` | [thongke.php](../../admin/sources/daotao/thongke.php) | `thongke/` | reads `#_dt_*` |
| Học phí, tạm ứng, thanh toán → Finance | `taichinh`, `saveTaichinh`, `editTaichinhEntry`, `deleteTaichinhEntry(ies)`, `approveTaichinhEntry(ies)`, `payTaichinhApproved`, `previewTaichinh`, `saveTaichinhConfig`, `exportTaichinh`, `exportTaichinhMau` | [taichinh.php](../../admin/sources/daotao/taichinh.php), [taichinh_calc.php](../../admin/sources/daotao/taichinh_calc.php), [taichinh_export.php](../../admin/sources/daotao/taichinh_export.php) | `taichinh/` | `#_dt_taichinh`, reads `#_xd_hocvien` |
| Nhật ký thao tác → Audit log | `audit` | [ops.php](../../admin/sources/daotao/ops.php) | `audit/` | audit table (see DATABASE.md) |
| Sao lưu & khôi phục → Backup & restore | `backup`, `backupRestore`, `backupDownload` | [ops.php](../../admin/sources/daotao/ops.php) | `backup/` | snapshots under `backups/` |
| Cấu hình cổng GV → Teacher-portal config | `congGvConfig`, `congGvConfigSave` | [conggv.php](../../admin/sources/daotao/conggv.php) | `conggv_config/` | `#_dt_setting` |

Generic actions are shared by several sections: `crudEdit`, `crudSave`, `crudDelete`, `crudDeleteSelected`, `crudDeleteAll`, `crudUndo`, `modulePassSelected`, `moduleDeleteSelected`. They live in [crud.php](../../admin/sources/daotao/crud.php) and render `daotao/crud_form`.

Helpers:
- [helpers.php](../../admin/sources/daotao/helpers.php)
- [config_daotao.php](../../admin/sources/daotao/config_daotao.php): rank thresholds.
- [excel_open.php](../../admin/sources/daotao/excel_open.php)
- [export.php](../../admin/sources/daotao/export.php)

### 4.2 Business rules from the code and README-DAOTAO-XANGDAU

- **Practice-yard thresholds** (hours / km):
  - B11/B1: more than 34 h and at least 120 km, capped at 36 h / 130 km.
  - C1: more than 35 h and at least 115 km, capped at 37 h / 120 km.
  - C/CE: more than 7 h and at least 15 km, capped at 8 h / 20 km.
  - The values are defined in [config_daotao.php](../../admin/sources/daotao/config_daotao.php) (around line 87).
- **DAT eligibility**: all four theory subjects have progress of at least 70 % and a score of at least 5.
- **HTKH certificate number format**: `<student code>-<class>`.

---

## 5. Fuel-cost management – `com=xangdau`

- **Dispatcher**: [admin/sources/xangdau.php](../../admin/sources/xangdau.php). It loads [libraries/xangdau_config.php](../../libraries/xangdau_config.php) and the sub-files in [admin/sources/xangdau/](../../admin/sources/xangdau/).
- **Guard**: `xd_permission_denied($act)` in [permissions.php](../../admin/sources/xangdau/permissions.php).
- **Menu**: "Chi phí xăng dầu" (fuel costs).
- **Migration**: [migration_xangdau.sql](../../migration_xangdau.sql).
- **Openspec**:
  - [add-fuel-cost-management](../../openspec/changes/add-fuel-cost-management/)
  - [fuel-cost-import-xlsb-and-bangke](../../openspec/changes/fuel-cost-import-xlsb-and-bangke/)
  - [fuel-cost-exports-corrections-khoa-quota](../../openspec/changes/fuel-cost-exports-corrections-khoa-quota/)
  - [add-xd-roster-financial-import](../../openspec/changes/add-xd-roster-financial-import/)
  - [xoa-hoc-vien-theo-giao-vien](../../openspec/changes/xoa-hoc-vien-theo-giao-vien/)

| Menu label (VI → EN) | Acts | Source | Template dir | Tables |
|---|---|---|---|---|
| Cấu hình định mức → Quota configuration | `config`, `saveConfig`, `xoaDieuChinhHocVien` | [config.php](../../admin/sources/xangdau/config.php) | `xangdau/config/` | `#_xd_config` |
| Hóa đơn XD → Fuel invoices | `hoadon`, `uploadHoadon`, `uploadHoadonExcel`, `deleteHoadon`, `deleteHoadonSelected`, `deleteAllHoadon`, `toggleKiemTraHoadon`, `toggleHopLeHoadon`, `xuatHoadonExcel` | [hoadon_crud.php](../../admin/sources/xangdau/hoadon_crud.php), [hoadon_import.php](../../admin/sources/xangdau/hoadon_import.php) | `xangdau/hoadon/`, `xangdau/uploadHoadon/` | `#_xd_hoadon` |
| Học viên XD → Fuel students | `hocvien`, `uploadHocvien`, `uploadHocvienExcel` (with preview), `deleteHocvien`, `deleteHocvienSelected`, `deleteHocvienByGv`, `deleteAllHocvien`, `updateHocvienStatus`, `updateHocvienInfo`, `markImportedDat`, `xuatHocvienExcel`, `xuatToanBoDanhSachHocVien` | [hocvien_crud.php](../../admin/sources/xangdau/hocvien_crud.php), [hocvien_import.php](../../admin/sources/xangdau/hocvien_import.php), [hocvien_financial_import.php](../../admin/sources/xangdau/hocvien_financial_import.php) | `xangdau/hocvien/`, `xangdau/uploadHocvien/` (`items`, `preview`) | `#_xd_hocvien` |
| (on Học viên XD) Đồng bộ HV đạt DAT → Sync DAT-passed students | `syncTrainingDat`, `syncTrainingDatPreview` | [daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php) | `xangdau/sync/preview` | `#_xd_hocvien` ← `#_dt_*` |
| Quản lý khóa XD → Fuel courses | `khoa`, `saveKhoa`, `deleteKhoa`, `mergeKhoa`, `undoMergeKhoa` | [khoa.php](../../admin/sources/xangdau/khoa.php) | `xangdau/khoa/` | `#_xd_khoa_merge` |
| Quản lý CE → CE (truck class) invoices | `ce`, `ceInvoiceSave`, `ceInvoiceUpload`, `ceInvoiceDelete`, `ceInvoiceTemplate` | [ce.php](../../admin/sources/xangdau/ce.php) | `xangdau/ce/` | `#_xd_ce_hoadon`, `#_xd_ce_hocvien` |
| Lọc thanh toán → Payment filter, check & approval | `loc`, `locKiemTra`, `locDuyet`, `locDaThanhToan`, `locBulkAction`, `xemGiaoVien`, `kiemTraGiaoVien`, `kiemTraTatCaGiaoVien`, `huyKiemTraGiaoVien`, `huyKiemTraTatCaGiaoVien`, `duyetGiaoVien`, `duyetTatCaGiaoVien`, `huyDuyetGiaoVien`, `huyDuyetGiaoVienChon`, `dotMoGiaoVien` | [loc.php](../../admin/sources/xangdau/loc.php), [algorithm.php](../../admin/sources/xangdau/algorithm.php) | `xangdau/loc/` (`items`, `items_kiem_tra`, `items_duyet`, `items_dathanhtoan`, `detail`) | `#_xd_hocvien`, `#_xd_hoadon`, `#_xd_bangke`, `#_xd_dot_mo` |
| Exports (statements & summaries) | `xuatBangKe*`, `xuatTatCaBangKe`, `xuatTongHop*`, `xuatDaKiemTraGiaoVien` | [export_excel.php](../../admin/sources/xangdau/export_excel.php), [export_list.php](../../admin/sources/xangdau/export_list.php), [export_quyettoan.php](../../admin/sources/xangdau/export_quyettoan.php), [export_tonghop.php](../../admin/sources/xangdau/export_tonghop.php), [so_thanh_chu.php](../../admin/sources/xangdau/so_thanh_chu.php) (amount in words) | – | `#_xd_bangke` |
| Import history | `importTemplate`, `importHistory`, `importErrors`, `importUndo` | [import_kit.php](../../admin/sources/xangdau/import_kit.php) | [import/history_tpl.php](../../admin/templates/import/history_tpl.php) | import-kit tables |

Excel reading helpers:
- [excel_open.php](../../admin/sources/xangdau/excel_open.php)
- [excel_convert.php](../../admin/sources/xangdau/excel_convert.php): `.xlsb`/`.xls` conversion.
- [excel_stream.php](../../admin/sources/xangdau/excel_stream.php)
- [excel_cell.php](../../admin/sources/xangdau/excel_cell.php)

Workflow: config → invoices + students → payment filter → accountant check ("Kiểm tra") → manager approval ("Duyệt") → statement export ("Bảng kê"). See USER_GUIDE.md §6.

---

## 6. Import / export modules (Excel & Word)

| com | Purpose | Acts | Files | Tables |
|---|---|---|---|---|
| `import` | Excel import into `product` lookup types (`gplx`, `gxn`, `qr`, `cabin`, `nhan-vien` payroll) plus bulk image upload | `man`, `uploadExcel`, `uploadImages`, `saveImages`, `editImages`, `deleteImages` | [import.php](../../admin/sources/import.php), [admin/templates/import/man/](../../admin/templates/import/man/) | `#_excel`, `#_product`, `#_dt_giaovien`, `#_nhanvien_luong` |
| `export` | Export product lists to Excel | `man`, `exportExcel` | [export.php](../../admin/sources/export.php) | `#_product`, `#_product_list`, `#_product_cat` |
| `excel`, `excelAll` | Export one order / all orders to Excel (order module disabled) | – | [excel.php](../../admin/sources/excel.php), [excelAll.php](../../admin/sources/excelAll.php) | `#_order`, `#_order_detail`, `#_status`, `#_setting` |
| `word`, `wordAll` | Export orders to Word (order module disabled) | – | [word.php](../../admin/sources/word.php), [wordAll.php](../../admin/sources/wordAll.php) | same as above |

- **Payroll import** (`com=import&type=nhan-vien`):
  - It auto-selects the matching worksheet.
  - It writes one row per (`cccd`, `thang`) into `#_nhanvien_luong`, updating the row if one already exists.
  - It allows rows without a CCCD; those rows use the reference field `ma_tra_cuu`.
  - See [payroll-employee-import-v2](../../openspec/changes/payroll-employee-import-v2/) and [migration_payroll_employee.sql](../../migration_payroll_employee.sql).
- **Shared import kit** for `daotao`/`xangdau`, with preview, error CSV, history and undo:
  - code: [libraries/import_kit.php](../../libraries/import_kit.php);
  - assets: [import-kit.js](../../admin/assets/js/import-kit.js), [import-kit.css](../../admin/assets/css/import-kit.css), [daotao-import.js](../../admin/assets/js/daotao-import.js);
  - result banner: [admin/templates/layout/import_result.php](../../admin/templates/layout/import_result.php).
- **Course-specific exports** are listed in §4–§5 (`export*`, `xuat*` acts). The HTKH certificate and kỳ thi "Mẫu 3" use Word templates such as [mau03_hinh.docx](../../admin/templates/daotao/kythi/mau03_hinh.docx).

---

## 7. Admin AJAX endpoints (`admin/ajax/`)

| File | Purpose (from name and usage) |
|---|---|
| [ajax_login.php](../../admin/ajax/ajax_login.php) | Login form submission |
| [ajax_category.php](../../admin/ajax/ajax_category.php) | Load dependent category selects |
| [ajax_config.php](../../admin/ajax/ajax_config.php) | Shared bootstrap for admin AJAX |
| [ajax_copy.php](../../admin/ajax/ajax_copy.php) | Copy a record |
| [ajax_filer.php](../../admin/ajax/ajax_filer.php) | jQuery.filer gallery operations |
| [ajax_place.php](../../admin/ajax/ajax_place.php) | City/district/ward selects |
| [ajax_slug.php](../../admin/ajax/ajax_slug.php) | Slug uniqueness check |
| [ajax_status.php](../../admin/ajax/ajax_status.php) | Toggle a status flag (e.g. `hienthi`) |
| [ajax_stt.php](../../admin/ajax/ajax_stt.php) | Update sort order |
| [ajax_upload.php](../../admin/ajax/ajax_upload.php) | Image upload |

The exact request parameters are not documented here; see the files.

---

## 8. Public frontend pages

- **Router**: [libraries/router.php](../../libraries/router.php) (AltoRouter). Generic routes are `''`, `index.php`, `sitemap.xml`, `[a:com]`, `[a:com]/[a:lang]/`, `[a:com]/[a:action]` (account), plus the thumbnail and watermark routes.
- **Page shell**: [templates/index.php](../../templates/index.php); the layout parts are in [templates/layout/](../../templates/layout/).

| Slug | Source | Template | Purpose | Data / endpoint |
|---|---|---|---|---|
| `/` (index) | [index.php](../../sources/index.php) | [index/index_tpl.php](../../templates/index/index_tpl.php) | Home page | news, photo, static |
| `/gioi-thieu` | [static.php](../../sources/static.php) | [static/static_tpl.php](../../templates/static/static_tpl.php) | About page | `#_static` |
| `/tin-tuc`, `/dao-tao`, `/chieu-sinh-dao-tao`, `/tai-lieu`, `/chinh-sach` | [news.php](../../sources/news.php) | [news/](../../templates/news/) | News lists and details | `#_news*` |
| `/lien-he` | [contact.php](../../sources/contact.php) | [contact/contact_tpl.php](../../templates/contact/contact_tpl.php) | Contact form | `#_contact` |
| `/tim-kiem` | [search.php](../../sources/search.php) | – | Search | – |
| `/tra-cuu-thong-tin` | [tracuu.php](../../sources/tracuu.php) | [tracuu/tracuu_tpl.php](../../templates/tracuu/tracuu_tpl.php) | Licence/exam lookup by CCCD | [ajax/tracuu.php](../../ajax/tracuu.php) → `#_product`, `#_kysathach` |
| `/tra-cuu-qr-thanh-toan` | [tracuu.php](../../sources/tracuu.php) | [tracuu/qr_tpl.php](../../templates/tracuu/qr_tpl.php) | Payment QR lookup | [ajax/qr_image.php](../../ajax/qr_image.php) |
| `/tra-cuu-nhan-vien` | [tracuu.php](../../sources/tracuu.php) | [tracuu/nhanvien_tpl.php](../../templates/tracuu/nhanvien_tpl.php) | Employee / payslip lookup | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) (actions `lookup`, `update_reference`) → `#_product` (`nhan-vien`), `#_nhanvien_luong` |
| `/dang-ky-hoc-cabin` | [dangky_cabin.php](../../sources/dangky_cabin.php) | [cabin/cabin_tpl.php](../../templates/cabin/cabin_tpl.php) | Students book cabin shifts | [ajax/cabin_dangky.php](../../ajax/cabin_dangky.php) (actions `lookup`, `register`, `cancel`) → `#_cabin_khoahoc`, `#_cabin_dangky` |
| `/tra-cuu-xang-dau` | [tracuu_xangdau.php](../../sources/tracuu_xangdau.php) | [xangdau/tracuu_tpl.php](../../templates/xangdau/tracuu_tpl.php) | Teacher fuel-payment lookup | [ajax/tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) → `#_xd_hoadon`, `#_xd_hocvien` |
| `/tra-cuu-qua-trinh-hoc` | [tracuu_daotao.php](../../sources/tracuu_daotao.php) | [daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) | Student training-progress lookup | [ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php) → `#_dt_hocvien`, `#_dt_khoa` |
| `/ly-thuyet-online` | [lythuyet_online.php](../../sources/lythuyet_online.php) | [daotao/lythuyet_online_tpl.php](../../templates/daotao/lythuyet_online_tpl.php) | Online theory link page | `#_dt_setting` (assumed; not determined) |
| `/cong-giao-vien` | [cong_giaovien.php](../../sources/cong_giaovien.php) | [daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php), [giaovien_lichon_tpl.php](../../templates/daotao/giaovien_lichon_tpl.php) | Teacher portal | See below |
| `/ngon-ngu/...` | – | – | Language switch (the site is forced to `vi`) | – |
| `/sitemap.xml` | – | – | Sitemap | – |

**Teacher portal** (`/cong-giao-vien`)
- POST field `dt_act` values: `login`, `resetpass` (checks date of birth and phone), `logout`, `changepass`, `savehinh`, `addXeSuachua`, `updateXeSuachuaStatus`, `deleteXeSuachua`, review-schedule registration and `loHuy` (cancel).
- Tabs and labels in the template: "Đào tạo" (training), "Kết quả sát hạch" (exam results), "Thanh toán XD" (fuel payment), "Lương" (salary), "Xe phụ trách" (assigned vehicles), plus review-schedule registration.
- Tables: `#_dt_giaovien`, `#_dt_hocvien`, `#_dt_khoa`, `#_dt_thuchanh_hinh`, `#_dt_xe`, `#_dt_xe_suachua`, `#_dt_lo_*`, `#_product`.

**Inherited sources** from the base CMS that are still present: [product.php](../../sources/product.php), [order.php](../../sources/order.php), [user.php](../../sources/user.php) (account pages in [templates/account/](../../templates/account/)), [tags.php](../../sources/tags.php), [thuvien.php](../../sources/thuvien.php), [video.php](../../sources/video.php), [allpage.php](../../sources/allpage.php) (global data loaded on every page). Whether each one is reachable through a current slug was not determined.

---

## 9. Public AJAX endpoints (`ajax/`) and paging

| File | Purpose |
|---|---|
| [tracuu.php](../../ajax/tracuu.php) | CCCD lookup for `gplx`/`gxn`/exam period |
| [qr_image.php](../../ajax/qr_image.php) | Serve the payment QR image for a product record |
| [tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | Employee / payroll lookup and reference update |
| [tracuu_daotao.php](../../ajax/tracuu_daotao.php) | Training-progress lookup |
| [tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) | Fuel-payment lookup and its Excel download |
| [cabin_dangky.php](../../ajax/cabin_dangky.php) | Cabin shift lookup, register and cancel |
| [ajax_cart.php](../../ajax/ajax_cart.php), [ajax_xemnhanh.php](../../ajax/ajax_xemnhanh.php), [ajax_yeuthich.php](../../ajax/ajax_yeuthich.php), [ajax_color.php](../../ajax/ajax_color.php) | Inherited shop features (cart, quick view, wishlist, colour) |
| [ajax_district.php](../../ajax/ajax_district.php), [ajax_wards.php](../../ajax/ajax_wards.php), [ajax_street.php](../../ajax/ajax_street.php) | Address selects |
| [ajax_addons.php](../../ajax/ajax_addons.php), [ajax_video.php](../../ajax/ajax_video.php), [ajax_config.php](../../ajax/ajax_config.php) | Deferred page blocks, video, and shared bootstrap |
| [paging_ajax/ajax_paging.php](../../paging_ajax/ajax_paging.php), [class_paging_ajax.php](../../paging_ajax/class_paging_ajax.php) | AJAX pagination helper |

README-FRONTEND.md mentions `ajax_product.php`, `ajax_phantrang.php` and `ajax_run_slick*.php`. **These files do not exist** in `ajax/`.

---

## 10. Root-level artefacts related to modules

- **Migrations**: `migration_cabin.sql`, `migration_daotao.sql`, `migration_hoadon.sql`, `migration_kysathach.sql`, `migration_payroll_employee.sql`, `migration_xangdau.sql`.
- **Data directories**:
  - [mau_import_daotao/](../../mau_import_daotao/): sample import workbooks `00_khoa` … `06_dat` and `HUONG_DAN.txt`.
  - `private_upload/`: private uploads.
  - `backups/`: training backups.
- **Stray scripts**: root-level `test_xd_*.php` and `xd_*.php` look like developer test or debug scripts. They should not be web-reachable in production; see SECURITY.md.
