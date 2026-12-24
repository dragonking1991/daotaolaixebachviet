<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/EXTENSIONS.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Hướng dẫn mở rộng

Các công thức từng bước để thêm tính năng theo đúng phong cách mà code base đang dùng. Hãy đọc
[ARCHITECTURE.md](ARCHITECTURE.md) (luồng request) và [CONVENTIONS.md](CONVENTIONS.md) (đặt tên,
CSRF, phân quyền, CRLF) trước. Mọi đường dẫn đều tính từ thư mục gốc của repository.

> Quy tắc chung
> - Giữ nguyên kiểu xuống dòng (nhiều file PHP dùng CRLF) và thụt lề hiện có của từng file.
> - Dùng tên bảng `#_` và placeholder `?` với `$d->rawQuery*()`; whitelist mọi identifier.
> - Escape output bằng `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')`.
> - Thêm `scripts/regression_<feature>.php` cho logic không đơn giản.

## 1. Thêm module admin (`com`)

Request admin được [libraries/requick.php](../../libraries/requick.php) điều phối tới
`admin/sources/<com>.php`, file này gán `$template`; sau đó [admin/index.php](../../admin/index.php)
include `admin/templates/<template>_tpl.php`. Một bản cài đặt mẫu gọn nhẹ là
[admin/sources/kysathach.php](../../admin/sources/kysathach.php) với template trong
[admin/templates/kysathach/](../../admin/templates/kysathach/).

### 1.1 Controller

Tạo `admin/sources/<com>.php` (tên phải khớp `^[a-zA-Z_]*$`):

```php
<?php
if(!defined('SOURCES')) die("Error");

switch($act)
{
	case "man":
		if(mymod_permission_denied(array('mymod_man'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		mymod_list();
		$template = "mymod/man/items";
		break;
	case "save":
		if(mymod_permission_denied(array('mymod_man'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		mymod_save();
		break;
	default:
		$template = "404";
}
```

- Helper phân quyền trong `kysathach.php` (`kysathach_permission_denied()`) trả về `false` khi
  `$func->check_permission()` là false (user `admin` / chế độ developer), ngược lại thì kiểm tra
  `$_SESSION['list_quyen']`.
- [requick.php](../../libraries/requick.php) đã từ chối user thiếu quyền `<com>_<act>[_<type>]`
  khi `$config['permission']` là true ([config-type.php](../../libraries/config-type.php)). Nếu
  module của bạn dùng một quyền duy nhất cho nhiều act (như `kysathach_man`), hãy thêm khối alias trong
  `requick.php` cạnh các khối `cabin`/`hoadon`/`xangdau`/`daotao` sẵn có; nếu không, user sẽ cần
  một quyền cho mỗi act. Lưu ý requick.php bỏ qua kiểm tra của chính nó với các act `saveImages` và
  `uploadExcel`, nên các act đó phải được bảo vệ bên trong controller (kysathach có làm việc này).
- Kết thúc các action ghi dữ liệu bằng `$func->transfer(<message>, "index.php?com=mymod&act=man", true)`.
- Đặt tên act ghi là `save…`, `delete…`, `capnhat`: các act này tự động xoá file cache
  (danh sách `$cacheAction` trong requick.php) và các act `save*` thừa hưởng quyền add/edit.

### 1.2 Template

Tạo `admin/templates/<com>/man/items_tpl.php` (danh sách) và `item_add_tpl.php` (form). Sao chép
markup của một module có sẵn (card AdminLTE, nút trong `.card-footer`). Form POST tới
`index.php?com=<com>&act=save`; token CSRF được chèn bởi
[admin-csrf.js](../../admin/assets/js/admin-csrf.js), nhưng thêm tường minh
`<input type="hidden" name="_csrf" value="<?=admin_csrf_token()?>">` cũng không sao.

### 1.3 CSRF

- Các module cũ được bảo vệ bởi lời gọi `admin_csrf_guard()` trong requick.php: mọi POST và các act GET
  bắt đầu bằng `save|delete|create|sync|upload[A-Z]` đều cần token. Tránh tạo act GET thay đổi trạng thái
  với tên khác.
