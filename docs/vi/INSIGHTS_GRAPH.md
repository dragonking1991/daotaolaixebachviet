<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/INSIGHTS_GRAPH.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Biểu đồ phân tích codebase

Trang này cung cấp bản đồ trực quan của codebase: file nào include file nào, dữ liệu nghiệp vụ chính di chuyển ra sao, các file lớn nằm ở đâu và file được phân bố thế nào giữa các thư mục. Số liệu được thu thập bằng `grep`, `find` và `wc -l` trên nhánh nâng cấp PHP 8.3. Chạy lại các lệnh ở §6 để cập nhật.

Tài liệu liên quan: ARCHITECTURE.md, MODULES.md, DATABASE.md, ROLES.md.

---

## 1. Điểm vào của request

```mermaid
flowchart LR
    subgraph Public
        IDX[index.php] --> RT[libraries/router.php]
        RT --> SRC["sources/*.php<br/>(18 controller trang)"]
        SRC --> TPL["templates/*"]
        AJ["ajax/*.php<br/>(17 endpoint)"] --> AJC[ajax/ajax_config.php]
    end
    subgraph Admin
        AIDX[admin/index.php] --> RQ[libraries/requick.php<br/>xác thực + kiểm tra quyền + CSRF]
        RQ --> ASRC["admin/sources/&lt;com&gt;.php"]
        ASRC --> ATPL["admin/templates/&lt;com&gt;/*"]
        AAJ["admin/ajax/*.php (10)"]
    end
    RT --> CFG[libraries/config.php + autoload + class.PDODb]
    AIDX --> CFG
    AJC --> CFG
```

- Định tuyến public: [libraries/router.php](../../libraries/router.php) ánh xạ `com` sang `sources/<source>.php` và `templates/<template>`.
- Định tuyến admin: [admin/index.php](../../admin/index.php) nạp config, autoload, `admin_csrf`, `import_kit`, `PDODb`, `config-type`, [requick.php](../../libraries/requick.php) và `season_theme`. Sau đó `requick.php` include `SOURCES.$com.".php"`.

---

## 2. Đồ thị phụ thuộc giữa các module

Được dựng từ các câu lệnh `require` / `include` trong `admin/sources`, `sources`, `ajax` và `libraries`. Các cạnh bên trong một module (ví dụ `daotao.php` nạp khoảng 30 file `daotao/*.php`) được gộp lại.

```mermaid
flowchart LR
    classDef lib fill:#eef,stroke:#669
    classDef mod fill:#efe,stroke:#696
    classDef pub fill:#fee,stroke:#966

    DT[admin/sources/daotao.php<br/>+ daotao/*]:::mod
    XD[admin/sources/xangdau.php<br/>+ xangdau/*]:::mod
    IMP[admin/sources/import.php]:::mod
    CAB[admin/sources/cabin.php]:::mod
    PCF[admin/sources/payroll_config.php]:::mod
    CGV[sources/cong_giaovien.php]:::pub
    LTO[sources/lythuyet_online.php]:::pub
    ATD[ajax/tracuu_daotao.php]:::pub
    ANV[ajax/tracuu_nhanvien.php]:::pub
    AXD[ajax/tracuu_xangdau*.php]:::pub
    ATC[ajax/tracuu.php]:::pub
    ACB[ajax/cabin_dangky.php]:::pub
    AQR[ajax/qr_image.php]:::pub

    DTL[daotao_lib.php]:::lib
    GVA[daotao_gv_auth.php]:::lib
    PM[payroll_monthly.php]:::lib
    PC[payroll_config.php]:::lib
    LO[lichon_lib.php]:::lib
    XS[xe_suachua_lib.php]:::lib
    XC[xangdau_config.php]:::lib
    CC[cabin_config.php]:::lib
    CO[course_options.php]:::lib
    RL[rate_limit.php]:::lib
    QH[qr_helper.php]:::lib
    LOL[lythuyet_online_lib.php]:::lib

    DT -->|daotao_sync| XD
    DT -->|taichinh, sathach_summary dùng helpers/excel của xangdau| XD
    XD -->|daotao_sync require daotao/schema| DT
    DT --> GVA & PM & LO & XS & CO
    XD --> XC & DTL
    DTL --> XS
    IMP --> PM
    PCF --> PC
    CAB --> CC
    CGV --> DTL & GVA & PM & LO
    LTO --> LOL
    ATD --> DTL
    ANV --> PC & PM & RL
    AXD --> XC
    ATC --> RL
    ACB --> CC
    AQR --> QH
```

