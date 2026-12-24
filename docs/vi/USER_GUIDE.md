<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/USER_GUIDE.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Hướng dẫn vận hành (nhân viên văn phòng và giáo viên)

Tài liệu này hướng dẫn các màn hình mà nhân viên văn phòng, kế toán, quản lý và giáo viên dùng hằng ngày. Tên nút, mục được ghi đúng như trên giao diện. Chi tiết kỹ thuật xem MODULES.md. Phân quyền xem ROLES.md.

> Hướng dẫn được viết dựa trên giao diện và mã nguồn. Nếu không thấy một màn hình trong menu, nghĩa là nhóm quyền của bạn chưa được cấp. Hãy nhờ quản trị viên cấp quyền.

---

## 1. Đăng nhập

1. Mở `https://<domain>/admin/` hoặc `admin/index.php?com=user&act=login`. Khung đăng nhập có tiêu đề "Đăng nhập hệ thống". [login_tpl.php](../../admin/templates/user/login_tpl.php)
2. Nhập "Tài khoản *" và "Mật khẩu *", rồi bấm "Đăng nhập". Biểu mẫu được gửi qua [admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php).
3. Nhập sai mật khẩu nhiều lần sẽ bị tạm chặn. README-ADMIN ghi giới hạn là 5 lần trong 15 phút; xem SECURITY.md.
4. Nút "Xem website" trên khung đăng nhập mở trang web công khai.

**Quy tắc phiên đăng nhập** ([libraries/requick.php](../../libraries/requick.php))
- Bạn sẽ bị đăng xuất sau 24 giờ không thao tác.
- Nếu cùng tài khoản đăng nhập ở nơi khác, bạn sẽ thấy thông báo "Có người đang đăng nhập tài khoản của bạn.". Hãy đổi mật khẩu nếu đó không phải là bạn.

**Thanh trên cùng** ([header.php](../../admin/templates/layout/header.php))
- "Xin chào, …" mở menu tài khoản: "Thông tin admin", "Đổi mật khẩu", "Đăng xuất".
- Nút "Xóa bộ nhớ tạm" cũng nằm trên thanh này.
- Có lối tắt tới "Liên hệ" và "Đơn hàng", kèm bộ đếm trong mục "Thông báo".

## 2. Bảng điều khiển

Trang "Bảng điều khiển" / "Dashboard" ([index_tpl.php](../../admin/templates/index_tpl.php)) gồm:
- các thẻ truy cập nhanh: "Cấu hình website", "Tài khoản", "Đổi mật khẩu", "Thư liên hệ";
- biểu đồ "Thống kê truy cập tháng …". Chọn "Chọn tháng" / "Chọn năm" để đổi khoảng thời gian.

Bộ phận đào tạo có trang tổng quan riêng: "QL Đào Tạo → Tổng quan" (`com=daotao&act=dashboard`), tiêu đề "Tổng quan đào tạo". Trang này hiển thị:
- "Khóa sắp mãn hạn (30 ngày tới)": các khóa kết thúc trong 30 ngày tới;
- "Thao tác gần đây": các thao tác mới nhất.

---

## 3. Nội dung website

| Việc cần làm | Đường dẫn menu | URL |
|---|---|---|
| Sửa tin tức/bài viết | nhóm tin tương ứng (vd. "Thông tin mới nhất", "Chiêu sinh - đào tạo", "Tài liệu", "Cảm nhận khách hàng", "Chính sách") | `com=news&act=man&type=<type>` |
| Sửa trang tĩnh (Giới thiệu, Liên hệ, phần giới thiệu trang tra cứu, chân trang) | "Quản lý trang tĩnh" | `com=static&act=capnhat&type=<type>` |
| Logo, banner, favicon, slideshow, hình ảnh, liên kết mạng xã hội, video | "Quản lý hình ảnh - video" | `com=photo&act=photo_static|man_photo&type=<type>` |
| Thư liên hệ ("Thư liên hệ") | "Quản lý nhận tin" | `com=newsletter&act=man&type=lien-he` |
| SEO các trang danh sách (đào tạo, tin tức, tuyển dụng) | "Quản lý SEO page" | `com=seopage&act=capnhat&type=<type>` |
| Thông tin công ty, hotline, analytics, giao diện theo mùa | "Thiết lập thông tin" | `com=setting&act=capnhat` |

**Màn hình danh sách thường gặp**
- Bấm "Thêm" để tạo mới.
- Mỗi dòng có biểu tượng sửa (bút chì) và xóa (thùng rác).
- Đánh dấu các dòng rồi bấm "Xóa mục đã chọn".
- Bật/tắt ô hiển thị (`hienthi`) ngay trong danh sách.
- Sửa số thứ tự (`stt`) ngay trên dòng.

