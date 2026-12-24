# Database

This page describes the MySQL/MariaDB schema used by the public site, the admin CMS, the training module (`daotao`), the fuel module (`xangdau`) and the payroll, cabin and invoice features. It is based on the dump [daotaola6686_db.sql](../../daotaola6686_db.sql), the `migration_*.sql` files, [scripts/backfill_payroll_employee.sql](../../scripts/backfill_payroll_employee.sql) and the `CREATE TABLE IF NOT EXISTS` / `ALTER TABLE` statements that run inside PHP code.

> **Personal data warning.** The dump has real personal data: names, ID numbers (CCCD), phone numbers and password hashes. Never copy rows from it into tickets, docs or test fixtures. Sensitive columns are marked 🔒 below.

Related docs: ARCHITECTURE.md, SECURITY.md, ROLES.md, INSIGHTS_GRAPH.md.

---

## 1. Connection, prefix and charset

| Item | Value | Source |
|---|---|---|
| Database name | Env `MYSQLDATABASE`, default `daotaola6686_db` | [libraries/config.php](../../libraries/config.php) |
| Table prefix | `table_`; queries write `#_name` and the database layer replaces `#_` with the prefix | [config.php](../../libraries/config.php), [class.PDODb.php](../../libraries/class/class.PDODb.php) (`rawQuery`) |
| Prefix in `insert` / `update` | The prefix is added automatically: `$d->insert('xd_hoadon', …)` writes to `table_xd_hoadon` | [class.PDODb.php](../../libraries/class/class.PDODb.php) |
| Connection charset | `utf8` in config; the dump runs `SET NAMES utf8mb4` | [config.php](../../libraries/config.php), dump header |
| Charset of dump tables | `utf8mb3` / `utf8mb3_unicode_ci`, InnoDB | [daotaola6686_db.sql](../../daotaola6686_db.sql) |
| Charset of new tables | `utf8mb4` (migrations and runtime DDL) | migration files, `schema.php` files |
| Database created by `start.sh` | `utf8mb4` / `utf8mb4_unicode_ci` | [start.sh](../../start.sh) |

The dump header says phpMyAdmin, MySQL 8.0.35 and PHP 7.4.33. Production runs MariaDB 10.11 (Debian bookworm image on Fly.io). Local docker-compose uses `mysql:8.0`.

Some runtime DDL uses the literal name `table_…` instead of `#_…`, for example in [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) and [libraries/import_kit.php](../../libraries/import_kit.php). Changing the prefix in config would break these modules.

---

## 2. How the schema is created and migrated

```mermaid
flowchart TD
    A[start.sh boots container] --> B{MYSQLHOST is external?}
    B -- yes --> W[wait for mysqladmin ping] --> APP[start Apache]
    B -- no --> C[start local mysqld + mariadb-upgrade]
    C --> D[create DB utf8mb4 + user]
    D --> E{schema has fewer than 5 tables?}
    E -- yes --> F[import daotaola6686_db.sql] --> G[import migration_kysathach.sql] --> APP
    E -- no --> APP
    APP --> R[First request to a module runs its idempotent DDL]
    R --> R1[dt_ensure_tables - daotao/schema.php]
    R --> R2[xd ensure functions - xangdau/schema.php]
    R --> R3[hoadon, cabin, lichon_lib, xe_suachua_lib, payroll_monthly, import_kit, daotao_gv_auth]
```

- [start.sh](../../start.sh) imports only the dump and `migration_kysathach.sql`. Errors are hidden (`2>/dev/null || true`).
- The other SQL files are **not** run by `start.sh`: [migration_cabin.sql](../../migration_cabin.sql), [migration_daotao.sql](../../migration_daotao.sql), [migration_hoadon.sql](../../migration_hoadon.sql), [migration_payroll_employee.sql](../../migration_payroll_employee.sql) and [migration_xangdau.sql](../../migration_xangdau.sql).
  - PHP creates the daotao, xangdau and hoadon tables again at runtime, so those modules work without the SQL files.
  - Only the SQL files create `table_cabin_khoahoc`, `table_cabin_dangky`, the payroll columns on `table_product` and `table_payroll_config`. [admin/sources/cabin.php](../../admin/sources/cabin.php) only adds `han_dangky`.
  - [scripts/rollout_payroll_employee_v2.sh](../../scripts/rollout_payroll_employee_v2.sh) backs up `table_product` with mysqldump, then applies `migration_payroll_employee.sql` and `scripts/backfill_payroll_employee.sql` through `docker compose exec`. How the remaining SQL files (cabin, hoadon) are applied on Fly.io production is **not determined**.
