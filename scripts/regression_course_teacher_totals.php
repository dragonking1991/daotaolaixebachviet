<?php
/* Tổng chi theo giáo viên trong 1 khóa: Đào tạo (tổng đã duyệt) và Xăng dầu (Lọc thanh toán). */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_course_teacher_totals.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
$func = new Functions($d);
require SOURCES.'daotao/config_daotao.php';
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/schema.php';
require SOURCES.'daotao/khoa.php';
require SOURCES.'daotao/taichinh.php';
require SOURCES.'xangdau/loc.php';

function ct_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

/* Xăng dầu: tổng theo GV trong 1 khóa từ danh sách học viên được duyệt thanh toán. */
$selected = array(
	array('khoa' => 'K1', 'khoa_ten' => 'K1 – Khóa một', 'gv_key' => 'gv-b', 'gv_hoten' => 'Trần Bình', 'so_tien_thanh_toan' => 300000),
	array('khoa' => 'K1', 'khoa_ten' => 'K1 – Khóa một', 'gv_key' => 'gv-a', 'gv_hoten' => 'Lê An', 'so_tien_thanh_toan' => 100000),
	array('khoa' => 'K1', 'khoa_ten' => 'K1 – Khóa một', 'gv_key' => 'gv-a', 'gv_hoten' => 'Lê An', 'so_tien_thanh_toan' => 150000.4),
	array('khoa' => 'K2', 'khoa_ten' => 'K2', 'gv_key' => 'gv-a', 'gv_hoten' => 'Lê An', 'so_tien_thanh_toan' => 999000),
	array('khoa' => '', 'gv_key' => 'gv-c', 'gv_hoten' => '', 'so_tien_thanh_toan' => 5000),
);
$options = xd_loc_course_options($selected);
ct_check($options === array('K1' => array('khoa' => 'K1', 'ten_khoa' => 'K1 – Khóa một', 'so' => 3), 'K2' => array('khoa' => 'K2', 'ten_khoa' => 'K2', 'so' => 1)), 'Course options list distinct non-empty courses, got '.json_encode($options, JSON_UNESCAPED_UNICODE));
$totals = xd_loc_course_teacher_totals($selected, 'K1');
ct_check($totals['so_hv'] === 3 && abs($totals['tong'] - 550000.4) < 0.01, 'Course total sums only K1 students, got '.json_encode($totals));
ct_check(count($totals['rows']) === 2, 'Two teachers in K1');
ct_check($totals['rows'][0]['gv_hoten'] === 'Lê An' && $totals['rows'][0]['so_hv'] === 2 && abs($totals['rows'][0]['tong'] - 250000.4) < 0.01, 'Lê An first (A–Z) with 2 HV');
ct_check($totals['rows'][1]['gv_key'] === 'gv-b' && $totals['rows'][1]['tong'] == 300000, 'Trần Bình 300.000');
$none = xd_loc_course_teacher_totals($selected, '');
ct_check($none['rows'] === array() && $none['so_hv'] === 0, 'No course chosen gives empty breakdown');
echo "PASS xăng dầu: tổng chi theo GV trong khóa\n";

