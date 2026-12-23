<?php
if(!defined('SOURCES')) die("Error");

/* ===== Hạ tầng dùng chung cho phân hệ đào tạo: audit, backup, migration ===== */

/* Ghi nhật ký thao tác quan trọng (xóa/import/…). Bảng tạo trong schema.php. */
function dt_audit($action, $entity, $affected = 0, $detail = '')
{
	global $d;
	return $d->insert('dt_audit', array(
		'action' => (string)$action,
		'entity' => (string)$entity,
		'affected' => (int)$affected,
		'detail' => mb_substr((string)$detail, 0, 900),
		'user' => dt_username(),
		'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
		'ngaytao' => time(),
	));
}

/* Persist an import result across redirect so errors stay visible on the list page.
 * Khi import nhiều file qua dropzone (dt_ajax=1) thì trả JSON để JS gộp kết quả. */
function dt_import_notice($message, $url, $success = true)
{
	global $func;

	/* Thông báo của một lượt import (có file upload): ghi lịch sử + thẻ kết quả có liên kết. */
	$isImport = !empty($_FILES['file-excel']['name']) && empty($_REQUEST['preview']);
	if($isImport && function_exists('ik_history_add'))
	{
		$historyId = (int)($GLOBALS['ik_history_id'] ?? 0);
		$errorLines = ik_error_lines($message);
		if($historyId > 0) ik_history_update($historyId, array('message' => mb_substr(strip_tags((string)$message), 0, 5000), 'errors' => $errorLines, 'status' => $success ? 'done' : 'failed'));
		else ik_history_add('daotao', dt_import_module_from_act(), array('filename' => (string)($_FILES['file-excel']['name'] ?? ''), 'status' => 'failed', 'so_loi' => max(1, count($errorLines)),
			'message' => mb_substr(strip_tags((string)$message), 0, 5000), 'errors' => $errorLines ?: array('Dòng 0: '.strip_tags((string)$message))));
	}

	if(!empty($_POST['dt_ajax']))
	{
		if(!headers_sent()) header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array('success' => (bool)$success, 'message' => (string)$message));
		exit;
	}

	if($isImport && function_exists('ik_notice')) ik_notice('daotao', $message, $success);
	else $_SESSION['dt_import_notice'] = array(
		'message' => (string)$message,
		'success' => (bool)$success,
		'time' => time(),
	);
	$func->redirect($url);
}

/* Tên module lịch sử theo act upload (dùng khi import thất bại trước khi ghi nhật ký). */
function dt_import_module_from_act()
{
	$act = (string)($_GET['act'] ?? '');
	$map = array('uploadKhoaExcel' => 'khoa', 'uploadHocvienExcel' => 'hocvien', 'uploadXeExcel' => 'xe', 'uploadGiaovienExcel' => 'giaovien',
		'uploadLythuyetExcel' => 'lythuyet', 'uploadCabinExcel' => 'cabin', 'uploadDatExcel' => 'dat', 'kythiImportExcel' => 'ky_thi', 'ketquaImportExcel' => 'ky_thi',
		'kythiImportRoster' => 'ky_thi_roster', 'uploadHtkhExcel' => 'htkh', 'uploadSathachExcel' => 'sat_hach_tong_hop');
	return $map[$act] ?? $act;
}

/* Khóa đặc tả import (file mẫu/hướng dẫn) tương ứng module trong nhật ký. */
function dt_import_spec_key($module)
{
	$module = (string)$module;
	if(strpos($module, 'lythuyet') === 0 || $module === 'mophong') return 'daotao.lythuyet';
	if(strpos($module, 'ky_thi') === 0) return 'daotao.kythi';
	if(strpos($module, 'sat_hach') === 0) return 'daotao.sathach';
	return 'daotao.'.$module;
}

/* ===== Cấu hình key-value cho phân hệ đào tạo (table_dt_setting) ===== */

function dt_setting_get($key, $default = null)
{
	global $d;
	$row = $d->rawQueryOne("select sval from #_dt_setting where skey = ? limit 0,1", array($key));
	return ($row && isset($row['sval'])) ? $row['sval'] : $default;
}

function dt_setting_set($key, $val)
{
	global $d;
	$exist = $d->rawQueryOne("select id from #_dt_setting where skey = ? limit 0,1", array($key));
	if($exist && $exist['id']) { $d->where('id', (int)$exist['id']); $d->update('dt_setting', array('sval' => (string)$val)); }
	else $d->insert('dt_setting', array('skey' => (string)$key, 'sval' => (string)$val));
}

