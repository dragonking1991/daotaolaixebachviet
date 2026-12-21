# Codebase insight graphs

This page gives a visual map of the codebase: who includes what, how the main business data moves, where the large files are, and how files are spread across directories. Figures were collected with `grep`, `find` and `wc -l` on the PHP 8.3 upgrade branch. Re-run the commands in §6 to refresh them.

Related docs: ARCHITECTURE.md, MODULES.md, DATABASE.md, ROLES.md.

---

## 1. Request entry points

```mermaid
flowchart LR
    subgraph Public
        IDX[index.php] --> RT[libraries/router.php]
        RT --> SRC["sources/*.php<br/>(18 page controllers)"]
        SRC --> TPL["templates/*"]
        AJ["ajax/*.php<br/>(17 endpoints)"] --> AJC[ajax/ajax_config.php]
    end
    subgraph Admin
        AIDX[admin/index.php] --> RQ[libraries/requick.php<br/>auth + permission gate + CSRF]
        RQ --> ASRC["admin/sources/&lt;com&gt;.php"]
        ASRC --> ATPL["admin/templates/&lt;com&gt;/*"]
        AAJ["admin/ajax/*.php (10)"]
    end
    RT --> CFG[libraries/config.php + autoload + class.PDODb]
    AIDX --> CFG
    AJC --> CFG
```

- Public routing: [libraries/router.php](../../libraries/router.php) maps `com` to `sources/<source>.php` and `templates/<template>`.
- Admin routing: [admin/index.php](../../admin/index.php) loads config, autoload, `admin_csrf`, `import_kit`, `PDODb`, `config-type`, [requick.php](../../libraries/requick.php) and `season_theme`. `requick.php` then includes `SOURCES.$com.".php"`.

---

## 2. Module dependency graph

Built from the `require` / `include` statements in `admin/sources`, `sources`, `ajax` and `libraries`. Edges inside a module (for example `daotao.php` loading its about 30 `daotao/*.php` files) are collapsed.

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
    DT -->|taichinh, sathach_summary use xangdau helpers/excel| XD
    XD -->|daotao_sync requires daotao/schema| DT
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

Takeaways:
- **`daotao` and `xangdau` depend on each other.** [xangdau/daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php) requires `daotao/schema.php`. In the other direction, [daotao/taichinh.php](../../admin/sources/daotao/taichinh.php) and [daotao/sathach_summary.php](../../admin/sources/daotao/sathach_summary.php) require `xangdau/helpers.php` and the xangdau Excel helpers. Neither module can be moved or tested alone.
- **[daotao_lib.php](../../libraries/daotao_lib.php) is the shared core.** It is used by the teacher portal, the public training lookup and the xangdau student CRUD, and it creates `table_xd_dot_mo` and `table_dt_gv_log` on demand.
- **[payroll_monthly.php](../../libraries/payroll_monthly.php) has three consumers**: the admin import, the admin teacher page and the public payslip pages (employee lookup and teacher portal).

---

## 3. Business data flows

### 3.1 Student training → exam → certificate (daotao)

```mermaid
flowchart TD
    K["Import courses<br/>dt_khoa_upload_excel"] --> KH[(dt_khoa)]
    G["Import teachers / vehicles<br/>dt_giaovien_upload_excel, dt_xe_upload_excel"] --> GV[(dt_giaovien, dt_xe)]
    H["Import students<br/>dt_hocvien_upload_excel"] --> HV[(dt_hocvien)]
    KH --> HV
    GV -. gv_key .-> HV
    HV --> R1["Theory / simulator import<br/>dt_lythuyet_upload_excel, dt_mophong_upload_excel"] --> LT[(dt_lythuyet, dt_mophong)]
    HV --> R2["Cabin import<br/>dt_cabin_upload_excel"] --> CB[(dt_cabin_kq)]
    HV --> R3["Yard hours<br/>dt_hinh_save (admin) / savehinh (teacher portal)"] --> HN[(dt_thuchanh_hinh)]
    HV --> R4["DAT sessions import<br/>dt_dat_upload_excel"] --> DP[(dt_dat_phien, dt_dat_override)]
    LT & CB & HN & DP --> TH{"Summary: eligible?<br/>tonghop.php, dat_eligibility.php"}
    TH -- eligible --> KT["Test date roster<br/>dt_kythi_add_eligible / dt_kythi_import_roster"] --> KTH[(dt_ky_thi, dt_ky_thi_hv)]
    KTH --> KQ["Training results<br/>dt_ketqua_import / dt_ketqua_export"]
    KQ --> HT["HTKH certificate<br/>dt_htkh_cap_giay + htkh_documents.php"] --> HTK[(dt_htkh)]
    KQ --> SH["Licensing-exam import<br/>dt_sathach_upload_excel / dt_sathach_summary_import"] --> SHT[(dt_sh_ky, dt_sat_hach, dt_sh_import_row)]
    DP -- "DAT passed: xd_sync_training_students" --> XDH[(xd_hocvien)]
    HV --> PUB["Public: tra-cuu-qua-trinh-hoc<br/>ajax/tracuu_daotao.php"]
    HV --> PORT["Teacher portal<br/>sources/cong_giaovien.php"]
```

