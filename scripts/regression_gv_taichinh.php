<?php
/* Cổng GV – tra cứu tạm ứng / thanh toán: chỉ giao dịch đã duyệt của HV thuộc GV, nhóm CK/BT/DAT, trạng thái Chờ chi / Đã chi, lọc khóa. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_gv_taichinh.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
require LIBRARIES.'daotao_lib.php';
require LIBRARIES.'gv_taichinh_lib.php';
$d = new PDODb($config['database']);

function gt_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
function gt_q($sql, $params = array())
{
	global $d;
	$r = $d->rawQuery($sql, $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException(json_encode($d->getLastError()));
	return $r;
}
foreach(array('dt_khoa', 'dt_hocvien', 'dt_taichinh', 'xd_hocvien') as $table)
{
	$def = gt_q('show create table #_'.$table);
	gt_q(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $def[0]['Create Table']));
}
gt_q("insert into #_dt_khoa (id,ma_khoa,ten_khoa,hang,he_daotao) values (1,'K01','Khóa 01','B','ck'),(2,'K02','Khóa 02','B','bt')");
gt_q("insert into #_dt_hocvien (id,id_khoa,hoten,cccd,hang,gv_key,gv_hoten,he_daotao) values
	(1,1,'An CK','001','B1','gv-a','GV A',''),
	(2,1,'Bình C','002','C','gv-a','GV A',''),
	(3,2,'Chi BT','003','B11','gv-a','GV A',''),
	(4,1,'Dũng khác GV','004','B1','gv-b','GV B',''),
	(5,1,'Em fallback','005','B1','','','ck')");
gt_q("insert into #_xd_hocvien (id,ho_ten,cccd,khoa,gv_key,gv_hoten) values (1,'Em fallback','005','K01','gv-a','GV A')");
$now = time();
gt_q("insert into #_dt_taichinh (id,id_hocvien,loai,ngay,so_tien,duyet_luc,chi_luc,chi_boi,request_key) values
	(1,1,'tam_ung','2026-12-01',1000000,$now,0,'','rk1'),
	(2,1,'thanh_toan','2026-12-20',2500000,$now,$now,'ketoan','rk2'),
	(3,2,'tam_ung','2026-12-02',700000,0,0,'','rk3'),
	(4,3,'tam_ung','2026-12-03',800000,$now,0,'','rk4'),
	(5,4,'tam_ung','2026-12-04',900000,$now,0,'','rk5'),
	(6,5,'tam_ung','2026-12-05',600000,$now,0,'','rk6')");

$rows = dt_portal_taichinh_rows('gv-a');
$ids = array_map('intval', array_column($rows, 'id'));
sort($ids);
gt_check($ids === array(1, 2, 4, 6), 'chỉ GD đã duyệt của HV thuộc gv-a (kể cả fallback xd): '.json_encode($ids));
$byId = array_column($rows, null, 'id');
gt_check($byId[1]['nhom'] === 'CK' && $byId[4]['nhom'] === 'BT' && $byId[6]['nhom'] === 'CK', 'nhóm CK/BT đúng');
gt_check($byId[1]['trang_thai'] === 'cho_chi' && $byId[2]['trang_thai'] === 'da_chi', 'trạng thái Chờ chi / Đã chi');
gt_check($byId[1]['ma_khoa'] === 'K01' && $byId[1]['hoten'] === 'An CK', 'kèm khóa, tên HV');

$k2 = dt_portal_taichinh_rows('gv-a', 2);
gt_check(array_column($k2, 'id') == array(4), 'lọc theo khóa 2');

$sum = dt_portal_taichinh_summary($rows);
gt_check($sum['tam_ung'] == 2400000 && $sum['thanh_toan'] == 2500000 && $sum['da_chi'] == 2500000 && $sum['cho_chi'] == 2400000 && $sum['so_gd'] == 4, 'tổng: '.json_encode($sum));

gt_check(dt_portal_taichinh_rows('gv-b')[0]['id'] == 5 && count(dt_portal_taichinh_rows('gv-b')) === 1, 'gv-b chỉ thấy GD của mình');
try { dt_portal_taichinh_rows(''); $threw = false; } catch(InvalidArgumentException $e) { $threw = true; }
gt_check($threw, 'thiếu gv_key phải báo lỗi');

$dat = dt_portal_tc_group(array('hang' => 'C', 'he_daotao' => 'ck'));
gt_check($dat === 'DAT', 'hạng C luôn DAT');
echo "ALL PASS\n";
