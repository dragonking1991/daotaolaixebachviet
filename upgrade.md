Chạy PHP 7.4 thuần khiến mức độ rủi ro tăng lên gấp đôi: vừa dính runtime hết hạn hỗ trợ, vừa không có lớp khiên bảo vệ mặc định (như middleware, ORM, CSRF guard, escaping tự động) mà các framework như Laravel/Symfony cung cấp.
Dưới đây là các điểm dễ bị khai thác nhất trên một dự án PHP thuần và lộ trình xử lý thực tế:

1. Bốn lỗ hổng "chết người" hay gặp nhất ở PHP thuần

• SQL Injection: Ghép trực tiếp $_GET / $_POST vào câu truy vấn ("SELECT * FROM users WHERE id = " . $_GET['id']). Cách sửa: Chuyển toàn bộ sang PDO Prepared Statements ($stmt->prepare(...)).
• LFI / RCE qua include / require: Lấy tên trang hoặc module từ URL (ví dụ include $_GET['page'] . '.php';). Kẻ tấn công có thể đọc file nhạy cảm hoặc chạy mã độc. Cách sửa: Dùng mảng whitelist ánh xạ cứng ($allowed = ['home' => 'home.php', ...]).
• Upload file thực thi được: Chỉ kiểm tra đuôi file hoặc $_FILES['type'] rồi lưu thẳng vào thư mục public. Hacker up shell .php là chiếm quyền server. Cách sửa: Đổi tên file ngẫu nhiên, kiểm tra nội dung thực tế qua finfo_file(), lưu ngoài webroot và chặn chạy PHP trong thư mục upload trên Nginx/Apache.
• XSS, CSRF & Lỗi phân quyền (IDOR): In trực tiếp biến ra HTML mà thiếu htmlspecialchars($str, ENT_QUOTES, 'UTF-8'), form đổi dữ liệu thiếu CSRF token, hoặc API chỉ check đăng nhập mà không check xem user hiện tại có sở hữu id đang thao tác hay không.

2. Lộ trình nâng cấp từ PHP 7.4 thuần lên PHP 8.3/8.4 ít gãy code nhất

Code PHP thuần thực ra nâng cấp dễ hơn framework rất nhiều vì không vướng xung đột hàng chục thư viện Composer:
1. Quét tương thích tự động trước khi sửa tay: Chạy PHPCompatibility (qua phpcs) hoặc Rector trên toàn bộ repo để liệt kê chính xác dòng nào bị lỗi trên PHP 8.3/8.4 (thường gặp nhất: truyền null vào hàm chuỗi như strlen(), trim(), mảng thiếu key gây Warning, each(), {} truy cập offset mảng).
2. Dựng môi trường staging chạy song song PHP 8.3: Bật error_reporting = E_ALL và ghi log ra file (log_errors = On, display_errors = Off), bấm qua các luồng chính để gom hết Warning/Deprecated và xử lý dứt điểm.
3. Chốt hạ tầng & CI/CD: Đưa bước quét bảo mật tĩnh (như PHPStan hoặc Semgrep) vào luồng kiểm tra code trên GitHub trước khi deploy để chặn lỗi lặp lại.
Nếu bạn chia sẻ thêm mức độ phơi bày của hệ thống (mở public internet hay chỉ chạy mạng nội bộ/VPN) và tính năng nhạy cảm nhất đang xử lý (đăng nhập, lưu giấy tờ/dữ liệu định danh, thanh toán), mình có thể giúp bạn chốt thứ tự ưu tiên vá code và cấu hình hardening máy chủ sát nhất.

Để nâng cấp dự án PHP 7.4 thuần lên PHP 8.3/8.4 mà không bị sập vặt, bạn nên tách thành 2 việc song song: dùng công cụ quét tự động để vá tương thích trước, sau đó rà soát bảo mật theo nhóm rủi ro cao nhất.

Phần 1: Lộ trình nâng cấp PHP 7.4 → 8.3+ ít lỗi vặt nhất


Bước 1: Quét tự động trên bản copy của repo (Không sửa mò bằng tay)

Cài hai công cụ phân tích tĩnh dưới local (chạy qua Composer dev hoặc Docker) để liệt kê toàn bộ dòng code không tương thích với PHP 8.3:
• PHPCompatibility (phpcs): Quét ra chính xác các hàm đã bị xóa hoặc đổi hành vi từ 7.4 lên 8.3.bash
vendor/bin/phpcs -p . --standard=PHPCompatibility --runtime-set testVersion 8.3
Use code with caution.
• Rector: Tự động refactor các cú pháp cũ sang chuẩn PHP 8.3 (ví dụ: {} truy cập mảng, tham số tùy chọn đứng trước tham số bắt buộc, ép kiểu tường minh). Chạy chế độ --dry-run để xem trước thay đổi trước khi áp dụng.

Bước 2: Chặn trước 4 "bẫy" hay gây crash nhất ở PHP thuần khi lên 8.x

