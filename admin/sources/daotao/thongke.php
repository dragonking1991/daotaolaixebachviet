<?php
if(!defined('SOURCES')) die("Error");

/* ============================================================
 * Thống kê hồ sơ kiểm tra - sát hạch theo thời gian hoặc theo khóa.
 * Mỗi học viên (CCCD) rơi vào đúng một nhóm theo kết quả mới nhất:
 *   kt_chua_sh  : đã đạt kiểm tra, chưa có kết quả sát hạch
 *   sh_chua_dat : đã có kết quả sát hạch nhưng chưa đạt
 *   kt_chua_dat : đã dự kiểm tra nhưng chưa đạt (cảnh báo 6 tháng - 1 năm)
 *   sh_dat      : đã đạt sát hạch
 * Mốc thời gian của từng nhóm = ngày kiểm tra / ngày sát hạch liên quan.
 * ============================================================ */

function dt_thongke_groups()
{
	return array(
		'kt_chua_sh' => array('label' => 'Đạt kiểm tra, chưa có kết quả sát hạch', 'short' => 'Đạt kiểm tra · chưa sát hạch', 'icon' => 'hourglass-half', 'color' => 'info', 'date' => 'Ngày đạt kiểm tra'),
		'sh_chua_dat' => array('label' => 'Đã sát hạch nhưng chưa đạt', 'short' => 'Sát hạch · chưa đạt', 'icon' => 'redo', 'color' => 'warning', 'date' => 'Ngày sát hạch'),
		'kt_chua_dat' => array('label' => 'Đã dự kiểm tra nhưng chưa đạt', 'short' => 'Kiểm tra · chưa đạt', 'icon' => 'exclamation-triangle', 'color' => 'danger', 'date' => 'Ngày kiểm tra'),
		'sh_dat' => array('label' => 'Đã đạt sát hạch', 'short' => 'Đã đạt sát hạch', 'icon' => 'award', 'color' => 'success', 'date' => 'Ngày sát hạch'),
	);
}

function dt_thongke_filters()
{
	$groups = dt_thongke_groups();
	$tab = dt_req('nhom', 'kt_chua_sh');
	$date = function($key) { $v = dt_req($key); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : ''; };
	return array(
		'nhom' => isset($groups[$tab]) ? $tab : 'kt_chua_sh',
		'id_khoa' => (int)dt_req('id_khoa', 0),
		'hang' => strtoupper(dt_req('hang')),
		'tu_ngay' => $date('tu_ngay'),
		'den_ngay' => $date('den_ngay'),
		'keyword' => dt_req('keyword'),
		'canh_bao' => dt_req('canh_bao') === '1' ? '1' : '',
	);
}

/* Cảnh báo cho hồ sơ chưa đạt kiểm tra: 6 tháng < thời gian < 1 năm; từ 1 năm trở lên là quá hạn. */
function dt_thongke_warning($date, $today = null)
{
	if($date === '' || $date === null) return '';
	$today = $today ?: date('Y-m-d');
	if($date <= date('Y-m-d', strtotime($today.' -1 year'))) return 'over';
	if($date < date('Y-m-d', strtotime($today.' -6 months'))) return 'warn';
	return '';
}

