<?php
if(!defined('SOURCES')) die("Error");

/* Cấu hình & công thức tạm ứng / thanh toán tốt nghiệp cho giáo viên (theo hạng, nhóm BT/CK/DAT). */

function dt_tc_hang_list()
{
	return array('B1' => 'B (số sàn)', 'B11' => 'B (tự động)', 'C1' => 'C1', 'C' => 'B lên C', 'CE' => 'CE');
}

function dt_tc_defaults()
{
	$defaults = array(
		'luong_A' => 2500, 'luong_B' => 2300, 'luong_C1' => 3000, 'luong_E' => 3300,
		'km_b1_san' => 770, 'km_b1_td' => 40, 'km_b11_td' => 710, 'km_c1_san' => 795, 'km_c1_td' => 30, 'km_c_san' => 210,
		'hao_xang' => 11, 'hao_dau' => 14, 'hinh_lit_gio' => 2, 'hinh_gio' => 10,
		'nhac_b' => 30, 'nhac_c' => 5, 'nhac_gan_day' => 180,
	);
	foreach(array_keys(dt_tc_hang_list()) as $hang)
		foreach(array('thue_xe', 'nhien_lieu', 'luong') as $field) $defaults['bt_'.$hang.'_'.$field] = 0;
	return $defaults;
}

function dt_tc_config()
{
	$config = dt_tc_defaults();
	$saved = function_exists('dt_setting_get') ? json_decode((string)dt_setting_get('taichinh_tinh', ''), true) : null;
	if(is_array($saved)) foreach($saved as $key => $value) if(array_key_exists($key, $config)) $config[$key] = (float)$value;
	return $config;
}

function dt_tc_config_save()
{
	global $func;
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.(int)($_POST['id_khoa'] ?? 0);
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$config = array();
	foreach(dt_tc_defaults() as $key => $default)
	{
		$value = str_replace(array('.', ',', ' '), array('', '.', ''), trim((string)($_POST['cfg'][$key] ?? '')));
		if($value === '' || !is_numeric($value) || (float)$value < 0 || (float)$value > 9999999999)
			$func->transfer('Giá trị cấu hình không hợp lệ: '.$key, $back, false);
		$config[$key] = (float)$value;
	}
	dt_setting_set('taichinh_tinh', json_encode($config));
	dt_audit('config', 'taichinh', 1, 'Cập nhật cấu hình tạm ứng/thanh toán GV');
	$func->transfer('Đã lưu cấu hình tạm ứng / thanh toán.', $back);
}

/* Nhóm tài chính của học viên: BT / CK chỉ áp dụng B, C1; các hạng khác luôn là DAT. */
function dt_tc_group($student)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	if(!in_array($hang, array('B1', 'B11', 'C1'), true)) return 'DAT';
	$system = trim((string)($student['he_daotao'] ?? ''));
	if($system === '') $system = (string)($student['he_khoa'] ?? '');
	$map = array('bt' => 'BT', 'botuc' => 'BT', 'ck' => 'CK', 'chinhkhoa' => 'CK');
	return $map[dt_norm_header($system)] ?? 'DAT';
}

function dt_tc_dat_status($student)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	$aggregate = dt_dat_aggregate($student['cccd'], (int)$student['id_khoa']);
	list($passed) = dt_dat_danhgia($hang, $aggregate);
	$passed = $passed || dt_dat_override_get((int)$student['id_khoa'], $student['cccd']) === 1;
	return array($passed ? 1 : 0, $aggregate);
}

/* Bình quân giá: (giá lúc tạm ứng + giá lúc thanh toán) / 2; thiếu giá tạm ứng thì dùng giá thanh toán. */
function dt_tc_avg_price($advancePrice, $paymentPrice)
{
	$advancePrice = (float)$advancePrice; $paymentPrice = (float)$paymentPrice;
	return $advancePrice > 0 ? ($advancePrice + $paymentPrice) / 2 : $paymentPrice;
}

/**
 * Tính phiếu thanh toán tốt nghiệp cho 1 học viên.
 * $input: gia_xang, gia_dau (lúc thanh toán), gia_xang_tu, gia_dau_tu (lúc tạm ứng), luong_hinh, khau_hao, san_tho, chi_phi_khac, chieu_sinh, luong_bt (tùy chọn)
 * Trả về mảng: lines (chi tiết), tong_luong, tong_nhien_lieu, tam_ung, nhien_lieu_con_lai, thuc_chi.
 */
