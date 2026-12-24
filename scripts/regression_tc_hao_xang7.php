<?php
/* Định mức xăng xe 7 chỗ và dầu mặc định 13 L/100km; cấu hình đã lưu 14 (mặc định cũ) được nâng về 13, giá trị tự nhập khác giữ nguyên. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_tc_hao_xang7.php --local-db\n");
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
require SOURCES.'daotao/ops.php';
require SOURCES.'daotao/taichinh_calc.php';

function hx_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
$original = dt_setting_get('taichinh_tinh', null);
try {
	dt_setting_set('taichinh_tinh', '');
	hx_check(dt_tc_gasoline_rate(dt_tc_config(), 7) == 13, 'mặc định xe 7 chỗ phải là 13');
	hx_check(dt_tc_gasoline_rate(dt_tc_config(), 4) == 11, 'xe 4 chỗ giữ 11');

	dt_setting_set('taichinh_tinh', json_encode(array('hao_xang_7' => 14, 'hao_xang' => 12)));
	dt_tc_migrate_hao_xang7();
	$cfg = dt_tc_config();
	hx_check($cfg['hao_xang_7'] == 13, 'đã lưu 14 phải đổi thành 13');
	hx_check($cfg['hao_xang'] == 12, 'không đụng cấu hình khác');

	dt_setting_set('taichinh_tinh', json_encode(array('hao_xang_7' => 15)));
	dt_tc_migrate_hao_xang7();
	hx_check(dt_tc_config()['hao_xang_7'] == 15, 'giá trị tự nhập 15 giữ nguyên');

	dt_setting_set('taichinh_tinh', '');
	hx_check(dt_tc_config()['hao_dau'] == 13, 'mặc định dầu phải là 13');
	dt_setting_set('taichinh_tinh', json_encode(array('hao_dau' => 14, 'hao_xang_7' => 14)));
	dt_tc_migrate_hao_dau13();
	$cfg = dt_tc_config();
	hx_check($cfg['hao_dau'] == 13, 'dầu đã lưu 14 phải đổi thành 13');
	hx_check($cfg['hao_xang_7'] == 14, 'migration dầu không đụng xăng');
	dt_setting_set('taichinh_tinh', json_encode(array('hao_dau' => 12.5)));
	dt_tc_migrate_hao_dau13();
	hx_check(dt_tc_config()['hao_dau'] == 12.5, 'dầu tự nhập 12,5 giữ nguyên');
	echo "ALL PASS\n";
} catch(Exception $e) { fwrite(STDERR, $e->getMessage()."\n"); $fail = true; }
dt_setting_set('taichinh_tinh', $original === null ? '' : $original);
exit(empty($fail) ? 0 : 1);
