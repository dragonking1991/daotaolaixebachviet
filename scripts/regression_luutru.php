<?php
if(PHP_SAPI !== 'cli') exit('CLI only');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require SOURCES.'daotao/luutru.php';
require SOURCES.'daotao/ops.php';

function luutru_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}

function dt_can($section, $action)
{
	return in_array($action, array('view', 'import', 'delete'), true);
}

$categories = dt_luutru_categories();
luutru_check(count($categories) === 9, 'Expected the report and eight document categories.');
luutru_check(isset($categories['bao_cao_1'], $categories['thong_bao'], $categories['phong_dao_tao'], $categories['cong_van'],
	$categories['hop_dong_thu_viec'], $categories['hop_dong_lao_dong'], $categories['hop_dong_thue_xe'],
	$categories['rut_hoc_phi'], $categories['quyet_dinh']), 'A required archive category is missing.');

$pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";
luutru_check(dt_luutru_file_type('pdf', $pdf) === 'application/pdf', 'Valid PDF scan was rejected.');

$rejected = false;
try { dt_luutru_file_type('pdf', '<html><script>alert(1)</script></html>'); }
catch(InvalidArgumentException $error) { $rejected = true; }
luutru_check($rejected, 'HTML content disguised as a PDF must be rejected.');

$rejected = false;
try { dt_luutru_file_type('svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'); }
catch(InvalidArgumentException $error) { $rejected = true; }
luutru_check($rejected, 'Active or unsupported file types must be rejected.');

$binary = "\x00\xFFscan\nwith\0binary";
$tiff = base64_decode('SUkqAAgAAAAAAA==');
luutru_check(strlen($tiff) > 4, 'Fixture is invalid.');
$tiffMime = (new finfo(FILEINFO_MIME_TYPE))->buffer($tiff);
if($tiffMime === 'image/tiff') luutru_check(dt_luutru_file_type('tif', $tiff) === 'image/tiff', 'Valid TIFF scan was rejected.');
$backupValue = dt_backup_sql_value('dt_luutru_giaovu', 'file_data', $binary);
luutru_check(preg_match("/^FROM_BASE64\\('([A-Za-z0-9+\\/=]*)'\\)$/", $backupValue, $match) === 1 &&
	base64_decode($match[1], true) === $binary, 'Binary scan backups must preserve arbitrary bytes and line breaks.');

$dt_luutru_rows = array(array(
	'id'=>1, 'ten_khoa'=>"Khóa');alert(1);//", 'loai_tai_lieu'=>'cong_van', 'so_cong_van'=>'12/CV',
	'ngay_cong_van'=>'2026-12-05', 'noi_dung'=>'Tài liệu thử', 'noi_nhan'=>'Phòng đào tạo', 'ghi_chu'=>'',
	'ten_file'=>"scan'.pdf", 'file_size'=>strlen($pdf), 'nguoi_tao'=>'test', 'ngaytao'=>time(),
));
$dt_luutru_categories = $categories;
$dt_luutru_names = array();
$dt_luutru_paging = '';
$dt_luutru_total = 1;
$dt_luutru_query = '';
$dt_luutru_category = '';
$dt_luutru_form = array();
ob_start();
include dirname(__DIR__).'/admin/templates/daotao/luutru/items_tpl.php';
$html = ob_get_clean();
luutru_check(strpos($html, 'name="file_scan[]" multiple') !== false, 'Archive form must accept multiple scans.');
luutru_check(strpos($html, 'act=luutruFile&amp;id=1') !== false, 'Archive list must expose the original scan for printing.');
luutru_check(strpos($html, 'onsubmit=') === false && strpos($html, '&#039;') !== false, 'Archive values must not be interpolated into executable JavaScript.');

echo "PASS training archive: categories, PDF validation, rejected file types, binary-safe backups, escaped archive list\n";