/* Gom kết quả kiểm tra / sát hạch theo CCCD rồi phân nhóm. Trả về mảng nhóm => danh sách dòng. */
function dt_thongke_build($examRows, $shRows, $today = null)
{
	$students = array();
	foreach($examRows as $r)
	{
		$cccd = dt_normalize_cccd($r['cccd'] ?? '');
		$date = (string)($r['ngay_kt'] ?? '');
		if($cccd === '' || $date === '') continue;
		$students[$cccd]['exam'][] = array('date' => $date, 'pass' => dt_kythi_result_status($r) === 'dat', 'absent' => dt_kythi_result_status($r) === 'vang', 'row' => $r);
	}
	foreach($shRows as $r)
	{
		$cccd = dt_normalize_cccd($r['cccd'] ?? '');
		if($cccd === '') continue;
		$kl = (string)(($r['ket_luan'] ?? '') !== '' ? $r['ket_luan'] : ($r['ket_qua'] ?? ''));
		if($kl === '') continue;
		$students[$cccd]['sh'][] = array('date' => dt_sathach_date_key($r['ngay_sh'] ?? ''), 'pass' => $kl !== '' && dt_sathach_pass_label($kl), 'row' => $r, 'kl' => $kl);
	}
	$out = array_fill_keys(array_keys(dt_thongke_groups()), array());
	foreach($students as $cccd => $s)
	{
		$exam = $s['exam'] ?? array();
		$sh = $s['sh'] ?? array();
		$pick = function($list, $wantPass) {
			$best = null;
			foreach($list as $e)
				if($e['pass'] === $wantPass && ($best === null || strcmp($e['date'], $best['date']) > 0)) $best = $e;
			return $best;
		};
		$shPass = $pick($sh, true);
		$shFail = $pick($sh, false);
		$examPass = $pick($exam, true);
		$examFail = null;
		foreach($exam as $e) if(!$e['pass'] && !$e['absent'] && ($examFail === null || strcmp($e['date'], $examFail['date']) > 0)) $examFail = $e;

		if($shPass) { $group = 'sh_dat'; $ev = $shPass; $kl = $shPass['kl']; }
		elseif($shFail) { $group = 'sh_chua_dat'; $ev = $shFail; $kl = $shFail['kl']; }
		elseif($examPass) { $group = 'kt_chua_sh'; $ev = $examPass; $kl = 'Đạt kiểm tra'; }
		elseif($examFail) { $group = 'kt_chua_dat'; $ev = $examFail; $kl = (string)($examFail['row']['ket_luan'] ?: 'Chưa đạt'); }
		else continue;

		$r = $ev['row'];
		$out[$group][] = array(
			'cccd' => $cccd, 'hoten' => (string)$r['hoten'], 'hang' => (string)$r['hang'], 'id_khoa' => (int)$r['id_khoa'],
			'ma_khoa' => (string)$r['ma_khoa'], 'ten_khoa' => (string)($r['ten_khoa'] ?? ''), 'giaovien' => (string)$r['giaovien'],
			'date' => $ev['date'], 'ket_luan' => $kl,
			'so_lan' => $group === 'kt_chua_dat' ? count($exam) : ($group === 'sh_chua_dat' ? count($sh) : 1),
			'warning' => $group === 'kt_chua_dat' ? dt_thongke_warning($ev['date'], $today) : '',
		);
	}
	foreach($out as $group => &$list)
	{
		usort($list, function($a, $b) use ($group) {
			$c = $group === 'kt_chua_dat' ? strcmp($a['date'], $b['date']) : strcmp($b['date'], $a['date']);
			return $c ?: strcmp($a['hoten'], $b['hoten']);
		});
	}
	unset($list);
	return $out;
}

/* Áp dụng bộ lọc khóa / hạng / thời gian / từ khóa sau khi phân nhóm kết quả. */
function dt_thongke_apply_filters($groups, $f)
{
	$kw = $f['keyword'] !== '' ? dt_strip_diacritics(mb_strtolower($f['keyword'], 'UTF-8')) : '';
	$hang = strtoupper(trim((string)($f['hang'] ?? '')));
	foreach($groups as $key => $list)
	{
		$groups[$key] = array_values(array_filter($list, function($r) use ($f, $kw, $hang) {
			if($f['id_khoa'] && $r['id_khoa'] !== $f['id_khoa']) return false;
			$rowHang = strtoupper(trim($r['hang']));
			if($hang !== '' && ($rowHang === '' ? 'NONE' : $rowHang) !== $hang) return false;
			if($f['tu_ngay'] !== '' && ($r['date'] === '' || $r['date'] < $f['tu_ngay'])) return false;
			if($f['den_ngay'] !== '' && ($r['date'] === '' || $r['date'] > $f['den_ngay'])) return false;
			if($kw !== '' && strpos(dt_strip_diacritics(mb_strtolower($r['hoten'], 'UTF-8')).' '.$r['cccd'], $kw) === false) return false;
			return true;
		}));
	}
	return $groups;
}

