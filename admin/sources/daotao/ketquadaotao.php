<?php
if(!defined('SOURCES')) die("Error");

/* ============================================================
 * Mô đun Thông tin kết quả đào tạo.
 * Kết hợp dữ liệu đào tạo (Thực hành hình giờ/km, DAT giờ/km)
 * với kết quả kỳ kiểm tra (điểm LT, MP, Hình, Đường, Chữ chi).
 * ============================================================ */

/* Lấy kết quả kỳ kiểm tra mới nhất (có kết quả) của 1 CCCD. */
function dt_ketqua_latest_exam($cccd)
{
	global $d;
	return $d->rawQueryOne("select h.*, ky.ngay_kt, ky.ten as ten_ky from #_dt_ky_thi_hv h left join #_dt_ky_thi ky on ky.id = h.id_ky where h.cccd = ? and h.co_ket_qua = 1 order by ky.ngay_kt desc, h.id desc limit 0,1", array($cccd));
}

function dt_ketqua_filters()
{
	return array(
		'id_ky' => isset($_REQUEST['id_ky']) ? (int)$_REQUEST['id_ky'] : 0,
		'id_khoa' => isset($_REQUEST['id_khoa']) ? (int)$_REQUEST['id_khoa'] : 0,
		'cccd' => isset($_REQUEST['cccd']) ? dt_normalize_cccd($_REQUEST['cccd']) : '',
		'hoten' => isset($_REQUEST['hoten']) ? trim($_REQUEST['hoten']) : '',
		'ma_khoa' => isset($_REQUEST['ma_khoa']) ? trim($_REQUEST['ma_khoa']) : '',
	);
}

/* Học viên của một ngày kiểm tra (kỳ) theo bộ lọc. */
function dt_ketqua_ky_rows($f)
{
	global $d;
	$where = "e.id_ky = ?"; $params = array($f['id_ky']);
	if($f['id_khoa']) { $where .= " and e.id_khoa = ?"; $params[] = $f['id_khoa']; }
	if($f['cccd'] !== '') { $where .= " and e.cccd like ?"; $params[] = '%'.$f['cccd'].'%'; }
	if($f['hoten'] !== '') { $where .= " and e.hoten like ?"; $params[] = '%'.$f['hoten'].'%'; }
	if($f['ma_khoa'] !== '') { $where .= " and e.ma_khoa like ?"; $params[] = '%'.$f['ma_khoa'].'%'; }
	return $d->rawQuery("select e.* from #_dt_ky_thi_hv e where $where order by substring_index(e.hoten, ' ', -1) asc, e.hoten asc", $params);
}

