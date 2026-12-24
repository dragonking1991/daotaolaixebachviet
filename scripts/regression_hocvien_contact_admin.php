<?php
/* Admin QL Đào tạo → Học viên: tìm theo SĐT / biển số và thống kê liên hệ theo khóa. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_hocvien_contact_admin.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
$func = new Functions($d);
require_once LIBRARIES.'daotao_lib.php';
require SOURCES.'daotao/schema.php';
require SOURCES.'daotao/export.php';
require SOURCES.'daotao/hocvien.php';

function hc_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

dt_ensure_hocvien_contact_cols();
hc_check(dt_hocvien_has_contact(), 'Contact columns detected');

$tag = 'HC-REG-'.bin2hex(random_bytes(3));
$idKhoa = 0;
try
{
	$d->insert('dt_khoa', array('ma_khoa' => $tag, 'ten_khoa' => 'Khóa '.$tag, 'hang' => 'B', 'ngaytao' => time()));
	$idKhoa = (int)$d->getLastInsertId();
	$rows = array(
		array('0912000111', '51A-999.88'),
		array('', '51A99977'),
		array('0', ''),
	);
	foreach($rows as $i => $r)
		$d->insert('dt_hocvien', array('id_khoa' => $idKhoa, 'ma_hv' => $tag.'-'.$i, 'cccd' => '0791999990'.$i, 'hoten' => 'HỌC VIÊN '.$i, 'sdt' => $r[0], 'bien_so' => $r[1], 'ngaytao' => time()));

	$find = function($kw) use ($d, $idKhoa) {
		$_REQUEST = array('id_khoa' => $idKhoa, 'keyword' => $kw);
		list($where, $params) = dt_hocvien_where();
		return array_column($d->rawQuery("select h.ma_hv from #_dt_hocvien h where 1 $where order by h.ma_hv", $params), 'ma_hv');
	};
	hc_check($find('0912000111') === array($tag.'-0'), 'Search by phone');
	hc_check($find('51A99988') === array($tag.'-0'), 'Search by plate ignores dash/dot in stored plate');
	hc_check($find('51a-999.77') === array($tag.'-1'), 'Search by plate ignores dash/dot and case in keyword');
	hc_check($find('HỌC VIÊN 2') === array($tag.'-2'), 'Name search still works');
	echo "PASS search\n";

	$stats = dt_hocvien_contact_stats($idKhoa);
	hc_check($stats === array('tong' => 3, 'co_sdt' => 1, 'co_bien_so' => 2), 'Stats count only real values, got '.json_encode($stats));
	hc_check(dt_hocvien_contact_stats(0) === null && dt_hocvien_contact_stats(-1) === null, 'No stats without a specific course');
	echo "PASS stats\n";

	require_once SOURCES.'daotao/crud.php';
	$formFields = dt_crud_context('hocvien')['fields'];
	hc_check(isset($formFields['sdt'], $formFields['bien_so']), 'Learner edit form has phone and plate fields');
	echo "PASS edit form\n";
}
finally
{
	$_REQUEST = array();
	if($idKhoa)
	{
		$d->rawQuery("delete from #_dt_hocvien where id_khoa = ?", array($idKhoa));
		$d->rawQuery("delete from #_dt_khoa where id = ?", array($idKhoa));
	}
}
echo "ALL PASS\n";
