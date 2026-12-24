<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0002-debian-bookworm-base-image.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0002 — Dùng base image Debian Bookworm

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12

## Bối cảnh

Các image chính thức của PHP 8.3 được phát hành cho Debian Bookworm (12) và Trixie (13). Image
trước đây dựa trên Bullseye và cài LibreOffice từ một gói `.deb` tải về để có
phiên bản đọc được file `.xlsb`. MariaDB chạy trong cùng container trên một Fly volume
được khởi tạo bởi MariaDB 10.5 (Bullseye).

## Quyết định

Dùng `php:8.3-apache-bookworm`:
- LibreOffice (calc, writer, core, không kèm gói recommends) lấy từ kho Debian (7.4.x),
  có thể đọc `.xlsb` — bước cài `.deb` thủ công được bỏ.
- MariaDB trở thành 10.11 (LTS). `start.sh` chạy `mariadb-upgrade` sau khi server sẵn sàng để
  thư mục dữ liệu 10.5 được nâng cấp tại chỗ; các lần sau lệnh này không làm gì.

Không chọn Trixie để hạn chế số thay đổi cùng lúc (MariaDB 11.x mới hơn, ICU/LibreOffice mới hơn).

## Hệ quả

- Image nhỏ hơn, tái lập được; cập nhật bảo mật qua `apt`.
- Việc nâng cấp thư mục dữ liệu là một chiều: **tạo snapshot Fly volume trước khi deploy**; rollback
  cần khôi phục snapshot cùng với image cũ.
- Bản build đã kiểm chứng: PHP 8.3.38, MariaDB 10.11.19, LibreOffice 7.4.7.
