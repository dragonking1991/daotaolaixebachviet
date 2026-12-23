<?php
/* Giá xăng dầu theo ngày: bình quân KG→MK, thiếu giá ngày thì dùng X1/X2 như cũ. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_gia_xd_ngay.php --local-db\n");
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

function gx_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

/* Áp giá ngày: có giá ngày thì thay X2 và bỏ X1; không có thì giữ nguyên X1/X2. */
$ledger = array('gia_xang_tu' => 20000, 'gia_dau_tu' => 18000, 'tam_ung' => 0, 'da_tt' => 0);
$applied = dt_gia_xd_apply(array('gia_xang' => 0, 'gia_dau' => 21000), $ledger, array('xang' => 23500, 'dau' => 0));
gx_check($applied['gia_xang'] == 23500 && $applied['gia_xang_tu'] == 0, 'Daily gasoline replaces X1/X2, got '.json_encode($applied));
gx_check($applied['gia_dau'] == 21000 && $applied['gia_dau_tu'] == 18000, 'No daily diesel keeps D1/D2, got '.json_encode($applied));
gx_check(dt_tc_avg_price($applied['gia_xang_tu'], $applied['gia_xang']) == 23500, 'Average of daily price is the daily average itself');
echo "PASS áp giá ngày + fallback X1/X2\n";

dt_gia_xd_ensure_schema();
$days = array('2099-01-01' => array(20000, 19000), '2099-01-02' => array(21000, 0), '2099-01-05' => array(25000, 20000), '2099-02-01' => array(99000, 99000));
try
{
	foreach($days as $day => $p) dt_gia_xd_upsert($day, $p[0], $p[1], 'test');
	dt_gia_xd_upsert('2099-01-02', 22000, 0, 'test');
	$row = $d->rawQueryOne('select gia_xang from #_dt_gia_xd_ngay where ngay=?', array('2099-01-02'));
	gx_check((float)$row['gia_xang'] == 22000, 'Upsert overwrites the same day');
	$avg = dt_gia_xd_avg('2099-01-01', '2099-01-31');
	gx_check($avg['xang'] == round((20000 + 22000 + 25000) / 3) && $avg['n_xang'] === 3, 'Gasoline average over entered days in range, got '.json_encode($avg));
	gx_check($avg['dau'] == round((19000 + 20000) / 2) && $avg['n_dau'] === 2, 'Diesel average ignores days without diesel price, got '.json_encode($avg));
	$none = dt_gia_xd_avg('2098-01-01', '2098-12-31');
	gx_check($none['xang'] == 0 && $none['dau'] == 0, 'No daily prices in range gives 0 (fallback to X1/X2)');
	gx_check(dt_gia_xd_avg('', '2099-01-31')['xang'] == 0, 'Missing KG gives 0');
	$threw = false;
	try { dt_gia_xd_upsert('2099-13-01', 1, 1, 'test'); } catch(InvalidArgumentException $e) { $threw = true; }
	gx_check($threw, 'Invalid date rejected');
	echo "PASS bình quân giá ngày KG→MK\n";
}
finally
{
	$d->rawQuery("delete from #_dt_gia_xd_ngay where ngay like '2099-%'");
}
echo "ALL PASS\n";
