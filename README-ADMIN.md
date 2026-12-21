# HƯỚNG DẪN TRANG QUẢN TRỊ (ADMIN)

## Update 8 (24/10/2026)

- **Quản lý khóa XD:** menu Chi phí xăng dầu → Quản lý khóa XD tổng hợp theo giá trị Khóa đang lưu trên học viên XD, có tổng học viên, số đã thanh toán, số có thể sửa/xóa, số giáo viên và tiền đã ghi. Chi tiết có danh sách học viên, nguồn và trạng thái, phân trang 30 dòng. Quyền Import cho đổi tên, quyền Xóa cho xóa các học viên chưa thanh toán của khóa. Hồ sơ đã có tiền/ngày thanh toán, đã duyệt hoặc thuộc bảng kê được giữ nguyên; khóa có lịch sử vẫn còn sau khi xóa phần chưa thanh toán. Không tự gộp vào tên khóa đã tồn tại; không sửa khóa/học viên Đào tạo. Trước khi ghi/xóa tạo bản sao JSON trong thư mục backups. Kiểm thử: `docker compose exec -T web php scripts/regression_xd_courses.php --local-db`.

- **Chi phí xăng dầu (quy tắc cập nhật 28/10/2026):** học viên trong khóa Đào tạo chỉ được thêm vào Học viên XD khi đạt DAT thực tế hoặc được xác nhận DAT thủ công, áp dụng mọi hạng, kể cả CE. Không cần hệ CK/DAT để vào XD. Hồ sơ mới lấy mã khóa đào tạo và giáo viên từ Học viên; B1/B11/C1 thuộc hệ BT vào nhóm XD BT, CE vào nhóm XD DAT. Hồ sơ mới luôn chưa thanh toán, số tiền=0 và ngoài bảng kê; đủ DAT không tự tạo giao dịch tài chính. Khi mở danh sách DAT của một khóa với quyền Sửa DAT, hệ thống tự đồng bộ học viên đủ DAT sang XD, không cần bấm nút đồng bộ riêng. Khi CCCD đã tồn tại trong XD, đồng bộ chỉ cập nhật trường `khoa` sang mã khóa Đào tạo thực tế; không sửa nhóm, giáo viên, tiền, ngày thanh toán, bảng kê, trạng thái duyệt hay nguồn hồ sơ. Học viên đã thanh toán vẫn giữ nguyên lịch sử tiền. Chỉ thêm CCCD chưa có; không nhân đôi hoặc đưa CE mới vào danh sách CE riêng.
- **Học phí, tạm ứng, thanh toán GV (cập nhật 01/12/2026):** nhóm tài chính tính theo học viên: B số sàn/B tự động/C1 thuộc hệ BT → **BT**, hệ CK/Chính khóa → **CK**, còn lại (kể cả B lên C, CE) → **DAT**. Chọn khóa → tick nhiều học viên → nhập ở cột **Tạm ứng** hoặc **Thanh toán** của bảng (mỗi dòng một ô, sửa tay được; ô không sửa thì máy chủ tự tính lại khi lưu). Học viên lấy từ dữ liệu Đào tạo theo khóa; học phí tạm ẩn (phần Tiền nguồn Excel thu gọn). (1) **Tạm ứng** được ghi trước khi đạt DAT: nhập ngày, giá xăng X1, dầu D1; cột Tạm ứng tự điền theo công thức = tiền nhiên liệu định mức km (+ học hình nếu CK) × giá X1/D1, ví dụ C1 = D1×795×14% + X1×30×11%; nhóm BT lấy mức cấu hình thuê xe + nhiên liệu theo hạng. Trang hiện cảnh báo các khóa tới hạn/quá hạn tạm ứng (B, C1: 30 ngày; B lên C, CE: 5 ngày sau khai giảng; chỉ xét khóa khai giảng trong 180 ngày gần nhất, đều chỉnh được). (2) **Thanh toán tốt nghiệp** chỉ mở cho học viên đã đạt DAT thực tế/thủ công (chưa đạt hiện “Chờ đạt DAT”); cột Thanh toán tự điền thực chi, sửa tay thì lưu đúng số đã sửa: nhập giá X2/D2 lúc thanh toán, giá bình quân X=(X1+X2)/2, D=(D1+D2)/2 (thiếu giá tạm ứng thì dùng giá thanh toán). Lương = đơn giá/giờ × giờ DAT thực tế (B số sàn: A × giờ số sàn + B × giờ tự động; B tự động: B × tổng giờ; C1: C1 × giờ số sàn + B × giờ tự động; B lên C/CE: E × tổng giờ) + lương học hình, khấu hao xe, sân thô, chi phí khác, chiêu sinh (nhập tay). Nhiên liệu theo km cố định: B số sàn X×770×11% + X×40×11%; B tự động X×710×11%; C1 D×795×14% + X×30×11%; B lên C/CE D×210×14%; học hình X×2×10 (C1 dùng D) chỉ nhóm CK. Thực chi = Tổng lương + (Tổng nhiên liệu − Đã tạm ứng). Nhóm BT: lương cố định theo hạng (sửa tay được), nhiên liệu thanh toán qua HĐ XD nên tạm ứng BT chỉ theo dõi, không trừ. Bấm **Xem trước phiếu** để xem bảng chi tiết trước khi lưu; phiếu lưu kèm chi tiết công thức và giá. **Xuất phiếu thanh toán GV** xuất Excel các học viên đã thanh toán trong khóa theo giáo viên. Cấu hình đơn giá A/B/C1/E, km, tiêu hao, học hình, ngày nhắc và mức BT nằm ở mục *Cấu hình* trên trang. **Phân quyền** (Quản lý user → Nhóm quyền → Quản lý Đào Tạo → “Học phí, tạm ứng, thanh toán”): *Tra cứu*, *Nhập tạm ứng*, *Nhập thanh toán*, *Cấu hình đơn giá*, *Xuất excel* — nhân viên chỉ cần tick Nhập tạm ứng và/hoặc Nhập thanh toán (tự có quyền xem trang); nhóm cũ có quyền “Sửa” tài chính vẫn được nhập cả hai; cấu hình đơn giá chỉ admin hoặc nhóm có quyền Cấu hình đơn giá. Chặn thanh toán trùng hoặc thêm tạm ứng sau thanh toán; một dòng lỗi hủy cả lượt lưu. Dữ liệu chỉ để theo dõi, không tự chi tiền.
- **Mẫu 03/BV (thực hành Hình) theo kỳ kiểm tra:** trong chi tiết kỳ bấm *Xuất PDF* (quyền Xuất Excel của Kỳ kiểm tra) để tải **một file PDF gộp** in một lần, mỗi học viên đúng 2 trang: trang 1 báo cáo chỉ gồm dòng *Tổng* (tổng thời gian + tổng quãng đường Hình), trang 2 bản cam kết tự điền họ tên, ngày sinh, CCCD, khóa, hạng, ngày theo ngày kiểm tra của kỳ. Chỉ xuất học viên của **khóa khai giảng từ 01/07/2026**, đã có dữ liệu Hình (giờ, km > 0) và đạt DAT. PDF cần LibreOffice Writer trên máy chủ (Dockerfile đã cài); nếu không có, hệ thống tải file .docx gộp (thêm `&fmt=docx` để ép tải .docx). Mẫu gốc: `admin/templates/daotao/kythi/mau03_hinh.docx`.
- **Sửa trình bày Mẫu 03:** số La Mã và số thứ tự bắt đầu lại cho từng học viên; dòng họ tên, ngày sinh/CCCD, khóa/hạng trên trang cam kết được tách gọn, không còn kéo dài các dòng chấm gây xuống dòng.
- **Tài chính – cập nhật 03/12/2026:** danh sách học viên xếp A-Z theo tên; ô *Tìm tổng* theo tên/CCCD/GV trên mọi khóa (bấm kết quả để nhảy tới khóa); lương học đường = đơn giá × km cố định, lương học hình = 10h × đơn giá (cấu hình, sửa tay được); chọn loại xe 7 chỗ (14 L/100km) hay 4 chỗ (11 L) cho từng giáo viên khi thanh toán; tick nhiều dòng lịch sử để xóa tạm ứng/thanh toán (có xác nhận, ghi nhật ký; tạm ứng của học viên đã thanh toán chỉ xóa cùng thanh toán); **Xuất Excel theo mẫu** tạm ứng/thanh toán theo khóa + khoảng ngày, nhóm theo GV, có tổng cộng và chữ ký (đơn vị, công ty, người ký sửa ở *Cấu hình*). Lương nhóm BT lấy từ cấu hình.
- **Duyệt giao dịch tài chính:** admin duyệt từng dòng tạm ứng/thanh toán trong lịch sử, hoặc tick các dòng chờ duyệt → **Duyệt N mục đã chọn** → xác nhận (ô đầu bảng chọn tất cả dòng chưa duyệt). Nút chỉ mở khi có dòng được chọn; nếu có dòng đã duyệt, không còn tồn tại hoặc khác khóa thì hủy cả lượt, không duyệt dòng nào. Giao dịch đã duyệt hiển thị người duyệt/thời điểm và bị khóa, không thể sửa hoặc xóa (kể cả xóa hàng loạt). Nhân viên cần quyền **Sửa tạm ứng / xóa giao dịch** riêng để chỉnh trước khi duyệt; quyền nhập tạm ứng/thanh toán không tự cấp quyền sửa/xóa hay duyệt. Mục menu Quản lý QR thanh toán được ẩn nhưng dữ liệu và chức năng được giữ nguyên.
- **Sau khi duyệt không ai xóa được (giống Xăng dầu):** lệnh tạm ứng/thanh toán đã duyệt không sửa, không xóa được. Học viên hoặc khóa đào tạo có lệnh đã duyệt cũng không xóa được: xóa 1 học viên, xóa học viên đã chọn, xóa toàn bộ học viên, xóa 1 khóa hoặc nhiều khóa đều bị từ chối, kèm tên học viên đang giữ tiền. Mục đích là không làm mất lịch sử chi. Chặn ở `dt_finance_block_delete()` (`admin/sources/daotao/taichinh.php`).
- **Tổng đã duyệt theo khóa → bấm = đã thanh toán:** sau khi duyệt, thông báo có tổng tạm ứng/thanh toán đã duyệt của khóa. Khối **Tổng tiền đã duyệt theo khóa** (đầu trang) và ghi chú **Tổng đã duyệt trong khóa** (trên lịch sử giao dịch) hiện số tiền chờ chi của từng khóa. Chi xong thì bấm vào số tiền → xác nhận để ghi nhận **Đã chi** cho đúng các lệnh đã duyệt đó (cần quyền nhập tạm ứng hoặc thanh toán tương ứng). Nếu tổng vừa thay đổi (có lệnh mới được duyệt hoặc đã được chi) thì hệ thống từ chối, không ghi gì. Lệnh chưa duyệt không bao giờ bị đánh dấu. Lịch sử và tra cứu lệnh có nhãn Đã chi/Chờ chi; tra cứu lọc thêm được theo **Đã duyệt / Chờ duyệt**. Dữ liệu lưu ở cột `chi_luc`, `chi_boi` của `table_dt_taichinh` (tự tạo). Kiểm thử: `docker compose exec -T web php scripts/regression_finance_payment_common.php --local-db`.
- **Chuyển loại giao dịch theo quyền:** tài khoản có quyền **Nhập thanh toán** dùng được form **Thanh toán tốt nghiệp** (giá X2/D2, xem trước phiếu, lưu thanh toán), không cần quyền sửa/xóa hoặc duyệt. Chỉ có quyền thanh toán thì form tự mở ở chế độ này; có cả hai quyền thì chuyển qua lại bằng nút chọn Tạm ứng / Thanh toán tốt nghiệp. Điều kiện đạt DAT và quyền ghi dữ liệu vẫn được kiểm tra như trước.
- **Tra cứu lệnh tài chính:** tại Học phí, tạm ứng, thanh toán, chọn loại **Tạm ứng / Thanh toán / cả hai**, khóa (hoặc tất cả khóa), và khoảng **ngày kế toán tạo lệnh**. Bộ lọc dùng thời điểm tạo trong hệ thống (`ngaytao`, giờ Việt Nam), không dùng ngày giao dịch nhập tay; chọn cùng ngày ở hai ô để tra cứu một ngày. Kết quả có người tạo, thời điểm tạo, ngày giao dịch, học viên/GV, khóa, trạng thái và tổng thực chi của toàn bộ kết quả; phân trang 30 lệnh. Chỉ tra cứu, không thay đổi giao dịch hay cấp thêm quyền sửa/duyệt.
- **Tạm ứng chung cho danh sách đã chọn:** nhập **Mức tạm ứng chung / học viên**, tick nhiều học viên hoặc ô Chọn tất cả, rồi bấm Lưu tạm ứng một lần. Mỗi học viên được chọn nhận đúng mức chung này, ưu tiên hơn ô từng dòng/công thức; không bắt buộc nhập giá xăng/dầu. Ví dụ chọn 32 HV, mức 1.200.000đ/HV → tổng 38.400.000đ, lưu 32 dòng lịch sử trong cùng một lượt; nếu một dòng lỗi thì hủy cả lượt. Để trống mức chung thì giữ cách nhập từng dòng/tự tính cũ. Chỉ áp dụng cho tạm ứng, không thay đổi thanh toán tốt nghiệp.
- **Mức thanh toán chung:** ở chế độ Thanh toán tốt nghiệp, nhập **Mức thanh toán chung / học viên** rồi lưu một lần cho danh sách đã chọn. Số này là thực chi cuối cùng của mỗi học viên, **không trừ tạm ứng**; để trống thì giữ cách tự tính/sửa từng dòng.
- **B lên C, CE khoán cho GV:** học viên hạng B lên C (C) và CE không cần nhập giá xăng X/dầu D. Tạm ứng và thanh toán nhập thẳng số tiền khoán (mức chung hoặc từng dòng); thanh toán không trừ tạm ứng nhưng vẫn phải đạt DAT. Nếu bảng Excel chỉ gồm học viên khoán thì dùng mẫu gọn: tạm ứng chỉ có TT, Họ và tên, Tạm ứng lần đầu, Ký tên, Ghi chú; thanh toán thêm cột Số tiền được nhận; không in ghi chú công thức. Khóa lẫn hạng khác giữ mẫu đầy đủ, dòng khoán ghi chú “Khoán CE” / “Khoán B lên C”.
- **Loại xe khi thanh toán:** chọn 4 chỗ (11 L/100km) hoặc 7 chỗ (14 L/100km) theo từng GV; phiếu lưu đúng loại xe đã chọn kể cả khi tên GV chỉ có trong danh sách XD.
- **Lưu trữ giáo vụ:** tạo tên khóa/hồ sơ, chọn loại (Báo cáo 1 mô tô và ô tô, Thông báo, Phòng đào tạo, Công văn, Hợp đồng thử việc/lao động/thuê xe, Rút học phí, Quyết định), nhập số/ngày văn bản, nội dung, nơi nhận và ghi chú rồi tải một hoặc nhiều bản scan PDF/JPG/PNG/TIFF (tối đa 30 MB/file, 20 file mỗi lần; các file dùng chung thông tin văn bản, TIFF được tải về để mở). Dải **Hồ sơ theo khóa** hiển thị số file từng khóa và lọc nhanh khi bấm. Tìm được theo khóa, số văn bản, nội dung, nơi nhận hoặc tên file; **Mở / in** hiển thị đúng bản scan gốc. File được lưu trong cơ sở dữ liệu, không công khai đường dẫn và được đưa vào sao lưu/khôi phục Đào tạo; quyền Tra cứu / Import / Xóa cấu hình riêng ở Quản lý user.
- **Chưa đạt kiểm tra ≥ 6 tháng:** trang Đào tạo → Kiểm tra & hoàn tất → Tổng hợp có thẻ đếm học viên có ngày mãn khóa cách hôm nay từ 6 tháng trở lên (ngày cuối tháng được tính về cuối tháng đích) và chưa có kết quả Đạt ở bất kỳ kỳ kiểm tra nào (khớp CCCD, kể cả khi thiếu số 0 đầu). Bấm thẻ để xem danh sách xếp theo ngày mãn khóa cũ nhất, kèm số tháng quá hạn; bộ lọc khóa/hạng/GV/CCCD/họ tên vẫn áp dụng và **Xuất Excel** xuất đúng danh sách này. Khóa chưa nhập ngày mãn khóa không được tính. Kiểm thử: `docker compose exec -T web php scripts/regression_tonghop_quahan.php --local-db`.
- **Kết quả sát hạch:** tạo ngày sát hạch bằng cách chọn ngày và ô tô/mô tô, hoặc để importer tổng hợp tự tạo ngày/kỳ từ file. Chỉ còn một luồng import file tổng hợp; các lần thi được chia theo ngày + loại xe. Ngày Excel hoặc dd/mm/yyyy/yyyy-mm-dd được quy đổi về đúng ngày. Import lại cập nhật theo kỳ + CCCD, không nhân đôi hoặc xóa điểm/ghi chú cũ khi file thiếu giá trị. Nếu cùng ngày/loại xe đã có nhiều kỳ, hệ thống dừng để tránh ghép nhầm. Xóa ngày sát hạch sẽ xóa kỳ và kết quả đi kèm sau khi sao lưu. Có thể lọc theo kỳ/ngày/khóa hoặc nhập đúng họ tên đầy đủ (không tìm gần đúng); kết quả xếp A-Z theo tên gọi.
- **Bảng kết quả sát hạch:** cột Giáo viên chỉ lấy từ file kết quả nếu file có cột này; không tra hồ sơ Đào tạo. Ẩn Nội dung SH và Số GPLX. Chọn checkbox từng học viên hoặc Chọn tất cả, nhập một ghi chú và bấm **Lưu ghi chú mục đã chọn**.
- **Kết luận kỳ kiểm tra TTSH:** importer nhận cột `Kết luận CSDT`, gồm cả giá trị công thức đã tính trong Excel. HTKH xét đạt từ `Đạt`/`Đậu` ở kết luận hoặc kết quả tổng, loại `Không đạt`/rớt/vắng. File B/C1 ngày 21/10/2026 được nhập lại sau khi bổ sung alias: 166 kết quả, 134 đạt; CE ngày 13/10 giữ nguyên 35 đạt/39 kết quả.
- **Danh sách cấp giấy HTKH theo kỳ:** sắp xếp theo mã/tên khóa trước, sau đó theo tên gọi học viên A–Z; thứ tự được dùng chung khi tạo danh sách, xuất và in giấy.
- **Thời gian học khóa cũ:** trong HTKH theo kỳ, chọn một **Khóa trong kỳ** để nhập riêng số ngày học, từ ngày và đến ngày rồi bấm **Lưu thời gian học** (quyền Sửa HTKH). Cấu hình lưu theo kỳ + khóa, không tạo/sửa khóa Đào tạo. Giấy của khóa đó ưu tiên thông tin nhập tay; xuất tất cả khóa dùng cấu hình riêng của từng khóa, nếu chưa nhập thì giữ cách lấy ngày từ khóa Đào tạo. Số ngày học được nhập độc lập với khoảng ngày lịch. Cả bản in/PDF, Excel và Word đều dùng thông tin đã lưu, kể cả giấy đã cấp trước đó.
- **Kết quả ngày kiểm tra:** file kết quả nhận Mã HV, Mã khóa học và Khóa hạng; nếu hồ sơ Đào tạo có dữ liệu thì ưu tiên thông tin đó, nếu không thì giữ thông tin từ file trong bảng kết quả, không tạo hồ sơ Đào tạo. Chi tiết kỳ tách Mã HV, Mã khóa và Khóa thành cột riêng, cho lọc theo mã/tên khóa và thống kê số học viên Đạt theo từng cặp.
- **Import kết quả tổng hợp:** tại Kết quả sát hạch, bấm **Import file mẫu**; không cần chọn chế độ hay chọn kỳ. Nhận các cột Họ và tên, Số CCCD/CC, Ngày sinh, Hạng, LT/MP/TH/Đ, Đậu/Rớt, Ngày SH; tự chia theo ngày và loại xe. Đọc XLSX/XLSM theo luồng, không giới hạn tùy ý 20.000 dòng và bỏ qua phần đuôi công thức rỗng; file B/C1 thực tế có 6.114 lượt/32 ngày, file AA có 12.532 lượt hợp lệ/22 ngày. Lỗi từng dòng được giữ nguyên vào **Dòng chờ bổ sung** trong khi các dòng hợp lệ vẫn nhập; lỗi SQL, kỳ mơ hồ hoặc dữ liệu trùng không thể liên kết an toàn sẽ rollback giao dịch.
- **Import kết quả sát hạch độc lập:** file chỉ ghi vào bảng kết quả/kỳ và hàng chờ của mục Kết quả sát hạch; không tạo/cập nhật Học viên, khóa, DAT hay tài chính. Mã khóa có trong file được lưu như nhãn của kết quả; nếu thiếu thì dùng tên file (bỏ phần mở rộng). Giáo viên chỉ được lưu nếu file nguồn có cột tương ứng, không lấy từ hồ sơ Đào tạo. Dòng thiếu hạng `#N/A` nhưng có tên/CCCD hợp lệ vẫn được giữ ở hàng chờ để sửa, không tự tạo hồ sơ học viên hay đoán kết quả. Tài khoản chỉ có quyền Tra cứu được chuyển tới màn tra cứu; danh sách kỳ đầy đủ và hàng chờ Import không hiển thị/không truy cập được nếu thiếu quyền quản lý/Import.
- **Bổ sung dòng sát hạch:** quyền Import có thể mở **Dòng chờ bổ sung** và sửa dữ liệu nguồn; khi hợp lệ, kết quả được ghi trong cùng mục sát hạch. Sửa/import lại không tạo liên kết tới hồ sơ Đào tạo và không tác động tiến độ, DAT, giáo viên, học phí hoặc giao dịch tiền.
- **Quyền:** mục Học phí, tạm ứng, thanh toán có Tra cứu/Sửa/Xuất Excel riêng. Tạo kỳ sát hạch dùng quyền Sửa; import dùng quyền Import. Tài khoản chỉ Tra cứu không ghi được giao dịch hay tạo kỳ.
- **Cập nhật DB:** khi mở phân hệ Đào tạo, migration `update8_v1` tự bổ sung cột học phí, bảng giao dịch tài chính và kỳ sát hạch; giữ nguyên các bản ghi sát hạch cũ.
- **Kiểm thử DAT/XD/Thanh toán:** `docker compose exec -T web php scripts/regression_update8.php --local-db --payments-only` (chỉ chạy trên DB local/test). Script dùng hồ sơ thử riêng và tự dọn dữ liệu. Kiểm tra XD cũ bất biến, mọi hạng/CE đạt DAT vào XD chung, chưa đạt không vào, hệ BT đạt DAT vào XD, tạm ứng trước DAT kèm giá X1/D1, chặn thanh toán khi chưa đạt DAT, công thức lương theo giờ DAT/nhiên liệu theo giá bình quân trừ tạm ứng (B, C1, CE, BT), chống trùng và rollback.
- **Kiểm thử import tổng hợp:** `docker compose exec -T web php scripts/regression_sathach_summary.php --local-db /tmp/bachviet-bc1-summary.xlsx`. Đối số cuối là bản sao file tổng B/C1 (có thể thay bằng AA). Kiểm thử dùng bảng tạm trên MySQL thật; kiểm tra import lại, giữ điểm/ghi chú, sửa và giữ nguyên dòng nguồn, gán/gộp hồ sơ, tra cứu theo CCCD, dòng thưa sau mốc 20.000, kỳ mơ hồ, rollback SQL, CSRF và bảo đảm không tạo dữ liệu tiến độ/tài chính/XD. Dữ liệu sát hạch và hồ sơ thật không bị sửa.
- **Kiểm thử kết luận kỳ TTSH:** `docker compose exec -T web php scripts/regression_kythi_outcomes.php --local-db /tmp/kq-dt-bc1-26102026.xls`. Đối số cuối là bản sao file kết quả; kiểm tra nhập 166 dòng, kết luận công thức cache và danh sách HTKH đạt 134 dòng bằng bảng tạm.

