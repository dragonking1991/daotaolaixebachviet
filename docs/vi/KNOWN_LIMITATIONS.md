<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/KNOWN_LIMITATIONS.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Hạn chế đã biết

Các vấn đề đã biết, nợ kỹ thuật và những phần chưa được kiểm thử. Giữ danh sách này trung thực: thêm mục khi
phát hiện, chỉ xóa khi đã sửa và kiểm chứng.

## Runtime / nền tảng

- **Bản nâng cấp PHP 8.3 chưa được kiểm chứng trên database staging hoặc trình duyệt.** PHP lint, một số
  regression không cần DB và so sánh fixture Excel đã đạt. Đó chưa phải là một lượt regression đầy đủ;
  các luồng cần DB và UI vẫn đang chờ. Xem [ROADMAP.md](ROADMAP.md#staging-checklist).
- **Chế độ lỗi PDO** không được đặt tường minh; PHP 8 ném `PDOException` ở những chỗ PHP 7.4 trả về
  `false`. Các lỗi SQL trước đây bị bỏ qua âm thầm giờ có thể lộ ra thành lỗi 500.
- **Production ẩn mọi lỗi** (`error_reporting(0)` trừ khi bật `error-reporting` trong
  [config.php](../../libraries/config.php)); không có error log tập trung.
- **Một container duy nhất chạy cả Apache và MariaDB.** Không có replica, không có DB được quản lý; việc sao lưu phụ thuộc
  vào snapshot volume của Fly và các bản dump trong ứng dụng.
- **Nâng cấp MariaDB 10.5 → 10.11 là một chiều** đối với thư mục dữ liệu. Tạo snapshot trước khi deploy
  image Bookworm.
- **File upload lúc chạy không được lưu bền** trên Fly/Render (chỉ `/var/lib/mysql` là volume).
- **VM 512 MB**: import Excel lớn (PHPExcel nạp toàn bộ workbook) và chuyển đổi bằng LibreOffice
  có thể chạm giới hạn bộ nhớ (`memory_limit=256M`).
- **Khởi động lạnh**: `min_machines_running = 0` nghĩa là request đầu tiên sau khi nghỉ cũng phải khởi động MariaDB.

## Thư viện bên thứ ba

- **PHPExcel** (upstream đã bị bỏ) được vendor và vá cục bộ cho PHP 8; hành vi đã được
  kiểm chứng bằng fixture nhưng các định dạng chưa kiểm thử vẫn có thể phát sinh deprecation.
  Xem [ADR 0006](adr/0006-keep-phpexcel-for-now.md).
- **PHPWord** là một phiên bản vendor cũ, chỉ được vá cú pháp string offset.
- **elFinder 2.1.57** bị ảnh hưởng bởi CVE-2021-32682; đã giảm thiểu bằng cách tắt `archive`, `extract`
  và `netmount`. Khuyến nghị nâng cấp.
- Không có Composer: các thư viện được copy vào [libraries/](../../libraries/) và `admin/`; không có
  quét lỗ hổng dependency tự động.

## Bảo mật

- Mật khẩu thành viên (`#_member`) và mật khẩu tài khoản front-end ([sources/user.php](../../sources/user.php)) vẫn dùng md5.
- `APP_SECRET`/`APP_SALT` kiểu cũ phải được giữ nguyên cho đến khi mọi quản trị viên đã đăng nhập ít nhất một lần sau
  bản nâng cấp (cần để xác minh và chuyển đổi hash md5).
- Các secret cũ và file dữ liệu cá nhân vẫn còn trong **lịch sử git** cho đến khi được xóa sạch.
- Việc escape output trong template cũ chưa đầy đủ; không có Content-Security-Policy.
- Mã tra cứu bảng lương nhân viên mặc định là CCCD (số định danh) của nhân viên. Giới hạn tần suất
  giảm việc dò tìm nhưng bất kỳ ai biết một số CCCD đều có thể xem bảng lương của nhân viên đó. Khuyến khích
  nhân viên đổi mã tra cứu.
- Bộ giới hạn theo IP mới chỉ tính các lần thử thất bại trên hai endpoint tra cứu, không phải mọi tra cứu công khai.
  Bộ đếm nằm cục bộ trong filesystem tạm của container, không được chia sẻ giữa các instance,
  và có thể mất khi container bị thay thế. Các request đồng thời không được đếm một cách nguyên tử.
- Việc chọn IP client giả định proxy của môi trường deploy đặt hoặc làm sạch các header forwarding. Hãy kiểm chứng
  điều này trên staging và chặn truy cập trực tiếp vào origin trước khi dựa vào throttling theo IP.
- Lớp CSRF quản trị dựa vào `admin-csrf.js` để thêm token vào link, form và AJAX. Những trang
  tạo request không dùng jQuery hoặc nằm ngoài phần DOM được theo dõi có thể cần thêm token thủ công
  (`window.adminCsrfUrl(url)`).
- `check_permission()` bỏ qua mọi kiểm tra với username `admin` và khi bật `debug-developer`.
- Router cũng miễn kiểm tra quyền cho `saveImages` và `uploadExcel`. Hãy xác nhận
  quyền ở cấp module như dự định, đặc biệt với import bảng lương, trước khi deploy.

## Mã nguồn

- Không framework, không có autoloader cho code ứng dụng ngoài `libraries/autoload.php`; các biến global
  (`$d`, `$func`, `$config`, `$lang`, `$com`, `$act`) được chia sẻ giữa các file include.
- Nhiều file PHP dùng xuống dòng **CRLF**; trình soạn thảo phải giữ nguyên để diff sạch.
- Một số script nháp ở thư mục gốc (`xd_*.php`, `test_xd_*.php`) là placeholder rỗng; chúng
  bị loại khỏi image.
- `backups/` chứa các bản dump SQL được commit vào git (bị loại khỏi image và bị chặn qua HTTP).
- Một lượt chạy thăm dò trên PHP 8.3 báo lỗi ở `regression_htkh.php`, `regression_kythi_roster.php`
  và `regression_xe_suachua.php`. Helper `dt_finance_block_delete()` bị thiếu trong regression sửa chữa
  xe cũng đã thất bại ở baseline tương thích. Không tính các lượt chạy này là đạt.
- Không có CI tự động: test được chạy thủ công (xem [CONVENTIONS.md](CONVENTIONS.md)).