- Nếu module cần dùng mô hình chặt hơn của daotao/xangdau (mọi act đều cần token trừ khi được
  liệt kê là chỉ đọc), hãy thêm nó vào `admin_csrf_modules()` trong
  [libraries/admin_csrf.php](../../libraries/admin_csrf.php). Khi đó requick.php tự động bỏ qua guard
  chung cho `com` đó (`if(!isset($csrfModules[$com])) admin_csrf_guard(...)`), nên bạn
  phải gọi `admin_csrf_guard('<com>', $act)` ở đầu controller như
  [daotao.php](../../admin/sources/daotao.php) làm. Thêm một case vào
  [regression_security_hardening.php](../../scripts/regression_security_hardening.php).

### 1.4 Menu

Thêm một mục vào [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php), theo
mẫu khối `kysathach`. `$func->check_access($com, $act, $type, null, 'phrase-1')` trả về **true khi
user thiếu** quyền `<com>_<act>[_<type>]`; menu dùng nó để thêm `d-none` khi `$kiemtra` là true
(được requick.php gán cho user bị giới hạn).

### 1.5 Checkbox phân quyền

Thêm các card `<input type="checkbox" name="dataQuyen[]" value="mymod_man">` vào
[admin/templates/user/admin/permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php)
(xem các card `kysathach` và `xangdau`). Giá trị được lưu trong `#_permission` theo từng nhóm quyền
và được requick.php nạp lại vào `$_SESSION['list_quyen']` ở mỗi request admin. Ghi tài liệu các key mới
trong [ROLES.md](ROLES.md).

### 1.6 Bảng cơ sở dữ liệu

- Các module cũ đi kèm một file SQL ở thư mục gốc (ví dụ [migration_daotao.sql](../../migration_daotao.sql)).
- Các module mới hơn tạo/nâng cấp bảng lúc chạy bằng `CREATE TABLE IF NOT EXISTS` +
  kiểm tra cột: `dt_ensure_tables()` trong
  [admin/sources/daotao/schema.php](../../admin/sources/daotao/schema.php) (được gọi bởi `dt_guard()`)
  và [admin/sources/xangdau/schema.php](../../admin/sources/xangdau/schema.php). Dùng
  `utf8mb4` cho bảng mới như các module này. Xem [DATABASE.md](DATABASE.md).

### 1.7 Thêm một mục trong `daotao`

1. Cài đặt `admin/sources/daotao/<section>.php` với các hàm `dt_<section>_*()` và
   `require_once` nó ở đầu [daotao.php](../../admin/sources/daotao.php).
2. Thêm các dòng `case` dùng `dt_guard(dt_p('<section>', 'view|edit|delete|import|export'))` và gán
   `$template = 'daotao/<section>/items'`.
3. Thêm các act GET chỉ đọc vào danh sách `daotao` trong `admin_csrf_modules()`; mọi act khác khi đó sẽ
   yêu cầu token.
4. Thêm mục vào `$dt_perm_sections` trong
   [permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php) để
   sinh ra các checkbox `daotao_<section>_<action>`.
5. Thêm link menu; menu đào tạo được kiểm tra bởi
   [regression_training_menu.php](../../scripts/regression_training_menu.php).
6. Với import Excel, thêm một spec vào `ik_specs()` trong
   [libraries/import_kit.php](../../libraries/import_kit.php) (tiêu đề, mục, URL upload/danh sách,
   cột bắt buộc/tuỳ chọn, dòng mẫu, ghi chú); việc này cung cấp các tính năng tải template, xem trước, lịch sử
   và file lỗi của import kit.

## 2. Thêm loại nội dung

Các module chung (`product`, `news`, `static`, `photo`, `newsletter`) được điều khiển bởi các mảng
`$config[<module>][<type>]` do [libraries/config-type.php](../../libraries/config-type.php) nạp
từ:

| File | Module | Các type hiện có |
|---|---|---|
| [config-type-product.php](../../libraries/type/config-type-product.php) | `product` | `gplx`, `nhan-vien`, `gxn`, `qr`, `cabin` |
| [config-type-news.php](../../libraries/type/config-type-news.php) | `news` | `chieu-sinh-dao-tao`, `tin-tuc`, `dao-tao`, `tai-lieu`, `cam-nhan`, … |
| [config-type-static.php](../../libraries/type/config-type-static.php) | `static` | `gioi-thieu`, `lien-he`, `tra-cuu`, `tra-cuu-nhan-vien`, `footer` |
| [config-type-photo.php](../../libraries/type/config-type-photo.php) | `photo` (`photo_static`, `man_photo`) | `logo`, `favicon`, `slide`, `doitac`, … |
| [config-type-newsletter.php](../../libraries/type/config-type-newsletter.php) | `newsletter` | xem file |

