<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/UX.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Cấu trúc UI / UX

Tài liệu này mô tả hai giao diện người dùng:
- **trang quản trị** (`/admin/`, dành cho nhân viên);
- **website công khai** (học viên, giáo viên, nhân viên, khách truy cập).

Nội dung gồm bố cục, thư viện tài nguyên, các mẫu giao diện lặp lại, giao diện theo mùa, các thiếu sót về khả năng truy cập và khuyến nghị. Hành vi của từng phân hệ xem MODULES.md. Luồng xử lý request xem ARCHITECTURE.md.

---

## 1. Trang quản trị

### 1.1 Framework và khung trang

- **Nền tảng**: giao diện và hành vi của AdminLTE (Bootstrap 4):
  - [admin/assets/css/adminlte.css](../../admin/assets/css/adminlte.css)
  - [adminlte-style.css](../../admin/assets/css/adminlte-style.css)
  - [admin/assets/js/adminlte.js](../../admin/assets/js/adminlte.js)
  - [bootstrap.bundle.js](../../admin/assets/js/bootstrap.bundle.js)
  - Chưa xác định được phiên bản AdminLTE chính xác vì các file không có banner phiên bản.
- **Khung trang**: [admin/index.php](../../admin/index.php).
  - Các class của `<body>` là `sidebar-mini hold-transition text-sm com-<com>` cùng class theo mùa. `login-page` được thêm khi người dùng chưa đăng nhập.
  - Class `com-<com>` giúp stylesheet của từng phân hệ giới hạn phạm vi quy tắc, vd. `body.com-daotao`, `body.com-hoadon`.
  - Khi đã đăng nhập, trang render:
    1. `.wrapper`
    2. [layout/header.php](../../admin/templates/layout/header.php): thanh điều hướng trên cùng
    3. [layout/menu.php](../../admin/templates/layout/menu.php): thanh bên trái, có include [daotao_menu.php](../../admin/templates/layout/daotao_menu.php)
    4. `.content-wrapper` chứa:
       - cảnh báo đăng nhập nhiều nơi (tùy chọn, `alert-warning`);
       - banner kết quả import (tùy chọn, [import_result.php](../../admin/templates/layout/import_result.php));
       - template trang `<template>_tpl.php`.
    5. [footer.php](../../admin/templates/layout/footer.php) (rỗng)
    6. [assets/js/myscript.php](../../admin/assets/js/myscript.php): JS inline dùng chung
  - Khi chưa đăng nhập, chỉ render [user/login_tpl.php](../../admin/templates/user/login_tpl.php).
- **Viewport**: `width=device-width, initial-scale=1`; cho phép phóng to.
- **Font**: Source Sans Pro, tải từ Google Fonts.

### 1.2 Thanh bên và điều hướng

- Thanh bên dùng menu dạng cây `nav-sidebar` của AdminLTE (`has-treeview`, `menu-open`, `active`).
- Khi cờ phân quyền bật, các mục người dùng không được phép dùng sẽ bị ẩn bằng `d-none`. Cờ này là `true` trong [config-type.php](../../libraries/config-type.php).
- Menu đào tạo ([daotao_menu.php](../../admin/templates/layout/daotao_menu.php)):
  - nhóm các mục dưới các tiêu đề "Hồ sơ & nguồn lực", "Quá trình học", "Lịch ôn & sát hạch", "Kiểm tra & hoàn tất", "Tài chính" và "Quản trị";
  - đánh dấu trang hiện tại bằng `aria-current="page"`;
  - ẩn các nhóm không có mục nào được phép.
- **Breadcrumb**: phần đầu nội dung bắt đầu bằng breadcrumb "Bảng điều khiển".
- **Thanh trên cùng**:
  - dropdown thông báo "Thông báo" với bộ đếm đỏ `badge-danger` cho liên hệ, đơn hàng và nhận tin;
  - menu người dùng: "Thông tin admin", "Đổi mật khẩu", "Đăng xuất";
  - "Xóa bộ nhớ tạm";
  - "Quản lý ngôn ngữ".

### 1.3 Thư viện được nạp trong `<head>` / footer của admin

