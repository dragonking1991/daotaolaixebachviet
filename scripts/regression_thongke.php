<?php
if(PHP_SAPI !== 'cli') exit("CLI only\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
foreach(array('helpers','kythi','htkh','sathach','thongke') as $file) require_once SOURCES.'daotao/'.$file.'.php';

function tk_check($ok, $msg) { if(!$ok) { fwrite(STDERR, "FAIL $msg\n"); exit(1); } }
function tk_exam($cccd, $date, $kl) { return array('cccd'=>$cccd,'id_khoa'=>1,'hoten'=>"HV $cccd",'hang'=>'B','ma_khoa'=>'K1','ten_khoa'=>'','giaovien'=>'GV','ket_qua_tong'=>$kl,'ket_luan'=>$kl,'lt'=>'','co_ket_qua'=>1,'ngay_kt'=>$date); }
function tk_sh($cccd, $date, $kl) { return array('cccd'=>$cccd,'id_khoa'=>1,'hoten'=>"HV $cccd",'hang'=>'B','ma_khoa'=>'K1','ten_khoa'=>'','giaovien'=>'GV','ngay_sh'=>$date,'ket_luan'=>$kl,'ket_qua'=>''); }

$today = '2026-12-08';
tk_check(dt_thongke_warning('2026-05-01', $today) === 'warn', '6-12 month warning');
tk_check(dt_thongke_warning('2026-09-01', $today) === '', 'under 6 months has no warning');
tk_check(dt_thongke_warning('2025-12-08', $today) === 'over', 'one year is over');

$exams = array(
	tk_exam('001', '2026-11-01', 'Đạt'),
	tk_exam('002', '2026-11-01', 'Đạt'),
	tk_exam('003', '2026-11-01', 'Đạt'),
	tk_exam('004', '2026-05-01', 'Không đạt'),
	tk_exam('005', '2026-02-01', 'Không đạt'),
	tk_exam('005', '2026-11-20', 'Đạt'),
	tk_exam('006', '2026-11-01', 'Vắng'),
);
$sh = array(
	tk_sh('002', '15/11/2026', 'Đạt'),
	tk_sh('003', '2026-11-15', 'Trượt'),
	tk_sh('007', '2026-11-15', ''),
);
$g = dt_thongke_build($exams, $sh, $today);
$ids = function($k) use ($g) { return array_column($g[$k], 'cccd'); };
tk_check($ids('sh_dat') === array('002'), 'sh_dat');
tk_check($ids('sh_chua_dat') === array('003'), 'sh_chua_dat');
tk_check($ids('kt_chua_dat') === array('004'), 'kt_chua_dat excludes later pass and absent');
tk_check($g['kt_chua_dat'][0]['warning'] === 'warn', 'kt_chua_dat warning');
tk_check($ids('kt_chua_sh') === array('005', '001'), 'kt_chua_sh: passed exam without sat hach result; empty result ignored');
echo "PASS thongke grouping and warnings\n";

function dt_req($key, $default = '') { return isset($_REQUEST[$key]) && $_REQUEST[$key] !== '' ? trim((string)$_REQUEST[$key]) : $default; }
function dt_khoa_options() { return array(); }
function dt_can($section, $action) { return true; }
function dt_audit($action, $entity, $count, $detail) {}
function dt_xlsx_simple($title, $filename, $headers, $rows, $textCols = array()) { $GLOBALS['tk_export_rows'] = $rows; }
function dt_export_link($act, $keys)
{
	$params = array_intersect_key($_REQUEST, array_flip($keys));
	return htmlspecialchars('index.php?'.http_build_query(array_merge(array('com'=>'daotao','act'=>$act), $params)));
}
class ThongkeTestDatabase
{
	public $exams;
	public $sh;
	public function rawQuery($sql, $params = array())
	{
		if(strpos($sql, 'from #_dt_ky_thi_hv') !== false) return $this->exams;
		if(strpos($sql, 'from #_dt_sat_hach') !== false) return $this->sh;
		throw new RuntimeException('Unexpected statistics query: '.$sql);
	}
}
$d = new ThongkeTestDatabase();
$exams[0]['hang'] = ' C1 ';
$exams[2]['hang'] = 'C1';
$exams[3]['hang'] = 'C1';
$sh[0]['hang'] = 'c1';
$blank = tk_exam('008', '2026-11-01', 'Đạt'); $blank['hang'] = '';
$legacy = tk_exam('009', '2026-11-01', 'Đạt'); $legacy['hang'] = 'B.01';
$d->exams = array_merge($exams, array($blank, $legacy));
$d->sh = $sh;
$_REQUEST = array('hang'=>'c1', 'nhom'=>'kt_chua_sh');
dt_thongke_list();
tk_check($thongke_filters['hang'] === 'C1' && $thongke_total === 1 && $thongke_items[0]['cccd'] === '001', 'Rank filter trims and matches case without conflating ranks');
tk_check(array_map('count', $thongke_groups) === array('kt_chua_sh'=>1,'sh_chua_dat'=>0,'kt_chua_dat'=>1,'sh_dat'=>1), 'All four cards must use the rank of the classified result, not an earlier attempt');
tk_check(isset($thongke_hangs['B'], $thongke_hangs['B.01'], $thongke_hangs['C1'], $thongke_hangs['NONE']), 'Rank choices must include actual legacy and missing ranks across groups');
foreach(array_keys(dt_thongke_groups()) as $group)
{
	$_REQUEST['nhom'] = $group;
	dt_thongke_export();
	tk_check(array_column($tk_export_rows, 2) === array_column($thongke_groups[$group], 'cccd'), 'Excel rank filter differs from card/list: '.$group);
}
$_REQUEST = array('hang'=>'C1','nhom'=>'kt_chua_dat','canh_bao'=>'1','tu_ngay'=>'2026-01-01','den_ngay'=>'2026-12-31','keyword'=>'004','id_khoa'=>'1');
dt_thongke_list();
dt_thongke_export();
tk_check($thongke_total === 1 && count($tk_export_rows) === 1 && $tk_export_rows[0][2] === '004', 'Rank must combine with course/date/name and warning filters');
ob_start(); require dirname(__DIR__).'/admin/templates/daotao/thongke/items_tpl.php'; $html = ob_get_clean();
tk_check(strpos($html, 'value="C1" selected') !== false, 'Rank selection must remain visible after filtering');
preg_match_all('/href="([^"]+)"/', $html, $links);
$checkedLinks = 0;
foreach($links[1] as $link)
{
	parse_str(parse_url(htmlspecialchars_decode($link), PHP_URL_QUERY) ?? '', $params);
	if(($params['act'] ?? '') === 'exportThongke' || isset($params['nhom']) && (isset($params['tu_ngay']) || isset($params['canh_bao'])))
	{
		if(!isset($params['hang'])) continue;
		tk_check($params['hang'] === 'C1', 'Navigation/export lost the chosen rank');
		$checkedLinks++;
	}
}
tk_check($checkedLinks >= 10, 'Export, group tabs, date shortcuts and warning links must preserve rank');
tk_check(strpos($html, 'href="index.php?com=daotao&amp;act=thongke&amp;nhom=kt_chua_dat"') !== false, 'Clear filters must also clear rank');
foreach(array('B.01'=>array('009'), 'NONE'=>array('008'), 'NO-MATCH'=>array(), ''=>array('005','001','008','009')) as $rank => $expected)
{
	$_REQUEST = array('hang'=>$rank);
	dt_thongke_list();
	$actual = array_column($thongke_items, 'cccd'); sort($actual); sort($expected);
	tk_check($actual === $expected, 'Legacy/missing/unknown/all rank filtering failed: '.$rank);
}
echo "PASS rank statistics: real rank options, all cards, combined filters, result precedence, Excel, navigation and clear filters\n";
