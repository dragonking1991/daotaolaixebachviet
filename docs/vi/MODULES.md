<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/MODULES.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Danh mục module

File này liệt kê mọi module chức năng trong mã nguồn trường lái xe Bách Việt:
- các module CMS quản trị,
- các module con quản lý đào tạo (`daotao`),
- các module con chi phí xăng dầu (`xangdau`),
- các trang frontend công khai,
- các endpoint AJAX,
- các công cụ import và export Excel/Word.

Tên bảng dùng tiền tố `#_` của code, được thay lúc chạy bằng tiền tố DB đã cấu hình. Về schema xem DATABASE.md. Về phân quyền xem ROLES.md. Về luồng request xem ARCHITECTURE.md.

> Quy ước
> - **URL admin**: `admin/index.php?com=<com>&act=<act>[&type=<type>]`.
> - **Template**: `admin/templates/<path>_tpl.php`.
> - **URL frontend**: `/<slug>`, được phân giải bởi [libraries/router.php](../../libraries/router.php).
> - "chưa xác định" nghĩa là đọc code không trả lời được câu hỏi nếu không chạy thử.

---

## 1. Cách điều phối module admin

- **Điểm vào**: [admin/index.php](../../admin/index.php).
- **Định tuyến, đăng nhập và phân quyền**: [libraries/requick.php](../../libraries/requick.php).
  1. `com` phải khớp `/^[a-zA-Z_]*$/`.
  2. Người dùng chưa đăng nhập bị chuyển hướng tới `com=user&act=login`.
  3. Một lớp bảo vệ CSRF chạy, dùng [libraries/admin_csrf.php](../../libraries/admin_csrf.php) và [admin/assets/js/admin-csrf.js](../../admin/assets/js/admin-csrf.js).
  4. File `admin/sources/<com>.php` được include. Nếu file đó không tồn tại, template dashboard `index` được hiển thị.
- **Cờ phân quyền**: `$config['permission']` được đặt `true` trong [libraries/config-type.php](../../libraries/config-type.php) (dòng 83). `README-ADMIN.md` nói cờ này tắt; code là chuẩn.
- **Khóa phân quyền**: khi cờ bật, mỗi request được kiểm tra theo khóa `<com>_<act>[_<type>]`. Có thêm các alias cho `daotao` và `xangdau`; xem ROLES.md.
- **Cache**: các act lưu và xóa sẽ xóa cache file.
- **Loại nội dung**: các "type" đang dùng (danh mục tin, vị trí ảnh, v.v.) được khai báo trong [libraries/config-type.php](../../libraries/config-type.php).
- **Menu**: [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php), cùng [daotao_menu.php](../../admin/templates/layout/daotao_menu.php) cho đào tạo.

---

## 2. Các module CMS admin cốt lõi

### 2.1 `index` – Dashboard ("Bảng điều khiển")
- **Mục đích**: trang đầu tiên sau khi đăng nhập. Hiển thị biểu đồ lượt truy cập theo tháng với bộ chọn "Chọn tháng" / "Chọn năm" và các thẻ lối tắt: "Cấu hình website" (cài đặt site), "Tài khoản", "Đổi mật khẩu", "Thư liên hệ".
- **URL**: `admin/index.php`.
- **File**: [admin/templates/index_tpl.php](../../admin/templates/index_tpl.php). Tài nguyên biểu đồ nằm trong `admin/assets/apexcharts/`.
- **Bảng**: `#_counter` (thống kê lượt truy cập).

### 2.2 `user` – Đăng nhập, tài khoản admin, thành viên, nhóm quyền
- **Mục đích**: đăng nhập/đăng xuất admin, hồ sơ admin, CRUD tài khoản admin, CRUD thành viên, nhóm quyền.
- **URL**: `com=user&act=login`.
- **Act**: `login`, `logout`, `admin_edit`, `man`/`add`/`edit`/`save`/`delete` (thành viên), `man_admin`/`add_admin`/`edit_admin`/`save_admin`/`delete_admin`, `permission_group`/`add_permission_group`/`edit_permission_group`/`save_permission_group`/`delete_permission_group`.
- **File**: [admin/sources/user.php](../../admin/sources/user.php), [admin/templates/user/](../../admin/templates/user/) (màn hình đăng nhập: `login_tpl.php`), [admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php).
- **Bảng**: `#_user`, `#_member`, `#_permission`, `#_permission_group`. Bộ đếm chống brute-force được lưu trong `#_user_limit` (README-ADMIN).
- **Menu**: "Quản lý user" → "Thông tin admin" (hồ sơ admin), "Tài khoản admin".

### 2.3 `news` – Bài viết với tối đa 4 cấp danh mục
- **Mục đích**: bài viết cho từng loại tin. Các type đang dùng: `chieu-sinh-dao-tao` (chiêu sinh), `tin-tuc` (tin tức), `dao-tao` (đào tạo), `tai-lieu` (tài liệu), `cam-nhan` (cảm nhận học viên), `chinh-sach` (chính sách).
- **URL**: `com=news&act=man&type=<type>`.
- **Act**: `man`/`add`/`edit`/`save`/`delete`/`copy`, các cấp danh mục `man_list`/`man_cat`/`man_item`/`man_sub` (mỗi cấp có add/edit/save/delete riêng), và các act ảnh gallery.
- **File**: [admin/sources/news.php](../../admin/sources/news.php), [admin/templates/news/](../../admin/templates/news/).
- **Bảng**: `#_news`, `#_news_list`, `#_news_cat`, `#_news_item`, `#_news_sub`, `#_gallery`, `#_seo`.

### 2.4 `product` – Bản ghi sản phẩm, được tái dùng làm dữ liệu tra cứu
- **Mục đích**: CRUD sản phẩm chung với 4 cấp danh mục, thương hiệu/màu/kích cỡ, gallery và sao chép. Trên site này các type đang dùng chứa **dữ liệu tra cứu**, không phải hàng bán:
  - `gplx`: tra cứu giấy phép lái xe;
  - `nhan-vien`: nhân viên và bảng lương;
  - `gxn`: giấy xác nhận;
  - `qr`: QR thanh toán, ẩn khỏi menu;
  - `cabin`: học viên cabin.
