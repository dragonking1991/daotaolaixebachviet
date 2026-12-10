<?php
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require SOURCES.'xangdau/loc.php';
require SOURCES.'xangdau/export_tonghop.php';

class XdLocFilterFakeDb
{
	public $queries = array();
	public function rawQuery($sql, $params = array())
	{
		$this->queries[] = array($sql, $params);
		return array(array('gv_key' => 'gv-hai'));
	}
}

function xd_assert($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}

$summary = array(
	array('gv_key' => 'gv-trong', 'gv_hoten' => 'Nguyễn Đình Trọng', 'so_hv_chon' => 7, 'tong_chi' => 8400000),
	array('gv_key' => 'gv-hai', 'gv_hoten' => 'Lê Văn Hải', 'so_hv_chon' => 2, 'tong_chi' => 2400000),
);
$selected = array();
for($i = 0; $i < 7; $i++) $selected[] = array('gv_key' => 'gv-trong', 'so_tien_thanh_toan' => 1200000);
$selected[] = array('gv_key' => 'gv-hai', 'so_tien_thanh_toan' => 1200000);
$selected[] = array('gv_key' => 'gv-hai', 'so_tien_thanh_toan' => 1200000);

$db = new XdLocFilterFakeDb();
list($s, $g) = xd_loc_apply_filters($db, $selected, $summary, 'T11', '', '', 'trọng', '');
xd_assert(array_column($g, 'gv_key') === array('gv-trong'), 'Teacher keyword must keep only the matching teacher summary.');
xd_assert(count($s) === 7 && array_sum(array_column($s, 'so_tien_thanh_toan')) === 8400000, 'Teacher keyword must keep only that teacher\'s 7 students / 8.400.000.');
xd_assert(empty($db->queries), 'Teacher-only filter must not query invoices.');

list($s, $g) = xd_loc_apply_filters($db, $selected, $summary, 'T11', '2026-11-01', '', '', 'HD09');
xd_assert(array_column($g, 'gv_key') === array('gv-hai') && count($s) === 2, 'Invoice-number filter must keep only teachers owning a matching invoice.');
xd_assert($db->queries[0][1] === array('%HD09%', 'T11', '2026-11-01'), 'Invoice lookup must respect the selected period and dates.');

list($s, $g) = xd_loc_apply_filters($db, $selected, $summary, '', '', '', '', '');
xd_assert(count($g) === 2 && count($s) === 9, 'Without filters the export must include every teacher.');

foreach(array(array('gv-trong'), array('gv-trong', 'gv-hai'), array('gv-trong', 'gv-trong')) as $keys)
{
	$rows = xd_selected_gv_export_rows($summary, $keys);
	xd_assert(array_column($rows, 'gv_key') === array_values(array_unique($keys)), 'Only checkbox-selected teachers must be exported, without duplicates.');
	$expected = count(array_unique($keys)) === 1 ? 8400000 : 10800000;
	xd_assert(array_sum(array_column($rows, 'tong_chi')) === $expected, 'The total must include only the selected teachers.');
}
foreach(array(array(), array('missing'), array('gv-trong', 'missing'), 'gv-trong', array(array('gv-trong'))) as $keys)
{
	try { xd_selected_gv_export_rows($summary, $keys); }
	catch(InvalidArgumentException $error) { continue; }
	throw new RuntimeException('Empty, stale or malformed selections must fail instead of exporting all teachers.');
}
$zeroRows = array(array('gv_key'=>'gv-zero', 'gv_hoten'=>'Zero Teacher', 'so_hv_chon'=>0, 'tong_chi'=>0));
xd_assert(xd_selected_gv_export_rows($zeroRows,array('gv-zero')) === $zeroRows, 'An explicitly selected teacher with zero payable students must remain in the report.');

echo "PASS Lọc thanh toán exports follow the selected teacher / invoice filter\n";
