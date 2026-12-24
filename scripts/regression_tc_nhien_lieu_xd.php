<?php
/* Thanh toán toàn khóa chọn nhiên liệu X/D: B1, B tự động theo X (định mức xe 7/4 chỗ) hoặc D (định mức dầu);
   C1 chọn D thì số sàn + hình chạy dầu, bài số tự động vẫn tính xăng theo km cấu hình; để trống = theo hạng như cũ. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_tc_nhien_lieu_xd.php --local-db\n");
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
require SOURCES.'daotao/dat.php';
require SOURCES.'daotao/taichinh.php';

function nl_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

$cfg = dt_tc_defaults();
$cfg['hao_xang_7'] = 13; $cfg['hao_xang'] = 11; $cfg['hao_dau'] = 13; $cfg['hinh_lit_gio'] = 2; $cfg['hinh_gio'] = 10;
$X = 20000; $D = 18000;
function nl_fuel($hang, $choice, $seats = 7)
{
	global $cfg, $X, $D;
	$student = array('hang' => $hang, 'he_daotao' => 'ck', 'hoten' => 'Test');
	$calc = dt_tc_calc($student, array(), $cfg, array('gia_xang' => $X, 'gia_dau' => $D, 'xe' => $seats, 'nhien_lieu' => $choice), 0);
	$out = array();
	foreach($calc['lines'] as $line) $out[$line['loai']] = array($line['gia'], $line['nhien_lieu'], $line['ghi_chu']);
	$out['nhien_lieu'] = $calc['nhien_lieu'] ?? null;
	return $out;
}

$b1 = nl_fuel('B1', '');
nl_check($b1['san'][1] == round($X * 770 * 0.13) && $b1['hinh'][1] == $X * 20, 'B1 theo hạng giữ xăng như cũ, got '.json_encode($b1));
$b1d = nl_fuel('B1', 'D');
nl_check($b1d['san'][0] == $D && $b1d['san'][1] == round($D * 770 * 0.13), 'B1 chọn D: số sàn tính dầu 13 L/100km, got '.json_encode($b1d));
nl_check($b1d['td'][1] == round($D * 40 * 0.13) && $b1d['hinh'][1] == $D * 20, 'B1 chọn D: số tự động + hình tính dầu, got '.json_encode($b1d));
nl_check($b1d['nhien_lieu'] === 'D' && strpos($b1d['san'][2], 'Dầu (D)') !== false, 'B1 chọn D: ghi chú dòng ghi Dầu (D), got '.json_encode($b1d));
$b1x4 = nl_fuel('B1', 'X', 4);
nl_check($b1x4['san'][1] == round($X * 770 * 0.11) && strpos($b1x4['san'][2], 'Xăng (X)') !== false, 'B1 chọn X xe 4 chỗ: 11 L/100km, got '.json_encode($b1x4));
$b11d = nl_fuel('B11', 'D');
nl_check($b11d['td'][1] == round($D * 710 * 0.13), 'B tự động chọn D tính dầu, got '.json_encode($b11d));

$c1 = nl_fuel('C1', '');
$c1d = nl_fuel('C1', 'D');
nl_check($c1['san'][1] == $c1d['san'][1] && $c1['td'][1] == $c1d['td'][1] && $c1['hinh'][1] == $c1d['hinh'][1], 'C1 theo hạng = C1 chọn D về tiền');
nl_check($c1d['san'][1] == round($D * 795 * 0.13) && $c1d['hinh'][1] == $D * 20, 'C1 chọn D: số sàn + hình dầu, got '.json_encode($c1d));
nl_check($c1d['td'][0] == $X && $c1d['td'][1] == round($X * 30 * 0.13), 'C1 chọn D: số tự động vẫn xăng theo km cấu hình, got '.json_encode($c1d));
$c1x = nl_fuel('C1', 'X');
nl_check($c1x['san'][0] == $X && $c1x['san'][1] == round($X * 795 * 0.13) && $c1x['hinh'][1] == $X * 20, 'C1 chọn X: toàn khóa xăng, got '.json_encode($c1x));

$student = array('hang' => 'B1', 'he_daotao' => 'ck');
$lit = dt_tc_fuel_liters($student, $cfg, 7, 'D');
nl_check($lit['xang'] == 0 && abs($lit['dau'] - (810 * 0.13 + 20)) < 0.001, 'Lít B1 chọn D: chỉ dầu, got '.json_encode($lit));
$lit = dt_tc_fuel_liters(array('hang' => 'C1', 'he_daotao' => 'ck'), $cfg, 7, 'D');
nl_check(abs($lit['xang'] - 30 * 0.13) < 0.001 && abs($lit['dau'] - (795 * 0.13 + 20)) < 0.001, 'Lít C1 chọn D: dầu + xăng bài tự động, got '.json_encode($lit));

nl_check(dt_finance_payment_input(array('nhien_lieu' => 'D'))['nhien_lieu'] === 'D', 'Đọc lựa chọn D');
nl_check(dt_finance_payment_input(array('nhien_lieu' => 'Z'))['nhien_lieu'] === '', 'Giá trị lạ = theo hạng');

$ledger = array('tam_ung' => 0, 'da_tt' => 0, 'gia_xang_tu' => 0, 'gia_dau_tu' => 0);
$input = dt_finance_payment_input(array('gia_dau' => '18000', 'nhien_lieu' => 'D'));
$calc = dt_finance_calc_student(array('hang' => 'B1', 'he_daotao' => 'ck', 'hoten' => 'T', 'cccd' => '000000000000', 'id_khoa' => 0, 'gv_hoten' => ''), $ledger, $cfg, $input);
nl_check($calc['tong_nhien_lieu'] > 0, 'B1 chọn D không bắt nhập giá xăng');
$threw = false;
try { dt_finance_calc_student(array('hang' => 'B1', 'he_daotao' => 'ck', 'hoten' => 'T', 'cccd' => '000000000000', 'id_khoa' => 0, 'gv_hoten' => ''), $ledger, $cfg, dt_finance_payment_input(array('gia_dau' => '18000', 'nhien_lieu' => 'X'))); }
catch(InvalidArgumentException $e) { $threw = true; }
nl_check($threw, 'B1 chọn X mà thiếu giá xăng phải báo lỗi');
echo "ALL PASS\n";