- **URL**: `com=product&act=man&type=<type>`.
- **File**: [admin/sources/product.php](../../admin/sources/product.php), [admin/templates/product/](../../admin/templates/product/).
- **Bảng**: `#_product`, `#_product_list`, `#_product_cat`, `#_product_item`, `#_product_sub`, `#_product_brand`, `#_product_mau`, `#_product_size`, `#_gallery`.
- **Openspec**: [add-employee-lookup](../../openspec/changes/add-employee-lookup/), [payroll-employee-import-v2](../../openspec/changes/payroll-employee-import-v2/).

### 2.5 `static` – Trang tĩnh
- **Mục đích**: một bản ghi cho mỗi type tĩnh: `gioi-thieu` (giới thiệu), `lien-he` (liên hệ, nhãn "Đăng ký tận nơi"), `tra-cuu` ("Tra cứu thông tin", phần giới thiệu tra cứu), `tra-cuu-nhan-vien` (phần giới thiệu tra cứu nhân viên), `footer`.
- **URL**: `com=static&act=capnhat&type=<type>`.
- **Act**: `capnhat`, `save`.
- **File**: [admin/sources/static.php](../../admin/sources/static.php), [admin/templates/static/](../../admin/templates/static/).
- **Bảng**: `#_static`.

### 2.6 `photo` – Logo, banner, slide, thư viện ảnh, video
- **Mục đích**: ảnh đơn (`photo_static`: logo, banner, favicon) và danh sách ảnh (`man_photo`: slide, hinh-anh, mangxahoi, video).
- **URL**: `com=photo&act=photo_static&type=logo` hoặc `com=photo&act=man_photo&type=slide`.
- **Act**: `photo_static`, `save_static`, `man_photo`, `add_photo`, `edit_photo`, `save_photo`, `delete_photo`.
- **File**: [admin/sources/photo.php](../../admin/sources/photo.php), [admin/templates/photo/](../../admin/templates/photo/).
- **Bảng**: `#_photo`.
- **Menu**: "Quản lý hình ảnh - video".

### 2.7 `gallery` – Ảnh gallery gắn với tin tức hoặc sản phẩm
- **Act**: `man_photo`, `add_photo`, `edit_photo`, `save_photo`, `delete_photo`.
- **File**: [admin/sources/gallery.php](../../admin/sources/gallery.php).
- **Bảng**: `#_gallery`.

### 2.8 `setting` – Cài đặt site ("Thiết lập thông tin")
- **Mục đích**: thông tin công ty, dữ liệu liên hệ, analytics và JS trong head, JSON tùy chọn (gồm `theme_mua`, giao diện theo mùa; xem UX.md).
- **URL**: `com=setting&act=capnhat`.
- **File**: [admin/sources/setting.php](../../admin/sources/setting.php), [admin/templates/setting/](../../admin/templates/setting/).
- **Bảng**: `#_setting`, `#_seo`.

### 2.9 `seopage` – SEO cho các trang danh sách
- **Mục đích**: tiêu đề, từ khóa và mô tả SEO cho các trang danh sách `dao-tao`, `tin-tuc` và `tuyen-dung`.
- **URL**: `com=seopage&act=capnhat&type=<type>`.
- **Act**: `capnhat`, `save`.
- **File**: [admin/sources/seopage.php](../../admin/sources/seopage.php).
- **Bảng**: `#_seopage`, theo README-ADMIN.

### 2.10 Các module CMS khác

| com | Mục đích | Act | File chính | Bảng |
|---|---|---|---|---|
| `contact` | Dữ liệu gửi từ form liên hệ | man, edit, save, delete | [contact.php](../../admin/sources/contact.php) | `#_contact` |
| `newsletter` | Newsletter / "Thư liên hệ" (type `lien-he`) | man, add, edit, save, delete | [newsletter.php](../../admin/sources/newsletter.php) | `#_newsletter` |
| `tags` | Tag | man, add, edit, save, delete | [tags.php](../../admin/sources/tags.php) | `#_tags` |
| `lang` | Chuỗi ngôn ngữ | man, add, edit, save, delete, create | [lang.php](../../admin/sources/lang.php) | `#_lang` |
| `order` | Đơn hàng (shop bị tắt: `order.active` false) | man, edit, save, delete | [order.php](../../admin/sources/order.php) | `#_order`, `#_order_detail`, `#_status` |
| `places` | Tỉnh/quận/phường/đường (bị tắt: `places.active` false) | CRUD city/district/wards/street | [places.php](../../admin/sources/places.php) | `#_city`, `#_district`, `#_wards`, `#_street` |
| `pushOnesignal` | Web push (bị tắt: `onesignal` false) | man, add, edit, save, delete, sync | [pushOnesignal.php](../../admin/sources/pushOnesignal.php) | `#_pushonesignal` |
| `cache` | Xóa cache file ("Xóa bộ nhớ tạm") | delete | [cache.php](../../admin/sources/cache.php) | – |

Các tên bảng `#_newsletter`, `#_tags`, `#_city`… và `#_pushonesignal` theo đúng quy tắc đặt tên nhưng chưa được kiểm tra lại từng bảng.

---

## 3. Các module admin trường lái nằm ngoài `daotao`