function dt_thongke_load($f)
{
	global $d;
	$examRows = $d->rawQuery("select h.cccd,h.id_khoa,h.hoten,h.hang,h.ma_khoa,h.ten_khoa,h.giaovien,h.ket_qua_tong,h.ket_luan,h.lt,h.co_ket_qua,ky.ngay_kt from #_dt_ky_thi_hv h join #_dt_ky_thi ky on ky.id=h.id_ky where h.co_ket_qua=1 and ky.ngay_kt is not null");
	$shRows = $d->rawQuery("select cccd,id_khoa,hoten,hang,ma_khoa,ten_khoa,giaovien,ngay_sh,ket_luan,ket_qua from #_dt_sat_hach");
	return dt_thongke_apply_filters(dt_thongke_build($examRows ?: array(), $shRows ?: array()), $f);
}

function dt_thongke_list()
{
	global $thongke_groups, $thongke_filters, $thongke_items, $thongke_total, $thongke_courses, $thongke_warn, $thongke_shown, $thongke_hangs;
	$thongke_filters = dt_thongke_filters();
	$thongke_courses = dt_khoa_options();
	$thongke_groups = dt_thongke_load(array_merge($thongke_filters, array('hang' => '')));
	$thongke_hangs = array();
	foreach($thongke_groups as $list) foreach($list as $row)
	{
		$hang = strtoupper(trim($row['hang']));
		$thongke_hangs[$hang === '' ? 'NONE' : $hang] = $hang === '' ? 'Chưa có hạng' : $hang;
	}
	if($thongke_filters['hang'] !== '' && !isset($thongke_hangs[$thongke_filters['hang']]))
		$thongke_hangs[$thongke_filters['hang']] = $thongke_filters['hang'] === 'NONE' ? 'Chưa có hạng' : $thongke_filters['hang'];
	ksort($thongke_hangs, SORT_NATURAL);
	$thongke_groups = dt_thongke_apply_filters($thongke_groups, $thongke_filters);
	$items = $thongke_groups[$thongke_filters['nhom']];
	$thongke_warn = array('warn' => 0, 'over' => 0);
	foreach($thongke_groups['kt_chua_dat'] as $r) if($r['warning'] !== '') $thongke_warn[$r['warning']]++;
	if($thongke_filters['nhom'] === 'kt_chua_dat' && $thongke_filters['canh_bao'] === '1')
		$items = array_values(array_filter($items, function($r) { return $r['warning'] !== ''; }));
	$thongke_total = count($items);
	$thongke_items = array_slice($items, 0, 500);
	$thongke_shown = count($thongke_items);
}

function dt_thongke_export()
{
	$f = dt_thongke_filters();
	$groups = dt_thongke_load($f);
	$meta = dt_thongke_groups();
	$rows = $groups[$f['nhom']];
	if($f['nhom'] === 'kt_chua_dat' && $f['canh_bao'] === '1') $rows = array_values(array_filter($rows, function($r) { return $r['warning'] !== ''; }));
	$headers = array('STT', 'Họ và tên', 'CCCD', 'Hạng', 'Mã khóa', 'Giáo viên', $meta[$f['nhom']]['date'], 'Kết quả', 'Số lần', 'Cảnh báo');
	$out = array(); $stt = 1;
	foreach($rows as $r)
		$out[] = array($stt++, $r['hoten'], $r['cccd'], $r['hang'], $r['ma_khoa'], $r['giaovien'], $r['date'] !== '' ? date('d/m/Y', strtotime($r['date'])) : '', $r['ket_luan'], $r['so_lan'],
			$r['warning'] === 'warn' ? 'Trên 6 tháng' : ($r['warning'] === 'over' ? 'Quá 1 năm' : ''));
	dt_audit('export', 'thongke', count($out), $f['nhom']);
	dt_xlsx_simple('Thong ke', 'thong-ke-'.$f['nhom'].'-'.date('Ymd_His').'.xlsx', $headers, $out, array(2, 3));
}
