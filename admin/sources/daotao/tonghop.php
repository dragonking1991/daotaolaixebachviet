<?php
if(!defined('SOURCES')) die("Error");

/* Đọc bộ lọc tổng hợp từ request. */
function dt_tonghop_filters()
{
	return array(
		'id_khoa' => isset($_REQUEST['id_khoa']) ? (int)$_REQUEST['id_khoa'] : 0,
		'tu_ngay' => isset($_REQUEST['tu_ngay']) ? trim($_REQUEST['tu_ngay']) : '',
		'toi_ngay' => isset($_REQUEST['toi_ngay']) ? trim($_REQUEST['toi_ngay']) : '',
		'cccd' => isset($_REQUEST['cccd']) ? dt_normalize_cccd($_REQUEST['cccd']) : '',
		'hoten' => isset($_REQUEST['hoten']) ? trim($_REQUEST['hoten']) : '',
		'hang' => isset($_REQUEST['hang']) ? trim($_REQUEST['hang']) : '',
		'gv' => isset($_REQUEST['gv']) ? trim($_REQUEST['gv']) : '',
		'qua_han' => !empty($_REQUEST['qua_han']) ? 1 : 0,
	);
}

/* Số tháng tính từ ngày mãn khóa mà học viên vẫn chưa đạt kiểm tra thì coi là quá hạn. */
const DT_TONGHOP_QUAHAN_THANG = 6;

function dt_tonghop_quahan_cutoff($today = null)
{
	$date = new DateTime($today ?: 'today');
	$day = (int)$date->format('d');
	$date->modify('first day of this month')->modify('-'.DT_TONGHOP_QUAHAN_THANG.' months');
	$date->setDate((int)$date->format('Y'), (int)$date->format('m'), min($day, (int)$date->format('t')));
	return $date->format('Y-m-d');
}

function dt_tonghop_cccd_key($cccd)
{
	$cccd = dt_normalize_cccd($cccd);
	return strlen($cccd) === 11 ? '0'.$cccd : $cccd;
}

/* CCCD đã có ít nhất một kết quả Đạt ở kỳ kiểm tra. */
function dt_tonghop_passed_keys()
{
	global $d;
	$keys = array();
	foreach((array)$d->rawQuery("select cccd, co_ket_qua, ket_qua_tong, ket_luan, lt from #_dt_ky_thi_hv where co_ket_qua = 1") as $r)
		if(dt_kythi_result_status($r) === 'dat') $keys[dt_tonghop_cccd_key($r['cccd'])] = true;
	return $keys;
}

/* Học viên có khóa mãn khóa từ 6 tháng trở lên nhưng chưa đạt kỳ kiểm tra nào (theo bộ lọc khóa/hạng/GV/CCCD/họ tên). */
function dt_tonghop_quahan_hocvien($f, $today = null)
{
	global $d;
	list($where, $params) = dt_tonghop_where($f, false);
	$where .= " and k.ngay_manhoa is not null and k.ngay_manhoa > '1900-01-01' and k.ngay_manhoa <= ?";
	$params[] = dt_tonghop_quahan_cutoff($today);
	$passed = dt_tonghop_passed_keys();
	$out = array();
	foreach((array)$d->rawQuery("select h.*, k.ma_khoa, k.ten_khoa, k.ngay_manhoa from #_dt_hocvien h join #_dt_khoa k on k.id = h.id_khoa where $where order by k.ngay_manhoa asc, substring_index(h.hoten, ' ', -1) asc, h.hoten asc", $params) as $hv)
		if(!isset($passed[dt_tonghop_cccd_key($hv['cccd'])])) $out[] = $hv;
	return $out;
}

function dt_tonghop_where($f, $withDat = true)
{
	$where = "1"; $params = array();
	if($f['id_khoa']) { $where .= " and h.id_khoa = ?"; $params[] = $f['id_khoa']; }
	if($f['cccd'] !== '') { $where .= " and h.cccd like ?"; $params[] = '%'.$f['cccd'].'%'; }
	if($f['hoten'] !== '') { $where .= " and h.hoten like ?"; $params[] = '%'.$f['hoten'].'%'; }
	if($f['hang'] !== '') { $where .= " and h.hang = ?"; $params[] = dt_norm_hang($f['hang']); }
	if($f['gv'] !== '') { $where .= " and h.gv_key = ?"; $params[] = dt_gv_key($f['gv']); }
	if($withDat && ($f['tu_ngay'] !== '' || $f['toi_ngay'] !== ''))
	{
		// Lọc theo khoảng ngày học DAT: chỉ giữ học viên có phiên trong khoảng.
		$sub = "select 1 from #_dt_dat_phien dp where dp.cccd = h.cccd and dp.id_khoa = h.id_khoa";
		if($f['tu_ngay'] !== '') { $sub .= " and dp.ngay_hoc >= ?"; $params[] = $f['tu_ngay']; }
		if($f['toi_ngay'] !== '') { $sub .= " and dp.ngay_hoc <= ?"; $params[] = $f['toi_ngay']; }
		$where .= " and exists ($sub)";
	}
	return array($where, $params);
}

/* Lấy học viên theo bộ lọc rồi tính tổng hợp 4 module. */
function dt_tonghop_rows($f, $quahan = null)
{
	global $d;

	if(!empty($f['qua_han'])) $hvs = $quahan !== null ? $quahan : dt_tonghop_quahan_hocvien($f);
	else
	{
		list($where, $params) = dt_tonghop_where($f);
		$hvs = $d->rawQuery("select h.*, k.ma_khoa, k.ten_khoa, k.ngay_manhoa from #_dt_hocvien h left join #_dt_khoa k on k.id = h.id_khoa where $where order by substring_index(h.hoten, ' ', -1) asc, h.hoten asc", $params);
	}
	$out = array();
	foreach($hvs as $hv)
	{
		$sum = dt_student_summary($hv);
		$out[] = array('hv' => $hv, 'sum' => $sum);
	}
	return $out;
}