Các bước:

1. Sao chép một khối có sẵn và đổi `$nametype`:

   ```php
   $nametype = "my-type";
   $config['news'][$nametype]['title_main'] = "Tiêu đề quản trị";
   $config['news'][$nametype]['dropdown'] = false;  // group under a dropdown in the menu
   $config['news'][$nametype]['list'] = false;      // level-1 categories (news_list)
   $config['news'][$nametype]['slug'] = true;       // tenkhongdau<lang> field
   $config['news'][$nametype]['images'] = true;
   $config['news'][$nametype]['mota'] = true;
   $config['news'][$nametype]['noidung'] = true;
   $config['news'][$nametype]['noidung_cke'] = true; // CKEditor
   $config['news'][$nametype]['seo'] = true;
   $config['news'][$nametype]['width'] = 400; $config['news'][$nametype]['height'] = 300;
   $config['news'][$nametype]['thumb'] = '100x70x1';
   $config['news'][$nametype]['img_type'] = '.jpg|.gif|.png|.jpeg';
   ```

2. Menu admin tự động duyệt `$config['news']` (và các mảng module khác)
   ([menu.php](../../admin/templates/layout/menu.php)); các type có trong mảng `$disabled` của nó sẽ bị
   bỏ qua. Source admin từ chối các type không có trong `$config` (ví dụ đoạn kiểm tra ở đầu
   [news.php](../../admin/sources/news.php)).
3. Quyền là `news_man_my-type`, `news_add_my-type`, … (sinh ra từ type).
4. Với trang đích SEO, thêm type vào `$config['seopage']['page']` trong
   [config-type.php](../../libraries/config-type.php).
5. Để công khai ra ngoài, làm theo mục 3 (thêm một `case` và, với URL dạng slug, một dòng `$requick`).

## 3. Thêm trang / route công khai

URL công khai được phân giải bởi [libraries/router.php](../../libraries/router.php): AltoRouter ánh xạ
`/<com>` thành `$com`, `$requick` phân giải slug của bản ghi, rồi `switch($com)` gán `$source`,
`$template`, `$type`. [index.php](../../index.php) include `sources/<source>.php`, và
[templates/index.php](../../templates/index.php) render `templates/<template>_tpl.php` trong layout.

1. Thêm một case (ví dụ có sẵn: `tra-cuu-xang-dau`):

   ```php
   case 'my-page':
       $source = "my_page";
       $template = "mypage/mypage";
       $type = 'my-page';
       $seo->setSeo('type','article');
       $title_crumb = 'Tiêu đề trang';
       break;
   ```

2. Tạo `sources/my_page.php` (bảo vệ bằng `if(!defined('SOURCES')) die("Error");`), gán SEO
   (`$seo->setSeo('h1'|'title'|'url', …)`) và breadcrumb như trong
   [sources/tracuu_xangdau.php](../../sources/tracuu_xangdau.php), rồi nạp dữ liệu.
3. Tạo `templates/mypage/mypage_tpl.php`.
4. Nếu bản ghi của một bảng cần truy cập được qua slug (`/<tenkhongdauvi>`), thêm một dòng vào
   `$requick` (`tbl`, `field`, `source`, `com`, `type`, `menu`).
5. Nếu trang có form, thêm reCAPTCHA v3 giống các form liên hệ/newsletter
   (`$func->checkRecaptcha()` trong [sources/allpage.php](../../sources/allpage.php), script trong
   [templates/layout/js.php](../../templates/layout/js.php)).
6. Thêm link menu trong `templates/layout/` và, nếu cần, các rule `.htaccess` (xem
   [INFRASTRUCTURE.md](INFRASTRUCTURE.md)).

## 4. Thêm endpoint AJAX

### 4.1 Công khai (`ajax/`)