/* Cấu hình mặc định cổng giáo viên: hiển thị đủ cột, chi tiết bật, không cho GV tự nhập. */
function dt_conggv_defaults()
{
	return array(
		'show_lythuyet' => 1, 'show_cabin' => 1, 'show_hinh' => 1, 'show_dat' => 1, 'show_ketluan' => 1,
		'show_sathach' => 0, 'show_detail' => 1, 'allow_hinh_input' => 1,
	);
}

/* Lấy cấu hình cổng giáo viên (hợp nhất với mặc định). */
function dt_conggv_config()
{
	$cfg = dt_conggv_defaults();
	$raw = dt_setting_get('cong_gv', '');
	if($raw !== '' && $raw !== null)
	{
		$saved = json_decode($raw, true);
		if(is_array($saved)) foreach($cfg as $k => $v) if(isset($saved[$k])) $cfg[$k] = (int)$saved[$k];
	}
	return $cfg;
}

/* Các bảng dữ liệu đào tạo được phép sao lưu (whitelist an toàn). */
function dt_backup_tables_list()
{
	return array('dt_khoa','dt_hocvien','dt_xe','dt_xe_suachua','dt_giaovien','dt_lythuyet','dt_mophong','dt_cabin_kq','dt_dat_phien','dt_dat_override','dt_thuchanh_hinh','dt_ky_thi_hv','dt_sat_hach','dt_sh_ky','dt_taichinh','dt_sh_import_row','dt_htkh','dt_luutru_giaovu');
}

function dt_backup_sql_value($table, $column, $value)
{
	global $d;
	if($value === null) return 'NULL';
	if($table === 'dt_luutru_giaovu' && $column === 'file_data')
		return "FROM_BASE64('".base64_encode((string)$value)."')";
	return $d->escape($value);
}

/**
 * Sao lưu (PHP-dump) một số bảng dt_* ra thư mục backups/ trước thao tác phá hủy.
 * Chỉ nhận bảng nằm trong whitelist. Trả về đường dẫn file hoặc '' nếu bỏ qua.
 */
function dt_backup_tables($tables, $tag = 'daotao', $lockRows = false)
{
	global $d;
	$allow = dt_backup_tables_list();
	$tables = array_values(array_intersect($tables, $allow));
	if(empty($tables)) return '';

	$dir = dirname(dirname(dirname(__DIR__))).'/backups';
	if(!is_dir($dir)) @mkdir($dir, 0775, true);
	if(!is_writable($dir)) return '';

	$file = $dir.'/dt_'.preg_replace('/[^a-z0-9_]/i', '', $tag).'_'.date('Ymd_His').'.sql';
	$fh = @fopen($file, $lockRows ? 'x' : 'w');
	if(!$fh) return '';

	$header = "-- Đào tạo auto-backup ".date('Y-m-d H:i:s')." (tag: $tag)\nSET NAMES utf8mb4;\n";
	if(fwrite($fh, $header) !== strlen($header)) { fclose($fh); @unlink($file); return ''; }
	foreach($tables as $t)
	{
		$real = 'table_'.$t;
		$rows = $d->rawQuery("select * from `$real`".($lockRows ? ' FOR UPDATE' : ''));
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000') { fclose($fh); @unlink($file); return ''; }
		$header = "\n-- $real (".count($rows)." dòng)\n";
		if(fwrite($fh, $header) !== strlen($header)) { fclose($fh); @unlink($file); return ''; }
		if(!$rows) continue;
		$cols = array_keys($rows[0]);
		$colList = '`'.implode('`,`', $cols).'`';
		foreach($rows as $row)
		{
			$vals = array();
			foreach($cols as $c)
			{
				$v = $row[$c];
				$vals[] = dt_backup_sql_value($t, $c, $v);
			}
			$line = "INSERT INTO `$real` ($colList) VALUES (".implode(',', $vals).");\n";
			if(fwrite($fh, $line) !== strlen($line)) { fclose($fh); @unlink($file); return ''; }
		}
	}
	if(!fclose($fh)) { @unlink($file); return ''; }
	dt_backup_prune($dir);
	if(strpos((string)$tag, 'imp_') === 0) $GLOBALS['dt_import_backup'] = $file;
	return $file;
}

