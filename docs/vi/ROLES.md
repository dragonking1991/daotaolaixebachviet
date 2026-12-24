<!-- AI-NOTE: Bản dịch tiếng Việt dành cho người đọc. AI agent: KHÔNG đọc file này — dùng ../en/ROLES.md (nguồn chuẩn, cùng nội dung, ít token hơn). Không cần đồng bộ thủ công khi sửa code; cập nhật bản en trước. -->

# Vai trò và kiểm soát truy cập

Trang này liệt kê mọi loại người dùng của hệ thống và cách code quyết định mỗi loại được làm gì. Mỗi nhận định đều được đối chiếu với code được dẫn link bên cạnh.

Tài liệu liên quan: DATABASE.md (bảng), SECURITY.md (mối đe doạ và gia cố bảo mật), USER_GUIDE.md.

---

## 1. Tổng quan các tác nhân

| Tác nhân | Điểm truy cập | Nơi lưu danh tính | Xác thực | Phân quyền |
|---|---|---|---|---|
| **Super admin** (username `admin`) | `/admin/` | `table_user` | Username + mật khẩu ([ajax_login.php](../../admin/ajax/ajax_login.php)) | Bỏ qua mọi kiểm tra quyền (`check_permission()` trả về `false`) |
| **Nhân viên admin** (các dòng `table_user` khác) | `/admin/` | `table_user` + `table_permission_group` + `table_permission` | Cùng cơ chế đăng nhập | Chuỗi quyền trong `$_SESSION['list_quyen']` |
| **Chế độ developer** | `/admin/` | — | — | `$config['website']['debug-developer'] = true` tắt mọi kiểm tra quyền. Giá trị là `false` trong [config.php](../../libraries/config.php) |
| **Giáo viên** (teacher) | `/cong-giao-vien` | `table_dt_giaovien` | CCCD + mật khẩu ([daotao_gv_auth.php](../../libraries/daotao_gv_auth.php)) | Chỉ xem được dữ liệu của chính mình; các mục hiển thị lấy từ key `cong_gv` của `dt_setting` |
| **Thành viên** (member) | `/account/dang-nhap` … | `table_member` | Username + mật khẩu md5 ([sources/user.php](../../sources/user.php)) | Chỉ xem và sửa được hồ sơ của chính mình |
| **Khách vãng lai** | Trang công khai và trang tra cứu | — | Không có. Một số tra cứu yêu cầu biết CCCD hoặc mã tra cứu | Tra cứu công khai chỉ đọc, một số có giới hạn tần suất |

```mermaid
flowchart LR
    V[Anonymous visitor] -->|CCCD / code| L[Public lookups<br/>tra-cuu-*]
    V -->|register / login| M[Member area<br/>account/*]
    T[Teacher] -->|CCCD + password| P[Teacher portal<br/>cong-giao-vien]
    S[Admin staff] -->|login| A[Admin panel]
    SA[Super admin 'admin'] -->|login, bypass| A
    A --> DT[daotao]
    A --> XD[xangdau]
    A --> CMS[CMS modules]
```

---

## 2. Xác thực admin

- **Đăng nhập** ([admin/ajax/ajax_login.php](../../admin/ajax/ajax_login.php)):
  - Tìm trong `table_user` với `username = ?` và `hienthi > 0`, rồi kiểm tra mật khẩu.
  - Khi thành công, lưu `active`, `username`, `id`, `quyen`, `token`, `login_session` và `login_token` vào `$_SESSION[$login_admin]`. Ghi hash phiên vào `table_user.quyen` và thêm một dòng vào `table_user_log`.
  - Key session là `'LoginAdmin'.NN_MSHD` ([config.php](../../libraries/config.php), `login.admin`).
- **Giới hạn brute-force**:
  - `table_user_limit` đếm số lần đăng nhập thất bại theo IP.
  - Sau `$config['login']['attempt']` = **5** lần thất bại, IP bị khoá trong `$config['login']['delay']` = **15 phút** ([config.php](../../libraries/config.php)).
- **Mật khẩu**: `password_hash`. Hash md5 cũ vẫn dùng được và được hash lại sau khi đăng nhập thành công (`verify_admin_password` trong [class.Functions.php](../../libraries/class/class.Functions.php)).
- **Kiểm tra phiên**:
  - `check_login()` trong [class.Functions.php](../../libraries/class/class.Functions.php) yêu cầu token phiên khớp với `table_user.quyen` và `hienthi > 0`.
  - [requick.php](../../libraries/requick.php) huỷ phiên sau 86.400 s không hoạt động hoặc khi hash phiên không còn khớp.
  - `user_token` không khớp chỉ hiển thị cảnh báo "có người khác đang đăng nhập".
