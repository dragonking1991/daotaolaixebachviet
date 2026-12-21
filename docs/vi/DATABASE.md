<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/DATABASE.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Cơ sở dữ liệu

Trang này mô tả schema MySQL/MariaDB dùng cho site công khai, CMS quản trị, module đào tạo (`daotao`), module xăng dầu (`xangdau`) và các tính năng bảng lương, cabin, hóa đơn. Nội dung dựa trên file dump [daotaola6686_db.sql](../../daotaola6686_db.sql), các file `migration_*.sql`, [scripts/backfill_payroll_employee.sql](../../scripts/backfill_payroll_employee.sql) và các câu lệnh `CREATE TABLE IF NOT EXISTS` / `ALTER TABLE` chạy bên trong code PHP.

> **Cảnh báo dữ liệu cá nhân.** File dump chứa dữ liệu cá nhân thật: họ tên, số căn cước (CCCD), số điện thoại và hash mật khẩu. Không bao giờ sao chép các dòng từ đó vào ticket, tài liệu hay fixture kiểm thử. Các cột nhạy cảm được đánh dấu 🔒 bên dưới.

Tài liệu liên quan: ARCHITECTURE.md, SECURITY.md, ROLES.md, INSIGHTS_GRAPH.md.

---

## 1. Kết nối, prefix và charset

| Mục | Giá trị | Nguồn |
|---|---|---|
| Tên database | Biến môi trường `MYSQLDATABASE`, mặc định `daotaola6686_db` | [libraries/config.php](../../libraries/config.php) |
| Prefix bảng | `table_`; câu truy vấn viết `#_name` và tầng database thay `#_` bằng prefix | [config.php](../../libraries/config.php), [class.PDODb.php](../../libraries/class/class.PDODb.php) (`rawQuery`) |
| Prefix trong `insert` / `update` | Prefix được thêm tự động: `$d->insert('xd_hoadon', …)` ghi vào `table_xd_hoadon` | [class.PDODb.php](../../libraries/class/class.PDODb.php) |
| Charset kết nối | `utf8` trong config; file dump chạy `SET NAMES utf8mb4` | [config.php](../../libraries/config.php), phần đầu dump |
| Charset các bảng trong dump | `utf8mb3` / `utf8mb3_unicode_ci`, InnoDB | [daotaola6686_db.sql](../../daotaola6686_db.sql) |
| Charset các bảng mới | `utf8mb4` (migration và DDL lúc chạy) | các file migration, các file `schema.php` |
| Database do `start.sh` tạo | `utf8mb4` / `utf8mb4_unicode_ci` | [start.sh](../../start.sh) |

Phần đầu file dump ghi phpMyAdmin, MySQL 8.0.35 và PHP 7.4.33. Production chạy MariaDB 10.11 (image Debian bookworm trên Fly.io). docker-compose ở local dùng `mysql:8.0`.

Một số DDL lúc chạy dùng tên cố định `table_…` thay vì `#_…`, ví dụ trong [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) và [libraries/import_kit.php](../../libraries/import_kit.php). Đổi prefix trong config sẽ làm hỏng các module này.

---

## 2. Cách tạo và migrate schema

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

- [start.sh](../../start.sh) chỉ import file dump và `migration_kysathach.sql`. Lỗi bị ẩn đi (`2>/dev/null || true`).
- Các file SQL còn lại **không** được `start.sh` chạy: [migration_cabin.sql](../../migration_cabin.sql), [migration_daotao.sql](../../migration_daotao.sql), [migration_hoadon.sql](../../migration_hoadon.sql), [migration_payroll_employee.sql](../../migration_payroll_employee.sql) và [migration_xangdau.sql](../../migration_xangdau.sql).
  - PHP tạo lại các bảng daotao, xangdau và hoadon lúc chạy, nên các module đó vẫn hoạt động mà không cần file SQL.
  - Chỉ các file SQL mới tạo `table_cabin_khoahoc`, `table_cabin_dangky`, các cột payroll trên `table_product` và `table_payroll_config`. [admin/sources/cabin.php](../../admin/sources/cabin.php) chỉ thêm `han_dangky`.
  - [scripts/rollout_payroll_employee_v2.sh](../../scripts/rollout_payroll_employee_v2.sh) sao lưu `table_product` bằng mysqldump, sau đó áp dụng `migration_payroll_employee.sql` và `scripts/backfill_payroll_employee.sql` qua `docker compose exec`. Cách áp dụng các file SQL còn lại (cabin, hoadon) trên production Fly.io **chưa xác định**.
