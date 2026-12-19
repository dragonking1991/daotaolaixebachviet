<?php
if(!defined('SOURCES')) die("Error");

/* Xuất Excel tạm ứng / thanh toán theo mẫu của Trung tâm (nhóm theo giáo viên, có tổng cộng, bằng chữ, chữ ký). */

function dt_finance_mau_date($value)
{
	$value = trim((string)$value);
	if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return '';
	return $value;
}

/* Gộp các dòng giao dịch của khóa thành 1 dòng / học viên với các cột số theo mẫu. */
function dt_finance_mau_rows($kind, $course, $from, $to, $config)
{
	global $d;
	$sql = "select f.id as fid, f.so_tien as f_so_tien, f.gia_xang as f_xang, f.gia_dau as f_dau, f.chi_tiet as f_ct, f.ngay as f_ngay,
		h.*, coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten, k.he_daotao as he_khoa, k.ma_khoa as k_ma, k.ten_khoa as k_ten
		from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien inner join #_dt_khoa k on k.id=h.id_khoa
		where f.loai=? and h.id_khoa=?";
	$params = array($kind, $course);
	if($from !== '') { $sql .= ' and f.ngay>=?'; $params[] = $from; }
	if($to !== '') { $sql .= ' and f.ngay<=?'; $params[] = $to; }
	$sql .= ' order by f.ngay asc, f.id asc';
	$entries = (array)$d->rawQuery($sql, $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được dữ liệu xuất Excel.');

	$students = array();
	foreach($entries as $e)
	{
		$id = (int)$e['id'];
		if(!isset($students[$id])) $students[$id] = array('student' => $e, 'sum' => 0, 'xang' => 0, 'dau' => 0, 'ct' => '', 'nhap_tay' => 0);
		$students[$id]['sum'] += (int)$e['f_so_tien'];
		if((float)$e['f_xang'] > 0) $students[$id]['xang'] = (float)$e['f_xang'];
		if((float)$e['f_dau'] > 0) $students[$id]['dau'] = (float)$e['f_dau'];
		if($e['f_ct'] !== null && $e['f_ct'] !== '') $students[$id]['ct'] = $e['f_ct'];
	}

	$zero = array('hinh' => 0, 'san' => 0, 'td' => 0, 'nl_hinh' => 0, 'nl_san' => 0, 'nl_td' => 0, 'kh' => 0, 'santho' => 0, 'khac' => 0);
	$rows = array();
	foreach($students as $item)
	{
		$s = $item['student'];
		$group = dt_tc_group($s);
		$v = $zero; $note = ''; $calc = null;
		$khoan = dt_finance_is_khoan($s);
		if($kind === 'thanh_toan') $calc = json_decode($item['ct'], true);
		elseif($khoan) $note = 'Khoán '.dt_finance_khoan_label($s);
		else
		{
			try { $calc = dt_tc_calc($s, array(), $config, array('gia_xang' => $item['xang'], 'gia_dau' => $item['dau']), 0); }
			catch(Exception $ignore) { $calc = null; $note = 'Hạng chưa có công thức'; }
		}
		$tru = 0; $nhapTay = false;
		if(is_array($calc))
		{
			foreach((array)($calc['lines'] ?? array()) as $line)
			{
				$type = $line['loai'] ?? '';
				if($type === '')
				{
					$text = (string)$line['noi_dung'];
					if(strpos($text, 'Học hình') === 0) $type = 'hinh';
					elseif(strpos($text, 'Học đường số tự động') === 0) $type = 'td';
					elseif(strpos($text, 'Học đường') === 0) $type = 'san';
					elseif(strpos($text, 'Khấu hao') === 0) $type = 'khau_hao';
					elseif(strpos($text, 'Tiền sân thô') === 0) $type = 'san_tho';
					elseif(strpos($text, 'Lương cố định') === 0) $type = 'bt';
					else $type = 'khac';
				}
				$salary = (float)$line['luong']; $fuel = (float)$line['nhien_lieu'];
				if($type === 'hinh') { $v['hinh'] += $salary; $v['nl_hinh'] += $fuel; }
				elseif($type === 'san' || $type === 'bt') { $v['san'] += $salary; $v['nl_san'] += $fuel; }
				elseif($type === 'td') { $v['td'] += $salary; $v['nl_td'] += $fuel; }
				elseif($type === 'khau_hao') $v['kh'] += $salary;
				elseif($type === 'san_tho') $v['santho'] += $salary;
				else $v['khac'] += $salary;
			}
			$tru = (float)($calc['tam_ung_tru'] ?? 0);
			$nhapTay = !empty($calc['nhap_tay']);
			if(!empty($calc['xe']) && $kind === 'thanh_toan' && $v['nl_san'] + $v['nl_td'] > 0) $note = 'Xe '.(int)$calc['xe'].' chỗ';
			if($kind === 'thanh_toan' && !empty($calc['khoan'])) { $note = 'Khoán '.dt_finance_khoan_label($s); $tru = (float)($calc['tam_ung'] ?? 0); }
		}
		$luong = $v['hinh'] + $v['san'] + $v['td'];
		$fuel = $v['nl_hinh'] + $v['nl_san'] + $v['nl_td'];
		$total = $luong + $fuel + $v['kh'] + $v['santho'] + $v['khac'];
		$row = array('gv' => trim((string)$s['gv_hoten']) !== '' ? trim((string)$s['gv_hoten']) : 'Chưa gán giáo viên', 'hoten' => $s['hoten'], 'nhom' => $group,
			'khoa' => $s['k_ten'] !== '' ? $s['k_ten'] : $s['k_ma'], 'hang' => $s['hang'], 'v' => $v, 'tong' => $total, 'note' => $note, 'khoan' => $khoan ? 1 : 0);
		if($kind === 'tam_ung') $row['tam_ung'] = $item['sum'];
		else
		{
			$paid = (float)$item['sum'];
			$byLuong = $luong + $v['santho'] + $v['khac'];
			$row['tam_ung'] = $tru; $row['nhan'] = $paid; $row['tt_luong'] = $byLuong; $row['tt_xd'] = $paid - $byLuong;
			if($nhapTay) $row['note'] = trim($row['note'].' Số tiền nhập tay');
		}
		$rows[] = $row;
	}
	return $rows;
}

function dt_finance_mau_compact($rows)
{
	if(!$rows) return false;
	foreach((array)$rows as $row) if(empty($row['khoan'])) return false;
	return true;
}

function dt_finance_export_mau()
{
	global $d;
	dt_finance_ensure_schema();
	require_once LIBRARIES.'PHPExcel.php';
	$kind = dt_req('loai') === 'thanh_toan' ? 'thanh_toan' : 'tam_ung';
	$course = (int)dt_req('id_khoa', 0);
	$from = dt_finance_mau_date(dt_req('tu_ngay')); $to = dt_finance_mau_date(dt_req('den_ngay'));
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.$course;
	global $func;
	$courseRow = $d->rawQueryOne('select * from #_dt_khoa where id=?', array($course));
	if(!$courseRow) $func->transfer('Chọn khóa trước khi xuất Excel.', 'index.php?com=daotao&act=taichinh', false);
	if($from !== '' && $to !== '' && $from > $to) $func->transfer('Từ ngày phải nhỏ hơn hoặc bằng đến ngày.', $back, false);
	$config = dt_tc_config();
	$rows = dt_finance_mau_rows($kind, $course, $from, $to, $config);
	if(!$rows) $func->transfer('Không có dòng '.($kind === 'tam_ung' ? 'tạm ứng' : 'thanh toán').' nào trong khóa'.($from !== '' || $to !== '' ? ' / khoảng ngày' : '').' đã chọn.', $back, false);

	// Nhóm theo giáo viên (A-Z), học viên A-Z theo tên.
	$byTeacher = array();
	foreach($rows as $row) $byTeacher[$row['gv']][] = $row;
	$teachers = array_keys($byTeacher);
	usort($teachers, 'dt_vn_name_cmp');
	foreach($byTeacher as $teacher => $list) { dt_vn_sort_by($list, 'hoten'); $byTeacher[$teacher] = $list; }

	$isAdvance = $kind === 'tam_ung';
	// Bảng chỉ gồm học viên khoán (B lên C, CE): mẫu gọn, không có cột lương/nhiên liệu.
	$compact = dt_finance_mau_compact($rows);
	// Mỗi cột: [tiêu đề, nhóm, độ rộng, khóa dữ liệu]
	if($compact)
	{
		foreach($byTeacher as $teacher => $list) foreach($list as $i => $row) $byTeacher[$teacher][$i]['note'] = '';
		$cols = $isAdvance
			? array(array('TT', null, 6, 'tt'), array('Họ và tên', null, 34, 'ten'), array('Tạm ứng lần đầu', null, 20, 'tam_ung'), array('Ký tên', null, 20, 'ky'), array('Ghi chú', null, 22, 'note'))
			: array(array('TT', null, 6, 'tt'), array('Họ và tên', null, 34, 'ten'), array('Tạm ứng lần đầu', null, 18, 'tam_ung'), array('Số tiền được nhận', null, 20, 'nhan'), array('Ký tên', null, 20, 'ky'), array('Ghi chú', null, 22, 'note'));
	}
	elseif($isAdvance) $cols = array(
		array('TT', null, 5, 'tt'), array('Họ và tên', null, 28, 'ten'), array('CK', 'SL HV', 6, 'ck'), array('BT', 'SL HV', 6, 'bt'),
		array('Học hình', 'Tiền lương', 14, 'hinh'), array('Học đường', 'Tiền lương', 14, 'duong'),
		array('Học hình', 'Tiền nhiên liệu', 14, 'nl_hinh'), array('Học đường', 'Tiền nhiên liệu', 14, 'nl_duong'),
		array('2h hình thô', null, 12, 'santho'), array('Tổng cộng', null, 15, 'tong'), array('Tạm ứng lần đầu', null, 16, 'tam_ung'),
		array('Ký tên', null, 14, 'ky'), array('Ghi chú', null, 18, 'note'));
	else $cols = array(
		array('TT', null, 5, 'tt'), array('Họ và tên', null, 28, 'ten'), array('CK', null, 6, 'ck'), array('BT', null, 6, 'bt'), array('Khóa', null, 14, 'khoa'),
		array('Học hình', 'Tiền lương', 13, 'hinh'), array('Đường số sàn', 'Tiền lương', 13, 'san'), array('Đường số tự động', 'Tiền lương', 13, 'td'),
		array('Học hình', 'Tiền nhiên liệu', 13, 'nl_hinh'), array('Đường số sàn', 'Tiền nhiên liệu', 13, 'nl_san'), array('Đường số tự động', 'Tiền nhiên liệu', 13, 'nl_td'),
		array('KH xe', null, 12, 'kh'), array('Giờ sân thô', null, 12, 'santho'), array('Chi phí khác', null, 12, 'khac'), array('Tổng cộng', null, 15, 'tong'),
		array('Tạm ứng lần đầu', null, 15, 'tam_ung'), array('Số tiền được nhận', null, 15, 'nhan'), array('Thanh toán theo lương', null, 15, 'tt_luong'),
		array('Thanh toán XD', null, 15, 'tt_xd'), array('Ghi chú', null, 18, 'note'));
	$n = count($cols);
	$last = PHPExcel_Cell::stringFromColumnIndex($n - 1);
	$colLetter = array();
	foreach($cols as $i => $c) $colLetter[$c[3]] = PHPExcel_Cell::stringFromColumnIndex($i);

	$book = new PHPExcel();
	$sheet = $book->getActiveSheet();
	$sheet->setTitle($isAdvance ? 'Tam ung' : 'Thanh toan');
	$book->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(11);
	foreach($cols as $i => $c) $sheet->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($i))->setWidth($c[2]);

	$center = array('alignment' => array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, 'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER, 'wrap' => true));
	$border = array('borders' => array('allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN)));
	$money = '#,##0;-#,##0;;@';
	$dateTo = $to !== '' ? $to : date('Y-m-d');
	$dateTs = strtotime($dateTo);

	$sheet->setCellValue('A1', $config['don_vi']); $sheet->mergeCells('A1:D1'); $sheet->getStyle('A1')->getFont()->setBold(true);
	$sheet->setCellValue('A2', $config['cong_ty']); $sheet->mergeCells('A2:D2');
	$hangs = array();
	foreach($rows as $row) $hangs[trim((string)$row['hang'])] = true;
	$hangText = implode(', ', array_keys($hangs));
	$courseName = trim((string)$courseRow['ten_khoa']) !== '' ? $courseRow['ten_khoa'] : $courseRow['ma_khoa'];
	$title = $isAdvance
		? 'DANH SÁCH CẤP TẠM ỨNG TIỀN NHIÊN LIỆU, LƯƠNG CHO GV DẠY THỰC HÀNH '.$courseName.' HẠNG '.$hangText
		: 'DANH SÁCH THANH TOÁN '.$courseName.' TIỀN NHIÊN LIỆU, LƯƠNG CHO GIÁO VIÊN DẠY THỰC HÀNH HẠNG '.$hangText;
	$sheet->setCellValue('A4', mb_strtoupper($title)); $sheet->mergeCells('A4:'.$last.'4');
	$sheet->getStyle('A4')->applyFromArray($center)->getFont()->setBold(true)->setSize(13);
	$sheet->getRowDimension(4)->setRowHeight(36);
	$sheet->setCellValue('A5', 'Tháng '.date('m', $dateTs).' năm '.date('Y', $dateTs)); $sheet->mergeCells('A5:'.$last.'5');
	$sheet->getStyle('A5')->applyFromArray($center)->getFont()->setItalic(true);

	// Hai dòng tiêu đề: nhóm cột (hàng 7) và tên cột (hàng 8).
	$h1 = 7; $h2 = 8;
	for($i = 0; $i < $n; $i++)
	{
		$letter = PHPExcel_Cell::stringFromColumnIndex($i);
		if($cols[$i][1] === null) { $sheet->setCellValue($letter.$h1, $cols[$i][0]); $sheet->mergeCells($letter.$h1.':'.$letter.$h2); }
		else
		{
			$sheet->setCellValue($letter.$h2, $cols[$i][0]);
			if($i === 0 || $cols[$i - 1][1] !== $cols[$i][1]) $sheet->setCellValue($letter.$h1, $cols[$i][1]);
		}
	}
	for($i = 0; $i < $n;)
	{
		if($cols[$i][1] === null) { $i++; continue; }
		$j = $i; while($j + 1 < $n && $cols[$j + 1][1] === $cols[$i][1]) $j++;
		if($j > $i) $sheet->mergeCells(PHPExcel_Cell::stringFromColumnIndex($i).$h1.':'.PHPExcel_Cell::stringFromColumnIndex($j).$h1);
		$i = $j + 1;
	}
	$sheet->getStyle('A'.$h1.':'.$last.$h2)->applyFromArray($center + $border)->getFont()->setBold(true);
	$sheet->getStyle('A'.$h1.':'.$last.$h2)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('EEF2F9');
	$sheet->getRowDimension($h2)->setRowHeight(32);

	$numKeys = array('hinh', 'san', 'td', 'nl_hinh', 'nl_san', 'nl_td', 'kh', 'santho', 'khac', 'tong', 'tam_ung', 'nhan', 'tt_luong', 'tt_xd', 'duong', 'nl_duong');
	$metrics = function($row) use ($isAdvance) {
		$v = $row['v'];
		$m = array('hinh' => $v['hinh'], 'san' => $v['san'], 'td' => $v['td'], 'duong' => $v['san'] + $v['td'], 'nl_hinh' => $v['nl_hinh'], 'nl_san' => $v['nl_san'], 'nl_td' => $v['nl_td'],
			'nl_duong' => $v['nl_san'] + $v['nl_td'], 'kh' => $v['kh'], 'santho' => $v['santho'], 'khac' => $v['khac'], 'tong' => $row['tong'], 'tam_ung' => $row['tam_ung'],
			'nhan' => $row['nhan'] ?? 0, 'tt_luong' => $row['tt_luong'] ?? 0, 'tt_xd' => $row['tt_xd'] ?? 0, 'ck' => $row['nhom'] === 'BT' ? 0 : 1, 'bt' => $row['nhom'] === 'BT' ? 1 : 0);
		return $m;
	};
	$put = function($r, $key, $value, $isNumber) use ($sheet, $colLetter, $money) {
		if(!isset($colLetter[$key])) return;
		$cell = $colLetter[$key].$r;
		if($isNumber) { $sheet->setCellValue($cell, $value); $sheet->getStyle($cell)->getNumberFormat()->setFormatCode($money); }
		else $sheet->setCellValueExplicit($cell, (string)$value, PHPExcel_Cell_DataType::TYPE_STRING);
	};

	$r = $h2 + 1; $tt = 0; $grand = array_fill_keys($numKeys, 0); $grand['ck'] = 0; $grand['bt'] = 0;
	foreach($teachers as $teacher)
	{
		$list = $byTeacher[$teacher];
		$sum = array_fill_keys($numKeys, 0); $sum['ck'] = 0; $sum['bt'] = 0;
		foreach($list as $row) foreach($metrics($row) as $k => $val) $sum[$k] += $val;
		$put($r, 'ten', 'GV '.$teacher, false);
		foreach($sum as $k => $val) $put($r, $k, $val, true);
		$sheet->getStyle('A'.$r.':'.$last.$r)->getFont()->setBold(true);
		$sheet->getStyle('A'.$r.':'.$last.$r)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('FFF8E1');
		$r++;
		foreach($grand as $k => $val) $grand[$k] += $sum[$k];
		foreach($list as $row)
		{
			$tt++;
			$m = $metrics($row);
			$put($r, 'tt', $tt, true); $put($r, 'ten', $row['hoten'], false);
			$put($r, 'ck', $m['ck'] ? 'X' : '', false); $put($r, 'bt', $m['bt'] ? 'X' : '', false);
			$put($r, 'khoa', $row['khoa'], false); $put($r, 'note', $row['note'], false);
			foreach($numKeys as $k) $put($r, $k, $m[$k], true);
			$r++;
		}
	}
	$totalRow = $r;
	$put($r, 'ten', 'TỔNG CỘNG', false);
	foreach($numKeys as $k) $put($r, $k, $grand[$k], true);
	$put($r, 'ck', $grand['ck'], true); $put($r, 'bt', $grand['bt'], true);
	$sheet->getStyle('A'.$r.':'.$last.$r)->getFont()->setBold(true);
	$sheet->getStyle('A'.$h1.':'.$last.$r)->applyFromArray($border);
	$sheet->getStyle('A'.($h2 + 1).':A'.$r)->applyFromArray($center);
	foreach(array('ck', 'bt') as $k) if(isset($colLetter[$k])) $sheet->getStyle($colLetter[$k].($h2 + 1).':'.$colLetter[$k].$r)->applyFromArray($center);
	$sheet->getStyle('A'.($h2 + 1).':'.$last.$r)->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

	$r += 2;
	$payKey = $isAdvance ? 'tam_ung' : 'nhan';
	$sheet->setCellValue('A'.$r, ($isAdvance ? '*Số tiền cấp bảng này là: ' : '*Số tiền thanh toán bảng này là: ').dt_vn_money_words($grand[$payKey]));
	$sheet->mergeCells('A'.$r.':'.$last.$r); $sheet->getStyle('A'.$r)->getFont()->setItalic(true)->setBold(true);
	$r += 2;
	$half = (int)floor($n / 2);
	$dateCol = PHPExcel_Cell::stringFromColumnIndex($half);
	$sheet->setCellValue($dateCol.$r, 'Ngày '.date('d', $dateTs).' tháng '.date('m', $dateTs).' năm '.date('Y', $dateTs));
	$sheet->mergeCells($dateCol.$r.':'.$last.$r); $sheet->getStyle($dateCol.$r)->applyFromArray($center)->getFont()->setItalic(true);
	$r++;
	$signers = array(array('GIÁM ĐỐC', $config['ky_giam_doc']), array($isAdvance ? 'BP TIẾP NHẬN HỒ SƠ' : 'BP CHIÊU SINH', $config['ky_bp2']), array('NGƯỜI LẬP', $config['ky_nguoi_lap']));
	$slot = max(3, (int)floor($n / 3));
	$ranges = $compact ? array(array(0, 1), array(2, $n - 3), array($n - 2, $n - 1)) : array();
	foreach($signers as $i => $sign)
	{
		$a = PHPExcel_Cell::stringFromColumnIndex($compact ? $ranges[$i][0] : min($n - 1, $i * $slot));
		$b = PHPExcel_Cell::stringFromColumnIndex($compact ? $ranges[$i][1] : min($n - 1, ($i + 1) * $slot - 1));
		$sheet->setCellValue($a.$r, $sign[0]); if($a !== $b) $sheet->mergeCells($a.$r.':'.$b.$r);
		$sheet->getStyle($a.$r)->applyFromArray($center)->getFont()->setBold(true);
		$sheet->setCellValue($a.($r + 1), '(Ký, ghi rõ họ tên)'); if($a !== $b) $sheet->mergeCells($a.($r + 1).':'.$b.($r + 1));
		$sheet->getStyle($a.($r + 1))->applyFromArray($center)->getFont()->setItalic(true);
		$sheet->setCellValue($a.($r + 5), $sign[1]); if($a !== $b) $sheet->mergeCells($a.($r + 5).':'.$b.($r + 5));
		$sheet->getStyle($a.($r + 5))->applyFromArray($center)->getFont()->setBold(true);
	}
	$r += 7;

	$fmt = function($value) { return number_format((float)$value, 0, ',', '.'); };
	$notes = array('Ghi chú: Mức thanh toán',
		'- Học hình: '.rtrim(rtrim(number_format($config['hinh_gio'], 2, ',', '.'), '0'), ',').' giờ × '.$fmt($config['hinh_don_gia']).'đ / học viên (nhóm CK); nhiên liệu '.$fmt($config['hinh_lit_gio']).' lít/giờ.',
		'- Học đường (đ/km): A '.$fmt($config['luong_A']).' · B '.$fmt($config['luong_B']).' · C1 '.$fmt($config['luong_C1']).' · E '.$fmt($config['luong_E']).'.',
		'- Định mức km: B số sàn '.$fmt($config['km_b1_san']).' + tự động '.$fmt($config['km_b1_td']).' · B tự động '.$fmt($config['km_b11_td']).' · C1 '.$fmt($config['km_c1_san']).' + '.$fmt($config['km_c1_td']).' · B lên C, CE '.$fmt($config['km_c_san']).'.',
		'- Tiêu hao: xăng xe 7 chỗ '.$fmt($config['hao_xang_7']).' lít/100km, xe 4 chỗ '.$fmt($config['hao_xang']).' lít/100km; dầu '.$fmt($config['hao_dau']).' lít/100km.');
	$prices = array();
	foreach($d->rawQuery("select f.gia_xang,f.gia_dau from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where h.id_khoa=? and f.loai=? order by f.id desc limit 1", array($course, $kind)) as $p)
		$prices = $p;
	if(!empty($prices) && ((float)$prices['gia_xang'] > 0 || (float)$prices['gia_dau'] > 0))
		$notes[] = '- Giá nhiên liệu áp dụng: xăng '.$fmt($prices['gia_xang']).'đ/lít · dầu '.$fmt($prices['gia_dau']).'đ/lít.';
	if($compact) $notes = array();
	foreach($notes as $i => $note)
	{
		$sheet->setCellValue('A'.$r, $note); $sheet->mergeCells('A'.$r.':'.$last.$r);
		if($i === 0) $sheet->getStyle('A'.$r)->getFont()->setBold(true);
		$r++;
	}

	$sheet->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
	$sheet->getSheetView()->setZoomScale(90);
	$sheet->freezePane('C'.($h2 + 1));

	dt_audit('export', 'taichinh', count($rows), 'mau '.$kind.' id_khoa='.$course.' '.$from.'..'.$to);
	if(ob_get_length()) ob_end_clean();
	$filename = ($isAdvance ? 'danh-sach-tam-ung-' : 'danh-sach-thanh-toan-').preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)$courseRow['ma_khoa']).'-'.date('Ymd_His').'.xlsx';
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="'.$filename.'"');
	header('Cache-Control: max-age=0');
	PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save('php://output');
	exit();
}
