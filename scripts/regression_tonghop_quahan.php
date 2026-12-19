<?php
/* Tổng hợp Đạt/Không đạt: học viên chưa đạt kỳ kiểm tra từ 6 tháng sau ngày mãn khóa. Dùng bảng tạm, không sửa dữ liệu thật. */
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_tonghop_quahan.php --local-db\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/config_daotao.php';
require SOURCES.'daotao/htkh.php';
require SOURCES.'daotao/kythi.php';
require SOURCES.'daotao/tonghop.php';

set_exception_handler(function($error){ fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n"); exit(1); });
function qh_check($condition, $message) { if(!$condition) throw new RuntimeException($message); }
function qh_temp($table)
{
	global $d;
	$def = $d->rawQuery('show create table #_'.$table);
	$sql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $def[0]['Create Table']);
	$d->rawQuery(preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql));
}
function qh_filters($extra = array())
{
	return array_merge(array('id_khoa' => 0, 'tu_ngay' => '', 'toi_ngay' => '', 'cccd' => '', 'hoten' => '', 'hang' => '', 'gv' => '', 'qua_han' => 1), $extra);
}

qh_check(dt_tonghop_quahan_cutoff('2026-12-17') === '2026-06-17', 'Cutoff must be exactly 6 months before today');
qh_check(dt_tonghop_quahan_cutoff('2026-08-31') === '2026-02-28', 'Cutoff must clamp to month end instead of overflowing');

foreach(array('dt_khoa', 'dt_hocvien', 'dt_ky_thi_hv') as $table) qh_temp($table);
$d->rawQuery("insert into #_dt_khoa (id, ma_khoa, ten_khoa, ngay_manhoa) values
	(1, 'K-CU', 'Khóa cũ', '2026-01-10'),
	(2, 'K-BIEN', 'Khóa đúng mốc', '2026-06-17'),
	(3, 'K-MOI', 'Khóa mới', '2026-06-18'),
	(4, 'K-THIEU', 'Khóa thiếu ngày', null)");
$d->rawQuery("insert into #_dt_hocvien (id_khoa, cccd, hoten, hang) values
	(1, '079000000001', 'Nguyễn Chưa Thi', 'B1'),
	(1, '079000000002', 'Trần Đã Đạt', 'B1'),
	(1, '79000000003', 'Lê Đạt Thiếu Số 0', 'B1'),
	(1, '079000000004', 'Phạm Rớt', 'C1'),
	(1, '079000000005', 'Hồ Vắng', 'B1'),
	(2, '079000000006', 'Võ Đúng Mốc', 'B1'),
	(3, '079000000007', 'Đỗ Chưa Tới Hạn', 'B1'),
	(4, '079000000008', 'Bùi Thiếu Ngày', 'B1')");
$d->rawQuery("insert into #_dt_ky_thi_hv (id_ky, cccd, hoten, co_ket_qua, ket_qua_tong, ket_luan) values
	(1, '079000000002', 'Trần Đã Đạt', 1, 'Đạt', ''),
	(1, '079000000003', 'Lê Đạt Thiếu Số 0', 1, '', 'Đậu'),
	(1, '079000000004', 'Phạm Rớt', 1, 'Rớt', ''),
	(1, '079000000005', 'Hồ Vắng', 1, 'Vắng', ''),
	(1, '079000000001', 'Nguyễn Chưa Thi', 0, 'Đạt', '')");

$names = array_column(dt_tonghop_quahan_hocvien(qh_filters(), '2026-12-17'), 'hoten');
sort($names);
$expected = array('Hồ Vắng', 'Nguyễn Chưa Thi', 'Phạm Rớt', 'Võ Đúng Mốc');
sort($expected);
qh_check($names === $expected, 'Overdue list mismatch: '.implode(', ', $names));

$c1 = array_column(dt_tonghop_quahan_hocvien(qh_filters(array('hang' => 'C1')), '2026-12-17'), 'hoten');
qh_check($c1 === array('Phạm Rớt'), 'Hạng filter must apply to overdue list');
$k2 = array_column(dt_tonghop_quahan_hocvien(qh_filters(array('id_khoa' => 2)), '2026-12-17'), 'hoten');
qh_check($k2 === array('Võ Đúng Mốc'), 'Khóa filter must apply to overdue list');

$rows = dt_tonghop_rows(qh_filters(array('id_khoa' => 2)), dt_tonghop_quahan_hocvien(qh_filters(array('id_khoa' => 2)), '2026-12-17'));
qh_check(count($rows) === 1 && $rows[0]['hv']['ngay_manhoa'] === '2026-06-17' && isset($rows[0]['sum']['du_dieu_kien']), 'Overdue rows must carry ngày mãn khóa and summary');

echo "OK regression_tonghop_quahan\n";
