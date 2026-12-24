<?php
/*
 * Nhật ký + sao lưu/khôi phục/hoàn tác dùng chung cho Cabin, Hóa đơn, Kỳ sát hạch, Xăng dầu.
 * Mọi ghi dữ liệu dùng bảng TEMPORARY; file sao lưu tạo ra được dọn sạch.
 */
if(PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_ops_backup.php --local-db\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
define('TEMPLATE', dirname(__DIR__).'/admin/templates/');
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'POST';
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require LIBRARIES.'admin_csrf.php';
require SOURCES.'ops/common.php';

class OpsStop extends Exception {}
class OpsFunctions
{
	public $admin = true; public $last = null;
	public function check_permission() { return !$this->admin; }
	public function transfer($message, $url = '', $success = true) { $this->last = array('message' => $message, 'url' => $url, 'success' => $success); throw new OpsStop('transfer'); }
}
$func = new OpsFunctions();
$login_admin = 'ops_test';
$_SESSION = array('ops_test' => array('active' => true, 'username' => 'regression'));
function ops_check($condition, $message) { if(!$condition) throw new RuntimeException($message); }
function ops_run($callback) { global $func; $func->last = null; try { return $callback(); } catch(OpsStop $stop) { return null; } }
function ops_req($post = array(), $get = array(), $method = 'POST') { $_POST = $post; $_GET = $get; $_REQUEST = array_merge($get, $post); $_FILES = array(); $_SERVER['REQUEST_METHOD'] = $method; }
function ops_shadow($table)
{
	global $d;
	$definition = $d->rawQuery('show create table #_'.$table);
	ops_check($d->getLastErrorCode() === '00000' && $definition, 'Missing table '.$table);
	$sql = preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $definition[0]['Create Table']);
	$d->rawQuery(preg_replace('/ AUTO_INCREMENT=\d+/', '', $sql));
	ops_check($d->getLastErrorCode() === '00000', 'Cannot shadow '.$table);
}
function ops_one($sql, $params = array()) { global $d; $r = $d->rawQueryOne($sql, $params); return $r ? reset($r) : null; }

$backupDir = dirname(__DIR__).'/backups';
$before = glob($backupDir.'/*') ?: array();
function ops_cleanup() { global $backupDir, $before; foreach(array_diff(glob($backupDir.'/*') ?: array(), $before) as $f) if(is_file($f)) @unlink($f); }
set_exception_handler(function($e) { fwrite(STDERR, 'FAIL: '.$e->getMessage().' @'.$e->getFile().':'.$e->getLine()."\n"); ops_cleanup(); exit(1); });

ops_ensure_table();
$tables = array('ops_audit');
foreach(ops_scopes() as $scope) foreach(array_keys($scope['tables']) as $t) $tables[] = $t;
foreach(array_unique($tables) as $t) ops_shadow($t);
$GLOBALS['ops_backup_keep'] = 0;

/* 1. Sao lưu Cabin chỉ lấy dòng product type=cabin; khôi phục không đụng dòng GPLX. */
$d->rawQuery("insert into #_cabin_khoahoc (id, ten) values (901, 'KH test')");
$d->rawQuery("insert into #_product (id, type, id_cabin_khoahoc, tenvi) values (9001, 'cabin', 901, 'HV CABIN'), (9002, 'gplx', 0, 'HV GPLX')");
$file = basename(ops_backup('cabin', 'manual'));
ops_check(preg_match('/^ops_cabin_manual_\d{8}_\d{6}(_[a-f0-9]+)?\.sql$/', $file) === 1, 'Backup file name is scoped: '.$file);
$sql = file_get_contents($backupDir.'/'.$file);
ops_check(strpos($sql, 'HV CABIN') !== false && strpos($sql, 'HV GPLX') === false, 'Cabin backup takes only cabin rows from the shared product table');
$d->rawQuery("delete from #_product where id = 9001");
$d->rawQuery("update #_product set tenvi = 'GPLX EDITED' where id = 9002");
ops_check(ops_backup_restore('cabin', $file)[0], 'Cabin restore succeeds');
ops_check(ops_one("select tenvi from #_product where id = 9001") === 'HV CABIN', 'Deleted cabin student comes back');
ops_check(ops_one("select tenvi from #_product where id = 9002") === 'GPLX EDITED', 'Restore leaves other product types untouched');
ops_check(ops_backup_safe_path('hoadon', $file) === '' && ops_backup_safe_path('cabin', '../'.$file) === '' && ops_backup_safe_path('cabin', 'dt_x_20260101_000000.sql') === '', 'A scope cannot restore files from another scope');
ops_check(!ops_backup_restore('hoadon', $file)[0], 'Restoring a cabin file from the invoice page is rejected');