- **Versioned runtime migrations (daotao).** `dt_ensure_tables()` in [daotao/schema.php](../../admin/sources/daotao/schema.php) runs on each admin request through `dt_guard()` and is cached per request. One-time changes are recorded in `table_dt_migration (mkey)` by `dt_migration_applied` / `dt_migration_mark` in [daotao/ops.php](../../admin/sources/daotao/ops.php). Recorded keys include:
  - `gv_ext_cols_v1`, `hinh_override_v1`, `xe_gv_lifecycle_v1`, `gv_commitment_v1`, `xe_ghichu_v1`, `xe_bosung_v1`
  - `sathach_gv_v1`, `sathach_noidung_v1`, `sh_import_stamp_v1`, `sh_roster_link_v1`
  - `htkh_capgiay_v1`, `htkh_chucdanh_v1`, `htkh_hangce_v1`, `htkh_soquyetdinh_v1`
  - `lythuyet_capnhat_v1`, `update8_v1`, `kythi_ttsh_v1`
- **Xangdau.** `xd_ensure_column()` / `xd_ensure_index()` in [xangdau/schema.php](../../admin/sources/xangdau/schema.php) add a column or index only if it is missing.
- **Payroll backfill.** [scripts/backfill_payroll_employee.sql](../../scripts/backfill_payroll_employee.sql) sets `ma_tra_cuu = 'NV-<id>'` for `type='nhan-vien'` and copies `options2` JSON `$.detail.*` into the `payroll_*` columns.

---

## 3. Column conventions

| Column | Meaning |
|---|---|
| `id` | Auto-increment primary key |
| `hienthi` | Visible / active flag (1 = shown). Also used to enable or disable users and permission groups |
| `noibat` | Featured flag |
| `stt` | Manual sort order |
| `type` | Sub-type of a shared table (`table_product`, `table_news`, `table_photo`, `table_static`); declared in [libraries/type/](../../libraries/type/) |
| `tenvi` / `tenen`, `motavi`, `noidungvi`, `tenkhongdauvi` | Language-suffixed fields: name, summary, body, URL slug |
| `options`, `options2` | JSON blobs, for example image size cache or payroll detail |
| `ngaytao` / `ngaysua` | Created / updated time as a Unix timestamp `INT` |
| `user_tao`, `nguoi_nhap` | Username that created / imported the row |
| `cccd` | National ID number, used as the natural join key between modules 🔒 |
| `gv_key` | Normalized teacher key, built from the teacher **name**; links teachers across daotao and xangdau |
| `id_khoa`, `id_ky`, `id_bangke`, … | Logical references. **No foreign keys are declared**; joins are by convention |

---

## 4. Tables by domain

### 4.1 Core CMS (from the dump)

