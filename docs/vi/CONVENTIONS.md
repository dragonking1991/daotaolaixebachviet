<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/CONVENTIONS.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Quy ước viết code

Các quy ước thực tế quan sát được trong code base (không phải quy tắc mong muốn). Khi sửa code, hãy theo
style của file xung quanh. Xem [ARCHITECTURE.md](ARCHITECTURE.md) để biết luồng request và
[EXTENSIONS.md](EXTENSIONS.md) để có hướng dẫn từng bước.

## 1. File và thư mục

| Loại | Quy ước | Ví dụ |
|---|---|---|
| Controller admin | `admin/sources/<com>.php`; module lớn được tách thành `admin/sources/<com>/<topic>.php` và được dispatcher `require_once` | [admin/sources/daotao.php](../../admin/sources/daotao.php) → [admin/sources/daotao/khoa.php](../../admin/sources/daotao/khoa.php) |
| Template admin | `admin/templates/<com>/<kind>/<name>_tpl.php`; `$template` được gán **không có** hậu tố `_tpl.php` | `$template = "news/man/items"` → [items_tpl.php](../../admin/templates/news/man/items_tpl.php) |
| Controller public | `sources/<source>.php` | [sources/tracuu_daotao.php](../../sources/tracuu_daotao.php) |
| Template public | `templates/<area>/<name>_tpl.php`; phần dùng chung trong `templates/layout/*.php` (không hậu tố) | [templates/daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) |
| Class | `libraries/class/class.<ClassName>.php` (được autoloader require) | [class.FileCache.php](../../libraries/class/class.FileCache.php) |
| Library tính năng | `libraries/<feature>_lib.php`, `<feature>_config.php` | [lichon_lib.php](../../libraries/lichon_lib.php), [xangdau_config.php](../../libraries/xangdau_config.php) |
| Config loại nội dung | `libraries/type/config-type-<table>.php` | [config-type-news.php](../../libraries/type/config-type-news.php) |
| AJAX | `ajax/<name>.php` / `admin/ajax/ajax_<name>.php` | [admin/ajax/ajax_status.php](../../admin/ajax/ajax_status.php) |
| Migration | `migration_<feature>.sql` ở thư mục gốc | [migration_daotao.sql](../../migration_daotao.sql) |
| Test hồi quy | `scripts/regression_<feature>.php` (hoặc `.sh`) | [regression_lichon.php](../../scripts/regression_lichon.php) |
| Spec / đề xuất thay đổi | `openspec/changes/<kebab-case-change>/` | [add-vehicle-repair-log](../../openspec/changes/add-vehicle-repair-log/) |

File source và library bắt đầu bằng một guard chặn truy cập trực tiếp, ví dụ
`if(!defined('SOURCES')) die("Error");` ([static.php](../../admin/sources/static.php)) hoặc
`if(!defined('LIBRARIES')) die("Error");` ([config.php](../../libraries/config.php)).

## 2. Style code

- Thụt lề chủ yếu bằng **tab**; một số file (ví dụ [index.php](../../index.php),
  [autoload.php](../../libraries/autoload.php)) dùng 4 dấu cách. Giữ style sẵn có của file.
- Dấu ngoặc nhọn: style Allman cho khối `if`/`function` trong file cũ; `if(...) statement;` một dòng
  phổ biến trong code daotao/xangdau mới hơn.
- Dùng hàm thủ tục với **prefix module** thay vì class hay namespace:

| Prefix | Khu vực | Vị trí ví dụ |
|---|---|---|
| `dt_` | Quản lý đào tạo (`daotao`) | [admin/sources/daotao/](../../admin/sources/daotao/), [daotao_lib.php](../../libraries/daotao_lib.php) |
| `xd_` | Quản lý chi phí xăng dầu (`xangdau`) | [admin/sources/xangdau/](../../admin/sources/xangdau/) |
| `ik_` | Bộ import dùng chung | [import_kit.php](../../libraries/import_kit.php) |
| `lo_` | Lịch ôn tập (`lịch ôn`) | [lichon_lib.php](../../libraries/lichon_lib.php) |
| `cabin_` | Lịch cabin | [cabin_config.php](../../libraries/cabin_config.php) |
| `season_theme_` | Giao diện theo mùa | [season_theme.php](../../libraries/season_theme.php) |
| `admin_csrf_` | CSRF admin | [admin_csrf.php](../../libraries/admin_csrf.php) |
| `rate_limit_` | Giới hạn tần suất tra cứu công khai | [rate_limit.php](../../libraries/rate_limit.php) |
| `payrollMonthly*` (camelCase) | Bảng lương tháng | [payroll_monthly.php](../../libraries/payroll_monthly.php) |