/* Giữ tối đa 15 file backup gần nhất, xóa file cũ hơn. */
/* Giữ 30 bản thường và riêng 10 bản trước khôi phục/hoàn tác để import không đẩy mất điểm hoàn tác. */
function dt_backup_prune($dir, $keep = 30, $keepRestore = 10)
{
	if(isset($GLOBALS['dt_backup_keep'])) $keep = (int)$GLOBALS['dt_backup_keep'];
	if($keep <= 0) return;
	$files = glob($dir.'/dt_*.sql');
	if(!$files) return;
	usort($files, function($a, $b){ return filemtime($b) - filemtime($a); });
	$regular = $restore = array();
	foreach($files as $f)
	{
		if(preg_match('/^dt_pre_(undo_)?restore_/', basename($f))) $restore[] = $f;
		else $regular[] = $f;
	}
	foreach(array_merge(array_slice($regular, $keep), array_slice($restore, max(1, $keepRestore))) as $old) @unlink($old);
}

/* ===== Migration versioning: chạy 1 lần mỗi key ===== */

function dt_migration_applied($key)
{
	global $d;
	$r = $d->rawQueryOne("select id from table_dt_migration where mkey = ? limit 0,1", array($key));
	return $r && $r['id'];
}

function dt_migration_mark($key)
{
	global $d;
	$d->insert('dt_migration', array('mkey' => (string)$key, 'ngaytao' => time()));
}

/* ===== Nhật ký thao tác (audit viewer) ===== */

/* Danh sách nhật ký, có lọc theo hành động/đối tượng/từ khóa. Trả về mảng dòng. */
function dt_audit_list($limit = 200)
{
	global $d;
	$where = array('1=1');
	$params = array();
	$act = isset($_GET['flt_action']) ? trim($_GET['flt_action']) : '';
	$ent = isset($_GET['flt_entity']) ? trim($_GET['flt_entity']) : '';
	$kw  = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
	if($act !== ''){ $where[] = 'action = ?'; $params[] = $act; }
	if($ent !== ''){ $where[] = 'entity = ?'; $params[] = $ent; }
	if($kw !== ''){ $where[] = '(detail like ? or user like ?)'; $params[] = '%'.$kw.'%'; $params[] = '%'.$kw.'%'; }
	$limit = max(20, min(1000, (int)$limit));
	$sql = "select * from table_dt_audit where ".implode(' and ', $where)." order by id desc limit 0,".$limit;
	$rows = $d->rawQuery($sql, $params);
	return is_array($rows) ? $rows : array();
}

/* Các giá trị hành động/đối tượng có trong log (để dựng dropdown lọc). */
function dt_audit_distinct($col)
{
	global $d;
	$col = ($col === 'entity') ? 'entity' : 'action';
	$rows = $d->rawQuery("select distinct $col as v from table_dt_audit where $col <> '' order by $col");
	$out = array();
	if(is_array($rows)) foreach($rows as $r) $out[] = $r['v'];
	return $out;
}

/* ===== Quản lý sao lưu (backup manager) ===== */

function dt_backup_dir()
{
	return dirname(dirname(dirname(__DIR__))).'/backups';
}

/* Liệt kê file sao lưu dt_*.sql (mới nhất trước) kèm dung lượng & thời gian. */
function dt_backup_files()
{
	$dir = dt_backup_dir();
	$files = glob($dir.'/dt_*.sql');
	if(!$files) return array();
	usort($files, function($a, $b){ return filemtime($b) - filemtime($a); });
	$out = array();
	foreach($files as $f)
	{
		$out[] = array(
			'name' => basename($f),
			'size' => filesize($f),
			'time' => filemtime($f),
		);
	}
	return $out;
}

/* Xác thực tên file backup do người dùng gửi lên (tránh path traversal). */
function dt_backup_safe_path($name)
{
	$name = basename((string)$name);
	if(!preg_match('/^dt_[a-z0-9_]+_\d{8}_\d{6}\.sql$/i', $name)) return '';
	$path = dt_backup_dir().'/'.$name;
	return is_file($path) ? $path : '';
}