function dt_tonghop_list()
{
	global $items, $ds_khoa, $filters, $ds_gv, $total_items, $quahan_count;
	$ds_khoa = dt_khoa_options();
	$filters = dt_tonghop_filters();
	$quahan = dt_tonghop_quahan_hocvien($filters);
	$quahan_count = count($quahan);
	if($filters['qua_han']) $items = dt_tonghop_rows($filters, $quahan);
	else $items = ($filters['id_khoa'] || $filters['cccd'] !== '' || $filters['hoten'] !== '') ? dt_tonghop_rows($filters) : array();
	$total_items = count($items);
}

function dt_tonghop_export()
{
	global $d;

	$f = dt_tonghop_filters();
	$rows = dt_tonghop_rows($f);

	require_once LIBRARIES.'PHPExcel.php';
	$objPHPExcel = new PHPExcel();
	$sheet = $objPHPExcel->getActiveSheet();
	$sheet->setTitle('Tong hop dao tao');

	$headers = array('STT','Mã HV','Họ và tên','Năm sinh','CCCD','Hạng','Mã khóa','Tên khóa','Giáo viên','Lý thuyết','Cabin','Th.hành hình','DAT',
		'Tổng giờ H','Tổng km H','Tổng giờ Đ','Tổng km Đ','A','B','C','D','Kết luận');
	$col = 'A';
	foreach($headers as $h)
	{
		$sheet->setCellValue($col.'1', $h);
		$sheet->getStyle($col.'1')->getFont()->setBold(true);
		$col++;
	}

	$r = 2; $stt = 1;
	foreach($rows as $it)
	{
		$hv = $it['hv']; $s = $it['sum']; $agg = $s['dat']['agg'];
		$sheet->setCellValueExplicit('A'.$r, $stt, PHPExcel_Cell_DataType::TYPE_NUMERIC);
		$sheet->setCellValueExplicit('B'.$r, $hv['ma_hv'], PHPExcel_Cell_DataType::TYPE_STRING);
		$sheet->setCellValue('C'.$r, $hv['hoten']);
		$sheet->setCellValueExplicit('D'.$r, isset($hv['ngaysinh']) ? $hv['ngaysinh'] : '', PHPExcel_Cell_DataType::TYPE_STRING);
		$sheet->setCellValueExplicit('E'.$r, $hv['cccd'], PHPExcel_Cell_DataType::TYPE_STRING);
		$sheet->setCellValue('F'.$r, $hv['hang']);
		$sheet->setCellValue('G'.$r, isset($hv['ma_khoa']) ? $hv['ma_khoa'] : '');
		$sheet->setCellValue('H'.$r, trim((string)($hv['ten_khoa'] ?? '')) !== '' ? $hv['ten_khoa'] : ($hv['ma_khoa'] ?? ''));
		$sheet->setCellValue('I'.$r, isset($hv['gv_hoten']) ? $hv['gv_hoten'] : '');
		$sheet->setCellValue('J'.$r, dt_lythuyet_cell_text($hv, $s['ly_thuyet']['dat']));
		$sheet->setCellValue('K'.$r, $s['cabin']['dat'] ? 'Đạt' : (empty($s['cabin']['yeu_cau']) ? 'Không yêu cầu' : 'Chưa đạt'));
		$sheet->setCellValue('L'.$r, $s['hinh']['dat'] ? 'Đạt' : 'Chưa đạt');
		$sheet->setCellValue('M'.$r, dt_dat_cell_text($s));
		$sheet->setCellValue('N'.$r, $s['hinh']['gio']);
		$sheet->setCellValue('O'.$r, $s['hinh']['km']);
		$sheet->setCellValue('P'.$r, $agg['a']);
		$sheet->setCellValue('Q'.$r, $agg['e']);
		$sheet->setCellValue('R'.$r, $agg['a']);
		$sheet->setCellValue('S'.$r, $agg['b']);
		$sheet->setCellValue('T'.$r, $agg['c']);
		$sheet->setCellValue('U'.$r, $agg['d']);
		$sheet->setCellValue('V'.$r, $s['du_dieu_kien'] ? 'Đủ điều kiện' : 'Chưa đủ');
		$sheet->getStyle('J'.$r)->getAlignment()->setWrapText(true);
		$sheet->getStyle('M'.$r)->getAlignment()->setWrapText(true);
		// Tô đỏ các ô "Chưa đạt" và cột Kết luận khi chưa đủ điều kiện.
		$redMap = array('J' => $s['ly_thuyet']['dat'], 'K' => dt_cabin_pass($s['cabin']), 'L' => $s['hinh']['dat'], 'M' => $s['dat']['dat'], 'V' => $s['du_dieu_kien']);
		foreach($redMap as $cc => $ok)
		{
			if($ok) continue;
			$sheet->getStyle($cc.$r)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('F8D7DA');
			$sheet->getStyle($cc.$r)->getFont()->getColor()->setRGB('C0392B');
		}
		$r++; $stt++;
	}

	$sheet->setCellValue('H1', 'Khóa');
	$sheet->removeColumn('G');
	foreach(range('A','U') as $c) $sheet->getColumnDimension($c)->setAutoSize(true);

	$filename = 'tonghop-daotao-'.date('Ymd_His').'.xlsx';
	if(ob_get_length()) ob_end_clean();
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="'.$filename.'"');
	header('Cache-Control: max-age=0');
	$writer = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$writer->save('php://output');
	exit();
}
