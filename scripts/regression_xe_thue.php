<?php
/* Đăng ký giờ thuê xe tập lái của giáo viên: kiểm tra dữ liệu, chặn trùng giờ cùng xe, hủy đúng chủ. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_xe_thue.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require LIBRARIES.'xe_thue_lib.php';

function xt_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
function xt_error($callback)
{
	try { $callback(); } catch(InvalidArgumentException $e) { return $e->getMessage(); }
	return '';
}
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

$today = '2026-12-20';
list($data, $error) = dt_xe_thue_validate(array('id_xe' => '5', 'ngay' => '2026-12-21', 'gio_tu' => '08:00', 'gio_den' => '10:30', 'ghi_chu' => ' tập đường '), $today);
xt_check($error === '' && $data['gio_tu'] === '08:00:00' && $data['gio_den'] === '10:30:00' && $data['ghi_chu'] === 'tập đường', 'Valid booking normalised, got '.json_encode($data, JSON_UNESCAPED_UNICODE).' '.$error);
list(, $error) = dt_xe_thue_validate(array('id_xe' => '5', 'ngay' => '2026-12-21', 'gio_tu' => '10:00', 'gio_den' => '09:00'), $today);
xt_check($error !== '', 'End before start rejected');
list(, $error) = dt_xe_thue_validate(array('id_xe' => '5', 'ngay' => '2026-12-19', 'gio_tu' => '08:00', 'gio_den' => '09:00'), $today);
xt_check($error !== '', 'Past date rejected');
list(, $error) = dt_xe_thue_validate(array('id_xe' => '0', 'ngay' => '2026-12-21', 'gio_tu' => '08:00', 'gio_den' => '09:00'), $today);
xt_check($error !== '', 'Vehicle required');
list(, $error) = dt_xe_thue_validate(array('id_xe' => '5', 'ngay' => '2026-12-21', 'gio_tu' => '25:00', 'gio_den' => '26:00'), $today);
xt_check($error !== '', 'Invalid time rejected');
echo "PASS kiểm tra dữ liệu đăng ký\n";

dt_xe_thue_ensure_table();
$tag = 'XT-REG-'.bin2hex(random_bytes(3));
$xeA = $xeB = 0;
try
{
	$d->insert('dt_xe', array('bien_so' => $tag.'A', 'hang_xe' => 'B11', 'loai_xe' => 'Số sàn', 'ngaytao' => time()));
	$xeA = (int)$d->getLastInsertId();
	$d->insert('dt_xe', array('bien_so' => $tag.'B', 'hang_xe' => 'C1', 'loai_xe' => 'Tải', 'ngaytao' => time()));
	$xeB = (int)$d->getLastInsertId();
	$gv1 = array('gv_key' => $tag.'-gv1', 'hoten' => 'GV Một', 'cccd' => '079000000001');
	$gv2 = array('gv_key' => $tag.'-gv2', 'hoten' => 'GV Hai', 'cccd' => '079000000002');
	$book = function($gv, $xe, $tu, $den) { return dt_xe_thue_create($gv, array('id_xe' => $xe, 'ngay' => '2099-03-01', 'gio_tu' => $tu.':00', 'gio_den' => $den.':00', 'ghi_chu' => '')); };

	$first = $book($gv1, $xeA, '08:00', '10:00');
	xt_check($first > 0, 'First booking created');
	$conflict = xt_error(function() use ($book, $gv2, $xeA) { $book($gv2, $xeA, '09:30', '11:00'); });
	xt_check(strpos($conflict, 'GV Một') !== false && strpos($conflict, '08:00') !== false, 'Overlap on same vehicle blocked and names holder, got '.$conflict);
	xt_check(xt_error(function() use ($book, $gv2, $xeA) { $book($gv2, $xeA, '07:00', '12:00'); }) !== '', 'Enclosing slot blocked');
	xt_check($book($gv2, $xeA, '10:00', '12:00') > 0, 'Back-to-back slot allowed');
	xt_check($book($gv2, $xeB, '08:00', '10:00') > 0, 'Same time on another vehicle allowed');
	xt_check(xt_error(function() use ($tag, $first) { dt_xe_thue_cancel($first, $tag.'-gv2'); }) !== '', 'Other teacher cannot cancel');
	dt_xe_thue_cancel($first, $tag.'-gv1');
	xt_check($book($gv2, $xeA, '08:30', '09:30') > 0, 'Cancelled booking frees the slot');
	$rows = dt_xe_thue_list(array('from' => '2099-03-01', 'to' => '2099-03-01', 'id_xe' => $xeA));
	xt_check(count($rows) === 2, 'Admin list shows active bookings only by default, got '.count($rows));
	$summary = dt_xe_thue_summary($rows);
	xt_check(count($summary) === 1 && $summary[0]['so_lan'] === 2 && abs($summary[0]['so_gio'] - 3.0) < 0.001, 'Summary per vehicle counts hours, got '.json_encode($summary));
	echo "PASS chặn trùng giờ cùng xe + hủy\n";
}
finally
{
	if($xeA || $xeB) $d->rawQuery('delete from #_dt_xe_thue where id_xe in (?,?)', array($xeA, $xeB));
	$d->rawQuery('delete from #_dt_xe where bien_so like ?', array($tag.'%'));
}
echo "ALL PASS\n";