- **Đăng xuất** (`com=user&act=logout`) xoá `table_user.quyen` và `$_SESSION['list_quyen']` ([admin/sources/user.php](../../admin/sources/user.php)).
- **Khoá tài khoản**: đặt `hienthi = 0` cho user. Nhóm quyền có `hienthi = 0` khiến thành viên của nhóm **không** có quyền nào.

---

## 3. Mô hình phân quyền

Phân quyền được bật bởi `$config['permission'] = true` trong [config-type.php](../../libraries/config-type.php).

```mermaid
erDiagram
    USER }o--o| PERMISSION_GROUP : "id_nhomquyen"
    PERMISSION_GROUP ||--o{ PERMISSION : "ma_nhom_quyen"
    USER {
        int id PK
        varchar username
        int id_nhomquyen
        tinyint hienthi
    }
    PERMISSION_GROUP {
        int id PK
        varchar ten
        tinyint hienthi
    }
    PERMISSION {
        int id PK
        int ma_nhom_quyen
        varchar quyen
    }
```

Mỗi user thuộc tối đa **một** nhóm. Một quyền là một chuỗi đơn giản như `news_man_tin-tuc` hoặc `daotao_hocvien_import`.

### 3.1 Cổng kiểm tra request ([libraries/requick.php](../../libraries/requick.php))

```mermaid
flowchart TD
    R[admin/index.php?com&act&type] --> Q[Load list_quyen from the user's group<br/>if user.hienthi>0 and group.hienthi>0]
    Q --> C{check_permission?<br/>username=='admin' or debug-developer}
    C -- bypass --> OK[Run module]
    C -- enforce --> S{act is saveImages / uploadExcel<br/>or com is user / index / empty?}
    S -- yes --> OK
    S -- no --> N[Required = com_act_type, or com_act if no type<br/>+ aliases for save, cabin, hoadon, xangdau, daotao]
    N --> H{any required permission in list_quyen?}
    H -- no --> D["Bạn không có quyền vào khu vực này"]
    H -- yes --> CSRF[admin_csrf_guard] --> OK
```

**Alias** trong [requick.php](../../libraries/requick.php) cho phép một quyền được cấp bao phủ các action liên quan:

| Request | Quyền được chấp nhận |
|---|---|
| `act=save` / `save_xxx` | `com_add[_xxx][_type]` **hoặc** `com_edit[_xxx][_type]`. `save` đơn thuần cũng chấp nhận `com_capnhat_type`; `save_static` cũng chấp nhận `com_photo_static_type`; `save_copy` được xử lý như `save` |
| `com=cabin` | `cabin_man`, `product_man_cabin`; upload: `cabin_upload`, `import_man_cabin` |
| `com=hoadon` | `hoadon_man`, `hoadon_delete`, `hoadon_view`, `xangdau_ketoan_check`, `cabin_man`, `product_man_cabin`, `order_man`; upload: `hoadon_upload`, `cabin_upload`, `import_man_cabin` |
| `com=xangdau` | Bất kỳ quyền nào trong `xangdau_man`, `hoadon_man`, `order_man`, `product_man_cabin`, `xangdau_ketoan_check`, `xangdau_view`, `xangdau_import`, `xangdau_duyet`, `xangdau_xoa`, `xangdau_config` |
| `com=daotao` | `daotao_man`, `daotao_upload`, `daotao_import`, `daotao_tracuu`, `product_man_cabin`, hoặc bất kỳ quyền `daotao_*` nào |

Cổng này chỉ là lớp kiểm tra đầu tiên. Sau đó các module kiểm tra quyền theo từng action: `user_permission_denied` ([admin/sources/user.php](../../admin/sources/user.php)), `cabin_permission_denied` ([cabin.php](../../admin/sources/cabin.php)), `hoadon_permission_denied` ([hoadon.php](../../admin/sources/hoadon.php)), `kysathach_permission_denied` ([kysathach.php](../../admin/sources/kysathach.php)), `dt_permission_denied` ([daotao/helpers.php](../../admin/sources/daotao/helpers.php)) và `xd_permission_denied` ([xangdau/permissions.php](../../admin/sources/xangdau/permissions.php)). Tất cả các hàm này trả về "được phép" khi `check_permission()` là `false`, tức là super admin hoặc chế độ developer.