1. Truyền null vào hàm hệ thống (gây Deprecated hoặc TypeError): Các hàm như strlen(), trim(), explode(), htmlspecialchars(), str_replace() trên PHP 8.1+ không còn âm thầm chuyển null thành chuỗi rỗng "".
	• Cách fix nhanh: Bọc toán tử null coalescing ?? '' (ví dụ: trim($input ?? '')).
2. Truy cập key mảng không tồn tại (Undefined array key): PHP 7.4 chỉ báo Notice (thường bị ẩn), nhưng PHP 8 nâng cấp lên mức Warning — rất dễ làm hỏng response JSON/AJAX nếu vô tình in ra output.
	• Cách fix nhanh: Thay $_POST['abc'] bằng $_POST['abc'] ?? '' hoặc kiểm tra isset().
3. So sánh chuỗi với số (0 == 'abc'): Trên PHP 7.4 biểu thức này trả về true, nhưng từ PHP 8 trả về false. Cần kiểm tra kỹ các đoạn check trạng thái hoặc phân quyền dùng == thay vì ===.
4. Hàm và extension cũ bị gỡ: Kiểm tra các hàm create_function(), each(), mcrypt_*, strftime(), hoặc mysql_* (nếu còn sót).

Bước 3: Chạy song song trên Staging & gom log

• Dựng một nhánh/container chạy PHP 8.3 trỏ vào bản sao database.
• Cấu hình php.ini trên staging:ini
error_reporting = E_ALL
display_errors = Off
log_errors = On
error_log = /var/log/php83_upgrade.log
Use code with caution.
• Click qua toàn bộ luồng nghiệp vụ chính, sau đó mở file php83_upgrade.log để xử lý dứt điểm từng dòng Fatal error, Warning và Deprecated.

Phần 2: Checklist rà soát bảo mật nhanh cho code PHP thuần

Bạn có thể tìm nhanh (Search in Files trên VS Code/GitHub) theo từng từ khóa sau để khoanh vùng chỗ nguy hiểm:

Hạng mục	Từ khóa cần tìm trong code	Rủi ro & Cách khắc phục chuẩn
1. SQL Injection	mysqli_query, ->query(, ->exec(, $_GET, $_POST nằm trong chuỗi SQL	Rủi ro: Bị trích xuất toàn bộ DB.
Sửa: Chuyển sang PDO prepare() + execute([':id' => $id]). Ép kiểu (int) cho ID số.
2. LFI / RCE (Include động)	include, require, include_once, require_once đi kèm biến $	Rủi ro: Đọc file .env, config hoặc chạy shell.
Sửa: Chỉ map qua mảng whitelist cố định, tuyệt đối không nối chuỗi từ URL.
3. Upload file	move_uploaded_file, $_FILES	Rủi ro: Upload webshell .php.
Sửa: Đổi tên file bằng bin2hex(random_bytes(16)), check MIME thật qua finfo_file(), lưu ngoài webroot hoặc chặn chạy PHP ở folder upload.
4. XSS (Chèn mã độc JS)	echo $_, <?= $	Rủi ro: Đánh cắp session admin.
Sửa: Tạo hàm helper function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } và bọc mọi biến xuất ra HTML.
5. Phân quyền & Session	session_start, $_SESSION, các file xử lý xóa/sửa (delete, update, api)	Rủi ro: User A sửa/xem được dữ liệu của User B (IDOR) hoặc chiếm phiên.
Sửa: Gọi session_regenerate_id(true) ngay khi login thành công; kiểm tra user_id sở hữu bản ghi trong câu WHERE chứ không chỉ check isset($_SESSION['user']).
6. Lộ cấu hình & File thừa	.env, .git, phpinfo(), .sql, .bak, config.php	Rủi ro: Lộ mật khẩu DB, API key.
Sửa: Đưa file chứa mật khẩu ra ngoài thư mục public_html/webroot; chặn truy cập file ẩn qua Nginx/Apache.
7. Lệnh hệ thống & Deserialize	exec(, shell_exec(, system(, passthru(, eval(, unserialize(	Rủi ro: Chiếm quyền điều khiển server từ xa (RCE).
Sửa: Gỡ bỏ hoặc dùng json_decode() thay cho unserialize(); khóa các hàm này trong disable_functions của php.ini.

Phần 2: Checklist rà soát bảo mật nhanh cho code PHP thuầnExport to Sheets

Mẹo làm gọn và an toàn nhất

Nếu dự án chưa có quy trình kiểm tra tự động trên GitHub, bạn chỉ cần thêm một workflow GitHub Actions chạy PHPCompatibility + PHPStan (mức cơ bản) mỗi khi push code — nó sẽ tự động bắt lỗi cú pháp 8.3 và biến không xác định trước khi bạn đưa lên server.
Nếu bạn muốn đi sâu hơn, hãy cho biết:
• Web server đang dùng (Nginx hay Apache) để mình gửi đoạn cấu hình chặn thực thi file upload và ẩn file nhạy cảm
• Hoặc file workflow GitHub Actions mẫu để tự động quét lỗi PHP 8.3 mỗi lần commit