/* 2. Hoàn tác khôi phục: chỉ lần gần nhất, chỉ 1 lần, theo từng mục. */
$d->rawQuery("update #_product set tenvi = 'BEFORE-RESTORE' where id = 9001");
ops_check(ops_backup_restore('cabin', $file)[0], 'Second restore');
$restoreId = (int)ops_one("select id from #_ops_audit where scope = 'cabin' and action = 'restore' order by id desc limit 1");
ops_check(ops_one("select tenvi from #_product where id = 9001") === 'HV CABIN', 'Second restore applied');
ops_check(!ops_audit_undo_restore('hoadon', $restoreId)[0], 'Another scope cannot undo a cabin restore');
ops_check(ops_audit_undo_restore('cabin', $restoreId)[0], 'Undo latest cabin restore');
ops_check(ops_one("select tenvi from #_product where id = 9001") === 'BEFORE-RESTORE', 'Undo brings back data from before the restore');
ops_check(!ops_audit_undo_restore('cabin', $restoreId)[0], 'Undo cannot be replayed');

/* 3. Trang nhật ký/sao lưu: chỉ admin, nút Hoàn tác có CSRF, chỉ ở lần khôi phục gần nhất. */
ops_check(ops_backup_restore('cabin', $file)[0], 'Third restore');
$latest = (int)ops_one("select id from #_ops_audit where scope = 'cabin' and action = 'restore' order by id desc limit 1");
ops_req(array(), array(), 'GET');
$template = ops_run(function() { return ops_route('cabin', 'audit'); });
ops_check($template === 'ops/audit', 'Audit route returns the shared template');
ob_start(); require TEMPLATE.'ops/audit_tpl.php'; $html = ob_get_clean();
ops_check(substr_count($html, 'act=auditUndoRestore') === 1 && strpos($html, 'name="audit_id" value="'.$latest.'"') !== false && strpos($html, 'name="_csrf"') !== false, 'Only the latest restore shows the undo form');
ops_check(strpos($html, 'com=cabin') !== false && strpos($html, 'HV GPLX') === false, 'Audit page links back to its own module');
$template = ops_run(function() { return ops_route('cabin', 'backup'); });
ob_start(); require TEMPLATE.'ops/backup_tpl.php'; $html = ob_get_clean();
ops_check($template === 'ops/backup' && strpos($html, $file) !== false && strpos($html, 'act=backupRestore') !== false && strpos($html, 'act=backupCreate') !== false, 'Backup page lists scoped files with restore and create actions');
$func->admin = false;
ops_run(function() { return ops_route('cabin', 'backup'); });
ops_check($func->last !== null && $func->last['success'] === false, 'Non-admin users cannot open backups');
$func->admin = true;
ops_req(array('audit_id' => $latest), array(), 'GET');
ops_run(function() { return ops_route('cabin', 'auditUndoRestore'); });
ops_check($func->last['success'] === false, 'GET cannot undo a restore');
ops_check(admin_csrf_required('cabin', 'backupRestore', 'POST') && admin_csrf_required('xangdau', 'backupCreate', 'POST') && !admin_csrf_required('xangdau', 'audit', 'GET') && !admin_csrf_required('xangdau', 'backup', 'GET'), 'CSRF: writes need a token, viewing pages does not');
ops_req(array(), array(), 'POST');
ops_run(function() { return ops_route('hoadon', 'backupCreate'); });
ops_check($func->last['success'] === true && count(ops_backup_files('hoadon')) === 1, 'Manual backup button creates an invoice backup');

