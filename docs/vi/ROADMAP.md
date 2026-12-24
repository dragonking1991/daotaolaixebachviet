<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/ROADMAP.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Lộ trình

## 1. Nâng cấp PHP 7.4 → 8.3 (đang thực hiện)

Branch `feat/php83-upgrade`. Tag để rollback: `backup/pre-php83-e72c9b4` (code trước mọi thay đổi nâng cấp).
Hồ sơ quyết định: [ADR 0001](adr/0001-upgrade-php-8.3.md), [ADR 0002](adr/0002-debian-bookworm-base-image.md).

### Trạng thái các giai đoạn

| Giai đoạn | Phạm vi | Trạng thái | Bằng chứng |
|-------|-------|--------|----------|
| 0. Baseline | Lint toàn bộ file PHP trên 7.4/8.3, quét PHPCompatibility, thu thập fixture | ✅ Xong | 14 file lỗi trên 8.x trước khi sửa |
| 1. Chặn | Lỗi parse trong `libraries/type/config-type-newsletter.php` (chặn bootstrap quản trị); string offset `{}` của PHPExcel (fatal) | ✅ Xong (commit `0afc5c6`) | — |
| 2. Deprecation / TypeError | tham số tùy chọn đứng trước tham số bắt buộc, dynamic property, TypeError autofilter của Excel5, `strftime`, `utf8_decode` | ✅ Xong (commit `0afc5c6`) | 12 fixture Excel giống hệt từng byte giữa 7.4 và 8.3 |
| 3. Runtime image | `php:8.3-apache-bookworm`, LibreOffice từ Debian, `mariadb-upgrade` trong start.sh | ✅ Xong | Image build được: PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7 |
| 4. Tăng cường bảo mật | Các biện pháp giảm thiểu đã triển khai và các phát hiện còn lại — xem [SECURITY.md](SECURITY.md) | Đang review | Các kiểm tra không cần DB đạt trên 7.4 và 8.3; giới hạn tra cứu thất bại áp dụng cho kiểm tra danh tính ở tra cứu kỳ thi công khai, bảng lương, đào tạo, đào tạo xăng dầu và cabin; image loại trừ `docs/`; staging với DB/trình duyệt đang chờ |
| 5. Staging (DB + trình duyệt) | Toàn bộ luồng nghiệp vụ trên một database tách biệt, đã làm sạch dữ liệu | Đang chờ | — |
| 6. Chuyển sang production | Snapshot volume, secret, deploy | ⏳ Đang chờ | — |

### Những thay đổi để tương thích PHP 8 (không chủ đích thay đổi hành vi)

- `$s{0}` → `$s[0]` trong 12 file PHPExcel và ZipStreamWrapper của PHPWord (bị loại bỏ từ PHP 8.0).
- Tham số tùy chọn đứng trước tham số bắt buộc: bỏ giá trị mặc định ở những chỗ PHP vốn đã coi chúng là
  bắt buộc (`PDODb::createlogs`, `pushOnesignal`, `phpqrcode`, PHPExcel).
- Khai báo `PHPExcel_Calculation::$_debugLog` (dynamic property bị deprecated từ 8.2).
- Sửa lời gọi `stringFromColumnIndex` hai lần trong autofilter của writer Excel5 của PHPExcel (TypeError trên 8).
- Dashboard/SEO quản trị: `strftime` → `date`, độ dài bằng `utf8_decode` → `mb_strlen`.

### Khác biệt hành vi PHP 8 cần lưu ý

| Thay đổi trong PHP 8.x | Rủi ro ở đây |
|-------------------|-----------|
| Chế độ lỗi mặc định của PDO là `ERRMODE_EXCEPTION` | Các truy vấn từng thất bại âm thầm trên 7.4 giờ sẽ ném exception. `class.PDODb.php` không đặt chế độ tường minh. Theo dõi log trên staging. |
| `0 == "abc"` giờ là `false` | So sánh lỏng giữa id/chuỗi trong code cũ (ví dụ `if($x == 0)`). |
| Phép toán số học/`count()` trên giá trị không đếm được/null ném `TypeError` | Mảng chưa khởi tạo được truyền vào `count()` trong template. |
| Khóa mảng/biến chưa định nghĩa → warning (trước là notice) | Bị ẩn trên production (`error_reporting` 0) nhưng được ghi log nếu bật. |
| Cờ mặc định của `htmlspecialchars` giờ bao gồm `ENT_QUOTES` | Dấu nháy đơn giờ bị mã hóa; output có thể hơi khác trong thuộc tính. |