- Biến global là cơ chế phụ thuộc: hàm bắt đầu bằng `global $d, $func, $config, ...;`.
- Action kết thúc bằng `$func->transfer($message, $url, $success)` (hiển thị trang thông báo rồi thoát) hoặc
  `$func->redirect($url)`.
- Comment và chuỗi hiển thị cho người dùng viết bằng tiếng Việt. Một số comment trong
  [class.PDODb.php](../../libraries/class/class.PDODb.php) bị lỗi mã hóa (UTF-8 bị mã hóa hai lần); đừng
  "sửa" chúng trong các thay đổi không liên quan.
- Library tính năng chặn khai báo lại bằng `if(!function_exists('...'))` ở nơi có thể bị include
  hai lần ([xangdau_config.php](../../libraries/xangdau_config.php)).

### 2.1 Ký tự xuống dòng (bắt buộc giữ nguyên)

243 trong số 748 file `*.php` được track dùng ký tự xuống dòng **CRLF** (đo bằng `file` trên
`git ls-files '*.php'`), gồm [admin/index.php](../../admin/index.php),
[admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php), phần lớn `admin/sources/*.php` cũ
(`news`, `product`, `static`, `excel`, `word`, …) và nhiều template cũ. Repository không có
`.gitattributes` hay `.editorconfig`, nên không có gì chuẩn hóa chúng. Khi sửa một
file, hãy giữ nguyên ký tự xuống dòng của nó; file bị trộn lẫn hoặc bị chuyển đổi sẽ tạo diff toàn bộ file.

## 3. Tham số request: `com`, `act`, `type`

URL admin có dạng `admin/index.php?com=<module>&act=<action>&type=<content-type>&id=<id>&p=<page>`.

- `com` chọn `admin/sources/<com>.php`; phải khớp `^[a-zA-Z_]*$`, nếu không sẽ thành
  `index` ([requick.php](../../libraries/requick.php)).
- `act` là key của `switch` bên trong source. Các module CRUD cũ dùng `man` (danh sách), `add`, `edit`,
  `save`, `delete`, `capnhat` (cập nhật bản ghi đơn/tĩnh), với hậu tố theo cấp: `man_list`,
  `man_cat`, `man_item`, `man_sub`, `save_list`, `delete_cat`, … Các module daotao/xangdau dùng
  act dạng camelCase (`khoaAdd`, `uploadHocvienExcel`, `exportTaichinh`, `crudDeleteSelected`).