function dt_audit_latest_restore()
{
	global $d;
	return $d->rawQueryOne("SELECT id, action, detail FROM #_dt_audit
		WHERE entity = 'backup' AND action IN ('restore', 'restore_undo') ORDER BY id DESC LIMIT 1");
}

function dt_audit_restore_snapshot($row)
{
	if(($row['action'] ?? '') !== 'restore') return '';
	// Legacy audit entries did not record the pre-restore snapshot.
	if(!preg_match('/ · Sao lưu trước khôi phục: (dt_pre_restore_[a-f0-9]{16}_\d{8}_\d{6}\.sql)$/uD', $row['detail'], $match)) return '';
	return dt_backup_safe_path($match[1]) !== '' ? $match[1] : '';
}

function dt_audit_undo_restore($id)
{
	if($id <= 0) return array(false, 'Nhật ký khôi phục không hợp lệ.');
	return dt_backup_restore('', $id);
}

function dt_backup_restore($name, $undoId = null, $linkUndo = true)
{
	global $d;
	$lock = "CONCAT(LEFT(DATABASE(), 40), ':dt_backup_restore')";
	$status = $d->rawQueryOne("SELECT GET_LOCK($lock, 0) AS acquired");
	if((int)($status['acquired'] ?? 0) !== 1)
		return array(false, 'Không thể bắt đầu khôi phục. Có thể đang có thao tác khôi phục khác; vui lòng thử lại.');
	try
	{
		if($undoId !== null)
		{
			$latest = dt_audit_latest_restore();
			if(($latest['action'] ?? '') !== 'restore' || (int)$latest['id'] !== $undoId)
				return array(false, 'Chỉ có thể hoàn tác lần khôi phục gần nhất chưa được hoàn tác.');
			$name = dt_audit_restore_snapshot($latest);
			if($name === '') return array(false, 'Không còn bản sao lưu xác định để hoàn tác lần khôi phục này.');
		}
		return dt_backup_apply($name, $undoId, $linkUndo);
	}
	finally
	{
		$d->rawQuery("SELECT RELEASE_LOCK($lock)");
	}
}

/* Sao lưu và thay thế dữ liệu trong các bảng có trong file. */
function dt_backup_apply($name, $undoId, $linkUndo)
{
	global $d;
	$path = dt_backup_safe_path($name);
	if($path === '') return array(false, 'File sao lưu không hợp lệ hoặc không tồn tại.');

	$lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if($lines === false) return array(false, 'Không đọc được file sao lưu.');

	$allow = dt_backup_tables_list();
	$allowReal = array();
	foreach($allow as $t) $allowReal['table_'.$t] = true;

	$inserts = array();
	$tables = array();
	foreach($lines as $ln)
	{
		if(preg_match('/^-- (table_[a-z0-9_]+) \(\d+ dòng\)$/iu', $ln, $header))
		{
			if(!empty($allowReal[$header[1]])) $tables[$header[1]] = true;
			continue;
		}
		if(strncmp($ln, 'INSERT INTO', 11) !== 0) continue;
		if(!preg_match('/^INSERT INTO `([a-z0-9_]+)`/i', $ln, $m)) continue;
		$tbl = $m[1];
		if(empty($allowReal[$tbl])) return array(false, 'File sao lưu chứa bảng không hợp lệ.');
		$tables[$tbl] = true;
		$inserts[] = $ln;
	}
	if(empty($tables)) return array(false, 'File sao lưu không chứa bảng hợp lệ.');

	$snapshotTables = array();
	foreach(array_keys($tables) as $tbl) $snapshotTables[] = substr($tbl, 6);
	$n = count($inserts);
	try
	{
		$d->startTransaction();
		$tag = ($undoId === null ? 'pre_restore_' : 'pre_undo_restore_').bin2hex(random_bytes(8));
		$snapshot = dt_backup_tables($snapshotTables, $tag, true);
		if($snapshot === '') throw new RuntimeException('Không sao lưu được dữ liệu hiện tại; đã hủy khôi phục.');

		foreach(array_keys($tables) as $tbl)
		{
			$d->rawQuery("DELETE FROM `$tbl`");
			if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Lỗi xóa dữ liệu bảng '.$tbl);
		}
		foreach($inserts as $sql)
		{
			$d->rawQuery($sql);
			if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Lỗi nạp bản sao lưu.');
		}
		$detail = 'Khôi phục từ '.basename($path).' ('.count($tables).' bảng, '.$n.' dòng)';
		if($undoId !== null)
			$detail = 'Hoàn tác lần khôi phục #'.$undoId.' từ '.basename($path).' · Sao lưu trước hoàn tác: '.basename($snapshot);
		elseif($linkUndo)
			$detail .= ' · Sao lưu trước khôi phục: '.basename($snapshot);
		if(!dt_audit($undoId === null ? 'restore' : 'restore_undo', 'backup', $n, $detail))
			throw new RuntimeException('Không thể ghi nhật ký khôi phục.');
		if(!$d->commit()) throw new RuntimeException('Không thể lưu giao dịch khôi phục.');
	}
	catch(RuntimeException $e)
	{
		try
		{
			if($d->pdo()->inTransaction() && !$d->rollback()) throw new RuntimeException('Rollback returned false');
		}
		catch(RuntimeException $rollbackError)
		{
			error_log('Training restore rollback failed (code '.$rollbackError->getCode().').');
			return array(false, 'Khôi phục thất bại và không xác nhận được trạng thái dữ liệu. Vui lòng kiểm tra bản sao lưu.');
		}
		if($e instanceof PDOException)
		{
			error_log('Training restore database error (code '.$e->getCode().').');
			return array(false, 'Lỗi cơ sở dữ liệu khi khôi phục. Dữ liệu hiện tại được giữ nguyên.');
		}
		return array(false, $e->getMessage().' Dữ liệu hiện tại được giữ nguyên.');
	}

	if($undoId !== null)
		return array(true, 'Đã hoàn tác lần khôi phục #'.$undoId.'. Đã tự sao lưu hiện trạng trước khi hoàn tác.');
	return array(true, 'Đã khôi phục '.$n.' dòng từ '.count($tables).' bảng. (Đã tự sao lưu hiện trạng trước khi khôi phục.)');
}

/* ===== Số liệu tổng quan cho bảng điều khiển đào tạo ===== */

function dt_dashboard_stats()
{
	global $d;
	$one = function($sql) use ($d){ $r = $d->rawQueryValue($sql); if(is_array($r)) $r = reset($r); return (int)$r; };
	$stats = array(
		'khoa' => $one("select count(*) from table_dt_khoa"),
		'hocvien' => $one("select count(*) from table_dt_hocvien"),
		'giaovien' => $one("select count(*) from table_dt_giaovien"),
		'xe' => $one("select count(*) from table_dt_xe"),
	);

	// Khóa sắp mãn hạn trong 30 ngày tới (còn hiệu lực).
	$soon = $d->rawQuery("select id, ma_khoa, ten_khoa, hang, ngay_manhoa from table_dt_khoa
		where ngay_manhoa is not null and ngay_manhoa >= curdate() and ngay_manhoa <= date_add(curdate(), interval 30 day)
		order by ngay_manhoa asc limit 0,8");
	$stats['khoa_sap_manhoa'] = is_array($soon) ? $soon : array();

	// Nhật ký gần đây.
	$recent = $d->rawQuery("select action, entity, affected, user, ngaytao from table_dt_audit order by id desc limit 0,8");
	$stats['audit_recent'] = is_array($recent) ? $recent : array();

	return $stats;
}

/* ===== Handlers cho route (được gọi từ daotao.php) ===== */

function dt_dashboard_page()
{
	global $dt_stats;
	$dt_stats = dt_dashboard_stats();
}

function dt_audit_page()
{
	global $dt_audit_rows, $dt_audit_actions, $dt_audit_entities, $dt_audit_undo_id;
	$dt_audit_rows = dt_audit_list(300);
	$dt_audit_actions = dt_audit_distinct('action');
	$dt_audit_entities = dt_audit_distinct('entity');
	$latest = dt_audit_latest_restore();
	$dt_audit_undo_id = dt_audit_restore_snapshot($latest) !== '' ? (int)$latest['id'] : 0;
}

function dt_audit_undo_restore_action()
{
	$id = filter_var($_POST['audit_id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
	if(($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $id === false)
		dt_import_notice('Nhật ký khôi phục không hợp lệ.', 'index.php?com=daotao&act=audit', false);
	else
	{
		list($ok, $msg) = dt_audit_undo_restore($id);
		dt_import_notice($msg, 'index.php?com=daotao&act=audit', $ok);
	}
}

function dt_backup_page()
{
	global $dt_backup_rows;
	$dt_backup_rows = dt_backup_files();
}

/* Khôi phục 1 backup rồi quay lại danh sách kèm thông báo. */
function dt_backup_restore_action()
{
	$name = isset($_POST['file']) ? $_POST['file'] : (isset($_GET['file']) ? $_GET['file'] : '');
	list($ok, $msg) = dt_backup_restore($name);
	dt_import_notice($msg, 'index.php?com=daotao&act=backup', $ok);
}

/* Tải file backup về máy (chỉ admin). */
function dt_backup_download_action()
{
	$name = isset($_GET['file']) ? $_GET['file'] : '';
	$path = dt_backup_safe_path($name);
	if($path === '')
	{
		dt_import_notice('File sao lưu không hợp lệ.', 'index.php?com=daotao&act=backup', false);
		return;
	}
	if(!headers_sent())
	{
		header('Content-Type: application/sql; charset=utf-8');
		header('Content-Disposition: attachment; filename="'.basename($path).'"');
		header('Content-Length: '.filesize($path));
	}
	readfile($path);
	exit;
}

/* ===== Lịch sử import, tải lỗi, hoàn tác lượt import gần nhất ===== */

function dt_import_history_page()
{
	global $ikHistoryRows, $ikScope, $ikUndoableId, $ikCanUndo, $ikModuleTitles, $ikKeyword;
	$ikScope = 'daotao';
	$ikKeyword = trim((string)($_GET['q'] ?? ''));
	$ikHistoryRows = ik_history_list('daotao', 150, $ikKeyword);
	$ikCanUndo = dt_is_admin();
	$latest = ik_latest_done_id('daotao');
	$ikUndoableId = 0;
	foreach($ikHistoryRows as $row)
		if((int)$row['id'] === $latest && dt_import_undo_blocker($row) === '') $ikUndoableId = $latest;
	$ikModuleTitles = array();
	foreach($ikHistoryRows as $row)
	{
		$spec = ik_spec(dt_import_spec_key($row['module']));
		$ikModuleTitles[$row['module']] = $spec ? $spec['title'].(strpos($row['module'], 'lythuyet:') === 0 ? ' · '.substr($row['module'], 9) : '') : $row['module'];
	}
}

function dt_import_reprint()
{
	global $func;
	$row = ik_history_get((int)($_GET['id'] ?? 0), 'daotao');
	if(!$row || !ik_reprint_output($row))
		$func->transfer('Không tìm thấy file lưu trữ của lượt import này (chỉ có với các lượt import từ khi bật lưu trữ).', 'index.php?com=daotao&act=importHistory', false);
	exit;
}

function dt_import_errors_download()
{
	global $func;
	$row = ik_history_get((int)($_GET['id'] ?? 0), 'daotao');
	if(!$row) $func->transfer('Không tìm thấy lượt import.', 'index.php?com=daotao&act=importHistory', false);
	ik_errors_csv($row);
	exit;
}

/* Lý do không thể hoàn tác ('' = được phép). */
function dt_import_undo_blocker($row)
{
	if(($row['status'] ?? '') !== 'done') return 'Chỉ hoàn tác lượt import đã ghi thành công.';
	if((int)$row['id'] !== ik_latest_done_id('daotao')) return 'Chỉ hoàn tác được lượt import gần nhất của Đào tạo.';
	if((int)$row['created'] < time() - 7 * 86400) return 'Đã quá 7 ngày kể từ lúc import.';
	if(($row['backup'] ?? '') === '' || dt_backup_safe_path($row['backup']) === '') return 'Không còn file sao lưu trước import.';
	return '';
}

function dt_import_undo()
{
	global $func;
	$back = 'index.php?com=daotao&act=importHistory';
	if(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') $func->transfer('Vui lòng hoàn tác từ trang Lịch sử import.', $back, false);
	$row = ik_history_get((int)($_POST['id'] ?? 0), 'daotao');
	if(!$row) $func->transfer('Không tìm thấy lượt import.', $back, false);
	$blocker = dt_import_undo_blocker($row);
	if($blocker !== '') { ik_notice('daotao', 'Không thể hoàn tác: '.$blocker, false, array('title' => 'Hoàn tác import', 'steps' => false)); $func->redirect($back); }
	list($ok, $message) = dt_backup_restore($row['backup'], null, false);
	if($ok)
	{
		ik_history_update((int)$row['id'], array('status' => 'undone', 'undone_at' => time(), 'undone_by' => dt_username()));
		dt_audit('import_undo', $row['module'], 0, 'Hoàn tác import '.$row['filename'].' từ '.$row['backup']);
		$message = 'Đã hoàn tác lượt import "'.$row['filename'].'". '.$message."\nHồ sơ đã đồng bộ sang Xăng dầu sau lượt import không bị xóa; kiểm tra lại ở Học viên XD nếu cần.";
	}
	ik_notice('daotao', $message, $ok, array('title' => 'Hoàn tác import', 'steps' => false));
	$func->redirect($back);
}