**Trình soạn thảo**
- Nội dung bài viết dùng CKEditor kèm trình quản lý file (elFinder).
- Ảnh tải lên lớn hơn 4 MB sẽ bị từ chối với thông báo "Dung lượng hình ảnh lớn…". [myscript.php](../../admin/assets/js/myscript.php)

**Giao diện theo mùa**
- Trong "Thiết lập thông tin", tùy chọn mùa `theme_mua` có thể là:
  - "default" (mặc định);
  - "Giáng sinh (Noel)";
  - "Tết Nguyên Đán";
  - "auto" (tự động): Noel trong tháng 12, Tết từ ngày 15 tháng 1 đến 14 ngày sau Tết.
- Admin đã đăng nhập có thể xem trước giao diện bằng cách thêm `?season=noel`, `?season=tet` hoặc `?season=default` vào URL trang.
- Mã nguồn: [libraries/season_theme.php](../../libraries/season_theme.php).

---

## 4. Dữ liệu tra cứu, kỳ sát hạch, cabin và bảng lương

### 4.1 Dữ liệu tra cứu (các loại `product`)

Dữ liệu tra cứu cho trang công khai được lưu dưới dạng bản ghi "product":
- `gplx`: giấy phép lái xe;
- `gxn`: giấy xác nhận;
- `qr`: QR thanh toán;
- `cabin`: học viên cabin;
- `nhan-vien`: nhân viên.

Mỗi nhóm có liên kết "Import" (`com=import&act=man&type=<type>`). Tại màn hình đó, tải file Excel lên rồi kiểm tra thông báo kết quả.

### 4.2 Kỳ sát hạch ("Quản lý Kỳ Sát Hạch")

1. Vào "Danh sách" → "Thêm" để tạo kỳ.
2. Dùng "Upload QR" (`com=kysathach&act=upload`) để nhập file thí sinh.
3. Sau đó thí sinh có thể tra cứu theo CCCD tại `/tra-cuu-thong-tin` và `/tra-cuu-qr-thanh-toan`.

### 4.3 Khóa học cabin ("Quản lý khóa học cabin")

1. "Danh sách khóa": tạo khóa kèm khoảng thời gian.
2. "Import học viên": tải file Excel học viên lên.
3. Học viên mở `/dang-ky-hoc-cabin`, xác minh bằng CCCD, chọn ca còn trống và bấm "Xác nhận đăng ký".
4. Nhân viên có thể xem, sửa, tự động điền hoặc xóa lượt đăng ký trong danh sách đăng ký của khóa (`act=dangky`).

### 4.4 Bảng lương

1. Import file bảng lương trong nhóm nhân viên (`com=import&act=man&type=nhan-vien`).
   - Hệ thống tự chọn sheet phù hợp.
   - Mỗi nhân viên được lưu một dòng cho mỗi tháng.
   - Dòng không có CCCD có thể được ghép sau qua "Mã tra cứu".
2. Đơn giá được thiết lập tại `admin/index.php?com=payroll_config&act=capnhat`. **Không có mục menu**; hãy gõ trực tiếp URL. Thông báo thành công là "Cập nhật đơn giá thành công".
3. Nhân viên tự tra cứu tại `/tra-cuu-nhan-vien`.

---

## 5. Quản lý đào tạo ("QL Đào Tạo")

Các nhóm menu ([daotao_menu.php](../../admin/templates/layout/daotao_menu.php)):
- "Hồ sơ & nguồn lực"
- "Quá trình học"
- "Lịch ôn & sát hạch"
- "Kiểm tra & hoàn tất"
- "Tài chính"
- "Quản trị"

### 5.1 Thứ tự import khuyến nghị

Thứ tự này lấy từ [mau_import_daotao/HUONG_DAN.txt](../../mau_import_daotao/HUONG_DAN.txt), đi kèm các file mẫu.

1. `00_khoa.xlsx` → "Khóa đào tạo". Không bắt buộc: khi import học viên, hệ thống tự tạo các khóa còn thiếu từ cột "Khóa" + "Hạng".
2. `01_giao_vien.xlsx` → "Giáo viên".
3. `03_xe_tap_lai.xlsx` → "Xe tập lái".
4. `02_hoc_vien.xlsx` → "Học viên". Không cần chọn khóa.
5. `04_cabin.xlsx` → "Cabin (kết quả)".
6. `05_lythuyet_*.xlsx` → "Lý thuyết". Chọn môn trước. Có sáu file: Cấu tạo, Kỹ thuật, Pháp luật 1/2/3, Đạo đức.
7. `06_dat.xlsx` → "DAT (trên đường)".

