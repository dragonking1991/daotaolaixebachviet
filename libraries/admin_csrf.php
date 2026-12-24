<?php
/*
 * Chống CSRF cho trang quản trị.
 * Module Đào tạo và Xăng dầu: mọi POST cần token; GET chỉ được miễn token với các trang xem/xuất trong danh sách dưới đây,
 * nên act ghi dữ liệu mới thêm sau này mặc định vẫn được bảo vệ.
 * Các module cũ còn lại: mọi POST (trừ đăng nhập) cần token; GET cần token khi act ghi dữ liệu (admin_csrf_legacy_write_act).
 * Token được admin/assets/js/admin-csrf.js tự gắn vào form, link và AJAX nội bộ.
 */

function admin_csrf_modules()
{
	return array(
		'daotao' => array(
			'', 'dashboard', 'dieukienDat', 'exportDieukienDat', 'taichinh', 'giaXd', 'exportTaichinh', 'exportTaichinhMau', 'sathachPending',
			'khoa', 'exportKhoa', 'khoaAdd', 'khoaEdit', 'uploadKhoa', 'crudEdit',
			'hocvien', 'exportHocvien', 'uploadHocvien', 'xe', 'xeSuachua', 'thueXe', 'exportXe', 'uploadXe',
			'giaovien', 'gvLuong', 'exportGiaovien', 'uploadGiaovien', 'lythuyet', 'exportLythuyet', 'uploadLythuyet',
			'cabinkq', 'exportCabin', 'uploadCabin', 'hinh', 'exportHinh', 'dat', 'exportDat', 'uploadDat',
			'tonghop', 'exportTonghop', 'kythi', 'kythiDetail', 'exportKythi', 'exportKythiKetqua', 'exportKythiMau3', 'kythiUpload', 'kythiRoster', 'kythiTracuu',
			'ketquadaotao', 'exportKetqua', 'ketquaImport', 'htkh', 'uploadHtkh', 'exportHtkh', 'htkhPrint', 'htkhPrintKy', 'htkhExcelKy', 'htkhWordKy', 'htkhSoPrintKy', 'htkhSoExcelKy', 'importTemplate', 'importHistory', 'importErrors',
			'luutru', 'luutruFile',
			'sathach', 'sathachTracuu', 'uploadSathach', 'exportSathach', 'thongke', 'exportThongke', 'lichon', 'lichonDetail', 'exportLichon', 'exportLichonDk', 'audit', 'backup', 'backupDownload', 'congGvConfig',
		),
		'xangdau' => array(
			'', 'khoa', 'config', 'hoadon', 'uploadHoadon', 'hocvien', 'ce', 'ceInvoiceTemplate', 'uploadHocvien', 'importTemplate', 'importHistory', 'importErrors',
			'loc', 'xemGiaoVien', 'locKiemTra', 'locDuyet', 'locDaThanhToan',
			'xuatToanBoDanhSachHocVien', 'xuatTongHopDaDuyet', 'xuatHoadonExcel', 'xuatHocvienExcel', 'xuatTatCaBangKe',
			'xuatTongHopGiaoVien', 'xuatDaKiemTraGiaoVien', 'xuatBangKeGiaoVien', 'xuatBangKeDaDuyetGiaoVien', 'xuatBangKe',
			'audit', 'backup', 'backupDownload',
		),
	);
}

function admin_csrf_token()
{
	if(empty($_SESSION['admin_csrf']) || !is_string($_SESSION['admin_csrf']))
		$_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
	return $_SESSION['admin_csrf'];
}

function admin_csrf_valid()
{
	$sent = '';
	if(isset($_POST['_csrf'])) $sent = (string)$_POST['_csrf'];
	elseif(isset($_GET['_csrf'])) $sent = (string)$_GET['_csrf'];
	elseif(isset($_SERVER['HTTP_X_CSRF_TOKEN'])) $sent = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
	return $sent !== '' && !empty($_SESSION['admin_csrf']) && hash_equals((string)$_SESSION['admin_csrf'], $sent);
}

function admin_csrf_legacy_write_act($act)
{
	return (bool)preg_match('/^(save|delete|create|sync|upload[A-Z])/', (string)$act);
}

function admin_csrf_required($com, $act, $method)
{
	$modules = admin_csrf_modules();
	$post = strtoupper((string)$method) === 'POST';
	if(isset($modules[$com]))
	{
		if($post) return true;
		return !in_array((string)$act, $modules[$com], true);
	}
	if($com === 'user' && $act === 'login') return false;
	if($post) return true;
	return admin_csrf_legacy_write_act($act);
}

/* Endpoint admin/ajax/*: chỉ nhận request kèm token (header X-CSRF-Token do admin-csrf.js gắn). */
function admin_csrf_ajax_guard()
{
	if(admin_csrf_valid()) return;
	http_response_code(403);
	exit('CSRF token invalid');
}

function admin_csrf_guard($com, $act)
{
	global $func;
	$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
	if(!admin_csrf_required($com, $act, $method) || admin_csrf_valid()) return;
	$back = 'index.php?com='.$com;
	if(strtoupper($method) === 'POST' && empty($_POST) && !empty($_SERVER['CONTENT_LENGTH']))
		$func->transfer('Dữ liệu gửi lên quá lớn hoặc phiên đã hết hạn. Vui lòng tải lại trang rồi thử lại.', $back, false);
	$func->transfer('Phiên thao tác không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang rồi thực hiện lại.', $back, false);
}
