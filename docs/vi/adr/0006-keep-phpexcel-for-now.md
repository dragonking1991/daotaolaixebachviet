<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../../en/adr/0006-keep-phpexcel-for-now.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# ADR 0006 — Tạm thời giữ PHPExcel đã vá

- Trạng thái: Đã chấp nhận
- Ngày: 2026-12

## Bối cảnh

Mọi thao tác import/export Excel (import học viên, kết quả kỳ thi `.xls`, bảng lương, báo cáo đào tạo xăng dầu)
đều dùng thư viện PHPExcel đã bị bỏ, được vendor trong `libraries/PHPExcel/`. Thư viện kế nhiệm
PhpSpreadsheet có API khác (namespace, phương thức đổi tên) và sẽ phải sửa hàng chục
file nghiệp vụ.

## Quyết định

Với bản nâng cấp PHP 8.3, giữ PHPExcel và vá ở mức tối thiểu (string offset, thứ tự tham số,
khai báo dynamic property, TypeError autofilter của Excel5). Kiểm chứng bằng fixture: 12 workbook
được đọc và ghi lại thành `.xls`/`.xlsx` cho ra output giống hệt nhau giữa bản gốc/7.4 và bản đã vá/8.3.

## Hệ quả

- Rủi ro nâng cấp nhỏ và dễ review.
- PHPExcel vẫn không được bảo trì; deprecation có thể xuất hiện ở các nhánh code không được fixture bao phủ.
- Việc chuyển sang PhpSpreadsheet nằm trong [ROADMAP](../ROADMAP.md) như một dự án riêng, lý tưởng là
  đặt sau một adapter mỏng để code nghiệp vụ chỉ phải sửa một lần.
