<?php
if(!defined('SOURCES')) die("Error");
require_once dirname(__DIR__,3).'/libraries/course_options.php';

/* ============================ Helpers dùng chung ============================ */

function xd_mb_lower($s)
{
	return function_exists('mb_strtolower') ? mb_strtolower((string)$s, 'UTF-8') : strtolower((string)$s);
}

function xd_mb_sub($s, $start, $len)
{
	return function_exists('mb_substr') ? mb_substr((string)$s, $start, $len, 'UTF-8') : substr((string)$s, $start, $len);
}

function xd_norm_header($label)
{
	$label = xd_mb_lower(trim((string)$label));
	$search  = array('à','á','ả','ã','ạ','ă','ằ','ắ','ẳ','ẵ','ặ','â','ầ','ấ','ẩ','ẫ','ậ','đ','è','é','ẻ','ẽ','ẹ','ê','ề','ế','ể','ễ','ệ','ì','í','ỉ','ĩ','ị','ò','ó','ỏ','õ','ọ','ô','ồ','ố','ổ','ỗ','ộ','ơ','ờ','ớ','ở','ỡ','ợ','ù','ú','ủ','ũ','ụ','ư','ừ','ứ','ử','ữ','ự','ỳ','ý','ỷ','ỹ','ỵ');
	$replace = array('a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','d','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y');
	$label = str_replace($search, $replace, $label);
	return preg_replace('/[^a-z0-9]+/', '', $label);
}

function xd_normalize_cccd($value)
{
	return preg_replace('/\D+/', '', (string)$value);
}

/* Chuẩn hóa mã nhóm/hạng trong khóa XD để phân nhóm nội bộ. */
function xd_course_rank_label($courseCode)
{
	$normalized = preg_replace('/[^a-z0-9]+/', '', xd_mb_lower(trim((string)$courseCode)));
	if(preg_match('/(?:^|[0-9])(bss|btd|c1|ce|c)$/', $normalized, $match))
	{
		$labels = array('bss'=>'B số sàn','btd'=>'B tự động','c1'=>'C1','ce'=>'CE','c'=>'C');
		return $labels[$match[1]] ?? '';
	}
	return '';
}

/* Mã khóa Đào tạo thuộc hạng CE (vd 79044K261009 = K136-CE); cache theo request. */
function xd_ce_course_codes()
{
	static $codes = null;
	if($codes !== null) return $codes;
	global $d;
	$codes = array();
	try
	{
		$rows = $d->rawQuery("select ma_khoa from #_dt_khoa where upper(trim(hang)) = 'CE'");
		foreach(is_array($rows) ? $rows : array() as $row)
		{
			$code = trim((string)($row['ma_khoa'] ?? ''));
			if($code !== '' && preg_match('/^[A-Za-z0-9 ._()\/-]+$/', $code)) $codes[] = $code;
		}
	}
	catch(Exception $error) { }
	return $codes;
}

/* Điều kiện SQL loại học viên khóa CE khỏi luồng thanh toán B/C: mã khóa kết thúc bằng CE,
   hoặc mã khóa Đào tạo thuộc khóa hạng CE. */
function xd_not_ce_sql($column = 'khoa')
{
	$sql = "lower(replace(replace(replace(trim($column),' ',''),'-',''),'_','')) not like '%ce'";
	$codes = xd_ce_course_codes();
	if($codes)
	{
		$quoted = array_map(function($code) { return "'".$code."'"; }, $codes);
		$sql .= " and trim($column) not in (".implode(',', $quoted).")";
	}
	return "($sql)";
}

