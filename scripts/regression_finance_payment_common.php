<?php
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db')
	exit("Usage: php scripts/regression_finance_payment_common.php --local-db\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'daotao/config_daotao.php';
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/dat.php';
require SOURCES.'daotao/taichinh.php';
function dt_audit($action, $entity, $affected, $detail) {}
class PaymentFunctions { public function transfer($message, $back, $success = true) { throw new PaymentNotice($message, $success); } }
class PaymentNotice extends RuntimeException
{
	public $success;
	public function __construct($message, $success) { parent::__construct($message); $this->success = $success; }
}
function pay_save($fields)
{
	static $key = 0;
	$_POST = array_merge(array('id_khoa'=>7,'csrf'=>'pay-token','loai'=>'thanh_toan','ngay'=>'2026-12-11','request_key'=>sprintf('%032x', ++$key)), $fields);
	try { dt_finance_save(); }
	catch(PaymentNotice $notice) { return $notice; }
	throw new RuntimeException('Saving must return an explicit outcome.');
}
function pay_assert($condition, $message) { if(!$condition) throw new RuntimeException($message); }
function pay_rows($sql, $params = array()) { return xd_roster_query($sql, $params); }
$func = new PaymentFunctions();
$_SESSION['dt_finance_csrf'] = 'pay-token';
$tables = array('xd_hocvien','dt_khoa','dt_hocvien','dt_taichinh','dt_dat_phien','dt_dat_override');
foreach($tables as $table)
{
	$definition = pay_rows('show create table #_'.$table)[0]['Create Table'];
	pay_rows(preg_replace('/ AUTO_INCREMENT=\d+/', '', preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition)));
}
$failure = null;
try
{
	dt_finance_ensure_schema();
	pay_rows("insert into #_dt_khoa (id,ma_khoa,ten_khoa,he_daotao) values (7,'PAY','Payment Course','DAT')");
	foreach(array(array(301,'B11','Four Seat'),array(302,'CE','Lump One'),array(303,'CE','Lump Two'),array(304,'CE','Lump Three'),array(305,'C','Up Cee')) as $s)
	{
		pay_rows("insert into #_dt_hocvien (id,id_khoa,cccd,hoten,hang,he_daotao,gv_hoten) values (?,7,?,?,?,'DAT','')", array($s[0],'88888888'.$s[0],$s[2],$s[1]));
		pay_rows('insert into #_dt_dat_override (id_khoa,cccd,dat) values (7,?,1)', array('88888888'.$s[0]));
	}
	// Tên GV chỉ có trong hồ sơ XD: phải dùng đúng loại xe GV đã chọn khi lưu.
	pay_rows("insert into #_xd_hocvien (ho_ten,cccd,khoa,gv_hoten) values ('Four Seat','88888888301','PAY','GV Bon Cho')");
	pay_rows("insert into #_dt_taichinh (id_hocvien,loai,ngay,so_tien,request_key,ngaytao) values (302,'tam_ung','2026-11-01',1000000,?,1)", array(str_repeat('f',32)));

	$notice = pay_save(array('ids'=>array(301),'gia_xang'=>'20000','xe_gv'=>array('GV Bon Cho'=>'4')));
	pay_assert($notice->success, 'B11 payment must save: '.$notice->getMessage());
	$row = pay_rows("select * from #_dt_taichinh where id_hocvien=301 and loai='thanh_toan'")[0];
	$calc = json_decode($row['chi_tiet'], true);
	pay_assert((int)$calc['xe'] === 4 && (int)$row['tien_nhien_lieu'] === 1562000, 'Saved payment must use the 4-seat norm chosen for the teacher from the XD roster.');

	foreach(array('0','-5','1.5') as $invalid)
		pay_assert(!pay_save(array('ids'=>array(302),'so_tien_tt_chung'=>$invalid))->success, 'Invalid common payment must be rejected.');
	$before = pay_rows('select * from #_dt_taichinh order by id');
	$notice = pay_save(array('ids'=>array(302,303)));
	pay_assert(!$notice->success && strpos($notice->getMessage(), 'khoán') !== false, 'CE payment without an amount must ask for the lump sum, not D2.');
	pay_assert(pay_rows('select * from #_dt_taichinh order by id') === $before, 'Failed CE batch must not save anything.');

	$notice = pay_save(array('ids'=>array(302,303),'so_tien_tt_chung'=>'5000000'));
	pay_assert($notice->success && strpos($notice->getMessage(), '2 giao dịch') !== false, 'Common CE payment must save once for all selected: '.$notice->getMessage());
	foreach(pay_rows("select * from #_dt_taichinh where loai='thanh_toan' and id_hocvien in (302,303) order by id_hocvien") as $row)
	{
		$calc = json_decode($row['chi_tiet'], true);
		pay_assert((int)$row['so_tien'] === 5000000 && (int)$row['tien_nhien_lieu'] === 0 && (int)$row['gia_dau'] === 0 && !empty($calc['khoan']),
			'CE lump sum must be the final payout per student, without fuel or advance deduction.');
	}

	$notice = pay_save(array('ids'=>array(304),'loai'=>'tam_ung'));
	pay_assert(!$notice->success && strpos($notice->getMessage(), 'khoán') !== false, 'CE advance must not be computed from D1.');
	$notice = pay_save(array('ids'=>array(304),'loai'=>'tam_ung','so_tien_tu_chung'=>'700000'));
	pay_assert($notice->success && (int)pay_rows("select so_tien from #_dt_taichinh where id_hocvien=304")[0]['so_tien'] === 700000, 'CE advance with the common amount must save without fuel prices.');
	$notice = pay_save(array('ids'=>array(304),'so_tien_tt'=>array(304=>'2500000')));
	pay_assert($notice->success && (int)pay_rows("select so_tien from #_dt_taichinh where id_hocvien=304 and loai='thanh_toan'")[0]['so_tien'] === 2500000, 'CE per-row lump sum must be saved as entered.');
	$notice = pay_save(array('ids'=>array(305),'loai'=>'tam_ung'));
	pay_assert(!$notice->success && strpos($notice->getMessage(), 'B lên C khoán') !== false, 'B lên C advance must be khoán (no X1/D1 formula): '.$notice->getMessage());
	$notice = pay_save(array('ids'=>array(305),'loai'=>'tam_ung','so_tien_tu'=>array(305=>'2000000')));
	pay_assert($notice->success, 'B lên C advance must save the entered amount: '.$notice->getMessage());
	$notice = pay_save(array('ids'=>array(305),'so_tien_tt'=>array(305=>'4000000')));
	$row = pay_rows("select * from #_dt_taichinh where id_hocvien=305 and loai='thanh_toan'")[0];
	$calc = json_decode($row['chi_tiet'], true);
	pay_assert($notice->success && (int)$row['so_tien'] === 4000000 && (int)$row['tien_nhien_lieu'] === 0 && !empty($calc['khoan']) && $calc['hang'] === 'C',
		'B lên C payment must be the entered lump sum without fuel.');

	$config = dt_tc_config();
	$advance = dt_finance_mau_rows('tam_ung', 7, '', '', $config);
	pay_assert(count($advance) === 3 && dt_finance_mau_compact($advance), 'Advance sheet with only B lên C/CE students must use the compact template.');
	$paid = dt_finance_mau_rows('thanh_toan', 7, '', '', $config);
	pay_assert(!dt_finance_mau_compact($paid), 'Payment sheet mixing B11 with khoán students must keep the full template.');
	foreach($paid as $item) if($item['hoten'] === 'Up Cee')
		pay_assert($item['note'] === 'Khoán B lên C' && (int)$item['tam_ung'] === 2000000 && (int)$item['nhan'] === 4000000, 'Khoán payment row must show the real advance and the amount paid.');
	echo "PASS B lên C khoán advance/payment and compact Excel template\n";
	pay_rows("update #_dt_taichinh set duyet_boi='admin',duyet_luc=? where id_hocvien in (302,303,305)", array(time()));
	$approved = dt_finance_approved_courses(7);
	pay_assert(count($approved) === 1 && (int)$approved[0]['tu_n'] === 2 && (int)$approved[0]['tu_sum'] === 3000000
		&& (int)$approved[0]['tt_n'] === 3 && (int)$approved[0]['tt_sum'] === 14000000, 'Approved totals per course must sum only approved advances/payments: '.json_encode($approved));
	$lookup = dt_finance_lookup(array('id_khoa'=>7,'entry_kind'=>'thanh_toan','entry_status'=>'approved'));
	pay_assert($lookup['total'] === 3 && (int)$lookup['amount'] === 14000000, 'Lookup of approved payments must match the course total.');
	$lookup = dt_finance_lookup(array('id_khoa'=>7,'entry_status'=>'pending'));
	foreach($lookup['rows'] as $entry) pay_assert((int)$entry['duyet_luc'] === 0, 'Pending lookup must exclude approved entries.');
	echo "PASS approved totals per course and approved/pending lookup\n";
	$markPaid = function($kind, $n, $sum) {
		$_POST = array('id_khoa'=>7,'loai'=>$kind,'so_lenh'=>$n,'tong_tien'=>$sum,'csrf'=>'pay-token');
		try { dt_finance_mark_paid(); } catch(PaymentNotice $notice) { return $notice; }
		throw new RuntimeException('Mark paid must return an outcome.');
	};
	pay_assert(!$markPaid('thanh_toan', 3, '9999')->success, 'Stale total must not be marked as paid.');
	pay_assert((int)pay_rows('select count(*) c from #_dt_taichinh where chi_luc>0')[0]['c'] === 0, 'Rejected mark-paid must not change anything.');
	$notice = $markPaid('thanh_toan', 3, '14000000');
	pay_assert($notice->success, 'Approved payment total must be marked as paid: '.$notice->getMessage());
	$approved = dt_finance_approved_courses(7)[0];
	pay_assert($approved['tt_cho_n'] === 0 && $approved['tt_chi_luc'] > 0 && $approved['tu_cho_n'] === 2 && (int)$approved['tu_cho'] === 3000000,
		'Only approved payments are marked paid; approved advances stay pending.');
	pay_assert((int)pay_rows("select count(*) c from #_dt_taichinh where chi_luc>0 and (duyet_luc=0 or loai<>'thanh_toan')")[0]['c'] === 0, 'Unapproved entries must never be marked paid.');
	pay_assert(!$markPaid('thanh_toan', 3, '14000000')->success, 'Paying the same total twice must be rejected.');
	echo "PASS click approved total = mark paid, with stale/duplicate guard\n";
	$blocked = function($scope, $ids) {
		try { dt_finance_block_delete($scope, $ids, 'back'); return null; } catch(PaymentNotice $notice) { return $notice; }
	};
	foreach(array(array('hocvien', array(302)), array('khoa', array(7)), array('all', array())) as $case)
	{
		$notice = $blocked($case[0], $case[1]);
		pay_assert($notice && !$notice->success && strpos($notice->getMessage(), 'Không thể xóa') === 0, 'Deleting '.$case[0].' with approved money must be blocked.');
	}
	$free = (int)pay_rows('select h.id from #_dt_hocvien h where not exists (select 1 from #_dt_taichinh f where f.id_hocvien=h.id and f.duyet_luc>0) limit 1')[0]['id'];
	pay_assert($free > 0 && $blocked('hocvien', array($free)) === null && $blocked('khoa', array(999)) === null, 'Students/courses without approved money stay deletable.');
	echo "PASS approved money blocks deleting student/course/all, like Xăng dầu\n";
	echo "PASS common payment amount, CE lump-sum advance/payment and teacher seat norm on save\n";
}
catch(Throwable $error) { $failure = $error; }
finally { foreach($tables as $table) $d->rawQuery('drop temporary table if exists table_'.$table); }
if($failure) { fwrite(STDERR, $failure->getMessage()."\n".$failure->getTraceAsString()."\n"); exit(1); }
