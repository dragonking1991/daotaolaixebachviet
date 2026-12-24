<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0005-secrets-from-environment.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0005 — Nạp secret từ biến môi trường

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12

## Bối cảnh

`libraries/config.php` chứa hard-code mật khẩu DB, secret/salt dùng để hash, secret reCAPTCHA,
REST key của OneSignal và một mật khẩu quản trị tổng (`pass_admin`). Tên host production được
suy ra từ header `Host` do client gửi lên.

## Quyết định

- Đọc `MYSQL*`, `APP_SECRET`, `APP_SALT`, `RECAPTCHA_SITEKEY`, `RECAPTCHA_SECRET`,
  `ONESIGNAL_APP_ID`, `ONESIGNAL_REST_KEY` bằng `getenv()`, dự phòng về các giá trị cũ để một
  môi trường deploy chưa cấu hình vẫn hoạt động như trước.
- Bỏ `pass_admin`.
- `$server_name` = `APP_HOST`, nếu không thì dùng header `Host` chỉ khi nó khớp mẫu hostname[:port].
- Danh sách đầy đủ trong [INFRASTRUCTURE.md](../INFRASTRUCTURE.md#environment-variables).

## Hệ quả

- Có thể xoay vòng secret mà không cần sửa code (`fly secrets set`).
- Các giá trị dự phòng vẫn còn trong repository và lịch sử của nó: **hãy xoay vòng các khóa bên ngoài**;
  một thay đổi sau này nên bỏ các giá trị dự phòng khi đã xác nhận biến môi trường trên production.
