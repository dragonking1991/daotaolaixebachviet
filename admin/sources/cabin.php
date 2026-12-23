<?php
if(!defined('SOURCES')) die("Error");
require_once SOURCES.'ops/common.php';
require_once SOURCES.'cabin/daotao_link.php';

switch($act)
{
	case "man":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin', 'cabin_add'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_items_cabin();
		$template = "cabin/man/items";
		break;
	case "add":
		if(cabin_permission_denied(array('cabin_add'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_items_cabin();
		$template = "cabin/man/items";
		break;
	case "edit":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_items_cabin();
		$template = "cabin/man/items";
		break;
	case "save":
		$cabinCourseId = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
		if($cabinCourseId === false) $func->transfer("Khóa học cabin không hợp lệ", "index.php?com=cabin&act=man", false);
		$cabinCanManage = !cabin_permission_denied(array('cabin_man', 'product_man_cabin'));
		if($cabinCourseId > 0 ? !$cabinCanManage : cabin_permission_denied(array('cabin_add')))
			$func->transfer("Bạn không có quyền lưu khóa học cabin", "index.php?com=cabin&act=man", false);
		$cabinTrainingIds = cabin_dt_parse_ids($_POST['dt_khoa_ids'] ?? array());
		if($cabinTrainingIds && !$cabinCanManage)
			$func->transfer("Bạn không có quyền lấy học viên từ khóa đào tạo", "index.php?com=cabin&act=man", false);
		ops_track('cabin', $cabinTrainingIds ? 'syncDaotao' : $act, $cabinTrainingIds ? 'lưu khóa + lấy học viên từ khóa đào tạo' : '');
		save_item_cabin($cabinCourseId, $cabinTrainingIds);
		break;
	case "syncDaotao":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		sync_daotao_cabin();
		break;
	case "delete":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		delete_item_cabin();
		break;
	case "upload":
		if(cabin_permission_denied(array('cabin_upload', 'import_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		$template = "cabin/upload/items";
		break;
	case "uploadExcel":
		if(cabin_permission_denied(array('cabin_upload', 'import_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		uploadExcel_cabin();
		break;
	case "data":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_data_cabin();
		$template = "cabin/data/items";
		break;
	case "saveData":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		saveData_cabin();
		break;
	case "deleteData":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		deleteData_cabin();
		break;
	case "deleteAllData":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		deleteAllData_cabin();
		break;
	case "ajaxData":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ajaxData_cabin();
		break;
	case "dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_dangky_cabin();
		$template = "cabin/dangky/items";
		break;
	case "full_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		get_full_dangky_cabin();
		$template = "cabin/dangky/full_items";
		break;
	case "autofill_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		autofill_dangky_cabin();
		break;
	case "add_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		add_dangky_cabin();
		$template = "cabin/dangky/item_add";
		break;
	case "edit_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		edit_dangky_cabin();
		$template = "cabin/dangky/item_add";
		break;
	case "save_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		save_dangky_cabin();
		break;
	case "delete_dangky":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		ops_track('cabin', $act);
		delete_dangky_cabin();
		break;
	case "exportExcel":
		if(cabin_permission_denied(array('cabin_man', 'product_man_cabin'))) $func->transfer("Bạn không có quyền vào trang này", "index.php", false);
		exportExcel_cabin();
		break;
	case "audit":
	case "auditUndoRestore":
	case "backup":
	case "backupRestore":
	case "backupCreate":
	case "backupDownload":
		$template = ops_route('cabin', $act);
		break;
	default:
		$template = "404";
}

function cabin_permission_denied($permissions = array())
{
	global $func, $login_admin;

	if(!$func->check_permission()) return false;
	if(!isset($_SESSION[$login_admin]['active']) || $_SESSION[$login_admin]['active'] != true) return true;
	if(!isset($_SESSION['list_quyen']) || !is_array($_SESSION['list_quyen'])) return true;

	foreach($permissions as $permission)
	{
		if(in_array($permission, $_SESSION['list_quyen'])) return false;
	}

	return true;
}

function cabin_has_han_dangky_column()
{
	global $d;

	static $hasColumn = null;
	if($hasColumn !== null) return $hasColumn;

	$row = $d->rawQueryOne(
		"select count(*) as total from information_schema.columns where table_schema = database() and table_name = 'table_cabin_khoahoc' and column_name = 'han_dangky'"
	);
	$hasColumn = !empty($row) && isset($row['total']) && (int)$row['total'] > 0;

	return $hasColumn;
}

function cabin_ensure_han_dangky_column()
{
	global $d;

	if(cabin_has_han_dangky_column()) return true;

	$ok = $d->rawQuery("ALTER TABLE #_cabin_khoahoc ADD COLUMN han_dangky DATETIME NULL DEFAULT NULL");
	if($ok !== false)
	{
		return cabin_has_han_dangky_column();
	}

	return false;
}

function get_items_cabin()
{
	global $d, $func, $curPage, $items, $paging, $dtKhoaOptions;

	$where = "";
	$params = array();
	if(isset($_REQUEST['keyword']))
	{
		$keyword = htmlspecialchars($_REQUEST['keyword']);
		$where .= " and k.ten LIKE ?";
		$params[] = "%$keyword%";
	}

	$per_page = 20;
	$startpoint = ($curPage * $per_page) - $per_page;
	$limit = " limit ".$startpoint.",".$per_page;
	$sql = "select k.*, "
		. "(select count(*) from #_product p where p.id_cabin_khoahoc = k.id and p.type = 'cabin') as so_hoc_vien, "
		. "(select count(*) from #_cabin_dangky dk where dk.id_khoahoc = k.id) as so_dang_ky "
		. "from #_cabin_khoahoc k where k.hienthi >= 0 $where order by k.ngay_batdau desc, k.id desc $limit";
	$items = $d->rawQuery($sql,$params);
	$dtKhoaOptions = array();
	if(!cabin_permission_denied(array('cabin_man', 'product_man_cabin')))
	{
		cabin_dt_link_ensure_column();
		$dtKhoaOptions = cabin_dt_khoa_options();
	}
	$sqlNum = "select count(*) as 'num' from #_cabin_khoahoc k where k.hienthi >= 0 $where";
	$count = $d->rawQueryOne($sqlNum,$params);
	$total = $count['num'];
	$url = "index.php?com=cabin&act=man";
	$paging = $func->pagination($total, $per_page, $curPage, $url);
}

function get_items_cabin_all()
{
	global $d, $items_kh;

	$items_kh = $d->rawQuery("select * from #_cabin_khoahoc where hienthi = 1 order by ngay_batdau desc, id desc");
}

function get_item_cabin()
{
	global $d, $func, $curPage, $item;

	$id = (isset($_GET['id'])) ? (int)htmlspecialchars($_GET['id']) : 0;

	if(!$id)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man&p=".$curPage, false);

	$item = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id));

	if(!$item['id'])
		$func->transfer("Dữ liệu không có thực", "index.php?com=cabin&act=man&p=".$curPage, false);
}

function save_item_cabin($id, $dtKhoaIds)
{
	global $d, $func, $curPage, $login_admin;

	if(empty($_POST))
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man&p=".$curPage, false);

	$data = array();
	$data['ten'] = isset($_POST['data']['ten']) ? htmlspecialchars($_POST['data']['ten']) : '';
	$data['ngay_batdau'] = isset($_POST['data']['ngay_batdau']) ? htmlspecialchars($_POST['data']['ngay_batdau']) : '';
	$data['ngay_ketthuc'] = isset($_POST['data']['ngay_ketthuc']) ? htmlspecialchars($_POST['data']['ngay_ketthuc']) : '';
	$suc_chua = isset($_POST['data']['suc_chua_ca']) ? (int)$_POST['data']['suc_chua_ca'] : 3;
	$data['suc_chua_ca'] = ($suc_chua > 0) ? $suc_chua : 3;

	$hanDangKyValue = null;
	$han_dangky = isset($_POST['data']['han_dangky']) ? trim($_POST['data']['han_dangky']) : '';
	if($han_dangky !== '')
	{
		$han_dangky = str_replace(array('T', ','), array(' ', ' '), $han_dangky);
		$han_dangky = preg_replace('/\s+/', ' ', $han_dangky);
		$han_dangky = trim($han_dangky);

		$han_ts = strtotime($han_dangky);
		if($han_ts === false && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/', $han_dangky, $m))
		{
			$han_ts = strtotime($m[3].'-'.$m[2].'-'.$m[1].' '.$m[4].':'.$m[5].':00');
		}

		if($han_ts !== false)
		{
			$hanDangKyValue = date('Y-m-d H:i:s', $han_ts);
		}
	}

	if(!cabin_has_han_dangky_column())
	{
		if(!cabin_ensure_han_dangky_column())
		{
			$func->transfer("Không thể lưu hạn đăng ký vì CSDL chưa có cột han_dangky. Vui lòng chạy migration_cabin.sql hoặc cấp quyền ALTER TABLE.", "index.php?com=cabin&act=man&p=".$curPage, false);
		}
	}

	if(cabin_has_han_dangky_column())
	{
		$data['han_dangky'] = $hanDangKyValue;
	}

	if(empty($data['ten']) || empty($data['ngay_batdau']) || empty($data['ngay_ketthuc']))
		$func->transfer("Vui lòng nhập đầy đủ thông tin", "index.php?com=cabin&act=man&p=".$curPage, false);

	if(strtotime($data['ngay_ketthuc']) < strtotime($data['ngay_batdau']))
		$func->transfer("Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu", "index.php?com=cabin&act=man&p=".$curPage, false);

	if(!empty($hanDangKyValue) && strtotime($hanDangKyValue) > strtotime($data['ngay_ketthuc'].' 23:59:59'))
		$func->transfer("Hạn đăng ký không được vượt quá ngày kết thúc khóa", "index.php?com=cabin&act=man&p=".$curPage, false);

	$holidays = array();
	foreach((array)($_POST['ngay_nghi'] ?? array()) as $date)
	{
		$date = trim((string)$date);
		$parsed = DateTime::createFromFormat('!Y-m-d', $date);
		if(!$parsed || $parsed->format('Y-m-d') !== $date)
			$func->transfer('Ngày nghỉ không hợp lệ.', 'index.php?com=cabin&act=man', false);
		$holidays[] = $date;
	}
	$holidays = array_values(array_unique($holidays));
	sort($holidays);
	$column = $d->rawQueryOne("select count(*) as total from information_schema.columns where table_schema = database() and table_name = 'table_cabin_khoahoc' and column_name = 'ngay_nghi'");
	if(empty($column['total'])) $d->rawQuery('alter table #_cabin_khoahoc add column ngay_nghi TEXT NULL');
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không tạo được cấu hình ngày nghỉ; chưa lưu khóa.', 'index.php?com=cabin&act=man', false);
	$data['ngay_nghi'] = json_encode($holidays);

	if(!cabin_dt_link_ensure_column())
		$func->transfer('Không tạo được cột liên kết khóa đào tạo; chưa lưu khóa.', 'index.php?com=cabin&act=man', false);
	$data['dt_khoa_ids'] = json_encode($dtKhoaIds);

	if($id)
	{
		$d->where('id', $id);
		if(!$d->update('cabin_khoahoc', $data))
			$func->transfer("Cập nhật dữ liệu bị lỗi", "index.php?com=cabin&act=man&p=".$curPage, false);
		$message = "Cập nhật dữ liệu thành công";
	}
	else
	{
		$data['ngaytao'] = time();
		$data['user_tao'] = isset($_SESSION[$login_admin]['username']) ? $_SESSION[$login_admin]['username'] : '';
		$data['hienthi'] = 1;

		if(!$d->insert('cabin_khoahoc', $data))
			$func->transfer("Lưu dữ liệu bị lỗi", "index.php?com=cabin&act=man&p=".$curPage, false);
		$id = (int)$d->getLastInsertId();
		$message = "Lưu dữ liệu thành công";
	}

	if($dtKhoaIds)
		$message .= '<br>'.cabin_dt_sync_message(cabin_dt_sync($id, $dtKhoaIds));
	$func->transfer($message, "index.php?com=cabin&act=man&p=".$curPage);
}

function sync_daotao_cabin()
{
	global $d, $func, $curPage;

	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	cabin_dt_link_ensure_column();
	$item = $id ? $d->rawQueryOne("select id, dt_khoa_ids from #_cabin_khoahoc where id = ? limit 0,1", array($id)) : null;
	if(empty($item['id']))
		$func->transfer("Dữ liệu không có thực", "index.php?com=cabin&act=man&p=".$curPage, false);
	$khoaIds = cabin_dt_decode_ids($item['dt_khoa_ids']);
	if(!$khoaIds)
		$func->transfer("Khóa cabin chưa liên kết khóa đào tạo nào. Bấm sửa khóa để chọn.", "index.php?com=cabin&act=man&p=".$curPage, false);
	$func->transfer(cabin_dt_sync_message(cabin_dt_sync($id, $khoaIds)), "index.php?com=cabin&act=man&p=".$curPage);
}

function delete_item_cabin()
{
	global $d, $func, $curPage;

	$id = (isset($_GET['id'])) ? (int)htmlspecialchars($_GET['id']) : 0;

	if($id)
	{
		$d->rawQuery("delete from #_cabin_khoahoc where id = ?", array($id));
		$d->rawQuery("delete from #_cabin_dangky where id_khoahoc = ?", array($id));
		$func->transfer("Xóa dữ liệu thành công", "index.php?com=cabin&act=man&p=".$curPage);
	}
	elseif(isset($_GET['listid']))
	{
		$listid = explode(",", $_GET['listid']);
		for($i = 0; $i < count($listid); $i++)
		{
			$tid = (int)htmlspecialchars($listid[$i]);
			$d->rawQuery("delete from #_cabin_khoahoc where id = ?", array($tid));
			$d->rawQuery("delete from #_cabin_dangky where id_khoahoc = ?", array($tid));
		}
		$func->transfer("Xóa dữ liệu thành công", "index.php?com=cabin&act=man&p=".$curPage);
	}
	else
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man&p=".$curPage, false);
}

function uploadExcel_cabin()
{
	global $d, $func, $login_admin;

	if(!isset($_FILES['file-excel']) || $_FILES['file-excel']['error'] != 0)
		$func->transfer("Vui lòng chọn file Excel", "index.php?com=cabin&act=upload", false);

	$file = $_FILES['file-excel'];
	$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

	if(!in_array($ext, array('xls', 'xlsx')))
		$func->transfer("Chỉ hỗ trợ file .xls hoặc .xlsx", "index.php?com=cabin&act=upload", false);

	require_once LIBRARIES.'PHPExcel.php';

	$inputFileName = $file['tmp_name'];

	if($ext == 'xlsx')
		$objReader = PHPExcel_IOFactory::createReader('Excel2007');
	else
		$objReader = PHPExcel_IOFactory::createReader('Excel5');

	$objPHPExcel = $objReader->load($inputFileName);
	$sheet = $objPHPExcel->getSheet(0);
	$highestRow = $sheet->getHighestRow();

	$type = 'cabin';
	$imported = 0;
	$skippedNoCourse = 0;
	$createdCourses = array();
	$courseMap = array();
	for($row = 2; $row <= $highestRow; $row++)
	{
		$stt      = trim($sheet->getCell('A'.$row)->getValue());
		$hoTen    = trim($sheet->getCell('B'.$row)->getValue());
		$ngaySinh = trim($sheet->getCell('C'.$row)->getFormattedValue());
		$cccd     = trim($sheet->getCell('D'.$row)->getValue());
		$tenKhoa  = trim($sheet->getCell('E'.$row)->getValue());
		$hang     = trim($sheet->getCell('F'.$row)->getValue());

		$hoTenLower = mb_strtolower($hoTen, 'UTF-8');
		$cccdLower = mb_strtolower($cccd, 'UTF-8');
		$tenKhoaLower = mb_strtolower($tenKhoa, 'UTF-8');
		$isHeaderRow = false;
		if(
			strpos($hoTenLower, 'họ và tên') !== false ||
			strpos($hoTenLower, 'ho va ten') !== false ||
			strpos($cccdLower, 'cccd') !== false ||
			strpos($cccdLower, 'cc/hc') !== false ||
			strpos($tenKhoaLower, 'khóa') !== false ||
			strpos($tenKhoaLower, 'khoa') !== false
		) {
			$isHeaderRow = true;
		}

		$cccdDigits = preg_replace('/\D+/', '', $cccd);

		if($isHeaderRow) continue;
		if(empty($hoTen) || empty($cccd)) continue;
		if(strlen($cccdDigits) < 9) continue;

		$cccd = $cccdDigits;
		if(empty($tenKhoa))
		{
			$skippedNoCourse++;
			continue;
		}

		if(isset($courseMap[$tenKhoa]))
		{
			$id_khoahoc = $courseMap[$tenKhoa];
		}
		else
		{
			$kh = $d->rawQueryOne("select id, ten from #_cabin_khoahoc where ten = ? limit 0,1", array($tenKhoa));
			if(!empty($kh['id']))
			{
				$id_khoahoc = (int)$kh['id'];
			}
			else
			{
				$dataKhoa = array(
					'ten' => $tenKhoa,
					'ngay_batdau' => date('Y-m-d'),
					'ngay_ketthuc' => date('Y-m-d'),
					'suc_chua_ca' => 3,
					'ngaytao' => time(),
					'user_tao' => isset($_SESSION[$login_admin]['username']) ? $_SESSION[$login_admin]['username'] : '',
					'hienthi' => 1
				);

				if(!$d->insert('cabin_khoahoc', $dataKhoa))
					continue;

				$id_khoahoc = (int)$d->getLastInsertId();
				$createdCourses[] = $tenKhoa;
			}

			$courseMap[$tenKhoa] = $id_khoahoc;
		}

		$existing = $d->rawQueryOne(
			"select id from #_product where cccd = ? and type = ? and id_cabin_khoahoc = ? limit 0,1",
			array($cccd, $type, $id_khoahoc)
		);

		$data = array(
			'tenvi'            => $hoTen,
			'tenkhongdauvi'    => $func->changeTitle($hoTen),
			'ngaysinh'         => $ngaySinh,
			'cccd'             => $cccd,
			'hang'             => $hang,
			'type'             => $type,
			'hienthi'          => 1,
			'id_cabin_khoahoc' => $id_khoahoc
		);
		if($existing && $existing['id'])
		{
			$d->where('id', $existing['id']);
			$d->update('product', $data);
		}
		else
		{
			$data['stt'] = (int)$stt;
			$data['ngaytao'] = time();
			$d->insert('product', $data);
		}
		$imported++;
	}

	if($imported == 0)
		$func->transfer("Không có bản ghi nào được import. Vui lòng kiểm tra file (cột B: Họ tên, cột D: CCCD, cột E: Khóa).", "index.php?com=cabin&act=upload", false);

	$message = "Import thành công $imported học viên cabin.";

	if($skippedNoCourse > 0)
		$message .= "<br>Bỏ qua $skippedNoCourse dòng do thiếu tên khóa ở cột E.";

	if(!empty($createdCourses))
	{
		$createdCourses = array_unique($createdCourses);
		$message .= "<br><strong>Cảnh báo:</strong> Đã tự tạo " . count($createdCourses) . " khóa mới: " . implode(', ', $createdCourses) . ".";
		$message .= "<br>Vui lòng vào Danh sách khóa để cập nhật NGÀY BẮT ĐẦU/NGÀY KẾT THÚC chính xác cho các khóa vừa tạo.";
	}

	$func->transfer($message, "index.php?com=cabin&act=upload");
}

function get_data_cabin()
{
	global $d, $func, $curPage, $items_data, $paging_data, $kh_info;

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$where = "";
	$params = array();
	if(isset($_REQUEST['keyword']))
	{
		$keyword = htmlspecialchars($_REQUEST['keyword']);
		$where .= " and (tenvi LIKE ? or cccd LIKE ?)";
		$params[] = "%$keyword%";
		$params[] = "%$keyword%";
	}

	$per_page = 20;
	$startpoint = ($curPage * $per_page) - $per_page;
	$limit = " limit ".$startpoint.",".$per_page;
	$sql = "select * from #_product where id_cabin_khoahoc = ? and type = 'cabin' $where order by stt asc, id desc $limit";
	$items_data = $d->rawQuery($sql, array_merge(array($id_kh), $params));
	$sqlNum = "select count(*) as 'num' from #_product where id_cabin_khoahoc = ? and type = 'cabin' $where";
	$count = $d->rawQueryOne($sqlNum, array_merge(array($id_kh), $params));
	$total = $count['num'];
	$url = "index.php?com=cabin&act=data&id=".$id_kh;
	$paging_data = $func->pagination($total, $per_page, $curPage, $url);
}

function saveData_cabin()
{
	global $d, $func, $curPage;

	if(empty($_POST))
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$id_kh = isset($_POST['id_kh']) ? (int)$_POST['id_kh'] : 0;
	$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
	$redirect = "index.php?com=cabin&act=data&id=".$id_kh."&p=".$curPage;

	if($id_kh <= 0)
		$func->transfer("Không nhận được dữ liệu khóa học", "index.php?com=cabin&act=man", false);

	$kh = $d->rawQueryOne("select id from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh || !$kh['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$tenvi = isset($_POST['data']['tenvi']) ? trim($_POST['data']['tenvi']) : '';
	$ngaysinh = isset($_POST['data']['ngaysinh']) ? trim($_POST['data']['ngaysinh']) : '';
	$cccd = isset($_POST['data']['cccd']) ? preg_replace('/\D+/', '', $_POST['data']['cccd']) : '';
	$hang = isset($_POST['data']['hang']) ? trim($_POST['data']['hang']) : '';
	$hienthi = isset($_POST['data']['hienthi']) ? 1 : 0;

	if($tenvi == '' || $cccd == '')
		$func->transfer("Vui lòng nhập họ tên và CCCD", $redirect, false);

	if(strlen($cccd) < 9)
		$func->transfer("CCCD không hợp lệ", $redirect, false);

	$paramsDup = array($cccd, $id_kh);
	$sqlDup = "select id from #_product where cccd = ? and id_cabin_khoahoc = ? and type = 'cabin'";
	if($id > 0)
	{
		$sqlDup .= " and id <> ?";
		$paramsDup[] = $id;
	}
	$sqlDup .= " limit 0,1";

	$exists = $d->rawQueryOne($sqlDup, $paramsDup);
	if($exists && $exists['id'])
		$func->transfer("CCCD đã tồn tại trong khóa học này", $redirect, false);

	$dataSave = array(
		'tenvi' => $tenvi,
		'tenkhongdauvi' => $func->changeTitle($tenvi),
		'ngaysinh' => $ngaysinh,
		'cccd' => $cccd,
		'hang' => $hang,
		'hienthi' => $hienthi,
		'type' => 'cabin',
		'id_cabin_khoahoc' => $id_kh
	);

	if($id > 0)
	{
		$current = $d->rawQueryOne("select id, cccd from #_product where id = ? and type = 'cabin' limit 0,1", array($id));
		if(!$current || !$current['id'])
			$func->transfer("Học viên không tồn tại", $redirect, false);

		$d->where('id', $id);
		if($d->update('product', $dataSave))
		{
			if((string)$current['cccd'] !== (string)$cccd)
			{
				$d->rawQuery("update #_cabin_dangky set cccd = ? where id_hocvien = ?", array($cccd, $id));
			}
			$func->transfer("Cập nhật học viên thành công", $redirect);
		}
		$func->transfer("Cập nhật học viên thất bại", $redirect, false);
	}

	$dataSave['ngaytao'] = time();
	$dataSave['stt'] = 0;

	if($d->insert('product', $dataSave))
		$func->transfer("Thêm học viên thành công", $redirect);

	$func->transfer("Thêm học viên thất bại", $redirect, false);
}

function deleteData_cabin()
{
	global $d, $func, $curPage;

	$id_kh = isset($_GET['id_kh']) ? (int)$_GET['id_kh'] : 0;
	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$redirect = "index.php?com=cabin&act=data&id=".$id_kh."&p=".$curPage;

	if($id)
	{
		$d->rawQuery("delete from #_product where id = ?", array($id));
		$d->rawQuery("delete from #_cabin_dangky where id_hocvien = ?", array($id));
		$func->transfer("Xóa thành công", $redirect);
	}
	elseif(isset($_GET['listid']))
	{
		$listid = explode(",", $_GET['listid']);
		for($i = 0; $i < count($listid); $i++)
		{
			$tid = (int)htmlspecialchars($listid[$i]);
			$d->rawQuery("delete from #_product where id = ?", array($tid));
			$d->rawQuery("delete from #_cabin_dangky where id_hocvien = ?", array($tid));
		}
		$func->transfer("Xóa thành công", $redirect);
	}
	else
		$func->transfer("Không nhận được dữ liệu", $redirect, false);
}

function deleteAllData_cabin()
{
	global $d, $func;

	$id_kh = isset($_GET['id_kh']) ? (int)$_GET['id_kh'] : 0;

	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$count = $d->rawQueryOne("select count(*) as num from #_product where id_cabin_khoahoc = ? and type = 'cabin'", array($id_kh));
	$total = $count['num'];

	$d->rawQuery("delete from #_product where id_cabin_khoahoc = ? and type = 'cabin'", array($id_kh));
	$d->rawQuery("delete from #_cabin_dangky where id_khoahoc = ?", array($id_kh));
	$func->transfer("Đã xóa toàn bộ $total học viên", "index.php?com=cabin&act=man");
}

function ajaxData_cabin()
{
	global $d;

	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id) { echo '<div class="text-center p-3 text-danger">Không nhận được dữ liệu</div>'; exit(); }

	$items = $d->rawQuery("select * from #_product where id_cabin_khoahoc = ? and type = 'cabin' order by stt asc, id asc", array($id));

	if(empty($items)) { echo '<div class="text-center p-3">Không có dữ liệu</div>'; exit(); }

	$html = '<table class="table table-hover table-sm text-sm mb-0">';
	$html .= '<thead><tr>';
	$html .= '<th class="text-center" width="5%">STT</th>';
	$html .= '<th>Họ tên</th>';
	$html .= '<th>Ngày sinh</th>';
	$html .= '<th>Số CCCD</th>';
	$html .= '<th>Người nộp hồ sơ</th>';
	$html .= '</tr></thead><tbody>';

	foreach($items as $i => $row)
	{
		$html .= '<tr>';
		$html .= '<td class="text-center">'.($i + 1).'</td>';
		$html .= '<td>'.htmlspecialchars($row['tenvi']).'</td>';
		$html .= '<td>'.htmlspecialchars($row['ngaysinh']).'</td>';
		$html .= '<td>'.htmlspecialchars($row['cccd']).'</td>';
		$html .= '<td>'.htmlspecialchars($row['hang']).'</td>';
		$html .= '</tr>';
	}

	$html .= '</tbody></table>';
	echo $html;
	exit();
}

function get_dangky_cabin()
{
	global $d, $func, $curPage, $items_dk, $paging_dk, $kh_info, $ngay_hoc_filter, $ca_filter;

	require_once LIBRARIES.'cabin_config.php';

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$where = "";
	$params = array($id_kh);
	$keyword = '';
	$ngay_hoc_filter = '';
	$ca_filter = 0;
	if(isset($_REQUEST['keyword']) && $_REQUEST['keyword'] != '')
	{
		$keyword = htmlspecialchars($_REQUEST['keyword']);
		$where .= " and (p.tenvi LIKE ? or p.cccd LIKE ?)";
		$params[] = '%'.$keyword.'%';
		$params[] = '%'.$keyword.'%';
	}

	if(isset($_REQUEST['ngay_hoc']) && $_REQUEST['ngay_hoc'] != '')
	{
		$ngay_hoc = htmlspecialchars($_REQUEST['ngay_hoc']);
		if(preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay_hoc))
		{
			$ngay_hoc_filter = $ngay_hoc;
			$where .= " and dk.ngay_hoc = ?";
			$params[] = $ngay_hoc_filter;
		}
	}

	if(isset($_REQUEST['ca']) && $_REQUEST['ca'] !== '')
	{
		$ca = (int)$_REQUEST['ca'];
		if($ca >= 1 && $ca <= 4)
		{
			$ca_filter = $ca;
			$where .= " and dk.ca = ?";
			$params[] = $ca_filter;
		}
	}

	$per_page = 30;
	$startpoint = ($curPage * $per_page) - $per_page;
	$limit = " limit ".$startpoint.",".$per_page;
	$sql = "select dk.*, p.tenvi, p.cccd as hv_cccd, p.hang, p.ngaysinh "
		. "from #_cabin_dangky dk "
		. "left join #_product p on p.id = dk.id_hocvien "
		. "where dk.id_khoahoc = ? $where "
		. "order by dk.ngay_hoc asc, dk.ca asc, p.tenvi asc $limit";
	$items_dk = $d->rawQuery($sql, $params);

	$sqlNum = "select count(*) as 'num' from #_cabin_dangky dk "
		. "left join #_product p on p.id = dk.id_hocvien "
		. "where dk.id_khoahoc = ? $where";
	$count = $d->rawQueryOne($sqlNum, $params);
	$total = $count['num'];
	$url = "index.php?com=cabin&act=dangky&id=".$id_kh;
	if($keyword != '') $url .= '&keyword='.urlencode($keyword);
	if($ngay_hoc_filter != '') $url .= '&ngay_hoc='.urlencode($ngay_hoc_filter);
	if($ca_filter > 0) $url .= '&ca='.$ca_filter;
	$paging_dk = $func->pagination($total, $per_page, $curPage, $url);
}

function get_full_dangky_cabin()
{
	global $d, $func, $kh_info, $slots, $schedule_dates, $schedule_map, $unregistered_students, $capacity_per_slot;

	require_once LIBRARIES.'cabin_config.php';

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$slots = cabin_time_slots();
	$capacity_per_slot = max(1, (int)$kh_info['suc_chua_ca']);

	$schedule_dates = array();
	$tsStart = strtotime($kh_info['ngay_batdau']);
	$tsEnd = strtotime($kh_info['ngay_ketthuc']);
	if($tsStart !== false && $tsEnd !== false)
	{
		for($ts = $tsStart; $ts <= $tsEnd; $ts += 86400)
		{
			$dow = (int)date('N', $ts);
			$allowedCa = cabin_ca_for_dow($dow);
			if(empty($allowedCa)) continue;

			$schedule_dates[] = array(
				'date' => date('Y-m-d', $ts),
				'label' => date('d/m/Y', $ts),
				'dow' => $dow,
				'dow_label' => cabin_dow_label($dow),
				'allowed_ca' => $allowedCa
			);
		}
	}

	$rows = $d->rawQuery(
		"select dk.*, p.tenvi, p.cccd as hv_cccd, p.ngaysinh, p.hang "
		. "from #_cabin_dangky dk "
		. "left join #_product p on p.id = dk.id_hocvien "
		. "where dk.id_khoahoc = ? "
		. "order by dk.ngay_hoc asc, dk.ca asc, p.tenvi asc",
		array($id_kh)
	);

	$schedule_map = array();
	if(!empty($rows))
	{
		foreach($rows as $row)
		{
			$dateKey = $row['ngay_hoc'];
			$caKey = (int)$row['ca'];

			if(!isset($schedule_map[$dateKey])) $schedule_map[$dateKey] = array();
			if(!isset($schedule_map[$dateKey][$caKey])) $schedule_map[$dateKey][$caKey] = array();

			$schedule_map[$dateKey][$caKey][] = $row;
		}
	}

	$unregistered_students = $d->rawQuery(
		"select p.id, p.tenvi, p.cccd, p.ngaysinh, p.hang "
		. "from #_product p "
		. "left join #_cabin_dangky dk on dk.id_hocvien = p.id and dk.id_khoahoc = ? "
		. "where p.id_cabin_khoahoc = ? and p.type = 'cabin' and p.hienthi >= 0 and dk.id is null "
		. "order by p.tenvi asc",
		array($id_kh, $id_kh)
	);
}

function autofill_dangky_cabin()
{
	global $d, $func;

	require_once LIBRARIES.'cabin_config.php';

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$unregistered = $d->rawQuery(
		"select p.id, p.cccd "
		. "from #_product p "
		. "left join #_cabin_dangky dk on dk.id_hocvien = p.id and dk.id_khoahoc = ? "
		. "where p.id_cabin_khoahoc = ? and p.type = 'cabin' and p.hienthi >= 0 and dk.id is null "
		. "order by p.stt asc, p.id asc",
		array($id_kh, $id_kh)
	);

	if(empty($unregistered))
		$func->transfer("Không có học viên nào chưa đăng ký", "index.php?com=cabin&act=full_dangky&id=".$id_kh, false);

	$capacity = max(1, (int)$kh_info['suc_chua_ca']);
	$counts = $d->rawQuery(
		"select ngay_hoc, ca, count(*) as total from #_cabin_dangky where id_khoahoc = ? group by ngay_hoc, ca",
		array($id_kh)
	);
	$slotCounts = array();
	if(!empty($counts))
	{
		foreach($counts as $row)
		{
			$key = $row['ngay_hoc'].'|'.(int)$row['ca'];
			$slotCounts[$key] = (int)$row['total'];
		}
	}

	$availableSlots = array();
	$tsStart = strtotime($kh_info['ngay_batdau']);
	$tsEnd = strtotime($kh_info['ngay_ketthuc']);

	if($tsStart === false || $tsEnd === false || $tsStart > $tsEnd)
		$func->transfer("Khoảng ngày khóa học không hợp lệ", "index.php?com=cabin&act=full_dangky&id=".$id_kh, false);

	for($ts = $tsStart; $ts <= $tsEnd; $ts += 86400)
	{
		$ngayHoc = date('Y-m-d', $ts);
		if(cabin_is_holiday($kh_info, $ngayHoc)) continue;
		$allowedCa = cabin_ca_for_dow((int)date('N', $ts));
		if(empty($allowedCa)) continue;

		foreach($allowedCa as $ca)
		{
			$key = $ngayHoc.'|'.$ca;
			$used = isset($slotCounts[$key]) ? (int)$slotCounts[$key] : 0;
			$remain = $capacity - $used;
			if($remain <= 0) continue;

			for($i = 0; $i < $remain; $i++)
			{
				$availableSlots[] = array('ngay_hoc' => $ngayHoc, 'ca' => (int)$ca);
			}
		}
	}

	if(empty($availableSlots))
		$func->transfer("Không còn ca trống để tự động xếp lịch", "index.php?com=cabin&act=full_dangky&id=".$id_kh, false);

	$inserted = 0;
	$maxAssign = min(count($unregistered), count($availableSlots));

	for($i = 0; $i < $maxAssign; $i++)
	{
		$hv = $unregistered[$i];
		$slot = $availableSlots[$i];
		$slotTimes = cabin_slot_times((int)$slot['ca']);
		if(empty($slotTimes)) continue;

		$dataSave = array(
			'id_khoahoc' => $id_kh,
			'id_hocvien' => (int)$hv['id'],
			'cccd' => (string)$hv['cccd'],
			'ngay_hoc' => $slot['ngay_hoc'],
			'ca' => (int)$slot['ca'],
			'gio_b_d' => $slotTimes['gio_b_d'],
			'gio_kt' => $slotTimes['gio_kt'],
			'trang_thai' => 1,
			'ngaytao' => time()
		);

		if($d->insert('cabin_dangky', $dataSave))
		{
			$inserted++;
		}
	}

	if($inserted <= 0)
		$func->transfer("Tự động xếp lịch thất bại", "index.php?com=cabin&act=full_dangky&id=".$id_kh, false);

	$remaining = count($unregistered) - $inserted;
	if($remaining > 0)
		$func->transfer("Đã tự động xếp $inserted học viên. Còn $remaining học viên chưa được xếp do hết ca trống.", "index.php?com=cabin&act=full_dangky&id=".$id_kh);

	$func->transfer("Đã tự động xếp lịch thành công cho $inserted học viên", "index.php?com=cabin&act=full_dangky&id=".$id_kh);
}

function add_dangky_cabin()
{
	global $d, $func, $kh_info, $hocvien_list, $slots;

	require_once LIBRARIES.'cabin_config.php';

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$hocvien_list = $d->rawQuery(
		"select id, tenvi, cccd from #_product where id_cabin_khoahoc = ? and type = 'cabin' and hienthi >= 0 order by tenvi asc",
		array($id_kh)
	);

	$slots = cabin_time_slots();
}

function edit_dangky_cabin()
{
	global $d, $func, $curPage, $item_dk, $kh_info, $hocvien_list, $slots;

	require_once LIBRARIES.'cabin_config.php';

	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$item_dk = $d->rawQueryOne("select * from #_cabin_dangky where id = ? limit 0,1", array($id));
	if(!$item_dk || !$item_dk['id'])
		$func->transfer("Đăng ký này không tồn tại", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array((int)$item_dk['id_khoahoc']));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	$hocvien_list = $d->rawQuery(
		"select id, tenvi, cccd from #_product where id_cabin_khoahoc = ? and type = 'cabin' and hienthi >= 0 order by tenvi asc",
		array((int)$kh_info['id'])
	);

	$slots = cabin_time_slots();

	if(!$hocvien_list)
		$func->transfer("Khóa học chưa có học viên", "index.php?com=cabin&act=dangky&id=".(int)$kh_info['id']."&p=".$curPage, false);
}

function save_dangky_cabin()
{
	global $d, $func, $curPage;

	require_once LIBRARIES.'cabin_config.php';

	if(empty($_POST))
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
	$data = isset($_POST['data']) ? $_POST['data'] : array();

	$id_khoahoc = isset($data['id_khoahoc']) ? (int)$data['id_khoahoc'] : 0;
	$id_hocvien = isset($data['id_hocvien']) ? (int)$data['id_hocvien'] : 0;
	$ngay_hoc = isset($data['ngay_hoc']) ? trim($data['ngay_hoc']) : '';
	$ca = isset($data['ca']) ? (int)$data['ca'] : 0;

	if($ngay_hoc != '' && preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $ngay_hoc))
	{
		list($dNgay, $mNgay, $yNgay) = explode('/', $ngay_hoc);
		$ngay_hoc = $yNgay.'-'.$mNgay.'-'.$dNgay;
	}

	if($id > 0)
	{
		$current = $d->rawQueryOne("select * from #_cabin_dangky where id = ? limit 0,1", array($id));
		if(!$current || !$current['id'])
			$func->transfer("Đăng ký này không tồn tại", "index.php?com=cabin&act=man", false);

		if($id_khoahoc <= 0) $id_khoahoc = (int)$current['id_khoahoc'];
	}

	$return_act = isset($_POST['return_act']) ? trim($_POST['return_act']) : '';
	if(!in_array($return_act, array('dangky', 'full_dangky'))) $return_act = 'dangky';

	$redirectList = "index.php?com=cabin&act=".$return_act."&id=".$id_khoahoc."&p=".$curPage;
	$redirectForm = ($id > 0)
		? "index.php?com=cabin&act=edit_dangky&id=".$id."&return_act=".$return_act."&p=".$curPage
		: "index.php?com=cabin&act=add_dangky&id=".$id_khoahoc."&return_act=".$return_act."&p=".$curPage;

	if($id_khoahoc <= 0)
		$func->transfer("Không nhận được dữ liệu khóa học", "index.php?com=cabin&act=man", false);

	$kh_info = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_khoahoc));
	if(!$kh_info || !$kh_info['id'])
		$func->transfer("Khóa học cabin không tồn tại", "index.php?com=cabin&act=man", false);

	if($id_hocvien <= 0 || $ngay_hoc == '' || $ca <= 0)
		$func->transfer("Vui lòng nhập đầy đủ thông tin", $redirectForm, false);

	if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngay_hoc) || !cabin_is_valid_slot($ngay_hoc, $ca))
		$func->transfer("Ngày học hoặc ca học không hợp lệ", $redirectForm, false);

	if($ngay_hoc < $kh_info['ngay_batdau'] || $ngay_hoc > $kh_info['ngay_ketthuc'])
		$func->transfer("Ngày học phải nằm trong thời gian khóa", $redirectForm, false);
	if(cabin_is_holiday($kh_info, $ngay_hoc))
		$func->transfer('Ngày này là ngày nghỉ, không nhận đăng ký cabin.', $redirectForm, false);

	$slotTimes = cabin_slot_times($ca);
	if(empty($slotTimes))
		$func->transfer("Không tìm thấy cấu hình ca học", $redirectForm, false);

	$hocvien = $d->rawQueryOne(
		"select id, cccd from #_product where id = ? and id_cabin_khoahoc = ? and type = 'cabin' and hienthi >= 0 limit 0,1",
		array($id_hocvien, $id_khoahoc)
	);
	if(!$hocvien || !$hocvien['id'])
		$func->transfer("Học viên không thuộc khóa học đã chọn", $redirectForm, false);

	$paramsDuplicate = array($id_khoahoc, $id_hocvien, $ngay_hoc, $ca);
	$sqlDuplicate = "select id from #_cabin_dangky where id_khoahoc = ? and id_hocvien = ? and ngay_hoc = ? and ca = ?";
	if($id > 0)
	{
		$sqlDuplicate .= " and id <> ?";
		$paramsDuplicate[] = $id;
	}
	$sqlDuplicate .= " limit 0,1";

	$exists = $d->rawQueryOne($sqlDuplicate, $paramsDuplicate);
	if($exists && $exists['id'])
		$func->transfer("Lịch này đã tồn tại cho học viên", $redirectForm, false);

	$capacity = max(1, (int)$kh_info['suc_chua_ca']);
	$paramsCapacity = array($ngay_hoc, $ca);
	$sqlCapacity = "select count(*) as total from #_cabin_dangky where ngay_hoc = ? and ca = ?";
	if($id > 0)
	{
		$sqlCapacity .= " and id <> ?";
		$paramsCapacity[] = $id;
	}
	$slotCount = $d->rawQueryOne($sqlCapacity, $paramsCapacity);
	if((int)$slotCount['total'] >= $capacity)
		$func->transfer("Ca học đã đủ sức chứa", $redirectForm, false);

	$dataSave = array(
		'id_khoahoc' => $id_khoahoc,
		'id_hocvien' => $id_hocvien,
		'cccd' => (string)$hocvien['cccd'],
		'ngay_hoc' => $ngay_hoc,
		'ca' => $ca,
		'gio_b_d' => $slotTimes['gio_b_d'],
		'gio_kt' => $slotTimes['gio_kt'],
		'trang_thai' => 1
	);

	if($id > 0)
	{
		$d->where('id', $id);
		if($d->update('cabin_dangky', $dataSave)) $func->transfer("Cập nhật đăng ký thành công", $redirectList);
		else $func->transfer("Cập nhật đăng ký thất bại", $redirectForm, false);
	}
	else
	{
		$dataSave['ngaytao'] = time();
		if($d->insert('cabin_dangky', $dataSave)) $func->transfer("Thêm đăng ký thành công", $redirectList);
		else $func->transfer("Thêm đăng ký thất bại", $redirectForm, false);
	}
}

function delete_dangky_cabin()
{
	global $d, $func, $curPage;

	$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id)
		$func->transfer("Không nhận được dữ liệu", "index.php?com=cabin&act=man", false);

	$item = $d->rawQueryOne("select id, id_khoahoc from #_cabin_dangky where id = ? limit 0,1", array($id));
	if(!$item || !$item['id'])
		$func->transfer("Đăng ký này không tồn tại", "index.php?com=cabin&act=man", false);

	$return_act = isset($_GET['return_act']) ? trim($_GET['return_act']) : '';
	if(!in_array($return_act, array('dangky', 'full_dangky'))) $return_act = 'dangky';

	$d->rawQuery("delete from #_cabin_dangky where id = ?", array($id));
	$func->transfer("Xóa đăng ký thành công", "index.php?com=cabin&act=".$return_act."&id=".(int)$item['id_khoahoc']."&p=".$curPage);
}

function exportExcel_cabin()
{
	global $d;

	require_once LIBRARIES.'cabin_config.php';

	$id_kh = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	if(!$id_kh) die("Không nhận được dữ liệu");
	$mode = isset($_GET['mode']) ? trim($_GET['mode']) : '';

	$kh = $d->rawQueryOne("select * from #_cabin_khoahoc where id = ? limit 0,1", array($id_kh));
	if(!$kh || !$kh['id']) die("Khóa học cabin không tồn tại");

	if($mode === 'fullall')
	{
		$rows = $d->rawQuery(
			"select p.id as id_hocvien, p.tenvi, p.cccd as hv_cccd, p.hang, dk.id as id_dangky, dk.ngay_hoc, dk.ca, dk.gio_b_d, dk.gio_kt "
			. "from #_product p "
			. "left join #_cabin_dangky dk on dk.id_hocvien = p.id and dk.id_khoahoc = ? "
			. "where p.id_cabin_khoahoc = ? and p.type = 'cabin' and p.hienthi >= 0 "
			. "order by p.tenvi asc, dk.ngay_hoc asc, dk.ca asc",
			array($id_kh, $id_kh)
		);
	}
	else
	{
		$rows = $d->rawQuery(
			"select dk.*, p.tenvi, p.cccd as hv_cccd, p.hang "
			. "from #_cabin_dangky dk "
			. "left join #_product p on p.id = dk.id_hocvien "
			. "where dk.id_khoahoc = ? "
			. "order by dk.ngay_hoc asc, dk.ca asc, p.tenvi asc",
			array($id_kh)
		);
	}

	require_once LIBRARIES.'PHPExcel.php';

	$objPHPExcel = new PHPExcel();
	$sheet = $objPHPExcel->getActiveSheet();
	$sheet->setTitle('Đăng ký cabin');

	$headers = array('STT', 'Họ tên', 'CCCD', 'Người nộp hồ sơ', 'Trạng thái đăng ký', 'Ngày học', 'Ca', 'Giờ');
	$col = 'A';
	foreach($headers as $h)
	{
		$sheet->setCellValue($col.'1', $h);
		$sheet->getStyle($col.'1')->getFont()->setBold(true);
		$col++;
	}

	$slots = cabin_time_slots();
	$r = 2;
	$stt = 1;
	foreach($rows as $row)
	{
		$ca = (int)$row['ca'];
		$hasDangKy = !empty($row['ngay_hoc']) && $ca > 0;
		$caLabel = '';
		$gio = '';
		$ngay = '';
		if($hasDangKy)
		{
			$caLabel = isset($slots[$ca]) ? $slots[$ca]['label'] : ('Ca '.$ca);
			$gio = trim($row['gio_b_d']).' - '.trim($row['gio_kt']);
			$ngay = $row['ngay_hoc'] ? date('d/m/Y', strtotime($row['ngay_hoc'])) : '';
		}
		$trangThai = $hasDangKy ? 'Đã đăng ký' : 'Chưa đăng ký';

		$sheet->setCellValueExplicit('A'.$r, $stt, PHPExcel_Cell_DataType::TYPE_NUMERIC);
		$sheet->setCellValue('B'.$r, $row['tenvi']);
		$sheet->setCellValueExplicit('C'.$r, $row['hv_cccd'], PHPExcel_Cell_DataType::TYPE_STRING);
		$sheet->setCellValue('D'.$r, $row['hang']);
		$sheet->setCellValue('E'.$r, $trangThai);
		$sheet->setCellValue('F'.$r, $ngay);
		$sheet->setCellValue('G'.$r, $caLabel);
		$sheet->setCellValue('H'.$r, $gio);
		$r++;
		$stt++;
	}

	foreach(range('A', 'H') as $c)
		$sheet->getColumnDimension($c)->setAutoSize(true);

	$filename = 'dangky-cabin-'.$id_kh.'-'.date('Ymd_His').'.xlsx';

	if(ob_get_length()) ob_end_clean();
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="'.$filename.'"');
	header('Cache-Control: max-age=0');

	$writer = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$writer->save('php://output');
	exit();
}