- `type` chọn một loại nội dung đã cấu hình (ví dụ `tin-tuc`, `gplx`, `logo`) khai báo trong
  `$config[<com>][<type>]` (xem [EXTENSIONS.md](EXTENSIONS.md#2-add-a-content-type)).
- Các biến request khác được đọc tập trung: `kind`, `val`, `idc`, `id`, `p` (`$curPage`).
- Trên site công khai, `$com` là một slug (`tin-tuc`, `tra-cuu-qua-trinh-hoc`, …) được phân giải bởi
  [router.php](../../libraries/router.php).

## 4. Truy cập database

- Luôn viết tên bảng với placeholder `#_`: `select * from #_setting`.
  `PDODb::rawQuery()` thay nó bằng prefix đã cấu hình `table_`
  ([class.PDODb.php](../../libraries/class/class.PDODb.php), [config.php](../../libraries/config.php)).
  Ngoại lệ: DDL `CREATE TABLE IF NOT EXISTS table_dt_…` trong
  [daotao/schema.php](../../admin/sources/daotao/schema.php) dùng prefix cố định.
- Bind giá trị bằng placeholder `?`:
  `$d->rawQueryOne("select id from #_user where id = ? limit 0,1", array($id))`.
- Với danh sách `IN (...)`, tạo các placeholder: `implode(',', array_fill(0, count($v), '?'))`
  ([ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php)).
- Định danh (tên bảng/cột) không thể bind; thay vào đó chúng được kiểm tra theo whitelist,
  ví dụ `admin_ajax_table_allowed()` và `in_array($loai, array('hienthi','noibat'), true)` trong
  [ajax_status.php](../../admin/ajax/ajax_status.php).
- Id số nguyên được ép kiểu bằng `(int)` trước khi dùng.
- Insert/update thường dùng builder: `$d->where('id', $id); $d->update($table, $data);`,
  `$d->insert('table', $data)` (prefix được thêm tự động).
- Cú pháp limit kiểu cũ `limit 0,1` xuất hiện khắp nơi.
- Tên cột phổ biến: `id`, `type`, `stt` (thứ tự sắp xếp), `hienthi` (cờ hiển thị), `noibat`
  (nổi bật), `ngaytao`/`ngaysua` (tạo/sửa, số nguyên Unix time trong bảng cũ),
  `ten<lang>`, `tenkhongdau<lang>`, `mota<lang>`, `noidung<lang>`, `photo`, `options` (JSON).

## 5. Escape và xử lý đầu vào

- Các biến request tập trung được đưa qua `htmlspecialchars()` ở đầu vào trong
  [requick.php](../../libraries/requick.php) và [router.php](../../libraries/router.php). Đây là
  làm sạch đầu vào, không thay thế cho việc escape đầu ra.
- Code mới hơn escape ở đầu ra với các flag tường minh:
  `htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8')` — ví dụ `ik_esc()` trong
  [import_kit.php](../../libraries/import_kit.php) và closure `$e` trong
  [ajax/tracuu.php](../../ajax/tracuu.php). Các template trong `admin/templates/daotao/` gọi
  `htmlspecialchars()` trực tiếp (hơn 400 lần).
- JSON nhúng trong HTML dùng `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`
  ([admin/index.php](../../admin/index.php)).
- Lệnh shell đặt mọi tham số trong `escapeshellarg()`
  ([excel_convert.php](../../admin/sources/xangdau/excel_convert.php),
  [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php)).
- So sánh bí mật dùng `hash_equals()` ([admin_csrf.php](../../libraries/admin_csrf.php)).

## 6. Bảo vệ CSRF

Admin: [libraries/admin_csrf.php](../../libraries/admin_csrf.php) + [admin/assets/js/admin-csrf.js](../../admin/assets/js/admin-csrf.js).

- Một token mỗi phiên: `$_SESSION['admin_csrf']` (`admin_csrf_token()`), được chấp nhận từ
  `$_POST['_csrf']`, `$_GET['_csrf']` hoặc header `X-CSRF-Token` (`admin_csrf_valid()`).
- `admin_csrf_modules()` liệt kê các **act GET chỉ đọc** của `daotao` và `xangdau`. Với hai
  module này, mọi POST và mọi act GET *không* có trong danh sách đều cần token — nên act mới
  được bảo vệ mặc định. Dispatcher của chúng tự gọi `admin_csrf_guard('daotao'|'xangdau', $act)`.
- Mọi module khác: [requick.php](../../libraries/requick.php) gọi `admin_csrf_guard()`; mọi POST
  (trừ `com=user&act=login`) cần token, và GET cần token khi act khớp
  `^(save|delete|create|sync|upload[A-Z])`.
- Các endpoint `admin/ajax/*` yêu cầu token qua `admin_csrf_ajax_guard()` trong
  [ajax_config.php](../../admin/ajax/ajax_config.php).
- JS tự động chèn token vào form, link cùng origin, thuộc tính `data-url`,
  node được thêm động (MutationObserver), submit có `formaction`, và jQuery AJAX (header `X-CSRF-Token`).
  Danh sách chỉ đọc được truyền sang JS qua `window.ADMIN_CSRF.readOnly`, nên PHP và JS thống nhất.
- Một số màn hình daotao/xangdau và cổng giáo viên còn giữ token riêng theo tính năng
  (`dt_gv_csrf`, `dt_finance_csrf`, `xd_course_csrf`, …) trong session
  ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)).
- elFinder: các lệnh không chỉ đọc yêu cầu đăng nhập + token hợp lệ ([admin/index.php](../../admin/index.php)).

## 7. Phân quyền

- Chuỗi quyền theo dạng **`<com>_<act>_<type>`** hoặc `<com>_<act>` khi không có type
  ([requick.php](../../libraries/requick.php)), ví dụ `news_man_tin-tuc`, `product_man_gplx`,
  `static_capnhat_gioi-thieu`.
- Act `save*` được chấp nhận với quyền `add`/`edit`/`capnhat` tương ứng.
- Có alias cấp module cho `cabin`, `hoadon`, `xangdau`, `daotao` (ví dụ `daotao_man`,
  `xangdau_view`, `product_man_cabin`).