### 3.1 `kysathach` – Kỳ sát hạch và tra cứu QR ("Quản lý Kỳ Sát Hạch")
- **Mục đích**: tạo kỳ sát hạch, upload danh sách thí sinh dạng Excel kèm dữ liệu QR, và quản lý các dòng đã upload. Các trang công khai `tra-cuu-thong-tin` và `tra-cuu-qr-thanh-toan` đọc dữ liệu này.
- **URL**: `com=kysathach&act=man`; upload tại `com=kysathach&act=upload` (menu "Upload QR").
- **Act**: `man`, `add`, `edit`, `save`, `delete`, `upload`, `uploadExcel`, `data`, `ajaxData`, `saveData`, `deleteData`, `deleteAllData`.
- **File**: [admin/sources/kysathach.php](../../admin/sources/kysathach.php), [admin/templates/kysathach/](../../admin/templates/kysathach/) (`man`, `upload`, `data`).
- **Bảng**: `#_kysathach`, `#_product`.
- **Migration**: [migration_kysathach.sql](../../migration_kysathach.sql).

### 3.2 `cabin` – Lên lịch và đăng ký khóa học cabin ("Quản lý khóa học cabin")
- **Mục đích**: tạo khóa học cabin mô phỏng, import học viên từ Excel, và quản lý các ca mà học viên đặt trên trang công khai `dang-ky-hoc-cabin`.
- **URL**: `com=cabin&act=man` ("Danh sách khóa"); `com=cabin&act=upload` ("Import học viên").
- **Act**: `man`, `add`, `edit`, `save`, `delete`, `upload`, `uploadExcel`, `data`, `ajaxData`, `saveData`, `deleteData`, `deleteAllData`, `exportExcel`, `dangky`, `add_dangky`, `edit_dangky`, `save_dangky`, `delete_dangky`, `full_dangky`, `autofill_dangky`.
- **File**: [admin/sources/cabin.php](../../admin/sources/cabin.php), [admin/templates/cabin/](../../admin/templates/cabin/) (`man`, `upload`, `data`, `dangky` gồm `items`, `item_add`, `full_items`).
- **Bảng**: `#_cabin_khoahoc`, `#_cabin_dangky`, `#_product` (type `cabin`).
- **Migration**: [migration_cabin.sql](../../migration_cabin.sql).
- **Openspec**: [add-cabin-schedule-registration](../../openspec/changes/add-cabin-schedule-registration/).

### 3.3 `hoadon` – Danh sách hóa đơn cũ ("QL Hóa đơn")
- **Mục đích**: import và liệt kê hóa đơn. Module này tách biệt với hóa đơn của module xăng dầu ở §5.
- **URL**: `com=hoadon&act=man` ("Danh sách hóa đơn"); `com=hoadon&act=upload` ("Import hóa đơn").
- **Act**: `man`, `upload`, `uploadExcel`, `delete`, `deleteAll`.
- **File**: [admin/sources/hoadon.php](../../admin/sources/hoadon.php), [admin/templates/hoadon/man/items_tpl.php](../../admin/templates/hoadon/man/items_tpl.php), và CSS [hoadon-theme.css](../../admin/assets/css/hoadon-theme.css).
- **Bảng**: `#_hoadon`.
- **Migration**: [migration_hoadon.sql](../../migration_hoadon.sql).
- ⚠️ Source đặt template `hoadon/upload/items` và `hoadon/upload/preview`, nhưng thư mục `admin/templates/hoadon/upload/` **không** tồn tại. Vì vậy màn hình upload có thể rơi vào lỗi hoặc 404. Hành vi lúc chạy chưa xác định.

### 3.4 `payroll_config` – Đơn giá lương
- **Mục đích**: sửa bốn đơn giá: `payroll_rate_td`, `payroll_rate_ss`, `payroll_rate_c1`, `payroll_rate_ce`. Khi thành công hiển thị "Cập nhật đơn giá thành công".
- **URL**: `com=payroll_config&act=capnhat`.
- **Act**: `capnhat`, `save`.
- **File**: [admin/sources/payroll_config.php](../../admin/sources/payroll_config.php), [libraries/payroll_config.php](../../libraries/payroll_config.php), [admin/templates/payroll_config/man/item_edit_tpl.php](../../admin/templates/payroll_config/man/item_edit_tpl.php).
- **Lưu trữ**: xử lý qua `getPayrollRateConfig` / `savePayrollRateConfig`; bảng cụ thể chưa xác định ở đây.
- Không có liên kết nào tới module này trong [menu.php](../../admin/templates/layout/menu.php). Muốn vào phải dùng URL trực tiếp; các lối vào khác chưa xác định.

---

## 4. Quản lý đào tạo – `com=daotao`

- **Dispatcher**: [admin/sources/daotao.php](../../admin/sources/daotao.php). File này include các file con trong [admin/sources/daotao/](../../admin/sources/daotao/) và [xangdau/daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php).
- **Act mặc định**: danh sách khóa (`khoa`).
- **Kiểm tra quyền** (xem ROLES.md):
  - `dt_guard(dt_p(section, action))`, với các action `view`/`edit`/`delete`/`import`/`export`.
  - Cần `daotao_man` cho dashboard, nhật ký, sao lưu và cấu hình cổng giáo viên.
  - Hoàn tác import yêu cầu admin (`dt_admin_guard`).
- **Menu**: [daotao_menu.php](../../admin/templates/layout/daotao_menu.php), nhóm "QL Đào Tạo". Các mục người dùng không có quyền sẽ bị ẩn.
- **Template**: [admin/templates/daotao/](../../admin/templates/daotao/). Form sửa chung dùng [crud_form_tpl.php](../../admin/templates/daotao/crud_form_tpl.php); xem trước import dùng [import_preview_tpl.php](../../admin/templates/daotao/import_preview_tpl.php).
- **Migration**: [migration_daotao.sql](../../migration_daotao.sql). Helper schema: [daotao/schema.php](../../admin/sources/daotao/schema.php).
- **Openspec**: [add-student-training-management](../../openspec/changes/add-student-training-management/), [add-vehicle-repair-log](../../openspec/changes/add-vehicle-repair-log/).
- **File Excel mẫu**: [mau_import_daotao/](../../mau_import_daotao/).

### 4.1 Bảng module con

