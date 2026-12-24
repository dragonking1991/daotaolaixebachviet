<?php
/* Cabin: liên kết danh sách học viên từ khóa đào tạo (Hồ sơ & nguồn lực). */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_cabin_daotao_link.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
$func = new Functions($d);
require SOURCES.'cabin/daotao_link.php';

function cl_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

cabin_dt_link_ensure_column();
$cols = array_column($d->rawQuery("show columns from table_cabin_khoahoc"), 'Field');
cl_check(in_array('dt_khoa_ids', $cols, true), 'cabin_khoahoc needs dt_khoa_ids');
echo "PASS schema dt_khoa_ids\n";

cl_check(cabin_dt_parse_ids(array('5', 'x', '5', '0', '-3', '7')) === array(5, 7), 'Parse keeps unique positive ids');
cl_check(cabin_dt_decode_ids('[3,"4",3]') === array(3, 4) && cabin_dt_decode_ids('') === array() && cabin_dt_decode_ids('bad') === array(), 'Decode stored ids');
echo "PASS id parsing\n";

$tag = 'CL-REG-'.bin2hex(random_bytes(3));
$khoaIds = array(); $cabinId = 0;
try
{
	foreach(array('A', 'B') as $suffix)
	{
		$d->insert('dt_khoa', array('ma_khoa' => $tag.$suffix, 'ten_khoa' => 'Khóa '.$tag.$suffix, 'hang' => 'B', 'ngaytao' => time()));
		$khoaIds[$suffix] = (int)$d->getLastInsertId();
	}
	$students = array(
		array('A', '079100000001', 'NGUYỄN VĂN MỘT', '01/02/1990', 'B1', 'PHẠM THỊ THU'),
		array('A', '079100000002', 'TRẦN THỊ HAI', '03/04/1991', 'B1', 'VŨ VĂN SƠN'),
		array('B', '079100000003', 'LÊ VĂN BA', '05/06/1992', 'C1', ''),
		array('B', '079100000001', 'NGUYỄN VĂN MỘT', '01/02/1990', 'B1', 'PHẠM THỊ THU'),
	);
	foreach($students as $i => $s)
		$d->insert('dt_hocvien', array('id_khoa' => $khoaIds[$s[0]], 'ma_hv' => $tag.'-'.$i, 'cccd' => $s[1], 'hoten' => $s[2], 'ngaysinh' => $s[3], 'hang' => $s[4], 'nguoi_gioithieu' => $s[5], 'ngaytao' => time()));

	$d->insert('cabin_khoahoc', array('ten' => 'Cabin '.$tag, 'ngay_batdau' => '2026-12-01', 'ngay_ketthuc' => '2026-12-31', 'suc_chua_ca' => 3, 'ngaytao' => time(), 'hienthi' => 1));
	$cabinId = (int)$d->getLastInsertId();
	$d->insert('product', array('tenvi' => 'TRẦN THỊ HAI (cũ)', 'cccd' => '079100000002', 'hang' => 'B1', 'type' => 'cabin', 'id_cabin_khoahoc' => $cabinId, 'hienthi' => 1, 'stt' => 9, 'ngaytao' => 1));
	$existingId = (int)$d->getLastInsertId();
	$d->insert('product', array('tenvi' => 'HỌC VIÊN NHẬP TAY', 'cccd' => '079100000099', 'hang' => 'TÊN NHẬP TAY', 'type' => 'cabin', 'id_cabin_khoahoc' => $cabinId, 'hienthi' => 1, 'stt' => 1, 'ngaytao' => 1));

	$result = cabin_dt_sync($cabinId, array($khoaIds['A'], $khoaIds['B']));
	cl_check($result['added'] === 2 && $result['updated'] === 1, 'Sync adds new CCCDs once and updates existing, got '.json_encode($result));
	$rows = $d->rawQuery("select id, cccd, tenvi, ngaysinh, hang from #_product where type = 'cabin' and id_cabin_khoahoc = ? order by cccd", array($cabinId));
	cl_check(count($rows) === 4, 'Cabin course has 4 students (3 linked + 1 manual), got '.count($rows));
	$byCccd = array_column($rows, null, 'cccd');
	cl_check($byCccd['079100000002']['tenvi'] === 'TRẦN THỊ HAI' && $byCccd['079100000002']['ngaysinh'] === '03/04/1991', 'Existing cabin student refreshed from training data');
	cl_check((int)$byCccd['079100000002']['id'] === $existingId && $byCccd['079100000002']['hang'] === 'VŨ VĂN SƠN', 'Re-sync replaces the old licence code with the submitter without replacing the roster row');
	cl_check($byCccd['079100000001']['hang'] === 'PHẠM THỊ THU', 'New cabin student receives the training submitter');
	cl_check($byCccd['079100000003']['hang'] === '', 'Missing submitter stays blank even when a licence class is present');
	cl_check($byCccd['079100000099']['hang'] === 'TÊN NHẬP TAY', 'Unmatched manual submitter is unchanged');
	echo "PASS sync adds/updates without duplicates and keeps manual rows\n";

	$again = cabin_dt_sync($cabinId, array($khoaIds['A'], $khoaIds['B']));
	cl_check($again['added'] === 0 && $again['updated'] === 3, 'Re-sync is idempotent, got '.json_encode($again));
	cl_check((int)$d->rawQueryOne("select count(*) n from #_product where type='cabin' and id_cabin_khoahoc = ?", array($cabinId))['n'] === 4, 'No duplicates after re-sync');
	echo "PASS re-sync idempotent\n";

	$empty = cabin_dt_sync($cabinId, array());
	cl_check($empty['added'] === 0 && $empty['updated'] === 0, 'No linked course is a no-op');
	echo "PASS empty link no-op\n";
}
finally
{
	if($cabinId) { $d->rawQuery("delete from #_product where type = 'cabin' and id_cabin_khoahoc = ?", array($cabinId)); $d->rawQuery('delete from #_cabin_khoahoc where id = ?', array($cabinId)); }
	foreach($khoaIds as $id) { $d->rawQuery('delete from #_dt_hocvien where id_khoa = ?', array($id)); $d->rawQuery('delete from #_dt_khoa where id = ?', array($id)); }
}
echo "ALL PASS\n";