- Đào tạo dùng key chi tiết hơn `daotao_<section>_<action>` (`view|edit|delete|import|export`, cùng với
  các action riêng cho tài chính `tamung|thanhtoan|change|cauhinh`; `approve` của tài chính chỉ phân giải thành `daotao_man`),
  được phân giải bởi `dt_p($section, $action)` và kiểm tra bởi `dt_guard()` /
  `dt_can()` trong [admin/sources/daotao.php](../../admin/sources/daotao.php).
- Người dùng tên `admin` (hoặc chế độ `debug-developer`) bỏ qua kiểm tra
  (`Functions::check_permission()`). Mục menu được ẩn bằng `check_access()`
  ([menu.php](../../admin/templates/layout/menu.php)). Ma trận đầy đủ: [ROLES.md](ROLES.md).

## 8. Bảng thuật ngữ định danh tiếng Việt

| Định danh | Tiếng Việt | Nghĩa |
|---|---|---|
| `daotao`, `dt_` | đào tạo | đào tạo (module quản lý khóa học lái xe) |
| `xangdau`, `xd_` | xăng dầu | nhiên liệu; module hoàn chi phí xăng dầu |
| `hocvien`, `hv` | học viên | học viên / người học |
| `giaovien`, `gv` | giáo viên | giáo viên hướng dẫn / giáo viên |
| `khoa` | khóa (học) | khóa học / lứa học (`ma_khoa` = mã khóa) |
| `hang` | hạng (GPLX) | hạng giấy phép (B, C1, CE, …) |
| `xe` | xe | xe tập lái |
| `xe_suachua`, `suachua` | sửa chữa | nhật ký sửa chữa xe |
| `thanhly` | thanh lý | thanh lý xe |
| `lythuyet` | lý thuyết | bài học/kết quả lý thuyết |
| `mophong` | mô phỏng | bài thi mô phỏng (nhận biết tình huống nguy hiểm) |
| `cabin`, `cabinkq` | cabin (kết quả) | buổi học cabin mô phỏng (kết quả) |
| `hinh`, `thuchanh_hinh` | thực hành trong hình | thực hành trong sân (sân tập kín) |
| `dat` | DAT | thực hành trên đường được thiết bị DAT ghi nhận (giờ/km) |
| `tonghop` | tổng hợp | tổng hợp / tổng quan điều kiện |
| `kythi` | kỳ thi | kỳ thi nội bộ |
| `sathach`, `kysathach` | (kỳ) sát hạch | (kỳ) sát hạch cấp giấy phép chính thức |
| `lichon` | lịch ôn | lịch ôn / luyện tập trước kỳ thi |
| `ketquadaotao`, `ketqua` | kết quả | kết quả |
| `htkh` | hoàn thành khóa học | giấy chứng nhận hoàn thành khóa học |
| `luutru` | lưu trữ | lưu trữ (lưu trữ file import) |
| `thongke` | thống kê | thống kê |
| `taichinh` | tài chính | tài chính |
| `tamung` | tạm ứng | khoản tạm ứng |
| `thanhtoan`, `thanh_toan` | thanh toán | thanh toán / quyết toán |
| `duyet` | duyệt | phê duyệt |
| `ketoan` | kế toán | kế toán (kiểm tra) |
| `hoadon` | hóa đơn | hóa đơn |
| `bangke` | bảng kê | bảng kê chi tiết |
| `quyettoan` | quyết toán | quyết toán cuối cùng |
| `dinh_muc` | định mức | hạn mức được cấp |
| `loc` | lọc | lọc (màn hình lọc thanh toán) |
| `xuat` | xuất | xuất file |
| `tracuu` | tra cứu | tra cứu công khai |
| `dangky` | đăng ký | đăng ký |
| `nhanvien` | nhân viên | nhân viên (tra cứu lương) |
| `cccd` | căn cước công dân | số căn cước công dân |
| `gplx` | giấy phép lái xe | giấy phép lái xe |
| `gxn` | giấy xác nhận | giấy xác nhận |
| `conggv`, `cong-giao-vien` | cổng giáo viên | cổng giáo viên |
| `quyen`, `nhomquyen` | quyền, nhóm quyền | quyền, nhóm quyền |
| `hienthi` | hiển thị | cờ hiển thị |
| `noibat` | nổi bật | cờ nổi bật |
| `stt` | số thứ tự | thứ tự sắp xếp |
| `ten`, `hoten` | tên, họ tên | tên, họ tên |
| `tenkhongdau` | tên không dấu | slug ASCII |
| `mota`, `noidung` | mô tả, nội dung | mô tả, nội dung |
| `ngaytao`, `ngaysua` | ngày tạo/sửa | thời gian tạo / cập nhật |
| `ngaysinh` | ngày sinh | ngày sinh |
| `capnhat` | cập nhật | cập nhật (act sửa một bản ghi) |
| `man` | (quản lý) | act danh sách/quản lý |
| `chieu-sinh` | chiêu sinh | tuyển sinh |
| `so_thanh_chu` | số thành chữ | đổi số thành chữ tiếng Việt |

