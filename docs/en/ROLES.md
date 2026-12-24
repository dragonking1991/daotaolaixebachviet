# Roles and access control

This page lists every type of user of the system and how the code decides what each one can do. Each statement is checked against the code linked next to it.

Related docs: DATABASE.md (tables), SECURITY.md (threats and hardening), USER_GUIDE.md.

---

## 1. Actor overview

| Actor | Entry point | Identity store | Authentication | Authorization |
|---|---|---|---|---|
| **Super admin** (username `admin`) | `/admin/` | `table_user` | Username + password ([ajax_login.php](../../admin/ajax/ajax_login.php)) | Bypasses every permission check (`check_permission()` returns `false`) |
| **Admin staff** (other `table_user` rows) | `/admin/` | `table_user` + `table_permission_group` + `table_permission` | Same login | Permission strings in `$_SESSION['list_quyen']` |
| **Developer mode** | `/admin/` | — | — | `$config['website']['debug-developer'] = true` disables all permission checks. The value is `false` in [config.php](../../libraries/config.php) |
| **Teacher** (giáo viên) | `/cong-giao-vien` | `table_dt_giaovien` | CCCD + password ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) | Can only see their own data; visible sections come from the `dt_setting` key `cong_gv` |
| **Member** (thành viên) | `/account/dang-nhap` … | `table_member` | Username + md5 password ([sources/user.php](../../sources/user.php)) | Can only see and edit their own profile |
| **Anonymous visitor** | Public pages and lookup pages | — | None. Some lookups require knowing a CCCD or lookup code | Public read-only lookups, some rate-limited |

```mermaid
flowchart LR
    V[Anonymous visitor] -->|CCCD / code| L[Public lookups<br/>tra-cuu-*]
    V -->|register / login| M[Member area<br/>account/*]
    T[Teacher] -->|CCCD + password| P[Teacher portal<br/>cong-giao-vien]
    S[Admin staff] -->|login| A[Admin panel]
    SA[Super admin 'admin'] -->|login, bypass| A
    A --> DT[daotao]
    A --> XD[xangdau]
    A --> CMS[CMS modules]
```

---

## 2. Admin authentication

- **Login** ([admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php)):
  - Looks up `table_user` where `username = ?` and `hienthi > 0`, then checks the password.
  - On success it stores `active`, `username`, `id`, `quyen`, `token`, `login_session` and `login_token` in `$_SESSION[$login_admin]`. It writes the session hash into `table_user.quyen` and adds a row to `table_user_log`.
  - The session key is `'LoginAdmin'.NN_MSHD` ([config.php](../../libraries/config.php), `login.admin`).
- **Brute-force limit**:
  - `table_user_limit` counts failed logins per IP.
  - After `$config['login']['attempt']` = **5** failures, the IP is locked for `$config['login']['delay']` = **15 minutes** ([config.php](../../libraries/config.php)).
- **Passwords**: `password_hash`. Legacy md5 hashes still work and are rehashed after a successful login (`verify_admin_password` in [class.Functions.php](../../libraries/class/class.Functions.php)).
- **Session check**:
  - `check_login()` in [class.Functions.php](../../libraries/class/class.Functions.php) requires the session token to match `table_user.quyen` and `hienthi > 0`.
  - [requick.php](../../libraries/requick.php) destroys the session after 86,400 s of inactivity or when the session hash no longer matches.
  - A `user_token` mismatch only shows a "someone else is logged in" warning.
- **Logout** (`com=user&act=logout`) clears `table_user.quyen` and `$_SESSION['list_quyen']` ([admin/sources/user.php](../../admin/sources/user.php)).
- **Account lock**: set `hienthi = 0` on the user. A permission group with `hienthi = 0` gives its members **no** permissions.

---

## 3. Permission model

Permissions are enabled by `$config['permission'] = true` in [config-type.php](../../libraries/config-type.php).

```mermaid
erDiagram
    USER }o--o| PERMISSION_GROUP : "id_nhomquyen"
    PERMISSION_GROUP ||--o{ PERMISSION : "ma_nhom_quyen"
    USER {
        int id PK
        varchar username
        int id_nhomquyen
        tinyint hienthi
    }
    PERMISSION_GROUP {
        int id PK
        varchar ten
        tinyint hienthi
    }
    PERMISSION {
        int id PK
        int ma_nhom_quyen
        varchar quyen
    }
```

A user has at most **one** group. A permission is a plain string such as `news_man_tin-tuc` or `daotao_hocvien_import`.