"Thực hành hình" không có file import. Nhập tay hoặc dùng chức năng tự động điền.

Số CCCD được lưu dạng chuỗi 12 ký tự để giữ số 0 ở đầu. Hãy định dạng cột CCCD trong Excel là **Text**.

### 5.2 Mọi lần import đều theo cùng 4 bước

1. Chọn file và bấm "Xem trước" / "Xem trước import".
   - Màn hình xem trước hiển thị "Hệ thống đọc các cột như sau": mỗi "Cột Excel" hoặc "Tiêu đề trong file" tương ứng với "Trường hệ thống" nào.
   - Dòng mới ("Thêm mới"), dòng cập nhật ("Cập nhật") và dòng lỗi ("Dòng lỗi") được đếm riêng.
2. Xác nhận. Dòng lỗi sẽ bị bỏ qua ("Dòng lỗi (sẽ bị bỏ qua khi import)").
3. "Lịch sử import" (cũng có trong "Lưu trữ import") liệt kê 150 lượt gần nhất. Tại đây bạn có thể tải file lỗi, "In lại" hoặc "Hoàn tác".
4. **Quy tắc hoàn tác** ([ops.php](../../admin/sources/daotao/ops.php)):
   - chỉ hoàn tác được lượt import đào tạo thành công gần nhất;
   - chỉ trong vòng 7 ngày;
   - chỉ khi bản sao lưu trước import vẫn còn;
   - chỉ quản trị viên mới được hoàn tác.

Dung lượng file tối đa là giá trị nhỏ hơn giữa `upload_max_filesize` và `post_max_size` của máy chủ ([libraries/import_kit.php](../../libraries/import_kit.php)). Trình duyệt sẽ cảnh báo trước khi tải lên.

### 5.3 Quy trình hằng ngày (theo README-DAOTAO-XANGDAU)

1. **Khóa học và học viên**:
   - "Khóa đào tạo": xem danh sách, thêm, sửa và xuất khóa.
   - "Học viên": "Tìm", "Thêm", "Import học viên", "Xuất Excel".
   - "Xóa tất cả học viên chưa gán khóa" xóa mọi học viên chưa thuộc khóa nào.
2. **Giáo viên và xe**:
   - "Giáo viên": có đặt lại mật khẩu cổng giáo viên, "thanh lý" và "lương".
   - "Xe tập lái": có nhật ký "sửa chữa" (kèm ảnh và trạng thái "Đang sửa"/"Hoàn tất") và thanh lý xe.
3. **Lý thuyết**: tiến độ và điểm theo từng môn.
   - "Đủ điều kiện học DAT" liệt kê học viên được bắt đầu học DAT trên đường: cả bốn môn lý thuyết đạt tiến độ từ 70 % trở lên **và** điểm từ 5 trở lên.
4. **"Thực hành hình"**: nhập số giờ và km, hoặc tự động điền. Mức tối thiểu ([config_daotao.php](../../admin/sources/daotao/config_daotao.php)):
   - B11/B1: 34 giờ / 120 km (tối đa 36 giờ / 130 km);
   - C1: 35 giờ / 115 km (tối đa 37 giờ / 120 km);
   - C/CE: 7 giờ / 15 km (tối đa 8 giờ / 20 km).
5. **DAT**: import các phiên DAT. Đánh dấu đạt hàng loạt ("Đạt toàn khóa"), hoặc bỏ đánh dấu thủ công.
6. **"Tổng hợp"**: mỗi học viên một dòng, gồm mọi điều kiện và trạng thái chung "Đủ điều kiện".
7. **"Lịch ôn sát hạch"**:
   - Tạo đợt và ngày ôn.
   - Giáo viên đăng ký giờ trên cổng giáo viên. Nhân viên cũng có thể đăng ký thay.
   - Tạo lịch tự động, rồi xuất file.
8. **"Ngày kiểm tra"**:
   1. Tạo một kỳ kiểm tra.
   2. Thêm học viên: "Thêm vào kỳ", "Lấy mã khóa từ hệ thống" hoặc Import.
   3. Lọc bằng "Chỉ đủ điều kiện" hoặc "Chỉ chưa đủ điều kiện". Lọc kết quả bằng "Chỉ đạt / Chỉ rớt / Chỉ vắng".
   4. Xuất: "Xuất Excel (mẫu TTSH)", "Kết quả kiểm tra (mẫu TTSH)", "Xuất PDF" (một file PDF gộp: phiếu giờ thực hành kèm bản cam kết của từng học viên).