> **Nhận xét.** Cổng bỏ qua `act=uploadExcel` và `act=saveImages`. [admin/sources/import.php](../../admin/sources/import.php), nơi xử lý import Excel bảng lương nhân viên, không có kiểm tra quyền tường minh nào của riêng nó; chỉ kiểm tra `type` có `import => true`. Do đó một admin đã đăng nhập nhưng không có quyền tương ứng có thể gọi được `com=import&act=uploadExcel`. Guard CSRF vẫn được áp dụng. Điểm này nên được xem xét lại; xem SECURITY.md.

### 3.2 Hiển thị menu

`check_access()` trong [class.Functions.php](../../libraries/class/class.Functions.php) được gọi từ [admin/templates/layout/menu.php](../../admin/templates/layout/menu.php) để ẩn các mục menu mà user không dùng được. Ẩn mục menu không phải là biện pháp bảo mật; cổng kiểm tra request mới là biện pháp bảo mật.

---

## 4. Ma trận quyền — admin lõi

| Khu vực | `com` | Chuỗi quyền điển hình |
|---|---|---|
| Tài khoản admin | `user` | `user_man_admin`, `user_add_admin`, `user_edit_admin`, `user_delete_admin` |
| Thành viên | `user` | `user_man`, `user_add`, `user_edit`, `user_delete` |
| Nhóm quyền | `user` | `user_permission_group`, `user_add_permission_group`, `user_edit_permission_group`, `user_delete_permission_group` |
| Tin tức / trang / hình ảnh / sản phẩm | `news`, `static`, `photo`, `product` … | `<com>_<act>_<type>`, ví dụ `news_man_tin-tuc`, `static_capnhat_gioi-thieu` |
| Kỳ sát hạch | `kysathach` | `kysathach_man`, `kysathach_upload` |
| Lịch cabin | `cabin` | `cabin_man` / `product_man_cabin`, upload `cabin_upload` / `import_man_cabin` |
| Hoá đơn chung | `hoadon` | `hoadon_man`, `hoadon_view`, `hoadon_delete`, `hoadon_upload` (cùng các alias ở trên) |
| Đào tạo | `daotao` | Xem §5 |
| Chi phí xăng dầu | `xangdau` | Xem §6 |

---

## 5. Quyền đào tạo (`daotao`)

`dt_p($section, $action)` trong [admin/sources/daotao.php](../../admin/sources/daotao.php) trả về danh sách chuỗi quyền cho phép một action. Chỉ cần có một trong số đó.

| Quyền | Tác dụng |
|---|---|
| `daotao_man` | Toàn quyền đào tạo. **Chỉ** quyền này mở được Dashboard, Nhật ký audit, Sao lưu / khôi phục, Cấu hình cổng giáo viên và `taichinh approve` (guard `$DT_MAN`) |
| `daotao_<sec>_<action>` | Một action trong một mục |
| `daotao_<sec>` (cũ) | Mọi action trong mục trừ `import` |
| `daotao_tracuu` | `view` + `export` ở mọi mục |
| `daotao_import` / `daotao_upload` | `view` + `import` ở mọi mục |
| `product_man_cabin` | Chỉ mở mục `cabinkq` |

Các mục và action của chúng, theo định nghĩa trong [permission_cards_partial.php](../../admin/templates/user/admin/permission_cards_partial.php):

| Mục | Nhãn (VI) | view | edit | delete | import | export | khác |
|---|---|:-:|:-:|:-:|:-:|:-:|---|
| `khoa` | Khóa đào tạo | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `hocvien` | Học viên | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `xe` | Xe tập lái | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `giaovien` | Giáo viên | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `lythuyet` | Lý thuyết & Mô phỏng | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `cabinkq` | Cabin (kết quả) | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `hinh` | Thực hành hình | ✓ | ✓ | ✓ | | ✓ | |
| `dat` | DAT (trên đường) | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `tonghop` | Tổng hợp | ✓ | | | | ✓ | |
| `kythi` | Ngày kiểm tra | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `lichon` | Lịch ôn sát hạch | ✓ | ✓ | ✓ | | ✓ | |
| `ketqua` | Kết quả đào tạo | ✓ | | | ✓ | ✓ | |
| `htkh` | Số giấy HTKH | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `sathach` | Kết quả sát hạch | ✓ | ✓ | ✓ | ✓ | ✓ | |
| `thongke` | Thống kê hồ sơ | ✓ | | | | ✓ | |
| `luutru` | Lưu trữ giáo vụ | ✓ | | ✓ | ✓ | | |
| `taichinh` | Học phí, tạm ứng, thanh toán | ✓ | | | | ✓ | `tamung`, `thanhtoan`, `change`, `cauhinh`; `approve` = chỉ `daotao_man` |