/* Tên khóa Đào tạo chỉ áp dụng cho mã khóa thật; mã nhóm/hạng XD giữ nguyên. */
function xd_course_name_map($courseCodes)
{
	global $d;
	$codes = array_values(array_unique(array_filter(array_map(function($code) { return trim((string)$code); }, (array)$courseCodes), function($code) { return $code !== ''; })));
	$names = array();
	$lookupCodes = array();
	foreach($codes as $code)
	{
		if(xd_course_rank_label($code) !== '') $names[$code] = $code;
		else $lookupCodes[] = $code;
	}
	if($lookupCodes)
	{
		try
		{
			$marks = implode(',', array_fill(0, count($lookupCodes), '?'));
			$rows = $d->rawQuery("select ma_khoa, ten_khoa from #_dt_khoa where ma_khoa in ($marks)", $lookupCodes);
			foreach(is_array($rows) ? $rows : array() as $row)
			{
				$code = trim((string)($row['ma_khoa'] ?? ''));
				$name = trim((string)($row['ten_khoa'] ?? ''));
				if($code !== '' && $name !== '') $names[$code] = $name;
			}
		}
		catch(Exception $error) { }
	}
	foreach($codes as $code) if(!isset($names[$code])) $names[$code] = $code;
	return $names;
}

function xd_course_display_name($courseCode, $nameMap = array())
{
	$courseCode = trim((string)$courseCode);
	if($courseCode === '') return '—';
	if(xd_course_rank_label($courseCode) !== '') return $courseCode;
	$name = trim((string)($nameMap[$courseCode] ?? ''));
	return $name !== '' ? $name : $courseCode;
}

/* Tên khóa dùng trong file in/xuất (có cache theo request). */
function xd_course_print_name($courseCode)
{
	static $cache = array();
	$courseCode = trim((string)$courseCode);
	if($courseCode === '') return '';
	if(!array_key_exists($courseCode, $cache)) $cache += xd_course_name_map(array($courseCode));
	return xd_course_display_name($courseCode, $cache);
}

/* Khóa định danh giáo viên theo TÊN (các file import không có CCCD giáo viên). */
function xd_gv_key($name)
{
	$name = xd_mb_lower(trim((string)$name));
	if($name === '') return '';
	$search  = array('à','á','ả','ã','ạ','ă','ằ','ắ','ẳ','ẵ','ặ','â','ầ','ấ','ẩ','ẫ','ậ','đ','è','é','ẻ','ẽ','ẹ','ê','ề','ế','ể','ễ','ệ','ì','í','ỉ','ĩ','ị','ò','ó','ỏ','õ','ọ','ô','ồ','ố','ổ','ỗ','ộ','ơ','ờ','ớ','ở','ỡ','ợ','ù','ú','ủ','ũ','ụ','ư','ừ','ứ','ử','ữ','ự','ỳ','ý','ỷ','ỹ','ỵ');
	$replace = array('a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','d','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y');
	$name = str_replace($search, $replace, $name);
	$name = preg_replace('/[^a-z0-9\s]+/', ' ', $name);
	$name = preg_replace('/\s+/', ' ', trim($name));
	$name = preg_replace('/^(thay|co)\s+/', '', $name);
	return trim($name);
}

/* Khóa sắp xếp theo tên (từ cuối) rồi đến họ tên đầy đủ. */
function xd_gv_sort_key($name)
{
	$key = xd_gv_key($name);
	$pos = strrpos($key, ' ');
	return ($pos === false ? $key : substr($key, $pos + 1)).' '.$key;
}

function xd_gv_name_compare($nameA, $keyA, $nameB, $keyB)
{
	$compare = strcmp(xd_gv_sort_key((string)$nameA), xd_gv_sort_key((string)$nameB));
	return $compare !== 0 ? $compare : strcmp(xd_gv_key((string)$keyA), xd_gv_key((string)$keyB));
}

function xd_cccd_variants($cccd)
{
	$cccd = xd_normalize_cccd($cccd);
	$variants = array($cccd);
	if(strlen($cccd) == 11) $variants[] = '0'.$cccd;
	elseif(strlen($cccd) == 12 && substr($cccd, 0, 1) === '0') $variants[] = substr($cccd, 1);
	return array_values(array_unique(array_filter($variants, function($v){ return $v !== ''; })));
}