function dt_tc_calc($student, $aggregate, $config, $input, $advance)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	if(!isset(dt_tc_hang_list()[$hang])) throw new InvalidArgumentException(($student['hoten'] ?? '').': hạng '.$student['hang'].' chưa có công thức thanh toán.');
	$group = dt_tc_group($student);
	$xang = dt_tc_avg_price($input['gia_xang_tu'] ?? 0, $input['gia_xang'] ?? 0);
	$dau = dt_tc_avg_price($input['gia_dau_tu'] ?? 0, $input['gia_dau'] ?? 0);
	$hoursManual = (float)($aggregate['d'] ?? 0); $hoursAuto = (float)($aggregate['c'] ?? 0); $hoursTotal = (float)($aggregate['a'] ?? 0);
	$lines = array();
	$add = function($label, $salary, $price = 0, $fuel = 0, $note = '') use (&$lines) {
		$lines[] = array('noi_dung' => $label, 'luong' => (int)round($salary), 'gia' => (int)round($price), 'nhien_lieu' => (int)round($fuel), 'ghi_chu' => $note);
	};
	$h = function($value) { return rtrim(rtrim(number_format((float)$value, 2, ',', '.'), '0'), ','); };
	$manualHinh = (float)($input['luong_hinh'] ?? 0);

	if($group === 'BT')
	{
		$salary = isset($input['luong_bt']) && $input['luong_bt'] !== '' ? (float)$input['luong_bt'] : (float)$config['bt_'.$hang.'_luong'];
		$add('Lương cố định nhóm BT ('.dt_tc_hang_list()[$hang].')', $salary, 0, 0, 'Nhiên liệu BT thanh toán qua HĐ XD');
	}
	else
	{
		$hinhFuelPrice = $hang === 'C1' ? $dau : $xang;
		$hinhFuel = ($group === 'CK' && !in_array($hang, array('C', 'CE'), true)) ? $hinhFuelPrice * $config['hinh_lit_gio'] * $config['hinh_gio'] : 0;
		if(!in_array($hang, array('C', 'CE'), true) && ($group === 'CK' || $manualHinh > 0)) $add('Học hình', $manualHinh, $hinhFuel > 0 ? $hinhFuelPrice : 0, $hinhFuel, $group === 'CK' ? 'Nhiên liệu chỉ áp dụng CK' : 'Nhóm DAT không tính nhiên liệu hình');
		$xangPer = $config['hao_xang'] / 100; $dauPer = $config['hao_dau'] / 100;
		if($hang === 'B1')
		{
			$add('Học đường số sàn ('.$h($hoursManual).' giờ × A; '.$h($config['km_b1_san']).' km)', $config['luong_A'] * $hoursManual, $xang, $xang * $config['km_b1_san'] * $xangPer);
			$add('Học đường số tự động ('.$h($hoursAuto).' giờ × B; '.$h($config['km_b1_td']).' km)', $config['luong_B'] * $hoursAuto, $xang, $xang * $config['km_b1_td'] * $xangPer);
		}
		elseif($hang === 'B11')
			$add('Học đường số tự động ('.$h($hoursTotal).' giờ × B; '.$h($config['km_b11_td']).' km)', $config['luong_B'] * $hoursTotal, $xang, $xang * $config['km_b11_td'] * $xangPer);
		elseif($hang === 'C1')
		{
			$add('Học đường số sàn ('.$h($hoursManual).' giờ × C1; '.$h($config['km_c1_san']).' km)', $config['luong_C1'] * $hoursManual, $dau, $dau * $config['km_c1_san'] * $dauPer);
			$add('Học đường số tự động ('.$h($hoursAuto).' giờ × B; '.$h($config['km_c1_td']).' km)', $config['luong_B'] * $hoursAuto, $xang, $xang * $config['km_c1_td'] * $xangPer);
		}
		else
			$add('Học đường số sàn ('.$h($hoursTotal).' giờ × E; '.$h($config['km_c_san']).' km)', $config['luong_E'] * $hoursTotal, $dau, $dau * $config['km_c_san'] * $dauPer);
	}
	foreach(array('khau_hao' => 'Khấu hao xe tập lái', 'san_tho' => 'Tiền sân thô', 'chi_phi_khac' => 'Chi phí khác', 'chieu_sinh' => 'Chi phí chiêu sinh') as $key => $label)
		if((float)($input[$key] ?? 0) > 0) $add($label, (float)$input[$key]);

	$salaryTotal = 0; $fuelTotal = 0;
	foreach($lines as $line) { $salaryTotal += $line['luong']; $fuelTotal += $line['nhien_lieu']; }
	// Nhóm BT: tạm ứng (thuê xe + nhiên liệu) chỉ theo dõi, nhiên liệu đã chi qua HĐ XD nên không trừ.
	$deduct = $group === 'BT' ? 0 : (int)$advance;
	$fuelRemain = $fuelTotal - $deduct;
	return array(
		'hang' => $hang, 'nhom' => $group, 'gia_xang_bq' => (int)round($xang), 'gia_dau_bq' => (int)round($dau),
		'lines' => $lines, 'tong_luong' => $salaryTotal, 'tong_nhien_lieu' => $fuelTotal, 'tam_ung' => (int)$advance,
		'tam_ung_tru' => $deduct, 'nhien_lieu_con_lai' => $fuelRemain, 'thuc_chi' => $salaryTotal + $fuelRemain,
	);
}