/* 4. Ghi nhật ký thao tác ghi dữ liệu + tự sao lưu trước xóa/import. */
$auditBefore = (int)ops_one("select count(*) from #_ops_audit");
$filesBefore = count(ops_backup_files('kysathach'));
ops_req(array(), array('id' => '12'), 'GET');
ops_track('kysathach', 'data');
ops_check((int)ops_one("select count(*) from #_ops_audit") === $auditBefore, 'Read-only pages are not logged');
ops_track('kysathach', 'deleteData');
$row = $d->rawQueryOne("select * from #_ops_audit order by id desc limit 1");
ops_check($row['scope'] === 'kysathach' && $row['action'] === 'delete' && strpos($row['detail'], 'id=12') !== false && $row['user'] === 'regression', 'Delete is logged with its target id and user');
ops_check(count(ops_backup_files('kysathach')) === $filesBefore + 1 && strpos($row['detail'], 'ops_kysathach_') !== false, 'Delete takes a backup first and links it in the log');
ops_req(array('preview' => 1), array(), 'POST');
$_FILES = array('file-excel' => array('name' => 'xd.xlsx'));
$count = (int)ops_one("select count(*) from #_ops_audit");
ops_track('xangdau', 'uploadHoadonExcel');
ops_check((int)ops_one("select count(*) from #_ops_audit") === $count, 'Import preview is not logged');
ops_req(array(), array(), 'POST');
$_FILES = array('file-excel' => array('name' => 'xd.xlsx'));
ops_track('xangdau', 'uploadHoadonExcel');
$row = $d->rawQueryOne("select * from #_ops_audit order by id desc limit 1");
ops_check($row['action'] === 'import' && strpos($row['detail'], 'xd.xlsx') !== false && count(ops_backup_files('xangdau')) === 1, 'Import is logged with its file name after a backup');
ops_req(array('id' => 3), array(), 'POST');
ops_track('hoadon', 'save');
ops_check($d->rawQueryOne("select action from #_ops_audit order by id desc limit 1")['action'] === 'save' && count(ops_backup_files('hoadon')) === 1, 'Saves are logged without a backup');

/* 5. Giữ 30 bản thường + 10 bản trước khôi phục, tách riêng. */
$GLOBALS['ops_backup_keep'] = 3; $GLOBALS['ops_backup_keep_restore'] = 2;
for($i = 0; $i < 4; $i++) { touch(ops_backup('hoadon', 'pre_restore_'.bin2hex(random_bytes(8))), time() - 100 + $i); }
for($i = 0; $i < 6; $i++) { touch(ops_backup('hoadon', 'imp'), time() - 50 + $i); }
$names = array_column(ops_backup_files('hoadon'), 'name');
$restoreKept = count(preg_grep('/^ops_hoadon_pre_(undo_)?restore_/', $names));
ops_check($restoreKept === 2 && count($names) - $restoreKept === 3, 'Restore snapshots and regular backups are pruned separately');
$GLOBALS['ops_backup_keep'] = 0;

/* 6. Đào tạo dùng cùng chính sách: 30 bản thường + 10 bản trước khôi phục. */
require_once SOURCES.'daotao/ops.php';
$dtDir = sys_get_temp_dir().'/dt_prune_'.bin2hex(random_bytes(4));
mkdir($dtDir);
for($i = 0; $i < 12; $i++) touch($dtDir.sprintf('/dt_pre_restore_%016x_20260101_0000%02d.sql', $i, $i), time() - 1000 + $i);
for($i = 0; $i < 34; $i++) touch($dtDir.sprintf('/dt_import_20260101_00%04d.sql', $i), time() - 500 + $i);
unset($GLOBALS['dt_backup_keep']);
dt_backup_prune($dtDir);
$dtNames = array_map('basename', glob($dtDir.'/*.sql'));
$dtRestore = count(preg_grep('/^dt_pre_(undo_)?restore_/', $dtNames));
array_map('unlink', glob($dtDir.'/*')); rmdir($dtDir);
ops_check($dtRestore === 10 && count($dtNames) - $dtRestore === 30, 'Training backups keep 30 regular + 10 restore snapshots (got '.(count($dtNames) - $dtRestore).' + '.$dtRestore.')');

ops_cleanup();
echo "PASS ops audit/backup/restore/undo for cabin, hoadon, kysathach, xangdau\n";