| Table | Purpose |
|---|---|
| `table_setting`, `table_seo`, `table_seopage`, `table_lang` | Site settings (JSON `options`), SEO meta and language strings |
| `table_news`, `table_news_list`, `table_news_cat`, `table_news_item`, `table_news_sub` | Articles grouped by `type` (tin-tuc, dao-tao, chieu-sinh-dao-tao, tai-lieu, chinh-sach) and their categories |
| `table_static` | Static pages (gioi-thieu, lien-he …) |
| `table_photo`, `table_gallery` | Logos, banners, slides and image galleries |
| `table_product`, `_list`, `_cat`, `_item`, `_sub`, `_brand`, `_mau`, `_size` | Product tables inherited from the CMS template; `table_product` is reused for several records (see 4.2) |
| `table_tags`, `table_contact`, `table_newsletter`, `table_status` | Tags, contact form messages, newsletter sign-ups, order status labels |
| `table_order`, `table_order_detail` | Shop orders inherited from the template; current use is not determined |
| `table_city`, `table_district`, `table_wards`, `table_street` | Address lookups |
| `table_counter`, `table_user_online` | Visitor statistics (IP 🔒) |
| `table_pushonesignal`, `table_excel` | OneSignal push records and an Excel scratch table |
| `table_user` | Admin accounts: `username`, `password` 🔒, `quyen` (session token), `user_token` 🔒, `id_nhomquyen`, `hienthi` |
| `table_user_limit` | Login throttling per IP: `login_ip`, `login_attempts`, `attempt_time`, `locked_time` |
| `table_user_log` | Admin login log: `id_user`, `ip` 🔒, `timelog`, `user_agent` |
| `table_permission_group`, `table_permission` | Permission groups and their permission strings (`ma_nhom_quyen`, `quyen`); see ROLES.md |
| `table_member` | Public site members: `username`, `password` 🔒 (md5), `email`, `dienthoai` 🔒, `login_session` 🔒, `maxacnhan` 🔒 |

### 4.2 `table_product` reused by `type`

Types are declared in [config-type-product.php](../../libraries/type/config-type-product.php).

| `type` | Business record | Extra columns used |
|---|---|---|
| `gplx` | Driving licence record for the public lookup | `cccd` 🔒, `ngaysinh`, `gplx`, `hang`, `khoa`, `id_kysathach` |
| `gxn` | Confirmation certificate | `cccd` 🔒, `gxn` |
| `qr` | Payment QR code | `photo`, `gia`, `options2` |
| `nhan-vien` | Employee payroll record | `ma_tra_cuu`, about 30 `payroll_*` columns (salary 🔒, `payroll_dien_thoai` 🔒), index `idx_product_type_ma_tra_cuu (type, ma_tra_cuu)` |
| `cabin` | Cabin-simulator student | `cccd` 🔒, `id_cabin_khoahoc` |

### 4.3 Training (`dt_*`, created by [daotao/schema.php](../../admin/sources/daotao/schema.php) and libraries)