/* Lít xăng / dầu theo định mức km (+ học hình CK) — dùng cho công thức tạm ứng: số lít × giá X1 / D1. */
function dt_tc_fuel_liters($student, $config)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	$group = dt_tc_group($student);
	$out = array('xang' => 0.0, 'dau' => 0.0);
	if($group === 'BT' || !isset(dt_tc_hang_list()[$hang])) return $out;
	$xangPer = $config['hao_xang'] / 100; $dauPer = $config['hao_dau'] / 100;
	if($hang === 'B1') $out['xang'] = ($config['km_b1_san'] + $config['km_b1_td']) * $xangPer;
	elseif($hang === 'B11') $out['xang'] = $config['km_b11_td'] * $xangPer;
	elseif($hang === 'C1') { $out['dau'] = $config['km_c1_san'] * $dauPer; $out['xang'] = $config['km_c1_td'] * $xangPer; }
	else $out['dau'] = $config['km_c_san'] * $dauPer;
	if($group === 'CK' && !in_array($hang, array('C', 'CE'), true))
		$out[$hang === 'C1' ? 'dau' : 'xang'] += $config['hinh_lit_gio'] * $config['hinh_gio'];
	return $out;
}

/* Tạm ứng theo công thức: BT = mức cấu hình theo hạng; CK/DAT = tiền nhiên liệu định mức theo giá lúc tạm ứng. */
function dt_tc_advance_formula($student, $config, $priceXang, $priceDau)
{
	if(dt_tc_group($student) === 'BT') return dt_tc_bt_advance($student, $config);
	$liters = dt_tc_fuel_liters($student, $config);
	return (int)round($liters['xang'] * (float)$priceXang + $liters['dau'] * (float)$priceDau);
}

/* Tạm ứng mặc định nhóm BT theo hạng (thuê xe + nhiên liệu). */
function dt_tc_bt_advance($student, $config)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	if(!isset(dt_tc_hang_list()[$hang])) return 0;
	return (int)round($config['bt_'.$hang.'_thue_xe'] + $config['bt_'.$hang.'_nhien_lieu']);
}

/* Khóa tới hạn / sắp tới hạn tạm ứng: B, C1 sau N ngày khai giảng; B lên C, CE sau M ngày. */
function dt_tc_due_courses($config, $today = null)
{
	global $d;
	$today = $today ?: date('Y-m-d');
	$since = date('Y-m-d', strtotime($today.' -'.max(1, (int)$config['nhac_gan_day']).' days'));
	$rows = $d->rawQuery("select k.id, k.ma_khoa, k.ten_khoa, k.ngay_khaigiang, h.hang,
		(select count(*) from #_dt_taichinh f where f.id_hocvien = h.id) as so_gd
		from #_dt_hocvien h inner join #_dt_khoa k on k.id = h.id_khoa
		where k.ngay_khaigiang is not null and k.ngay_khaigiang >= ? and k.ngay_khaigiang <= ?", array($since, $today));
	$courses = array();
	foreach((array)$rows as $row)
	{
		$hang = dt_norm_hang($row['hang']);
		if(in_array($hang, array('B1', 'B11', 'C1'), true)) $days = (int)$config['nhac_b'];
		elseif(in_array($hang, array('C', 'CE'), true)) $days = (int)$config['nhac_c'];
		else continue;
		$due = date('Y-m-d', strtotime($row['ngay_khaigiang'].' +'.$days.' days'));
		$left = (int)floor((strtotime($due) - strtotime($today)) / 86400);
		if($left > 7) continue;
		$id = (int)$row['id'];
		if(!isset($courses[$id])) $courses[$id] = array('id' => $id, 'ma_khoa' => $row['ma_khoa'], 'ten_khoa' => $row['ten_khoa'],
			'ngay_khaigiang' => $row['ngay_khaigiang'], 'han' => $due, 'con_lai' => $left, 'chua_tam_ung' => 0, 'tong' => 0);
		$courses[$id]['tong']++;
		if((int)$row['so_gd'] === 0) $courses[$id]['chua_tam_ung']++;
		if($due < $courses[$id]['han']) { $courses[$id]['han'] = $due; $courses[$id]['con_lai'] = $left; }
	}
	$courses = array_values(array_filter($courses, function($course) { return $course['chua_tam_ung'] > 0; }));
	usort($courses, function($a, $b) { return strcmp($a['han'], $b['han']); });
	return $courses;
}
