<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0004-password-hash-migration.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0004 — Chuyển mật khẩu quản trị sang `password_hash`

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12

## Bối cảnh

Mật khẩu quản trị được lưu dưới dạng `md5(secret . password . salt)` với secret/salt dùng chung trong
`config.php` — dễ brute force nhanh một khi DB hoặc file cấu hình bị lộ. `table_user.password` là
`varchar(225)`, đủ lớn cho hash bcrypt/argon.

## Quyết định

- Mật khẩu mới/được đổi dùng `password_hash($pw, PASSWORD_DEFAULT)`
  (`Functions::hash_admin_password`).
- Đăng nhập dùng `Functions::verify_admin_password()`: `password_verify` cho hash hiện đại; nếu không thì
  so sánh md5 kiểu cũ bằng `hash_equals`. Một lần đăng nhập thành công với hash cũ (hoặc thuật toán đã lỗi thời)
  sẽ **hash lại** và lưu hash mới trước khi tính hash của session.
- `session_regenerate_id(true)` sau khi đăng nhập; token đăng nhập sinh từ `random_bytes`.

## Hệ quả

- Chuyển đổi trong suốt, không bắt buộc đặt lại mật khẩu. Tài khoản không bao giờ đăng nhập sẽ giữ hash md5 —
  cân nhắc đặt lại mật khẩu cho chúng.
- `APP_SECRET`/`APP_SALT` phải giữ nguyên giá trị hiện tại cho đến khi chuyển đổi hoàn tất.
- Mật khẩu thành viên và front-end nằm ngoài phạm vi (vẫn dùng md5) — xem
  [KNOWN_LIMITATIONS.md](../KNOWN_LIMITATIONS.md#security).