| Nhãn menu (mô tả) | Act (`com=daotao&act=…`) | Source | Thư mục template | Bảng |
|---|---|---|---|---|
| Tổng quan | `dashboard` | [ops.php](../../admin/sources/daotao/ops.php) | `dashboard/` | nhiều bảng (chỉ đọc) |
| Khóa đào tạo | `khoa`, `exportKhoa`, `khoaAdd`, `khoaEdit`, `khoaSave`, `khoaDeleteSelected`, `uploadKhoa`, `uploadKhoaExcel` | [khoa.php](../../admin/sources/daotao/khoa.php) | `khoa/` (`items`, `item_add`, `upload`) | `#_dt_khoa` |
| Học viên | `hocvien`, `deleteUnassignedHocvien`, `exportHocvien`, `uploadHocvien`, `uploadHocvienExcel` | [hocvien.php](../../admin/sources/daotao/hocvien.php) | `hocvien/` | `#_dt_hocvien` |
| Giáo viên | `giaovien`, `exportGiaovien`, `uploadGiaovien(Excel)`, `gvResetPass`, `gvThanhLy`, `gvLuong` | [giaovien.php](../../admin/sources/daotao/giaovien.php) | `giaovien/` (gồm `luong`) | `#_dt_giaovien`, `#_nhanvien_luong` |
| Xe tập lái | `xe`, `exportXe`, `xeThanhLy`, `uploadXe(Excel)`, `xeSuachua`, `xeSuachuaImage`, `xeSuachuaSave`, `xeSuachuaDelete` | [xe.php](../../admin/sources/daotao/xe.php), [xe_suachua.php](../../admin/sources/daotao/xe_suachua.php) | `xe/` (`items`, `suachua`, `upload`) | `#_dt_xe`, `#_dt_xe_suachua` |
| Lưu trữ giáo vụ (bản scan) | `luutru`, `luutruUpload`, `luutruFile`, `luutruDelete` | [luutru.php](../../admin/sources/daotao/luutru.php) | `luutru/` | `#_dt_luutru_giaovu` |
| Lưu trữ import (lịch sử import) | `importHistory`, `importErrors`, `importReprint`, `importUndo`, `importTemplate` | [import_kit.php](../../libraries/import_kit.php) | [import/history_tpl.php](../../admin/templates/import/history_tpl.php) | các bảng import-kit (xem DATABASE.md) |
| Lý thuyết (6 môn + mô phỏng) | `lythuyet`, `exportLythuyet`, `uploadLythuyet(Excel)`, `saveLythuyetCheck`, `saveLythuyetOnlineUrl`, `saveLythuyetHours` | [lythuyet.php](../../admin/sources/daotao/lythuyet.php), [mophong.php](../../admin/sources/daotao/mophong.php) | `lythuyet/`, `mophong/` | `#_dt_lythuyet`, `#_dt_mophong` |
| Đủ điều kiện học DAT | `dieukienDat`, `exportDieukienDat` | [dat_eligibility.php](../../admin/sources/daotao/dat_eligibility.php) | `dat_eligibility/` | đọc các bảng lý thuyết |
| Cabin (kết quả) | `cabinkq`, `exportCabin`, `uploadCabin(Excel)` | [cabin_kq.php](../../admin/sources/daotao/cabin_kq.php) | `cabinkq/` | `#_dt_cabin_kq` |
| Thực hành hình (giờ học sa hình) | `hinh`, `exportHinh`, `saveHinh`, `saveHinhSelected`, `hinhAutoFill`, `hinhDatAll` | [thuchanh_hinh.php](../../admin/sources/daotao/thuchanh_hinh.php) | `hinh/` | `#_dt_thuchanh_hinh` |
| DAT (trên đường – các phiên DAT) | `dat`, `exportDat`, `uploadDat(Excel)`, `datDatAll`, `datOverrideClear` | [dat.php](../../admin/sources/daotao/dat.php) | `dat/` | `#_dt_dat_phien`, `#_dt_dat_override` |
| Lịch ôn sát hạch | `lichon`, `lichonDetail/Save/Delete/Status/NgaySave/NgayDelete/DkSave/DkDelete/Auto/Clear/Cell`, `exportLichon`, `exportLichonDk` | [lichon.php](../../admin/sources/daotao/lichon.php), [libraries/lichon_lib.php](../../libraries/lichon_lib.php) | `lichon/` (+ [lichon.css](../../admin/assets/css/lichon.css), [lichon.js](../../admin/assets/js/lichon.js)) | `#_dt_lo_dot`, `#_dt_lo_ngay`, `#_dt_lo_dangky`, `#_dt_lo_lich` |
| Tổng hợp (theo từng học viên) | `tonghop`, `exportTonghop` | [tonghop.php](../../admin/sources/daotao/tonghop.php) | `tonghop/` | đọc mọi bảng `#_dt_*` |
| Ngày kiểm tra (kỳ thi) | `kythi`, `kythiDetail`, `kythiSave`, `kythiDelete`, `kythiAddEligible`, `kythiAddOne`, `kythiAddManual`, `kythiRemove`, `kythiRemoveSelected`, `kythiSyncKhoa`, `kythiClearResults`, `kythiClearHtkh`, `exportKythi`, `exportKythiMau3`, `exportKythiKetqua`, `kythiUpload`, `kythiImportExcel`, `kythiRoster`, `kythiImportRoster`, `kythiTracuu` | [kythi.php](../../admin/sources/daotao/kythi.php), [kythi_mau3.php](../../admin/sources/daotao/kythi_mau3.php) | `kythi/` (`items`, `detail`, `upload`, `roster`, `tracuu`; template Word `mau03_hinh.docx`) | `#_dt_ky_thi`, `#_dt_ky_thi_hv` |
| Kết quả đào tạo | `ketquadaotao`, `ketquaImport`, `ketquaImportExcel`, `exportKetqua` | [ketquadaotao.php](../../admin/sources/daotao/ketquadaotao.php) | `ketquadaotao/` | `#_dt_ky_thi_hv` và các bảng liên quan (chưa xác định đầy đủ) |
| Số giấy HTKH (giấy chứng nhận hoàn thành khóa học) | `htkh`, `saveHtkh`, `htkhCapGiay`, `htkhCapGiayKy`, `htkhScheduleSave`, `htkhPrint`, `htkhPrintKy`, `htkhExcelKy`, `htkhWordKy`, `uploadHtkh(Excel)`, `exportHtkh` | [htkh.php](../../admin/sources/daotao/htkh.php), [htkh_documents.php](../../admin/sources/daotao/htkh_documents.php) | `htkh/` | `#_dt_htkh`, `#_dt_setting` |
| Kết quả sát hạch (sát hạch nhà nước) | `sathach` (chỉ còn tra cứu nếu không có quyền quản lý), `sathachTracuu`, `uploadSathach(Excel)`, `exportSathach`, `createSathachPeriod`, `deleteSathachPeriod(sSelected)`, `saveSathachNotes`, `sathachPending`, `saveSathachPending` | [sathach.php](../../admin/sources/daotao/sathach.php), [sathach_link.php](../../admin/sources/daotao/sathach_link.php), [sathach_summary.php](../../admin/sources/daotao/sathach_summary.php) | `sathach/` (gồm `pending`) | `#_dt_sat_hach`, `#_dt_sh_ky`, `#_dt_sh_import_row` |
| Thống kê hồ sơ | `thongke`, `exportThongke` | [thongke.php](../../admin/sources/daotao/thongke.php) | `thongke/` | đọc `#_dt_*` |
| Học phí, tạm ứng, thanh toán (tài chính) | `taichinh`, `saveTaichinh`, `editTaichinhEntry`, `deleteTaichinhEntry(ies)`, `approveTaichinhEntry(ies)`, `payTaichinhApproved`, `previewTaichinh`, `saveTaichinhConfig`, `exportTaichinh`, `exportTaichinhMau` | [taichinh.php](../../admin/sources/daotao/taichinh.php), [taichinh_calc.php](../../admin/sources/daotao/taichinh_calc.php), [taichinh_export.php](../../admin/sources/daotao/taichinh_export.php) | `taichinh/` | `#_dt_taichinh`, đọc `#_xd_hocvien` |
| Nhật ký thao tác | `audit` | [ops.php](../../admin/sources/daotao/ops.php) | `audit/` | bảng nhật ký (xem DATABASE.md) |
| Sao lưu & khôi phục | `backup`, `backupRestore`, `backupDownload` | [ops.php](../../admin/sources/daotao/ops.php) | `backup/` | bản snapshot trong `backups/` |
| Cấu hình cổng GV | `congGvConfig`, `congGvConfigSave` | [conggv.php](../../admin/sources/daotao/conggv.php) | `conggv_config/` | `#_dt_setting` |