### 3.1 Request gate ([libraries/requick.php](../../libraries/requick.php))

```mermaid
flowchart TD
    R[admin/index.php?com&act&type] --> Q[Load list_quyen from the user's group<br/>if user.hienthi>0 and group.hienthi>0]
    Q --> C{check_permission?<br/>username=='admin' or debug-developer}
    C -- bypass --> OK[Run module]
    C -- enforce --> S{act is saveImages / uploadExcel<br/>or com is user / index / empty?}
    S -- yes --> OK
    S -- no --> N[Required = com_act_type, or com_act if no type<br/>+ aliases for save, cabin, hoadon, xangdau, daotao]
    N --> H{any required permission in list_quyen?}
    H -- no --> D["Bạn không có quyền vào khu vực này"]
    H -- yes --> CSRF[admin_csrf_guard] --> OK
```

**Aliases** in [requick.php](../../libraries/requick.php) let one granted permission cover related actions:

| Request | Accepted permissions |
|---|---|
| `act=save` / `save_xxx` | `com_add[_xxx][_type]` **or** `com_edit[_xxx][_type]`. Plain `save` also accepts `com_capnhat_type`; `save_static` also accepts `com_photo_static_type`; `save_copy` is handled like `save` |
| `com=cabin` | `cabin_man`, `product_man_cabin`; list and course creation: `cabin_add`; uploads: `cabin_upload`, `import_man_cabin` |
| `com=hoadon` | `hoadon_man`, `hoadon_delete`, `hoadon_view`, `xangdau_ketoan_check`, `cabin_man`, `product_man_cabin`, `order_man`; uploads: `hoadon_upload`, `cabin_upload`, `import_man_cabin` |
| `com=xangdau` | Any of `xangdau_man`, `hoadon_man`, `order_man`, `product_man_cabin`, `xangdau_ketoan_check`, `xangdau_view`, `xangdau_import`, `xangdau_duyet`, `xangdau_xoa`, `xangdau_config` |
| `com=daotao` | `daotao_man`, `daotao_upload`, `daotao_import`, `daotao_tracuu`, `product_man_cabin`, or any `daotao_*` permission |

The gate is only the first check. Modules then check permissions per action: `user_permission_denied` ([admin/sources/user.php](../../admin/sources/user.php)), `cabin_permission_denied` ([cabin.php](../../admin/sources/cabin.php)), `hoadon_permission_denied` ([hoadon.php](../../admin/sources/hoadon.php)), `kysathach_permission_denied` ([kysathach.php](../../admin/sources/kysathach.php)), `dt_permission_denied` ([daotao/helpers.php](../../admin/sources/daotao/helpers.php)) and `xd_permission_denied` ([xangdau/permissions.php](../../admin/sources/xangdau/permissions.php)). All of these return "allowed" when `check_permission()` is `false`, which means super admin or developer mode.

> **Observation.** The gate skips `act=uploadExcel` and `act=saveImages`. [admin/sources/import.php](../../admin/sources/import.php), which handles the employee payroll Excel import, has no explicit permission check of its own; only the `type` is checked for `import => true`. A logged-in admin without the matching permission may therefore be able to call `com=import&act=uploadExcel`. The CSRF guard still applies. This should be reviewed; see SECURITY.md.

### 3.2 Menu visibility

`check_access()` in [class.Functions.php](../../libraries/class/class.Functions.php) is called from [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php) to hide menu items the user cannot use. Hiding a menu item is not a security control; the request gate is.

---

## 4. Permission matrix — core admin

| Area | `com` | Typical permission strings |
|---|---|---|
| Admin accounts | `user` | `user_man_admin`, `user_add_admin`, `user_edit_admin`, `user_delete_admin` |
| Members | `user` | `user_man`, `user_add`, `user_edit`, `user_delete` |
| Permission groups | `user` | `user_permission_group`, `user_add_permission_group`, `user_edit_permission_group`, `user_delete_permission_group` |
| News / pages / photos / products | `news`, `static`, `photo`, `product` … | `<com>_<act>_<type>`, e.g. `news_man_tin-tuc`, `static_capnhat_gioi-thieu` |
| Exam sessions | `kysathach` | `kysathach_man`, `kysathach_upload` |
| Cabin schedule | `cabin` | `cabin_man` / `product_man_cabin`; `cabin_add` ("Tạo khóa Cabin") opens the course list and creates a new course, but does not permit editing, deleting, importing or syncing students; uploads `cabin_upload` / `import_man_cabin` |
| General invoices | `hoadon` | `hoadon_man`, `hoadon_view`, `hoadon_delete`, `hoadon_upload` (plus the aliases above) |
| Training | `daotao` | See §5 |
| Fuel cost | `xangdau` | See §6 |