## Mục lục
1. [Tổng quan](#1-tổng-quan)
2. [Đăng nhập & Bảo mật](#2-đăng-nhập--bảo-mật)
3. [Hệ thống phân quyền](#3-hệ-thống-phân-quyền)
4. [Quản lý người dùng](#4-quản-lý-người-dùng)
5. [Quản lý sản phẩm](#5-quản-lý-sản-phẩm)
6. [Quản lý tin tức / bài viết](#6-quản-lý-tin-tức--bài-viết)
7. [Quản lý trang tĩnh](#7-quản-lý-trang-tĩnh)
8. [Quản lý liên hệ](#8-quản-lý-liên-hệ)
9. [Quản lý đơn hàng](#9-quản-lý-đơn-hàng)
10. [Quản lý newsletter](#10-quản-lý-newsletter)
11. [Quản lý tags](#11-quản-lý-tags)
12. [Quản lý hình ảnh & media](#12-quản-lý-hình-ảnh--media)
13. [Quản lý SEO](#13-quản-lý-seo)
14. [Cài đặt website](#14-cài-đặt-website)
15. [Quản lý địa điểm](#15-quản-lý-địa-điểm)
16. [Import / Export](#16-import--export)
17. [Quản lý cache](#17-quản-lý-cache)
18. [Quản lý ngôn ngữ](#18-quản-lý-ngôn-ngữ)
19. [Push Notification](#19-push-notification)
20. [AJAX Endpoints (Admin)](#20-ajax-endpoints-admin)
21. [Cấu trúc file](#21-cấu-trúc-file)
22. [Bảng cơ sở dữ liệu](#22-bảng-cơ-sở-dữ-liệu)

---

## 1. Tổng quan

Đây là hệ thống CMS (Content Management System) tùy chỉnh được xây dựng bằng PHP thuần, **không phải WordPress**. Phiên bản 7.0.0.

### Cách hoạt động của Admin

- **Điểm vào**: `admin/index.php`
- **Routing**: Dựa trên query string với 2 tham số chính:
  - `com` — Tên module (tương ứng file `admin/sources/{com}.php`)
  - `act` — Hành động trong module (`man`/`add`/`edit`/`save`/`delete`)
- **Tham số phụ**: `type` (loại), `kind` (phân loại con), `id` (mã bản ghi), `p` (phân trang)

**Ví dụ URL:**
```
admin/index.php?com=product&act=man&type=san-pham     → Danh sách sản phẩm
admin/index.php?com=news&act=add&type=tin-tuc          → Thêm bài viết mới
admin/index.php?com=user&act=edit_admin&id=1            → Sửa tài khoản admin
```

### Luồng xử lý

```
Request → admin/index.php
  → Kiểm tra đăng nhập (session)
  → Kiểm tra phân quyền
  → Load file: admin/sources/{$com}.php
  → Xử lý theo switch($act)
  → Load template: admin/templates/{$template}_tpl.php
  → Hiển thị giao diện
```

---

### Thực hành trong hình — ràng buộc giờ/km

Giờ và km chỉ nhận **số nguyên** trong khoảng theo hạng (B: 34–36 giờ, 120–130 km; C1: 35–37 giờ, 115–120 km; C/CE: 7–8 giờ, 15–20 km). Số lẻ hoặc ngoài khoảng bị từ chối ở mọi nơi nhập (admin, import/sửa CRUD, cổng GV); cả hai bằng 0 nghĩa là chưa nhập. Giờ tối thiểu tính **bao gồm** (≥). "Tự động cập nhật giờ/km" cũng chọn số nguyên trong khoảng.

### Xe tập lái — ngày cấp GPXTL

Cột **GPLX tập lái** trong danh sách xe hiển thị thêm **Ngày cấp** (`ngay_cap_gpxtl`) cạnh số GP và ngày hết hạn.

### Lưu trữ import (Đào tạo → Hồ sơ & nguồn lực → Lưu trữ import)

Mỗi lượt import Excel trong Đào tạo lưu bản sao file (thư mục riêng `backups/import_archive/`, không truy cập trực tiếp) cùng **tên khóa** (khóa chọn trên form, kỳ thi, hoặc đọc từ cột "Khóa" trong file). Trang **Lịch sử import** có ô tìm theo tên khóa/tên file và nút **In lại** để tải file Excel cùng cột như file đã import. Các lượt import trước khi bật tính năng không có file lưu trữ.

### Xe tập lái — nhật ký sửa chữa

Trong **Đào tạo → Xe tập lái**, bấm **Nhật ký sửa xe** ở dòng xe để mở lịch sử riêng của xe. Trang hiển thị thông tin nhận diện xe, tổng số lần sửa, số việc đang sửa, chi phí đã nhập và lịch bảo dưỡng gần nhất; lịch sử xếp theo ngày sửa mới nhất và phân trang.

Người có quyền **Sửa xe** có thể thêm/cập nhật ngày sửa, nội dung, trạng thái **Đang sửa / Hoàn tất**, gara, số km, chi phí VND, ghi chú và mục tiêu bảo dưỡng theo ngày hoặc số km. Chi phí và số km có thể để trống nếu chưa biết; tổng chi phí chỉ cộng khoản đã nhập. Mốc bảo dưỡng lấy từ lần sửa mới nhất; nếu chỉ có km, trang không tự tính số km còn lại vì chưa có số km hiện tại của xe.

Quyền **Xóa xe** mới xóa được từng lần sửa chữa. Xe đã có nhật ký không thể xóa riêng, xóa nhiều, xóa toàn bộ mục xe hay qua chức năng xóa toàn bộ đào tạo; hãy dùng **Thanh lý xe** để giữ nguyên lịch sử. Bảng `dt_xe_suachua` được tạo idempotent khi mở phân hệ Đào tạo; dữ liệu lịch sử không bị xóa khi thanh lý.

Trong **Cổng giáo viên → Xe phụ trách**, giáo viên chỉ xem được xe có `gv_key` đang khớp với tài khoản của mình. Giáo viên có thể thêm nhật ký hiện trạng/sửa chữa và cập nhật trạng thái **Đang sửa / Hoàn tất**; không thể sửa chi tiết nhật ký đã tạo hoặc xóa. Mỗi nhật ký cho phép tối đa 10 ảnh JPEG/PNG/WebP (5 MB/ảnh, tối đa 12 MP); hệ thống thu nhỏ cạnh dài còn tối đa 1.600 px, nén lại thành JPEG và giới hạn ảnh đã lưu ở 1 MB/ảnh. Ảnh lưu trong `private_upload` (chặn truy cập HTTP trực tiếp); portal và admin chỉ phục vụ ảnh qua route có kiểm tra xe/bản ghi/quyền xem. Ảnh hiển thị trong lịch sử sửa chữa admin. Nếu upload bị từ chối, kiểm tra giới hạn tải lên của PHP/web server; nội dung nhật ký và ảnh không được lưu dở dang.

### Lịch ôn sát hạch — đăng ký giờ ôn xe thiết bị

- Menu: **QL Đào tạo → Lịch ôn & sát hạch → Lịch ôn sát hạch** (`com=daotao&act=lichon`). Quyền `daotao_lichon_view/edit/delete/export`.
- Quy trình theo trạng thái đợt: **Đang chuẩn bị → Đang mở đăng ký → Đã khóa đăng ký → Đã công bố lịch**.
  1. Tạo đợt (ngày sát hạch + sân), thêm ngày tập theo hạng: khung giờ và số xe của sân (`21, 23-25`). Giờ sân = số xe × số giờ.
  2. Mở đăng ký: GV vào **Cổng giáo viên → tab Lịch ôn**, chọn hạng, nhập số giờ + ghi chú; không vượt giờ còn trống của hạng. Bấm Đăng ký sẽ hiện hộp **xác nhận số giờ theo hạng**; nếu tổng giờ của GV trong đợt **> 12h** (`lo_gio_canh_bao()`) GV phải chọn: *gửi người phụ trách xếp* (vẫn lưu, gắn cờ cho bộ phận) / *tập song song 2 xe* / *tập trong 2 ngày* (cột `xac_nhan`, máy chủ cũng kiểm tra). Bộ phận có thể nhập hộ — kể cả **GV ngoài hệ thống** (nhập họ tên, CCCD, SĐT; lưu `id_gv` âm, CCCD trùng GV hệ thống thì gắn vào GV đó) — và đặt yêu cầu (ưu tiên ngày, khung giờ) theo ghi chú của GV.
  3. Khóa đăng ký rồi **Tự động xếp**: GV có yêu cầu xếp trước, sau đó theo số giờ giảm dần; giờ của 1 GV trong ngày liên tục (nối giữa các hạng, đổi xe khi xe bận); song song 2 xe tối đa N giờ/ngày (mặc định 3) trước khi đẩy sang ngày sau (GV chọn “tập trong 2 ngày” thì không xếp song song). Chỉnh tay trên lưới: chọn GV rồi bấm/kéo ô; bỏ ô thì giờ trả lại cho GV. **Xóa lịch**: toàn bộ lịch đợt, chỉ ô tự động, hoặc theo các GV đã tích ở bảng bên phải.
  4. Công bố: GV xem lịch của mình. Xuất Excel: lịch dạng lưới (mỗi hạng 1 sheet) và danh sách đăng ký.
- Tên trên lịch tự động lấy **2 chữ cuối** của họ tên (VD “Duy Minh”) để tránh trùng; vẫn trùng thì thêm chữ cái đầu của chữ liền trước.
- Bảng: `table_dt_lo_dot`, `table_dt_lo_ngay`, `table_dt_lo_dangky`, `table_dt_lo_lich` (tự tạo khi mở trang). Logic chung: `libraries/lichon_lib.php`; kiểm thử: `php scripts/regression_lichon.php`.

### Thực hành trong hình — cổng giáo viên và admin

Giờ/km do giáo viên nhập được dùng trực tiếp để tự xét kết quả ở **Thực hành trong hình** và **Tổng hợp**. Chỉ `dat_override = 1` là xác nhận Đạt thủ công; `NULL` hoặc `0` đều xét tự động theo hạng (lớp PDODb hiện lưu `NULL` ở trường này thành `0`). Dữ liệu cũ đã đủ giờ/km được tính lại khi tải trang, không cần nhập lại hay chạy cập nhật dữ liệu.

Giữ nguyên ngưỡng tự động Đạt: B11/B1 **trên 34 giờ, từ 120 km**; C1 **trên 35 giờ, từ 115 km**; C/CE **trên 7 giờ, từ 15 km**. Cổng giáo viên và cả form nhập nhanh/sửa chi tiết admin **chặn lưu khi vượt trần**: B11/B1 tối đa **36 giờ / 130 km**; C1 tối đa **37 giờ / 120 km**; C/CE tối đa **8 giờ / 20 km**. Được lưu tiến độ chưa đủ tối thiểu, nhưng chưa tự động Đạt. Đúng mức tối đa vẫn được lưu. Admin vẫn có thể xác nhận Đạt thủ công khi chưa đủ giờ/km, nhưng không được nhập số liệu vượt trần. Dữ liệu cũ vượt trần không bị tự sửa; quy tắc chặn áp dụng khi lưu.

Kiểm tra hồi quy bằng dữ liệu giả lập, không ghi cơ sở dữ liệu:

```bash
docker compose exec -T web php scripts/regression_hinh.php admin
docker compose exec -T web php scripts/regression_hinh.php portal
docker compose exec -T web php scripts/regression_hinh.php portal 35 121 update
```

### Dữ liệu giáo viên trong các bảng đào tạo

Các bảng **Lý thuyết**, **Cabin**, **Thực hành trong hình** và **DAT** đều hiển thị giáo viên phụ trách của học viên (`gv_hoten`). Ba bảng Lý thuyết/Cabin/Thực hành hình có thêm ô lọc **Giáo viên** (khớp theo `gv_key`, bỏ dấu) để tra cứu nhanh; bộ lọc này được giữ trong link xuất Excel và URL quay lại.

### Giấy xác nhận hoàn thành khóa học (HTKH)

Trong **Đào tạo → Số giấy HTKH**, phần **Cấp giấy HTKH theo ngày kiểm tra**:

1. Chọn ngày/kỳ kiểm tra, sau đó chọn **Khóa trong kỳ** hoặc **Tất cả khóa trong kỳ**. Bộ lọc hỗ trợ cả khóa của dữ liệu cũ nhập tay.
2. Kiểm tra danh sách học viên thi đạt hiển thị bên dưới.
3. Nhập **Người ký**, **Ngày ký** đúng định dạng `dd/mm/yyyy`, chức danh và kiểu nâng hạng CE nếu cần; bấm **Tạo giấy xác nhận**.
4. Bấm **Xuất giấy Excel** (`.xlsx`), **Xuất giấy Word** (`.docx`) hoặc **In giấy / Lưu PDF**. Mỗi học viên một trang A4; nội dung và thông tin ký lấy từ giấy đã lưu, không phải các ô đang nhập chưa lưu.

Việc tạo giấy chỉ áp dụng cho học viên có kết quả đạt thuộc bộ lọc hiện tại và giữ lại số giấy đã có. Xuất/in chỉ lấy học viên đã được cấp giấy; nếu chưa có giấy, hệ thống thông báo cần tạo giấy trước. Khi đổi ngày kiểm tra, bộ lọc khóa được đặt lại. Sau khi tạo giấy, ngày/kỳ và khóa đã chọn vẫn được giữ nguyên.

**Bố cục giấy xác nhận** (dùng chung cho in, Word, Excel) theo đúng mẫu quy định, nhãn các trường là cố định: Quốc hiệu → logo Bách Việt (căn giữa) → tiêu ngữ → tiêu đề → số giấy → tên trung tâm → `Xác nhận cho Ông (Bà) :` → `Ngày tháng năm sinh :` → `Đã hoàn thành chương trình đào tạo lái xe hạng :` → `Khóa :` kèm `Thời gian học :` → `Từ ngày … đến ngày …` → `Tại Trung tâm Giáo dục nghề nghiệp Bách Việt.` → khối ký bên phải (`Tp.Hồ Chí Minh, ngày … tháng … năm …`, chức danh, người ký). Trong đó:
- **Số giấy** tự sinh theo mẫu `"<Mã HV>-<hạng quy đổi>"`, nối liền bằng dấu `-` không khoảng trắng (vd `79044-20260805-000014-CE`). Hạng quy đổi: B11/B1→B, C1→C1, C→C, CE→CE. Số giấy đã lưu trước đó được giữ nguyên, không bị đổi định dạng.
- **Thời gian học** là số ngày học, tự tính từ **ngày khai giảng → ngày mãn khóa** của khóa (tính cả hai đầu); để trống nếu khóa thiếu ngày.
- **Từ ngày … đến ngày …** lấy từ ngày khai giảng và ngày mãn khóa của khóa.
- **Ngày ký** hiển thị dạng `ngày … tháng … năm …`; địa điểm cố định `Tp.Hồ Chí Minh`.
- Giấy chỉ in **nội dung + logo** (không nền trống đồng) để in lên phôi có sẵn; lề trên 3,5 cm. Họ tên in hoa, tên trung tâm màu đỏ, dòng ngày ký luôn 1 dòng. Số giấy in liền, tự bỏ dấu cách quanh `-`. Logo nhúng từ `admin/assets/images/htkh-logo.png`.

Quyền **sửa HTKH** dùng để tạo/cập nhật giấy, quyền **xuất HTKH** dùng để tải Excel/Word, quyền **xem HTKH** dùng để xem và in. Chức năng nhập số giấy và xuất danh sách Excel theo khóa ở phần bên dưới vẫn được giữ nguyên.

Kiểm tra hồi quy (dùng dữ liệu giả lập, không ghi cơ sở dữ liệu):

```bash
docker compose exec -T web php scripts/regression_htkh.php
```

### Xăng dầu — thứ tự học viên và hủy duyệt theo ngày

Danh sách học viên, thứ tự xét khi quyết toán, danh sách xuất Excel và danh sách học viên trong bảng kê dùng cùng thứ tự: khóa A–Z (bỏ khoảng trắng đầu/cuối, không phân biệt hoa-thường), lần import từ cũ đến mới, rồi thứ tự dòng trong file Excel. Mỗi lượt import được gán số thứ tự riêng để các file được xử lý nối tiếp, không đảo thứ tự các dòng. Ở trang **Đã thanh toán**, mỗi dòng tương ứng một giáo viên trong một ngày thanh toán; nút **Hủy ngày này** chỉ hoàn tác các hóa đơn/học viên đã duyệt của đúng giáo viên và ngày đó. Các ngày khác được giữ nguyên; nếu một bảng kê có dữ liệu của giáo viên khác, hệ thống giữ lại và cập nhật tổng bảng kê.

Kiểm tra hồi quy phần hủy theo ngày bằng dữ liệu giả lập, không ghi cơ sở dữ liệu:

```bash
docker compose exec -T web php scripts/regression_xangdau_ngay_thanh_toan.php
```

### Xăng dầu — mở kiểm tra theo đợt cho cổng giáo viên

Ở đầu trang **Chi phí xăng dầu → Lọc thanh toán → Đã thanh toán** có khối **Mở kiểm tra theo đợt trên cổng giáo viên**. Mỗi đợt là một ngày thanh toán, có số GV, số HV và tổng tiền. Khi admin mở một đợt, mọi giáo viên có học viên trong ngày đó sẽ thấy đợt này ở tab **Thanh toán XD**. Đợt mới, cũng như các đợt đã có trước khi cập nhật, mặc định **đóng**. Có thể mở/đóng từng dòng hoặc tích chọn nhiều đợt rồi bấm **Mở kiểm tra các đợt đã chọn** / **Đóng các đợt đã chọn**. Bảng giáo viên bên dưới gắn nhãn *GV xem được* cho các ngày đang mở. Thao tác cần quyền duyệt thanh toán. Trạng thái lưu trong `table_xd_dot_mo` (ngày, người mở, thời điểm); bảng được tạo tự động.

Kiểm thử: `docker compose exec -T web php scripts/regression_gv_xd_payment.php <mode>` với các mode `default`, `batch`, `invalid-date`, `array-date`, `no-payment`, `default-pass`, `closed-default`, `closed-batch`, `admin-toggle` (chạy từng mode trong một tiến trình riêng; dùng bảng tạm, không ghi dữ liệu thật).

### Xăng dầu — hóa đơn CE riêng theo khóa

Tại **Xăng dầu → Quản lý CE**, hóa đơn CE được nhập thủ công hoặc import Excel theo khóa CE; danh sách này tách khỏi quyết toán Xăng dầu chung. File import dùng các cột: `Mã khóa CE`, `Số hóa đơn`, `Ngày hóa đơn`, `Số tiền`, `Giáo viên`, `Kỳ`. Hệ thống kiểm tra toàn bộ file và từ chối cả lượt import nếu có dòng sai hoặc trùng hóa đơn; định danh trùng là khóa + số hóa đơn + ngày. Có thể tải mẫu Excel ngay tại trang. Trong file Excel, ô số thuần nhỏ hơn 100.000 được hiểu theo đơn vị nghìn theo quy ước import hiện tại (ví dụ ô số 608,75 tương ứng 608.750đ); chuỗi như `1.000.000` được hiểu theo giá trị đầy đủ.

Nhập/xóa hóa đơn cần quyền import/xóa Xăng dầu tương ứng. Danh sách học viên CE tiếp tục được đồng bộ từ DAT và lưu riêng theo từng khóa.

Kiểm tra import CE bằng dữ liệu giả lập, không ghi cơ sở dữ liệu:

```bash
docker compose exec -T web php scripts/regression_xangdau_ce.php
```

## 2. Đăng nhập & Bảo mật

### Đăng nhập

- **URL**: `admin/index.php?com=user&act=login`
- **AJAX xử lý**: `admin/ajax/ajax_login.php`
- **Mật khẩu mặc định**: `admin123` (cấu hình trong `libraries/config.php`)

### Mã hóa mật khẩu

Sử dụng `md5(secret + password + salt)`:
- `secret` = `$@tyutgt`
- `salt` = `swKJjeS!t`
- Hàm: `Functions::encrypt_password()`

### Bảo vệ brute-force

| Cài đặt | Giá trị |
|---------|---------|
| Số lần thử tối đa | 5 lần |
| Thời gian khóa | 15 phút |
| Bảng lưu trữ | `table_user_limit` (theo IP) |

### Xác thực phiên (Session)

- Session kiểm tra trên **mỗi request**
- `login_session` = `md5(sha1(password + username))`
- Phiên hết hạn sau **24 giờ** không hoạt động
- Phát hiện đăng nhập đồng thời → cảnh báo "Có người đang đăng nhập tài khoản của bạn"

### Đăng xuất

- URL: `admin/index.php?com=user&act=logout`
- Xóa toàn bộ session

---

## 3. Hệ thống phân quyền

> **Lưu ý**: Hiện tại đang **tắt** (`$config['permission'] = false`). Bật trong `config.php` để sử dụng.

### Cách hoạt động

| Bảng | Mô tả |
|------|-------|
| `table_permission_group` | Nhóm quyền (vai trò) |
| `table_permission` | Quyền cụ thể cho từng nhóm |
| `table_user.id_nhomquyen` | Liên kết user với nhóm quyền |

### Định dạng quyền

Quyền được lưu dạng chuỗi: `{com}_{act}_{type}`

**Ví dụ:**
- `product_man_san-pham` — Xem danh sách sản phẩm
- `news_man_cat_tin-tuc` — Xem danh mục tin tức
- `setting_man` — Quản lý cài đặt

### Quản lý nhóm quyền

| URL | Chức năng |
|-----|-----------|
| `?com=user&act=permission_group` | Danh sách nhóm quyền |
| `?com=user&act=add_permission_group` | Thêm nhóm quyền mới |
| `?com=user&act=edit_permission_group&id=X` | Sửa nhóm quyền |
| `?com=user&act=delete_permission_group&id=X` | Xóa nhóm quyền |

### Bỏ qua phân quyền

Tài khoản `admin` và chế độ `debug-developer = true` bỏ qua mọi kiểm tra phân quyền.

---

## 4. Quản lý người dùng

**File**: `admin/sources/user.php`
**Bảng**: `table_user`, `table_user_log`, `table_user_limit`

### Quản lý tài khoản Admin

| URL | Chức năng |
|-----|-----------|
| `?com=user&act=man_admin` | Danh sách tài khoản admin |
| `?com=user&act=add_admin` | Thêm admin mới |
| `?com=user&act=edit_admin&id=X` | Sửa thông tin admin |
| `?com=user&act=save_admin` | Lưu thông tin admin |
| `?com=user&act=delete_admin&id=X` | Xóa tài khoản admin |
| `?com=user&act=admin_edit` | Admin tự sửa thông tin cá nhân |

### Quản lý thành viên (Member)

| URL | Chức năng |
|-----|-----------|
| `?com=user&act=man` | Danh sách thành viên |
| `?com=user&act=add` | Thêm thành viên mới |
| `?com=user&act=edit&id=X` | Sửa thông tin thành viên |
| `?com=user&act=save` | Lưu thông tin thành viên |
| `?com=user&act=delete&id=X` | Xóa thành viên |

---

## 5. Quản lý sản phẩm

**File**: `admin/sources/product.php`
**Bảng**: `table_product`, `table_product_list`, `table_product_cat`, `table_product_item`, `table_product_sub`, `table_product_brand`, `table_product_mau`, `table_product_size`, `table_gallery`, `table_seo`

### Cấu trúc danh mục 4 cấp

```
Danh mục cấp 1 (product_list)
  └── Danh mục cấp 2 (product_cat)
        └── Danh mục cấp 3 (product_item)
              └── Danh mục cấp 4 (product_sub)
                    └── Sản phẩm (product)
```

### Quản lý sản phẩm

| URL | Chức năng |
|-----|-----------|
| `?com=product&act=man&type=san-pham` | Danh sách sản phẩm |
| `?com=product&act=add&type=san-pham` | Thêm sản phẩm mới |
| `?com=product&act=edit&type=san-pham&id=X` | Sửa sản phẩm |
| `?com=product&act=copy&type=san-pham&id=X` | Nhân bản sản phẩm |
| `?com=product&act=save&type=san-pham` | Lưu sản phẩm |
| `?com=product&act=delete&type=san-pham&id=X` | Xóa sản phẩm |

### Quản lý danh mục

| Cấp | URL (act) | Prefix |
|-----|-----------|--------|
| Cấp 1 | `man_list` / `add_list` / `edit_list` / `save_list` / `delete_list` | `_list` |
| Cấp 2 | `man_cat` / `add_cat` / `edit_cat` / `save_cat` / `delete_cat` | `_cat` |
| Cấp 3 | `man_item` / `add_item` / `edit_item` / `save_item` / `delete_item` | `_item` |
| Cấp 4 | `man_sub` / `add_sub` / `edit_sub` / `save_sub` / `delete_sub` | `_sub` |

### Quản lý thuộc tính sản phẩm

| Thuộc tính | URL (act) | Bảng |
|------------|-----------|------|
| Thương hiệu | `man_brand` / `add_brand` / `edit_brand` / `save_brand` / `delete_brand` | `table_product_brand` |
| Màu sắc | `man_mau` / `add_mau` / `edit_mau` / `save_mau` / `delete_mau` | `table_product_mau` |
| Kích cỡ | `man_size` / `add_size` / `edit_size` / `save_size` / `delete_size` | `table_product_size` |

### Quản lý ảnh sản phẩm (Gallery)

| URL | Chức năng |
|-----|-----------|
| `?com=product&act=man_photo&type=san-pham&id=X` | Danh sách ảnh |
| `?com=product&act=add_photo&type=san-pham&id=X` | Thêm ảnh |
| `?com=product&act=edit_photo&type=san-pham&id=X` | Sửa ảnh |
| `?com=product&act=delete_photo&type=san-pham&id=X` | Xóa ảnh |

### Thông tin sản phẩm

| Trường | Mô tả |
|--------|-------|
| `tenvi` | Tên sản phẩm (tiếng Việt) |
| `tenkhongdauvi` | Slug URL |
| `photo` | Ảnh đại diện |
| `gia` | Giá gốc |
| `giamoi` | Giá khuyến mãi |
| `giakm` | Phần trăm giảm giá |
| `mota` | Mô tả ngắn |
| `noidung` | Nội dung chi tiết (CKEditor) |
| `noibat` | Sản phẩm nổi bật |
| `hienthi` | Hiển thị/ẩn |
| `stt` | Thứ tự sắp xếp |

---

## 6. Quản lý tin tức / bài viết

**File**: `admin/sources/news.php`
**Bảng**: `table_news`, `table_news_list`, `table_news_cat`, `table_news_item`, `table_news_sub`, `table_gallery`, `table_seo`

### Cấu trúc giống sản phẩm — 4 cấp danh mục

Các loại tin tức được phân biệt bởi `type`:

| Type | Mô tả |
|------|-------|
| `tin-tuc` | Tin tức chung |
| `dao-tao` | Chương trình đào tạo |
| `chieu-sinh-dao-tao` | Chiêu sinh đào tạo |
| `tai-lieu` | Tài liệu |
| `chinh-sach` | Chính sách |

### CRUD bài viết

| URL | Chức năng |
|-----|-----------|
| `?com=news&act=man&type=tin-tuc` | Danh sách bài viết |
| `?com=news&act=add&type=tin-tuc` | Thêm bài viết |
| `?com=news&act=edit&type=tin-tuc&id=X` | Sửa bài viết |
| `?com=news&act=save&type=tin-tuc` | Lưu bài viết |
| `?com=news&act=delete&type=tin-tuc&id=X` | Xóa bài viết |

Danh mục cũng tương tự sản phẩm: `man_list`, `man_cat`, `man_item`, `man_sub` + CRUD cho từng cấp.

---

## 7. Quản lý trang tĩnh

**File**: `admin/sources/static.php`
**Bảng**: `table_static`, `table_seo`

Trang tĩnh là các trang có nội dung cố định (Giới thiệu, Liên hệ...).

| URL | Chức năng |
|-----|-----------|
| `?com=static&act=man&type=gioi-thieu` | Danh sách trang tĩnh |
| `?com=static&act=edit&type=gioi-thieu&id=X` | Sửa nội dung trang |
| `?com=static&act=save&type=gioi-thieu` | Lưu trang |

> Trang tĩnh thường chỉ có **1 bản ghi** mỗi loại, không có thêm/xóa.

---

## 8. Quản lý liên hệ

**File**: `admin/sources/contact.php`
**Bảng**: `table_contact`

Hiển thị và quản lý các form liên hệ từ khách hàng.

| URL | Chức năng |
|-----|-----------|
| `?com=contact&act=man&type=lien-he` | Danh sách liên hệ |
| `?com=contact&act=edit&type=lien-he&id=X` | Xem chi tiết (đánh dấu đã đọc) |
| `?com=contact&act=delete&type=lien-he&id=X` | Xóa liên hệ |

---

## 9. Quản lý đơn hàng

**File**: `admin/sources/order.php`
**Bảng**: `table_order`, `table_order_detail`, `table_status`

> **Lưu ý**: Cần bật `$config['order']['active'] = true` trong `config.php`.

### Chức năng

| URL | Chức năng |
|-----|-----------|
| `?com=order&act=man` | Danh sách đơn hàng |
| `?com=order&act=edit&id=X` | Chi tiết đơn hàng |
| `?com=order&act=save` | Cập nhật trạng thái |
| `?com=order&act=delete&id=X` | Xóa đơn hàng |

### Bộ lọc đơn hàng

- Theo trạng thái (mới, xác nhận, đã giao, hủy)
- Theo phương thức thanh toán
- Theo khoảng thời gian
- Theo khoảng giá
- Theo địa chỉ (tỉnh/quận/phường)

### Xuất đơn hàng

- **Excel**: `?com=excel&act=man&id=X` → Xuất file `.xlsx`
- **Word**: `?com=word&act=man&id=X` → Xuất file `.docx`

---

## 10. Quản lý Newsletter

**File**: `admin/sources/newsletter.php`
**Bảng**: `table_newsletter`

| URL | Chức năng |
|-----|-----------|
| `?com=newsletter&act=man` | Danh sách người đăng ký |
| `?com=newsletter&act=add` | Thêm người đăng ký |
| `?com=newsletter&act=edit&id=X` | Sửa thông tin |
| `?com=newsletter&act=delete&id=X` | Xóa |

### Gửi email hàng loạt

Tính năng gửi email marketing cho toàn bộ danh sách đăng ký thông qua PHPMailer với template HTML.

---

## 11. Quản lý Tags

**File**: `admin/sources/tags.php`
**Bảng**: `table_tags`, `table_seo`

| URL | Chức năng |
|-----|-----------|
| `?com=tags&act=man` | Danh sách tags |
| `?com=tags&act=add` | Thêm tag mới |
| `?com=tags&act=edit&id=X` | Sửa tag |
| `?com=tags&act=save` | Lưu tag |
| `?com=tags&act=delete&id=X` | Xóa tag |

Mỗi tag có: tên, slug, hình ảnh, SEO riêng.

---

## 12. Quản lý hình ảnh & Media

**File**: `admin/sources/photo.php`
**Bảng**: `table_photo`, `table_gallery`

### 2 chế độ

#### Ảnh tĩnh (`photo_static`)
Quản lý ảnh cố định: banner, logo, watermark, icon mạng xã hội...

| URL | Chức năng |
|-----|-----------|
| `?com=photo&act=man&type=slider` | Danh sách slider |
| `?com=photo&act=edit&type=slider&id=X` | Sửa ảnh |
| `?com=photo&act=save&type=slider` | Lưu ảnh |

#### Album ảnh (`man_photo`)
Quản lý album ảnh với nhiều hình.

| URL | Chức năng |
|-----|-----------|
| `?com=photo&act=man_photo&type=album` | Danh sách album |
| `?com=photo&act=add_photo&type=album` | Thêm album |
| `?com=photo&act=edit_photo&type=album&id=X` | Sửa album |

### Watermark

- Xem trước watermark: xem cách watermark hiển thị trên ảnh
- Cài đặt watermark: upload ảnh watermark, cấu hình vị trí

---

## 13. Quản lý SEO

**File**: `admin/sources/seopage.php`
**Bảng**: `table_seopage`

Cài đặt SEO riêng cho từng trang danh sách.

| URL | Chức năng |
|-----|-----------|
| `?com=seopage&act=man` | Danh sách trang SEO |
| `?com=seopage&act=edit&id=X` | Sửa SEO trang |
| `?com=seopage&act=save` | Lưu SEO |

### Thông tin SEO mỗi bản ghi

Mỗi sản phẩm/bài viết/tag đều có SEO riêng (bảng `table_seo`):
- Meta title
- Meta description
- Meta keywords
- OG image
- H1 tag

---

## 14. Cài đặt Website

**File**: `admin/sources/setting.php`
**Bảng**: `table_setting`, `table_seo`

| URL | Chức năng |
|-----|-----------|
| `?com=setting&act=man` | Trang cài đặt |
| `?com=setting&act=save` | Lưu cài đặt |

### Thông tin cài đặt

- Tên website
- Thông tin liên hệ (địa chỉ, điện thoại, email, fax)
- Liên kết mạng xã hội
- SEO trang chủ
- Cấu hình JSON (options) cho các tùy chọn nâng cao

---

## 15. Quản lý địa điểm

**File**: `admin/sources/places.php`
**Bảng**: `table_city`, `table_district`, `table_wards`, `table_street`

> Cần bật `$config['places']['active'] = true`.

Quản lý cấu trúc địa chỉ phân cấp:

```
Tỉnh/Thành phố (city)
  └── Quận/Huyện (district)
        └── Phường/Xã (wards)
              └── Đường/Phố (street)
```

CRUD đầy đủ cho từng cấp.

---

## 16. Import / Export

### Import sản phẩm

**File**: `admin/sources/import.php` | **Bảng**: `table_excel`

- Upload file Excel (.xlsx)
- Upload ảnh hàng loạt
- Tạo sản phẩm tự động từ dữ liệu Excel

### Export sản phẩm

**File**: `admin/sources/export.php`

- Xuất danh sách sản phẩm ra file Excel (.xlsx)
- Bao gồm toàn bộ trường dữ liệu

### Export đơn hàng

- **Excel** (`admin/sources/excel.php`): Xuất đơn hàng ra `.xlsx`
- **Word** (`admin/sources/word.php`): Xuất đơn hàng ra `.docx` (sử dụng PHPWord)

---

## 17. Quản lý Cache

**File**: `admin/sources/cache.php`

| URL | Chức năng |
|-----|-----------|
| `?com=cache&act=delete` | Xóa toàn bộ cache |

Cache dạng file lưu trong thư mục `caches/`. Mỗi khi cập nhật dữ liệu, nên xóa cache để hiển thị dữ liệu mới nhất.

### Giao diện theo mùa (Noel / Tết)

Vào **Thiết lập thông tin → Cấu hình → Giao diện theo mùa** (lưu ở `options.theme_mua`), áp dụng cho toàn bộ trang ngoài, cổng GV và admin:

| Lựa chọn | Hiệu ứng |
|---|---|
| Mặc định | Không trang trí, chỉ giữ lớp chuyển động UX |
| Giáng sinh (Noel) | Tuyết rơi, dây đèn, mũ Noel trên logo, sao băng, hộp quà + lời chúc |
| Tết Nguyên Đán | Hoa mai/đào rơi, lồng đèn, cành mai trên logo, pháo hoa, lì xì + lời chúc |
| Tự động theo ngày | Noel 01/12–31/12; Tết 15/01 → Rằm tháng Giêng (tự tính ngày Tết theo âm lịch Việt Nam cho mọi năm) |

- Lưu cấu hình sẽ tự xóa cache để trang ngoài đổi theme ngay.
- Admin đang đăng nhập có thể xem trước: `/?season=noel|tet|default` hoặc `admin/index.php?...&season=tet` (khách không bị ảnh hưởng).
- Lõi: `libraries/season_theme.php`; asset: `assets/season/season.css|js`; lớp UX admin: `admin/assets/css/admin-motion.css`, `admin/assets/js/admin-motion.js`.
- Tôn trọng `prefers-reduced-motion`, tự tạm dừng khi tab ẩn, không in ra khi print. Regression: `php scripts/regression_season_theme.php`.

---

## 18. Quản lý ngôn ngữ

**File**: `admin/sources/lang.php` | **Bảng**: `table_lang`

> Chỉ hoạt động khi `debug-developer = true`.

| URL | Chức năng |
|-----|-----------|
| `?com=lang&act=man` | Danh sách chuỗi ngôn ngữ |
| `?com=lang&act=add` | Thêm chuỗi mới |
| `?com=lang&act=edit&id=X` | Sửa chuỗi |
| `?com=lang&act=delete&id=X` | Xóa chuỗi |

Tạo file ngôn ngữ PHP từ cơ sở dữ liệu (`libraries/lang/langvi.php`).

---

## 19. Push Notification

**File**: `admin/sources/pushOnesignal.php` | **Bảng**: `table_pushonesignal`

> Cần bật `$config['onesignal'] = true`.

Gửi thông báo đẩy qua OneSignal API. CRUD + đồng bộ thông báo.

---

## 20. AJAX Endpoints (Admin)

| File | Chức năng | Xác thực |
|------|-----------|----------|
| `admin/ajax/ajax_login.php` | Xử lý đăng nhập | Không (trước khi đăng nhập) |
| `admin/ajax/ajax_config.php` | Khởi tạo môi trường cho AJAX | Có |
| `admin/ajax/ajax_status.php` | Bật/tắt hiển thị bản ghi | Có |
| `admin/ajax/ajax_stt.php` | Cập nhật thứ tự sắp xếp | Có |
| `admin/ajax/ajax_slug.php` | Kiểm tra slug trùng lặp | Có |
| `admin/ajax/ajax_upload.php` | Upload ảnh gallery | Có |
| `admin/ajax/ajax_copy.php` | Nhân bản sản phẩm/bài viết | Có |
| `admin/ajax/ajax_category.php` | Dropdown danh mục liên tầng | Có |
| `admin/ajax/ajax_filer.php` | Quản lý gallery (sắp xếp, đổi tên) | Có |
| `admin/ajax/ajax_place.php` | Dropdown địa điểm liên tầng | Có |

---

## 21. Cấu trúc file

```
admin/
├── index.php                    ← Điểm vào admin
├── ajax/
│   ├── ajax_config.php          ← Khởi tạo AJAX
│   ├── ajax_login.php           ← Xử lý đăng nhập
│   ├── ajax_status.php          ← Bật/tắt hiển thị
│   ├── ajax_stt.php             ← Cập nhật thứ tự
│   ├── ajax_slug.php            ← Kiểm tra slug
│   ├── ajax_upload.php          ← Upload ảnh
│   ├── ajax_copy.php            ← Nhân bản bản ghi
│   ├── ajax_category.php        ← Dropdown danh mục
│   ├── ajax_filer.php           ← Quản lý gallery
│   └── ajax_place.php           ← Dropdown địa điểm
├── sources/
│   ├── user.php                 ← Quản lý người dùng & phân quyền
│   ├── product.php              ← Quản lý sản phẩm
│   ├── news.php                 ← Quản lý tin tức
│   ├── static.php               ← Trang tĩnh
│   ├── contact.php              ← Liên hệ
│   ├── order.php                ← Đơn hàng
│   ├── newsletter.php           ← Newsletter
│   ├── tags.php                 ← Tags
│   ├── photo.php                ← Hình ảnh
│   ├── gallery.php              ← Gallery (module dùng chung)
│   ├── setting.php              ← Cài đặt
│   ├── seopage.php              ← SEO trang
│   ├── places.php               ← Địa điểm
│   ├── cache.php                ← Quản lý cache
│   ├── lang.php                 ← Ngôn ngữ
│   ├── import.php               ← Import sản phẩm
│   ├── export.php               ← Export sản phẩm
│   ├── excel.php                ← Export đơn hàng Excel
│   ├── word.php                 ← Export đơn hàng Word
│   └── pushOnesignal.php        ← Push notification
├── templates/                   ← Giao diện admin
├── assets/                      ← CSS/JS/Images admin
├── ckeditor/                    ← Trình soạn thảo WYSIWYG
└── elfinder/                    ← Quản lý file trực quan
```

---

## 22. Bảng cơ sở dữ liệu

| Bảng | Mô tả | Module sử dụng |
|------|-------|-----------------|
| `table_user` | Tài khoản admin | user |
| `table_user_log` | Nhật ký đăng nhập | user |
| `table_user_limit` | Giới hạn đăng nhập (brute-force) | user |
| `table_permission_group` | Nhóm quyền | user |
| `table_permission` | Quyền cụ thể | user |
| `table_member` | Thành viên frontend | user |
| `table_product` | Sản phẩm | product |
| `table_product_list` | Danh mục sản phẩm cấp 1 | product |
| `table_product_cat` | Danh mục sản phẩm cấp 2 | product |
| `table_product_item` | Danh mục sản phẩm cấp 3 | product |
| `table_product_sub` | Danh mục sản phẩm cấp 4 | product |
| `table_product_brand` | Thương hiệu | product |
| `table_product_mau` | Màu sắc | product |
| `table_product_size` | Kích cỡ | product |
| `table_news` | Bài viết / Tin tức | news |
| `table_news_list` | Danh mục tin tức cấp 1 | news |
| `table_news_cat` | Danh mục tin tức cấp 2 | news |
| `table_news_item` | Danh mục tin tức cấp 3 | news |
| `table_news_sub` | Danh mục tin tức cấp 4 | news |
| `table_static` | Trang tĩnh | static |
| `table_tags` | Tags | tags |
| `table_gallery` | Gallery ảnh (dùng chung) | product, news, photo |
| `table_photo` | Ảnh/banner/slider | photo |
| `table_contact` | Liên hệ | contact |
| `table_newsletter` | Đăng ký nhận tin / đơn hàng | newsletter, order |
| `table_order` | Đơn hàng | order |
| `table_order_detail` | Chi tiết đơn hàng | order |
| `table_status` | Trạng thái đơn hàng | order |
| `table_setting` | Cài đặt website | setting |
| `table_seo` | SEO metadata | product, news, tags, static |
| `table_seopage` | SEO trang danh sách | seopage |
| `table_lang` | Chuỗi ngôn ngữ | lang |
| `table_excel` | Import sản phẩm | import |
| `table_city` | Tỉnh/Thành phố | places, order |
| `table_district` | Quận/Huyện | places, order |
| `table_wards` | Phường/Xã | places, order |
| `table_street` | Đường/Phố | places |
| `table_counter` | Thống kê lượt truy cập | statistic |
| `table_user_online` | Người dùng online | statistic |
| `table_pushonesignal` | Push notification | pushOnesignal |

- **Tài chính GV:** xe 7 chỗ mặc định 14 lít/100km (4 chỗ 11); khóa chưa nhập hệ đào tạo được tính như CK (có lương + nhiên liệu học hình X×2 lít×10 giờ); học viên chưa gán GV tự lấy tên GV từ danh sách XD (theo CCCD) để nhóm trong Excel và chọn loại xe.
- **Chờ thanh toán:** trang Tài chính có khung "N học viên chờ thanh toán" (mọi khóa): đã tạm ứng + đã đạt DAT + chưa thanh toán, bấm *Thanh toán* để mở đúng khóa/học viên.