/* Lấy danh sách học viên theo bộ lọc, gắn dữ liệu đào tạo + kết quả kiểm tra. */
function dt_ketqua_rows($f, $limit = 1000, &$matched = null)
{
	global $d;
	if($f['id_ky'])
	{
		$out = array();
		$rows = dt_ketqua_ky_rows($f);
		$kyInfo = $d->rawQueryOne("select ngay_kt from #_dt_ky_thi where id = ? limit 0,1", array($f['id_ky']));
		$matched = count($rows);
		foreach($rows as $i => $r)
		{
			if($limit > 0 && $i >= $limit) break;
			$sys = dt_kythi_sys_hocvien($r['cccd'], (int)$r['id_khoa']);
			$id = dt_kythi_identity($sys, array(), $r);
			if($sys) $sum = dt_student_summary($sys);
			else
			{
				$snap = json_decode((string)($r['dl_daotao'] ?? ''), true);
				if(!is_array($snap)) $snap = array();
				$sum = array('hinh' => array('gio' => $snap['gio_h'] ?? '', 'km' => $snap['km_h'] ?? ''), 'dat' => array('agg' => array('a' => $snap['gio_d'] ?? '', 'e' => $snap['km_d'] ?? '')));
			}
			$hv = array('hoten' => $id['hoten'], 'cccd' => $r['cccd'], 'hang' => $id['hang'], 'ma_khoa' => $id['ma_khoa'], 'ten_khoa' => $id['ten_khoa'], 'gv_hoten' => $id['giaovien']);
			$out[] = array('hv' => $hv, 'sum' => $sum, 'exam' => (int)$r['co_ket_qua'] === 1 ? array_merge($r, array('ngay_kt' => $kyInfo['ngay_kt'] ?? '')) : null);
		}
		return $out;
	}
	$where = "1"; $params = array();
	if($f['id_khoa']) { $where .= " and h.id_khoa = ?"; $params[] = $f['id_khoa']; }
	if($f['cccd'] !== '') { $where .= " and h.cccd like ?"; $params[] = '%'.$f['cccd'].'%'; }
	if($f['hoten'] !== '') { $where .= " and h.hoten like ?"; $params[] = '%'.$f['hoten'].'%'; }
	if($f['ma_khoa'] !== '') { $where .= " and k.ma_khoa like ?"; $params[] = '%'.$f['ma_khoa'].'%'; }

	$count = $d->rawQueryOne("select count(*) as c from #_dt_hocvien h left join #_dt_khoa k on k.id = h.id_khoa where $where", $params);
	$matched = (int)($count['c'] ?? 0);
	$limitSql = (int)$limit > 0 ? ' limit 0,'.(int)$limit : '';
	$hvs = $d->rawQuery("select h.*, k.ma_khoa, k.ten_khoa from #_dt_hocvien h left join #_dt_khoa k on k.id = h.id_khoa where $where order by substring_index(h.hoten, ' ', -1) asc, h.hoten asc".$limitSql, $params);
	$out = array();
	foreach($hvs as $hv)
	{
		$s = dt_student_summary($hv);
		$ex = dt_ketqua_latest_exam($hv['cccd']);
		$out[] = array('hv' => $hv, 'sum' => $s, 'exam' => $ex);
	}
	return $out;
}

function dt_ketqua_list()
{
	global $d, $items, $ds_khoa, $ds_ky, $filters, $total_items, $ketqua_matched;
	$ds_khoa = dt_khoa_options();
	$ds_ky = $d->rawQuery("select ky.id, ky.ten, ky.ngay_kt, (select count(*) from #_dt_ky_thi_hv h where h.id_ky = ky.id) as so_hv from #_dt_ky_thi ky order by ky.ngay_kt desc, ky.id desc");
	$filters = dt_ketqua_filters();
	$has = ($filters['id_ky'] || $filters['id_khoa'] || $filters['cccd'] !== '' || $filters['hoten'] !== '' || $filters['ma_khoa'] !== '');
	$ketqua_matched = 0;
	$items = $has ? dt_ketqua_rows($filters, 1000, $ketqua_matched) : array();
	$total_items = $has ? $ketqua_matched : 0;
}

/* Xuất Excel kết quả đào tạo (đào tạo + kết quả kiểm tra).
 * Khi chọn ngày kiểm tra: xuất đúng mẫu TTSH như "Xuất kết quả kiểm tra" của kỳ. */
function dt_ketqua_export()
{
	global $func;
	$f = dt_ketqua_filters();
	if($f['id_ky'])
	{
		$ky = dt_kythi_load($f['id_ky']);
		dt_kythi_ttsh_output($ky, dt_ketqua_ky_rows($f));
	}
	$rows = dt_ketqua_rows($f, 0);

	$headers = array('STT','Mã HV','Họ và tên','Năm sinh','CCCD','Hạng','Mã khóa','Tên khóa','Giáo viên',
		'Hình (giờ)','Hình (km)','DAT (giờ)','DAT (km)',
		'Ngày KT','Điểm LT','LT','Điểm MP','Điểm Hình','Hình','Điểm Đường','Đường','Chữ chi','Điểm Chữ chi','Kết luận');
	$out = array(); $stt = 1;
	foreach($rows as $it)
	{
		$hv = $it['hv']; $s = $it['sum']; $ex = $it['exam']; $agg = $s['dat']['agg'];
		$out[] = array($stt++, $hv['ma_hv'], $hv['hoten'], isset($hv['ngaysinh']) ? $hv['ngaysinh'] : '', $hv['cccd'], $hv['hang'],
			isset($hv['ma_khoa']) ? $hv['ma_khoa'] : '', isset($hv['ten_khoa']) ? $hv['ten_khoa'] : '', isset($hv['gv_hoten']) ? $hv['gv_hoten'] : '',
			$s['hinh']['gio'], $s['hinh']['km'], $agg['a'], $agg['e'],
			$ex ? $ex['ngay_kt'] : '', $ex ? $ex['diem_lt'] : '', $ex ? $ex['lt'] : '', $ex ? (isset($ex['diem_mp']) ? $ex['diem_mp'] : '') : '',
			$ex ? $ex['diem_hinh'] : '', $ex ? $ex['hinh'] : '', $ex ? $ex['diem_duong'] : '', $ex ? $ex['duong'] : '', $ex ? $ex['chu_chi'] : '', $ex ? $ex['diem_chu_chi'] : '', $ex ? $ex['ket_luan'] : '');
	}
	dt_xlsx_simple('Ket qua dao tao', 'ket-qua-dao-tao-'.date('Ymd_His').'.xlsx', $headers, $out, array(1, 4));
}

