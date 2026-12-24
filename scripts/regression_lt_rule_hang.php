<?php
/* Lý thuyết: mẫu số Cấu tạo/Đạo đức cố định theo hạng, điểm KT >= 5 cho lần import/sửa mới (file mẫu LMS 3 cột vàng). */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_lt_rule_hang.php --local-db\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'daotao/config_daotao.php';
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/schema.php';
require SOURCES.'daotao/excel_open.php';
require SOURCES.'daotao/lythuyet.php';
require SOURCES.'daotao/crud.php';
require_once LIBRARIES.'PHPExcel.php';

function dt_backup_tables($tables, $tag) { return 'test-no-backup'; }
function dt_audit($action, $entity, $affected, $detail) {}
class LtRuleNotice extends RuntimeException { public $success; public function __construct($m, $s) { parent::__construct($m); $this->success = $s; } }
function dt_import_notice($message, $url, $success = true) { throw new LtRuleNotice($message, $success); }
class LtRuleFunc { function transfer($m, $u, $ok = true) { throw new LtRuleNotice($m, $ok); } }
$func = new LtRuleFunc();
function lr_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
/* File mẫu "Đạo đức-code": H1:J1 gộp "Tiến độ môn học", hàng 2 Xem/Ôn/KT, K1 "Điểm kiểm tra" / K2 "Điểm". */
function lr_book($file, $rows)
{
	$book = new PHPExcel(); $s = $book->getActiveSheet();
	foreach(array('A1'=>'STT','B1'=>'Thông tin học viên','D1'=>'Tiến độ hoàn thành','E1'=>'Điểm','F1'=>'Trạng thái','G1'=>'Thời gian đạt cuối cùng','H1'=>'Tiến độ môn học','K1'=>'Điểm kiểm tra',
		'B2'=>'Mã đăng nhập','C2'=>'Họ và tên','H2'=>'Xem giáo trình','I2'=>'Ôn luyện','J2'=>'Kiểm tra','K2'=>'Điểm','L2'=>'Trạng thái') as $cell => $v) $s->setCellValue($cell, $v);
	foreach(array('A1:A2','B1:C1','D1:D2','E1:E2','F1:F2','G1:G2','H1:J1','K1:L1') as $range) $s->mergeCells($range);
	foreach($rows as $i => $r)
	{
		$s->setCellValueExplicitByColumnAndRow(1, $i + 3, $r[0], PHPExcel_Cell_DataType::TYPE_STRING);
		foreach(array(7 => $r[1], 8 => $r[2], 9 => $r[3], 10 => $r[4]) as $c => $v) $s->setCellValueByColumnAndRow($c, $i + 3, $v);
	}
	PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save($file);
	$book->disconnectWorksheets();
}
function lr_import($file, $idKhoa, $mon)
{
	$_POST = array(); $_REQUEST = array('id_khoa' => $idKhoa, 'mon' => $mon);
	$_FILES = array('file-excel' => array('name' => 'lt.xlsx', 'tmp_name' => $file, 'error' => 0));
	try { dt_lythuyet_upload_excel(); throw new RuntimeException('Import ended without notice'); }
	catch(LtRuleNotice $n) { lr_check($n->success, $n->getMessage()); }
}
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

dt_ensure_tables();
dt_ensure_lythuyet_xet_diem_col();

foreach(array('B11' => array(8, 14), 'B1' => array(18, 20), 'C1' => array(18, 20)) as $hang => $want)
	lr_check(dt_lythuyet_denom('cau_tao', 0, $hang) == $want[0] && dt_lythuyet_denom('dao_duc', 0, $hang) == $want[1], "Hạng $hang: Cấu tạo/Đạo đức phải là ".implode('/', $want));
foreach(array('ky_thuat' => 20, 'phan_1' => 25, 'phan_2' => 40, 'phan_3' => 25, 'mophong' => 4) as $mon => $want)
	lr_check(dt_lythuyet_denom($mon, 0, 'B11') == $want, "$mon cố định $want");
echo "PASS mẫu số theo hạng\n";

lr_check(dt_lythuyet_dat(70, 5, 'cau_tao', 1) === 1, 'Điểm KT 5 là Đạt');
lr_check(dt_lythuyet_dat(70, 4.99, 'cau_tao', 1) === 0, 'Điểm KT < 5 là chưa đạt khi xét điểm');
lr_check(dt_lythuyet_dat(70, 0, 'cau_tao', 0) === 1, 'Dữ liệu cũ (không xét điểm) giữ nguyên Đạt');
lr_check(dt_lythuyet_dat(70, 0, 'mophong', 1) === 1, 'Mô phỏng không xét điểm');
lr_check(dt_lythuyet_dat(69.99, 10, 'phan_1', 1) === 0, 'Dưới 70% chưa đạt');
lr_check(dt_lythuyet_trang_thai(80, 3, 'phan_1', 1) === 'chua_dat_kt', 'Đủ tiến độ, điểm < 5 => chưa đạt kiểm tra');
lr_check(dt_lythuyet_trang_thai(60, 8, 'phan_1', 1) === 'chua_dat', 'Thiếu tiến độ => chưa đạt');
lr_check(dt_lythuyet_trang_thai(80, 0, 'phan_1', 0) === 'dat', 'Dòng cũ không xét điểm');
echo "PASS điều kiện điểm kiểm tra\n";

