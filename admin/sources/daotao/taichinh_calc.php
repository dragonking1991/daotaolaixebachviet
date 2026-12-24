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
		'hao_xang' => 11, 'hao_xang_7' => 13, 'xe_mac_dinh' => 7, 'hao_dau' => 13, 'hinh_lit_gio' => 2, 'hinh_gio' => 10, 'hinh_don_gia' => 55000,
		'nhac_b' => 30, 'nhac_c' => 5, 'nhac_gan_day' => 180,
	);
	foreach(array_keys(dt_tc_hang_list()) as $hang)
		foreach(array('thue_xe', 'nhien_lieu', 'luong') as $field) $defaults['bt_'.$hang.'_'.$field] = 0;
	return $defaults;
}

/* Tiêu đề / người ký trên bảng Excel xuất theo mẫu (chuỗi, sửa được trong Cấu hình). */
function dt_tc_text_defaults()
{
	return array(
		'don_vi' => 'TRUNG TÂM GDNN BÁCH VIỆT', 'cong_ty' => 'CÔNG TY CPĐT TRÂM ANH GROUP',
		'ky_giam_doc' => 'Nguyễn Quang Huy', 'ky_bp2' => 'Nguyễn Thị Thu Hà', 'ky_nguoi_lap' => 'Trần Thị Thanh Nhã',
	);
}

/* Định mức xe 7 chỗ đổi 14 → 13 L/100km: chỉ sửa cấu hình đã lưu còn giữ mặc định cũ 14. */
function dt_tc_migrate_hao_xang7()
{
	if(!function_exists('dt_setting_get')) return;
	$saved = json_decode((string)dt_setting_get('taichinh_tinh', ''), true);
	if(!is_array($saved) || !isset($saved['hao_xang_7']) || (float)$saved['hao_xang_7'] != 14) return;
	$saved['hao_xang_7'] = 13;
	dt_setting_set('taichinh_tinh', json_encode($saved, JSON_UNESCAPED_UNICODE));
}

/* Định mức dầu đổi 14 → 13 L/100km: chỉ sửa cấu hình đã lưu còn giữ mặc định cũ 14. */
function dt_tc_migrate_hao_dau13()
{
	if(!function_exists('dt_setting_get')) return;
	$saved = json_decode((string)dt_setting_get('taichinh_tinh', ''), true);
	if(!is_array($saved) || !isset($saved['hao_dau']) || (float)$saved['hao_dau'] != 14) return;
	$saved['hao_dau'] = 13;
	dt_setting_set('taichinh_tinh', json_encode($saved, JSON_UNESCAPED_UNICODE));
}

