<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/SECURITY.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Bảo mật

Tài liệu này mô tả mô hình bảo mật của ứng dụng, đợt audit thực hiện trong quá trình nâng cấp
PHP 8.3, các thay đổi trong worktree nâng cấp và những việc người vận hành vẫn phải làm. Đây là
tài liệu kỹ thuật nội bộ, không phải phê duyệt triển khai hay cam kết bao phủ toàn diện.

## Tổng quan mô hình bảo mật

| Khu vực | Cơ chế | Code |
|------|-----------|------|
| Xác thực admin | Session (`$_SESSION[$login_admin]`) + `sessionhash = md5(sha1(password.username))` được kiểm tra lại với `#_user` ở mọi request; hết hạn sau 24 h không hoạt động | [requick.php](../../libraries/requick.php), [ajax_login.php](../../admin/ajax/ajax_login.php) |
| Mật khẩu admin | `password_hash(PASSWORD_DEFAULT)`; mật khẩu cũ dạng `md5(secret.password.salt)` vẫn được chấp nhận một lần và **được hash lại khi đăng nhập** | `hash_admin_password` / `verify_admin_password` trong [class.Functions.php](../../libraries/class/class.Functions.php) |
| Dò mật khẩu đăng nhập | Số lần thử/khóa theo IP trong `#_user_limit`; IP lấy từ `Fly-Client-IP` → hop cuối của `X-Forwarded-For` → `REMOTE_ADDR` | `getRealIPAddress` |
| Session fixation | `session_regenerate_id(true)` sau khi đăng nhập thành công | ajax_login.php |
| Phân quyền | Chuỗi quyền `com_act[_type]` được kiểm tra trong requick.php; username `admin` và `debug-developer` được bỏ qua kiểm tra | xem [ROLES.md](ROLES.md) |
| CSRF | Token 64 ký tự hex theo session; bắt buộc với mọi POST của admin và với các act ghi qua GET; header `X-CSRF-Token`, field/param `_csrf` | [admin_csrf.php](../../libraries/admin_csrf.php), [admin-csrf.js](../../admin/assets/js/admin-csrf.js), [ADR 0003](adr/0003-csrf-for-all-admin-modules.md) |
| SQL | Prepared statement PDO (`rawQuery($sql, $params)`); các handler AJAX admin đã sửa giới hạn tên bảng động theo allowlist | [class.PDODb.php](../../libraries/class/class.PDODb.php), [ajax_config.php](../../admin/ajax/ajax_config.php) |
| Mã hóa đầu ra | `htmlspecialchars` khi xuất (bao phủ một phần — template cũ) | — |
| Lạm dụng tra cứu public | Giới hạn tần suất theo IP, lưu bằng file, cho các lần tra cứu thất bại | [rate_limit.php](../../libraries/rate_limit.php) |
| Trình quản lý file | elFinder nằm sau đăng nhập admin + CSRF cho lệnh ghi; tắt archive/extract/netmount; không cho upload HTML | [admin/index.php](../../admin/index.php), [connector.minimal.php](../../admin/elfinder/php/connector.minimal.php) |
| Lộ file ra web | `.htaccess` chặn `backups/ scripts/ openspec/ logs/ .git .github verification-fixtures/ mau_import_daotao/ private_upload/`, `*.sql`, và các file `zip md yml yaml toml sh json xls xlsx xlsm csv` ở thư mục gốc | [.htaccess](../../.htaccess) |
| Secret | Biến môi trường, có giá trị dự phòng cũ | [config.php](../../libraries/config.php), [ADR 0005](adr/0005-secrets-from-environment.md) |

## Kết quả audit (nâng cấp PHP 8.3, nhánh `feat/php83-upgrade`)

Số dòng tham chiếu tới code đã sửa trên nhánh nâng cấp.