Điểm rút ra:
- **`daotao` và `xangdau` phụ thuộc lẫn nhau.** [xangdau/daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php) require `daotao/schema.php`. Theo chiều ngược lại, [daotao/taichinh.php](../../admin/sources/daotao/taichinh.php) và [daotao/sathach_summary.php](../../admin/sources/daotao/sathach_summary.php) require `xangdau/helpers.php` cùng các helper Excel của xangdau. Không module nào có thể tách riêng hoặc kiểm thử độc lập.
- **[daotao_lib.php](../../libraries/daotao_lib.php) là lõi dùng chung.** File này được dùng bởi cổng giáo viên, trang tra cứu đào tạo public và phần CRUD học viên của xangdau, đồng thời tạo `table_xd_dot_mo` và `table_dt_gv_log` khi cần.
- **[payroll_monthly.php](../../libraries/payroll_monthly.php) có ba nơi sử dụng**: import của admin, trang giáo viên của admin và các trang phiếu lương public (tra cứu nhân viên và cổng giáo viên).

---

## 3. Luồng dữ liệu nghiệp vụ

### 3.1 Đào tạo học viên → kỳ thi → chứng chỉ (daotao)

```mermaid
flowchart TD
    K["Import khóa học<br/>dt_khoa_upload_excel"] --> KH[(dt_khoa)]
    G["Import giáo viên / xe<br/>dt_giaovien_upload_excel, dt_xe_upload_excel"] --> GV[(dt_giaovien, dt_xe)]
    H["Import học viên<br/>dt_hocvien_upload_excel"] --> HV[(dt_hocvien)]
    KH --> HV
    GV -. gv_key .-> HV
    HV --> R1["Import lý thuyết / mô phỏng<br/>dt_lythuyet_upload_excel, dt_mophong_upload_excel"] --> LT[(dt_lythuyet, dt_mophong)]
    HV --> R2["Import cabin<br/>dt_cabin_upload_excel"] --> CB[(dt_cabin_kq)]
    HV --> R3["Giờ sa hình<br/>dt_hinh_save (admin) / savehinh (cổng giáo viên)"] --> HN[(dt_thuchanh_hinh)]
    HV --> R4["Import phiên DAT<br/>dt_dat_upload_excel"] --> DP[(dt_dat_phien, dt_dat_override)]
    LT & CB & HN & DP --> TH{"Tổng hợp: đủ điều kiện?<br/>tonghop.php, dat_eligibility.php"}
    TH -- đủ điều kiện --> KT["Danh sách ngày thi<br/>dt_kythi_add_eligible / dt_kythi_import_roster"] --> KTH[(dt_ky_thi, dt_ky_thi_hv)]
    KTH --> KQ["Kết quả đào tạo<br/>dt_ketqua_import / dt_ketqua_export"]
    KQ --> HT["Giấy chứng nhận HTKH<br/>dt_htkh_cap_giay + htkh_documents.php"] --> HTK[(dt_htkh)]
    KQ --> SH["Import kết quả sát hạch<br/>dt_sathach_upload_excel / dt_sathach_summary_import"] --> SHT[(dt_sh_ky, dt_sat_hach, dt_sh_import_row)]
    DP -- "Đạt DAT: xd_sync_training_students" --> XDH[(xd_hocvien)]
    HV --> PUB["Public: tra-cuu-qua-trinh-hoc<br/>ajax/tracuu_daotao.php"]
    HV --> PORT["Cổng giáo viên<br/>sources/cong_giaovien.php"]
```