/* Ngày kiểm tra ghi ở phần đầu file ("ĐỦ ĐIỀU KIỆN KIỂM TRA NGÀY dd/mm/yyyy"), dạng Y-m-d. */
function dt_ketqua_header_date($sheet, $headerRow, $highestCol)
{
	for($r = 1; $r < $headerRow; $r++)
	{
		for($c = 0; $c <= $highestCol; $c++)
		{
			$text = trim((string)$sheet->getCellByColumnAndRow($c, $r)->getValue());
			if($text !== '' && strpos(dt_norm_header($text), 'ngay') !== false && preg_match('/\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{4}/', $text, $m))
			{
				$date = dt_parse_date($m[0]);
				if($date) return $date;
			}
		}
	}
	return null;
}

/* Kỳ kiểm tra theo ngày: dùng kỳ có sẵn hoặc tạo mới. */
function dt_ketqua_ky_by_date($date, &$created)
{
	global $d;
	$ky = $d->rawQueryOne("select id from #_dt_ky_thi where ngay_kt = ? order by id asc limit 0,1", array($date));
	if($ky) return (int)$ky['id'];
	$id = $d->insert('dt_ky_thi', array('ten' => 'Kiểm tra ngày '.date('d/m/Y', strtotime($date)), 'ngay_kt' => $date, 'user_tao' => dt_username(), 'ngaytao' => time()));
	if(!$id) throw new RuntimeException('Không thể tạo kỳ kiểm tra.');
	$created++;
	return (int)$id;
}

/* Import kết quả kiểm tra theo file mẫu: ngày kiểm tra lấy từ ô "Ngày kiểm tra", tiêu đề file hoặc kỳ đã chọn;
 * hạng/khóa/giáo viên tự lấy từ hệ thống theo CCCD. */
