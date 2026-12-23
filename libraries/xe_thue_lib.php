<?php
/* Giáo viên đăng ký giờ thuê xe tập lái; bộ phận quản lý xe theo dõi, tổng hợp. Không cho trùng giờ trên cùng một xe. */

function dt_xe_thue_ensure_table()
{
	global $d;
	static $done = false;
	if($done) return;
	$d->rawQuery("create table if not exists #_dt_xe_thue (
		id int unsigned not null auto_increment primary key,
		id_xe int not null,
		gv_key varchar(255) not null default '',
		gv_hoten varchar(255) not null default '',
		gv_cccd varchar(20) not null default '',
		ngay date not null,
		gio_tu time not null,
		gio_den time not null,
		ghi_chu varchar(500) not null default '',
		trang_thai varchar(20) not null default 'dang_ky',
		nguoi_huy varchar(255) not null default '',
		ngay_huy int not null default 0,
		ngaytao int not null default 0,
		key idx_xe_ngay (id_xe, ngay, trang_thai),
		key idx_gv_ngay (gv_key, ngay)
	) engine=InnoDB default charset=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không tạo được bảng đăng ký thuê xe.');
	$done = true;
}

function dt_xe_thue_time($value)
{
	$value = trim((string)$value);
	if(!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::00)?$/', $value, $m)) return '';
	return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
}