Mọi thao tác import đều ghi vào `table_dt_import_log` / `table_import_history` và gọi `dt_backup_tables` trước (xem DATABASE.md §6). Việc đồng bộ sang dữ liệu xăng dầu được kích hoạt từ [daotao/dat.php](../../admin/sources/daotao/dat.php), [daotao/hocvien.php](../../admin/sources/daotao/hocvien.php) và [daotao/crud.php](../../admin/sources/daotao/crud.php).

### 3.2 Hóa đơn chi phí xăng dầu → thanh toán (xangdau)

```mermaid
flowchart TD
    CFG["Đơn giá & định mức<br/>xangdau/config.php → xd_config"] --> ALG
    HI["Import hóa đơn<br/>xd_upload_hoadon_excel"] --> HD[(xd_hoadon<br/>cờ hop_le)]
    SI["Import học viên<br/>xd_upload_hocvien_excel / import tài chính BC1"] --> XH[(xd_hocvien)]
    DS["Đồng bộ DAT<br/>xd_sync_training_students"] --> XH
    HD & XH --> ALG["xd_run_algorithm<br/>algorithm.php: theo từng giáo viên, hóa đơn hợp lệ chưa thanh toán<br/>so với học viên chưa thanh toán theo thứ tự import"]
    ALG --> LOC["Trang lọc thanh toán<br/>loc.php"]
    LOC --> KT["Kế toán kiểm tra<br/>xd_kiem_tra_giao_vien → ke_toan_kiem_tra=1"]
    KT -->|hoàn tác| LOC
    KT --> DY["Quản lý duyệt<br/>xd_duyet_giao_vien / xd_duyet_tat_ca_giao_vien"]
    DY --> BK[(xd_bangke<br/>da_quyettoan, ngay_thanh_toan)]
    DY -->|"hủy ngày: xd_loc_cancel_teacher_payment"| LOC
    BK --> EX["Xuất file<br/>xd_xuat_bangke (export_quyettoan.php), export_tonghop.php"]
    BK --> OPEN["Mở ngày thanh toán cho giáo viên<br/>xd_dot_mo"] --> TP["Giáo viên xem<br/>tra-cuu-xang-dau / cổng"]
    CE[(xd_ce_hocvien, xd_ce_hoadon)] -. loại khỏi thuật toán .- ALG
```

Các quy tắc nghiệp vụ về đơn giá, bù trừ và ngưỡng vượt được mô tả trong [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md) §4.

### 3.3 Import nhân viên tính lương → tra cứu public

```mermaid
flowchart TD
    XL["Admin: com=import&act=uploadExcel&type=nhan-vien<br/>admin/sources/import.php"] --> SEL{"Nhận diện sheet<br/>detectEmployeeImportSheetTitle /<br/>payrollMonthlyMatchSheets"}
    SEL --> P1["Dòng nhân viên → table_product<br/>type=nhan-vien, các cột payroll_*,<br/>ma_tra_cuu (giữ nguyên khi cập nhật)"]
    SEL --> P2["importEmployeePayrollMonthly<br/>→ table_nhanvien_luong (cccd, thang, sheet, du_lieu)"]
    RATE["payroll_config.php → table_payroll_config"] -.-> P1
    P1 --> L1["Public: tra-cuu-nhan-vien<br/>ajax/tracuu_nhanvien.php<br/>tra cứu theo ma_tra_cuu, có giới hạn tần suất"]
    P2 --> L1
    L1 -->|"update_reference với lookup_token"| P1
    P2 --> L2["Phiếu lương trên cổng giáo viên<br/>sheet GVTH / CTV"]
    P2 --> L3["Admin: trang lương giáo viên daotao"]
```

Trang tra cứu public đọc phiếu lương hằng tháng từ sheet `VP` (`payrollMonthlyFindByCccd(..., array('VP'))` trong [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php)). Giáo viên đọc các sheet `GVTH` / `CTV` trong [sources/cong_giaovien.php](../../sources/cong_giaovien.php).