Các action chung được nhiều mục dùng: `crudEdit`, `crudSave`, `crudDelete`, `crudDeleteSelected`, `crudDeleteAll`, `crudUndo`, `modulePassSelected`, `moduleDeleteSelected`. Chúng nằm trong [crud.php](../../admin/sources/daotao/crud.php) và render `daotao/crud_form`.

Helper:
- [helpers.php](../../admin/sources/daotao/helpers.php)
- [config_daotao.php](../../admin/sources/daotao/config_daotao.php): ngưỡng xếp hạng.
- [excel_open.php](../../admin/sources/daotao/excel_open.php)
- [export.php](../../admin/sources/daotao/export.php)

### 4.2 Quy tắc nghiệp vụ từ code và README-DAOTAO-XANGDAU

- **Ngưỡng thực hành sa hình** (giờ / km):
  - B11/B1: trên 34 giờ và ít nhất 120 km, tối đa 36 giờ / 130 km.
  - C1: trên 35 giờ và ít nhất 115 km, tối đa 37 giờ / 120 km.
  - C/CE: trên 7 giờ và ít nhất 15 km, tối đa 8 giờ / 20 km.
  - Các giá trị được định nghĩa trong [config_daotao.php](../../admin/sources/daotao/config_daotao.php) (khoảng dòng 87).
- **Điều kiện học DAT**: cả bốn môn lý thuyết có tiến độ ít nhất 70 % và điểm ít nhất 5.
- **Định dạng số giấy HTKH**: `<mã học viên>-<lớp>`.

---

## 5. Quản lý chi phí xăng dầu – `com=xangdau`

- **Dispatcher**: [admin/sources/xangdau.php](../../admin/sources/xangdau.php). File này nạp [libraries/xangdau_config.php](../../libraries/xangdau_config.php) và các file con trong [admin/sources/xangdau/](../../admin/sources/xangdau/).
- **Kiểm tra quyền**: `xd_permission_denied($act)` trong [permissions.php](../../admin/sources/xangdau/permissions.php).
- **Menu**: "Chi phí xăng dầu".
- **Migration**: [migration_xangdau.sql](../../migration_xangdau.sql).
- **Openspec**:
  - [add-fuel-cost-management](../../openspec/changes/add-fuel-cost-management/)
  - [fuel-cost-import-xlsb-and-bangke](../../openspec/changes/fuel-cost-import-xlsb-and-bangke/)
  - [fuel-cost-exports-corrections-khoa-quota](../../openspec/changes/fuel-cost-exports-corrections-khoa-quota/)
  - [add-xd-roster-financial-import](../../openspec/changes/add-xd-roster-financial-import/)
  - [xoa-hoc-vien-theo-giao-vien](../../openspec/changes/xoa-hoc-vien-theo-giao-vien/)

