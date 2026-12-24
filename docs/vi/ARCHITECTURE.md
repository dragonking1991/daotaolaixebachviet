<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/ARCHITECTURE.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Kiến trúc

Tài liệu này mô tả cách tổ chức mã nguồn của trường dạy lái xe Bách Việt: các entry point, vòng đời
request, bootstrap, truy cập dữ liệu, cache, session, upload, sinh tài liệu và sự phân tách giữa
website công khai và trang quản trị. Mỗi khẳng định đều dẫn link tới file đã được dùng để kiểm chứng.
Tài liệu liên quan: [MODULES.md](MODULES.md), [DATABASE.md](DATABASE.md),
[SECURITY.md](SECURITY.md), [INFRASTRUCTURE.md](INFRASTRUCTURE.md), [CONVENTIONS.md](CONVENTIONS.md).

## 1. Tóm tắt

- PHP thuần (không framework, không Composer). Các class được nạp bởi một autoloader tự viết rất nhỏ
  ([autoload.php](../../libraries/autoload.php)); code tính năng chủ yếu là các hàm thủ tục trong
  `admin/sources/**` và `libraries/*.php`.
- Hai front controller độc lập: website công khai [index.php](../../index.php) và trang quản trị
  [admin/index.php](../../admin/index.php). Cả hai dùng chung `libraries/`.
- Các endpoint AJAX là các script độc lập trong [ajax/](../../ajax/) (công khai) và
  [admin/ajax/](../../admin/ajax/) (quản trị). Mỗi script tự bootstrap thông qua một `ajax_config.php`.
- MySQL/MariaDB qua một PDO wrapper ([class.PDODb.php](../../libraries/class/class.PDODb.php));
  tên bảng được viết với placeholder `#_`, được thay bằng prefix `table_`
  ([config.php](../../libraries/config.php)).
- Môi trường chạy mục tiêu: PHP 8.3 trên `php:8.3-apache-bookworm` có cài LibreOffice headless để
  chuyển đổi tài liệu ([Dockerfile](../../Dockerfile)).

## 2. Entry point