### Checklist staging

Dùng một database tách biệt với fixture tổng hợp hoặc đã làm sạch dữ liệu. Không bao giờ trỏ script regression
vào production; `--local-db` là cờ chủ động bật, không phải cơ chế kiểm tra an toàn kết nối.

- [ ] Đăng nhập quản trị bằng tài khoản (md5) có sẵn → thành công và hash trong `table_user.password` trở thành `$2y$…`.
- [ ] Mọi trang danh sách quản trị với tìm kiếm từ khóa và bộ lọc (tin tức, sản phẩm, đơn hàng, liên hệ, địa điểm, tag, người dùng).
- [ ] Xóa / xóa tất cả / bật tắt trạng thái / sắp xếp thứ tự (token CSRF được gắn bởi `admin-csrf.js`).
- [ ] Các form cũ post qua HTML thuần (lưu trong từng module), upload lớn > 64 MB hiển thị thông báo "quá lớn".
- [ ] elFinder từ CKEditor: duyệt, upload, đổi tên, xóa.
- [ ] Người dùng không phải admin thuộc một nhóm quyền: thêm/sửa/lưu trong từng module được cấp quyền.
- [ ] Đào tạo (`daotao`): import học viên từ Excel, import kỳ thi (kết quả `.xls`), xuất Word/PDF HTKH, sao lưu.
- [ ] Đào tạo xăng dầu (`xangdau`): import `.xlsb` qua LibreOffice, hóa đơn, thanh toán, xuất file.
- [ ] Tra cứu công khai: tra cứu kỳ thi theo CCCD, tra cứu bảng lương nhân viên và cập nhật mã tra cứu, thông báo giới hạn tần suất sau nhiều lần thất bại.
- [ ] Đăng nhập và các trang của cổng giáo viên (`cong-giao-vien`).
- [ ] Chạy từng regression cần DB phù hợp với tham số đã được ghi trong tài liệu và DB tách biệt.
- [ ] Xác minh những migration nào là bắt buộc trên một schema được khôi phục; quá trình khởi động không áp dụng mọi migration.
- [ ] Xác minh rằng các vai trò quản trị bị giới hạn không thể import bảng lương hoặc upload ảnh khi không có quyền như dự định.
- [ ] Giữ tài liệu kỹ thuật ngoài image được phục vụ qua web và xác minh rằng chúng không truy cập được công khai.

## 2. Tiếp theo (sau khi chuyển production)

| Ưu tiên | Hạng mục | Lý do |
|----------|------|-----|
| Cao | Xoay vòng các khóa bị lộ, xóa dữ liệu cá nhân khỏi lịch sử git | Xem [SECURITY.md](SECURITY.md#required-operator-actions) |
| Cao | Lưu trữ bền cho `upload/` (Fly volume hoặc object storage) | File upload lúc chạy bị mất khi deploy lại |
| Cao | Nâng cấp elFinder ≥ 2.1.62 | CVE-2021-32682 chỉ được giảm thiểu bằng cách tắt lệnh |
| Trung bình | Chuyển PHPExcel → PhpSpreadsheet ([ADR 0006](adr/0006-keep-phpexcel-for-now.md)) | PHPExcel đã bị bỏ; chỉ có bản vá cục bộ |
| Trung bình | Mật khẩu thành viên/front-end → `password_hash` | Vẫn dùng md5 |
| Trung bình | Chế độ lỗi PDO tường minh + log tập trung | Xử lý lỗi dễ đoán trên PHP 8 |
| Trung bình | Composer cho thư viện bên thứ ba | Thư viện được vendor thủ công trong `libraries/` |
| Thấp | Content-Security-Policy và rà soát escape output trong template | Phòng thủ nhiều lớp chống XSS |
| Thấp | Lên kế hoạch PHP 8.4 (hỗ trợ bảo mật PHP 8.3 kết thúc 31/12/2027) | Vòng đời |
