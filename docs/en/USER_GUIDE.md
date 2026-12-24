# Operator guide (admin staff and teachers)

This guide covers the screens that office staff, accountants, managers and teachers use every day. Labels are quoted in Vietnamese, as they appear in the UI, with an English explanation. Technical details are in MODULES.md. Permissions are in ROLES.md.

> The guide is based on the templates and source code. Screens you cannot see in the menu are hidden by your permission group. Ask an administrator to grant access.

---

## 1. Logging in

1. Open `https://<domain>/admin/` or `admin/index.php?com=user&act=login`. The login card is titled "Đăng nhập hệ thống" (system login). [login_tpl.php](../../admin/templates/user/login_tpl.php)
2. Enter "Tài khoản *" (username) and "Mật khẩu *" (password), then press "Đăng nhập" (log in). The form is submitted through [admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php).
3. Repeated wrong passwords are throttled. README-ADMIN gives the limit as 5 attempts per 15 minutes; see SECURITY.md.
4. "Xem website" (view website) on the login card opens the public site.

**Session rules** ([libraries/requick.php](../../libraries/requick.php))
- You are logged out after 24 hours without activity.
- If the same account logs in somewhere else, you see "Có người đang đăng nhập tài khoản của bạn." (someone else is logged in to your account). Change your password if you did not expect this.

**Top bar** ([header.php](../../admin/templates/layout/header.php))
- "Xin chào, …" (hello) opens the account menu: "Thông tin admin" (admin profile), "Đổi mật khẩu" (change password), "Đăng xuất" (log out).
- "Xóa bộ nhớ tạm" (clear cache) is also in the top bar.
- Shortcuts are shown for "Liên hệ" (contact messages) and "Đơn hàng" (orders), with counters under "Thông báo" (notifications).

## 2. Dashboard

"Bảng điều khiển" / "Dashboard" ([index_tpl.php](../../admin/templates/index_tpl.php)) shows:
- quick cards: "Cấu hình website", "Tài khoản", "Đổi mật khẩu", "Thư liên hệ";
- a "Thống kê truy cập tháng …" chart (monthly visits). Pick "Chọn tháng" / "Chọn năm" (month/year) to change the period.

Training staff have a separate overview: "QL Đào Tạo → Tổng quan" (`com=daotao&act=dashboard`), titled "Tổng quan đào tạo". It shows:
- "Khóa sắp mãn hạn (30 ngày tới)": courses ending in the next 30 days;
- "Thao tác gần đây": recent actions.

---

## 3. Website content

| Task | Menu path | URL |
|---|---|---|
| Edit news/articles | the matching news group (e.g. "Thông tin mới nhất", "Chiêu sinh - đào tạo", "Tài liệu", "Cảm nhận khách hàng", "Chính sách") | `com=news&act=man&type=<type>` |
| Edit static pages (About, Contact, lookup intros, footer) | "Quản lý trang tĩnh" | `com=static&act=capnhat&type=<type>` |
| Logo, banner, favicon, slideshow, photos, social links, video | "Quản lý hình ảnh - video" | `com=photo&act=photo_static|man_photo&type=<type>` |
| Contact mail ("Thư liên hệ") | "Quản lý nhận tin" | `com=newsletter&act=man&type=lien-he` |
| SEO of list pages (training, news, recruitment) | "Quản lý SEO page" | `com=seopage&act=capnhat&type=<type>` |
| Company info, hotline, analytics, season theme | "Thiết lập thông tin" | `com=setting&act=capnhat` |

**Typical list screen**
- Use "Thêm" (add) to create a record.
- Each row has edit (pencil) and delete (trash) icons.
- Tick rows, then use "Xóa mục đã chọn" (delete selected).
- Toggle the show/hide checkbox (`hienthi`) directly in the list.
- Change the sort number (`stt`) inline.

**Editors**
- Article bodies use CKEditor with a file browser (elFinder).
- Uploaded images over 4 MB are rejected with "Dung lượng hình ảnh lớn…" (image too large). [myscript.php](../../admin/assets/js/myscript.php)

**Season theme**
- In "Thiết lập thông tin", the season option `theme_mua` can be:
  - "default";
  - "Giáng sinh (Noel)" (Christmas);
  - "Tết Nguyên Đán" (Lunar New Year);
  - "auto": Noel in December, Tết from 15 January until 14 days after Tết.
