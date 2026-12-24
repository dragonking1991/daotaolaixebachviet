<?php
/* Sổ xét hoàn thành khóa học theo kỳ kiểm tra: STT bắt đầu do người dùng nhập, đếm liên tục.
 * Run inside the web container: php scripts/regression_htkh_so.php */
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
error_reporting(E_ALL & ~E_DEPRECATED);
define('SOURCES', dirname(__DIR__).'/admin/sources/');
define('LIBRARIES', dirname(__DIR__).'/libraries/');
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/export.php';
require SOURCES.'daotao/htkh.php';

function so_check($ok, $message) { if(!$ok) throw new RuntimeException('FAIL: '.$message); }
set_exception_handler(function($e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); });

so_check(dt_htkh_so_stt_start('11') === 11, 'Start number is read');
so_check(dt_htkh_so_stt_start('') === 1 && dt_htkh_so_stt_start(null) === 1, 'Empty start defaults to 1');
foreach(array('0', '-3', 'abc', '1.5', '1000000') as $bad)
	so_check(dt_htkh_so_stt_start($bad) === null, 'Invalid start rejected: '.$bad);
echo "PASS start number\n";

$doc = dt_htkh_build_document('B-001', 'NGUYỄN VĂN A', '2000-03-05', 'B', '', 'K1', '', '', '15/12/2026', 'X', 'gd');
so_check($doc['ngay_xac_nhan'] === '15/12/2026', 'Document keeps the confirmation date as dd/mm/yyyy');
$docs = array($doc, dt_htkh_build_document('B-002', 'TRẦN THỊ B', '1999', 'B', '', 'K1', '', '', '2026-12-16', 'X', 'gd'));
$rows = dt_htkh_so_rows($docs, 11);
so_check($rows === array(
	array(11, 'NGUYỄN VĂN A', '05/03/2000', 'B-001', '15/12/2026', '', ''),
	array(12, 'TRẦN THỊ B', '1999', 'B-002', '16/12/2026', '', ''),
), 'Rows count up from the start number, got '.json_encode($rows, JSON_UNESCAPED_UNICODE));
echo "PASS rows\n";

$sheet = dt_htkh_so_xlsx($rows)->getActiveSheet();
so_check(trim(preg_replace('/\s+/', ' ', $sheet->getCell('A1')->getValue())) === 'Số TT', 'Header A1');
so_check($sheet->getCell('D1')->getValue() === 'Số Giấy xác nhận hoàn thành khóa đào tạo', 'Header D1');
so_check($sheet->getCell('A2')->getValue() == 11 && $sheet->getCell('A3')->getValue() == 12, 'STT column');
so_check($sheet->getCell('B3')->getValue() === 'TRẦN THỊ B' && $sheet->getCell('E2')->getValue() === '15/12/2026', 'Data cells');
so_check(abs($sheet->getColumnDimension('B')->getWidth() - 30.3) < 0.01, 'Template column width');
so_check($sheet->getStyle('G3')->getBorders()->getBottom()->getBorderStyle() === 'thin', 'Table borders');
so_check($sheet->getHighestDataRow() === 3, "No extra rows, got ".$sheet->getHighestDataRow());
echo "PASS excel\n";

$html = dt_htkh_so_html($rows, array('ten' => 'Kỳ <1>', 'ngay_kt' => '2026-12-20'), 'index.php?com=daotao&act=htkh');
so_check(strpos($html, '<td class="c">11</td>') !== false && strpos($html, 'NGUYỄN VĂN A') !== false, 'Print page lists rows');
so_check(strpos($html, 'Kỳ &lt;1&gt;') !== false, 'Print page escapes exam name');
echo "PASS print\n";
echo "ALL PASS\n";