function dt_ketqua_import()
{
	global $d, $func;
	$back = "index.php?com=daotao&act=ketquaImport";
	$fixedKy = isset($_POST['id_ky']) ? (int)$_POST['id_ky'] : 0;
	if($fixedKy && !$d->rawQueryOne("select id from #_dt_ky_thi where id = ? limit 0,1", array($fixedKy)))
		dt_import_notice("Ngày kiểm tra đã chọn không tồn tại", $back, false);
	if(!isset($_FILES['file-excel']) || $_FILES['file-excel']['error'] != 0)
		dt_import_notice("Vui lòng chọn file Excel", $back, false);
	$file = $_FILES['file-excel'];
	$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
	list($sheet, $highestRow, $highestCol) = dt_open_upload_sheet($file, $ext, $back);

	list($headerRow, $map, $score) = dt_find_header_row($sheet, $highestRow, $highestCol, dt_kythi_import_aliases(), array('cccd' => array('cccd','cmt'), 'hoten' => array('hovaten'), 'giaovien' => array('giaovien')));
	if($score <= 0 || !isset($map['cccd']) || !isset($map['hoten']))
		dt_import_notice("Không nhận diện được cột 'Họ và tên' và 'CCCD' trong file.", $back, false);

	$defaultDate = $fixedKy ? null : (dt_parse_date($_POST['ngay_kt'] ?? '') ?: dt_ketqua_header_date($sheet, $headerRow, $highestCol));
	$progressInFile = array_values(array_filter(dt_kythi_progress_fields(), function($f) use ($map) { return isset($map[$f]); }));

	$pending = array(); $seen = array();
	for($r = $headerRow + 1; $r <= $highestRow; $r++)
	{
		$row = dt_read_row($sheet, $r, $highestCol);
		$cccd = dt_normalize_cccd(dt_val($row, $map, 'cccd'));
		if(strlen($cccd) < 9)
		{
			if(dt_val($row, $map, 'hoten') !== '' || $cccd !== '') dt_import_notice("Dòng $r thiếu hoặc sai CCCD. Chưa lưu dòng nào.", $back, false);
			continue;
		}
		$date = null;
		if(!$fixedKy)
		{
			$rawDate = isset($map['ngay_kt']) ? dt_kythi_cell_date(dt_val($row, $map, 'ngay_kt')) : '';
			// Ô ngày không phải ngày hợp lệ (vd. ghi chú "KT Lý thuyết") thì dùng ngày chung của file.
			$date = ($rawDate !== '' ? dt_parse_date($rawDate) : null) ?: $defaultDate;
			if(!$date) dt_import_notice("Dòng $r chưa xác định được ngày kiểm tra. Chọn ngày kiểm tra bên dưới hoặc thêm cột 'Ngày kiểm tra'. Chưa lưu dòng nào.", $back, false);
		}
		$key = ($fixedKy ?: $date).'|'.$cccd;
		if(isset($seen[$key])) dt_import_notice("Dòng $r trùng CCCD $cccd trong cùng ngày kiểm tra. Chưa lưu dòng nào.", $back, false);
		$seen[$key] = true;
		$pending[] = array('row' => $row, 'cccd' => $cccd, 'date' => $date);
	}
	if(!$pending) dt_import_notice('File không có học viên hợp lệ.', $back, false);
	if(!dt_backup_tables(array('dt_ky_thi', 'dt_ky_thi_hv'), 'imp_ketqua')) dt_import_notice('Không thể sao lưu. Chưa lưu dòng nào.', $back, false);

	$ok = 0; $moi = 0; $coKq = 0; $kyTao = 0; $ngoaiHeThong = 0; $kyIds = array();
	$d->startTransaction();
	try
	{
		foreach($pending as $p)
		{
			$idKy = $fixedKy ?: dt_ketqua_ky_by_date($p['date'], $kyTao);
			$kyIds[$idKy] = true;
			list($isNew, $hasResult) = dt_kythi_upsert_result_row($idKy, $p['row'], $map, $p['cccd'], $progressInFile);
			if($isNew) $moi++; else $ok++;
			if($hasResult) $coKq++;
			if(!dt_kythi_sys_hocvien($p['cccd'])) $ngoaiHeThong++;
		}
		if($d->transactionFailed()) throw new RuntimeException('Lỗi ghi dữ liệu.');
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất import.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		dt_import_notice('Import thất bại; đã hoàn tác toàn bộ file, chưa lưu dòng nào. Vui lòng kiểm tra dữ liệu rồi thử lại.', $back, false);
	}
	dt_audit('import', 'ky_thi_hv', $ok + $moi, 'ketqua '.$file['name']);
	dt_log_import('ky_thi', $file['name'], $ok + $moi, 0);
	$target = count($kyIds) === 1 ? "index.php?com=daotao&act=ketquadaotao&id_ky=".key($kyIds) : "index.php?com=daotao&act=ketquadaotao";
	dt_import_notice("Import kết quả: cập nhật $ok, thêm mới $moi học viên ($coKq dòng có điểm/kết quả) vào ".count($kyIds)." ngày kiểm tra".($kyTao ? " (tạo mới $kyTao)" : '').".".($ngoaiHeThong ? " $ngoaiHeThong học viên chưa có trong hệ thống Đào tạo (dùng thông tin trong file)." : ''), $target, true);
}
