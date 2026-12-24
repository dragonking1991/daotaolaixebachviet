<?php
/* Đăng ký xe của giáo viên: gán xe↔GV, bắt buộc học viên/khóa, chặn trùng giờ cùng xe, hủy đúng chủ, đối chiếu DAT. */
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
$base = array('id_xe' => '5', 'ngay' => '2026-12-21', 'gio_tu' => '08:00', 'gio_den' => '10:30', 'ghi_chu' => ' tập đường ', 'id_khoa' => '7', 'hv_cccd' => ' 079200000001 ');
list($data, $error) = dt_xe_thue_validate($base, $today);
xt_check($error === '' && $data['gio_tu'] === '08:00:00' && $data['gio_den'] === '10:30:00' && $data['ghi_chu'] === 'tập đường' && $data['id_khoa'] === 7 && $data['hv_cccd'] === '079200000001', 'Valid booking normalised, got '.json_encode($data, JSON_UNESCAPED_UNICODE).' '.$error);
foreach(array(
	'End before start rejected' => array('gio_tu' => '10:00', 'gio_den' => '09:00'),
	'Past date rejected' => array('ngay' => '2026-12-19'),
	'Vehicle required' => array('id_xe' => '0'),
	'Invalid time rejected' => array('gio_tu' => '25:00', 'gio_den' => '26:00'),
	'Course required' => array('id_khoa' => ''),
	'Learner required' => array('hv_cccd' => '  '),
) as $label => $patch)
{
	list(, $error) = dt_xe_thue_validate(array_merge($base, $patch), $today);
	xt_check($error !== '', $label);
}
xt_check(dt_xe_thue_plate(' 51A-036.65 ') === '51A03665', 'Plate normalised');
echo "PASS kiểm tra dữ liệu đăng ký\n";