Viết tắt `CE` là một hạng giấy phép (xe tải kéo rơ-moóc), không phải từ viết tắt trong code; nó xuất hiện trong
các bảng `xd_ce_*` và act `ce` ([README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md)).

## 9. Test hồi quy

Không có PHPUnit. Mỗi `scripts/regression_*.php` là một script CLI độc lập, có đặc điểm:

- từ chối chạy ngoài CLI (`PHP_SAPI !== 'cli'`) và thư mục bị chặn truy cập web bởi
  [.htaccess](../../.htaccess);
- định nghĩa `LIBRARIES`/`SOURCES`, require các library/source thật cần test, và stub những gì
  không cần (ví dụ một `$func` giả có `transfer()` ném exception);
- assert bằng một helper cục bộ ném `RuntimeException`, in `PASS …`/`OK …` và thoát với
  mã khác 0 khi thất bại ([regression_xd_roster.php](../../scripts/regression_xd_roster.php),
  [regression_security_hardening.php](../../scripts/regression_security_hardening.php));
- khi động đến DB, clone bảng sang bản sao `CREATE TEMPORARY TABLE` để dữ liệu thật không bị
  thay đổi ([regression_xd_roster.php](../../scripts/regression_xd_roster.php)).

Máy host không cần PHP; chạy bên trong container web (service `web`, container
`bachviet_web` trong [docker-compose.yml](../../docker-compose.yml)):

```bash
docker compose exec -T web php scripts/regression_lichon.php
docker compose exec -T web php scripts/regression_xd_roster.php --local-db
```

| Nhóm | Script |
|---|---|
| Cần `--local-db` (kết nối tới DB đã cấu hình) | `regression_dat_eligibility`, `regression_finance_payment_common`, `regression_finance_source`, `regression_import_kit`, `regression_security_audit`, `regression_tonghop_quahan`, `regression_xd_ce_settlement`, `regression_xd_courses`, `regression_xd_roster` |
| `--local-db` kèm file fixture | `regression_kythi_outcomes --local-db <result.xls>`, `regression_kythi_ttsh --local-db <Mau_TTSH.xls>`, `regression_sathach_summary --local-db <summary.xlsx> [oto.xlsm moto.xlsm]` (hoặc `--selected-period-only`), `regression_update8 --local-db [samples-dir] [--payments-only]` |
| Kết nối DB không cần flag | `regression_gv_sathach`, `regression_gv_xd_payment` |
| Tham số khác | `regression_hinh admin\|portal`, `regression_htkh [output-directory]` |
| Không kết nối DB trực tiếp | tất cả script còn lại (ví dụ `regression_lichon`, `regression_season_theme`, `regression_security_hardening`, `regression_course_options`, `regression_xd_loc_*`) |
| Shell (chạy qua Docker) | `regression_import_gplx_gxn_qr.sh`, `regression_payroll_employee_v2.sh` (`bash scripts/<name>.sh`) |

## 10. Commit và quản lý thay đổi

Theo `git log` (149 commit trên nhánh này):

- Style phổ biến nhất giống Conventional Commits: `feat: …` (40), `feat(<scope>): …` với scope
  như `xangdau`, `cabin`, `tracuu`, `kysathach`, `employee`, `finance`, và `fix: …`.
- Nhiều commit cũ hơn dùng văn bản tự do bắt đầu bằng `Add`, `Enhance`, `Refactor`, `Implement`,
  `update`, `Fix:`. Không có ràng buộc (không tìm thấy commit hook kiểm tra message).
- Message chủ yếu bằng tiếng Anh; tài liệu tính năng và comment bằng tiếng Việt.
- Tính năng lớn được đặc tả trước trong [openspec/changes/](../../openspec/changes/)
  (`proposal.md`, `design.md`, `tasks.md`, `specs/`), cấu hình bởi
  [openspec/config.yaml](../../openspec/config.yaml).
- Thay đổi hành vi mà người dùng thấy được ghi lại trong các README tiếng Việt
  (các mục "Update N" của [README-ADMIN.md](../../README-ADMIN.md),
  [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md)).