| Table | Purpose / key columns |
|---|---|
| `table_dt_khoa` | Course: `ma_khoa` (unique), `ten_khoa`, `hang`, `ngay_khaigiang`, `ngay_manhoa`, `he_daotao` |
| `table_dt_hocvien` | Student in a course: `id_khoa`, `ma_hv`, `cccd` 🔒, `hoten`, `gv_key`, `hoc_phi_da_dong`, `hoc_phi_con_thieu`, `sdt` 🔒 and `bien_so` (phone and training vehicle from the BC1 import, shown on the teacher portal; migration `hocvien_contact_v1`); unique (`id_khoa`, `cccd`) |
| `table_dt_giaovien` | Teacher: `cccd` 🔒 (unique), `gv_key`, `sdt` 🔒, `matkhau` 🔒 (teacher portal password), licence and qualification columns |
| `table_dt_xe` | Training vehicle: `bien_so` (unique), `gv_key`, registration and lifecycle columns |
| `table_dt_xe_thue` | Teacher vehicle booking ([xe_thue_lib.php](../../libraries/xe_thue_lib.php), auto-created): `id_xe`, `gv_key`, `gv_hoten`, `ngay`, `gio_tu`, `gio_den`, `id_khoa`, `hv_cccd`, `hv_hoten`, `ghi_chu`, `trang_thai` (`dang_ky` / `huy`), `nguoi_huy`. No two active bookings may overlap on the same vehicle and date; the learner must belong to the teacher and course |
| `table_dt_xe_gan` | Vehicle ↔ teacher assignment for bookings (auto-created): `id_xe`, `gv_key`, `gv_hoten`, `ngaytao`; unique (`id_xe`, `gv_key`). A teacher can book only assigned vehicles |
| `table_dt_gia_xd_ngay` | Daily fuel price ([gia_xd_ngay.php](../../admin/sources/daotao/gia_xd_ngay.php), auto-created): `ngay` (PK), `gia_xang`, `gia_dau`, `nguoi_nhap`. Payments use the average of the entered days from course start to end |
| `table_dt_xe_suachua` | Vehicle repair log ([xe_suachua_lib.php](../../libraries/xe_suachua_lib.php)): `id_xe`, `trang_thai`, `chi_phi`, `anh_minh_chung` (JSON) |
| `table_dt_lythuyet`, `table_dt_mophong` | Theory subjects and simulator progress per (`id_khoa`, `cccd`). For the online LT export, progress is weighted hours from `dt_lythuyet_parts()`; per-course splits are in `table_dt_setting` key `lt_parts_<id_khoa>`. `xet_diem_kt` = 1 marks rows imported under the score rule (Điểm kiểm tra ≥ 5, migration `lythuyet_xet_diem_v1`); 0 = legacy progress-only rows |
| `table_dt_cabin_kq` | Cabin results |
| `table_dt_thuchanh_hinh` | Yard practice hours and km, `dat_override` |
| `table_dt_dat_phien`, `table_dt_dat_override` | DAT on-road sessions (`ma_phien`, `gio_thuchanh`, `km`, `bien_so`) and manual pass flags |
| `table_dt_ky_thi`, `table_dt_ky_thi_hv` | Internal test dates and their roster with LT / MP / yard / road scores and `ket_luan` |
| `table_dt_htkh` | Course-completion certificate: `so_giay`, `so_quyet_dinh`, `hang_giay`, `hang_ce`, `nguoi_ky`, `chuc_danh` |
| `table_dt_sh_ky` | Licensing-exam session: `ten`, `ngay`, `loai`, `ngay_import` |
| `table_dt_sat_hach` | Licensing-exam result; unique (`id_khoa`, `cccd`, `id_ky`) |
| `table_dt_sh_import_row` | Staged rows from exam-result imports: `file_hash`, `raw_json`, `trang_thai` (default `pending`), `id_hocvien` |
| `table_dt_taichinh` | Tuition, advances and payments: `id_hocvien`, `loai`, `so_tien`, `request_key`; unique (`id_hocvien`, `request_key`) |
| `table_dt_lo_dot`, `_lo_ngay`, `_lo_dangky`, `_lo_lich` | Review-practice schedule ("lịch ôn"): batches, days, teacher bookings (`gv_sdt` 🔒) and slots ([lichon_lib.php](../../libraries/lichon_lib.php)) |
| `table_dt_luutru_giaovu` | Academic-office archive; the file is stored in a `LONGBLOB` column `file_data` |
| `table_dt_import_log`, `table_dt_audit`, `table_dt_gv_log` | Import log, admin audit trail (`user`, `ip` 🔒) and teacher-portal activity log |
| `table_dt_setting` | Key/value settings; `cong_gv` holds the teacher-portal JSON config |
| `table_dt_migration` | Applied runtime migration keys |
| `table_dt_gv_attempt` | Teacher login throttling: `akey` (sha256), `fails`, `locked_until` ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) |