- A logged-in admin can preview a theme by adding `?season=noel`, `?season=tet` or `?season=default` to a page URL.
- Code: [libraries/season_theme.php](../../libraries/season_theme.php).

---

## 4. Lookup data, exam periods, cabin and payroll

### 4.1 Lookup records (`product` types)

Lookup data for the public pages is stored as "product" records:
- `gplx`: licence;
- `gxn`: certificate;
- `qr`: payment QR;
- `cabin`: cabin students;
- `nhan-vien`: employees.

Each group has an "Import" link (`com=import&act=man&type=<type>`). On that screen, upload the Excel file and then check the result banner.

### 4.2 Exam periods ("Quản lý Kỳ Sát Hạch")

1. Go to "Danh sách" → "Thêm" and create the period.
2. Use "Upload QR" (`com=kysathach&act=upload`) to import the candidate file.
3. Candidates can then search by CCCD on `/tra-cuu-thong-tin` and `/tra-cuu-qr-thanh-toan`.

### 4.3 Cabin courses ("Quản lý khóa học cabin")

1. "Danh sách khóa": create a course with its time window.
2. "Import học viên": upload the student Excel file. Column F contains "Người nộp hồ sơ" (the applicant's file submitter), not the licence class.
3. Students open `/dang-ky-hoc-cabin`, identify themselves with their CCCD, pick a free shift and press "Xác nhận đăng ký" (confirm booking).
4. Staff can view, edit, auto-fill or delete bookings from the course's registration list (`act=dangky`).
5. Instead of importing Excel, pick one or more Training courses in "Lấy danh sách học viên từ khóa đào tạo" on the cabin course form. Saving copies the students and their file submitter names from Training. For a linked course, use "Lấy lại danh sách từ khóa đào tạo" to refresh names or add new students without recreating existing bookings.

### 4.4 Payroll

1. Import the payroll workbook under the employee group (`com=import&act=man&type=nhan-vien`).
   - The importer picks the matching worksheet itself.
   - It stores one row per employee per month.
   - Rows without a CCCD can be matched later through the reference code "Mã tra cứu".
2. Unit rates are set at `admin/index.php?com=payroll_config&act=capnhat`. There is **no menu link**; use the URL directly. The success message is "Cập nhật đơn giá thành công" (rates updated).
3. Employees look themselves up on `/tra-cuu-nhan-vien`.

### 4.5 Audit log and backups for Cabin, Invoices, Exam periods, Fuel

Admins see two extra entries at the bottom of the "QL Học Cabin", "QL Hóa đơn", "QL Kỳ Sát Hạch" and "Chi phí xăng dầu" menus. They work like the training ones in 5.4, but each covers only its own module:
- **"Nhật ký thao tác"**: saves, deletes, imports, approvals and payments in that module, with the user, time and the backup taken first. "Hoàn tác" (undo) appears on the latest restore only.
- **"Sao lưu & khôi phục"**: "Tạo bản sao lưu" (back up now), download, or "Khôi phục" (restore). Restoring a Cabin or Exam-period backup only touches that module's students and leaves other lookup records alone. Exam-period QR images deleted from disk are not brought back.

---

## 5. Training management ("QL Đào Tạo")

Menu groups ([daotao_menu.php](../../admin/templates/layout/daotao_menu.php)):
- "Hồ sơ & nguồn lực" (records & resources)
- "Quá trình học" (learning progress)
- "Lịch ôn & sát hạch" (review & exam schedule)
- "Kiểm tra & hoàn tất" (checks & completion)
- "Tài chính" (finance)
- "Quản trị" (administration)

### 5.1 Recommended import order

The order comes from [mau_import_daotao/HUONG_DAN.txt](../../mau_import_daotao/HUONG_DAN.txt), which ships with sample files.

1. `00_khoa.xlsx` → "Khóa đào tạo" (courses). Optional: importing students creates missing courses from the "Khóa" + "Hạng" columns.
2. `01_giao_vien.xlsx` → "Giáo viên" (teachers).
3. `03_xe_tap_lai.xlsx` → "Xe tập lái" (training vehicles).
4. `02_hoc_vien.xlsx` → "Học viên" (students). You do not need to choose a course.
5. `04_cabin.xlsx` → "Cabin (kết quả)" (cabin results).
6. `05_lythuyet_*.xlsx` → "Lý thuyết" (theory). Pick the subject first. There are six files: Cấu tạo, Kỹ thuật, Pháp luật 1/2/3, Đạo đức.
7. `06_dat.xlsx` → "DAT (trên đường)" (on-road DAT sessions).

"Thực hành hình" (practice-yard hours) has no import file. Enter it by hand or use auto-fill.

CCCD numbers are stored as 12-character text so leading zeros are kept. Format the CCCD column as **Text** in Excel.

### 5.2 Every import uses the same 4-step kit

1. Choose the file and press "Xem trước" / "Xem trước import" (preview).
   - The preview shows "Hệ thống đọc các cột như sau": how each "Cột Excel" (Excel column) or "Tiêu đề trong file" (header in file) maps to a "Trường hệ thống" (system field).
   - New rows ("Thêm mới"), updated rows ("Cập nhật") and error rows ("Dòng lỗi") are counted separately.
2. Confirm. Error rows are skipped ("Dòng lỗi (sẽ bị bỏ qua khi import)").
3. "Lịch sử import" (import history, also under "Lưu trữ import") lists the last 150 runs. From there you can download the error file, reprint ("In lại"), or undo ("Hoàn tác").
4. **Undo rules** ([ops.php](../../admin/sources/daotao/ops.php)):
   - only the latest successful training import can be undone;
   - only within 7 days;
   - only while its pre-import backup still exists;
   - only by an administrator.

The maximum file size is the smaller of the server's `upload_max_filesize` and `post_max_size` ([libraries/import_kit.php](../../libraries/import_kit.php)). The browser warns you before upload.

### 5.3 Day-to-day workflow (from README-DAOTAO-XANGDAU)

1. **Courses and students**:
   - "Khóa đào tạo": list, add, edit and export courses.
   - "Học viên": search ("Tìm"), add ("Thêm"), "Import học viên", "Xuất Excel".
   - "Xóa tất cả học viên chưa gán khóa" removes all students with no course.
2. **Teachers and vehicles**:
   - "Giáo viên": includes a password reset for the teacher portal, retirement ("thanh lý") and salary ("lương").
   - "Xe tập lái": includes the repair log ("sửa chữa", with photos and status "Đang sửa"/"Hoàn tất") and vehicle retirement.
3. **Theory**: progress and scores per subject.
   - **LMS template (3 yellow columns), recommended:** one file per subject with "Mã đăng nhập", the yellow hour columns "Xem giáo trình", "Ôn luyện", "Kiểm tra", and "Điểm kiểm tra". The upload page picks the subject from the file name (e.g. "Cấu tạo-code", "pháp luật-P1 code", "Đạo đức-code").
     - progress = (Xem + Ôn luyện + Kiểm tra) ÷ denominator × 100;
     - denominators are fixed: Cấu tạo **B11 8, B1/C1 18**; Đạo đức **B11 14, B1/C1 20** (by the student's licence class, else the course's); Kỹ thuật lái 20; Phần 1 25; Phần 2 40; Phần 3 25; Mô phỏng 4 (the "Điểm" hour column). The old per-course "Số giờ tối đa lý thuyết" inputs were removed; saved `lt_hours_<id_khoa>` values are ignored;
     - **Đạt** = progress ≥ 70 % **and** Điểm kiểm tra ≥ 5. Progress ≥ 70 % with a score below 5 shows **"Chưa đạt kiểm tra"** (badge "Chưa đạt KT"). Mô phỏng needs progress ≥ 70 % only.
     - The score rule applies to rows imported from 23/12/2026 and to any row saved in the "Sửa Lý thuyết" form; they carry `dt_lythuyet.xet_diem_kt = 1`. Older rows keep the progress-only rule until the course is re-imported.
   - Per-lesson online LT export (row 1 lesson titles plus "Ôn luyện" and "Kiểm tra", row 2 "Tiến độ hoàn thành" %) still works, using the same rule as the online system:
     - hours = Xem giáo trình hours × (lessons at 100 % ÷ all lessons) + Ôn luyện hours × Ôn luyện % + Kiểm tra hours × Kiểm tra %, with each part rounded to 2 decimals;
     - progress = hours ÷ total hours;
     - **Đạt** at 70 % or more. Simulation must be above 70 %.
   - The hours split per subject (Xem / Ôn luyện / Kiểm tra) defaults to the online B values: Cấu tạo 15/2/1, Kỹ thuật lái 13/6/1, Phần 1 10/14/1, Phần 2 12/27/1, Phần 3 2/22/1, Đạo đức 10/9/1, Mô phỏng 0/4/0.
   - To change the split for one course, use the table "Giờ LT của khóa đang chọn" on the Theory page. Blank fields keep the default. The split is saved in `dt_setting` key `lt_parts_<id_khoa>`. Re-import the files after changing it.
   - The simulation page ("Mô phỏng") reads the same export from the "Ôn luyện 120 tình huống" column.
   - "Đủ điều kiện học DAT" lists students allowed to start on-road DAT: all four theory subjects at 70 % progress or more **and** a score of 5 or more.
4. **Practice-yard hours** ("Thực hành hình"): enter hours and km, or auto-fill. Required minimums ([config_daotao.php](../../admin/sources/daotao/config_daotao.php)):
   - B11/B1: 34 h / 120 km (max 36 h / 130 km);
   - C1: 35 h / 115 km (max 37 h / 120 km);
   - C/CE: 7 h / 15 km (max 8 h / 20 km).
5. **DAT**: import DAT sessions. Mark passes in bulk ("Đạt toàn khóa"), or clear a manual override.
6. **"Tổng hợp"** (summary): one row per student with every requirement and the overall "Đủ điều kiện" (eligible) status.
7. **"Lịch ôn sát hạch"** (review schedule):
   - Create rounds and days.
   - Teachers register hours in the portal. Staff can also register for them.
   - Generate the schedule automatically, then export.
8. **"Ngày kiểm tra"** (exam sessions):
   1. Create a session.
   2. Add students: "Thêm vào kỳ" (add to session), "Lấy mã khóa từ hệ thống" (pull course codes), or Import.
   3. Filter with "Chỉ đủ điều kiện" (eligible only) or "Chỉ chưa đủ điều kiện" (not yet eligible). Filter results with "Chỉ đạt / Chỉ rớt / Chỉ vắng" (pass / fail / absent only).
   4. Export: "Xuất Excel (mẫu TTSH)" (TTSH template), "Kết quả kiểm tra (mẫu TTSH)" (results), "Xuất PDF" (one merged PDF: practice-hour sheet plus commitment per student).
9. **"Kết quả đào tạo"** (training results): import and export.
10. **"Số giấy HTKH"** (course-completion certificates):
    - "Lọc danh sách" (filter), then "Tạo giấy xác nhận" or "Cấp giấy hàng loạt" (issue in bulk).
    - Save study time with "Lưu thời gian học".
    - Output: "In giấy / Lưu PDF" (print / save PDF), "Xuất giấy Word", "Xuất giấy Excel".
    - Certificate numbers follow `<student code>-<class>`.
11. **"Kết quả sát hạch"** (state exam results):
    - Create a result period, upload the result file, review pending rows ("chờ xử lý"), add notes.
    - Users without manage rights only get the look-up view.
12. **"Thống kê hồ sơ"** (record statistics): reports with export.
13. **"Học phí, tạm ứng, thanh toán"** (fees, advances, payments):
    - Add entries, approve them, mark approved entries paid.
    - Preview the payment slip ("Xem trước phiếu thanh toán (chưa lưu)").
    - Export.
    - "Duyệt" (single row) and "Duyệt N mục đã chọn" first open **"Xem nội dung chi trước khi duyệt"**: the selected entries grouped by teacher with each teacher's subtotal, the advance/payment split and the grand total. Nothing is approved until you press "Xác nhận duyệt"; "Quay lại" cancels.
    - The "Chi cho giáo viên trong khóa" panel lists, for the selected course, each teacher's pending ("Chờ duyệt") amount, approved advance, payment, total and amount still to transfer. It shows as soon as the course has any entry. Check it before approving and before making the bank transfer. The fuel module's "Lọc thanh toán" page has the same per-course totals ("Tổng chi theo khóa").
    - Fuel price: the accountant enters daily prices in **"Giá xăng dầu theo ngày"** (`act=giaXd`; one date or a from/to range). Payments use the average of the entered days from course start (KG) to course end (MK); advances use KG to the advance date. X1/D1 and X2/D2 are no longer needed. A course with no daily price in its range falls back to X1/D1, X2/D2.
    - Fuel use defaults: 4-seat car 11 L/100 km, 7-seat car 13 L/100 km (edit in "Cấu hình"). On update, a saved 7-seat value of 14 (the old default) is changed to 13 once; other custom values are kept.

### 5.4 Archive, audit, backups

- **"Lưu trữ giáo vụ"**: store scanned documents per course with "Lưu các file scan" (save scans). Open or print a scan with "Mở / in".
- **"Nhật ký thao tác"**: audit log of who did what and when.
  - Use **"Hoàn tác"** on the latest restore while its linked backup still exists. Undo reverts only the tables covered by that restore, including later edits to those tables. It first backs up their current data and adds a new audit entry. Older, already-undone, or unlinked restores cannot be undone here.
- **"Sao lưu & khôi phục"**:
  - Lists backup files with "Tên file", "Dung lượng" and "Thời gian" (name, size, time).
  - The system creates a backup automatically before imports and destructive deletes. It keeps the newest 30 backups plus, separately, the newest 10 snapshots taken before a restore, so "Hoàn tác" stays available after later imports.
  - Use the download icon to save a copy, or "Khôi phục" (restore) to overwrite current data ("ghi đè") with that backup.
  - Restore with care.
- **"Cấu hình cổng GV"**: teacher-portal settings.

### 5.5 Teacher portal (`/cong-giao-vien`)

- **Login**: "Số CCCD" (ID number) and password. The default password is the teacher's CCCD, and you must change it on first login ("Đổi mật khẩu").
- **Forgotten password**: "Quên mật khẩu?" lets you reset ("Đặt lại mật khẩu") after confirming your date of birth and "Số điện thoại" (phone), which must match the records.
- **Tabs**:
  - "Đào tạo": your students with phone, training vehicle, course start (KG) and end (MK) dates; enter practice hours.
  - "Kết quả sát hạch": exam results of your own learners, searched by date ("Ngày sát hạch"), by learner name or CCCD ("Họ tên / CCCD", at least 2 characters), or both.
  - "Thanh toán XD": fuel-payment rounds ("Đợt thanh toán").
  - "Tạm ứng / Thanh toán": advances and payments that admin has approved for your students (all groups CK/BT/DAT), with totals (advance, payment, "Đã chi" paid, "Chờ chi" approved but not yet transferred) and a course filter. Pending entries are not shown.
  - "Lương": salary by "Tháng" (month).
  - "Đăng ký xe": register a training vehicle for a date and from/to time, choosing the course and the learner (both required), with an optional note. You only see vehicles that admin assigned to you; one vehicle can be assigned to several teachers. Bookings that overlap another booking on the same vehicle are refused. A "Lịch xe 7 ngày" grid (vehicles × days, with Tuần trước / Tuần sau / Hôm nay) shows every teacher's bookings on your assigned vehicles so you can find free slots; other teachers' bookings show the teacher and time but not the learner, and the "Đăng ký" button in a free cell pre-fills the vehicle and date in the form. Below it are your own bookings with a "Đối chiếu DAT" column (matches DAT / different vehicle / no DAT session / waiting for DAT data); you can cancel your future bookings. In admin **"Đăng ký xe GV"** (`act=thueXe`, its own permission card "Đăng ký xe GV": `daotao_thuexe_view` view bookings and DAT check, `_edit` cancel bookings and assign vehicles, `_delete` remove assignments; `daotao_xe_*` alone no longer grants it), users see every booking, per-vehicle totals and the DAT comparison, can filter "Chỉ cảnh báo" (no DAT session or different vehicle), cancel bookings, and assign vehicles to teachers in "Phân xe cho giáo viên" (`act=thueXeGan`): type the plate of an existing vehicle (any case or separators), filter teachers by name or CCCD, tick them and save; unticking everyone revokes the vehicle. Assignment is many-to-many, and a "Theo giáo viên" table lists each teacher's vehicles. With delete permission, the × on a teacher or plate badge removes that one pair, "Xóa xe" removes every teacher from a vehicle and "Xóa GV" removes every vehicle from a teacher (each asks for confirmation and is logged). Teachers see no vehicle until one is assigned. The vehicle list comes from "Xe tập lái" (vehicles marked liquidated are hidden).
  - Review-hour registration.
- You cannot register review hours until the default password has been changed ("Vui lòng đổi mật khẩu mặc định trước khi đăng ký giờ ôn.").

Students check their progress at `/tra-cuu-qua-trinh-hoc` using their "Số CCCD".

---

## 6. Fuel-cost workflow ("Chi phí xăng dầu")

1. **"Cấu hình định mức"** (quota configuration):
   - Set the amount per group and press "Lưu định mức".
   - "Tìm học viên" (find a student) lets you override one student's amount.
   - "DS đã điều chỉnh" lists the overrides; the delete icon reverts a student to the group amount.
2. **"Hóa đơn XD"** (fuel invoices):
   - "Import hóa đơn" (supports `.xls`/`.xlsx`/`.xlsb`), then preview.
   - Mark invoices checked or valid.
   - Filter by "Chưa thanh toán" / "Đã thanh toán" (unpaid / paid).
   - "Xóa toàn bộ" deletes **everything**, including settled invoices, and cannot be undone.
3. **"Học viên XD"** (fuel students):
   - "Import học viên". The roster's financial columns are kept.
   - "Đồng bộ HV đạt DAT" syncs students who passed DAT in training, after a preview.
   - Mark passes with "Đạt DAT mục đã chọn" (selected) or "Đạt DAT toàn khóa" (whole course).
   - "Xóa học viên theo giáo viên…" deletes one teacher's students before re-importing them.
   - "Xóa toàn khóa" deletes a whole course; "Xóa toàn bộ học viên…" deletes everything.
4. **"Quản lý khóa XD"**: merge courses, and undo a merge.
5. **"Quản lý CE"**: CE-class invoices, with a downloadable template.
6. **"Lọc thanh toán"** (payment filter), with tabs:
   - "Chưa kiểm tra" (not checked);
   - "Chờ duyệt" (checked, awaiting approval);
   - "Đã thanh toán" (paid).
   The steps:
   1. The accountant reviews each teacher ("Xem chi tiết") and confirms "Kế toán xác nhận đã kiểm tra", or checks all.
   2. The manager approves each teacher ("Duyệt thanh toán cho giáo viên này?") or "Duyệt tất cả".
   3. Undo options: return a teacher to unchecked ("Chuyển về chưa kiểm tra"), cancel an approval, or "Hủy ngày này" (cancel this day's approval).
   4. Exports:
      - one teacher's statement (Excel bảng kê);
      - "Xuất tổng hợp GV" (teacher summary);
      - "Xuất HV" (students);
      - "Xuất Excel" (all invoices and students);
      - a summary for the ticked teachers.
7. Teachers see their fuel payments on `/tra-cuu-xang-dau`. They search by "Số CCCD hoặc Mã tra cứu" (ID or reference code), optionally with "Từ ngày / Đến ngày" (date range), and can download an Excel file.

---

## 7. Common errors and fixes

| Message / symptom | Meaning | Fix |
|---|---|---|
| "Phiên thao tác không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang rồi thực hiện lại." | The CSRF token is missing or expired, e.g. from an old bookmarked action link or a tab left open too long | Reload the page from the menu and repeat the action |
| "Có người đang đăng nhập tài khoản của bạn." | The same account logged in elsewhere | Log in again; change your password if unexpected |
| "Bạn hãy chọn ít nhất 1 mục để xóa" | A bulk action was used with nothing ticked | Tick rows first |
| "Dung lượng hình ảnh lớn. Dung lượng cho phép <= 4MB" | The image is too large | Resize or compress it |
| "Không đọc được dòng dữ liệu nào" (import) | Header row not recognised, or wrong sheet | Use the sample file from "Tải file mẫu" / [mau_import_daotao/](../../mau_import_daotao/), keep the header names |
| CCCD lost its leading zero | Excel converted the ID to a number | Format the column as Text and re-import |
| "Đã quá 7 ngày kể từ lúc import." / "Chỉ hoàn tác được lượt import gần nhất…" | The undo window has passed, or this is not the latest import | Restore from "Sao lưu & khôi phục", or correct the data manually |
| Notice page closes by itself | Result pages redirect after 2 s on success or 8 s on error ([transfer.php](../../admin/templates/layout/transfer.php)) | Read the message before it redirects; errors stay longer |
| Menu item missing | Your permission group lacks the right | Ask an administrator (see ROLES.md) |
| Hóa đơn import screen errors | The `hoadon/upload` templates are missing (see MODULES.md §3.3) | Use "Hóa đơn XD" in the fuel module instead; report the problem to IT |

For further FAQs see §7 of `README-DAOTAO-XANGDAU.md` (Vietnamese).