| Entry point | Mục đích | Bootstrap |
|---|---|---|
| [index.php](../../index.php) | Website công khai, tra cứu, đăng ký học cabin, cổng giáo viên (`cong-giao-vien`) | `config.php` → `autoload.php` → services → [router.php](../../libraries/router.php) → [templates/index.php](../../templates/index.php) |
| [admin/index.php](../../admin/index.php) | CMS quản trị và các module quản lý (`daotao`, `xangdau`, `hoadon`, `cabin`, …) | `config.php` → `autoload.php` → `admin_csrf.php`, `import_kit.php` → `config-type.php` → [requick.php](../../libraries/requick.php) → layout + `TEMPLATE.$template."_tpl.php"` |
| [ajax/*.php](../../ajax/) | AJAX công khai (giỏ hàng, dropdown quận/huyện/phường/xã, tra cứu, đăng ký cabin, ảnh QR) | [ajax/ajax_config.php](../../ajax/ajax_config.php) |
| [admin/ajax/*.php](../../admin/ajax/) | AJAX quản trị (bật/tắt trạng thái, thứ tự sắp xếp, kiểm tra slug, upload, sao chép, dropdown danh mục, đăng nhập) | [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) (bắt buộc đăng nhập + header CSRF) |
| [paging_ajax/ajax_paging.php](../../paging_ajax/ajax_paging.php) | Phân trang sản phẩm bằng AJAX kiểu cũ | include `../ajax/ajax_config.php` |
| `admin/index.php?elfinder=1` | Connector của trình quản lý file elFinder dùng cho CKEditor | [admin/index.php](../../admin/index.php) require `elfinder/php/connector.minimal.php` sau khi kiểm tra đăng nhập + CSRF |
| [scripts/*.php](../../scripts/) | Script CLI cho regression và bảo trì (bị chặn truy cập web bởi [.htaccess](../../.htaccess)) | mỗi script tự định nghĩa `LIBRARIES`/`SOURCES` và tự require `config.php` |

Apache rewrite mọi request không phải file, không phải thư mục về `index.php`, rewrite `cong-giao-vien` về
`index.php`, và trả 403 cho `backups/`, `scripts/`, `openspec/`, `logs/`, `.git`,
`verification-fixtures/`, `mau_import_daotao/`, `private_upload/`, `*.sql`, cùng các file
`*.md|*.json|*.xlsx|…` ở thư mục gốc ([.htaccess](../../.htaccess)).

Các file gốc `xd_*.php` và `test_xd_*.php` rỗng và bị loại khỏi Docker image bởi
[.dockerignore](../../.dockerignore). [lock.php](../../lock.php) là một trang tĩnh "thông báo / sắp ra mắt";
chưa xác định được nó có đang được dùng hay không.

## 3. Bootstrap

### 3.1 Hằng số được định nghĩa bởi mỗi entry point

| Hằng số | Công khai (`index.php`) | Quản trị (`admin/index.php`) |
|---|---|---|
| `LIBRARIES` | `./libraries/` | `../libraries/` |
| `SOURCES` | `./sources/` | `./sources/` (tức `admin/sources/`) |
| `TEMPLATE` | `./templates/` (định nghĩa trong `router.php`) | `./templates/` (tức `admin/templates/`) |
| `LAYOUT` | `layout/` | `layout/` |
| `THUMBS` / `WATERMARK` | `thumbs` / `watermark` | `../thumbs` / `../watermark` |

### 3.2 `libraries/config.php`

[config.php](../../libraries/config.php) từ chối truy cập trực tiếp (`if(!defined('LIBRARIES')) die`),
đặt timezone là `Asia/Ho_Chi_Minh`, và xây dựng `$config`:

- `database`: host/user/password/name/port lấy từ các biến môi trường `MYSQLHOST`, `MYSQLUSER`, `MYSQLPASSWORD`,
  `MYSQLDATABASE`, `MYSQLPORT` với giá trị mặc định cho local; `prefix => 'table_'`, `charset => 'utf8'`.
- `website`: `secret`/`salt` (env `APP_SECRET`/`APP_SALT`) cho hash MD5 quản trị kiểu cũ, các cờ
  debug, kích thước upload tối đa, mảng ngôn ngữ (xem [I18N.md](I18N.md)).
- `login`: khóa session `LoginAdmin` / `LoginMember`, giới hạn số lần thử/độ trễ.
- Các khóa `googleAPI.recaptcha` và `oneSignal` (có thể ghi đè bằng env).
- Phát hiện reverse proxy (`X-Forwarded-Proto`, `Fly-Forwarded-Proto`) và một host đã được kiểm tra
  (`APP_HOST` hoặc header `Host` đã qua kiểm tra regex) tạo ra `$config_base` / `$config_url`.
- Cuối cùng require [constant.php](../../libraries/constant.php), file này tạo `upload/` cùng các
  thư mục con và định nghĩa các hằng đường dẫn `UPLOAD_<NAME>` / `UPLOAD_<NAME>_L` (xem §8).

### 3.3 Autoloader và các class lõi

[autoload.php](../../libraries/autoload.php) đăng ký một callback `spl_autoload_register` ánh xạ
class `X` tới `libraries/class/class.X.php`. Các class trong [libraries/class/](../../libraries/class/):

| Class | Vai trò |
|---|---|
| `PDODb` | Wrapper DB (raw query + query builder), xem §5 |
| `Functions` | Helper tổng hợp: kiểm tra đăng nhập, hash mật khẩu, phân quyền (`check_access`, `check_permission`), upload, thumbnail, slug (`changeTitle`), phân trang, định dạng tiền/ngày, chuyển hướng (`transfer`, `redirect`) |
| `FileCache` | Cache truy vấn dựa trên file, xem §6 |
| `Seo`, `BreadCrumbs`, `Statistic` | Metadata SEO, breadcrumb, bộ đếm lượt truy cập của website công khai |
| `AltoRouter` | Router URL cho website công khai |
| `AntiSQLInjection` | Được khởi tạo trên website công khai (`$injection`); constructor quét `$_SERVER['QUERY_STRING']` theo một blacklist từ khóa |
| `Email` | Gửi mail (dùng [PHPMailer](../../libraries/PHPMailer/)) |
| `Cart`, `AddonsOnline`, `MobileDetect` | Giỏ hàng cũ, widget bổ sung, nhận diện thiết bị |
| `CssMinify`, `JsMinify` | Gộp asset, điều khiển bởi `debug-css` / `debug-js` |
| `PaginationsAjax` | Helper phân trang AJAX |

Các thư viện tính năng không phải class được nạp bằng `require_once` khi cần, ví dụ
[daotao_lib.php](../../libraries/daotao_lib.php), [import_kit.php](../../libraries/import_kit.php),
[xangdau_config.php](../../libraries/xangdau_config.php), [payroll_monthly.php](../../libraries/payroll_monthly.php),
[lichon_lib.php](../../libraries/lichon_lib.php), [xe_suachua_lib.php](../../libraries/xe_suachua_lib.php),
[qr_helper.php](../../libraries/qr_helper.php), [rate_limit.php](../../libraries/rate_limit.php),
[season_theme.php](../../libraries/season_theme.php).

## 4. Vòng đời request và định tuyến

### 4.1 Website công khai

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

Chi tiết từ [router.php](../../libraries/router.php):

1. Các route AltoRouter: `''`/`index.php` → `index`, `sitemap.xml`, `[a:com]`, `[a:com]/[a:lang]/`,
   `[a:com]/[a:action]`, cùng các closure sinh thumbnail theo yêu cầu `thumbs/{w}x{h}x{z}/{src}` và
   watermark. `admin`/`admin/` chuyển hướng tới `admin/index.php`. Không khớp → `404.php`.
2. `$com` được escape bằng `htmlspecialchars`. Trường hợp đặc biệt `index.php?com=cong-giao-vien` ánh xạ tới
   cổng giáo viên.
3. `$requick` ánh xạ slug (`tenkhongdau<lang>`) của các bản ghi `news_list`, `news` và `static` thành
   các giá trị `$com` chuẩn (`tin-tuc`, `dao-tao`, `chieu-sinh-dao-tao`, `tai-lieu`, `chinh-sach`,
   `gioi-thieu`, `lien-he`).
4. Một `switch($com)` đặt `$source` (file trong [sources/](../../sources/)), `$template` (đường dẫn trong
   [templates/](../../templates/) không có `_tpl.php`), `$type` và loại SEO. Các trang tra cứu:
   `tra-cuu-thong-tin`, `tra-cuu-qr-thanh-toan`, `tra-cuu-nhan-vien`, `dang-ky-hoc-cabin`,
   `tra-cuu-xang-dau`, `tra-cuu-qua-trinh-hoc`, `ly-thuyet-online`, `cong-giao-vien`.
5. [templates/index.php](../../templates/index.php) render `layout/head.php`, `css.php`, `seo.php`,
   `header.php`, slider hoặc breadcrumb, template của trang, rồi `footer.php`, `copy.php`, `addon.php`,
   `modal.php`, `js.php`.

Output được lọc bởi [wejnswpwhitespacefix.php](../../libraries/wejnswpwhitespacefix.php), một
output buffer loại bỏ khoảng trắng đầu trong các response text/HTML/XML.

### 4.2 Trang quản trị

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

[requick.php](../../libraries/requick.php) đọc `com` (phải khớp `^[a-zA-Z_]*$`, nếu không thì
`index`), `act`, `type`, `kind`, `val`, `idc`, `id`, `p`, sau đó thực hiện các bước kiểm tra session, phân quyền,
đăng nhập và CSRF như trên và include `admin/sources/$com.php` nếu file tồn tại (nếu không thì
`$template = "index"`). Mỗi file source `switch` theo `$act`, đặt `$template` (ví dụ
`news/man/items`) và các biến global được template sử dụng. `daotao` và `xangdau` là các
file dispatcher `require_once` nhiều file con từ
[admin/sources/daotao/](../../admin/sources/daotao/) và [admin/sources/xangdau/](../../admin/sources/xangdau/)
và tự gọi `admin_csrf_guard()` ([daotao.php](../../admin/sources/daotao.php),
[xangdau.php](../../admin/sources/xangdau.php)).

Khi chưa có quản trị viên đăng nhập, [admin/index.php](../../admin/index.php) render
`templates/user/login_tpl.php`; form đăng nhập được post tới [ajax_login.php](../../admin/ajax/ajax_login.php).

### 4.3 AJAX

- Công khai: [ajax/ajax_config.php](../../ajax/ajax_config.php) khởi động session, đặt mặc định
  `$_SESSION['lang']` là `vi` khi chưa có, tạo `$d`, `$func`, `$cache`, `$cart`, nạp file ngôn ngữ
  và `#_setting` đã cache. Không có lớp CSRF; tra cứu CCCD và tra cứu nhân viên dùng giới hạn
  tần suất theo IP ([rate_limit.php](../../libraries/rate_limit.php)).
- Quản trị: [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) dừng (die) nếu chưa đăng nhập, rồi
  gọi `admin_csrf_ajax_guard()` (token trong `X-CSRF-Token`, `_csrf` POST/GET). File này cũng cung cấp
  `admin_ajax_table_allowed()` / `admin_ajax_list_tables()`, một whitelist các bảng mà
  `ajax_status`, `ajax_stt` và `ajax_copy` được phép tác động.

## 5. Tầng cơ sở dữ liệu

[class.PDODb.php](../../libraries/class/class.PDODb.php) (bản port sang PDO của API MysqliDb, xem
[Readme-PDOBb.md](../../libraries/Readme-PDOBb.md)):

- Chuỗi kết nối `mysql:host=…;dbname=…;port=…;charset=utf8` được tạo trong `connect()`.
- `rawQuery($sql, $params)`, `rawQueryOne()`, `rawQueryValue()` thay `#_` bằng prefix và
  bind các tham số `?`. Các phương thức builder (`where`, `get`, `getOne`, `insert`, `update`, `delete`,
  `orderBy`, `join`, `paginate`, transaction) cũng có và được dùng cho insert/update.
- Constructor gọi `getAllSchema()`, hàm này đọc `information_schema.columns` của toàn bộ
  database ở mỗi request.
- Mọi raw query chứa `delete` đều được ghi log qua `createlogs()` vào thư mục `logs/` dưới
  document root (bị chặn truy cập web bởi `.htaccess`).
- Các module tính năng tự tạo hoặc sửa bảng của mình một cách idempotent lúc chạy, ví dụ
  `dt_ensure_tables()` trong [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php)
  (`CREATE TABLE IF NOT EXISTS table_dt_* … utf8mb4`) và
  [admin/sources/xangdau/schema.php](../../admin/sources/xangdau/schema.php). Các file
  `migration_*.sql` ở thư mục gốc chứa DDL ban đầu. Chi tiết: [DATABASE.md](DATABASE.md).

## 6. Cache

[class.FileCache.php](../../libraries/class/class.FileCache.php) lưu các mảng
`[expiry, data]` đã serialize trong `caches/cache_<md5(sql)>`. `getCache($sql, 'fetch'|'result', $ttl)` chạy
`rawQueryOne`/`rawQuery` khi cache miss. Bản ghi `#_setting` được cache 7200 s trên website công khai và
trong AJAX công khai. Trang quản trị xóa toàn bộ thư mục cache (`DeleteCache()`) ở mọi act `save*`, `delete*`
hoặc `capnhat` ([requick.php](../../libraries/requick.php)), trong các endpoint AJAX quản trị `ajax_status`, `ajax_stt`, `ajax_copy` và `ajax_filer`, và qua
`com=cache&act=delete` ([admin/sources/cache.php](../../admin/sources/cache.php)).

Asset tĩnh: `CssMinify`/`JsMinify` gộp CSS/JS (cờ debug trong `config.php`); asset quản trị dùng
`?v=filemtime(...)` để vô hiệu cache ([admin/index.php](../../admin/index.php)). Thumbnail được sinh
theo yêu cầu bởi `Functions::createThumb()` qua route `thumbs/…`.

## 7. Session

Session PHP gốc (`session_start()` ở đầu mỗi entry point). Các khóa quan sát được:

| Khóa | Chủ sở hữu |
|---|---|
| `$_SESSION['LoginAdmin']` (`$login_admin`) | Đăng nhập quản trị: `active`, `id`, `username`, `login_session`, `login_token` |
| `$_SESSION['list_quyen']` | Chuỗi quyền quản trị cho request hiện tại |
| `$_SESSION['admin_csrf']` | Token CSRF quản trị ([admin_csrf.php](../../libraries/admin_csrf.php)) |
| `$_SESSION['lang']` | Ngôn ngữ front-end hiện tại (bị ép là `vi`) |
| `$_SESSION['dt_gv']`, `dt_gv_csrf` | Đăng nhập và CSRF của cổng giáo viên ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) |
| `dt_*_csrf`, `xd_*_csrf` | Token form riêng theo tính năng trong các module đào tạo / xăng dầu |
| `ik_stage`, `dt_import_notice`, `dt_undo` | Dữ liệu tạm của import-kit, banner kết quả import, bộ đệm hoàn tác |
| `employee_lookup_tokens` | Tra cứu bảng lương nhân viên |
| `cart`, `sanphamyeuthich` | Tính năng cửa hàng cũ |

Session quản trị bị vô hiệu khi hash mật khẩu đã lưu thay đổi hoặc sau 24 h không
hoạt động, và một `user_token` mới được xoay vòng ở mỗi request để phát hiện đăng nhập đồng thời
([requick.php](../../libraries/requick.php)).

## 8. Upload file và file riêng tư

- Media công khai: [constant.php](../../libraries/constant.php) đảm bảo `upload/{file,elfinder,sync,excel,seopage,photo,temp,user,product,color,news,tags}`
  tồn tại và ghi `upload/.htaccess` chặn các phần mở rộng script/text.
- `Functions::uploadImage()` kiểm tra `post_max_size` và whitelist phần mở rộng, tránh trùng
  tên và copy/move file ([class.Functions.php](../../libraries/class/class.Functions.php)).
- Upload thư viện ảnh/file của quản trị đi qua [admin/ajax/ajax_upload.php](../../admin/ajax/ajax_upload.php)
  và [ajax_filer.php](../../admin/ajax/ajax_filer.php) (jQuery.filer).
- Thư mục gốc của elFinder là `upload/elfinder/` với allow-list MIME tường minh
  ([connector.minimal.php](../../admin/elfinder/php/connector.minimal.php)).
- Dữ liệu tạm khi import, lịch sử và bản sao lưu được ghi vào `backups/<sub>` qua `ik_private_dir()`
  ([import_kit.php](../../libraries/import_kit.php)); ảnh sửa chữa xe được lưu vào
  `private_upload/daotao/xe-sua-chua/` ([xe_suachua_lib.php](../../libraries/xe_suachua_lib.php)).
  Cả hai thư mục đều bị chặn bởi `.htaccess` và được phục vụ qua các action quản trị.
- Giới hạn upload trong Docker: `upload_max_filesize`/`post_max_size` 64M, `memory_limit` 256M,
  `max_execution_time` 300 ([Dockerfile](../../Dockerfile)); code import nâng `memory_limit` lên
  512M/1024M cho các workbook lớn.

## 9. Sinh file Excel, Word và PDF

| Nhu cầu | Cách triển khai |
|---|---|
| Đọc/ghi `.xls`/`.xlsx` | PHPExcel đi kèm ([libraries/PHPExcel.php](../../libraries/PHPExcel.php), [libraries/PHPExcel/](../../libraries/PHPExcel/)); writer `Excel2007` và `Excel5`, thường stream ra `php://output` |
| Đọc `.xlsx` lớn | Reader dạng streaming `ZipArchive` + `XMLReader` trong [excel_stream.php](../../admin/sources/xangdau/excel_stream.php) |
| `.xlsb` / định dạng không hỗ trợ | Chuyển sang `.xlsx` bằng LibreOffice headless (dự phòng Gnumeric `ssconvert`) trong [excel_convert.php](../../admin/sources/xangdau/excel_convert.php) |
| Xuất Word đơn hàng kiểu cũ | PHPWord beta 0.6.3 ([PHPWord.php](../../libraries/PHPWord.php)) với template [libraries/sample/order.docx](../../libraries/sample/order.docx) trong [admin/sources/word.php](../../admin/sources/word.php) |
| Chứng chỉ HTKH (`.docx`) | OOXML dựng thủ công, nén bằng `ZipArchive` trong [htkh_documents.php](../../admin/sources/daotao/htkh_documents.php) |
| PDF "Mẫu 03" kỳ thi | `.docx` dựng bằng `ZipArchive`, chuyển đổi qua `soffice --headless --convert-to pdf` với profile riêng cho mỗi lần gọi và `timeout 240` trong [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) |
| Mã QR | [phpqrcode.php](../../libraries/phpqrcode.php), [qr_helper.php](../../libraries/qr_helper.php), [ajax/qr_image.php](../../ajax/qr_image.php) |

Docker image cài `libreoffice-calc`, `libreoffice-writer`, `libreoffice-core`,
`fonts-dejavu`, `fonts-liberation` cho các thao tác chuyển đổi này.

## 10. Phân tách front và admin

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

- Website công khai không bao giờ include `admin/sources`. Cổng giáo viên
  ([sources/cong_giaovien.php](../../sources/cong_giaovien.php)) dùng lại các thư viện chung
  (`daotao_lib.php`, `daotao_gv_auth.php`, `payroll_monthly.php`, `lichon_lib.php`) với khóa
  session và token CSRF riêng.
- Cấu hình loại nội dung ([config-type.php](../../libraries/config-type.php)) chỉ được nạp bởi
  trang quản trị; router công khai thay vào đó hard-code `$requick` và `switch($com)` của nó.
- Cả hai phía dùng chung một database.

## 11. Sơ đồ thư mục

| Đường dẫn | Nội dung |
|---|---|
| [index.php](../../index.php), [404.php](../../404.php) | Front controller công khai và trang 404 |
| [sources/](../../sources/) | Controller trang công khai (`news`, `static`, `contact`, `tracuu*`, `dangky_cabin`, `cong_giaovien`, `lythuyet_online`, …) |
| [templates/](../../templates/) | Template công khai (`layout/`, `index/`, `news/`, `tracuu/`, `daotao/`, `xangdau/`, `cabin/`, …) |
| [ajax/](../../ajax/) | Endpoint AJAX công khai |
| [paging_ajax/](../../paging_ajax/) | Phân trang AJAX kiểu cũ |
| [admin/index.php](../../admin/index.php) | Front controller quản trị và khung HTML (cấu hình CKEditor inline) |
| [admin/sources/](../../admin/sources/) | Controller quản trị; các module con [daotao/](../../admin/sources/daotao/) (đào tạo) và [xangdau/](../../admin/sources/xangdau/) (xăng dầu) |
| [admin/templates/](../../admin/templates/) | Template quản trị (`<com>/man/items_tpl.php`, `layout/`, `daotao/`, `xangdau/`, `import/`, `user/`) |
| [admin/ajax/](../../admin/ajax/) | Endpoint AJAX quản trị |
| [admin/assets/](../../admin/assets/) | AdminLTE, jQuery 3.4.1, plugin, `admin-csrf.js`, `daotao.js`, `import-kit.js`, … |
| [admin/ckeditor/](../../admin/ckeditor/), [admin/elfinder/](../../admin/elfinder/) | Trình soạn thảo rich-text và trình quản lý file |
| [libraries/](../../libraries/) | Cấu hình, router/requick, thư viện tính năng, PHPExcel/PHPWord/PHPMailer/phpqrcode đi kèm |
| [libraries/class/](../../libraries/class/) | Các class được autoload |
| [libraries/type/](../../libraries/type/) | Khai báo loại nội dung (`news`, `product`, `photo`, `static`, `newsletter`, `tags`) |
| [libraries/lang/](../../libraries/lang/) | File hằng ngôn ngữ |
| [assets/](../../assets/) | CSS/JS/font/plugin công khai, asset giao diện theo mùa |
| `upload/`, `thumbs/`, `watermark/`, `caches/` | Media lúc chạy, thumbnail sinh ra, file cache |
| `backups/`, `private_upload/` | Dữ liệu riêng tư lúc chạy (bị chặn truy cập web) |
| [scripts/](../../scripts/) | Test regression và script bảo trì (bị chặn truy cập web) |
| [openspec/](../../openspec/) | Đề xuất thay đổi/spec (OpenSpec) |
| `migration_*.sql`, `daotaola6686_db.sql` | Migration schema và bản dump DB |
| [Dockerfile](../../Dockerfile), [docker-compose.yml](../../docker-compose.yml), [start.sh](../../start.sh), [fly.toml](../../fly.toml), [render.yaml](../../render.yaml) | Container và hosting (xem [INFRASTRUCTURE.md](INFRASTRUCTURE.md)) |
| `verification-fixtures/`, `mau_import_daotao/` | Bảng tính mẫu cho import/test (bị chặn truy cập web) |

## 12. Các đặc điểm kiến trúc đã biết

- Trạng thái global: các service và dữ liệu request là biến global (`$d`, `$func`, `$config`, `$com`, `$act`,
  `$type`, `$template`, `$items`…) được chia sẻ giữa source và template qua `global`.
- Không có xử lý exception tập trung; lỗi bị ẩn khi `website.error-reporting` là false
  (`error_reporting(0)`).
- `Functions::transfer()` include `./templates/layout/transfer.php` tương đối theo entry point
  ([công khai](../../templates/layout/transfer.php), [quản trị](../../admin/templates/layout/transfer.php)) để hiển thị thông báo + chuyển hướng, rồi exit;
  đây là cách chuẩn để kết thúc một action quản trị.
- Thay đổi schema được áp dụng lười (lazy) bởi code tính năng lúc xử lý request thay vì qua một
  công cụ chạy migration.