---

## 4. Điểm nóng về kích thước và độ phức tạp

25 file PHP do dự án tự viết lớn nhất theo số dòng. Không tính: PHPExcel, PHPWord, PHPMailer, elFinder, CKEditor, `phpqrcode.php` và các class bên thứ ba (`class.MobileDetect.php`, AltoRouter).

| # | File | Số dòng | Ghi chú |
|--:|---|--:|---|
| 1 | [admin/sources/product.php](../../admin/sources/product.php) | 1913 | CRUD sản phẩm chung, dùng lại cho gplx / gxn / qr / nhan-vien / cabin |
| 2 | [libraries/class/class.Functions.php](../../libraries/class/class.Functions.php) | 1857 | "God class" cho xác thực, phân quyền và tiện ích |
| 3 | [admin/assets/js/myscript.php](../../admin/assets/js/myscript.php) | 1657 | JS của admin được render qua PHP |
| 4 | [libraries/class/class.PDODb.php](../../libraries/class/class.PDODb.php) | 1604 | Lớp bọc DB (xử lý prefix) |
| 5 | [admin/sources/import.php](../../admin/sources/import.php) | 1447 | Import Excel, gồm cả lương |
| 6 | [admin/sources/news.php](../../admin/sources/news.php) | 1296 | CRUD tin tức |
| 7 | [admin/sources/cabin.php](../../admin/sources/cabin.php) | 1197 | Khóa học và đăng ký cabin |
| 8 | [admin/templates/user/admin/permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php) | 1147 | Giao diện phân quyền (file lớn nhất theo byte, ≈104 KB) |
| 9 | [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php) | 1103 | Sidebar admin với các lời gọi `check_access` |
| 10 | [admin/sources/hoadon.php](../../admin/sources/hoadon.php) | 980 | Hóa đơn chung |
| 11 | [admin/sources/daotao/kythi.php](../../admin/sources/daotao/kythi.php) | 858 | Ngày thi và danh sách thi |
| 12 | [admin/sources/user.php](../../admin/sources/user.php) | 817 | Người dùng admin, thành viên, nhóm |
| 13 | [admin/sources/daotao/lichon.php](../../admin/sources/daotao/lichon.php) | 724 | Lịch ôn |
| 14 | [admin/sources/daotao/taichinh.php](../../admin/sources/daotao/taichinh.php) | 704 | Học phí, tạm ứng, thanh toán |
| 15 | [templates/daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php) | 692 | Giao diện cổng giáo viên |
| 16 | [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) | 680 | DDL lúc chạy + migration |
| 17 | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | 640 | Tra cứu nhân viên (logic + HTML) |
| 18 | [admin/sources/daotao/htkh.php](../../admin/sources/daotao/htkh.php) | 631 | Giấy chứng nhận |
| 19 | [libraries/lichon_lib.php](../../libraries/lichon_lib.php) | 626 | Thư viện lịch ôn |
| 20 | [admin/sources/xangdau/loc.php](../../admin/sources/xangdau/loc.php) | 619 | Lọc / kiểm tra / duyệt thanh toán |
| 21 | [sources/user.php](../../sources/user.php) | 585 | Trang tài khoản thành viên |
| 22 | [sources/cong_giaovien.php](../../sources/cong_giaovien.php) | 585 | Controller cổng giáo viên |
| 23 | [admin/templates/product/man/item_add_tpl.php](../../admin/templates/product/man/item_add_tpl.php) | 572 | Form sản phẩm |
| 24 | [admin/sources/places.php](../../admin/sources/places.php) | 571 | Tra cứu địa chỉ |
| 25 | [admin/sources/daotao/crud.php](../../admin/sources/daotao/crud.php) | 562 | CRUD đào tạo dùng chung và xóa hàng loạt |

Các file khác lớn về byte nhưng ít dòng hơn (dòng dài, chủ yếu là HTML/JS inline):
- [admin/templates/daotao/taichinh/items_tpl.php](../../admin/templates/daotao/taichinh/items_tpl.php): 557 dòng, ≈73 KB.
- [scripts/regression_import_kit.php](../../scripts/regression_import_kit.php): 417 dòng, ≈35 KB.

