<?php
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db') exit("CLI usage: php scripts/regression_cabin_permissions.php --local-db <case>\n");
error_reporting(E_ALL & ~E_DEPRECATED);
$_SERVER['SERVER_NAME'] = 'localhost';
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
require LIBRARIES.'admin_csrf.php';
new AutoLoad();

class CabinPermissionTransfer extends RuntimeException
{
	public $success;
	public function __construct($message, $success) { parent::__construct($message); $this->success = $success; }
}
class CabinPermissionFunctions extends Functions
{
	public function transfer($msg='', $page='', $stt=true) { throw new CabinPermissionTransfer($msg, $stt); }
	public function deleteGallery() {}
	public function redirect($url='', $response=null) { throw new RuntimeException('Unexpected redirect: '.$url.' on line '.debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line']); }
}
class CabinPermissionCache
{
	public function DeleteCache() {}
}
class CabinPermissionDb extends PDODb
{
	public function createlogs($user,$act,$com,$id) {}
}
function cabin_permission_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}
set_exception_handler(function($e) { fwrite(STDERR, 'FAIL: '.$e->getMessage()."\n"); exit(1); });

$cases = array(
	'creator-list' => array(array('cabin_add'), 'man', array(), true),
	'creator-create' => array(array('cabin_add'), 'save', array('id' => '0'), true),
	'creator-edit' => array(array('cabin_add'), 'save', array('id' => '10'), false),
	'creator-with-list-cannot-edit' => array(array('cabin_add', 'cabin_man'), 'save', array('id' => '10'), false),
	'creator-link-roster' => array(array('cabin_add'), 'save', array('id' => '0', 'dt_khoa_ids' => array('10')), false),
	'creator-import' => array(array('cabin_add'), 'upload', array(), false),
	'creator-delete' => array(array('cabin_add'), 'delete', array(), false),
	'viewer-create' => array(array('cabin_man'), 'save', array('id' => '0'), false),
	'manager-edit' => array(array('cabin_man', 'cabin_edit'), 'save', array('id' => '10'), true),
	'admin-create' => array(array(), 'save', array('id' => '0'), true),
);
$case = $argv[2] ?? '';
cabin_permission_check(isset($cases[$case]), 'Unknown test case.');
list($grants, $action, $post, $allowed) = $cases[$case];
$d = new CabinPermissionDb($config['database']);
$func = new CabinPermissionFunctions($d);
$cache = new CabinPermissionCache();
$config['permission'] = true;
$config['website']['debug-developer'] = false;
foreach(array('user', 'permission_group', 'permission', 'cabin_khoahoc', 'cabin_dangky', 'product', 'ops_audit') as $table)
{
	$schema = $d->rawQueryOne('show create table table_'.$table);
	$csql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $schema['Create Table']);
	$d->rawQuery($csql);
	cabin_permission_check($d->getLastErrorCode() === '00000', 'Could not isolate '.$table);
}

$d->startTransaction();
try
{
	$login_admin = 'cabin-permission-test';
	$username = ($case === 'admin-create') ? 'admin' : 'cabin_permission_test';
	$token = bin2hex(random_bytes(16));
	$groupId = $d->insert('permission_group', array('hienthi' => 1));
	cabin_permission_check($groupId, 'Could not insert test group.');
	foreach($grants as $grant) cabin_permission_check($d->insert('permission', array('ma_nhom_quyen' => $groupId, 'quyen' => $grant)), 'Could not insert test grant.');
	$accountId = $d->insert('user', array('username' => $username, 'password' => 'synthetic-hash', 'quyen' => $token, 'user_token' => $token, 'lastlogin' => time(), 'hienthi' => 1, 'id_nhomquyen' => $groupId));
	cabin_permission_check($accountId, 'Could not insert test account.');
	$account = $d->rawQueryOne('select username, password, lastlogin from #_user where id = ?', array((int)$accountId));
	cabin_permission_check(($account['username'] ?? '') === $username && time() - (int)$account['lastlogin'] < 60, 'Test account could not be loaded.');
	$_SESSION[$login_admin] = array('id' => (int)$accountId, 'username' => $username, 'active' => true, 'token' => $token, 'login_token' => $token, 'login_session' => md5(sha1($account['password'].$account['username'])));
	$courseId = $d->insert('cabin_khoahoc', array('ten' => 'Original course', 'ngay_batdau' => '2027-01-04', 'ngay_ketthuc' => '2027-01-08', 'hienthi' => 1));
	cabin_permission_check($courseId, 'Could not insert test course.');

	$_GET = array('com' => 'cabin', 'act' => $action, 'id' => (string)$courseId);
	$_POST = $post;
	if(($_POST['id'] ?? '') === '10') $_POST['id'] = (string)$courseId;
	$_SERVER['REQUEST_METHOD'] = ($action === 'save') ? 'POST' : 'GET';
	$csrf = admin_csrf_token();
	if($action === 'save')
	{
		$_POST['_csrf'] = $csrf;
		$_POST['data'] = array('ten' => 'Saved course', 'ngay_batdau' => '2027-01-04', 'ngay_ketthuc' => '2027-01-08');
	}
	else $_GET['_csrf'] = $csrf;
	$_REQUEST = array_merge($_GET, $_POST);

	$success = true;
	$message = '';
	try { require LIBRARIES.'requick.php'; }
	catch(CabinPermissionTransfer $outcome) { $success = $outcome->success; $message = $outcome->getMessage(); }
	cabin_permission_check(($_SESSION['list_quyen'] ?? array()) === $grants, 'Test grants were not loaded: '.implode(', ', $_SESSION['list_quyen'] ?? array()));
	cabin_permission_check($success === $allowed, $case.' unexpectedly '.($success ? 'allowed' : 'denied').': '.$message);
	if(!$allowed) cabin_permission_check(strpos($message, 'quyền') !== false, 'Expected a permission refusal: '.$message);

	$names = array_column($d->rawQuery('select ten from #_cabin_khoahoc order by id'), 'ten');
	$expected = ($allowed && $action === 'save') ? ($case === 'manager-edit' ? array('Saved course') : array('Original course', 'Saved course')) : array('Original course');
	cabin_permission_check($names === $expected, 'Wrong courses persisted: '.implode(', ', $names));
	if($case === 'creator-list')
	{
		ob_start();
		require dirname(__DIR__).'/admin/templates/cabin/man/items_tpl.php';
		$html = ob_get_clean();
		cabin_permission_check(strpos($html, 'title="Tạo mới"') !== false, 'Create button missing.');
		foreach(array('title="Chỉnh sửa"', 'id="delete-item"', 'title="Import học viên"', 'name="dt_khoa_ids[]"') as $hidden)
			cabin_permission_check(strpos($html, $hidden) === false, 'Create-only list exposes '.$hidden);
	}
	echo 'PASS '.$case."\n";
}
finally { $d->rollback(); }
