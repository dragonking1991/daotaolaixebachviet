<?php
/* Học viên: SĐT + biển số xe từ file BC1, hiển thị cùng ngày KG/MK ở cổng giáo viên. */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_hv_contact.php --local-db\n");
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
require SOURCES.'daotao/khoa.php';
require SOURCES.'daotao/hocvien.php';
require SOURCES.'daotao/dat.php';
require SOURCES.'xangdau/daotao_sync.php';
require_once LIBRARIES.'daotao_lib.php';
require_once LIBRARIES.'PHPExcel.php';

function dt_backup_tables($tables, $tag) { return 'test-no-backup'; }
function dt_audit($action, $entity, $affected, $detail) {}
class HvContactNotice extends RuntimeException { public $success; public function __construct($m, $s) { parent::__construct($m); $this->success = $s; } }
function dt_import_notice($message, $url, $success = true) { throw new HvContactNotice($message, $success); }
function hc_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
function hc_import($file)
{
	$_POST = array(); $_REQUEST = array('id_khoa' => $GLOBALS['hcKhoa']);
	$_FILES = array('file-excel' => array('name' => 'BC1-test.xlsx', 'tmp_name' => $file, 'error' => 0));
	try { dt_hocvien_upload_excel(); throw new RuntimeException('Import ended without notice'); }
	catch(HvContactNotice $n) { hc_check($n->success, $n->getMessage()); }
}
function hc_book($file, $rows)
{
	$book = new PHPExcel(); $sheet = $book->getActiveSheet();
	$headers = array('STT', 'Mã đăng ký', 'Họ và tên', 'Số CMND/ HC', 'Giáo viên', 'Xe', 'Số điện thoại');
	foreach($headers as $c => $v) $sheet->setCellValueByColumnAndRow($c, 1, $v);
	foreach($rows as $r => $values)
		foreach($values as $c => $v) $sheet->setCellValueExplicitByColumnAndRow($c, $r + 2, (string)$v, PHPExcel_Cell_DataType::TYPE_STRING);
	PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save($file);
	$book->disconnectWorksheets();
}
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

dt_ensure_tables();
dt_ensure_hocvien_contact_cols();
$cols = array_column($d->rawQuery("show columns from table_dt_hocvien"), 'Field');
hc_check(in_array('sdt', $cols, true) && in_array('bien_so', $cols, true), 'dt_hocvien needs sdt and bien_so columns');
echo "PASS schema sdt/bien_so\n";

$tag = 'HC-REG-'.bin2hex(random_bytes(3));
$cccd = '0790'.random_int(10000000, 99999999);
$gv = 'GV '.$tag;
$d->insert('dt_khoa', array('ma_khoa' => $tag, 'ten_khoa' => 'Khóa '.$tag, 'hang' => 'B', 'ngay_khaigiang' => '2026-08-05', 'ngay_manhoa' => '2026-11-20', 'ngaytao' => time()));
$hcKhoa = (int)$d->getLastInsertId();
$file = sys_get_temp_dir().'/'.$tag.'.xlsx';
try
{
	hc_book($file, array(array('1', $tag.'-1', 'NGUYỄN VĂN A', $cccd, $gv, '51A-123.45', '0901 234 567')));
	hc_import($file);
	$hv = $d->rawQueryOne('select * from #_dt_hocvien where id_khoa = ? and cccd = ?', array($hcKhoa, $cccd));
	hc_check($hv && $hv['sdt'] === '0901 234 567' && $hv['bien_so'] === '51A-123.45', 'BC1 import stores Số điện thoại and Xe, got '.json_encode($hv ? array($hv['sdt'], $hv['bien_so']) : null));
	echo "PASS import stores phone and plate\n";

	hc_book($file, array(array('1', $tag.'-1', 'NGUYỄN VĂN A', $cccd, $gv, '#VALUE!', '')));
	hc_import($file);
	$hv = $d->rawQueryOne('select * from #_dt_hocvien where id_khoa = ? and cccd = ?', array($hcKhoa, $cccd));
	hc_check($hv['sdt'] === '0901 234 567' && $hv['bien_so'] === '51A-123.45', 'Blank or #VALUE! cells keep stored values, got '.json_encode(array($hv['sdt'], $hv['bien_so'])));
	echo "PASS blank/#VALUE! keeps old values\n";

	$rows = dt_portal_student_rows(dt_gv_key($gv), $hcKhoa, '');
	hc_check(count($rows) === 1, 'Portal lists the teacher student');
	$row = $rows[0];
	hc_check($row['sdt'] === '0901 234 567' && $row['bien_so'] === '51A-123.45' && $row['ngay_khaigiang'] === '2026-08-05' && $row['ngay_manhoa'] === '2026-11-20', 'Portal rows carry phone, plate, KG and MK dates');
	hc_check(count(dt_portal_student_rows(dt_gv_key($gv), 0, '0901 234')) === 1, 'Portal search matches phone');
	echo "PASS portal rows include phone, plate, course dates\n";
}
finally
{
	$d->rawQuery('delete from #_dt_hocvien where id_khoa = ?', array($hcKhoa));
	$d->rawQuery('delete from #_dt_khoa where id = ?', array($hcKhoa));
	$d->rawQuery('delete from #_xd_hocvien where khoa = ?', array($tag));
	if(is_file($file)) unlink($file);
}
echo "ALL PASS\n";