Every import writes to `table_dt_import_log` / `table_import_history` and calls `dt_backup_tables` first (see DATABASE.md §6). The sync into fuel data is triggered from [daotao/dat.php](../../admin/sources/daotao/dat.php), [daotao/hocvien.php](../../admin/sources/daotao/hocvien.php) and [daotao/crud.php](../../admin/sources/daotao/crud.php).

### 3.2 Fuel-cost invoice → payment (xangdau)

```mermaid
flowchart TD
    CFG["Rates & quotas<br/>xangdau/config.php → xd_config"] --> ALG
    HI["Invoice import<br/>xd_upload_hoadon_excel"] --> HD[(xd_hoadon<br/>hop_le flag)]
    SI["Student import<br/>xd_upload_hocvien_excel / BC1 financial import"] --> XH[(xd_hocvien)]
    DS["DAT sync<br/>xd_sync_training_students"] --> XH
    HD & XH --> ALG["xd_run_algorithm<br/>algorithm.php: per teacher, valid unpaid invoices<br/>vs. unpaid students in import order"]
    ALG --> LOC["Payment filter page<br/>loc.php"]
    LOC --> KT["Accountant check<br/>xd_kiem_tra_giao_vien → ke_toan_kiem_tra=1"]
    KT -->|undo| LOC
    KT --> DY["Manager approve<br/>xd_duyet_giao_vien / xd_duyet_tat_ca_giao_vien"]
    DY --> BK[(xd_bangke<br/>da_quyettoan, ngay_thanh_toan)]
    DY -->|"cancel day: xd_loc_cancel_teacher_payment"| LOC
    BK --> EX["Exports<br/>xd_xuat_bangke (export_quyettoan.php), export_tonghop.php"]
    BK --> OPEN["Open the payment date for teachers<br/>xd_dot_mo"] --> TP["Teacher views<br/>tra-cuu-xang-dau / portal"]
    CE[(xd_ce_hocvien, xd_ce_hoadon)] -. excluded from algorithm .- ALG
```

The functional rules for rates, offsets and the excess threshold are described in [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md) §4.

### 3.3 Payroll employee import → public lookup

```mermaid
flowchart TD
    XL["Admin: com=import&act=uploadExcel&type=nhan-vien<br/>admin/sources/import.php"] --> SEL{"Sheet detection<br/>detectEmployeeImportSheetTitle /<br/>payrollMonthlyMatchSheets"}
    SEL --> P1["Employee rows → table_product<br/>type=nhan-vien, payroll_* columns,<br/>ma_tra_cuu (kept on update)"]
    SEL --> P2["importEmployeePayrollMonthly<br/>→ table_nhanvien_luong (cccd, thang, sheet, du_lieu)"]
    RATE["payroll_config.php → table_payroll_config"] -.-> P1
    P1 --> L1["Public: tra-cuu-nhan-vien<br/>ajax/tracuu_nhanvien.php<br/>lookup by ma_tra_cuu, rate-limited"]
    P2 --> L1
    L1 -->|"update_reference with lookup_token"| P1
    P2 --> L2["Teacher portal payslip<br/>sheets GVTH / CTV"]
    P2 --> L3["Admin: daotao giaovien luong page"]
```

The public lookup reads monthly payslips from the `VP` sheet (`payrollMonthlyFindByCccd(..., array('VP'))` in [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php)). Teachers read sheets `GVTH` / `CTV` in [sources/cong_giaovien.php](../../sources/cong_giaovien.php).

---

## 4. Size and complexity hotspots

The 25 largest first-party PHP files by line count. Excluded: PHPExcel, PHPWord, PHPMailer, elFinder, CKEditor, `phpqrcode.php`, and third-party classes (`class.MobileDetect.php`, AltoRouter).