- **Migration lúc chạy có phiên bản (daotao).** `dt_ensure_tables()` trong [daotao/schema.php](../../admin/sources/daotao/schema.php) chạy ở mỗi request admin qua `dt_guard()` và được cache theo request. Các thay đổi chạy một lần được ghi vào `table_dt_migration (mkey)` bởi `dt_migration_applied` / `dt_migration_mark` trong [daotao/ops.php](../../admin/sources/daotao/ops.php). Các key đã ghi gồm:
  - `gv_ext_cols_v1`, `hinh_override_v1`, `xe_gv_lifecycle_v1`, `gv_commitment_v1`, `xe_ghichu_v1`, `xe_bosung_v1`
  - `sathach_gv_v1`, `sathach_noidung_v1`, `sh_import_stamp_v1`, `sh_roster_link_v1`
  - `htkh_capgiay_v1`, `htkh_chucdanh_v1`, `htkh_hangce_v1`, `htkh_soquyetdinh_v1`
  - `lythuyet_capnhat_v1`, `update8_v1`, `kythi_ttsh_v1`
- **Xangdau.** `xd_ensure_column()` / `xd_ensure_index()` trong [xangdau/schema.php](../../admin/sources/xangdau/schema.php) chỉ thêm cột hoặc index khi còn thiếu.
- **Backfill bảng lương.** [scripts/backfill_payroll_employee.sql](../../scripts/backfill_payroll_employee.sql) đặt `ma_tra_cuu = 'NV-<id>'` cho `type='nhan-vien'` và chép JSON `$.detail.*` trong `options2` vào các cột `payroll_*`.

---

## 3. Quy ước cột

| Cột | Ý nghĩa |
|---|---|
| `id` | Khóa chính tự tăng |
| `hienthi` | Cờ hiển thị / hoạt động (1 = hiển thị). Cũng dùng để bật/tắt người dùng và nhóm quyền |
| `noibat` | Cờ nổi bật |
| `stt` | Thứ tự sắp xếp thủ công |
| `type` | Loại con của bảng dùng chung (`table_product`, `table_news`, `table_photo`, `table_static`); khai báo trong [libraries/type/](../../libraries/type/) |
| `tenvi` / `tenen`, `motavi`, `noidungvi`, `tenkhongdauvi` | Các trường có hậu tố ngôn ngữ: tên, tóm tắt, nội dung, slug URL |
| `options`, `options2` | Khối JSON, ví dụ cache kích thước ảnh hoặc chi tiết lương |
| `ngaytao` / `ngaysua` | Thời gian tạo / sửa dạng Unix timestamp `INT` |
| `user_tao`, `nguoi_nhap` | Username đã tạo / import dòng |
| `cccd` | Số căn cước công dân, dùng làm khóa nối tự nhiên giữa các module 🔒 |
| `gv_key` | Khóa giáo viên đã chuẩn hóa, tạo từ **tên** giáo viên; liên kết giáo viên giữa daotao và xangdau |
| `id_khoa`, `id_ky`, `id_bangke`, … | Tham chiếu logic. **Không khai báo khóa ngoại**; việc join theo quy ước |

---

## 4. Bảng theo nghiệp vụ

### 4.1 CMS lõi (từ dump)