| Nhãn menu (mô tả) | Act | Source | Thư mục template | Bảng |
|---|---|---|---|---|
| Cấu hình định mức | `config`, `saveConfig`, `xoaDieuChinhHocVien` | [config.php](../../admin/sources/xangdau/config.php) | `xangdau/config/` | `#_xd_config` |
| Hóa đơn XD (hóa đơn xăng dầu) | `hoadon`, `uploadHoadon`, `uploadHoadonExcel`, `deleteHoadon`, `deleteHoadonSelected`, `deleteAllHoadon`, `toggleKiemTraHoadon`, `toggleHopLeHoadon`, `xuatHoadonExcel` | [hoadon_crud.php](../../admin/sources/xangdau/hoadon_crud.php), [hoadon_import.php](../../admin/sources/xangdau/hoadon_import.php) | `xangdau/hoadon/`, `xangdau/uploadHoadon/` | `#_xd_hoadon` |
| Học viên XD (học viên xăng dầu) | `hocvien`, `uploadHocvien`, `uploadHocvienExcel` (có xem trước), `deleteHocvien`, `deleteHocvienSelected`, `deleteHocvienByGv`, `deleteAllHocvien`, `updateHocvienStatus`, `updateHocvienInfo`, `markImportedDat`, `xuatHocvienExcel`, `xuatToanBoDanhSachHocVien` | [hocvien_crud.php](../../admin/sources/xangdau/hocvien_crud.php), [hocvien_import.php](../../admin/sources/xangdau/hocvien_import.php), [hocvien_financial_import.php](../../admin/sources/xangdau/hocvien_financial_import.php) | `xangdau/hocvien/`, `xangdau/uploadHocvien/` (`items`, `preview`) | `#_xd_hocvien` |
| (trên Học viên XD) Đồng bộ HV đạt DAT | `syncTrainingDat`, `syncTrainingDatPreview` | [daotao_sync.php](../../admin/sources/xangdau/daotao_sync.php) | `xangdau/sync/preview` | `#_xd_hocvien` ← `#_dt_*` |
| Quản lý khóa XD (khóa xăng dầu) | `khoa`, `saveKhoa`, `deleteKhoa`, `mergeKhoa`, `undoMergeKhoa` | [khoa.php](../../admin/sources/xangdau/khoa.php) | `xangdau/khoa/` | `#_xd_khoa_merge` |
| Quản lý CE (hóa đơn hạng xe tải CE) | `ce`, `ceInvoiceSave`, `ceInvoiceUpload`, `ceInvoiceDelete`, `ceInvoiceTemplate` | [ce.php](../../admin/sources/xangdau/ce.php) | `xangdau/ce/` | `#_xd_ce_hoadon`, `#_xd_ce_hocvien` |
| Lọc thanh toán (lọc, kiểm tra & duyệt thanh toán) | `loc`, `locKiemTra`, `locDuyet`, `locDaThanhToan`, `locBulkAction`, `xemGiaoVien`, `kiemTraGiaoVien`, `kiemTraTatCaGiaoVien`, `huyKiemTraGiaoVien`, `huyKiemTraTatCaGiaoVien`, `duyetGiaoVien`, `duyetTatCaGiaoVien`, `huyDuyetGiaoVien`, `huyDuyetGiaoVienChon`, `dotMoGiaoVien` | [loc.php](../../admin/sources/xangdau/loc.php), [algorithm.php](../../admin/sources/xangdau/algorithm.php) | `xangdau/loc/` (`items`, `items_kiem_tra`, `items_duyet`, `items_dathanhtoan`, `detail`) | `#_xd_hocvien`, `#_xd_hoadon`, `#_xd_bangke`, `#_xd_dot_mo` |
| Xuất file (bảng kê & tổng hợp) | `xuatBangKe*`, `xuatTatCaBangKe`, `xuatTongHop*`, `xuatDaKiemTraGiaoVien` | [export_excel.php](../../admin/sources/xangdau/export_excel.php), [export_list.php](../../admin/sources/xangdau/export_list.php), [export_quyettoan.php](../../admin/sources/xangdau/export_quyettoan.php), [export_tonghop.php](../../admin/sources/xangdau/export_tonghop.php), [so_thanh_chu.php](../../admin/sources/xangdau/so_thanh_chu.php) (số tiền bằng chữ) | – | `#_xd_bangke` |
| Lịch sử import | `importTemplate`, `importHistory`, `importErrors`, `importUndo` | [import_kit.php](../../admin/sources/xangdau/import_kit.php) | [import/history_tpl.php](../../admin/templates/import/history_tpl.php) | các bảng import-kit |

Helper đọc Excel:
- [excel_open.php](../../admin/sources/xangdau/excel_open.php)
- [excel_convert.php](../../admin/sources/xangdau/excel_convert.php): chuyển đổi `.xlsb`/`.xls`.
- [excel_stream.php](../../admin/sources/xangdau/excel_stream.php)
- [excel_cell.php](../../admin/sources/xangdau/excel_cell.php)

Quy trình: cấu hình → hóa đơn + học viên → lọc thanh toán → kế toán kiểm tra ("Kiểm tra") → quản lý duyệt ("Duyệt") → xuất bảng kê ("Bảng kê"). Xem USER_GUIDE.md §6.

---

## 6. Các module import / export (Excel & Word)

| com | Mục đích | Act | File | Bảng |
|---|---|---|---|---|
| `import` | Import Excel vào các type tra cứu của `product` (`gplx`, `gxn`, `qr`, `cabin`, bảng lương `nhan-vien`) cùng upload ảnh hàng loạt | `man`, `uploadExcel`, `uploadImages`, `saveImages`, `editImages`, `deleteImages` | [import.php](../../admin/sources/import.php), [admin/templates/import/man/](../../admin/templates/import/man/) | `#_excel`, `#_product`, `#_dt_giaovien`, `#_nhanvien_luong` |
| `export` | Xuất danh sách sản phẩm ra Excel | `man`, `exportExcel` | [export.php](../../admin/sources/export.php) | `#_product`, `#_product_list`, `#_product_cat` |
| `excel`, `excelAll` | Xuất một đơn hàng / tất cả đơn hàng ra Excel (module đơn hàng bị tắt) | – | [excel.php](../../admin/sources/excel.php), [excelAll.php](../../admin/sources/excelAll.php) | `#_order`, `#_order_detail`, `#_status`, `#_setting` |
| `word`, `wordAll` | Xuất đơn hàng ra Word (module đơn hàng bị tắt) | – | [word.php](../../admin/sources/word.php), [wordAll.php](../../admin/sources/wordAll.php) | như trên |

