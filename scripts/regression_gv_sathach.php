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
require LIBRARIES.'PHPExcel.php';
$d = new PDODb($config['database']);

function gv_sh_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}
function gv_sh_query($sql, $params = array())
{
	global $d;
	$result = $d->rawQuery($sql, $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException(json_encode($d->getLastError()));
	return $result;
}
function gv_sh_ids($rows)
{
	$ids = array_map('intval', array_column($rows, 'id'));
	sort($ids);
	return $ids;
}
class GvShPageDependency
{
	public function setSeo($key, $value) {}
	public function getPageURL() { return 'cong-giao-vien'; }
	public function getBreadCrumbs() { return ''; }
}
// Keep unrelated schedule setup from touching persistent tables.
function lo_ensure_tables() {}

$mode = $argv[1] ?? 'lookup';
if(!in_array($mode, array('lookup', 'empty', 'initial', 'invalid-date', 'array-date', 'default-pass', 'logged-out', 'query-error', 'render', 'keyword'), true))
	throw new InvalidArgumentException('Unknown regression mode.');
$tables = array('dt_hocvien', 'dt_sat_hach', 'dt_setting', 'dt_lo_dot');
try
{
	foreach($tables as $table)
	{
		$definition = gv_sh_query('show create table #_'.$table);
		gv_sh_query(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']));
	}
	foreach(array(
		array(1, 7, '012345678901', 'teacher-a'),
		array(2, 8, '012345678901', 'teacher-b'),
		array(3, 7, '012345678902', 'teacher-a'),
		array(4, 7, '12345678903', 'teacher-a'),
		array(5, 7, '012345678904', 'teacher-b'),
		array(6, 7, '012345678905', 'teacher-a'),
	) as $student)
		gv_sh_query('insert into #_dt_hocvien (id,id_khoa,cccd,gv_key) values (?,?,?,?)', $student);
	$serial = (string)(int)PHPExcel_Shared_Date::PHPToExcel(gmmktime(0, 0, 0, 12, 9, 2026));
	foreach(array(
		array(1, 7, '012345678901', '2026-12-09', 'Fixture An <script>alert(1)</script>', 'Đạt', ''),
		array(2, 7, '12345678902', '09/12/2026', 'Fixture Bình', 'Không đạt', ''),
		array(3, 7, '012345678903', $serial, 'Fixture Chi', '', 'Đạt'),
		array(4, 8, '012345678901', '2026-12-09', 'Other course', 'Đạt', ''),
		array(5, 7, '012345678904', '2026-12-09', 'Other teacher', 'Đạt', ''),
		array(6, 7, '012345678901', '2026-12-10', 'Later exam', 'Đạt', ''),
		array(7, 0, '012345678901', '2026-12-09', 'Latest roster belongs to B', 'Đạt', ''),
		array(8, 0, '012345678999', '2026-12-09', 'No assigned student', 'Đạt', ''),
		array(9, 0, '012345678905', '2026-12-09', 'Fixture Dũng', '', ''),
	) as $exam)
		gv_sh_query("insert into #_dt_sat_hach (id,id_khoa,cccd,ngay_sh,hoten,ket_luan,ket_qua,id_ky,giaovien,hang,ma_khoa,diem_lt,lt,so_gplx,ghi_chu) values (?,?,?,?,?,?,?,?,'teacher-a','B1','FIXTURE',0,'Không đạt','TEST-GPLX','Test note')", array_merge($exam, array($exam[0])));

	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '2026-12-09')) === array(1, 2, 3, 9), 'Date lookup must include historical results, all three stored date formats and both CCCD variants, without exposing another teacher/course.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-b', '2026-12-09')) === array(4, 5, 7), 'Standalone results must use the latest assigned roster.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '2026-12-10')) === array(6), 'Changing dates must return only results from the selected day.');
	gv_sh_check(dt_portal_sathach_lookup('teacher-a', '2026-12-11') === array(), 'A day without results must be empty.');
	gv_sh_check(dt_portal_sathach_lookup("teacher-a' OR 1=1 --", '2026-12-09') === array(), 'Teacher scope must be parameterized.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '', 'bình')) === array(2), 'Name search works without a date and ignores case.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '', 'fixture')) === array(1, 2, 3, 9), 'Name search stays inside the teacher scope.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '', '012345678905')) === array(9), 'CCCD search finds the exam.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '', '12345678902')) === array(2), 'CCCD search matches without the leading zero.');
	gv_sh_check(gv_sh_ids(dt_portal_sathach_lookup('teacher-a', '2026-12-10', 'later')) === array(6) && dt_portal_sathach_lookup('teacher-a', '2026-12-09', 'later') === array(), 'Date and keyword combine.');
	gv_sh_check(dt_portal_sathach_lookup('teacher-a', '', '%%') === array(), 'LIKE wildcards are literal.');
	foreach(array(array('', '2026-12-09'), array('teacher-a', '2026-02-30'), array('teacher-a', ''), array('teacher-a', '', 'a')) as $invalid)
	{
		try { dt_portal_sathach_lookup($invalid[0], $invalid[1], $invalid[2] ?? ''); throw new RuntimeException('Invalid lookup was accepted.'); }
		catch(InvalidArgumentException $error) { gv_sh_check($error->getMessage() !== '', 'Invalid input must provide an explanation.'); }
	}
	gv_sh_check(dt_portal_sathach_display_date($serial) === '09/12/2026', 'Excel dates must display the actual exam day.');
	$latest = dt_portal_sathach_latest_map(array(array('hv' => array('cccd' => '012345678903'))));
	gv_sh_check($latest['012345678903']['_date_key'] === '2026-12-09', 'Existing latest-exam lookup must also handle Excel dates.');

	$seo = $breadcr = $func = new GvShPageDependency();
	$title_crumb = '';
	$_SESSION = array('dt_gv' => array('id' => 1, 'cccd' => '999999999999', 'hoten' => 'Fixture Teacher', 'gv_key' => 'teacher-a', 'must_change' => $mode === 'default-pass' ? 1 : 0));
	if($mode === 'logged-out') $_SESSION = array();
	$_POST = array();
	$_GET = array('tab' => 'sathach', 'ngay_sh' => '2026-12-09');
	if($mode === 'empty') $_GET['ngay_sh'] = '2026-12-11';
	if($mode === 'initial') unset($_GET['ngay_sh']);
	if($mode === 'keyword') $_GET = array('tab' => 'sathach', 'tu_khoa' => 'Bình');
	if($mode === 'invalid-date') $_GET['ngay_sh'] = '2026-02-30';
	if($mode === 'array-date') $_GET['ngay_sh'] = array('2026-12-09');
	if($mode === 'query-error') gv_sh_query('alter table #_dt_sat_hach rename column ngay_sh to missing_date');
	$_REQUEST = $_GET;
	require SOURCES.'cong_giaovien.php';
	ob_start();
	require dirname(__DIR__).'/templates/daotao/giaovien_tpl.php';
	$html = ob_get_clean();

	if(in_array($mode, array('lookup', 'render'), true))
	{
		gv_sh_check($dtTab === 'sathach' && $dtGvErr === '' && empty($dtCfg['show_sathach']), 'The new tab must work independently of the latest-exam column setting.');
		gv_sh_check(gv_sh_ids($dtShResults) === array(1, 2, 3, 9), 'Portal must use the authenticated teacher scope and selected date.');
		gv_sh_check(strpos($html, '<script>alert(1)</script>') === false && strpos($html, '&lt;script&gt;') !== false, 'Student data must be HTML escaped.');
		gv_sh_check(strpos($html, 'Chưa có kết luận') !== false && strpos($html, 'Không đạt') !== false && strpos($html, '<strong>0</strong>') !== false, 'Missing conclusions, failed subjects and zero scores must display correctly.');
		gv_sh_check(strpos($html, 'TEST-GPLX') !== false && substr_count($html, '<td>') > 0, 'Exam details must be rendered.');
		gv_sh_check(substr_count($html, '<td><span class="dt-gv-badge is-pass">09/12/2026</span></td>') === 2, 'Only passed exams may show a passed-exam date, including fallback conclusions and Excel dates.');
		preg_match_all('/<tbody>(.*?)<\/tbody>/s', $html, $bodies);
		preg_match_all('/<tr>(.*?)<\/tr>/s', $bodies[1][0], $rows);
		gv_sh_check(count($rows[1]) === 4, 'Rendered table must contain exactly four permitted exam rows.');
		foreach($rows[1] as $row) gv_sh_check(substr_count($row, '<td') === 12, 'Each result row must match the 12-column header.');
	}
	elseif($mode === 'keyword')
		gv_sh_check($dtGvErr === '' && gv_sh_ids($dtShResults) === array(2) && strpos($html, 'value="Bình"') !== false && strpos($html, 'Fixture Bình') !== false, 'Portal name search renders matching results and keeps the keyword.');
	elseif(in_array($mode, array('invalid-date', 'array-date', 'query-error'), true))
	{
		gv_sh_check($dtGvErr !== '' && !$dtShResults, 'Failed lookup must show an error instead of results.');
		gv_sh_check(strpos($html, 'Không có kết quả sát hạch') === false && strpos($html, 'Tổng:') === false, 'A lookup failure must not look like a successful empty result.');
	}
	elseif($mode === 'empty' || $mode === 'initial')
		gv_sh_check(!$dtShResults && strpos($html, $mode === 'empty' ? 'Không có kết quả sát hạch' : 'Chọn ngày sát hạch') !== false, 'Initial and empty-result states must have distinct guidance.');
	else
		gv_sh_check(!$dtShResults && strpos($html, 'id="dt-gv-sh-kw"') === false, 'Logged-out and default-password sessions must not load or render exam results.');
	echo $mode === 'render' ? $html : 'PASS: teacher exam lookup '.$mode."\n";
}
finally
{
	foreach(array_reverse($tables) as $table) $d->rawQuery('drop temporary table if exists table_'.$table);
}