| Bảng | Mục đích |
|---|---|
| `table_setting`, `table_seo`, `table_seopage`, `table_lang` | Cấu hình site (JSON `options`), meta SEO và chuỗi ngôn ngữ |
| `table_news`, `table_news_list`, `table_news_cat`, `table_news_item`, `table_news_sub` | Bài viết nhóm theo `type` (tin-tuc, dao-tao, chieu-sinh-dao-tao, tai-lieu, chinh-sach) và danh mục của chúng |
| `table_static` | Trang tĩnh (gioi-thieu, lien-he …) |
| `table_photo`, `table_gallery` | Logo, banner, slide và thư viện ảnh |
| `table_product`, `_list`, `_cat`, `_item`, `_sub`, `_brand`, `_mau`, `_size` | Các bảng sản phẩm kế thừa từ template CMS; `table_product` được tái sử dụng cho nhiều loại bản ghi (xem 4.2) |
| `table_tags`, `table_contact`, `table_newsletter`, `table_status` | Tag, tin nhắn từ form liên hệ, đăng ký nhận tin, nhãn trạng thái đơn hàng |
| `table_order`, `table_order_detail` | Đơn hàng kế thừa từ template; mục đích sử dụng hiện tại chưa xác định |
| `table_city`, `table_district`, `table_wards`, `table_street` | Tra cứu địa chỉ |
| `table_counter`, `table_user_online` | Thống kê truy cập (IP 🔒) |
| `table_pushonesignal`, `table_excel` | Bản ghi push OneSignal và một bảng nháp Excel |
| `table_user` | Tài khoản admin: `username`, `password` 🔒, `quyen` (token phiên), `user_token` 🔒, `id_nhomquyen`, `hienthi` |
| `table_user_limit` | Giới hạn đăng nhập theo IP: `login_ip`, `login_attempts`, `attempt_time`, `locked_time` |
| `table_user_log` | Nhật ký đăng nhập admin: `id_user`, `ip` 🔒, `timelog`, `user_agent` |
| `table_permission_group`, `table_permission` | Nhóm quyền và chuỗi quyền của chúng (`ma_nhom_quyen`, `quyen`); xem ROLES.md |
| `table_member` | Thành viên site công khai: `username`, `password` 🔒 (md5), `email`, `dienthoai` 🔒, `login_session` 🔒, `maxacnhan` 🔒 |

### 4.2 `table_product` tái sử dụng theo `type`

Các type được khai báo trong [config-type-product.php](../../libraries/type/config-type-product.php).

| `type` | Bản ghi nghiệp vụ | Cột bổ sung được dùng |
|---|---|---|
| `gplx` | Hồ sơ giấy phép lái xe cho tra cứu công khai | `cccd` 🔒, `ngaysinh`, `gplx`, `hang`, `khoa`, `id_kysathach` |
| `gxn` | Giấy xác nhận | `cccd` 🔒, `gxn` |
| `qr` | Mã QR thanh toán | `photo`, `gia`, `options2` |
| `nhan-vien` | Hồ sơ lương nhân viên | `ma_tra_cuu`, khoảng 30 cột `payroll_*` (lương 🔒, `payroll_dien_thoai` 🔒), index `idx_product_type_ma_tra_cuu (type, ma_tra_cuu)` |
| `cabin` | Học viên cabin mô phỏng | `cccd` 🔒, `id_cabin_khoahoc` |

### 4.3 Đào tạo (`dt_*`, tạo bởi [daotao/schema.php](../../admin/sources/daotao/schema.php) và các library)