```mermaid
pie title Số dòng trong 25 file lớn nhất, theo khu vực
    "Lõi CMS (product, news, places, users, menu, permission cards, trang thành viên)" : 8004
    "Thư viện framework (Functions, PDODb, myscript)" : 5118
    "Đào tạo daotao + cổng giáo viên" : 6062
    "Import / tra cứu lương / cabin / hoadon" : 4264
    "Xăng dầu xangdau (loc)" : 619
```

Các giá trị trong biểu đồ tròn là tổng chính xác của các dòng trong bảng trên (tổng cộng 24.067 dòng), nhóm theo khu vực.

---

## 5. Số file theo thư mục

Chỉ tính file PHP. Không tính `.git` và `node_modules`.

| Thư mục | Số file PHP | Ghi chú |
|---|--:|---|
| `libraries/PHPExcel` | 214 | Thư viện nhúng sẵn |
| `admin/templates` | 159 | Giao diện admin |
| `admin/sources` (tất cả) | 87 | 28 ở cấp trên cùng + `daotao/` 34 + `xangdau/` 25 |
| `templates` | 58 | Giao diện public (32 trong `templates/layout`) |
| `libraries/PHPWord` | 50 | Thư viện nhúng sẵn |
| `scripts` | 36 | Công cụ CLI và script kiểm thử hồi quy (bị chặn truy cập web bởi `.htaccess`) |
| `admin/elfinder` | 31 | Trình quản lý file nhúng sẵn |
| `libraries` (cấp trên cùng) | 27 | Thư viện tự viết (`*_lib.php`, config, router, requick …) |
| `sources` | 18 | Controller trang public |
| `ajax` | 17 | Endpoint AJAX / tra cứu public |
| `libraries/class` | 15 | Class lõi |
| root | 11 | `index.php`, `404.php`, … |
| `admin/ajax` | 10 | AJAX admin (đăng nhập, upload, slug, sắp xếp …) |
| `libraries/type`, `libraries/lang`, `libraries/PHPMailer`, `paging_ajax` | 6 / 4 / 3 / 2 | |
| **Tổng** | **≈750** | Tất cả file `*.php` trong repo |

```mermaid
flowchart LR
    ROOT[repo ≈750 PHP] --> V["nhúng sẵn ≈ 298<br/>PHPExcel 214, PHPWord 50,<br/>elFinder 31, PHPMailer 3"]
    ROOT --> A["admin ≈ 258<br/>sources 87, templates 159,<br/>ajax 10, index + myscript 2"]
    ROOT --> P["public ≈ 95<br/>sources 18, templates 58,<br/>ajax 17, paging 2"]
    ROOT --> L["libraries tự viết ≈ 52<br/>top 27, class 15, type 6, lang 4"]
    ROOT --> S[scripts 36]
```

Khoảng 40 % số file PHP là thư viện nhúng sẵn. Các thư viện này chiếm phần lớn rủi ro deprecation trên PHP 8.3; xem KNOWN_LIMITATIONS.md.

---

## 6. Tái tạo số liệu

```bash
# Largest first-party files
find . -name '*.php' -not -path '*/PHPExcel*' -not -path '*/PHPWord*' \
  -not -path '*/elfinder/*' -not -path '*/PHPMailer/*' -not -path '*/ckeditor/*' \
  -not -path './.git/*' -not -name phpqrcode.php -not -name class.MobileDetect.php \
  -print0 | xargs -0 wc -l | sort -rn | head -26

# Include edges
grep -rnoE "(require|include)(_once)?\s*\(?\s*(LIBRARIES|SOURCES|__DIR__)[^;]*;" \
  admin/sources sources ajax libraries/*.php

# PHP files per top-level directory
find . -type f -name '*.php' -not -path './.git/*' | cut -d/ -f2-3 | sort | uniq -c | sort -rn
```