Các guard bổ sung chỉ dành cho admin:
- `dt_admin_guard()` → `dt_is_admin()` (super admin hoặc developer). Guard này bảo vệ `importUndo` và `crudDeleteAll` (xoá hàng loạt toàn bộ).

---

## 6. Quyền xăng dầu (`xangdau`)

Được định nghĩa trong [admin/sources/xangdau/permissions.php](../../admin/sources/xangdau/permissions.php).

| Khả năng | Được cấp bởi |
|---|---|
| Vào module | Bất kỳ một trong 10 quyền `xangdau` ở §3.1 |
| **Quản lý toàn bộ** | `xangdau_man`, `hoadon_man`, `order_man` hoặc `product_man_cabin` |
| Xem các trang | Bất kỳ quyền nào của module |
| Import hoá đơn / học viên | Quản lý toàn bộ, `xangdau_ketoan_check` (kế toán) hoặc `xangdau_import` |
| Kế toán kiểm tra ("Kiểm tra") | `xangdau_ketoan_check` hoặc `xangdau_duyet` |
| Duyệt / thanh toán ("Duyệt") | Quản lý toàn bộ hoặc `xangdau_duyet` |
| Xoá | Quản lý toàn bộ hoặc `xangdau_xoa` |
| Cấu hình (định mức, hạn mức) | Quản lý toàn bộ, `xangdau_ketoan_check` hoặc `xangdau_config` |
| Xuất quyết toán theo giáo viên | Cần quyền duyệt hoặc kiểm tra |

`xd_is_ketoan_only()` nhận diện tài khoản chỉ có vai trò kế toán để giao diện hiển thị bước kiểm tra mà không có nút duyệt hay xoá. Điều này khớp với mô tả vai trò trong [README-DAOTAO-XANGDAU.md](../../README-DAOTAO-XANGDAU.md) §2: kế toán có thể import, xem, kiểm tra và xuất, nhưng không thể duyệt, xoá hay cấu hình.

---

## 7. Cổng giáo viên (`/cong-giao-vien`)

Trang là [sources/cong_giaovien.php](../../sources/cong_giaovien.php); phần xác thực nằm trong [libraries/daotao_gv_auth.php](../../libraries/daotao_gv_auth.php).

- **Đăng nhập**: CCCD + mật khẩu được kiểm tra với `table_dt_giaovien.matkhau` (bcrypt). Hash md5 cũ được hash lại khi đăng nhập.
- **Giới hạn tần suất**: `table_dt_gv_attempt` cho phép tối đa 5 lần thất bại mỗi CCCD hoặc 20 lần mỗi IP trong 900 s, sau đó khoá.
- **Phiên**: `$_SESSION['dt_gv']` chứa `id`, `cccd`, `hoten`, `gv_key` và `must_change`.
  - `must_change` được đặt khi mật khẩu vẫn bằng CCCD.
  - Khi đó giáo viên phải đổi mật khẩu trước khi lưu giờ sân, ghi nhận sửa chữa hoặc đăng ký lịch ôn.
- **Tự đặt lại mật khẩu**: yêu cầu ngày sinh và số điện thoại khớp. Mật khẩu mới cần ít nhất 8 ký tự và không được trùng CCCD.
- **Action**: login, resetpass, logout, changepass, savehinh, addXeSuachua, updateXeSuachuaStatus, deleteXeSuachua, loDangky, loHuy.
  - Mọi action trừ login và resetpass đều yêu cầu token `dt_csrf`.
- **Phạm vi dữ liệu**: học viên của chính giáo viên (theo `gv_key`), xe, nhật ký sửa chữa, phiếu lương và các lượt đăng ký lịch ôn. Phiếu lương lấy từ `table_nhanvien_luong`, sheet `GVTH` / `CTV`.
- **Kiểm soát từ admin**: `daotao_man` → Đào tạo → "Cấu hình cổng GV" bật/tắt show_lythuyet, show_cabin, show_hinh, show_dat, show_ketluan, show_sathach, show_detail và allow_hinh_input. Admin có thể đặt lại mật khẩu giáo viên về CCCD (`dt_giaovien_reset_pass` trong [daotao/giaovien.php](../../admin/sources/daotao/giaovien.php)); giáo viên mới cũng bắt đầu với mật khẩu là CCCD, điều này kích hoạt `must_change`.

---

## 8. Thành viên (`table_member`)