| Bảng | Mục đích / cột chính |
|---|---|
| `table_dt_khoa` | Khóa học: `ma_khoa` (unique), `ten_khoa`, `hang`, `ngay_khaigiang`, `ngay_manhoa`, `he_daotao` |
| `table_dt_hocvien` | Học viên trong khóa: `id_khoa`, `ma_hv`, `cccd` 🔒, `hoten`, `gv_key`, `hoc_phi_da_dong`, `hoc_phi_con_thieu`; unique (`id_khoa`, `cccd`) |
| `table_dt_giaovien` | Giáo viên: `cccd` 🔒 (unique), `gv_key`, `sdt` 🔒, `matkhau` 🔒 (mật khẩu cổng giáo viên), các cột giấy phép và trình độ |
| `table_dt_xe` | Xe tập lái: `bien_so` (unique), `gv_key`, các cột đăng ký và vòng đời |
| `table_dt_xe_suachua` | Nhật ký sửa chữa xe ([xe_suachua_lib.php](../../libraries/xe_suachua_lib.php)): `id_xe`, `trang_thai`, `chi_phi`, `anh_minh_chung` (JSON) |
| `table_dt_lythuyet`, `table_dt_mophong` | Môn lý thuyết và tiến độ mô phỏng theo (`id_khoa`, `cccd`) |
| `table_dt_cabin_kq` | Kết quả cabin |
| `table_dt_thuchanh_hinh` | Giờ và km thực hành trong hình, `dat_override` |
| `table_dt_dat_phien`, `table_dt_dat_override` | Phiên DAT trên đường (`ma_phien`, `gio_thuchanh`, `km`, `bien_so`) và cờ đạt thủ công |
| `table_dt_ky_thi`, `table_dt_ky_thi_hv` | Ngày thi nội bộ và danh sách thi kèm điểm LT / MP / hình / đường và `ket_luan` |
| `table_dt_htkh` | Giấy hoàn thành khóa học: `so_giay`, `so_quyet_dinh`, `hang_giay`, `hang_ce`, `nguoi_ky`, `chuc_danh` |
| `table_dt_sh_ky` | Kỳ sát hạch: `ten`, `ngay`, `loai`, `ngay_import` |
| `table_dt_sat_hach` | Kết quả sát hạch; unique (`id_khoa`, `cccd`, `id_ky`) |
| `table_dt_sh_import_row` | Các dòng tạm từ việc import kết quả sát hạch: `file_hash`, `raw_json`, `trang_thai` (mặc định `pending`), `id_hocvien` |
| `table_dt_taichinh` | Học phí, tạm ứng và thanh toán: `id_hocvien`, `loai`, `so_tien`, `request_key`; unique (`id_hocvien`, `request_key`) |
| `table_dt_lo_dot`, `_lo_ngay`, `_lo_dangky`, `_lo_lich` | Lịch ôn tập ("lịch ôn"): đợt, ngày, đăng ký của giáo viên (`gv_sdt` 🔒) và ca ([lichon_lib.php](../../libraries/lichon_lib.php)) |
| `table_dt_luutru_giaovu` | Lưu trữ giáo vụ; file được lưu trong cột `LONGBLOB` `file_data` |
| `table_dt_import_log`, `table_dt_audit`, `table_dt_gv_log` | Nhật ký import, nhật ký audit admin (`user`, `ip` 🔒) và nhật ký hoạt động cổng giáo viên |
| `table_dt_setting` | Cấu hình key/value; `cong_gv` chứa cấu hình JSON của cổng giáo viên |
| `table_dt_migration` | Các key migration lúc chạy đã áp dụng |
| `table_dt_gv_attempt` | Giới hạn đăng nhập giáo viên: `akey` (sha256), `fails`, `locked_until` ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) |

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

### 4.4 Chi phí xăng dầu (`xd_*`, tạo bởi [xangdau/schema.php](../../admin/sources/xangdau/schema.php))