| Mục đích | Thư viện / file |
|---|---|
| Biểu tượng | Font Awesome 5 (`assets/fontawesome512/all-admin.css`), được tự động thay bằng **Lucide** qua [lucide-shim.js](../../admin/assets/lucide/) (ánh xạ class `fa-*` sang biểu tượng Lucide; giữ mũi tên cây `fa-angle-left` của AdminLTE) |
| Hộp thoại | SweetAlert2 ([admin/assets/sweetalert2/](../../admin/assets/sweetalert2/)): `notifyDialog()` trong [myscript.php](../../admin/assets/js/myscript.php); hộp xác nhận xóa có style trong [daotao.js](../../admin/assets/js/daotao.js) |
| Lớp phủ đang tải | HoldOn ([admin/assets/holdon/](../../admin/assets/holdon/)) |
| Ô chọn | Select2, SumoSelect; [course-select.js](../../admin/assets/js/course-select.js) nâng cấp ô chọn khóa trên `com-daotao`/`com-xangdau` |
| Ngày tháng | moment, datetimepicker, daterangepicker |
| Ô nhập | priceFormat (tiền), jscolor (màu), ion.rangeSlider |
| Tải lên | jquery.filer ([admin/assets/filer/](../../admin/assets/filer/)), vùng kéo thả dropzone trong [daotao-import.js](../../admin/assets/js/daotao-import.js) |
| Sắp xếp | Sortable ([admin/assets/sortable/](../../admin/assets/sortable/)) |
| Biểu đồ | ApexCharts ([admin/assets/apexcharts/](../../admin/assets/apexcharts/)) |
| Soạn thảo văn bản | CKEditor (skin `moono-lisa`, ngôn ngữ `vi`) + trình quản lý file elFinder |
| CSRF | [admin-csrf.js](../../admin/assets/js/admin-csrf.js) cung cấp `window.ADMIN_CSRF` và thêm token vào form và AJAX |
| Giao diện phân hệ | [daotao-theme.css](../../admin/assets/css/daotao-theme.css) (giới hạn trong `body.com-daotao`), [hoadon-theme.css](../../admin/assets/css/hoadon-theme.css) (`body.com-hoadon`), [import-kit.css](../../admin/assets/css/import-kit.css), [lichon.css](../../admin/assets/css/lichon.css) + [lichon.js](../../admin/assets/js/lichon.js) (chỉ được nạp bởi các template lịch ôn) |
| Chuyển động | [admin-motion.css](../../admin/assets/css/admin-motion.css) / [admin-motion.js](../../admin/assets/js/admin-motion.js): thẻ trượt lên khi tải trang, kèm thanh tiến trình chuyển trang; bỏ qua khi `prefers-reduced-motion: reduce` |

### 1.4 Các mẫu màn hình lặp lại

- **Màn hình danh sách** (`…/man/items_tpl.php`, `daotao/*/items_tpl.php`):
  - Một thẻ chứa thanh công cụ: "Thêm" (`bg-gradient-primary`), "Import" (`bg-gradient-success`), "Xuất Excel" (`bg-gradient-info`), "Xóa mục đã chọn".
  - Form lọc hoặc tìm kiếm ("Lọc", "Tìm", "Bỏ lọc").
  - Một `table` bọc trong `table-responsive`; class này xuất hiện ở 95 chỗ trong `admin/templates`.
  - Checkbox trên từng dòng cùng ô "chọn tất cả".
  - Bật/tắt `hienthi` ngay trên dòng qua [ajax_status.php](../../admin/ajax/ajax_status.php), và sửa số thứ tự ngay trên dòng qua [ajax_stt.php](../../admin/ajax/ajax_stt.php).
- **Thanh thao tác hàng loạt nổi**: [admin-bulk-bar.js](../../admin/assets/js/admin-bulk-bar.js) hiển thị các nút thao tác hàng loạt của form ở cuối màn hình khi có dòng được đánh dấu, để không phải cuộn lên. Các màn hình lọc thanh toán xăng dầu có biến thể riêng, [xangdau-bulk.js](../../admin/assets/js/xangdau-bulk.js).
- **Form chỉnh sửa** (`item_add_tpl.php`, [daotao/crud_form_tpl.php](../../admin/templates/daotao/crud_form_tpl.php)):
  - Các form group của Bootstrap với `<label for>`; 779 trên 922 thẻ `<label>` trong `admin/templates` có `for=`.
  - Nút lưu và quay lại.
  - Tab ngôn ngữ ở những nơi có trường đa ngôn ngữ.
- **Tab và bộ lọc trạng thái**: màn hình lọc thanh toán xăng dầu dùng ba tab trạng thái ("Chưa kiểm tra", "Chờ duyệt", "Đã thanh toán"). Danh sách hiển thị bộ đếm "Tổng / Chưa thanh toán / Đã thanh toán".
- **Luồng import**, dùng chung qua import kit:
  1. chọn file hoặc dropzone;
  2. xem trước "Xem trước" với bảng ánh xạ cột và số dòng mới/cập nhật/lỗi;
  3. xác nhận;
  4. banner kết quả;
  5. trang lịch sử "Lịch sử import".
  Giới hạn dung lượng tải lên được hiển thị trên trình duyệt qua `window.IK_MAX_UPLOAD`.