dt_xe_thue_ensure_table();
$tag = 'XT-REG-'.bin2hex(random_bytes(3));
$xeA = $xeB = $khoa = 0;
$cccd1 = '0799'.substr(hexdec(bin2hex(random_bytes(3))).'00000000', 0, 8);
$cccd2 = '0798'.substr(hexdec(bin2hex(random_bytes(3))).'00000000', 0, 8);
$cccd3 = '0797'.substr(hexdec(bin2hex(random_bytes(3))).'00000000', 0, 8);
try
{
	$d->insert('dt_xe', array('bien_so' => $tag.'A', 'hang_xe' => 'B11', 'loai_xe' => 'Số sàn', 'ngaytao' => time()));
	$xeA = (int)$d->getLastInsertId();
	$d->insert('dt_xe', array('bien_so' => $tag.'B', 'hang_xe' => 'C1', 'loai_xe' => 'Tải', 'ngaytao' => time()));
	$xeB = (int)$d->getLastInsertId();
	$d->insert('dt_khoa', array('ma_khoa' => $tag, 'ten_khoa' => $tag, 'hang' => 'B', 'ngaytao' => time()));
	$khoa = (int)$d->getLastInsertId();
	$gv1 = array('gv_key' => $tag.'-gv1', 'hoten' => 'GV Một', 'cccd' => '079000000001');
	$gv2 = array('gv_key' => $tag.'-gv2', 'hoten' => 'GV Hai', 'cccd' => '079000000002');
	foreach(array(array($cccd1, 'HV Một', $gv1), array($cccd2, 'HV Hai', $gv2), array($cccd3, 'HV Ba', $gv2)) as $hv)
		$d->insert('dt_hocvien', array('id_khoa' => $khoa, 'ma_hv' => $tag.$hv[0], 'cccd' => $hv[0], 'hoten' => $hv[1], 'hang' => 'B', 'gv_key' => $hv[2]['gv_key'], 'gv_hoten' => $hv[2]['hoten'], 'ngaytao' => time()));

	dt_xe_gan_set($xeA, array($gv1['gv_key'], $gv2['gv_key']), array($gv1['gv_key'] => 'GV Một', $gv2['gv_key'] => 'GV Hai'));
	dt_xe_gan_set($xeB, array($gv2['gv_key']), array($gv2['gv_key'] => 'GV Hai'));
	$ids = function($gv) { return array_map('intval', array_column(dt_xe_thue_vehicles($gv['gv_key']), 'id')); };
	xt_check(in_array($xeA, $ids($gv1), true) && !in_array($xeB, $ids($gv1), true), 'GV1 only sees assigned car');
	xt_check(in_array($xeA, $ids($gv2), true) && in_array($xeB, $ids($gv2), true), 'One car can be assigned to several teachers');
	$gan = dt_xe_gan_map();
	xt_check(count($gan[$xeA] ?? array()) === 2, 'Assignment map lists teachers per car');
	dt_xe_gan_set($xeA, array($gv1['gv_key']), array($gv1['gv_key'] => 'GV Một'));
	xt_check(!in_array($xeA, $ids($gv2), true), 'Re-saving assignment removes unticked teacher');
	dt_xe_gan_set($xeA, array($gv1['gv_key'], $gv2['gv_key']), array($gv1['gv_key'] => 'GV Một', $gv2['gv_key'] => 'GV Hai'));
	xt_check(xt_error(function() { dt_xe_gan_remove(0, ''); }) !== '', 'Removing needs a car or a teacher');
	xt_check(dt_xe_gan_remove($xeA, $gv2['gv_key']) === 1 && !in_array($xeA, $ids($gv2), true) && in_array($xeB, $ids($gv2), true) && in_array($xeA, $ids($gv1), true), 'Remove one car-teacher pair only');
	xt_check(dt_xe_gan_remove(0, $gv2['gv_key']) === 1 && !$ids($gv2), 'Remove every car of a teacher');
	xt_check(dt_xe_gan_remove($xeA, '') === 1 && !$ids($gv1) && !isset(dt_xe_gan_map()[$xeA]), 'Remove every teacher of a car');
	dt_xe_gan_set($xeA, array($gv1['gv_key'], $gv2['gv_key']), array($gv1['gv_key'] => 'GV Một', $gv2['gv_key'] => 'GV Hai'));
	dt_xe_gan_set($xeB, array($gv2['gv_key']), array($gv2['gv_key'] => 'GV Hai'));
	echo "PASS xóa phân xe\n";

	$book = function($gv, $xe, $tu, $den, $cccd, $ngay = '2099-03-01') use ($khoa) { return dt_xe_thue_create($gv, array('id_xe' => $xe, 'ngay' => $ngay, 'gio_tu' => $tu.':00', 'gio_den' => $den.':00', 'ghi_chu' => '', 'id_khoa' => $khoa, 'hv_cccd' => $cccd)); };
	xt_check(strpos(xt_error(function() use ($book, $gv1, $xeB, $cccd1) { $book($gv1, $xeB, '08:00', '09:00', $cccd1); }), 'chưa được giao') !== false, 'Unassigned car rejected');
	xt_check(strpos(xt_error(function() use ($book, $gv1, $xeA, $cccd2) { $book($gv1, $xeA, '08:00', '09:00', $cccd2); }), 'học viên') !== false, 'Learner of another teacher rejected');

	$first = $book($gv1, $xeA, '08:00', '10:00', $cccd1);
	xt_check($first > 0, 'First booking created');
	$saved = $d->rawQueryOne('select id_khoa, hv_cccd, hv_hoten from #_dt_xe_thue where id = ?', array($first));
	xt_check((int)$saved['id_khoa'] === $khoa && $saved['hv_cccd'] === $cccd1 && $saved['hv_hoten'] === 'HV Một', 'Learner stored on booking');
	$conflict = xt_error(function() use ($book, $gv2, $xeA, $cccd2) { $book($gv2, $xeA, '09:30', '11:00', $cccd2); });
	xt_check(strpos($conflict, 'GV Một') !== false && strpos($conflict, '08:00') !== false, 'Overlap on same vehicle blocked and names holder, got '.$conflict);
	xt_check(xt_error(function() use ($book, $gv2, $xeA, $cccd2) { $book($gv2, $xeA, '07:00', '12:00', $cccd2); }) !== '', 'Enclosing slot blocked');
	xt_check($book($gv2, $xeA, '10:00', '12:00', $cccd2) > 0, 'Back-to-back slot allowed');
	xt_check($book($gv2, $xeB, '08:00', '10:00', $cccd3) > 0, 'Same time on another vehicle allowed');
	xt_check(xt_error(function() use ($tag, $first) { dt_xe_thue_cancel($first, $tag.'-gv2'); }) !== '', 'Other teacher cannot cancel');
	dt_xe_thue_cancel($first, $tag.'-gv1');
	xt_check($book($gv2, $xeA, '08:30', '09:30', $cccd2) > 0, 'Cancelled booking frees the slot');
	$rows = dt_xe_thue_list(array('from' => '2099-03-01', 'to' => '2099-03-01', 'id_xe' => $xeA));
	xt_check(count($rows) === 2, 'Admin list shows active bookings only by default, got '.count($rows));
	$summary = dt_xe_thue_summary($rows);
	xt_check(count($summary) === 1 && $summary[0]['so_lan'] === 2 && abs($summary[0]['so_gio'] - 3.0) < 0.001, 'Summary per vehicle counts hours, got '.json_encode($summary));
	echo "PASS gán xe + học viên + chặn trùng giờ + hủy\n";

	$found = dt_xe_thue_find_plate(' '.strtolower(str_replace('-', ' ', $tag)).'.a ');
	xt_check((int)($found['id'] ?? 0) === $xeA, 'Typed plate finds existing car ignoring case/separators');
	xt_check(dt_xe_thue_find_plate('ZZ-NOT-'.$tag) === null && dt_xe_thue_find_plate('') === null, 'Unknown plate not found');
	$cars = dt_xe_gan_by_teacher();
	xt_check(count($cars[$gv2['gv_key']]['xe'] ?? array()) === 2 && count($cars[$gv1['gv_key']]['xe'] ?? array()) === 1, 'One teacher can hold several cars');

	$week = dt_xe_thue_week(dt_xe_thue_vehicles($gv1['gv_key']), '2099-03-01', 7, $gv1['gv_key']);
	xt_check(count($week['dates']) === 7 && $week['dates'][0] === '2099-03-01' && $week['dates'][6] === '2099-03-07', 'Week covers 7 days from start');
	xt_check(!isset($week['grid'][$xeB]), 'Calendar only lists cars assigned to the teacher');
	$cell = $week['grid'][$xeA]['2099-03-01'] ?? array();
	xt_check(count($cell) === 2 && $cell[0]['gio_tu'] === '08:30' && $cell[1]['gio_tu'] === '10:00', 'Calendar cell lists active slots of every teacher in time order, got '.json_encode($cell, JSON_UNESCAPED_UNICODE));
	xt_check($cell[0]['gv_hoten'] === 'GV Hai' && $cell[0]['hv_hoten'] === '' && !$cell[0]['mine'], 'Other teacher slot hides learner name');
	xt_check(($week['grid'][$xeA]['2099-03-02'] ?? null) === array(), 'Free day is an empty cell');
	$week2 = dt_xe_thue_week(dt_xe_thue_vehicles($gv2['gv_key']), '2099-03-01', 7, $gv2['gv_key']);
	xt_check($week2['grid'][$xeA]['2099-03-01'][0]['hv_hoten'] === 'HV Hai' && $week2['grid'][$xeA]['2099-03-01'][0]['mine'], 'Own slot shows learner name');
	echo "PASS tìm biển số + lịch nhiều ngày\n";

	// Đối chiếu DAT ngày 2099-03-01: HV Hai chạy đúng xe A; HV Ba chạy xe khác (không phải xe B); HV Một không có phiên.
	$book($gv1, $xeA, '13:00', '14:00', $cccd1);
	$book($gv1, $xeA, '08:00', '09:00', $cccd1, '2099-03-02');
	$d->rawQuery('insert into #_dt_xe_thue (id_xe,gv_key,gv_hoten,ngay,gio_tu,gio_den,trang_thai,ngaytao) values (?,?,?,?,?,?,?,?)', array($xeB, $gv2['gv_key'], 'GV Hai', '2099-03-01', '15:00:00', '16:00:00', 'dang_ky', time()));
	$phien = function($cccd, $plate) use ($d, $tag, $khoa) { $d->insert('dt_dat_phien', array('ma_phien' => $tag.'-'.bin2hex(random_bytes(3)), 'cccd' => $cccd, 'id_khoa' => $khoa, 'bien_so' => $plate, 'ngay_hoc' => '2099-03-01', 'trang_thai' => 1, 'ngaytao' => time())); };
	$phien($cccd2, strtolower($tag).'a');
	$phien($cccd3, '99Z99999');
	$rows = dt_xe_thue_dat_check(dt_xe_thue_list(array('from' => '2099-03-01', 'to' => '2099-03-02', 'gv' => '')));
	$rows = array_values(array_filter($rows, function($r) use ($xeA, $xeB) { return in_array((int)$r['id_xe'], array($xeA, $xeB), true); }));
	$by = array();
	foreach($rows as $r) $by[$r['ngay'].' '.$r['gio_tu'].' '.(int)$r['id_xe']] = $r['dat_tt'];
	xt_check(($by['2099-03-01 08:30:00 '.$xeA] ?? '') === 'ok', 'Matching DAT session on same car is ok, got '.json_encode($by));
	xt_check(($by['2099-03-01 08:00:00 '.$xeB] ?? '') === 'khac_xe', 'DAT session on another car flagged');
	xt_check(($by['2099-03-01 13:00:00 '.$xeA] ?? '') === 'khong_dat', 'No DAT session for learner on a synced day flagged');
	xt_check(($by['2099-03-02 08:00:00 '.$xeA] ?? '') === 'cho', 'Day without DAT data waits');
	xt_check(($by['2099-03-01 15:00:00 '.$xeB] ?? '') === 'khong_hv', 'Legacy booking without learner marked');
	xt_check(count(dt_xe_thue_warnings($rows)) === 2, 'Warning filter keeps khong_dat + khac_xe only');
	echo "PASS đối chiếu DAT\n";
}
finally
{
	if($xeA || $xeB)
	{
		$d->rawQuery('delete from #_dt_xe_thue where id_xe in (?,?)', array($xeA, $xeB));
		$d->rawQuery('delete from #_dt_xe_gan where id_xe in (?,?)', array($xeA, $xeB));
	}
	$d->rawQuery('delete from #_dt_dat_phien where ma_phien like ?', array($tag.'%'));
	if($khoa) { $d->rawQuery('delete from #_dt_hocvien where id_khoa = ?', array($khoa)); $d->rawQuery('delete from #_dt_khoa where id = ?', array($khoa)); }
	$d->rawQuery('delete from #_dt_xe where bien_so like ?', array($tag.'%'));
}
echo "ALL PASS\n";