| Bảng | Mục đích / cột chính |
|---|---|
| `table_xd_config` | `config_key` / `config_value`; dữ liệu khởi tạo gồm `xd_dinh_muc`, `xd_muc_bt`, `xd_muc_ck`, `xd_muc_dat` |
| `table_xd_hoadon` | Hóa đơn xăng theo giáo viên: `ma_hoa_don`, `ngay_hoa_don`, `tong_tien`, `gv_key`, `bien_so`, `hop_le`, `ke_toan_kiem_tra`, `ngay_kiem_tra`, `quan_ly_duyet`, `da_quyettoan`, `ngay_thanh_toan`, `id_bangke`. Unique (`ma_hoa_don`, `ngay_hoa_don`, `gv_key`) |
| `table_xd_hocvien` | Học viên được tính vào định mức xăng của giáo viên: `cccd` 🔒 (unique), `nhom` (BT/CK/DAT), `khoa`, `gv_key`, `dinh_muc`, `dinh_muc_ca_nhan`, `so_tien_thanh_toan`, `ngay_thanh_toan`, `id_bangke`, các cờ kiểm tra, sáu cột nguồn tiền (`hoc_phi` … `thanh_toan_luong_nguon`), `ngay_nop_ho_so` |
| `table_xd_bangke` | Bảng kê quyết toán: `ngay_lap`, `ky`, `tong_hocvien`, `tong_tien` |
| `table_xd_ce_hocvien`, `table_xd_ce_hoadon` | Danh sách học viên và hóa đơn lớp CE riêng theo khóa (`id_khoa`) |
| `table_xd_dot_mo` | Các ngày thanh toán được mở để giáo viên xem lại trên cổng (PK `ngay_thanh_toan`) |
| `table_xd_khoa_merge` | Nhật ký các thao tác gộp khóa và hoàn tác ([xangdau/khoa.php](../../admin/sources/xangdau/khoa.php)) |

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

`TEACHER` không phải là bảng. Nó đại diện cho chuỗi `gv_key` dùng chung với `table_dt_giaovien.gv_key`.

### 4.5 Các bảng tính năng khác

| Bảng | Tạo bởi | Mục đích |
|---|---|---|
| `table_kysathach` | [migration_kysathach.sql](../../migration_kysathach.sql) | Kỳ sát hạch công khai (`ngay_sathach`, `ten_viettat`, `loai_sathach`); `table_product.id_kysathach` trỏ tới đây |
| `table_cabin_khoahoc` | [migration_cabin.sql](../../migration_cabin.sql) | Khóa học cabin: các ngày, `suc_chua_ca` (số chỗ mỗi ca), `han_dangky` |
| `table_cabin_dangky` | [migration_cabin.sql](../../migration_cabin.sql) | Đăng ký ca: `id_khoahoc`, `id_hocvien` (id product), `cccd` 🔒, `ngay_hoc`, `ca`; unique (`id_khoahoc`, `id_hocvien`, `ngay_hoc`, `ca`) |
| `table_hoadon` | [hoadon.php](../../admin/sources/hoadon.php) / [migration_hoadon.sql](../../migration_hoadon.sql) | Hóa đơn chung: `ma_so_hoa_don` (unique), `ho_ten_nguoi_mua`, `tong_tien`, `thong_tin_hoa_don` |
| `table_payroll_config` | [migration_payroll_employee.sql](../../migration_payroll_employee.sql) | Đơn giá lương: `payroll_rate_td`, `_ss`, `_c1`, `_ce` |
| `table_nhanvien_luong` | [payroll_monthly.php](../../libraries/payroll_monthly.php) | Phiếu lương tháng: `id_product`, `thang` (`YYYY-MM`), `sheet`, `cccd` 🔒, `du_lieu` (JSON, lương 🔒); unique (`cccd`, `thang`) |
| `table_import_history` | [import_kit.php](../../libraries/import_kit.php) | Lịch sử import chung có hoàn tác: số lượng, `errors`, `backup`, `ids`, `undone_at` |

---

## 5. Cột nhạy cảm 🔒