$tag = 'LR-'.bin2hex(random_bytes(3));
$file = sys_get_temp_dir().'/'.$tag.'.xlsx';
$khoa = array(); $cccd = array();
try
{
	foreach(array('B11', 'B1') as $hang)
	{
		$d->insert('dt_khoa', array('ma_khoa' => $tag.$hang, 'ten_khoa' => $tag, 'hang' => $hang, 'ngaytao' => time()));
		$khoa[$hang] = (int)$d->getLastInsertId();
		$d->rawQuery('replace into #_dt_setting (skey, sval) values (?, ?)', array('lt_hours_'.$khoa[$hang], json_encode(array('cau_tao' => 15, 'ky_thuat' => 17))));
		foreach(array('a', 'b') as $k)
		{
			$cccd[$hang.$k] = '0790'.random_int(10000000, 99999999);
			$d->insert('dt_hocvien', array('id_khoa' => $khoa[$hang], 'cccd' => $cccd[$hang.$k], 'hoten' => $tag, 'hang' => $hang, 'ngaytao' => time()));
		}
	}
	lr_check(dt_lythuyet_denom('cau_tao', $khoa['B1']) == 18 && dt_lythuyet_denom('ky_thuat', $khoa['B1']) == 20, 'Bỏ cấu hình giờ riêng theo khóa, dùng theo hạng của khóa');
	echo "PASS bỏ cấu hình giờ riêng theo khóa\n";

	lr_book($file, array(array($cccd['B11a'], 10, 1, 1, 4), array($cccd['B11b'], 10, 1, 1, 5)));
	lr_import($file, $khoa['B11'], 'dao_duc');
	$a = $d->rawQueryOne('select * from #_dt_lythuyet where id_khoa = ? and cccd = ? and mon = ?', array($khoa['B11'], $cccd['B11a'], 'dao_duc'));
	$b = $d->rawQueryOne('select * from #_dt_lythuyet where id_khoa = ? and cccd = ? and mon = ?', array($khoa['B11'], $cccd['B11b'], 'dao_duc'));
	lr_check($a && (float)$a['tien_do'] == 85.71 && (int)$a['dat'] === 0 && (int)$a['xet_diem_kt'] === 1, 'B11 Đạo đức 12/14 = 85.71%, điểm 4 => chưa đạt, got '.json_encode($a));
	lr_check($b && (int)$b['dat'] === 1, 'B11 Đạo đức điểm 5 => Đạt');
	echo "PASS import Đạo đức B11 (/14, điểm KT)\n";

	lr_book($file, array(array($cccd['B1a'], 12, 3, 1, 9)));
	lr_import($file, $khoa['B1'], 'dao_duc');
	$a = $d->rawQueryOne('select * from #_dt_lythuyet where id_khoa = ? and cccd = ? and mon = ?', array($khoa['B1'], $cccd['B1a'], 'dao_duc'));
	lr_check($a && (float)$a['tien_do'] == 80 && (int)$a['dat'] === 1, 'B1 Đạo đức 16/20 = 80%, got '.json_encode($a));
	echo "PASS import Đạo đức B1 (/20)\n";

	$d->insert('dt_lythuyet', array('id_khoa' => $khoa['B1'], 'cccd' => $cccd['B1b'], 'mon' => 'ky_thuat', 'tien_do' => 70.65, 'diem_kt' => 0, 'dat' => 1, 'xet_diem_kt' => 0, 'ngaytao' => time()));
	$oldId = (int)$d->getLastInsertId();
	$_POST = array('entity' => 'lythuyet', 'id' => $oldId, 'data' => array('id_khoa' => $khoa['B1'], 'cccd' => $cccd['B1b'], 'mon' => 'ky_thuat', 'tien_do' => '70.65', 'diem_kt' => '0'));
	try { dt_crud_save(); } catch(LtRuleNotice $n) {}
	$a = $d->rawQueryOne('select * from #_dt_lythuyet where id = ?', array($oldId));
	lr_check((int)$a['xet_diem_kt'] === 1 && (int)$a['dat'] === 0, 'Lưu ở form Sửa áp dụng luật mới: KTL 70.65%, điểm 0 => chưa đạt KT, got '.json_encode($a));
	echo "PASS form Sửa áp dụng điểm KT\n";
}
finally
{
	foreach($khoa as $id)
	{
		$d->rawQuery('delete from #_dt_lythuyet where id_khoa = ?', array($id));
		$d->rawQuery('delete from #_dt_hocvien where id_khoa = ?', array($id));
		$d->rawQuery('delete from #_dt_khoa where id = ?', array($id));
		$d->rawQuery('delete from #_dt_setting where skey = ?', array('lt_hours_'.$id));
	}
	if(is_file($file)) unlink($file);
}
echo "ALL PASS\n";