| # | Mức độ | File | Dòng | Lỗ hổng | Độ tin cậy | Cách sửa |
|---|----------|------|-------|---------------|------------|-----|
| 1 | 🔴 CRITICAL | libraries/requick.php | 188 | Bỏ qua kiểm tra đăng nhập với **bất kỳ** `act=login` nào, cho phép truy cập module admin mà không cần xác thực | 9/10 | Chỉ miễn kiểm tra cho `com=user&act=login` |
| 2 | 🔴 CRITICAL | libraries/requick.php | 4 | Local file inclusion qua `com` (đường dẫn tạo từ đầu vào người dùng) | 9/10 | `com` phải khớp `^[a-zA-Z_]*$`, nếu không thì dùng `index` |
| 3 | 🔴 CRITICAL | admin/index.php, admin/elfinder/php/connector.minimal.php | 37-48, 2, 158 | Connector elFinder truy cập được khi chưa đăng nhập; RCE qua archive/extract (CVE-2021-32682); FTP netmount | 9/10 | Chặn bằng đăng nhập, CSRF cho lệnh ghi, tắt `archive/extract/netmount`, bỏ upload `text/html` |
| 4 | 🔴 CRITICAL | ajax/tracuu.php | 25 | SQL injection public qua CCCD + XSS phản xạ/lưu trữ trong kết quả tra cứu | 9/10 | Tham số bind, escape đầu ra, trả về sớm khi đầu vào rỗng |
| 5 | 🟠 HIGH | admin/ajax/ajax_status.php, ajax_stt.php, ajax_copy.php, ajax_category.php, ajax_place.php | nhiều chỗ | SQL injection qua tên bảng/cột và id trong AJAX admin | 8/10 | Whitelist bảng/cột (`admin_ajax_table_allowed`), ép kiểu int |
| 6 | 🟠 HIGH | admin/sources/*.php (12 file) | trang danh sách | SQL injection qua `keyword` và tham số lọc | 8/10 | `LIKE ?` với tham số bind, ép kiểu int |
| 7 | 🟠 HIGH | libraries/admin_csrf.php, libraries/requick.php | 49-76, 195 | Không có bảo vệ CSRF ngoài module daotao/xangdau (link xóa, lưu) | 8/10 | Lớp bảo vệ chung cho mọi module admin và AJAX admin |
| 8 | 🟠 HIGH | admin/ajax/ajax_login.php, admin/sources/user.php | 69-76 | Mật khẩu admin lưu dạng md5 không có salt riêng cho từng người dùng | 9/10 | `password_hash` + hash lại trong suốt khi đăng nhập |
| 9 | 🟠 HIGH | libraries/config.php | 39-91 | Secret viết cứng (salt/secret, reCAPTCHA, OneSignal REST key, `pass_admin` tổng) | 9/10 | Biến môi trường; đã bỏ `pass_admin`. **Vẫn cần rotate key** |
| 10 | 🟠 HIGH | ajax/ajax_phantrang.php, ajax_run_slick*.php, ajax_product.php, paging_ajax/ajax_paging_loc.php | — | Endpoint public không dùng đến có SQL injection | 8/10 | Đã xóa (không có tham chiếu) |
| 11 | 🟡 MEDIUM | libraries/class/class.Functions.php | `getRealIPAddress` | Giới hạn đăng nhập phụ thuộc vào thông tin IP client đáng tin cậy | 8/10 | Bỏ qua `Client-IP`; các header chuyển tiếp còn lại vẫn cần ranh giới proxy đáng tin cậy |
| 12 | 🟡 MEDIUM | libraries/class/class.Functions.php | `uploadImage` | Kiểm tra phần mở rộng bằng chuỗi con (ví dụ `.pn`, `.jp` vẫn lọt) | 7/10 | So khớp chính xác với danh sách cho phép |
| 13 | 🟡 MEDIUM | ajax/tracuu.php, ajax/tracuu_nhanvien.php, ajax/tracuu_daotao.php, ajax/tracuu_xangdau.php, ajax/cabin_dangky.php | handler tra cứu | Dò quét các tra cứu danh tính public cho kỳ thi, lương, đào tạo, đào tạo xăng dầu và cabin | 7/10 | Giới hạn số lần thất bại theo IP: kỳ thi 30/10 phút; lương, đào tạo, đào tạo xăng dầu và cabin 10/15 phút |
| 14 | 🟡 MEDIUM | .htaccess, .dockerignore, repository | — | Bảng tính/fixture chứa dữ liệu cá nhân được phục vụ từ web root và đóng gói vào image | 8/10 | Chặn qua HTTP và loại khỏi image. **Vẫn còn trong lịch sử git** |
| 15 | 🟡 MEDIUM | libraries/config.php | 117 | Host do client cung cấp có thể ảnh hưởng tới URL tuyệt đối | 7/10 | Đặt `APP_HOST` trên production; kiểm tra dự phòng chỉ kiểm cú pháp, không kiểm quyền sở hữu |
| 16 | ⚪ LOW | libraries/requick.php, admin/ajax/ajax_login.php | 34 | Token session/đăng nhập dễ đoán `md5(time())` | 6/10 | `bin2hex(random_bytes(16))` |
| 17 | ⚪ LOW | Dockerfile | 1 | Runtime PHP 7.4 không còn được hỗ trợ và các gói LibreOffice cài thủ công | 8/10 | `php:8.3-apache-bookworm`, LibreOffice từ repo Debian |

Kiểm thử: [scripts/regression_security_hardening.php](../../scripts/regression_security_hardening.php)
đạt trên PHP 7.4 và 8.3 mà không cần database. Một số kiểm tra được chọn cũng đã thất bại trên baseline
trước khi gia cố. [scripts/regression_security_audit.php](../../scripts/regression_security_audit.php)
cần `--local-db`; lần chạy đầy đủ có DB và các kiểm tra trên trình duyệt vẫn đang chờ thực hiện.

## Việc người vận hành bắt buộc phải làm

1. **Đặt secret** trên Fly: `APP_SECRET`, `APP_SALT` (giữ giá trị *hiện tại* cho đến khi mọi admin đã
   đăng nhập ít nhất một lần, vì hash md5 cũ cần chúng), `RECAPTCHA_SITEKEY`, `RECAPTCHA_SECRET`,
   `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_KEY`, `APP_HOST`, `MYSQLPASSWORD`.
2. **Rotate** key reCAPTCHA và OneSignal — key cũ nằm trong lịch sử git.
3. **Đổi mật khẩu admin** có thể đã bị lộ; hash của mỗi admin sẽ chuyển sang bcrypt ở lần đăng nhập kế tiếp.
4. Nếu `MYSQLPASSWORD` thay đổi trên một volume đã có, hãy chạy `ALTER USER` (xem [INFRASTRUCTURE.md](INFRASTRUCTURE.md)).
5. **Xóa dữ liệu cá nhân khỏi lịch sử git** (`backups/*.sql`, các file `*.xlsx` chứa danh sách học viên,
   `verification-fixtures/`) bằng `git filter-repo`, sau đó force-push và clone lại. Phối hợp với tất cả các bản clone.
6. Nâng cấp elFinder lên ≥ 2.1.62 (phiên bản đi kèm hiện tại là 2.1.57; các lệnh nguy hiểm đã bị tắt như một biện pháp giảm thiểu).

## Chưa được xử lý

Xem [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md#security). Tóm tắt: mật khẩu thành viên (`#_member`) và
tài khoản front-end vẫn dùng md5; các form của cổng giáo viên và site public dựa vào cơ chế bảo vệ riêng,
không dùng lớp CSRF của admin; việc escape đầu ra trong template cũ chưa đầy đủ; chưa có Content-Security-Policy.

## Báo cáo lỗ hổng

Báo cáo các lỗ hổng nghi ngờ một cách riêng tư cho người bảo trì; không mở issue công khai kèm
chi tiết khai thác.