---

## 5. Training (`daotao`) permissions

`dt_p($section, $action)` in [admin/sources/daotao.php](../../admin/sources/daotao.php) returns the list of permission strings that allow an action. Any one of them is enough.

| Permission | Effect |
|---|---|
| `daotao_man` | Full training access. **Only** this permission opens Dashboard, Audit log, Backup / restore, Teacher-portal config and `taichinh approve` (`$DT_MAN` guard) |
| `daotao_<sec>_<action>` | One action in one section |
| `daotao_<sec>` (legacy) | Every action in the section except `import` |
| `daotao_tracuu` | `view` + `export` in every section |
| `daotao_import` / `daotao_upload` | `view` + `import` in every section |
| `product_man_cabin` | Opens the `cabinkq` section only |

Sections and their actions, as defined in [permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php):

| Section | Label (VI) | view | edit | delete | import | export | other |
|---|---|:-:|:-:|:-:|:-:|:-:|---|
| `khoa` | Khóa đào tạo | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `hocvien` | Học viên | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `xe` | Xe tập lái | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `giaovien` | Giáo viên | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `lythuyet` | Lý thuyết & Mô phỏng | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `cabinkq` | Cabin (kết quả) | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `hinh` | Thực hành hình | ✓ | ✓ | ✓ | | ✓ | |
| `dat` | DAT (trên đường) | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `tonghop` | Tổng hợp | ✓ | | | | ✓ | |
| `kythi` | Ngày kiểm tra | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `lichon` | Lịch ôn sát hạch | ✓ | ✓ | ✓ | | ✓ | |
| `ketqua` | Kết quả đào tạo | ✓ | | | ✓ | ✓ | |
| `htkh` | Số giấy HTKH | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `sathach` | Kết quả sát hạch | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `thongke` | Thống kê hồ sơ | ✓ | | | | ✓ | |
| `luutru` | Lưu trữ giáo vụ | ✓ | | ✓ | ✓ | | |
| `taichinh` | Học phí, tạm ứng, thanh toán | ✓ | | | | ✓ | `tamung`, `thanhtoan`, `change`, `cauhinh`; `approve` = `daotao_man` only |

Extra admin-only guards:
- `dt_admin_guard()` → `dt_is_admin()` (super admin or developer). It protects `importUndo` and `crudDeleteAll` (bulk delete-all).

---

## 6. Fuel (`xangdau`) permissions

Defined in [admin/sources/xangdau/permissions.php](../../admin/sources/xangdau/permissions.php).

| Capability | Granted by |
|---|---|
| Enter the module | Any one of the 10 `xangdau` permissions in §3.1 |
| **Full manage** | `xangdau_man`, `hoadon_man`, `order_man` or `product_man_cabin` |
| View pages | Any module permission |
| Import invoices / students | Full manage, `xangdau_ketoan_check` (accountant) or `xangdau_import` |
| Accountant check ("Kiểm tra") | `xangdau_ketoan_check` or `xangdau_duyet` |
| Approve / pay ("Duyệt") | Full manage or `xangdau_duyet` |
| Delete | Full manage or `xangdau_xoa` |
| Configuration (rates, quotas) | Full manage, `xangdau_ketoan_check` or `xangdau_config` |
| Export settlement per teacher | Needs approve or check rights |

`xd_is_ketoan_only()` detects accountant-only accounts so the UI can show the check step without approve or delete buttons. This matches the role description in [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md) §2: accountants can import, view, check and export, but cannot approve, delete or configure.

---

## 7. Teacher portal (`/cong-giao-vien`)

The page is [sources/cong_giaovien.php](../../sources/cong_giaovien.php); authentication is in [libraries/daotao_gv_auth.php](../../libraries/daotao_gv_auth.php).

- **Login**: CCCD + password checked against `table_dt_giaovien.matkhau` (bcrypt). Legacy md5 hashes are rehashed on login.
- **Throttling**: `table_dt_gv_attempt` allows at most 5 failures per CCCD or 20 per IP within 900 s, then locks.
- **Session**: `$_SESSION['dt_gv']` holds `id`, `cccd`, `hoten`, `gv_key` and `must_change`.
  - `must_change` is set while the password still equals the CCCD.
  - The teacher must then change it before saving yard hours, logging repairs or booking review slots.