| Loại | Cột |
|---|---|
| Mật khẩu / bí mật | `table_user.password`, `table_user.user_token`, `table_user.quyen` (token phiên), `table_member.password`, `login_session`, `maxacnhan`, `table_dt_giaovien.matkhau` |
| Căn cước công dân (CCCD) | `cccd` trong `table_product`, `dt_*`, `xd_*`, `cabin_dangky`, `nhanvien_luong`; `gv_cccd` |
| Điện thoại | `dienthoai`, `sdt`, `gv_sdt`, `payroll_dien_thoai` |
| Lương | `payroll_*`, `table_nhanvien_luong.du_lieu` |
| IP / user agent | `table_user_log`, `table_user_limit`, `table_counter`, `table_dt_audit` |
| Tài liệu | `table_dt_luutru_giaovu.file_data` |

Mật khẩu admin dùng `password_hash`. Hash md5 cũ vẫn được chấp nhận và được hash lại sau khi đăng nhập thành công. Mật khẩu cổng giáo viên là bcrypt, md5 cũ được hash lại. Mật khẩu thành viên là `md5` thuần ([sources/user.php](../../sources/user.php)). Xem SECURITY.md.

---

## 6. Sao lưu và khôi phục

### Module đào tạo
- [daotao/ops.php](../../admin/sources/daotao/ops.php) `dt_backup_tables($tables, $tag)` chạy trước các thao tác import và thao tác phá hủy dữ liệu.
  - Hàm ghi một dump `INSERT` do PHP sinh ra vào `backups/dt_<tag>_<YmdHis>.sql`. BLOB được mã hóa bằng `FROM_BASE64`.
  - Chỉ các bảng trong whitelist của `dt_backup_tables_list()` được dump: dt_khoa, dt_hocvien, dt_xe, dt_xe_suachua, dt_giaovien, dt_lythuyet, dt_mophong, dt_cabin_kq, dt_dat_phien, dt_dat_override, dt_thuchanh_hinh, dt_ky_thi_hv, dt_sat_hach, dt_sh_ky, dt_taichinh, dt_sh_import_row, dt_htkh, dt_luutru_giaovu.
  - `dt_backup_prune` giữ lại 15 file mới nhất.
- Trang "Backup" trong admin (`dt_backup_page`) liệt kê các file và cho phép tải xuống, khôi phục.
  - `dt_backup_safe_path` chặn path traversal.
  - `dt_backup_restore` kiểm tra file theo whitelist và lưu trước một snapshot `pre_restore`. Sau đó xóa và chèn lại các dòng trong một transaction, rồi ghi một mục vào `table_dt_audit`.

### Module xăng dầu
- `xd_backup_table_json` trong [xangdau/helpers.php](../../admin/sources/xangdau/helpers.php) ghi dump JSON của `xd_hocvien` / `xd_hoadon` vào `backups/xd_<tag>_*.json` với quyền file 600.
  - Hàm chạy trước khi import (tag `imp_hoadon`, `imp_hocvien`, `imp_hocvien_bc1`), xóa hàng loạt (`all_hoadon`, `all_hocvien`, `gv`) và hoàn tác (`pre_undo`). Nơi gọi nằm trong [hoadon_import.php](../../admin/sources/xangdau/hoadon_import.php), [hocvien_crud.php](../../admin/sources/xangdau/hocvien_crud.php) và [xangdau/import_kit.php](../../admin/sources/xangdau/import_kit.php).
  - Chỉ các snapshot `imp_*` và `pre_undo` được dọn bớt, giữ 20 bản mới nhất cho mỗi tag. Snapshot của thao tác xóa không được dọn.

### Import chung
- [libraries/import_kit.php](../../libraries/import_kit.php) lưu các bản sao lưu riêng tư trong `backups/<sub>` và ghi nhận chúng vào `table_import_history`. File [.htaccess](../../.htaccess) ở thư mục gốc chặn truy cập web vào `backups/`, `scripts/`, `openspec/` và `logs/` (`RewriteRule … [F]`).

### Snapshot thủ công
- Repo đã chứa sẵn `backups/table_product_before_cabin_*.sql` và `backups/table_product_before_payroll_v2_*.sql`.

Sao lưu toàn bộ database (mysqldump hoặc snapshot volume Fly) nằm ngoài ứng dụng. Xem INFRASTRUCTURE.md.
