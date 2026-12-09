<?php
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db')
	exit("Usage: php scripts/regression_finance_source.php --local-db\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
$_SERVER['SERVER_NAME'] = 'localhost';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'daotao/taichinh.php';
function dt_req($key, $default = '') { return $_REQUEST[$key] ?? $default; }
function dt_khoa_options() { return array(); }
function dt_can($section, $action = 'view') { return $action === 'export' || in_array($action, $GLOBALS['financeTestPermissions'] ?? array(), true); }
function dt_is_admin() { return !empty($GLOBALS['financeTestAdmin']); }
function dt_username() { return 'finance-regression'; }
function dt_audit($action, $entity, $affected, $detail) { $GLOBALS['financeTestAudit'] = array($affected, $detail); }
function dt_export_link($action, $keys) { return 'index.php?com=daotao&act='.$action; }
function dt_xlsx_simple($title, $filename, $headers, $rows, $textCols = array())
{
	$GLOBALS['source_export'] = array('headers'=>$headers,'rows'=>$rows,'textCols'=>$textCols);
}
class FinanceSourceFunctions
{
	public function pagination($total, $perPage, $page, $url) { return htmlspecialchars($url).' page '.$page; }
	public function transfer($message, $back, $success = true) { throw new FinanceApprovalNotice($message, $success); }
}
class FinanceApprovalNotice extends RuntimeException
{
	public $success;
	public function __construct($message, $success) { parent::__construct($message); $this->success = $success; }
}
function source_approve($ids, $extra = array())
{
	$_POST = array_merge(array('id_khoa'=>7, 'nhom'=>'BT', 'csrf'=>'finance-token', 'entry_ids'=>$ids), $extra);
	try { dt_finance_entry_approve(); }
	catch(FinanceApprovalNotice $notice) { return $notice; }
	throw new RuntimeException('Approval must return an explicit outcome.');
}
function source_assert($condition, $message) { if(!$condition) throw new RuntimeException($message); }
$func = new FinanceSourceFunctions();
$failure = null;
$definition = xd_roster_query('show create table #_xd_hocvien');
$sql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']);
xd_roster_query(preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql));
$courseDefinition = xd_roster_query('show create table #_dt_khoa');
$courseSql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $courseDefinition[0]['Create Table']);
xd_roster_query(preg_replace('/ AUTO_INCREMENT=\d+/', '', $courseSql));
try
{
	xd_roster_query("insert into #_dt_khoa (ma_khoa,ten_khoa) values ('A','Khóa A'),('OTHER','A')");
	$columns = array_column(xd_roster_query('show columns from #_xd_hocvien'), 'Field');
	foreach(xd_student_financial_fields() as $key => $label)
		if(!in_array($key,$columns,true)) xd_roster_query("alter table #_xd_hocvien add `$key` decimal(18,2) not null default 0");
	for($i=1; $i<=32; $i++)
		xd_roster_query('insert into #_xd_hocvien (ho_ten,cccd,khoa,nhom,gv_hoten,hoc_phi,mien_giam,hoc_phi_da_dong,hoc_phi_con_thieu,tam_ung_nguon,thanh_toan_luong_nguon) values (?,?,?,?,?,?,?,?,?,?,?)',
			array('<Source> '.sprintf('%02d',$i),'99000000'.sprintf('%04d',$i),$i===32?'B':'A',
				array('BT','CK','DAT')[$i%3],'Teacher',17000000,1000,12000000,4999000,2000000,500000));
	$before = xd_roster_query('select * from #_xd_hocvien order by id');
	$historyBefore = xd_roster_query('select count(*) as total from #_dt_taichinh');
	$_REQUEST = array();
	dt_finance_list();
	source_assert($finance_source['total']===32 && count($finance_source['rows'])===30,'All-group source data or pagination missing');
	source_assert($finance_source_courses[0]['ten_khoa']==='Khóa A' && (int)$finance_source_courses[0]['total']===31,
		'Source course name missing or roster count inflated by multiple training course matches');
	source_assert(!$finance_students && !$finance_history,'Source display must not create transaction candidates');
	$_REQUEST = array('source_khoa'=>'A','p'=>2);
	dt_finance_list();
	source_assert($finance_source['total']===31 && count($finance_source['rows'])===1,'Source course filter/page did not preserve all data');
	source_assert(strpos($finance_source_paging,'source_khoa=A')!==false,'Source pagination lost course');
	ob_start(); require dirname(__DIR__).'/admin/templates/daotao/taichinh/items_tpl.php'; $html=ob_get_clean();
	foreach(xd_student_financial_fields() as $label)
		source_assert(strpos($html,$label)!==false,'Missing source column in training finance: '.$label);
	source_assert(strpos($html,'&lt;Source&gt;')!==false && strpos($html,'<Source>')===false,'Student name not escaped');
	source_assert(strpos($html,'17.000.000')!==false && strpos($html,'source_export')!==false,'Amounts/export missing');
	source_assert(strpos($html,'dt-bulk-item')===false,'Source rows must not be selectable for transactions');
	$_REQUEST = array('source_khoa'=>'A','source_export'=>'1','p'=>2);
	dt_finance_export();
	source_assert(count($source_export['rows'])===31 && count($source_export['headers'])===11,'Source export must contain every filtered row and all six amounts');
	source_assert($source_export['rows'][0][5]===17000000.0 && $source_export['rows'][0][10]===500000.0,'Source amounts changed in export');
	source_assert(in_array(1,$source_export['textCols'],true),'Export must keep CCCD text');
	$_REQUEST = array('source_khoa'=>'MISSING');
	dt_finance_list();
	source_assert($finance_source['total']===0 && !$finance_source['rows'],'Missing course must have an explicit empty result');
	ob_start(); require dirname(__DIR__).'/admin/templates/daotao/taichinh/items_tpl.php'; $empty=ob_get_clean();
	source_assert(strpos($empty,'Chưa có dữ liệu tiền nguồn')!==false,'Missing source empty-state message');
	source_assert(xd_roster_query('select * from #_xd_hocvien order by id')===$before,'Display/export changed source data');
	source_assert(xd_roster_query('select count(*) as total from #_dt_taichinh')===$historyBefore,'Display/export created transactions');
	foreach(array('dt_hocvien','dt_taichinh') as $table)
	{
		$definition = xd_roster_query('show create table #_'.$table);
		xd_roster_query(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']));
	}
	dt_finance_ensure_schema();
	xd_roster_query("insert into #_dt_hocvien (id,id_khoa,cccd,hoten) values (101,7,'999999999901','Approval One'),(102,8,'999999999902','Other Course')");
	foreach(array(1001,1002,1003,1004,1005,1006) as $id)
		xd_roster_query("insert into #_dt_taichinh (id,id_hocvien,loai,ngay,so_tien,duyet_boi,duyet_luc,request_key) values (?,?,'tam_ung','2026-12-09',100000,?,?,?)",
			array($id,$id===1003?102:101,$id===1004?'previous-admin':'',$id===1004?1:0,sprintf('%032x',$id)));
	$_SESSION['dt_finance_csrf'] = 'finance-token';
	$GLOBALS['financeTestAdmin'] = false;
	source_assert(!source_approve(array(1001))->success, 'Non-admin must not approve selected entries.');
	$GLOBALS['financeTestAdmin'] = true;
	source_assert(!source_approve(array(1001),array('csrf'=>'wrong-token'))->success, 'Invalid CSRF must block approval.');
	foreach(array(array(),array(1001,999999),array(1001,1003),array(1001,1004)) as $ids)
	{
		$notice = source_approve($ids);
		source_assert(!$notice->success, 'Invalid, missing, wrong-course or already-approved selections must fail.');
		$pending = xd_roster_query('select duyet_luc from #_dt_taichinh where id=1001');
		source_assert((int)$pending[0]['duyet_luc']===0, 'A failed batch must not approve any pending entry.');
	}
	$finance_course = 7;
	$finance_history = xd_roster_query('select f.*,h.hoten,h.cccd,h.gv_hoten from #_dt_taichinh f join #_dt_hocvien h on h.id=f.id_hocvien where h.id_khoa=7 order by f.id');
	ob_start(); require dirname(__DIR__).'/admin/templates/daotao/taichinh/items_tpl.php'; $approvalHtml=ob_get_clean();
	source_assert(strpos($approvalHtml,'id="tc-approve-selected"')!==false && strpos($approvalHtml,'approveTaichinhEntries')!==false, 'Admin must see the selected-approval form.');
	source_assert(substr_count($approvalHtml,'class="tc-del-item"')===4 && strpos($approvalHtml,'id="tc-del-selected"')===false, 'Approve-only admin must be able to check pending entries without gaining delete permission.');
	$beforeApproval = xd_roster_query('select * from #_dt_taichinh order by id');
	$notice = source_approve(array(1001,1002,1001));
	source_assert($notice->success && strpos($notice->getMessage(),'2 giao dịch')!==false, 'A valid selection must approve two unique entries.');
	$afterApproval = xd_roster_query('select * from #_dt_taichinh order by id');
	foreach($afterApproval as $index=>$entry)
	{
		$before = $beforeApproval[$index];
		if(in_array((int)$entry['id'],array(1001,1002),true))
		{
			source_assert($entry['duyet_boi']==='finance-regression' && (int)$entry['duyet_luc']>0,'Approved entries must record the approver and time.');
			unset($entry['duyet_boi'],$entry['duyet_luc'],$before['duyet_boi'],$before['duyet_luc']);
		}
		source_assert($entry===$before,'Approval must preserve amounts and all unselected entries.');
	}
	source_assert($GLOBALS['financeTestAudit'][0]===2,'Bulk approval must audit the actual unique entry count.');
	$_POST = array('id_khoa'=>7,'csrf'=>'finance-token','entry_id'=>1006);
	try { dt_finance_entry_approve(); }
	catch(FinanceApprovalNotice $notice) { source_assert($notice->success && strpos($notice->getMessage(),'Approval One')!==false,'Existing single approval must still succeed.'); }
	$GLOBALS['financeTestAdmin'] = false;
	$finance_history = array();
	$student = array('id'=>101,'hoten'=>'Payment Ready','cccd'=>'999999999901','hang'=>'B1','nhom'=>'CK','gv_hoten'=>'Fixture Teacher','da_tt'=>0,'dat_dat'=>1,'co_cong_thuc'=>1,
		'dat_gio'=>array('c'=>10,'d'=>20),'lit'=>array('xang'=>90,'dau'=>0),'lit4'=>array('xang'=>90),'lit7'=>array('xang'=>100),'bt_tam_ung'=>0,'tam_ung'=>100000,
		'du_kien'=>array('hinh'=>100000,'luong'=>1000000,'tru'=>100000,'x1'=>20000,'d1'=>0));
	$finance_students = array($student,array_merge($student,array('id'=>102,'hoten'=>'Not Ready','dat_dat'=>0,'du_kien'=>null)));
	$finance_teachers = array('Fixture Teacher');
	$finance_form = array();
	$modeHtml = array();
	foreach(array('payment'=>array('thanhtoan'),'advance'=>array('tamung'),'both'=>array('tamung','thanhtoan')) as $mode=>$permissions)
	{
		$GLOBALS['financeTestPermissions'] = $permissions;
		ob_start(); require dirname(__DIR__).'/admin/templates/daotao/taichinh/items_tpl.php'; $modeHtml[$mode]=ob_get_clean();
		source_assert(strpos($modeHtml[$mode],'function updateMode()')!==false,'Input-only roles must receive payment-mode initialization and switching.');
		source_assert(strpos($modeHtml[$mode],'id="tc-entry-form"')===false && strpos($modeHtml[$mode],'id="tc-approve-form"')===false,'Input-only roles must not gain edit/delete or approval controls.');
	}
	$GLOBALS['financeTestPermissions'] = array();
	if(($argv[2] ?? '') === '--render') echo $approvalHtml;
	elseif(($argv[2] ?? '') === '--render-payment') echo $modeHtml['payment'];
	elseif(($argv[2] ?? '') === '--render-both') echo $modeHtml['both'];
	elseif(($argv[2] ?? '') === '--render-advance') echo $modeHtml['advance'];
	else echo "PASS finance source display/export, selected approvals and payment-mode scripts for input-only roles\n";
}
catch(Throwable $error) { $failure=$error; fwrite(STDERR,json_encode($d->getLastError())."\n".$error->getTraceAsString()."\n"); }
finally
{
	$d->rawQuery('drop temporary table if exists table_xd_hocvien');
	$d->rawQuery('drop temporary table if exists table_dt_khoa');
	$d->rawQuery('drop temporary table if exists table_dt_taichinh');
	$d->rawQuery('drop temporary table if exists table_dt_hocvien');
}
if($failure) { fwrite(STDERR,$failure->getMessage()."\n"); exit(1); }