```mermaid
erDiagram
    DT_KHOA ||--o{ DT_HOCVIEN : "id_khoa"
    DT_GIAOVIEN ||--o{ DT_HOCVIEN : "gv_key"
    DT_GIAOVIEN ||--o{ DT_XE : "gv_key"
    DT_XE ||--o{ DT_XE_SUACHUA : "id_xe"
    DT_HOCVIEN ||--o{ DT_LYTHUYET : "id_khoa+cccd"
    DT_HOCVIEN ||--o| DT_MOPHONG : "id_khoa+cccd"
    DT_HOCVIEN ||--o| DT_CABIN_KQ : "id_khoa+cccd"
    DT_HOCVIEN ||--o| DT_THUCHANH_HINH : "id_khoa+cccd"
    DT_HOCVIEN ||--o{ DT_DAT_PHIEN : "cccd / ma_hv"
    DT_HOCVIEN ||--o| DT_DAT_OVERRIDE : "id_khoa+cccd"
    DT_KY_THI ||--o{ DT_KY_THI_HV : "id_ky"
    DT_HOCVIEN ||--o{ DT_KY_THI_HV : "id_khoa+cccd"
    DT_HOCVIEN ||--o| DT_HTKH : "id_khoa+cccd"
    DT_SH_KY ||--o{ DT_SAT_HACH : "id_ky"
    DT_HOCVIEN ||--o{ DT_SAT_HACH : "id_khoa+cccd"
    DT_SH_IMPORT_ROW }o--o| DT_HOCVIEN : "id_hocvien"
    DT_HOCVIEN ||--o{ DT_TAICHINH : "id_hocvien"
    DT_LO_DOT ||--o{ DT_LO_NGAY : "id_dot"
    DT_LO_DOT ||--o{ DT_LO_DANGKY : "id_dot"
    DT_LO_NGAY ||--o{ DT_LO_LICH : "id_ngay"
    DT_LO_DANGKY ||--o{ DT_LO_LICH : "id_dangky"
    DT_GIAOVIEN ||--o{ DT_LO_DANGKY : "id_gv"
    DT_KHOA {
        int id PK
        varchar ma_khoa UK
        varchar hang
    }
    DT_HOCVIEN {
        int id PK
        int id_khoa
        varchar cccd
        varchar gv_key
    }
    DT_GIAOVIEN {
        int id PK
        varchar cccd UK
        varchar gv_key
        varchar matkhau
    }
```

### 4.4 Fuel cost (`xd_*`, created by [xangdau/schema.php](../../admin/sources/xangdau/schema.php))

| Table | Purpose / key columns |
|---|---|
| `table_xd_config` | `config_key` / `config_value`; seeds include `xd_dinh_muc`, `xd_muc_bt`, `xd_muc_ck`, `xd_muc_dat` |
| `table_xd_hoadon` | Fuel invoice per teacher: `ma_hoa_don`, `ngay_hoa_don`, `tong_tien`, `gv_key`, `bien_so`, `hop_le`, `ke_toan_kiem_tra`, `ngay_kiem_tra`, `quan_ly_duyet`, `da_quyettoan`, `ngay_thanh_toan`, `id_bangke`. Unique (`ma_hoa_don`, `ngay_hoa_don`, `gv_key`) |
| `table_xd_hocvien` | Student counted for a teacher's fuel allowance: `cccd` 🔒 (unique), `nhom` (BT/CK/DAT), `khoa`, `gv_key`, `dinh_muc`, `dinh_muc_ca_nhan`, `so_tien_thanh_toan`, `ngay_thanh_toan`, `id_bangke`, review flags, six source-money columns (`hoc_phi` … `thanh_toan_luong_nguon`), `ngay_nop_ho_so` |
| `table_xd_bangke` | Settlement statement: `ngay_lap`, `ky`, `tong_hocvien`, `tong_tien` |
| `table_xd_ce_hocvien`, `table_xd_ce_hoadon` | Separate CE-class roster and invoices per course (`id_khoa`) |
| `table_xd_dot_mo` | Payment dates opened for teachers to review in the portal (PK `ngay_thanh_toan`) |
| `table_xd_khoa_merge` | Log of course-merge and undo operations ([xangdau/khoa.php](../../admin/sources/xangdau/khoa.php)) |

```mermaid
erDiagram
    XD_BANGKE ||--o{ XD_HOADON : "id_bangke"
    XD_BANGKE ||--o{ XD_HOCVIEN : "id_bangke"
    XD_HOADON }o--|| TEACHER : "gv_key"
    XD_HOCVIEN }o--|| TEACHER : "gv_key"
    XD_HOCVIEN }o--o| DT_HOCVIEN : "cccd (DAT sync)"
    XD_CE_HOCVIEN }o--|| DT_KHOA : "id_khoa"
    XD_CE_HOADON }o--|| DT_KHOA : "id_khoa"
    XD_DOT_MO ||--o{ XD_HOCVIEN : "ngay_thanh_toan"
    XD_HOADON {
        int id PK
        varchar ma_hoa_don
        date ngay_hoa_don
        decimal tong_tien
        tinyint hop_le
        tinyint da_quyettoan
    }
    XD_HOCVIEN {
        int id PK
        varchar cccd UK
        varchar nhom
        decimal so_tien_thanh_toan
        date ngay_thanh_toan
    }
```

