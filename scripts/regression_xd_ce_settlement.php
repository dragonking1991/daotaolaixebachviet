<?php
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db')
	exit("Usage: php scripts/regression_xd_ce_settlement.php --local-db\n");
set_exception_handler(function($error) {
	fwrite(STDERR, get_class($error).': '.$error->getMessage()."\n");
	exit(1);
});
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'xangdau/helpers.php';
require SOURCES.'xangdau/export_excel.php';

function xd_ce_settlement_query($sql, $params = array())
{
	global $d;
	$result = $d->rawQuery($sql, $params);
	if($result === false || $d->getLastErrorCode() !== '00000')
		throw new RuntimeException('Regression SQL failed: '.json_encode($d->getLastError(), JSON_UNESCAPED_UNICODE));
	return $result;
}

function xd_ce_settlement_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}

foreach(array('xd_hocvien','dt_khoa') as $table)
{
	$definition = xd_ce_settlement_query('show create table #_'.$table);
	$sql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']);
	xd_ce_settlement_query(preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql));
}

try
{
	xd_ce_settlement_query("insert into #_dt_khoa (ma_khoa,ten_khoa,hang) values
		('79044K269901','K136-CE','CE'),
		('79044K269902','K14-C1','C1')");
	xd_ce_settlement_query("insert into #_xd_hocvien (id_bangke,khoa,ho_ten,gv_hoten,gv_key,cccd) values
		(880001,'K136-CE','CE settlement leak','Teacher','teacher-1','990000000001'),
		(880001,'K14-C1','C1 settlement','Teacher','teacher-1','990000000002'),
		(880001,'B1-CE','Legacy CE settlement','Teacher','teacher-1','990000000003'),
		(880001,'79044K269901','CE by training course code','Teacher','teacher-1','990000000005'),
		(880001,'79044K269902','C1 by training course code','Teacher','teacher-1','990000000006'),
		(880002,'K22-B(TD)','Other batch','Teacher','teacher-2','990000000004')");
	$rows = xd_export_bangke_hocviens($d, 880001);
	$exportedCourses = array_column($rows, 'khoa');
	sort($exportedCourses);
	xd_ce_settlement_check($exportedCourses === array('79044K269902', 'K14-C1'),
		'Re-export must omit CE courses (by code suffix or CE-ranked training course) while retaining B/C courses and respecting batch scope.');
	$unpaidRows = $d->rawQuery("select * from #_xd_hocvien where gv_key = ? and ngay_thanh_toan is null and ".xd_not_ce_sql(), array('teacher-1'));
	$unpaidCourses = array_column($unpaidRows, 'khoa');
	sort($unpaidCourses);
	xd_ce_settlement_check($unpaidCourses === array('79044K269902', 'K14-C1'),
		"Teacher's unpaid list must omit CE courses (including training course codes ranked CE) while retaining eligible students.");
	echo "PASS CE students are excluded from teacher unpaid lists and re-exported B/C settlements without changing stored data\n";
}
finally
{
	xd_ce_settlement_query('drop temporary table if exists table_xd_hocvien');
	xd_ce_settlement_query('drop temporary table if exists table_dt_khoa');
}
