<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/INDEX.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Mục lục tài liệu

| Tài liệu | Đối tượng | Nội dung |
|----------|----------|----------|
| [README.md](README.md) | Mọi người | Tổng quan dự án, trạng thái, quy tắc duy trì tài liệu |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Lập trình viên | Điểm vào, vòng đời request, thư viện, sơ đồ thư mục |
| [CONVENTIONS.md](CONVENTIONS.md) | Lập trình viên | Quy ước code, bảng thuật ngữ tiếng Việt, kiểm thử |
| [DATABASE.md](DATABASE.md) | Lập trình viên, DBA | Bảng, quan hệ, migration, cột nhạy cảm |
| [MODULES.md](MODULES.md) | Lập trình viên | Danh mục module quản trị/công khai, act và endpoint |
| [ROLES.md](ROLES.md) | Lập trình viên, quản trị | Tác nhân, quyền, ma trận phân quyền |
| [SECURITY.md](SECURITY.md) | Lập trình viên, vận hành | Mô hình bảo mật, phát hiện và khắc phục từ audit, secrets |
| [INFRASTRUCTURE.md](INFRASTRUCTURE.md) | Vận hành | Docker image, Fly.io/Render, biến môi trường, DB, sao lưu, rollback |
| [EXTENSIONS.md](EXTENSIONS.md) | Lập trình viên | Cách thêm module/endpoint; thư viện bên thứ ba |
| [I18N.md](I18N.md) | Lập trình viên | Xử lý ngôn ngữ và văn bản tiếng Việt |
| [UX.md](UX.md) | Lập trình viên, thiết kế | Cấu trúc giao diện quản trị/front, assets, pattern |
| [USER_GUIDE.md](USER_GUIDE.md) | Nhân viên quản trị, giáo viên | Quy trình làm việc hằng ngày |
| [INSIGHTS_GRAPH.md](INSIGHTS_GRAPH.md) | Lập trình viên | Đồ thị phụ thuộc và luồng dữ liệu, điểm nóng |
| [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md) | Mọi người | Vấn đề đã biết, nợ kỹ thuật, phần chưa kiểm thử |
| [ROADMAP.md](ROADMAP.md) | Mọi người | Trạng thái nâng cấp PHP 8.3 và bước tiếp theo |
| [adr/](adr/) | Lập trình viên | Hồ sơ quyết định kiến trúc (ADR) |

## Hồ sơ quyết định kiến trúc (ADR)

| ADR | Tiêu đề | Trạng thái |
|-----|-------|--------|
| [0001](adr/0001-upgrade-php-8.3.md) | Nâng cấp runtime từ PHP 7.4 lên PHP 8.3 | Đã chấp nhận |
| [0002](adr/0002-debian-bookworm-base-image.md) | Dùng base image Debian Bookworm | Đã chấp nhận |
| [0003](adr/0003-csrf-for-all-admin-modules.md) | Bảo vệ CSRF cho mọi module quản trị | Đã chấp nhận |
| [0004](adr/0004-password-hash-migration.md) | Chuyển mật khẩu quản trị sang `password_hash` | Đã chấp nhận |
| [0005](adr/0005-secrets-from-environment.md) | Nạp secrets từ biến môi trường | Đã chấp nhận |
| [0006](adr/0006-keep-phpexcel-for-now.md) | Tạm giữ PHPExcel đã vá | Đã chấp nhận |

ADR mới: viết bản tiếng Anh trong `docs/en/adr/` trước (cấu trúc Context / Decision / Consequences,
đánh số tuần tự), thêm dòng vào cả hai mục lục, rồi thêm bản dịch vào đây.