- **Import bảng lương** (`com=import&type=nhan-vien`):
  - Tự chọn worksheet phù hợp.
  - Ghi một dòng cho mỗi cặp (`cccd`, `thang`) vào `#_nhanvien_luong`, cập nhật dòng nếu đã tồn tại.
  - Cho phép dòng không có CCCD; các dòng đó dùng trường tham chiếu `ma_tra_cuu`.
  - Xem [payroll-employee-import-v2](../../openspec/changes/payroll-employee-import-v2/) và [migration_payroll_employee.sql](../../migration_payroll_employee.sql).
- **Import kit dùng chung** cho `daotao`/`xangdau`, có xem trước, CSV lỗi, lịch sử và hoàn tác:
  - code: [libraries/import_kit.php](../../libraries/import_kit.php);
  - tài nguyên: [import-kit.js](../../admin/assets/js/import-kit.js), [import-kit.css](../../admin/assets/css/import-kit.css), [daotao-import.js](../../admin/assets/js/daotao-import.js);
  - banner kết quả: [admin/templates/layout/import_result.php](../../admin/templates/layout/import_result.php).
- **Các bản xuất riêng của từng mục** được liệt kê ở §4–§5 (các act `export*`, `xuat*`). Giấy HTKH và "Mẫu 3" của kỳ thi dùng template Word như [mau03_hinh.docx](../../admin/templates/daotao/kythi/mau03_hinh.docx).

---

## 7. Endpoint AJAX của admin (`admin/ajax/`)

| File | Mục đích (suy từ tên và cách dùng) |
|---|---|
| [ajax_login.php](../../admin/ajax/ajax_login.php) | Gửi form đăng nhập |
| [ajax_category.php](../../admin/ajax/ajax_category.php) | Nạp các select danh mục phụ thuộc |
| [ajax_config.php](../../admin/ajax/ajax_config.php) | Bootstrap dùng chung cho AJAX admin |
| [ajax_copy.php](../../admin/ajax/ajax_copy.php) | Sao chép một bản ghi |
| [ajax_filer.php](../../admin/ajax/ajax_filer.php) | Thao tác gallery jQuery.filer |
| [ajax_place.php](../../admin/ajax/ajax_place.php) | Select tỉnh/quận/phường |
| [ajax_slug.php](../../admin/ajax/ajax_slug.php) | Kiểm tra slug trùng |
| [ajax_status.php](../../admin/ajax/ajax_status.php) | Bật/tắt cờ trạng thái (vd. `hienthi`) |
| [ajax_stt.php](../../admin/ajax/ajax_stt.php) | Cập nhật thứ tự sắp xếp |
| [ajax_upload.php](../../admin/ajax/ajax_upload.php) | Upload ảnh |

Tham số request cụ thể không được ghi ở đây; xem trong các file.

---

## 8. Các trang frontend công khai

- **Router**: [libraries/router.php](../../libraries/router.php) (AltoRouter). Các route chung là `''`, `index.php`, `sitemap.xml`, `[a:com]`, `[a:com]/[a:lang]/`, `[a:com]/[a:action]` (tài khoản), cùng các route thumbnail và watermark.
- **Khung trang**: [templates/index.php](../../templates/index.php); các phần layout nằm trong [templates/layout/](../../templates/layout/).

| Slug | Source | Template | Mục đích | Dữ liệu / endpoint |
|---|---|---|---|---|
| `/` (index) | [index.php](../../sources/index.php) | [index/index_tpl.php](../../templates/index/index_tpl.php) | Trang chủ | news, photo, static |
| `/gioi-thieu` | [static.php](../../sources/static.php) | [static/static_tpl.php](../../templates/static/static_tpl.php) | Trang giới thiệu | `#_static` |
| `/tin-tuc`, `/dao-tao`, `/chieu-sinh-dao-tao`, `/tai-lieu`, `/chinh-sach` | [news.php](../../sources/news.php) | [news/](../../templates/news/) | Danh sách và chi tiết tin | `#_news*` |
| `/lien-he` | [contact.php](../../sources/contact.php) | [contact/contact_tpl.php](../../templates/contact/contact_tpl.php) | Form liên hệ | `#_contact` |
| `/tim-kiem` | [search.php](../../sources/search.php) | – | Tìm kiếm | – |
| `/tra-cuu-thong-tin` | [tracuu.php](../../sources/tracuu.php) | [tracuu/tracuu_tpl.php](../../templates/tracuu/tracuu_tpl.php) | Tra cứu bằng lái/kỳ sát hạch theo CCCD | [ajax/tracuu.php](../../ajax/tracuu.php) → `#_product`, `#_kysathach` |
| `/tra-cuu-qr-thanh-toan` | [tracuu.php](../../sources/tracuu.php) | [tracuu/qr_tpl.php](../../templates/tracuu/qr_tpl.php) | Tra cứu QR thanh toán | [ajax/qr_image.php](../../ajax/qr_image.php) |
| `/tra-cuu-nhan-vien` | [tracuu.php](../../sources/tracuu.php) | [tracuu/nhanvien_tpl.php](../../templates/tracuu/nhanvien_tpl.php) | Tra cứu nhân viên / phiếu lương | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) (action `lookup`, `update_reference`) → `#_product` (`nhan-vien`), `#_nhanvien_luong` |
| `/dang-ky-hoc-cabin` | [dangky_cabin.php](../../sources/dangky_cabin.php) | [cabin/cabin_tpl.php](../../templates/cabin/cabin_tpl.php) | Học viên đặt ca cabin | [ajax/cabin_dangky.php](../../ajax/cabin_dangky.php) (action `lookup`, `register`, `cancel`) → `#_cabin_khoahoc`, `#_cabin_dangky` |
| `/tra-cuu-xang-dau` | [tracuu_xangdau.php](../../sources/tracuu_xangdau.php) | [xangdau/tracuu_tpl.php](../../templates/xangdau/tracuu_tpl.php) | Giáo viên tra cứu thanh toán xăng dầu | [ajax/tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) → `#_xd_hoadon`, `#_xd_hocvien` |
| `/tra-cuu-qua-trinh-hoc` | [tracuu_daotao.php](../../sources/tracuu_daotao.php) | [daotao/tracuu_tpl.php](../../templates/daotao/tracuu_tpl.php) | Học viên tra cứu tiến độ đào tạo | [ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php) → `#_dt_hocvien`, `#_dt_khoa` |
| `/ly-thuyet-online` | [lythuyet_online.php](../../sources/lythuyet_online.php) | [daotao/lythuyet_online_tpl.php](../../templates/daotao/lythuyet_online_tpl.php) | Trang link học lý thuyết online | `#_dt_setting` (giả định; chưa xác định) |
| `/cong-giao-vien` | [cong_giaovien.php](../../sources/cong_giaovien.php) | [daotao/giaovien_tpl.php](../../templates/daotao/giaovien_tpl.php), [giaovien_lichon_tpl.php](../../templates/daotao/giaovien_lichon_tpl.php) | Cổng giáo viên | Xem bên dưới |
| `/ngon-ngu/...` | – | – | Chuyển ngôn ngữ (site bị ép dùng `vi`) | – |
| `/sitemap.xml` | – | – | Sitemap | – |