Trang là [sources/user.php](../../sources/user.php), truy cập qua route `account/<action>` trong [router.php](../../libraries/router.php).

- Action: `dang-nhap`, `dang-ky`, `quen-mat-khau`, `kich-hoat`, `thong-tin`, `dang-xuat`.
- Mật khẩu được lưu dạng `md5` thuần. Đăng nhập yêu cầu `hienthi > 0`, nên tài khoản phải được kích hoạt bằng mã qua email (`maxacnhan`) hoặc bởi admin.
- `checkLogin()` trong [class.Functions.php](../../libraries/class/class.Functions.php) kiểm tra `login_member_id` và `login_session` từ session hoặc cookie.
- Admin quản lý thành viên qua `com=user&act=man` (`user_man` …).

---

## 9. Tra cứu công khai ẩn danh

| Route | Handler | Đầu vào | Bảo vệ |
|---|---|---|---|
| `tra-cuu-thong-tin`, `tra-cuu-qr-thanh-toan` | [sources/tracuu.php](../../sources/tracuu.php) → [ajax/tracuu.php](../../ajax/tracuu.php) | CCCD | `rate_limit` key `tracuu_cccd`: 30 lần không tìm thấy / 600 s |
| `tra-cuu-nhan-vien` | [ajax/tracuu_nhanvien.php](../../ajax/tracuu_nhanvien.php) | Mã tra cứu `ma_tra_cuu` | `rate_limit` key `tracuu_nhanvien`: 10 / 900 s. Đổi mã cần `lookup_token` trong session |
| `tra-cuu-qua-trinh-hoc` | [ajax/tracuu_daotao.php](../../ajax/tracuu_daotao.php) | CCCD (ít nhất 9 chữ số) | Không thấy giới hạn tần suất |
| `tra-cuu-xang-dau` | [ajax/tracuu_xangdau.php](../../ajax/tracuu_xangdau.php), [tracuu_xangdau_excel.php](../../ajax/tracuu_xangdau_excel.php) | CCCD giáo viên hoặc `ma_tra_cuu` | Không thấy giới hạn tần suất |
| `dang-ky-hoc-cabin` | [ajax/cabin_dangky.php](../../ajax/cabin_dangky.php) | Khoá cabin + CCCD | Đặt chỗ dùng `SELECT … FOR UPDATE`; không thấy giới hạn tần suất |
| Ảnh QR | [ajax/qr_image.php](../../ajax/qr_image.php) | `id` sản phẩm | Không thấy |

Bộ giới hạn tần suất dựa trên file ([libraries/rate_limit.php](../../libraries/rate_limit.php)). Việc biết CCCD là thông tin xác thực duy nhất cho một số tra cứu; xem SECURITY.md.

---

## 10. Cách cấp quyền trên giao diện

1. Đăng nhập bằng `admin`, hoặc bằng tài khoản có `user_*_permission_group` / `user_edit_admin`.
2. **Cách A — nhóm dùng chung**: mở *Người dùng → Nhóm quyền* (`com=user&act=permission_group`). Thêm hoặc sửa một nhóm, tick các card quyền ([permission_group_tpl.php](../../admin/templates/user/admin/permission_group_tpl.php)) rồi lưu. `save_permission_group` xoá các dòng hiện có của nhóm trong `table_permission` và chèn các giá trị `dataQuyen[]` đã tick.
3. Mở *Tài khoản admin* (`com=user&act=man_admin`), sửa tài khoản và chọn nhóm ở mục **Nhóm quyền**.
4. **Cách B — quyền theo từng tài khoản**: form tài khoản nhúng cùng các card quyền ([man_admin/item_add_tpl.php](../../admin/templates/user/man_admin/item_add_tpl.php)). Lưu chúng cần quyền `user_edit_permission_group`.
   - `user_save_own_permissions()` tạo một nhóm riêng "Quyền - <username>" nếu tài khoản chưa có nhóm hoặc đang dùng chung nhóm với user khác, rồi ghi các quyền đã tick.
5. Quyền mới có hiệu lực từ request tiếp theo của tài khoản, vì `list_quyen` được nạp lại ở mỗi request admin trong [requick.php](../../libraries/requick.php).
6. Xoá một nhóm sẽ đặt `id_nhomquyen = 0` cho các user của nhóm, khiến họ không còn quyền nào.

Các preset tắt trong card: **Quản trị đào tạo** = `daotao_man`; **Tra cứu mọi mục** = `daotao_tracuu`; xangdau "Kế toán" = `xangdau_ketoan_check`.