function xd_hocvien_order_clause($byName = false)
{
	if($byName) return "substring_index(trim(ho_ten), ' ', -1) asc, trim(ho_ten) asc, id asc";
	// Khóa khai giảng sớm được thanh toán trước; khóa chưa có ngày khai giảng xếp cuối.
	return "coalesce((select min(k.ngay_khaigiang) from #_dt_khoa k where k.ngay_khaigiang is not null and (k.ma_khoa = #_xd_hocvien.khoa or k.ten_khoa = #_xd_hocvien.khoa)), '9999-12-31') asc, lower(trim(khoa)) asc, lan_import asc, thu_tu_file asc, id asc";
}

function xd_username()
{
	global $login_admin;
	return isset($_SESSION[$login_admin]['username']) ? $_SESSION[$login_admin]['username'] : '';
}

/**
 * Đọc cột "hợp lệ" (note1) của file hóa đơn XD -> 0/1.
 * Cột này dùng dấu "x" để đánh dấu RÕ RÀNG là hợp lệ; để trống nghĩa là KHÔNG hợp lệ.
 * Ngoại lệ: nếu file hoàn toàn không có cột này (map thiếu 'hople') -> mặc định hợp lệ (1)
 * để không phá vỡ các file import cũ chưa từng có cột này.
 * Lưu ý: loại bỏ mọi khoảng trắng kể cả non-breaking space (\xC2\xA0 hay xuất hiện khi copy từ Excel/Web)
 * trước khi so sánh, và chỉ cần ô chứa chữ "x" (không phân biệt hoa/thường) là coi như đã đánh dấu.
 */
function xd_hople_from_cell($sheet, $map, $row)
{
	if(!isset($map['hople'])) return 1;
	$raw = (string)xd_val($sheet, $map, 'hople', $row);
	$clean = preg_replace('/[\s\x{00A0}]+/u', '', $raw);
	if($clean === '') return 0;
	$clean = xd_mb_lower($clean);
	if(strpos($clean, 'x') !== false) return 1;
	$validValues = array('co', 'có', '1', 'yes', 'true', 'dat', 'đạt', 'ok');
	return in_array($clean, $validValues, true) ? 1 : 0;
}

/* Sao lưu toàn bộ bảng XD ra JSON (thư mục backups/ bị chặn truy cập web) trước khi xóa hàng loạt. */
function xd_backup_table_json($table, $tag)
{
	global $d;
	if(!in_array($table, array('xd_hocvien', 'xd_hoadon'), true)) return '';
	$directory = dirname(dirname(dirname(__DIR__))).'/backups';
	if(!is_dir($directory) && !mkdir($directory, 0775, true)) return '';
	$rows = $d->rawQuery('select * from #_'.$table.' order by id');
	if(!is_array($rows)) return '';
	$file = $directory.'/xd_'.$tag.'_'.date('Ymd_His').'_'.bin2hex(random_bytes(4)).'.json';
	$json = json_encode(array('action' => 'delete_all', 'table' => $table, 'rows' => $rows), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
	if($json === false || file_put_contents($file, $json, LOCK_EX) !== strlen($json)) return '';
	@chmod($file, 0600);
	/* Ảnh chụp trước import/hoàn tác: giữ 20 bản gần nhất mỗi loại để không đầy ổ đĩa. */
	if(strpos($tag, 'imp_') === 0 || $tag === 'pre_undo')
	{
		$same = glob($directory.'/xd_'.$tag.'_*.json') ?: array();
		if(count($same) > 20)
		{
			usort($same, function($a, $b) { return filemtime($b) - filemtime($a); });
			foreach(array_slice($same, 20) as $old) @unlink($old);
		}
	}
	return basename($file);
}

/* Hiển thị ngày theo dd/mm/yyyy cho mọi định dạng đã lưu (yyyy-mm-dd, d/m/yyyy, d-m-yyyy); giá trị lạ giữ nguyên. */
function xd_display_date($value)
{
	$value = trim((string)$value);
	if($value === '' || strpos($value, '0000-00-00') === 0) return '';
	if(preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T].*)?$/', $value, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]))
		return sprintf('%02d/%02d/%04d', $m[3], $m[2], $m[1]);
	if(preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3]))
		return sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
	return $value;
}