/* Đào tạo: tổng đã duyệt theo GV trong khóa, tách đã chi / chờ chi. */
dt_finance_ensure_schema();
$tag = 'CT-REG-'.bin2hex(random_bytes(3));
$khoaId = 0;
try
{
	$d->insert('dt_khoa', array('ma_khoa' => $tag, 'ten_khoa' => 'Khóa '.$tag, 'hang' => 'B', 'ngaytao' => time()));
	$khoaId = (int)$d->getLastInsertId();
	$hv = array();
	foreach(array(array('HV MỘT', 'Lê An'), array('HV HAI', 'Lê An'), array('HV BA', 'Trần Bình'), array('HV BỐN', '')) as $i => $s)
	{
		$d->insert('dt_hocvien', array('id_khoa' => $khoaId, 'ma_hv' => $tag.'-'.$i, 'cccd' => '0791'.str_pad((string)$i, 8, '0', STR_PAD_LEFT), 'hoten' => $s[0], 'gv_hoten' => $s[1], 'hang' => 'B', 'ngaytao' => time()));
		$hv[$i] = (int)$d->getLastInsertId();
	}
	$entries = array(
		array($hv[0], 'tam_ung', 1000000, 1, 0),
		array($hv[0], 'thanh_toan', 2000000, 1, 1),
		array($hv[1], 'thanh_toan', 500000, 1, 0),
		array($hv[2], 'tam_ung', 700000, 1, 0),
		array($hv[2], 'thanh_toan', 900000, 0, 0),
		array($hv[3], 'tam_ung', 100000, 1, 0),
	);
	foreach($entries as $n => $e)
		$d->insert('dt_taichinh', array('id_hocvien' => $e[0], 'loai' => $e[1], 'ngay' => '2026-12-01', 'so_tien' => $e[2], 'request_key' => $tag.$n, 'duyet_boi' => $e[3] ? 'admin' : '', 'duyet_luc' => $e[3] ? time() : 0, 'chi_boi' => $e[4] ? 'kt' : '', 'chi_luc' => $e[4] ? time() : 0, 'ngaytao' => time()));

	$rows = dt_finance_approved_by_teacher($khoaId);
	$names = array_column($rows, 'gv_hoten');
	ct_check($names === array('Lê An', 'Trần Bình', ''), 'Teachers sorted A–Z, unassigned last, got '.json_encode($names, JSON_UNESCAPED_UNICODE));
	$an = $rows[0];
	ct_check($an['so_hv'] === 2 && $an['tu_sum'] == 1000000 && $an['tt_sum'] == 2500000 && $an['tong'] == 3500000, 'Lê An approved totals, got '.json_encode($an));
	ct_check($an['cho_chi'] == 1500000, 'Lê An still to pay = approved minus already paid, got '.$an['cho_chi']);
	ct_check($rows[1]['tt_sum'] == 0 && $rows[1]['tong'] == 700000, 'Unapproved payment of Trần Bình excluded');
	ct_check($an['cho_duyet'] == 0 && $rows[1]['cho_duyet'] == 900000, 'Pending (chờ duyệt) amount per teacher shown before approving, got '.json_encode($rows[1]));
	$d->insert('dt_hocvien', array('id_khoa' => $khoaId, 'ma_hv' => $tag.'-9', 'cccd' => '079199999999', 'hoten' => 'HV CHỜ', 'gv_hoten' => 'Võ Chờ', 'hang' => 'B', 'ngaytao' => time()));
	$d->insert('dt_taichinh', array('id_hocvien' => (int)$d->getLastInsertId(), 'loai' => 'tam_ung', 'ngay' => '2026-12-01', 'so_tien' => 400000, 'request_key' => $tag.'p', 'ngaytao' => time()));
	$pending = array_values(array_filter(dt_finance_approved_by_teacher($khoaId), function($r) { return $r['gv_hoten'] === 'Võ Chờ'; }));
	ct_check(count($pending) === 1 && $pending[0]['cho_duyet'] == 400000 && $pending[0]['tong'] == 0, 'Teacher with only pending entries is listed, got '.json_encode($pending, JSON_UNESCAPED_UNICODE));
	ct_check(dt_finance_approved_by_teacher(0) === array(), 'No course gives empty list');
	echo "PASS đào tạo: tổng đã duyệt theo GV trong khóa\n";
}
finally
{
	if($khoaId)
	{
		$d->rawQuery('delete f from #_dt_taichinh f inner join #_dt_hocvien h on h.id = f.id_hocvien where h.id_khoa = ?', array($khoaId));
		$d->rawQuery('delete from #_dt_hocvien where id_khoa = ?', array($khoaId));
		$d->rawQuery('delete from #_dt_khoa where id = ?', array($khoaId));
	}
}
echo "ALL PASS\n";
