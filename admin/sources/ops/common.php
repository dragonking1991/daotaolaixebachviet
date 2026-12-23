<?php
if(!defined('SOURCES')) die("Error");

/* Nhật ký thao tác + sao lưu/khôi phục/hoàn tác dùng chung cho các mục quản lý ngoài Đào tạo. */

/* Bảng thuộc từng mục; giá trị là điều kiện lọc khi bảng dùng chung với mục khác (table_product). */
function ops_scopes()
{
	return array(
		'cabin' => array('title' => 'QL Học Cabin', 'com' => 'cabin',
			'tables' => array('cabin_khoahoc' => '', 'cabin_dangky' => '', 'product' => "type = 'cabin'")),
		'hoadon' => array('title' => 'QL Hóa đơn', 'com' => 'hoadon',
			'tables' => array('hoadon' => '')),
		'kysathach' => array('title' => 'Kỳ sát hạch', 'com' => 'kysathach',
			'tables' => array('kysathach' => '', 'product' => 'id_kysathach > 0')),
		'xangdau' => array('title' => 'Chi phí xăng dầu', 'com' => 'xangdau',
			'tables' => array('xd_hoadon' => '', 'xd_hocvien' => '', 'xd_bangke' => '', 'xd_config' => '', 'xd_dot_mo' => '',
				'xd_khoa_merge' => '', 'xd_ce_hoadon' => '', 'xd_ce_hocvien' => '')),
	);
}

function ops_scope($scope)
{
	$scopes = ops_scopes();
	return isset($scopes[$scope]) ? $scopes[$scope] : null;
}

/* Thao tác ghi dữ liệu cần ghi nhật ký: act => [hành động, đối tượng, sao lưu trước?]. */
function ops_track_map($scope)
{
	$maps = array(
		'cabin' => array(
			'save' => array('save', 'khoa_hoc', false), 'delete' => array('delete', 'khoa_hoc', true),
			'uploadExcel' => array('import', 'hoc_vien', true), 'saveData' => array('save', 'hoc_vien', false),
			'deleteData' => array('delete', 'hoc_vien', true), 'deleteAllData' => array('delete_all', 'hoc_vien', true),
			'save_dangky' => array('save', 'dang_ky', false), 'delete_dangky' => array('delete', 'dang_ky', true),
			'syncDaotao' => array('import', 'hoc_vien', true),
		),
		'hoadon' => array(
			'save' => array('save', 'hoa_don', false), 'uploadExcel' => array('import', 'hoa_don', true),
			'delete' => array('delete', 'hoa_don', true), 'deleteAll' => array('delete_all', 'hoa_don', true),
		),
		'kysathach' => array(
			'save' => array('save', 'ky_sat_hach', false), 'delete' => array('delete', 'ky_sat_hach', true),
			'uploadExcel' => array('import', 'qr', true), 'deleteData' => array('delete', 'qr', true),
			'deleteAllData' => array('delete_all', 'qr', true),
		),
		'xangdau' => array(
			'saveKhoa' => array('save', 'khoa', false), 'deleteKhoa' => array('delete', 'khoa', true),
			'mergeKhoa' => array('merge', 'khoa', true), 'undoMergeKhoa' => array('undo_merge', 'khoa', true),
			'saveConfig' => array('save', 'cau_hinh', false), 'xoaDieuChinhHocVien' => array('delete', 'dieu_chinh', true),
			'uploadHoadonExcel' => array('import', 'hoa_don', true), 'deleteHoadon' => array('delete', 'hoa_don', true),
			'deleteHoadonSelected' => array('delete', 'hoa_don', true), 'deleteAllHoadon' => array('delete_all', 'hoa_don', true),
			'toggleKiemTraHoadon' => array('update', 'hoa_don', false), 'toggleHopLeHoadon' => array('update', 'hoa_don', false),
			'syncTrainingDat' => array('sync', 'hoc_vien', true), 'importUndo' => array('import_undo', 'import', true),
			'markImportedDat' => array('update', 'hoc_vien', false),
			'ceInvoiceSave' => array('save', 'ce_hoa_don', false), 'ceInvoiceUpload' => array('import', 'ce_hoa_don', true),
			'ceInvoiceDelete' => array('delete', 'ce_hoa_don', true),
			'uploadHocvienFile' => array('upload', 'hoc_vien', true), 'uploadHocvienExcel' => array('import', 'hoc_vien', true), 'deleteHocvien' => array('delete', 'hoc_vien', true),
			'deleteHocvienSelected' => array('delete', 'hoc_vien', true), 'deleteHocvienByGv' => array('delete', 'hoc_vien', true),
			'deleteAllHocvien' => array('delete_all', 'hoc_vien', true),
			'updateHocvienStatus' => array('update', 'hoc_vien', false), 'updateHocvienInfo' => array('update', 'hoc_vien', false),
			'kiemTraGiaoVien' => array('check', 'thanh_toan', false), 'huyKiemTraGiaoVien' => array('uncheck', 'thanh_toan', false),
			'kiemTraTatCaGiaoVien' => array('check', 'thanh_toan', false), 'huyKiemTraTatCaGiaoVien' => array('uncheck', 'thanh_toan', false),
			'duyetGiaoVien' => array('approve', 'thanh_toan', true), 'duyetTatCaGiaoVien' => array('approve', 'thanh_toan', true),
			'huyDuyetGiaoVien' => array('unapprove', 'thanh_toan', true), 'huyDuyetGiaoVienChon' => array('unapprove', 'thanh_toan', true),
			'dotMoGiaoVien' => array('reopen', 'thanh_toan', true), 'locBulkAction' => array('bulk', 'thanh_toan', true),
		),
	);
	return isset($maps[$scope]) ? $maps[$scope] : array();
}