function dt_tc_config()
{
	$config = dt_tc_defaults() + dt_tc_text_defaults();
	$text = dt_tc_text_defaults();
	$saved = function_exists('dt_setting_get') ? json_decode((string)dt_setting_get('taichinh_tinh', ''), true) : null;
	if(is_array($saved)) foreach($saved as $key => $value)
		if(array_key_exists($key, $config)) $config[$key] = isset($text[$key]) ? trim((string)$value) : (float)$value;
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
	foreach(dt_tc_text_defaults() as $key => $default)
	{
		$value = trim(preg_replace('/\s+/u', ' ', (string)($_POST['cfg'][$key] ?? '')));
		$config[$key] = $value !== '' ? mb_substr($value, 0, 120) : $default;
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
	if($system === '') return 'CK';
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

/* Loại xe 7 chỗ (hao_xang_7) hoặc 4 chỗ (hao_xang); mặc định theo cấu hình. */
function dt_tc_car_seats($value, $config)
{
	$value = (int)$value;
	if($value !== 4 && $value !== 7) $value = (int)$config['xe_mac_dinh'] === 4 ? 4 : 7;
	return $value;
}

function dt_tc_gasoline_rate($config, $seats)
{
	return (float)($seats === 4 ? $config['hao_xang'] : $config['hao_xang_7']);
}

/* Nhiên liệu chọn khi thanh toán toàn khóa: 'X' xăng, 'D' dầu, '' theo hạng (B: xăng, C1/B lên C: dầu). */
function dt_tc_fuel_choice($value)
{
	$value = strtoupper(trim((string)$value));
	return in_array($value, array('X', 'D'), true) ? $value : '';
}

/* Loại nhiên liệu của 1 phần học: bài số tự động C1 luôn xăng; B lên C / CE luôn dầu. */
function dt_tc_fuel_type($hang, $part, $choice)
{
	if(in_array($hang, array('C', 'CE'), true)) return 'dau';
	if($hang === 'C1' && $part === 'td') return 'xang';
	$choice = dt_tc_fuel_choice($choice);
	if($choice === '') return $hang === 'C1' ? 'dau' : 'xang';
	return $choice === 'D' ? 'dau' : 'xang';
}

/* Định mức lít/km theo loại nhiên liệu: xăng theo xe 7/4 chỗ, dầu theo hao_dau. */
function dt_tc_fuel_per_km($config, $type, $seats)
{
	return ($type === 'dau' ? (float)$config['hao_dau'] : dt_tc_gasoline_rate($config, $seats)) / 100;
}

/* Lương học hình tự tính cho nhóm CK (B, B tự động, C1): số giờ × đơn giá/giờ. */
function dt_tc_hinh_salary($student, $config)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	if(dt_tc_group($student) !== 'CK' || in_array($hang, array('C', 'CE'), true)) return 0;
	return (int)round($config['hinh_gio'] * $config['hinh_don_gia']);
}

/**
 * Tính phiếu thanh toán tốt nghiệp cho 1 học viên.
 * Lương học đường = đơn giá × định mức km của hạng (không phụ thuộc số giờ DAT); lương học hình CK = giờ × đơn giá.
 * $input: gia_xang, gia_dau (lúc thanh toán), gia_xang_tu, gia_dau_tu (lúc tạm ứng), xe (4|7), luong_hinh (ghi đè), khau_hao, san_tho, chi_phi_khac, chieu_sinh, luong_bt (tùy chọn)
 * Trả về mảng: lines (chi tiết, có khóa 'loai'), tong_luong, tong_nhien_lieu, tam_ung, nhien_lieu_con_lai, thuc_chi.
 */
function dt_tc_calc($student, $aggregate, $config, $input, $advance)
{
	$hang = dt_norm_hang($student['hang'] ?? '');
	if(!isset(dt_tc_hang_list()[$hang])) throw new InvalidArgumentException(($student['hoten'] ?? '').': hạng '.$student['hang'].' chưa có công thức thanh toán.');
	$group = dt_tc_group($student);
	$xang = dt_tc_avg_price($input['gia_xang_tu'] ?? 0, $input['gia_xang'] ?? 0);
	$dau = dt_tc_avg_price($input['gia_dau_tu'] ?? 0, $input['gia_dau'] ?? 0);
	$seats = dt_tc_car_seats($input['xe'] ?? 0, $config);
	$choice = dt_tc_fuel_choice($input['nhien_lieu'] ?? '');
	$lines = array();
	$add = function($type, $label, $salary, $price = 0, $fuel = 0, $note = '') use (&$lines) {
		$lines[] = array('loai' => $type, 'noi_dung' => $label, 'luong' => (int)round($salary), 'gia' => (int)round($price), 'nhien_lieu' => (int)round($fuel), 'ghi_chu' => $note);
	};
	$h = function($value) { return rtrim(rtrim(number_format((float)$value, 2, ',', '.'), '0'), ','); };
	$manualHinh = (float)($input['luong_hinh'] ?? 0);

	if($group === 'BT')
	{
		$salary = isset($input['luong_bt']) && $input['luong_bt'] !== '' ? (float)$input['luong_bt'] : (float)$config['bt_'.$hang.'_luong'];
		$add('bt', 'Lương cố định nhóm BT ('.dt_tc_hang_list()[$hang].')', $salary, 0, 0, 'Nhiên liệu BT thanh toán qua HĐ XD');
	}
	else
	{
		$fuel = function($part) use ($hang, $choice, $config, $seats, $xang, $dau) {
			$type = dt_tc_fuel_type($hang, $part, $choice);
			$per = dt_tc_fuel_per_km($config, $type, $seats);
			$note = $type === 'dau' ? 'Dầu (D) · '.(float)$config['hao_dau'].' l/100km' : 'Xăng (X) · xe '.$seats.' chỗ · '.dt_tc_gasoline_rate($config, $seats).' l/100km';
			return array($type === 'dau' ? $dau : $xang, $per, $note);
		};
		list($hinhFuelPrice, , $hinhNote) = $fuel('hinh');
		$isHinh = !in_array($hang, array('C', 'CE'), true) && ($group === 'CK' || $manualHinh > 0);
		$hinhFuel = ($group === 'CK' && !in_array($hang, array('C', 'CE'), true)) ? $hinhFuelPrice * $config['hinh_lit_gio'] * $config['hinh_gio'] : 0;
		if($isHinh)
		{
			$hinhSalary = $manualHinh > 0 ? $manualHinh : dt_tc_hinh_salary($student, $config);
			$add('hinh', 'Học hình ('.$h($config['hinh_gio']).' giờ)', $hinhSalary, $hinhFuel > 0 ? $hinhFuelPrice : 0, $hinhFuel, $group === 'CK' ? 'Nhiên liệu chỉ áp dụng CK · '.trim(strtok($hinhNote, '·')) : 'Nhóm DAT không tính nhiên liệu hình');
		}
		$road = function($part, $label, $salary, $km) use ($add, $fuel) {
			list($price, $per, $note) = $fuel($part);
			$add($part, $label, $salary, $price, $price * $km * $per, $note);
		};
		if($hang === 'B1')
		{
			$road('san', 'Học đường số sàn ('.$h($config['km_b1_san']).' km × A)', $config['luong_A'] * $config['km_b1_san'], $config['km_b1_san']);
			$road('td', 'Học đường số tự động ('.$h($config['km_b1_td']).' km × B)', $config['luong_B'] * $config['km_b1_td'], $config['km_b1_td']);
		}
		elseif($hang === 'B11')
			$road('td', 'Học đường số tự động ('.$h($config['km_b11_td']).' km × B)', $config['luong_B'] * $config['km_b11_td'], $config['km_b11_td']);
		elseif($hang === 'C1')
		{
			$road('san', 'Học đường số sàn ('.$h($config['km_c1_san']).' km × C1)', $config['luong_C1'] * $config['km_c1_san'], $config['km_c1_san']);
			$road('td', 'Học đường số tự động ('.$h($config['km_c1_td']).' km × B)', $config['luong_B'] * $config['km_c1_td'], $config['km_c1_td']);
		}
		else
			$road('san', 'Học đường số sàn ('.$h($config['km_c_san']).' km × E)', $config['luong_E'] * $config['km_c_san'], $config['km_c_san']);
	}
	foreach(array('khau_hao' => 'Khấu hao xe tập lái', 'san_tho' => 'Tiền sân thô', 'chi_phi_khac' => 'Chi phí khác', 'chieu_sinh' => 'Chi phí chiêu sinh') as $key => $label)
		if((float)($input[$key] ?? 0) > 0) $add($key, $label, (float)$input[$key]);

	$salaryTotal = 0; $fuelTotal = 0;
	foreach($lines as $line) { $salaryTotal += $line['luong']; $fuelTotal += $line['nhien_lieu']; }
	// Nhóm BT: tạm ứng (thuê xe + nhiên liệu) chỉ theo dõi, nhiên liệu đã chi qua HĐ XD nên không trừ.
	$deduct = $group === 'BT' ? 0 : (int)$advance;
	$fuelRemain = $fuelTotal - $deduct;
	return array(
		'hang' => $hang, 'nhom' => $group, 'xe' => $seats, 'nhien_lieu' => $choice, 'gia_xang_bq' => (int)round($xang), 'gia_dau_bq' => (int)round($dau),
		'lines' => $lines, 'tong_luong' => $salaryTotal, 'tong_nhien_lieu' => $fuelTotal, 'tam_ung' => (int)$advance,
		'tam_ung_tru' => $deduct, 'nhien_lieu_con_lai' => $fuelRemain, 'thuc_chi' => $salaryTotal + $fuelRemain,
	);
}

/* Lít xăng / dầu theo định mức km (+ học hình CK) — dùng cho công thức tạm ứng: số lít × giá X1 / D1. */
function dt_tc_fuel_liters($student, $config, $seats = 0, $choice = '')
{
	$seats = dt_tc_car_seats($seats, $config);
	$hang = dt_norm_hang($student['hang'] ?? '');
	$group = dt_tc_group($student);
	$out = array('xang' => 0.0, 'dau' => 0.0);
	if($group === 'BT' || !isset(dt_tc_hang_list()[$hang])) return $out;
	$road = function($part, $km) use (&$out, $hang, $choice, $config, $seats) {
		$type = dt_tc_fuel_type($hang, $part, $choice);
		$out[$type] += $km * dt_tc_fuel_per_km($config, $type, $seats);
	};
	if($hang === 'B1') { $road('san', $config['km_b1_san']); $road('td', $config['km_b1_td']); }
	elseif($hang === 'B11') $road('td', $config['km_b11_td']);
	elseif($hang === 'C1') { $road('san', $config['km_c1_san']); $road('td', $config['km_c1_td']); }
	else $road('san', $config['km_c_san']);
	if($group === 'CK' && !in_array($hang, array('C', 'CE'), true))
		$out[dt_tc_fuel_type($hang, 'hinh', $choice)] += $config['hinh_lit_gio'] * $config['hinh_gio'];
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

/* So sánh tên người Việt kiểu danh sách lớp: theo TÊN (từ cuối), sau đó họ đệm. */
function dt_vn_name_cmp($a, $b)
{
	static $collator = null;
	if($collator === null) $collator = class_exists('Collator') ? new Collator('vi_VN') : false;
	$split = function($name) {
		$name = trim(preg_replace('/\s+/u', ' ', (string)$name));
		$pos = mb_strrpos($name, ' ');
		return $pos === false ? array($name, '') : array(mb_substr($name, $pos + 1), mb_substr($name, 0, $pos));
	};
	list($firstA, $restA) = $split($a); list($firstB, $restB) = $split($b);
	foreach(array(array($firstA, $firstB), array($restA, $restB)) as $pair)
	{
		$cmp = $collator ? $collator->compare($pair[0], $pair[1]) : strcasecmp($pair[0], $pair[1]);
		if($cmp !== 0) return $cmp;
	}
	return 0;
}

function dt_vn_sort_by(&$rows, $key)
{
	usort($rows, function($x, $y) use ($key) { return dt_vn_name_cmp($x[$key] ?? '', $y[$key] ?? ''); });
}

/* Đọc số tiền thành chữ tiếng Việt (VNĐ). */
function dt_vn_money_words($number)
{
	$number = (int)round($number);
	if($number <= 0) return 'Không đồng';
	$digits = array('không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín');
	$units = array('', 'nghìn', 'triệu', 'tỷ', 'nghìn tỷ', 'triệu tỷ');
	$triple = function($n, $full) use ($digits) {
		$h = intdiv($n, 100); $t = intdiv($n % 100, 10); $o = $n % 10; $out = array();
		if($h > 0 || $full) $out[] = $digits[$h].' trăm';
		if($t > 1) { $out[] = $digits[$t].' mươi'; if($o === 1) $out[] = 'mốt'; elseif($o === 5) $out[] = 'lăm'; elseif($o > 0) $out[] = $digits[$o]; }
		elseif($t === 1) { $out[] = 'mười'; if($o === 5) $out[] = 'lăm'; elseif($o > 0) $out[] = $digits[$o]; }
		elseif($o > 0) { if($h > 0 || $full) $out[] = 'lẻ'; $out[] = $digits[$o]; }
		return implode(' ', $out);
	};
	$groups = array();
	while($number > 0) { $groups[] = $number % 1000; $number = intdiv($number, 1000); }
	$parts = array();
	for($i = count($groups) - 1; $i >= 0; $i--)
	{
		if($groups[$i] === 0) continue;
		$full = $i < count($groups) - 1;
		$parts[] = trim($triple($groups[$i], $full).' '.$units[$i]);
	}
	$text = implode(' ', $parts);
	return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1).' đồng';
}
