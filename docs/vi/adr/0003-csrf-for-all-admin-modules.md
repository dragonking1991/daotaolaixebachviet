<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0003-csrf-for-all-admin-modules.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0003 — Bảo vệ CSRF cho mọi module quản trị

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12

## Bối cảnh

Lớp CSRF chỉ tồn tại cho các module `daotao` và `xangdau` (danh sách act chỉ-đọc tường minh).
Mọi module quản trị khác (news, product, user, photo, setting, …) thực hiện thao tác ghi — kể cả
xóa — qua link GET thuần và form POST không được bảo vệ, và các endpoint AJAX quản trị không có token.

## Quyết định

Mở rộng [libraries/admin_csrf.php](../../../libraries/admin_csrf.php):
- `daotao` / `xangdau`: giữ nguyên quy tắc (allow-list chỉ-đọc).
- Mọi module khác: **mọi request POST** đều cần token; request GET cần token khi act
  khớp `^(save|delete|create|sync|upload[A-Z])` (`admin_csrf_legacy_write_act`).
  `com=user&act=login` được miễn.
- [requick.php](../../../libraries/requick.php) gọi `admin_csrf_guard()` sau bước kiểm tra đăng nhập.
- AJAX quản trị ([admin/ajax/ajax_config.php](../../../admin/ajax/ajax_config.php)) gọi
  `admin_csrf_ajax_guard()` (HTTP 403 khi token thiếu hoặc sai).
- Các lệnh ghi của elFinder yêu cầu token hợp lệ.
- Phía client, [admin-csrf.js](../../../admin/assets/js/admin-csrf.js) gắn token vào
  link cùng origin, thuộc tính `data-url`, form và jQuery AJAX (header `X-CSRF-Token`), kể cả
  các node được thêm sau (MutationObserver). `window.adminCsrfUrl(url)` có sẵn cho code tùy biến.

## Hệ quả

- Các request thuộc phạm vi các guard này cần token hợp lệ. Kiểm tra tường minh các route ghi mới,
  đặc biệt là các action GET cũ có tên không khớp với các prefix đã liệt kê.
- JavaScript tùy biến tạo request không dùng jQuery phải tự thêm token.
- Form được post sau khi session hết hạn sẽ hiển thị thông báo "phiên không hợp lệ" thay vì lưu.