- **Xác nhận**:
  - Nhiều template dùng `confirm()` gốc của trình duyệt cho thao tác không thể khôi phục, vd. các nút trong "Lọc thanh toán" và "Hóa đơn XD".
  - Các màn hình đào tạo dùng hộp thoại SweetAlert2, báo rằng hệ thống sẽ sao lưu trước ("Hệ thống sẽ sao lưu trước khi xóa.").
- **Phản hồi sau POST**: máy chủ gọi `$func->transfer()`, render [layout/transfer.php](../../admin/templates/layout/transfer.php):
  - một thẻ căn giữa có biểu tượng thành công hoặc lỗi kèm thông báo;
  - tự động chuyển trang sau 2 giây nếu thành công hoặc 8 giây nếu lỗi;
  - chỉ cho phép URL nội bộ `index.php…`, và nội dung được escape HTML.
- **Trình sửa dạng lưới**: trong lưới lịch ôn ([lichon.js](../../admin/assets/js/lichon.js)), bạn chọn một giáo viên làm "cọ", rồi bấm hoặc kéo qua các ô; "Tẩy" xóa ô.

### 1.5 Hành vi responsive (admin)

- `sidebar-mini` của AdminLTE thu thanh bên thành menu off-canvas trên màn hình nhỏ.
- Bảng rộng cuộn ngang nhờ `table-responsive`.
- [daotao-theme.css](../../admin/assets/css/daotao-theme.css) có thêm breakpoint ở 991, 767 và 575 px.
- Trang quản trị vẫn chủ yếu được thiết kế cho máy tính, do các bảng đào tạo và xăng dầu rất rộng. Chưa kiểm thử khả năng dùng trên di động.

---

## 2. Website công khai

### 2.1 Khung trang

- **Khung trang**: [templates/index.php](../../templates/index.php). Thứ tự render:
  1. [head.php](../../templates/layout/head.php)
  2. [css.php](../../templates/layout/css.php)
  3. phần head của giao diện theo mùa
  4. `<body class="season-… src-<source>">`
  5. [seo.php](../../templates/layout/seo.php)
  6. [header.php](../../templates/layout/header.php), có include [menu.php](../../templates/layout/menu.php) và menu di động [mmenu.php](../../templates/layout/mmenu.php)
  7. trên trang chủ là slider [slider_slick.php](../../templates/layout/slider_slick.php); trên các trang khác (trừ `lythuyet_online`) là [breadcrumb.php](../../templates/layout/breadcrumb.php)
  8. template trang
  9. [footer.php](../../templates/layout/footer.php)
  10. [copy.php](../../templates/layout/copy.php)
  11. [addon.php](../../templates/layout/addon.php): các nút nổi hotline, liên hệ và Zalo
  12. [modal.php](../../templates/layout/modal.php)
  13. [js.php](../../templates/layout/js.php)
- **CSS** ([css.php](../../templates/layout/css.php)): các file được gộp và cache bởi helper `$css`:
  - Bootstrap 4 (`assets/bootstrap/bootstrap.css`)
  - Font Awesome (`assets/css/all.css`)
  - Fancybox 3, Slick, Fotorama
  - [style.css](../../assets/css/style.css) (style chính, khoảng 1.470 dòng)
  - [media.css](../../assets/css/media.css) (quy tắc responsive)
- **JS** ([js.php](../../templates/layout/js.php)):
  - jQuery, được nạp trong `css.php`;
  - Bootstrap, Slick, Fotorama, Fancybox;
  - [functions.js](../../assets/js/functions.js) và [apps.js](../../assets/js/apps.js);
  - reCAPTCHA v3 và OneSignal SDK, mỗi cái chỉ nạp khi được bật trong config.
  - Nhiều thư viện đóng gói khác (WOW, magiczoomplus, datetimepicker, lazyload…) có trong `assets/` nhưng đã bị comment.
- **Lớp UX**: [ux-motion.css](../../assets/css/ux-motion.css) / [ux-motion.js](../../assets/js/ux-motion.js) thêm hiệu ứng hiện dần khi cuộn, thanh tiến trình chuyển trang và cuộn mượt. Tất cả đều tôn trọng `prefers-reduced-motion`.
- **Khối CMS kế thừa**: [left.php](../../templates/layout/left.php), [spbanchay.php](../../templates/layout/spbanchay.php), [doitac.php](../../templates/layout/doitac.php), [tintuc.php](../../templates/layout/tintuc.php), [video.php](../../templates/layout/video.php) và các khối khác. Chưa xác định được khối nào đang được render trên site thật.