9. **"Kết quả đào tạo"**: import và xuất.
10. **"Số giấy HTKH"** (giấy hoàn thành khóa học):
    - "Lọc danh sách", rồi "Tạo giấy xác nhận" hoặc "Cấp giấy hàng loạt".
    - Lưu thời gian học bằng "Lưu thời gian học".
    - Xuất: "In giấy / Lưu PDF", "Xuất giấy Word", "Xuất giấy Excel".
    - Số giấy có dạng `<student code>-<class>`.
11. **"Kết quả sát hạch"**:
    - Tạo kỳ kết quả, tải file kết quả lên, xem các dòng "chờ xử lý", thêm ghi chú.
    - Người dùng không có quyền quản lý chỉ thấy màn hình tra cứu.
12. **"Thống kê hồ sơ"**: báo cáo kèm xuất file.
13. **"Học phí, tạm ứng, thanh toán"**:
    - Thêm khoản, duyệt, đánh dấu khoản đã duyệt là đã thanh toán.
    - Xem trước phiếu thanh toán ("Xem trước phiếu thanh toán (chưa lưu)").
    - Xuất file.

### 5.4 Lưu trữ, nhật ký, sao lưu

- **"Lưu trữ giáo vụ"**: lưu tài liệu scan theo từng khóa bằng "Lưu các file scan". Mở hoặc in bản scan bằng "Mở / in".
- **"Nhật ký thao tác"**: ghi lại ai đã làm gì, lúc nào.
- **"Sao lưu & khôi phục"**:
  - Liệt kê các file sao lưu với "Tên file", "Dung lượng" và "Thời gian".
  - Hệ thống tự động sao lưu trước khi import và trước khi xóa dữ liệu không thể khôi phục.
  - Bấm biểu tượng tải xuống để lưu một bản, hoặc "Khôi phục" để "ghi đè" dữ liệu hiện tại bằng bản sao lưu đó.
  - Hãy cẩn thận khi khôi phục.
- **"Cấu hình cổng GV"**: thiết lập cổng giáo viên.

### 5.5 Cổng giáo viên (`/cong-giao-vien`)

- **Đăng nhập**: "Số CCCD" và mật khẩu. Mật khẩu mặc định là số CCCD của giáo viên, và bạn phải đổi mật khẩu ở lần đăng nhập đầu tiên ("Đổi mật khẩu").
- **Quên mật khẩu**: "Quên mật khẩu?" cho phép "Đặt lại mật khẩu" sau khi xác nhận ngày sinh và "Số điện thoại", phải khớp với hồ sơ.
- **Các tab**:
  - "Đào tạo": học viên của bạn; nhập giờ thực hành.
  - "Kết quả sát hạch": kết quả theo "Ngày sát hạch".
  - "Thanh toán XD": các "Đợt thanh toán" xăng dầu.
  - "Lương": lương theo "Tháng".
  - "Xe phụ trách": xe được giao, có "Thêm nhật ký" / "Lưu nhật ký" để ghi nhật ký sửa chữa và "Cập nhật trạng thái".
  - Đăng ký giờ ôn.
- Bạn chưa thể đăng ký giờ ôn khi chưa đổi mật khẩu mặc định ("Vui lòng đổi mật khẩu mặc định trước khi đăng ký giờ ôn.").

Học viên tra cứu quá trình học tại `/tra-cuu-qua-trinh-hoc` bằng "Số CCCD".

---

## 6. Quy trình chi phí xăng dầu ("Chi phí xăng dầu")

1. **"Cấu hình định mức"**:
   - Nhập mức tiền cho từng nhóm rồi bấm "Lưu định mức".
   - "Tìm học viên" cho phép đặt mức riêng cho một học viên.
   - "DS đã điều chỉnh" liệt kê các mức riêng; biểu tượng xóa đưa học viên về mức của nhóm.
2. **"Hóa đơn XD"**:
   - "Import hóa đơn" (hỗ trợ `.xls`/`.xlsx`/`.xlsb`), rồi xem trước.
   - Đánh dấu hóa đơn đã kiểm tra hoặc hợp lệ.
   - Lọc theo "Chưa thanh toán" / "Đã thanh toán".
   - "Xóa toàn bộ" xóa **tất cả**, kể cả hóa đơn đã thanh toán, và không thể hoàn tác.