```php
<?php
	include "ajax_config.php";             // session, $d, $func, $cache, $lang, $setting
	require_once __DIR__.'/../libraries/rate_limit.php';

	if(rate_limit_exceeded('my_lookup', 10, 900)) { http_response_code(429); exit; }
	$keyword = trim((string)($_POST['keyword'] ?? ''));
	$row = $d->rawQueryOne("select id, ten$lang as ten from #_product where type = ? and ma_tra_cuu = ? and hienthi = 1 limit 0,1", array('nhan-vien', $keyword));
	if(!$row) rate_limit_hit('my_lookup', 900);
	echo htmlspecialchars($row['ten'] ?? '', ENT_QUOTES, 'UTF-8');
```

- [ajax/ajax_config.php](../../ajax/ajax_config.php) **không có CSRF và không có xác thực**: chỉ
  công khai dữ liệu public, chỉ đọc. Các tra cứu trả về dữ liệu cá nhân phải giới hạn tần suất bằng
  [libraries/rate_limit.php](../../libraries/rate_limit.php) (`rate_limit_exceeded($bucket, $max, $window)`
  / `rate_limit_hit($bucket, $window)`), như trong [ajax/tracuu.php](../../ajax/tracuu.php) và
  [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php).
- Yêu cầu identifier chính xác (CCCD, mã tra cứu) thay vì tìm kiếm gần đúng khi trả về dữ liệu cá nhân.
- Thư mục `ajax/` là URL công khai; nó không bị chặn bởi `.htaccess`.

### 4.2 Admin (`admin/ajax/`)

```php
<?php
	include "ajax_config.php";   // login check + admin_csrf_ajax_guard() + table whitelist helpers

	$table = (string)($_POST['table'] ?? '');
	admin_ajax_table_allowed($table, admin_ajax_list_tables());
	$d->where('id', (int)($_POST['id'] ?? 0));
	$d->update($table, array('stt' => (int)($_POST['value'] ?? 0)));
	$cache->DeleteCache();
```

- [admin/ajax/ajax_config.php](../../admin/ajax/ajax_config.php) dừng (die) khi chưa đăng nhập và
  kiểm tra token CSRF (trường POST `_csrf` hoặc header `X-CSRF-Token` — prefilter jQuery trong
  [admin-csrf.js](../../admin/assets/js/admin-csrf.js) tự động thêm vào).
- Nó **không** kiểm tra quyền module; hãy tự kiểm tra (`$_SESSION['list_quyen']`) cho
  mọi thứ ngoài các helper danh sách chung.
- Không bao giờ lấy tên bảng/cột từ request mà không có whitelist; chỉ mở rộng
  `admin_ajax_list_tables()` cho những bảng an toàn để bật/tắt/sắp xếp/sao chép.
- Gọi `$cache->DeleteCache()` sau các thao tác ghi ảnh hưởng tới truy vấn được cache.
- Các act AJAX riêng của daotao/xangdau thường được cài đặt như act của chính module đó
  (ví dụ `ajaxData` trong kysathach, các act JSON trong daotao) để tái sử dụng logic phân quyền và CSRF của module.

## 5. Thêm script regression

Tạo `scripts/regression_<feature>.php` theo mẫu
[regression_lichon.php](../../scripts/regression_lichon.php) (logic thuần) hoặc
[regression_xd_roster.php](../../scripts/regression_xd_roster.php) (DB):

```php
<?php
if(PHP_SAPI !== 'cli') exit('CLI only');
require dirname(__DIR__).'/libraries/my_feature_lib.php';
function mf_check($ok, $msg) { if(!$ok) throw new RuntimeException($msg); }

mf_check(mf_parse('1,2') === array(1, 2), 'Parse list');
echo "PASS regression_my_feature\n";
```

- Với test DB: define `LIBRARIES`/`SOURCES`, gán `$_SERVER['SERVER_NAME']`, require
  `libraries/config.php` và `autoload.php`, tạo `new PDODb($config['database'])`, chỉ chạy khi có
  tham số `--local-db`, và làm việc trên các bản sao `CREATE TEMPORARY TABLE … LIKE …`.
- Chạy trong container: `docker compose exec -T web php scripts/regression_my_feature.php`.
- Thư mục `scripts/` bị chặn truy cập qua HTTP bởi [.htaccess](../../.htaccess) và các script cũng
  từ chối chạy dưới SAPI không phải CLI.