### 2.2 Trang tự tra cứu

Các trang này dùng chung một mẫu:
1. một form duy nhất (CCCD hoặc mã tra cứu);
2. AJAX POST tới `ajax/*.php`;
3. kết quả được render vào trang.

| Trang | Template | Điều khiển chính |
|---|---|---|
| `/tra-cuu-thong-tin`, `/tra-cuu-qr-thanh-toan` | [tracuu/](../../templates/tracuu/) | ô CCCD, "Tra cứu" |
| `/tra-cuu-nhan-vien` | [tracuu/nhanvien_tpl.php](../../templates/tracuu/nhanvien_tpl.php) | tra cứu + form cập nhật mã tra cứu |
| `/tra-cuu-xang-dau` | [xangdau/tracuu_tpl.php](../../templates/xangdau/tracuu_tpl.php) | "Số CCCD hoặc Mã tra cứu", "Từ ngày", "Đến ngày", tải Excel |
| `/tra-cuu-qua-trinh-hoc` | [daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) | "Số CCCD", "Tra cứu" |
| `/dang-ky-hoc-cabin` | [cabin/cabin_tpl.php](../../templates/cabin/cabin_tpl.php) | lưới ca học, xác nhận "Xác nhận đăng ký ca học" |
| `/cong-giao-vien` | [daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php) | đăng nhập / đặt lại mật khẩu, bảng điều khiển dạng tab (Đào tạo, Kết quả sát hạch, Thanh toán XD, Lương, Xe phụ trách, đăng ký giờ ôn qua [giaovien_lichon_tpl.php](../../templates/daotao/giaovien_lichon_tpl.php)) |

### 2.3 Hành vi responsive (frontend)

- [media.css](../../assets/css/media.css) có chín khối `@media`, tại các breakpoint 1199/961, 1024, 960, 800, 700, 603 và 490 px.
- Dưới 960 px, menu desktop được thay bằng thanh di động trong [mmenu.php](../../templates/layout/mmenu.php), gồm logo, biểu tượng hamburger và ô tìm kiếm.
- Viewport là `width=device-width, initial-scale=1.0, user-scalable=no` ([head.php](../../templates/layout/head.php)), làm **tắt thao tác chụm để phóng to**.

---

## 3. Giao diện theo mùa (Noel / Tết)

- **Logic**: [libraries/season_theme.php](../../libraries/season_theme.php).
- **Chế độ**, lưu trong `#_setting.options['theme_mua']`:
  - `default`
  - `noel`: "Giáng sinh (Noel)"
  - `tet`: "Tết Nguyên Đán"
  - `auto`: Noel từ ngày 1 đến 31 tháng 12. Tết từ ngày 15 tháng 1 đến 14 ngày sau Tết Nguyên Đán; ngày Tết được tính bằng thuật toán âm lịch tích hợp sẵn.
- **Xem trước**: admin đã đăng nhập có thể thêm `?season=noel|tet|default`.
- **Tích hợp**:
  - `season_theme_body_class()` thêm `season-on season-noel|season-tet` hoặc `season-off`.
  - `season_theme_head()` chèn [assets/season/season.css](../../assets/season/season.css), `window.SEASON_THEME = {theme, context}` và [season.js](../../assets/season/season.js).
  - Được dùng ở cả hai khung trang: website công khai (`context: site`) và admin (`context: admin`, với tiền tố đường dẫn `../`).
- **Hiệu ứng** (season.js): hạt rơi, pháo hoa, dây đèn và lời chúc. Mã viết bằng JS thuần, không dùng jQuery, và mọi lớp phủ đều cho phép click xuyên qua.
- **Biện pháp bảo đảm khả năng truy cập và hiệu năng**:
  - hiệu ứng dừng khi `prefers-reduced-motion: reduce` (cả trong CSS và JS);
  - hiệu ứng tạm dừng khi tab bị ẩn (`visibilitychange`);
  - mọi lớp phủ bị ẩn bởi `@media print`.

---

## 4. Biểu tượng, màu sắc, thông báo

- **Biểu tượng**:
  - Admin: markup Font Awesome 5, được shim render thành SVG Lucide.
  - Website công khai: Font Awesome 5 (`assets/css/all.css`, `assets/webfonts/`).