- **Self reset**: requires a matching date of birth and phone number. New passwords need at least 8 characters and must not equal the CCCD.
- **Actions**: login, resetpass, logout, changepass, savehinh, addXeSuachua, updateXeSuachuaStatus, deleteXeSuachua, loDangky, loHuy.
  - All actions except login and resetpass require the `dt_csrf` token.
- **Data scope**: the teacher's own students (by `gv_key`), vehicles, repair log, payslip and review-schedule bookings. The payslip comes from `table_nhanvien_luong`, sheets `GVTH` / `CTV`.
- **Admin control**: `daotao_man` → Training → "Cấu hình cổng GV" toggles show_lythuyet, show_cabin, show_hinh, show_dat, show_ketluan, show_sathach, show_detail and allow_hinh_input. Admins can reset a teacher's password back to the CCCD (`dt_giaovien_reset_pass` in [daotao/giaovien.php](../../admin/sources/daotao/giaovien.php)); new teachers also start with the CCCD as password, which triggers `must_change`.

---

## 8. Members (`table_member`)

The page is [sources/user.php](../../sources/user.php), reached through the route `account/<action>` in [router.php](../../libraries/router.php).

- Actions: `dang-nhap`, `dang-ky`, `quen-mat-khau`, `kich-hoat`, `thong-tin`, `dang-xuat`.
- Passwords are stored as plain `md5`. Login requires `hienthi > 0`, so an account must be activated by email code (`maxacnhan`) or by an admin.
- `checkLogin()` in [class.Functions.php](../../libraries/class/class.Functions.php) validates `login_member_id` and `login_session` from the session or cookie.
- Admins manage members through `com=user&act=man` (`user_man` …).

---

## 9. Anonymous public lookups

| Route | Handler | Input | Protection |
|---|---|---|---|
| `tra-cuu-thong-tin`, `tra-cuu-qr-thanh-toan` | [sources/tracuu.php](../../sources/tracuu.php) → [ajax/tracuu.php](../../ajax/tracuu.php) | CCCD | `rate_limit` key `tracuu_cccd`: 30 misses / 600 s |
| `tra-cuu-nhan-vien` | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | Lookup code `ma_tra_cuu` | `rate_limit` key `tracuu_nhanvien`: 10 / 900 s. Changing the code needs a session `lookup_token` |
| `tra-cuu-qua-trinh-hoc` | [ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php) | CCCD (at least 9 digits) | No rate limit found |
| `tra-cuu-xang-dau` | [ajax/tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) | Teacher CCCD or `ma_tra_cuu` | No rate limit found |
| `dang-ky-hoc-cabin` | [ajax/cabin_dangky.php](../../ajax/cabin_dangky.php) | Cabin course + CCCD | Booking uses `SELECT … FOR UPDATE`; no rate limit found |
| QR image | [ajax/qr_image.php](../../ajax/qr_image.php) | Product `id` | None found |

The rate limiter is file-based ([libraries/rate_limit.php](../../libraries/rate_limit.php)). Possession of a CCCD is the only credential for several lookups; see SECURITY.md.

---

## 10. How to grant permissions in the UI

1. Sign in as `admin`, or as an account that has `user_*_permission_group` / `user_edit_admin`.
2. **Option A — shared group**: open *Người dùng → Nhóm quyền* (`com=user&act=permission_group`). Add or edit a group, tick the permission cards ([permission_group_tpl.php](../../admin/templates/user/admin/permission_group_tpl.php)) and save. `save_permission_group` deletes the group's existing rows in `table_permission` and inserts the ticked `dataQuyen[]` values.
3. Open *Tài khoản admin* (`com=user&act=man_admin`), edit the account and choose the group under **Nhóm quyền**.
4. **Option B — per-account permissions**: the account form embeds the same permission cards ([man_admin/item_add_tpl.php](../../admin/templates/user/man_admin/item_add_tpl.php)). Saving them needs `user_edit_permission_group`.
   - `user_save_own_permissions()` creates a private group "Quyền - <username>" if the account has no group or shares one with other users, then writes the ticked permissions.
5. The new permissions apply on the account's next request, because `list_quyen` is reloaded on every admin request in [requick.php](../../libraries/requick.php).
6. Deleting a group sets `id_nhomquyen = 0` for its users, which leaves them with no permissions.

Shortcut presets in the cards: **Quản trị đào tạo** = `daotao_man`; **Tra cứu mọi mục** = `daotao_tracuu`; xangdau "Kế toán" = `xangdau_ketoan_check`.
