<?php
/* Regression: chọn theme theo mùa (Noel / Tết / tự động).
   Chạy: php scripts/regression_season_theme.php */
error_reporting(E_ALL);
ini_set('display_errors', 'stderr');
require __DIR__.'/../libraries/season_theme.php';

$fail = 0;
function check($label, $actual, $expected)
{
	global $fail;
	if($actual === $expected) { echo "PASS  $label\n"; return; }
	$fail++;
	echo "FAIL  $label: expected ".var_export($expected, true).", got ".var_export($actual, true)."\n";
}

$auto = array(
	'2025-11-30' => 'default', '2025-12-01' => 'noel', '2025-12-24' => 'noel', '2025-12-31' => 'noel',
	'2026-01-01' => 'default', '2026-01-14' => 'default', '2026-01-15' => 'tet', '2026-02-17' => 'tet',
	'2026-03-03' => 'tet', '2026-03-04' => 'default',
	'2028-01-15' => 'tet', '2028-01-26' => 'tet', '2028-02-09' => 'tet', '2028-02-10' => 'default',
	'2034-03-05' => 'tet', '2034-03-06' => 'default',
	'2041-01-14' => 'default', '2041-01-20' => 'tet', '2041-02-15' => 'tet', '2041-02-16' => 'default', '2041-12-10' => 'noel',
	'2099-01-15' => 'tet', '2099-02-04' => 'tet', '2099-02-05' => 'default',
);
foreach($auto as $date => $expected) check("auto $date", season_theme_resolve('auto', $date), $expected);

check('manual noel ignores date', season_theme_resolve('noel', '2026-07-01'), 'noel');
check('manual tet ignores date', season_theme_resolve('tet', '2026-12-25'), 'tet');
check('default stays default in Noel', season_theme_resolve('default', '2026-12-25'), 'default');
check('unknown mode falls back', season_theme_resolve('<script>', '2026-12-25'), 'default');
check('mode is case-insensitive', season_theme_resolve(' TET ', '2026-07-01'), 'tet');
check('non-string mode falls back', season_theme_resolve(array('noel'), '2026-12-25'), 'default');
check('DateTime input', season_theme_resolve('auto', new DateTime('2027-02-06')), 'tet');
check('tet window 2026', season_theme_tet_window(2026), array('start' => '2026-01-15', 'tet' => '2026-02-17', 'end' => '2026-03-03'));
check('tet window 2099 computed', season_theme_tet_window(2099), array('start' => '2099-01-15', 'tet' => '2099-01-21', 'end' => '2099-02-04'));
check('tet window out of range', season_theme_tet_window(2300), null);

/* Mùng 1 Tết theo âm lịch Việt Nam (UTC+7): 1985/2007/2030 khác lịch Trung Quốc, 2034 có tháng 11 nhuận. */
$tetRef = array(
	1985 => '1985-01-21', 2007 => '2007-02-17', 2020 => '2020-01-25', 2023 => '2023-01-22',
	2024 => '2024-02-10', 2025 => '2025-01-29', 2026 => '2026-02-17', 2027 => '2027-02-06',
	2028 => '2028-01-26', 2029 => '2029-02-13', 2030 => '2030-02-02', 2031 => '2031-01-23',
	2032 => '2032-02-11', 2033 => '2033-01-31', 2034 => '2034-02-19', 2035 => '2035-02-08',
	2036 => '2036-01-28', 2037 => '2037-02-15', 2038 => '2038-02-04', 2039 => '2039-01-24',
	2040 => '2040-02-12', 2041 => '2041-02-01', 2050 => '2050-01-23',
);
foreach($tetRef as $year => $date) check("tet date $year", season_theme_tet_date($year), $date);
for($year = 1990; $year <= 2150; $year++) {
	$window = season_theme_tet_window($year);
	$ok = $window && $window['tet'] >= sprintf('%04d-01-21', $year) && $window['tet'] <= sprintf('%04d-02-20', $year);
	if(!$ok) check("tet $year within 21/01-20/02", $window, 'valid window');
}
check('tet 1990-2150 within 21/01-20/02', true, true);

/* Xem trước ?season=: chỉ admin đã đăng nhập */
$login_admin = 'login_admin_test';
$_SESSION = array();
$_GET = array('season' => 'tet');
check('guest cannot preview', season_theme_active(array('theme_mua' => 'default'), '2026-07-01'), 'default');
$_SESSION[$login_admin] = array('active' => true);
check('admin can preview', season_theme_active(array('theme_mua' => 'default'), '2026-07-01'), 'tet');
$_GET = array('season' => 'auto');
check('preview auto ignored', season_theme_active(array('theme_mua' => 'noel'), '2026-07-01'), 'noel');
$_GET = array('season' => array('tet'));
check('preview array ignored', season_theme_active(array('theme_mua' => 'auto'), '2026-12-02'), 'noel');
$_GET = array();
check('missing options', season_theme_active(null, '2026-12-02'), 'default');

check('body class off', season_theme_body_class('default'), 'season-off');
check('body class noel', season_theme_body_class('noel'), 'season-on season-noel');
check('no assets for default', season_theme_head('default', ''), '');
$head = season_theme_head('tet', '../', 'admin');
check('admin css path', strpos($head, 'href="../assets/season/season.css?v=') !== false, true);
check('admin js path', strpos($head, 'src="../assets/season/season.js?v=') !== false, true);
check('config json', strpos($head, 'window.SEASON_THEME={"theme":"tet","context":"admin"}') !== false, true);
check('assets exist', is_file(__DIR__.'/../assets/season/season.css') && is_file(__DIR__.'/../assets/season/season.js'), true);

echo $fail ? "\n$fail FAILED\n" : "\nALL PASS\n";
exit($fail ? 1 : 0);
