<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/README.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Trường dạy lái xe Bách Việt — Tài liệu kỹ thuật (Tiếng Việt)

Thư mục này là bản dịch tiếng Việt của tài liệu kỹ thuật cho mã nguồn `daotaolaixebachviet.edu.vn`:
một website công khai viết bằng PHP thuần (không framework) cùng trang quản trị, nơi chạy luôn các
hệ thống nghiệp vụ của trường:

- **Website công khai**: tin tức, khóa học/sản phẩm, trang tĩnh, liên hệ, luyện lý thuyết online,
  tra cứu công khai (kết quả thi theo CCCD/số định danh, tra cứu đào tạo xăng dầu, tra cứu nhân viên
  bảng lương), cổng giáo viên (`cong-giao-vien`), đăng ký lịch cabin.
- **CMS quản trị**: nội dung, SEO, hình ảnh, cấu hình, người dùng và nhóm quyền.
- **Quản lý đào tạo lái xe (`daotao`)**: học viên, khóa, giáo viên, kỳ thi / sát hạch, kết quả,
  điều kiện DAT, chứng chỉ/hồ sơ HTKH, cabin, lưu trữ, sao lưu.
- **Quản lý đào tạo xăng dầu (`xangdau`)**: danh sách, hóa đơn, thanh toán, quyết toán CE, xuất file.
- **Tra cứu nhân viên bảng lương**, sổ sửa chữa xe, nhập/xuất Excel và Word.

## Trạng thái

| Mục | Giá trị |
|------|-------|
| Runtime (mục tiêu) | PHP **8.3** trên `php:8.3-apache-bookworm` (nâng cấp từ PHP 7.4 / Bullseye) |
| Cơ sở dữ liệu | MariaDB 10.11 chạy trong cùng container (volume Fly.io); MySQL 8.0 trong `docker-compose.yml` cho môi trường local |
| Hosting | Fly.io (`fly.toml`, app `bachviet-daotao`, region `sin`) và Render (`render.yaml`) |
| Nhánh nâng cấp | `feat/php83-upgrade` — xem [ROADMAP.md](ROADMAP.md) và [adr/](adr/) |

## Bắt đầu từ đâu

- Lập trình viên mới: [INDEX.md](INDEX.md) → [ARCHITECTURE.md](ARCHITECTURE.md) → [CONVENTIONS.md](CONVENTIONS.md).
- Nhân viên vận hành / quản trị: [USER_GUIDE.md](USER_GUIDE.md).
- Triển khai: [INFRASTRUCTURE.md](INFRASTRUCTURE.md).
- Công việc bảo mật: [SECURITY.md](SECURITY.md) và [KNOWN_LIMITATIONS.md](KNOWN_LIMITATIONS.md).

## Giữ tài liệu luôn cập nhật

Tài liệu là một phần của mọi thay đổi. **Bản tiếng Anh ([../en/](../en/)) là nguồn chuẩn**: khi
thay đổi hành vi, cập nhật file tương ứng trong `docs/en/` cùng commit, rồi cập nhật bản dịch trong
`docs/vi/` (có thể làm ở commit sau, nhưng đừng để lệch lâu).

| Bạn đã thay đổi… | Cập nhật |
|---|---|
| Routing, bootstrap, thư viện | ARCHITECTURE.md, INSIGHTS_GRAPH.md |
| Một bảng hoặc migration | DATABASE.md |
| Một module, act hoặc endpoint | MODULES.md, USER_GUIDE.md |
| Phân quyền hoặc đăng nhập | ROLES.md, SECURITY.md |
| Docker / Fly / biến môi trường | INFRASTRUCTURE.md |
| Một quyết định quan trọng | một ADR mới trong [adr/](adr/) |
| Một lỗi hoặc nợ kỹ thuật đã biết | KNOWN_LIMITATIONS.md, ROADMAP.md |

Các ghi chú cũ ở thư mục gốc (`README-ADMIN.md`, `README-FRONTEND.md`,
`README-DAOTAO-XANGDAU.md`, `PRODUCT.md`) và các đề xuất trong `openspec/changes/` vẫn là nguồn
lịch sử; thư mục này là tài liệu tham chiếu được duy trì. Hình ảnh và sơ đồ dùng chung đặt trong
[../assets/](../assets/).

## Ghi chú cho AI agent

Mỗi file trong `docs/vi/` mở đầu bằng một comment `AI-NOTE` yêu cầu AI agent đọc bản `docs/en/`
thay vì bản dịch. Lý do: hai bản có cùng nội dung, đọc cả hai là nạp trùng ngữ cảnh; và tiếng Việt
tốn nhiều token hơn tiếng Anh cho cùng một nội dung. Quy tắc chung cho AI nằm ở
[../../AGENTS.md](../../AGENTS.md).