**Cổng giáo viên** (`/cong-giao-vien`)
- Các giá trị của trường POST `dt_act`: `login`, `resetpass` (kiểm tra ngày sinh và số điện thoại), `logout`, `changepass`, `savehinh`, `addXeSuachua`, `updateXeSuachuaStatus`, `deleteXeSuachua`, đăng ký lịch ôn và `loHuy` (hủy).
- Các tab và nhãn trong template: "Đào tạo", "Kết quả sát hạch", "Thanh toán XD" (thanh toán xăng dầu), "Lương", "Xe phụ trách", cùng phần đăng ký lịch ôn.
- Bảng: `#_dt_giaovien`, `#_dt_hocvien`, `#_dt_khoa`, `#_dt_thuchanh_hinh`, `#_dt_xe`, `#_dt_xe_suachua`, `#_dt_lo_*`, `#_product`.

**Source kế thừa** từ CMS gốc vẫn còn: [product.php](../../sources/product.php), [order.php](../../sources/order.php), [user.php](../../sources/user.php) (trang tài khoản trong [templates/account/](../../templates/account/)), [tags.php](../../sources/tags.php), [thuvien.php](../../sources/thuvien.php), [video.php](../../sources/video.php), [allpage.php](../../sources/allpage.php) (dữ liệu chung được nạp ở mọi trang). Chưa xác định từng file có truy cập được qua slug hiện tại hay không.

---

## 9. Endpoint AJAX công khai (`ajax/`) và phân trang

| File | Mục đích |
|---|---|
| [tracuu.php](../../ajax/tracuu.php) | Tra cứu CCCD cho `gplx`/`gxn`/kỳ sát hạch |
| [qr_image.php](../../ajax/qr_image.php) | Trả ảnh QR thanh toán của một bản ghi product |
| [tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | Tra cứu nhân viên / bảng lương và cập nhật tham chiếu |
| [tracuu_daotao.php](../../ajax/tracuu_daotao.php) | Tra cứu tiến độ đào tạo |
| [tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) | Tra cứu thanh toán xăng dầu và tải Excel tương ứng |
| [cabin_dangky.php](../../ajax/cabin_dangky.php) | Tra cứu, đăng ký và hủy ca cabin |
| [ajax_cart.php](../../ajax/ajax_cart.php), [ajax_xemnhanh.php](../../ajax/ajax_xemnhanh.php), [ajax_yeuthich.php](../../ajax/ajax_yeuthich.php), [ajax_color.php](../../ajax/ajax_color.php) | Tính năng shop kế thừa (giỏ hàng, xem nhanh, yêu thích, màu) |
| [ajax_district.php](../../ajax/ajax_district.php), [ajax_wards.php](../../ajax/ajax_wards.php), [ajax_street.php](../../ajax/ajax_street.php) | Select địa chỉ |
| [ajax_addons.php](../../ajax/ajax_addons.php), [ajax_video.php](../../ajax/ajax_video.php), [ajax_config.php](../../ajax/ajax_config.php) | Khối trang tải trễ, video, và bootstrap dùng chung |
| [paging_ajax/ajax_paging.php](../../paging_ajax/ajax_paging.php), [class_paging_ajax.php](../../paging_ajax/class_paging_ajax.php) | Helper phân trang AJAX |

README-FRONTEND.md có nhắc tới `ajax_product.php`, `ajax_phantrang.php` và `ajax_run_slick*.php`. **Các file này không tồn tại** trong `ajax/`.

---

## 10. Các tệp ở thư mục gốc liên quan tới module

- **Migration**: `migration_cabin.sql`, `migration_daotao.sql`, `migration_hoadon.sql`, `migration_kysathach.sql`, `migration_payroll_employee.sql`, `migration_xangdau.sql`.
- **Thư mục dữ liệu**:
  - [mau_import_daotao/](../../mau_import_daotao/): các workbook import mẫu `00_khoa` … `06_dat` và `HUONG_DAN.txt`.
  - `private_upload/`: file upload riêng tư.
  - `backups/`: bản sao lưu đào tạo.
- **Script lạc chỗ**: các file `test_xd_*.php` và `xd_*.php` ở thư mục gốc trông như script test hoặc debug của lập trình viên. Chúng không nên truy cập được qua web trên production; xem SECURITY.md.