## 6. Thêm class hoặc thư viện

- Class: `libraries/class/class.<Name>.php`, class `<Name>`; [autoload.php](../../libraries/autoload.php)
  phân giải `new <Name>` tới file đó. Không dùng namespace hay Composer.
- Thư viện hàm: `libraries/<feature>_lib.php`, require tường minh ở nơi cần dùng.
- Code vendor được commit nguyên trạng; ghi lại các bản vá cục bộ trong một ADR (ví dụ
  [0006 keep PHPExcel](adr/)).

## 7. Thư viện bên thứ ba

| Thư viện | Phiên bản | Đường dẫn | Dùng cho |
|---|---|---|---|
| PHPExcel | chưa xác định (placeholder phiên bản `##VERSION##`); đã vá cho PHP 8 | [libraries/PHPExcel/](../../libraries/PHPExcel/), [PHPExcel.php](../../libraries/PHPExcel.php) | Import/export Excel (admin `excel*`, daotao, xangdau) |
| PHPWord | Beta 0.6.3 | [libraries/PHPWord.php](../../libraries/PHPWord.php), [PHPWord/](../../libraries/PHPWord/), mẫu trong [libraries/sample/](../../libraries/sample/) | Xuất Word (`word`, `wordAll`) |
| PHPMailer | 6.1.6 | [libraries/PHPMailer/](../../libraries/PHPMailer/) | Gửi mail qua `class.Email.php` |
| phpqrcode | gộp thành một file | [libraries/phpqrcode.php](../../libraries/phpqrcode.php), [qr_helper.php](../../libraries/qr_helper.php) | Ảnh QR |
| AltoRouter | đóng gói sẵn | [class.AltoRouter.php](../../libraries/class/class.AltoRouter.php) | Routing phía front |
| MobileDetect | đóng gói sẵn | [class.MobileDetect.php](../../libraries/class/class.MobileDetect.php) | Nhận diện thiết bị |
| elFinder | 2.1.57 | [admin/elfinder/](../../admin/elfinder/) | Trình quản lý file cho CKEditor (`?elfinder` trong admin/index.php) |
| CKEditor | 4.13.1 | [admin/ckeditor/](../../admin/ckeditor/) | Trường rich-text (`noidung_cke`) |
| jQuery (admin) | 3.4.1 | [admin/assets/js/jquery.min.js](../../admin/assets/js/jquery.min.js) | Giao diện admin |
| jQuery (front) | 1.11.1 (chuỗi phiên bản tìm thấy trong file) | [assets/js/jquery.min.js](../../assets/js/jquery.min.js) | Giao diện công khai |
| AdminLTE, Bootstrap bundle, moment | chưa xác định | [admin/assets/js/](../../admin/assets/js/) | Layout admin |
| sweetalert2, select2, sumoselect, datetimepicker, daterangepicker, ionRangeSlider, jquery.filer, HoldOn, Sortable, jscolor, apexcharts, lucide | chưa xác định | [admin/assets/](../../admin/assets/) | Widget admin |
| owlcarousel2, slick, fancybox3, fotorama, magiczoomplus, mmenu, photobox, wow.js, Font Awesome 5, simplyscroll, sliderengine, toc | chưa xác định | [assets/](../../assets/) | Widget công khai |
| Google reCAPTCHA v3 | API | [templates/layout/js.php](../../templates/layout/js.php), `googleAPI.recaptcha` trong [config.php](../../libraries/config.php) | Form công khai (điểm ≥ 0.5) |
| OneSignal | REST API (đang tắt: `oneSignal.active=false`, `$config['onesignal']=false`) | [admin/sources/pushOnesignal.php](../../admin/sources/pushOnesignal.php) | Thông báo đẩy |
| LibreOffice (Gnumeric `ssconvert` làm dự phòng) | LibreOffice calc/writer/core được cài bởi [Dockerfile](../../Dockerfile); Gnumeric không được cài ở đó | [excel_convert.php](../../admin/sources/xangdau/excel_convert.php), [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) | `.xlsb` → `.xlsx`, xuất PDF |

Nâng cấp bất kỳ thư viện nào trong số này đều phải được kiểm tra với PHP 8.3 (xem [adr/](adr/) và
[INFRASTRUCTURE.md](INFRASTRUCTURE.md)).