/* Trả về array(data, lỗi). Ngày phải từ hôm nay trở đi; giờ đến > giờ từ. */
function dt_xe_thue_validate($source, $today = null)
{
	$today = $today ?: date('Y-m-d');
	$scalar = function($key) use ($source) { return is_scalar($source[$key] ?? null) ? trim((string)$source[$key]) : ''; };
	$data = array('id_xe' => (int)$scalar('id_xe'), 'ngay' => $scalar('ngay'), 'gio_tu' => dt_xe_thue_time($scalar('gio_tu')),
		'gio_den' => dt_xe_thue_time($scalar('gio_den')), 'ghi_chu' => mb_substr(preg_replace('/\s+/u', ' ', $scalar('ghi_chu')), 0, 500));
	if($data['id_xe'] <= 0) return array($data, 'Chọn xe cần thuê.');
	if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['ngay'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return array($data, 'Ngày thuê xe không hợp lệ.');
	if($data['ngay'] < $today) return array($data, 'Chỉ đăng ký được từ hôm nay trở đi.');
	if($data['gio_tu'] === '' || $data['gio_den'] === '') return array($data, 'Nhập giờ bắt đầu và giờ kết thúc (HH:MM).');
	if($data['gio_den'] <= $data['gio_tu']) return array($data, 'Giờ kết thúc phải sau giờ bắt đầu.');
	return array($data, '');
}

function dt_xe_thue_hm($time) { return substr((string)$time, 0, 5); }

/* Tạo đăng ký trong transaction, khóa dòng xe để 2 GV bấm cùng lúc không chen trùng giờ. */
function dt_xe_thue_create($gv, $data)
{
	global $d;
	dt_xe_thue_ensure_table();
	$d->startTransaction();
	try
	{
		$vehicle = $d->rawQueryOne('select id, bien_so from #_dt_xe where id = ? and coalesce(thanh_ly,0) = 0 for update', array((int)$data['id_xe']));
		if(!$vehicle) throw new InvalidArgumentException('Xe không tồn tại hoặc đã thanh lý.');
		$busy = $d->rawQueryOne("select gv_hoten, gio_tu, gio_den from #_dt_xe_thue where id_xe = ? and ngay = ? and trang_thai = 'dang_ky' and gio_tu < ? and gio_den > ? order by gio_tu limit 1",
			array((int)$data['id_xe'], $data['ngay'], $data['gio_den'], $data['gio_tu']));
		if($busy) throw new InvalidArgumentException('Xe '.$vehicle['bien_so'].' đã có '.($busy['gv_hoten'] !== '' ? $busy['gv_hoten'] : 'giáo viên khác').' đăng ký '.dt_xe_thue_hm($busy['gio_tu']).'–'.dt_xe_thue_hm($busy['gio_den']).' ngày '.date('d/m/Y', strtotime($data['ngay'])).'. Chọn giờ khác.');
		$d->rawQuery('insert into #_dt_xe_thue (id_xe,gv_key,gv_hoten,gv_cccd,ngay,gio_tu,gio_den,ghi_chu,trang_thai,ngaytao) values (?,?,?,?,?,?,?,?,?,?)',
			array((int)$data['id_xe'], (string)$gv['gv_key'], (string)($gv['hoten'] ?? ''), (string)($gv['cccd'] ?? ''), $data['ngay'], $data['gio_tu'], $data['gio_den'], (string)$data['ghi_chu'], 'dang_ky', time()));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không lưu được đăng ký thuê xe.');
		$id = (int)$d->getLastInsertId();
		if($d->commit() === false) throw new RuntimeException('Không hoàn tất được đăng ký thuê xe.');
		return $id;
	}
	catch(Exception $e)
	{
		$d->rollback();
		throw $e;
	}
}

/* GV chỉ hủy được lịch của mình và chưa qua ngày; $gvKey rỗng = quản lý xe hủy. */
function dt_xe_thue_cancel($id, $gvKey, $by = '')
{
	global $d;
	dt_xe_thue_ensure_table();
	$row = $d->rawQueryOne("select id, gv_key, ngay from #_dt_xe_thue where id = ? and trang_thai = 'dang_ky'", array((int)$id));
	if(!$row) throw new InvalidArgumentException('Không tìm thấy lịch thuê xe đang hiệu lực.');
	if($gvKey !== '' && $row['gv_key'] !== $gvKey) throw new InvalidArgumentException('Bạn chỉ hủy được lịch thuê xe của mình.');
	if($gvKey !== '' && $row['ngay'] < date('Y-m-d')) throw new InvalidArgumentException('Lịch đã qua, không hủy được.');
	$d->rawQuery("update #_dt_xe_thue set trang_thai = 'huy', nguoi_huy = ?, ngay_huy = ? where id = ?", array($by !== '' ? $by : $gvKey, time(), (int)$id));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không hủy được lịch thuê xe.');
}

/* $filters: from, to, id_xe, gv (từ khóa tên), gv_key, trang_thai ('dang_ky' mặc định | 'huy' | 'all'). */
function dt_xe_thue_list($filters = array())
{
	global $d;
	dt_xe_thue_ensure_table();
	$where = array(); $params = array();
	$status = (string)($filters['trang_thai'] ?? 'dang_ky');
	if($status !== 'all') { $where[] = 't.trang_thai = ?'; $params[] = $status === 'huy' ? 'huy' : 'dang_ky'; }
	if(!empty($filters['from'])) { $where[] = 't.ngay >= ?'; $params[] = $filters['from']; }
	if(!empty($filters['to'])) { $where[] = 't.ngay <= ?'; $params[] = $filters['to']; }
	if(!empty($filters['id_xe'])) { $where[] = 't.id_xe = ?'; $params[] = (int)$filters['id_xe']; }
	if(!empty($filters['gv_key'])) { $where[] = 't.gv_key = ?'; $params[] = (string)$filters['gv_key']; }
	if(trim((string)($filters['gv'] ?? '')) !== '') { $where[] = 't.gv_hoten like ?'; $params[] = '%'.trim((string)$filters['gv']).'%'; }
	$rows = $d->rawQuery('select t.*, x.bien_so, x.hang_xe, x.loai_xe, x.nhan_hieu from #_dt_xe_thue t left join #_dt_xe x on x.id = t.id_xe'
		.($where ? ' where '.implode(' and ', $where) : '').' order by t.ngay asc, t.gio_tu asc, x.bien_so asc limit 2000', $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được lịch thuê xe.');
	return (array)$rows;
}

function dt_xe_thue_hours($row)
{
	return max(0, (strtotime('1970-01-01 '.$row['gio_den'].' UTC') - strtotime('1970-01-01 '.$row['gio_tu'].' UTC')) / 3600);
}

/* Tổng hợp theo xe: số lượt, tổng giờ, số GV. */
function dt_xe_thue_summary($rows)
{
	$summary = array();
	foreach((array)$rows as $row)
	{
		if(($row['trang_thai'] ?? 'dang_ky') !== 'dang_ky') continue;
		$key = (int)$row['id_xe'];
		if(!isset($summary[$key])) $summary[$key] = array('id_xe' => $key, 'bien_so' => (string)($row['bien_so'] ?? ''), 'hang_xe' => (string)($row['hang_xe'] ?? ''), 'loai_xe' => (string)($row['loai_xe'] ?? ''), 'so_lan' => 0, 'so_gio' => 0.0, 'gv' => array());
		$summary[$key]['so_lan']++;
		$summary[$key]['so_gio'] += dt_xe_thue_hours($row);
		$summary[$key]['gv'][(string)$row['gv_hoten']] = true;
	}
	foreach($summary as &$item) $item['so_gv'] = count($item['gv']);
	unset($item);
	usort($summary, function($a, $b) { return strnatcasecmp($a['bien_so'], $b['bien_so']); });
	return $summary;
}

function dt_xe_thue_vehicle_label($row, $withPlate = true)
{
	$parts = array();
	if($withPlate && trim((string)($row['bien_so'] ?? '')) !== '') $parts[] = trim((string)$row['bien_so']);
	if(trim((string)($row['hang_xe'] ?? '')) !== '') $parts[] = 'Hạng '.trim((string)$row['hang_xe']);
	$loai = trim((string)($row['loai_xe'] ?? ''));
	if($loai !== '') $parts[] = ctype_digit($loai) ? 'Loại '.$loai : $loai;
	if(trim((string)($row['nhan_hieu'] ?? '')) !== '') $parts[] = trim((string)$row['nhan_hieu']);
	return implode(' · ', $parts);
}

function dt_xe_thue_vehicles()
{
	global $d;
	return (array)$d->rawQuery('select id, bien_so, hang_xe, loai_xe, nhan_hieu from #_dt_xe where coalesce(thanh_ly,0) = 0 and bien_so <> \'\' order by bien_so asc');
}

/* ----- Admin: trang tổng hợp cho bộ phận quản lý xe ----- */
function dt_xe_thue_admin_filters()
{
	$date = function($key, $default) {
		$value = is_scalar($_GET[$key] ?? null) ? trim((string)$_GET[$key]) : '';
		return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : $default;
	};
	$filters = array('from' => $date('tu', date('Y-m-d')), 'to' => $date('den', date('Y-m-d', strtotime('+6 days'))),
		'id_xe' => (int)($_GET['id_xe'] ?? 0), 'gv' => is_scalar($_GET['gv'] ?? null) ? trim((string)$_GET['gv']) : '',
		'trang_thai' => in_array($_GET['trang_thai'] ?? '', array('huy', 'all'), true) ? $_GET['trang_thai'] : 'dang_ky');
	if($filters['to'] < $filters['from']) $filters['to'] = $filters['from'];
	return $filters;
}

function dt_xe_thue_admin_page()
{
	global $xe_thue_filters, $xe_thue_rows, $xe_thue_summary, $xe_thue_vehicles;
	dt_xe_thue_ensure_table();
	$xe_thue_filters = dt_xe_thue_admin_filters();
	$xe_thue_rows = dt_xe_thue_list($xe_thue_filters);
	$xe_thue_summary = dt_xe_thue_summary($xe_thue_rows);
	$xe_thue_vehicles = dt_xe_thue_vehicles();
}

function dt_xe_thue_admin_cancel()
{
	global $func;
	$back = 'index.php?com=daotao&act=thueXe';
	$query = is_scalar($_POST['back_query'] ?? null) ? (string)$_POST['back_query'] : '';
	if($query !== '' && preg_match('/^[\w\-=&%.]*$/', $query)) $back .= '&'.$query;
	$id = (int)($_POST['id'] ?? 0);
	try { dt_xe_thue_cancel($id, '', 'admin:'.(function_exists('dt_username') ? dt_username() : '')); }
	catch(Exception $e) { $func->transfer($e->getMessage(), $back, false); }
	if(function_exists('dt_audit')) dt_audit('delete', 'thue_xe', 1, 'Hủy lịch thuê xe #'.$id);
	$func->transfer('Đã hủy lịch thuê xe.', $back);
}