`TEACHER` is not a table. It stands for the `gv_key` string shared with `table_dt_giaovien.gv_key`.

### 4.5 Other feature tables

| Table | Created by | Purpose |
|---|---|---|
| `table_kysathach` | [migration_kysathach.sql](../../migration_kysathach.sql) | Public exam sessions (`ngay_sathach`, `ten_viettat`, `loai_sathach`); `table_product.id_kysathach` points here |
| `table_cabin_khoahoc` | [migration_cabin.sql](../../migration_cabin.sql) | Cabin course: dates, `suc_chua_ca` (seats per slot), `han_dangky`, `dt_khoa_ids` (JSON list of linked Training course ids; their students are synced into the cabin roster) |
| `table_cabin_dangky` | [migration_cabin.sql](../../migration_cabin.sql) | Slot booking: `id_khoahoc`, `id_hocvien` (product id), `cccd` 🔒, `ngay_hoc`, `ca`; unique (`id_khoahoc`, `id_hocvien`, `ngay_hoc`, `ca`) |
| `table_hoadon` | [hoadon.php](../../admin/sources/hoadon.php) / [migration_hoadon.sql](../../migration_hoadon.sql) | General invoices: `ma_so_hoa_don` (unique), `ho_ten_nguoi_mua`, `tong_tien`, `thong_tin_hoa_don` |
| `table_payroll_config` | [migration_payroll_employee.sql](../../migration_payroll_employee.sql) | Payroll rates: `payroll_rate_td`, `_ss`, `_c1`, `_ce` |
| `table_nhanvien_luong` | [payroll_monthly.php](../../libraries/payroll_monthly.php) | Monthly payslip: `id_product`, `thang` (`YYYY-MM`), `sheet`, `cccd` 🔒, `du_lieu` (JSON, salary 🔒); unique (`cccd`, `thang`) |
| `table_import_history` | [import_kit.php](../../libraries/import_kit.php) | Generic import history with undo: counts, `errors`, `backup`, `ids`, `undone_at` |

---

## 5. Sensitive columns 🔒

| Category | Columns |
|---|---|
| Passwords / secrets | `table_user.password`, `table_user.user_token`, `table_user.quyen` (session token), `table_member.password`, `login_session`, `maxacnhan`, `table_dt_giaovien.matkhau` |
| National ID (CCCD) | `cccd` in `table_product`, `dt_*`, `xd_*`, `cabin_dangky`, `nhanvien_luong`; `gv_cccd` |
| Phone | `dienthoai`, `sdt`, `gv_sdt`, `payroll_dien_thoai` |
| Salary | `payroll_*`, `table_nhanvien_luong.du_lieu` |
| IP / user agent | `table_user_log`, `table_user_limit`, `table_counter`, `table_dt_audit`, `table_ops_audit` |
| Documents | `table_dt_luutru_giaovu.file_data` |

Admin passwords use `password_hash`. Legacy md5 hashes are still accepted and are rehashed after a successful login. Teacher portal passwords are bcrypt, with legacy md5 rehashed. Member passwords are plain `md5` ([sources/user.php](../../sources/user.php)). See SECURITY.md.

---

## 6. Backup and restore

### Training module
- [daotao/ops.php](../../admin/sources/daotao/ops.php) `dt_backup_tables($tables, $tag)` runs before imports and destructive actions.
  - It writes a PHP-generated `INSERT` dump to `backups/dt_<tag>_<YmdHis>.sql`. BLOBs are encoded with `FROM_BASE64`.
  - Only tables on the whitelist in `dt_backup_tables_list()` are dumped: dt_khoa, dt_hocvien, dt_xe, dt_xe_suachua, dt_giaovien, dt_lythuyet, dt_mophong, dt_cabin_kq, dt_dat_phien, dt_dat_override, dt_thuchanh_hinh, dt_ky_thi_hv, dt_sat_hach, dt_sh_ky, dt_taichinh, dt_sh_import_row, dt_htkh, dt_luutru_giaovu.
  - `dt_backup_prune` keeps the newest 30 regular files plus, separately, the newest 10 `pre_restore` / `pre_undo_restore` snapshots, so imports cannot push out the snapshot that "Hoàn tác" needs. `$GLOBALS['dt_backup_keep'] = 0` disables pruning (tests).
