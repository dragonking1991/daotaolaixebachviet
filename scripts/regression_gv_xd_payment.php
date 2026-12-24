<?php
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
set_exception_handler(function($error) { fwrite(STDERR, $error->getMessage()."\n".$error->getTraceAsString()."\n"); exit(1); });
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
require LIBRARIES.'daotao_lib.php';
$d = new PDODb($config['database']);

function gv_xd_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}
function gv_xd_query($sql, $params = array())
{
	global $d;
	$result = $d->rawQuery($sql, $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException(json_encode($d->getLastError()));
	return $result;
}
function gv_xd_ids($rows)
{
	return array_map('intval', array_column($rows, 'id'));
}
class GvXdPageDependency
{
	public function setSeo($key, $value) {}
	public function getPageURL() { return 'cong-giao-vien'; }
	public function getBreadCrumbs() { return ''; }
}
function lo_ensure_tables() {}

$mode = $argv[1] ?? 'default';
if(!in_array($mode, array('default', 'batch', 'invalid-date', 'array-date', 'no-payment', 'default-pass', 'closed-default', 'closed-batch', 'admin-toggle'), true))
	throw new InvalidArgumentException('Unknown regression mode.');
$tables = array('xd_hocvien', 'dt_setting', 'dt_lo_dot');
try
{
	foreach($tables as $table)
	{
		$definition = gv_xd_query('show create table #_'.$table);
		gv_xd_query(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']));
	}
	gv_xd_query("CREATE TEMPORARY TABLE #_xd_dot_mo (ngay_thanh_toan DATE NOT NULL, user_mo VARCHAR(100) NOT NULL DEFAULT '', ngaymo INT(11) UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (ngay_thanh_toan))");
	$tables[] = 'xd_dot_mo';
	foreach(array(
		array(1, 'Fixture An <script>alert(1)</script>', '012345678901', 'K01', 'CK', 'teacher-a', 1500000, 1450000, '2026-12-01'),
		array(2, 'Fixture Bình', '012345678902', 'K01', 'BT', 'teacher-a', 900000, 900000, '2026-12-01'),
		array(3, 'Fixture Chi', '012345678903', 'K02', 'CK', 'teacher-a', 1200000, 1200000, '2026-12-10'),
		array(4, 'Other teacher', '012345678904', 'K01', 'CK', 'teacher-b', 1000000, 1000000, '2026-12-01'),
		array(5, 'Unpaid', '012345678905', 'K01', 'CK', 'teacher-a', 0, 0, null),
	) as $row)
		gv_xd_query('insert into #_xd_hocvien (id,ho_ten,cccd,khoa,nhom,gv_key,gv_hoten,dinh_muc,so_tien_thanh_toan,ngay_thanh_toan) values (?,?,?,?,?,?,?,?,?,?)',
			array($row[0], $row[1], $row[2], $row[3], $row[4], $row[5], $row[5], $row[6], $row[7], $row[8]));

	gv_xd_check(dt_portal_xd_paid_batches('teacher-a') === array() && dt_portal_xd_paid_students('teacher-a', '2026-12-01') === array(), 'Batches must stay hidden until the center opens them.');
	$openDates = ($mode === 'closed-default' || $mode === 'closed-batch') ? array('2026-12-01') : array('2026-12-01', '2026-12-10');
	if($mode === 'admin-toggle')
	{
		require dirname(__DIR__).'/admin/sources/xangdau/loc.php';
		gv_xd_check(xd_loc_dot_mo_set(array('2026-12-10', '2026-12-10', 'bad', '2026-02-30'), true, 'tester') === 1, 'Open must dedupe and skip invalid dates.');
		gv_xd_check(xd_loc_dot_mo_set(array('2026-12-10'), true, 'tester2') === 1, 'Re-opening must be idempotent.');
		$row = gv_xd_query('select user_mo from #_xd_dot_mo where ngay_thanh_toan = ?', array('2026-12-10'));
		gv_xd_check(count($row) === 1 && $row[0]['user_mo'] === 'tester', 'Re-opening must keep the original opener.');
		gv_xd_check(array_column(dt_portal_xd_paid_batches('teacher-a'), 'ngay_thanh_toan') === array('2026-12-10'), 'Opened batch must appear on the portal.');
		xd_loc_dot_mo_load('', '');
		gv_xd_check(array_column($xd_loc_dot_mo_data, 'ngay_thanh_toan') === array('2026-12-10', '2026-12-01') && (int)$xd_loc_dot_mo_data[1]['so_gv'] === 2 && (int)$xd_loc_dot_mo_data[1]['so_hv'] === 3, 'Admin batch list must cover all teachers per date.');
		gv_xd_check($xd_loc_dot_mo_map === array('2026-12-10' => true, '2026-12-01' => false), 'Admin status map must reflect open/closed batches.');
		xd_loc_dot_mo_load('2026-12-05', '');
		gv_xd_check(array_column($xd_loc_dot_mo_data, 'ngay_thanh_toan') === array('2026-12-10'), 'Admin batch list must respect the date filter.');
		gv_xd_check(xd_loc_dot_mo_set(array('2026-12-10'), false, 'tester') === 1 && dt_portal_xd_paid_batches('teacher-a') === array(), 'Closing must hide the batch again.');
		try { xd_loc_dot_mo_set(array('x'), true, 'tester'); throw new RuntimeException('Empty selection was accepted.'); }
		catch(InvalidArgumentException $error) {}
		echo "PASS teacher portal XD payment batches: admin-toggle\n";
		return;
	}
	foreach($openDates as $openDate) gv_xd_query('insert into #_xd_dot_mo (ngay_thanh_toan, user_mo, ngaymo) values (?, ?, ?)', array($openDate, 'tester', time()));

	$batches = dt_portal_xd_paid_batches('teacher-a');
	if($mode === 'closed-default' || $mode === 'closed-batch') gv_xd_check(array_column($batches, 'ngay_thanh_toan') === array('2026-12-01') && dt_portal_xd_paid_students('teacher-a', '2026-12-10') === array(), 'Closed batches must be hidden.');
	else gv_xd_check(array_column($batches, 'ngay_thanh_toan') === array('2026-12-10', '2026-12-01'), 'Batches must be one per payment date, newest first, excluding unpaid students.');
	$batchDec = array_column($batches, null, 'ngay_thanh_toan');
	gv_xd_check((int)$batchDec['2026-12-01']['so_hv'] === 2 && (float)$batchDec['2026-12-01']['tong_tien'] === 2350000.0, 'Batch totals must only include this teacher.');
	gv_xd_check(gv_xd_ids(dt_portal_xd_paid_students('teacher-a', '2026-12-01')) === array(1, 2), 'Batch students must be scoped to teacher and date.');
	gv_xd_check(dt_portal_xd_paid_students("teacher-a' OR 1=1 --", '2026-12-01') === array(), 'Teacher scope must be parameterized.');
	foreach(array(array('', '2026-12-01'), array('teacher-a', '2026-02-30'), array('teacher-a', '01/12/2026')) as $invalid)
	{
		try { dt_portal_xd_paid_students($invalid[0], $invalid[1]); throw new RuntimeException('Invalid lookup was accepted.'); }
		catch(InvalidArgumentException $error) { gv_xd_check($error->getMessage() !== '', 'Invalid input must explain the problem.'); }
	}

	$teacher = array('id' => 1, 'cccd' => '999999999999', 'hoten' => 'Fixture Teacher', 'gv_key' => 'teacher-a', 'must_change' => 0);
	$get = array('tab' => 'xd');
	if($mode === 'batch') $get['dot_tt'] = '2026-12-01';
	if($mode === 'invalid-date') $get['dot_tt'] = '2026-02-30';
	if($mode === 'closed-batch') $get['dot_tt'] = '2026-12-10';
	if($mode === 'array-date') $get['dot_tt'] = array('2026-12-01');
	if($mode === 'no-payment') $teacher['gv_key'] = 'teacher-c';
	if($mode === 'default-pass') $teacher['must_change'] = 1;
	$seo = $breadcr = $func = new GvXdPageDependency();
	$title_crumb = '';
	$_SESSION = array('dt_gv' => $teacher); $_POST = array(); $_GET = $get; $_REQUEST = $get;
	require SOURCES.'cong_giaovien.php';
	ob_start();
	require dirname(__DIR__).'/templates/daotao/giaovien_tpl.php';
	$html = ob_get_clean();

	if($mode === 'default')
	{
		gv_xd_check($dtTab === 'xd' && $dtGvErr === '' && $dtXdDate === '2026-12-10' && gv_xd_ids($dtXdStudents) === array(3), 'Tab must open the newest batch by default.');
		gv_xd_check(strpos($html, 'Thanh toán XD') !== false && strpos($html, '<option value="2026-12-01">01/12/2026 · 2 HV · 2.350.000 đ</option>') !== false, 'Batch selector must list every batch with totals.');
	}
	elseif($mode === 'batch')
	{
		gv_xd_check($dtGvErr === '' && gv_xd_ids($dtXdStudents) === array(1, 2), 'Selected batch must show its students.');
		gv_xd_check(strpos($html, '<script>alert(1)</script>') === false && strpos($html, '&lt;script&gt;') !== false, 'Student data must be escaped.');
		gv_xd_check(strpos($html, '1.450.000') !== false && strpos($html, 'Other teacher') === false && strpos($html, 'tổng <strong>2.350.000 đ</strong>') !== false, 'Rows and total must reflect only this teacher batch.');
		preg_match_all('/<tbody>(.*?)<\/tbody>/s', $html, $bodies);
		preg_match_all('/<tr>(.*?)<\/tr>/s', $bodies[1][0], $rows);
		gv_xd_check(count($rows[1]) === 2, 'Table must contain exactly the two batch students.');
		foreach($rows[1] as $row) gv_xd_check(substr_count($row, '<td') === 6, 'Each row must match the 6-column header.');
	}
	elseif($mode === 'closed-default')
		gv_xd_check($dtGvErr === '' && $dtXdDate === '2026-12-01' && gv_xd_ids($dtXdStudents) === array(1, 2) && strpos($html, '2026-12-10') === false, 'Default must open the newest open batch and never list closed ones.');
	elseif($mode === 'closed-batch')
		gv_xd_check(strpos($dtGvErr, 'chưa được mở') !== false && !$dtXdStudents && strpos($html, 'Fixture Chi') === false && strpos($html, '<option value="2026-12-01">') !== false, 'Requesting a closed batch must explain it and keep the open batches selectable.');
	elseif($mode === 'invalid-date' || $mode === 'array-date')
		gv_xd_check($dtGvErr !== '' && !$dtXdStudents && strpos($html, 'Đợt <strong>') === false, 'Invalid batch must show an error, not an empty result.');
	elseif($mode === 'no-payment')
		gv_xd_check($dtGvErr === '' && !$dtXdStudents && strpos($html, 'Chưa có đợt thanh toán XD') !== false, 'Teacher without payments must see guidance.');
	else
		gv_xd_check(!$dtXdBatches && !$dtXdStudents && strpos($html, 'thanh toán XD theo đợt') === false, 'Default-password sessions must not load payments.');

	echo "PASS teacher portal XD payment batches: ".$mode."\n";
}
finally
{
	foreach(array_reverse($tables) as $table) $d->rawQuery('drop temporary table if exists table_'.$table);
}