3. **"Học viên XD"**:
   - "Import học viên". Các cột tài chính của danh sách được giữ lại.
   - "Đồng bộ HV đạt DAT" đồng bộ các học viên đã đạt DAT bên đào tạo, sau bước xem trước.
   - Đánh dấu đạt bằng "Đạt DAT mục đã chọn" hoặc "Đạt DAT toàn khóa".
   - "Xóa học viên theo giáo viên…" xóa học viên của một giáo viên trước khi import lại.
   - "Xóa toàn khóa" xóa cả một khóa; "Xóa toàn bộ học viên…" xóa tất cả.
4. **"Quản lý khóa XD"**: gộp khóa và hoàn tác gộp khóa.
5. **"Quản lý CE"**: hóa đơn lớp CE, có file mẫu để tải về.
6. **"Lọc thanh toán"**, gồm các tab:
   - "Chưa kiểm tra";
   - "Chờ duyệt" (đã kiểm tra, chờ duyệt);
   - "Đã thanh toán".
   Các bước:
   1. Kế toán xem từng giáo viên ("Xem chi tiết") và xác nhận "Kế toán xác nhận đã kiểm tra", hoặc kiểm tra tất cả.
   2. Quản lý duyệt từng giáo viên ("Duyệt thanh toán cho giáo viên này?") hoặc "Duyệt tất cả".
   3. Hoàn tác: đưa giáo viên về chưa kiểm tra ("Chuyển về chưa kiểm tra"), hủy duyệt, hoặc "Hủy ngày này" (hủy duyệt của ngày đó).
   4. Xuất file:
      - bảng kê của một giáo viên (Excel bảng kê);
      - "Xuất tổng hợp GV";
      - "Xuất HV";
      - "Xuất Excel" (tất cả hóa đơn và học viên);
      - bảng tổng hợp cho các giáo viên đã đánh dấu.
7. Giáo viên xem thanh toán xăng dầu tại `/tra-cuu-xang-dau`. Tìm theo "Số CCCD hoặc Mã tra cứu", có thể kèm "Từ ngày / Đến ngày", và có thể tải file Excel.

---

## 7. Lỗi thường gặp và cách xử lý

| Thông báo / hiện tượng | Ý nghĩa | Cách xử lý |
|---|---|---|
| "Phiên thao tác không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang rồi thực hiện lại." | Mã CSRF bị thiếu hoặc hết hạn, vd. do mở liên kết thao tác cũ đã lưu, hoặc để tab mở quá lâu | Tải lại trang từ menu và thực hiện lại |
| "Có người đang đăng nhập tài khoản của bạn." | Cùng tài khoản đã đăng nhập ở nơi khác | Đăng nhập lại; đổi mật khẩu nếu đó không phải là bạn |
| "Bạn hãy chọn ít nhất 1 mục để xóa" | Dùng thao tác hàng loạt khi chưa đánh dấu dòng nào | Đánh dấu dòng trước |
| "Dung lượng hình ảnh lớn. Dung lượng cho phép <= 4MB" | Ảnh quá lớn | Thu nhỏ hoặc nén ảnh |
| "Không đọc được dòng dữ liệu nào" (khi import) | Không nhận ra dòng tiêu đề, hoặc sai sheet | Dùng file mẫu từ "Tải file mẫu" / [mau_import_daotao/](../../mau_import_daotao/), giữ nguyên tên tiêu đề cột |
| CCCD mất số 0 ở đầu | Excel đã đổi số CCCD thành dạng số | Định dạng cột là Text và import lại |
| "Đã quá 7 ngày kể từ lúc import." / "Chỉ hoàn tác được lượt import gần nhất…" | Đã quá hạn hoàn tác, hoặc đây không phải lượt import gần nhất | Khôi phục từ "Sao lưu & khôi phục", hoặc sửa dữ liệu thủ công |
| Trang thông báo tự đóng | Trang kết quả tự chuyển sau 2 giây nếu thành công hoặc 8 giây nếu lỗi ([transfer.php](../../admin/templates/layout/transfer.php)) | Đọc thông báo trước khi trang chuyển; thông báo lỗi hiển thị lâu hơn |
| Thiếu mục trong menu | Nhóm quyền của bạn chưa có quyền này | Nhờ quản trị viên (xem ROLES.md) |
| Lỗi ở màn hình import Hóa đơn | Thiếu các template `hoadon/upload` (xem MODULES.md §3.3) | Dùng "Hóa đơn XD" trong phân hệ xăng dầu; báo lỗi cho bộ phận IT |

Xem thêm câu hỏi thường gặp tại §7 của `README-DAOTAO-XANGDAU.md` (tiếng Việt).