- The admin "Backup" page (`dt_backup_page`) lists the files and offers download and restore.
  - `dt_backup_safe_path` blocks path traversal.
  - `dt_backup_restore` checks the file against the whitelist and first saves a `pre_restore` snapshot. It then deletes and re-inserts the rows in a transaction and writes an entry to `table_dt_audit`.
  - Manual restore entries record the exact pre-restore snapshot. The audit page uses it to undo only the newest restore, once, while the snapshot is still available. The undo takes another snapshot and records `restore_undo` in the same transaction as the restored rows.

### Fuel module
- `xd_backup_table_json` in [xangdau/helpers.php](../../admin/sources/xangdau/helpers.php) writes a JSON dump of `xd_hocvien` / `xd_hoadon` to `backups/xd_<tag>_*.json` with file mode 600.
  - It runs before imports (tags `imp_hoadon`, `imp_hocvien`, `imp_hocvien_bc1`), bulk deletes (`all_hoadon`, `all_hocvien`, `gv`) and undo (`pre_undo`). Callers are in [hoadon_import.php](../../admin/sources/xangdau/hoadon_import.php), [hocvien_crud.php](../../admin/sources/xangdau/hocvien_crud.php) and [xangdau/import_kit.php](../../admin/sources/xangdau/import_kit.php).
  - Only `imp_*` and `pre_undo` snapshots are pruned, keeping the 20 newest per tag. Delete snapshots are not pruned.
  - The module also uses the shared ops backup below; the JSON dumps and import undo stay as they are.

### Cabin, invoices, exam sessions, fuel (shared ops)
- [ops/common.php](../../admin/sources/ops/common.php) gives each scope an audit log, SQL backups, restore and restore-undo, mirroring the training module. Scopes and their tables (`ops_scopes()`):
  - `cabin`: `cabin_khoahoc`, `cabin_dangky`, `product` rows with `type = 'cabin'`.
  - `hoadon`: `hoadon`.
  - `kysathach`: `kysathach`, `product` rows with `id_kysathach > 0` (QR images deleted from disk are not restored).
  - `xangdau`: all `xd_*` tables.
- `table_ops_audit` (`scope`, `action`, `entity`, `affected`, `detail`, `user`, `ip` 🔒, `ngaytao`) is created on first use.
- Each router calls `ops_track($scope, $act)` after its permission check. Write acts listed in `ops_track_map()` are logged with ids and the uploaded file name; delete, import, approve and payment acts back up first and link the file in the entry. Import previews are not logged.
- Files are `backups/ops_<scope>_<tag>_<YmdHis>[_hex].sql`. `ops_backup_safe_path` only accepts files of the same scope. Restore deletes and reloads only the scope's rows (the `WHERE` filter keeps other `table_product` types untouched). Because `table_product` is MyISAM, a failed restore reloads the pre-restore snapshot instead of relying on rollback.
- Retention: 30 regular files plus 10 `pre_restore` / `pre_undo_restore` snapshots per scope (`$GLOBALS['ops_backup_keep']`, `$GLOBALS['ops_backup_keep_restore']`; keep `0` disables pruning).
- Routes `audit`, `backup`, `backupDownload` (GET) and `backupCreate`, `backupRestore`, `auditUndoRestore` (POST + CSRF) are admin-only. Test: `scripts/regression_ops_backup.php --local-db`.

### Generic imports
- [libraries/import_kit.php](../../libraries/import_kit.php) stores private backups under `backups/<sub>` and records them in `table_import_history`. The root [.htaccess](../../.htaccess) blocks web access to `backups/`, `scripts/`, `openspec/` and `logs/` (`RewriteRule … [F]`).

### Manual snapshots
- The repo already contains `backups/table_product_before_cabin_*.sql` and `backups/table_product_before_payroll_v2_*.sql`.

A full database backup (mysqldump or Fly volume snapshot) is outside the application. See INFRASTRUCTURE.md.