function ops_ensure_table()
{
	global $d;
	static $ready = false;
	if($ready) return;
	$ready = true;
	$d->rawQuery("CREATE TABLE IF NOT EXISTS `table_ops_audit` (
		`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
		`scope` VARCHAR(30) NOT NULL DEFAULT '',
		`action` VARCHAR(40) NOT NULL DEFAULT '',
		`entity` VARCHAR(60) NOT NULL DEFAULT '',
		`affected` INT NOT NULL DEFAULT 0,
		`detail` VARCHAR(1000) NOT NULL DEFAULT '',
		`user` VARCHAR(100) NOT NULL DEFAULT '',
		`ip` VARCHAR(64) NOT NULL DEFAULT '',
		`ngaytao` INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY (`id`), KEY `idx_ops_audit_scope` (`scope`, `id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ops_audit($scope, $action, $entity, $affected = 0, $detail = '')
{
	global $d, $login_admin;
	if(!$d->pdo()->inTransaction()) ops_ensure_table();
	return $d->insert('ops_audit', array(
		'scope' => (string)$scope, 'action' => (string)$action, 'entity' => (string)$entity, 'affected' => (int)$affected,
		'detail' => mb_substr((string)$detail, 0, 1000), 'user' => (string)($_SESSION[$login_admin]['username'] ?? ''),
		'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'ngaytao' => time(),
	));
}

/* Ghi nhật ký (và sao lưu trước khi xóa/import) cho act ghi dữ liệu; gọi sau khi đã qua kiểm tra quyền/CSRF. */
function ops_track($scope, $act, $extra = '')
{
	$map = ops_track_map($scope);
	if(!isset($map[$act]) || !empty($_REQUEST['preview'])) return;
	list($action, $entity, $backup) = $map[$act];
	$parts = array('act='.$act);
	foreach(array('id', 'id_kh', 'id_ky', 'id_khoa', 'listid', 'ids', 'gv', 'gv_key', 'khoa', 'ky', 'import') as $key)
	{
		if(!isset($_REQUEST[$key]) || $_REQUEST[$key] === '') continue;
		$value = is_array($_REQUEST[$key]) ? implode(',', array_filter($_REQUEST[$key], 'is_scalar')) : (string)$_REQUEST[$key];
		$parts[] = $key.'='.mb_substr($value, 0, 200);
	}
	foreach($_FILES as $upload)
	{
		$names = array_filter((array)($upload['name'] ?? array()), function($name) { return is_string($name) && $name !== ''; });
		if($names) $parts[] = 'file='.implode(', ', $names);
	}
	if($extra !== '') $parts[] = $extra;
	if($backup)
	{
		$file = ops_backup($scope, 'pre_'.preg_replace('/[^a-z0-9]/', '', strtolower($act)));
		$parts[] = $file !== '' ? 'Sao lưu trước: '.basename($file) : 'Không sao lưu được';
	}
	ops_audit($scope, $action, $entity, 0, implode(' · ', $parts));
}

/* ===== Sao lưu ===== */

function ops_backup_dir()
{
	return dirname(dirname(dirname(__DIR__))).'/backups';
}

function ops_backup_where($filter)
{
	return $filter === '' ? '' : ' WHERE '.$filter;
}

function ops_backup($scope, $tag, $lockRows = false)
{
	global $d;
	$config = ops_scope($scope);
	if(!$config) return '';
	$dir = ops_backup_dir();
	if(!is_dir($dir)) @mkdir($dir, 0775, true);
	if(!is_writable($dir)) return '';

	$base = $dir.'/ops_'.$scope.'_'.preg_replace('/[^a-z0-9_]/i', '', $tag).'_'.date('Ymd_His');
	$file = $base.'.sql';
	$fh = @fopen($file, 'x');
	if(!$fh) { $file = $base.'_'.bin2hex(random_bytes(3)).'.sql'; $fh = @fopen($file, 'x'); }
	if(!$fh) return '';

	$ok = fwrite($fh, "-- ".$config['title']." auto-backup ".date('Y-m-d H:i:s')." (tag: $tag)\nSET NAMES utf8mb4;\n") !== false;
	foreach($config['tables'] as $table => $filter)
	{
		if(!$ok) break;
		$real = 'table_'.$table;
		$rows = $d->rawQuery("SELECT * FROM `$real`".ops_backup_where($filter).($lockRows ? ' FOR UPDATE' : ''));
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000') { $ok = false; break; }
		$ok = fwrite($fh, "\n-- $real (".count($rows)." dòng)\n") !== false;
		if(!$rows) continue;
		$colList = '`'.implode('`,`', array_keys($rows[0])).'`';
		foreach($rows as $row)
		{
			$values = array();
			foreach($row as $value) $values[] = $value === null ? 'NULL' : $d->escape($value);
			if(fwrite($fh, "INSERT INTO `$real` ($colList) VALUES (".implode(',', $values).");\n") === false) { $ok = false; break; }
		}
	}
	if(!fclose($fh) || !$ok) { @unlink($file); return ''; }
	ops_backup_prune($scope);
	return $file;
}

function ops_is_restore_snapshot($name)
{
	return (bool)preg_match('/^ops_[a-z]+_pre_(undo_)?restore_/', $name);
}

/* Giữ 30 bản thường và riêng 10 bản trước khôi phục/hoàn tác để import không đẩy mất điểm hoàn tác. */
function ops_backup_prune($scope)
{
	$keep = isset($GLOBALS['ops_backup_keep']) ? (int)$GLOBALS['ops_backup_keep'] : 30;
	$keepRestore = isset($GLOBALS['ops_backup_keep_restore']) ? (int)$GLOBALS['ops_backup_keep_restore'] : 10;
	if($keep <= 0) return;
	$regular = $restore = array();
	foreach(ops_backup_files($scope) as $file)
	{
		if(ops_is_restore_snapshot($file['name'])) $restore[] = $file['name'];
		else $regular[] = $file['name'];
	}
	foreach(array_merge(array_slice($regular, $keep), array_slice($restore, max(1, $keepRestore))) as $name) @unlink(ops_backup_dir().'/'.$name);
}

function ops_backup_files($scope)
{
	if(!ops_scope($scope)) return array();
	$files = glob(ops_backup_dir().'/ops_'.$scope.'_*.sql') ?: array();
	clearstatcache();
	usort($files, function($a, $b) { return (filemtime($b) - filemtime($a)) ?: strcmp($b, $a); });
	$out = array();
	foreach($files as $f) $out[] = array('name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f));
	return $out;
}

function ops_backup_safe_path($scope, $name)
{
	$name = (string)$name;
	if(!ops_scope($scope) || $name !== basename($name)) return '';
	if(!preg_match('/^ops_'.$scope.'_[a-z0-9_]+_\d{8}_\d{6}(_[a-f0-9]{6})?\.sql$/i', $name)) return '';
	$path = ops_backup_dir().'/'.$name;
	return is_file($path) ? $path : '';
}

/* ===== Khôi phục / hoàn tác ===== */

function ops_latest_restore($scope)
{
	global $d;
	return $d->rawQueryOne("SELECT id, action, detail FROM #_ops_audit WHERE scope = ? AND entity = 'backup' AND action IN ('restore', 'restore_undo') ORDER BY id DESC LIMIT 1", array($scope));
}

/* Tên bản chụp trước khôi phục của nhật ký restore (nếu còn file) — điều kiện để hiện nút Hoàn tác. */
function ops_restore_snapshot($scope, $row)
{
	if(!$row || ($row['action'] ?? '') !== 'restore') return '';
	if(!preg_match('/ · Sao lưu trước khôi phục: (ops_[a-z]+_pre_restore_[a-f0-9]{16}_\d{8}_\d{6}(_[a-f0-9]{6})?\.sql)$/uD', (string)$row['detail'], $match)) return '';
	return ops_backup_safe_path($scope, $match[1]) !== '' ? $match[1] : '';
}

function ops_audit_undo_restore($scope, $id)
{
	if((int)$id <= 0 || !ops_scope($scope)) return array(false, 'Nhật ký khôi phục không hợp lệ.');
	return ops_backup_restore($scope, '', (int)$id);
}

function ops_backup_restore($scope, $name, $undoId = null)
{
	global $d;
	if(!ops_scope($scope)) return array(false, 'Mục quản lý không hợp lệ.');
	ops_ensure_table(); // DDL gây commit ngầm nên phải chạy trước giao dịch khôi phục.
	$lock = "CONCAT(LEFT(DATABASE(), 40), ':ops_restore_".$scope."')";
	$status = $d->rawQueryOne("SELECT GET_LOCK($lock, 0) AS acquired");
	if((int)($status['acquired'] ?? 0) !== 1) return array(false, 'Đang có thao tác khôi phục khác; vui lòng thử lại.');
	try
	{
		if($undoId !== null)
		{
			$latest = ops_latest_restore($scope);
			if(($latest['action'] ?? '') !== 'restore' || (int)$latest['id'] !== (int)$undoId)
				return array(false, 'Chỉ có thể hoàn tác lần khôi phục gần nhất chưa được hoàn tác.');
			$name = ops_restore_snapshot($scope, $latest);
			if($name === '') return array(false, 'Không còn bản sao lưu để hoàn tác lần khôi phục này.');
		}
		return ops_backup_apply($scope, $name, $undoId);
	}
	finally
	{
		$d->rawQuery("SELECT RELEASE_LOCK($lock)");
	}
}

/* Đọc file sao lưu của mục: [bảng => true, bảng => [INSERT...]] hoặc chuỗi lỗi. */
function ops_backup_parse($scope, $path)
{
	$config = ops_scope($scope);
	$lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if($lines === false) return 'Không đọc được file sao lưu.';
	$tables = $inserts = array();
	foreach($lines as $ln)
	{
		if(preg_match('/^-- table_([a-z0-9_]+) \(\d+ dòng\)$/u', $ln, $m))
		{
			if(!isset($config['tables'][$m[1]])) return 'File sao lưu chứa bảng không thuộc mục này.';
			$tables[$m[1]] = true;
			continue;
		}
		if(strncmp($ln, 'INSERT INTO', 11) !== 0) continue;
		if(!preg_match('/^INSERT INTO `table_([a-z0-9_]+)` \(/', $ln, $m) || !isset($config['tables'][$m[1]])) return 'File sao lưu chứa bảng không thuộc mục này.';
		$tables[$m[1]] = true;
		$inserts[$m[1]][] = $ln;
	}
	if(!$tables) return 'File sao lưu không chứa bảng hợp lệ.';
	return array($tables, $inserts);
}

/* Xóa phần dữ liệu thuộc mục rồi nạp lại từ file đã đọc; trả về số dòng đã nạp. */
function ops_backup_load($scope, $parsed)
{
	global $d;
	$config = ops_scope($scope);
	list($tables, $inserts) = $parsed;
	$rows = 0;
	foreach(array_keys($tables) as $table)
	{
		$d->rawQuery("DELETE FROM `table_$table`".ops_backup_where($config['tables'][$table]));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Lỗi xóa dữ liệu bảng '.$table.'.');
		foreach($inserts[$table] ?? array() as $sql)
		{
			$d->rawQuery($sql);
			if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Lỗi nạp dữ liệu bảng '.$table.'.');
			$rows++;
		}
	}
	return $rows;
}

function ops_backup_apply($scope, $name, $undoId)
{
	global $d;
	$path = ops_backup_safe_path($scope, $name);
	if($path === '') return array(false, 'File sao lưu không hợp lệ hoặc không tồn tại.');
	$parsed = ops_backup_parse($scope, $path);
	if(!is_array($parsed)) return array(false, $parsed);

	$snapshot = '';
	$n = 0;
	try
	{
		$d->startTransaction();
		$snapshot = ops_backup($scope, ($undoId === null ? 'pre_restore_' : 'pre_undo_restore_').bin2hex(random_bytes(8)), true);
		if($snapshot === '') throw new RuntimeException('Không sao lưu được dữ liệu hiện tại; đã hủy khôi phục.');
		$n = ops_backup_load($scope, $parsed);
		$detail = $undoId === null
			? 'Khôi phục từ '.basename($path).' ('.count($parsed[0]).' bảng, '.$n.' dòng) · Sao lưu trước khôi phục: '.basename($snapshot)
			: 'Hoàn tác lần khôi phục #'.$undoId.' từ '.basename($path).' · Sao lưu trước hoàn tác: '.basename($snapshot);
		if(!ops_audit($scope, $undoId === null ? 'restore' : 'restore_undo', 'backup', $n, $detail)) throw new RuntimeException('Không thể ghi nhật ký khôi phục.');
		if(!$d->commit()) throw new RuntimeException('Không thể lưu giao dịch khôi phục.');
	}
	catch(Exception $e)
	{
		if($d->pdo()->inTransaction()) $d->rollback();
		// table_product là MyISAM nên rollback không hoàn lại: nạp lại bản chụp hiện trạng vừa tạo.
		if($snapshot !== '')
		{
			$current = ops_backup_parse($scope, $snapshot);
			try { if(is_array($current)) ops_backup_load($scope, $current); }
			catch(Exception $loadError)
			{
				error_log('Ops restore compensation failed: '.$loadError->getMessage());
				return array(false, 'Khôi phục thất bại; hãy khôi phục lại từ '.basename($snapshot).'.');
			}
		}
		if($e instanceof PDOException) { error_log('Ops restore database error (code '.$e->getCode().').'); return array(false, 'Lỗi cơ sở dữ liệu khi khôi phục. Dữ liệu hiện tại được giữ nguyên.'); }
		return array(false, $e->getMessage().' Dữ liệu hiện tại được giữ nguyên.');
	}
	if($undoId !== null) return array(true, 'Đã hoàn tác lần khôi phục #'.$undoId.'. Đã tự sao lưu hiện trạng trước khi hoàn tác.');
	return array(true, 'Đã khôi phục '.$n.' dòng từ '.count($parsed[0]).' bảng. (Đã tự sao lưu hiện trạng trước khi khôi phục.)');
}

/* ===== Trang & route ===== */

function ops_audit_list($scope, $limit = 300)
{
	global $d;
	$where = array('scope = ?'); $params = array($scope);
	$action = trim((string)($_GET['flt_action'] ?? ''));
	$entity = trim((string)($_GET['flt_entity'] ?? ''));
	$keyword = trim((string)($_GET['keyword'] ?? ''));
	if($action !== '') { $where[] = 'action = ?'; $params[] = $action; }
	if($entity !== '') { $where[] = 'entity = ?'; $params[] = $entity; }
	if($keyword !== '') { $where[] = '(detail LIKE ? OR user LIKE ?)'; $params[] = '%'.$keyword.'%'; $params[] = '%'.$keyword.'%'; }
	$rows = $d->rawQuery("SELECT * FROM #_ops_audit WHERE ".implode(' AND ', $where)." ORDER BY id DESC LIMIT 0,".max(20, min(1000, (int)$limit)), $params);
	return is_array($rows) ? $rows : array();
}

function ops_audit_distinct($scope, $col)
{
	global $d;
	$col = $col === 'entity' ? 'entity' : 'action';
	$rows = $d->rawQuery("SELECT DISTINCT $col AS v FROM #_ops_audit WHERE scope = ? AND $col <> '' ORDER BY $col", array($scope));
	return is_array($rows) ? array_column($rows, 'v') : array();
}

/* Xử lý act nhật ký/sao lưu của một mục; trả về template hoặc null nếu act không thuộc nhóm này. */
function ops_route($scope, $act)
{
	global $func, $ops_scope, $ops_config, $ops_rows, $ops_actions, $ops_entities, $ops_undo_id;
	if(!in_array($act, array('audit', 'auditUndoRestore', 'backup', 'backupRestore', 'backupDownload', 'backupCreate'), true)) return null;
	$config = ops_scope($scope);
	if(!$config) return null;
	$base = 'index.php?com='.$config['com'];
	if($func->check_permission()) $func->transfer('Chỉ quản trị viên được xem nhật ký và sao lưu.', 'index.php', false);
	ops_ensure_table();
	$ops_scope = $scope; $ops_config = $config;
	$post = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';

	switch($act)
	{
		case 'audit':
			$ops_rows = ops_audit_list($scope);
			$ops_actions = ops_audit_distinct($scope, 'action');
			$ops_entities = ops_audit_distinct($scope, 'entity');
			$latest = ops_latest_restore($scope);
			$ops_undo_id = ops_restore_snapshot($scope, $latest) !== '' ? (int)$latest['id'] : 0;
			return 'ops/audit';
		case 'backup':
			$ops_rows = ops_backup_files($scope);
			return 'ops/backup';
		case 'auditUndoRestore':
			$id = filter_var($_POST['audit_id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
			if(!$post || $id === false) $func->transfer('Nhật ký khôi phục không hợp lệ.', $base.'&act=audit', false);
			list($ok, $msg) = ops_audit_undo_restore($scope, $id);
			$func->transfer($msg, $base.'&act=audit', $ok);
			return null;
		case 'backupRestore':
			if(!$post) $func->transfer('Yêu cầu không hợp lệ.', $base.'&act=backup', false);
			list($ok, $msg) = ops_backup_restore($scope, (string)($_POST['file'] ?? ''));
			$func->transfer($msg, $base.'&act=backup', $ok);
			return null;
		case 'backupCreate':
			if(!$post) $func->transfer('Yêu cầu không hợp lệ.', $base.'&act=backup', false);
			$file = ops_backup($scope, 'manual');
			if($file !== '') ops_audit($scope, 'backup', 'backup', 0, 'Sao lưu thủ công: '.basename($file));
			$func->transfer($file !== '' ? 'Đã tạo bản sao lưu '.basename($file).'.' : 'Không tạo được bản sao lưu.', $base.'&act=backup', $file !== '');
			return null;
		case 'backupDownload':
			$path = ops_backup_safe_path($scope, (string)($_GET['file'] ?? ''));
			if($path === '') $func->transfer('File sao lưu không hợp lệ.', $base.'&act=backup', false);
			if(!headers_sent())
			{
				header('Content-Type: application/sql; charset=utf-8');
				header('Content-Disposition: attachment; filename="'.basename($path).'"');
				header('Content-Length: '.filesize($path));
			}
			readfile($path);
			exit;
	}
	return null;
}