| # | File | Lines | Notes |
|--:|---|--:|---|
| 1 | [admin/sources/product.php](../../admin/sources/product.php) | 1913 | Generic product CRUD reused for gplx / gxn / qr / nhan-vien / cabin |
| 2 | [libraries/class/class.Functions.php](../../libraries/class/class.Functions.php) | 1857 | Auth, permission and utility "god class" |
| 3 | [admin/assets/js/myscript.php](../../admin/assets/js/myscript.php) | 1657 | Admin JS rendered through PHP |
| 4 | [libraries/class/class.PDODb.php](../../libraries/class/class.PDODb.php) | 1604 | DB wrapper (prefix handling) |
| 5 | [admin/sources/import.php](../../admin/sources/import.php) | 1447 | Excel import incl. payroll |
| 6 | [admin/sources/news.php](../../admin/sources/news.php) | 1296 | News CRUD |
| 7 | [admin/sources/cabin.php](../../admin/sources/cabin.php) | 1197 | Cabin courses and bookings |
| 8 | [admin/templates/user/admin/permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php) | 1147 | Permission UI (largest file by bytes, ≈104 KB) |
| 9 | [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php) | 1103 | Admin sidebar with `check_access` calls |
| 10 | [admin/sources/hoadon.php](../../admin/sources/hoadon.php) | 980 | General invoices |
| 11 | [admin/sources/daotao/kythi.php](../../admin/sources/daotao/kythi.php) | 858 | Test dates and rosters |
| 12 | [admin/sources/user.php](../../admin/sources/user.php) | 817 | Admin users, members, groups |
| 13 | [admin/sources/daotao/lichon.php](../../admin/sources/daotao/lichon.php) | 724 | Review schedule |
| 14 | [admin/sources/daotao/taichinh.php](../../admin/sources/daotao/taichinh.php) | 704 | Tuition, advances, payments |
| 15 | [templates/daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php) | 692 | Teacher-portal view |
| 16 | [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) | 680 | Runtime DDL + migrations |
| 17 | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | 640 | Employee lookup (logic + HTML) |
| 18 | [admin/sources/daotao/htkh.php](../../admin/sources/daotao/htkh.php) | 631 | Certificates |
| 19 | [libraries/lichon_lib.php](../../libraries/lichon_lib.php) | 626 | Review-schedule library |
| 20 | [admin/sources/xangdau/loc.php](../../admin/sources/xangdau/loc.php) | 619 | Payment filter / check / approve |
| 21 | [sources/user.php](../../sources/user.php) | 585 | Member account pages |
| 22 | [sources/cong_giaovien.php](../../sources/cong_giaovien.php) | 585 | Teacher portal controller |
| 23 | [admin/templates/product/man/item_add_tpl.php](../../admin/templates/product/man/item_add_tpl.php) | 572 | Product form |
| 24 | [admin/sources/places.php](../../admin/sources/places.php) | 571 | Address lookups |
| 25 | [admin/sources/daotao/crud.php](../../admin/sources/daotao/crud.php) | 562 | Shared training CRUD and bulk delete |

Other files that are large in bytes but have fewer lines (long lines, mostly inline HTML/JS):
- [admin/templates/daotao/taichinh/items_tpl.php](../../admin/templates/daotao/taichinh/items_tpl.php): 557 lines, ≈73 KB.
- [scripts/regression_import_kit.php](../../scripts/regression_import_kit.php): 417 lines, ≈35 KB.

```mermaid
pie title Lines in the 25 largest files, by area
    "CMS core (product, news, places, users, menu, permission cards, member pages)" : 8004
    "Framework libs (Functions, PDODb, myscript)" : 5118
    "Training daotao + teacher portal" : 6062
    "Import / payroll lookup / cabin / hoadon" : 4264
    "Fuel xangdau (loc)" : 619
```

The pie values are exact sums of the table rows above (24,067 lines in total), grouped by area.

---

## 5. File counts per directory

PHP files only. `.git` and `node_modules` are excluded.

| Directory | PHP files | Notes |
|---|--:|---|
| `libraries/PHPExcel` | 214 | Vendored library |
| `admin/templates` | 159 | Admin views |
| `admin/sources` (all) | 87 | 28 top-level + `daotao/` 34 + `xangdau/` 25 |
| `templates` | 58 | Public views (32 in `templates/layout`) |
| `libraries/PHPWord` | 50 | Vendored library |
| `scripts` | 36 | CLI tools and regression scripts (blocked from the web by `.htaccess`) |
| `admin/elfinder` | 31 | Vendored file manager |
| `libraries` (top level) | 27 | First-party libraries (`*_lib.php`, config, router, requick …) |
| `sources` | 18 | Public page controllers |
| `ajax` | 17 | Public AJAX / lookup endpoints |
| `libraries/class` | 15 | Core classes |
| root | 11 | `index.php`, `404.php`, … |
| `admin/ajax` | 10 | Admin AJAX (login, upload, slug, sort …) |
| `libraries/type`, `libraries/lang`, `libraries/PHPMailer`, `paging_ajax` | 6 / 4 / 3 / 2 | |
| **Total** | **≈750** | All `*.php` files in the repo |

```mermaid
flowchart LR
    ROOT[repo ≈750 PHP] --> V["vendored ≈ 298<br/>PHPExcel 214, PHPWord 50,<br/>elFinder 31, PHPMailer 3"]
    ROOT --> A["admin ≈ 258<br/>sources 87, templates 159,<br/>ajax 10, index + myscript 2"]
    ROOT --> P["public ≈ 95<br/>sources 18, templates 58,<br/>ajax 17, paging 2"]
    ROOT --> L["libraries first-party ≈ 52<br/>top 27, class 15, type 6, lang 4"]
    ROOT --> S[scripts 36]
```

Roughly 40 % of the PHP files are vendored libraries. Those libraries carry most of the PHP 8.3 deprecation risk; see KNOWN_LIMITATIONS.md.

---

## 6. Reproducing the numbers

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