- **Màu sắc**:
  - Admin: gradient của AdminLTE (`bg-gradient-primary/success/info/warning/danger`). Giao diện `com-daotao` và `com-hoadon` thêm kiểu thẻ nhẹ nhàng hơn (bo góc, bóng nhạt, nền `#f6f8fc`).
  - Website công khai: `ux-motion.css` định nghĩa `--ux-accent` với giá trị dự phòng `#244AFC`.
- **Thông báo**:
  - trang transfer: thông báo chuyển hướng từ máy chủ;
  - hộp thoại SweetAlert2: kiểm tra phía client, vd. "Bạn hãy chọn ít nhất 1 mục để xóa";
  - alert của Bootstrap: cảnh báo đăng nhập nhiều nơi, kết quả import;
  - bộ đếm badge trên thanh điều hướng;
  - admin không có toast hay push thời gian thực. OneSignal có sẵn nhưng đang tắt.

---

## 5. Thiếu sót về khả năng truy cập (đã ghi nhận)

| Thiếu sót | Bằng chứng |
|---|---|
| Tắt chụm để phóng to trên website công khai và trang transfer | `user-scalable=no` trong [head.php](../../templates/layout/head.php) và [transfer.php](../../admin/templates/layout/transfer.php) |
| Ngôn ngữ tài liệu không hợp lệ | `<html lang="<?=$config['website']['lang-doc']?>">` với `lang-doc` = `'vi|en'` ([libraries/config.php](../../libraries/config.php)), không phải thẻ BCP-47 hợp lệ |
| Ảnh thiếu `alt` | 22 trên 31 thẻ `<img>` trong `templates/` không có thuộc tính `alt` (đếm bằng grep tĩnh) |
| Điều khiển không có ngữ nghĩa | Nút bật menu di động là `<p class="icon_menu_mobi">` và nút mở tìm kiếm là `<p onclick>` ([mmenu.php](../../templates/layout/mmenu.php)), nên không truy cập được bằng bàn phím. Ngược lại, ô tìm kiếm trên desktop là `<button aria-label="Tìm kiếm">` |
| Thông báo tự chuyển trang | [transfer.php](../../admin/templates/layout/transfer.php) chuyển trang sau 2–8 giây bằng meta refresh, có thể quá nhanh với người dùng trình đọc màn hình |
| Nút chỉ có biểu tượng | Nhiều thao tác trên dòng trong danh sách xăng dầu và đào tạo chỉ có biểu tượng, có `title` nhưng không có `aria-label` |
| Hộp thoại `confirm()` gốc | Hộp xác nhận mặc định của trình duyệt, câu chữ không thống nhất, dùng lẫn với hộp thoại SweetAlert |
| Mức độ dùng ARIA | Khoảng 357 thuộc tính `aria-*` trong `admin/templates` và 93 trong `templates/`. Phân bố không đều; chỉ menu đào tạo dùng `aria-current` |

Điểm mạnh:
- xử lý giảm chuyển động nhất quán;
- phần lớn label trong admin được gắn với ô nhập (`for=`);
- thanh bên daotao có cấu trúc nhóm rõ ràng.

---

## 6. Khuyến nghị

1. Bỏ `user-scalable=no` và đặt `lang="vi"` trong [templates/index.php](../../templates/index.php).
2. Thay các phần tử `<p>`/`<span>` có thể click bằng `<button type="button">` và thêm `aria-label` cho các nút chỉ có biểu tượng.
3. Thêm văn bản `alt` cho mọi ảnh nội dung. Logo nên mang tên trường.
4. Cho trang transfer giữ nguyên đến khi người dùng thao tác, hoặc thêm nút "tiếp tục" hiển thị rõ cùng thời gian chờ dài hơn khi thành công.
5. Thống nhất hộp xác nhận cho thao tác không thể khôi phục bằng SweetAlert2, theo câu chữ của phân hệ đào tạo (có nhắc đến việc tự động sao lưu).
6. Bảo đảm các bảng rộng trong admin có tiêu đề cố định (sticky) và thứ tự ưu tiên cột khi dùng trên máy tính bảng.
7. Gỡ các thư viện không dùng khỏi `assets/` (magiczoomplus, WOW, textillate…) để giảm phạm vi bảo trì.
8. Ghi lại phiên bản AdminLTE và Bootstrap ở đâu đó, vì các file đóng gói không có banner phiên bản.
9. Sửa README-FRONTEND.md, vốn liệt kê các file AJAX không còn tồn tại (xem MODULES.md §9).
