<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0001-upgrade-php-8.3.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0001 — Nâng cấp runtime từ PHP 7.4 lên PHP 8.3

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12
- Branch: `feat/php83-upgrade` (tag rollback `backup/pre-php83-e72c9b4`)

## Bối cảnh

PHP 7.4 đã hết vòng đời từ tháng 11/2022 và không còn nhận bản vá bảo mật. Docker base image
(`php:7.4-apache`, Debian Bullseye) gắn với runtime PHP không còn được hỗ trợ đó. Mã nguồn là PHP thuần với các thư viện
vendor (PHPExcel, PHPWord, elFinder, phpqrcode) được viết cho PHP 5/7.

Lint toàn bộ trên PHP 8 cho thấy 14 file lỗi, bao gồm một lỗi parse làm chặn toàn bộ
bootstrap quản trị và các lỗi fatal của PHPExcel (string offset `{}` đã bị loại bỏ).

## Quyết định

Nhắm tới **PHP 8.3** (hỗ trợ bảo mật đến 31/12/2027), bỏ qua 8.0–8.2.

Quy tắc cho việc chuyển đổi:
1. Chỉ sửa những gì PHP 8 làm hỏng hoặc đánh dấu deprecated; không refactor, không thay đổi hành vi.
2. Mọi thay đổi phải giữ code hợp lệ trên **cả** 7.4 và 8.3, để cùng một branch có thể được
   kiểm thử trên cả hai runtime. Rollback một volume MariaDB đã nâng cấp cũng cần khôi phục một
   snapshot tương thích; xem [ADR 0002](0002-debian-bookworm-base-image.md).
3. Chứng minh tính tương đương: lint toàn bộ file PHP trên cả hai phiên bản với `error_reporting=-1`, so sánh
   output fixture Excel/Word (7.4 gốc với 8.3 đã vá), chạy các script regression.
4. Giữ nguyên xuống dòng CRLF trong các file đang dùng.

## Hệ quả

- Tích cực: runtime được hỗ trợ, engine nhanh hơn, các bản sửa tương thích với rollback.
- Tiêu cực: các thư viện vendor bị vá tại chỗ (lệch khỏi upstream); PDO mặc định ném exception
  trên PHP 8 (xem [ROADMAP.md](../ROADMAP.md)); các luồng cần DB vẫn cần kiểm chứng trên staging.
- Việc tiếp theo: chuyển sang PhpSpreadsheet ([ADR 0006](0006-keep-phpexcel-for-now.md)), PHP 8.4 trước 2028.
