<?php
/* Đăng ký xe: GV chỉ đăng ký xe được admin giao, mỗi lượt ghi học viên + khóa; không trùng giờ trên cùng xe.
   Sau khi đồng bộ DAT, đối chiếu lượt đăng ký với phiên DAT của học viên để cảnh báo dùng xe sai mục đích. */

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
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không tạo được bảng đăng ký xe.');
	if(!$d->rawQueryOne("show columns from #_dt_xe_thue like 'hv_cccd'"))
	{
		$d->rawQuery("alter table #_dt_xe_thue add column id_khoa int not null default 0 after gv_cccd, add column hv_cccd varchar(20) not null default '' after id_khoa, add column hv_hoten varchar(255) not null default '' after hv_cccd, add key idx_hv_ngay (hv_cccd, ngay)");
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không cập nhật được bảng đăng ký xe.');
	}
	$d->rawQuery("create table if not exists #_dt_xe_gan (
		id int unsigned not null auto_increment primary key,
		id_xe int not null,
		gv_key varchar(255) not null default '',
		gv_hoten varchar(255) not null default '',
		ngaytao int not null default 0,
		unique key uq_xe_gv (id_xe, gv_key(191)),
		key idx_gv (gv_key(191))
	) engine=InnoDB default charset=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không tạo được bảng phân xe cho giáo viên.');
	$done = true;
}

function dt_xe_thue_plate($plate)
{
	return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$plate));
}

/* Gán lại toàn bộ GV cho một xe. $names: gv_key => họ tên. */
function dt_xe_gan_set($idXe, $gvKeys, $names = array())
{
	global $d;
	dt_xe_thue_ensure_table();
	$idXe = (int)$idXe;
	if($idXe <= 0 || !$d->rawQueryOne('select id from #_dt_xe where id = ?', array($idXe))) throw new InvalidArgumentException('Chọn xe cần phân công.');
	$keys = array_values(array_unique(array_filter(array_map(function($k) { return is_scalar($k) ? trim((string)$k) : ''; }, (array)$gvKeys), 'strlen')));
	$d->startTransaction();
	try
	{
		$d->rawQuery('delete from #_dt_xe_gan where id_xe = ?', array($idXe));
		foreach($keys as $key)
			$d->rawQuery('insert into #_dt_xe_gan (id_xe, gv_key, gv_hoten, ngaytao) values (?,?,?,?)', array($idXe, $key, (string)($names[$key] ?? ''), time()));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không lưu được phân công xe.');
		$d->commit();
	}
	catch(Exception $e) { $d->rollback(); throw $e; }
	return count($keys);
}

/* Xóa phân xe: cả xe + GV = một cặp; chỉ xe = mọi GV của xe; chỉ GV = mọi xe của GV. Trả về số dòng đã xóa. */
function dt_xe_gan_remove($idXe, $gvKey)
{
	global $d;
	dt_xe_thue_ensure_table();
	$idXe = (int)$idXe;
	$gvKey = is_scalar($gvKey) ? trim((string)$gvKey) : '';
	$where = array(); $params = array();
	if($idXe > 0) { $where[] = 'id_xe = ?'; $params[] = $idXe; }
	if($gvKey !== '') { $where[] = 'gv_key = ?'; $params[] = $gvKey; }
	if(!$where) throw new InvalidArgumentException('Chọn xe hoặc giáo viên cần xóa phân công.');
	$count = (int)($d->rawQueryOne('select count(*) c from #_dt_xe_gan where '.implode(' and ', $where), $params)['c'] ?? 0);
	if($count) $d->rawQuery('delete from #_dt_xe_gan where '.implode(' and ', $where), $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không xóa được phân công xe.');
	return $count;
}

/* id_xe => array(gv_key => gv_hoten) */
function dt_xe_gan_map()
{
	global $d;
	dt_xe_thue_ensure_table();
	$map = array();
	foreach((array)$d->rawQuery('select id_xe, gv_key, gv_hoten from #_dt_xe_gan order by gv_hoten asc') as $row)
		$map[(int)$row['id_xe']][$row['gv_key']] = $row['gv_hoten'];
	return $map;
}

function dt_xe_gan_is_assigned($idXe, $gvKey)
{
	global $d;
	return (bool)$d->rawQueryOne('select id from #_dt_xe_gan where id_xe = ? and gv_key = ? limit 1', array((int)$idXe, (string)$gvKey));
}

/* Khóa có học viên của GV (mới nhất trước) và học viên tương ứng, cho form đăng ký xe. */
function dt_xe_thue_gv_courses($gvKey)
{
	global $d;
	return (array)$d->rawQuery('select k.id, k.ma_khoa, k.ten_khoa, k.hang, count(h.id) as so_hv from #_dt_khoa k join #_dt_hocvien h on h.id_khoa = k.id and h.gv_key = ? group by k.id, k.ma_khoa, k.ten_khoa, k.hang order by k.id desc', array((string)$gvKey));
}

function dt_xe_thue_gv_students($gvKey)
{
	global $d;
	return (array)$d->rawQuery("select id_khoa, cccd, hoten, ma_hv from #_dt_hocvien where gv_key = ? and cccd <> '' order by hoten asc", array((string)$gvKey));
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
		'gio_den' => dt_xe_thue_time($scalar('gio_den')), 'ghi_chu' => mb_substr(preg_replace('/\s+/u', ' ', $scalar('ghi_chu')), 0, 500),
		'id_khoa' => (int)$scalar('id_khoa'), 'hv_cccd' => $scalar('hv_cccd'));
	if($data['id_xe'] <= 0) return array($data, 'Chọn xe cần đăng ký.');
	if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data['ngay'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return array($data, 'Ngày đăng ký xe không hợp lệ.');
	if($data['ngay'] < $today) return array($data, 'Chỉ đăng ký được từ hôm nay trở đi.');
	if($data['gio_tu'] === '' || $data['gio_den'] === '') return array($data, 'Nhập giờ bắt đầu và giờ kết thúc (HH:MM).');
	if($data['gio_den'] <= $data['gio_tu']) return array($data, 'Giờ kết thúc phải sau giờ bắt đầu.');
	if($data['id_khoa'] <= 0) return array($data, 'Chọn khóa học.');
	if($data['hv_cccd'] === '') return array($data, 'Chọn học viên.');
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
		if(!dt_xe_gan_is_assigned($vehicle['id'], (string)$gv['gv_key'])) throw new InvalidArgumentException('Xe '.$vehicle['bien_so'].' chưa được giao cho bạn.');
		$hv = $d->rawQueryOne('select hoten from #_dt_hocvien where id_khoa = ? and cccd = ? and gv_key = ? limit 1', array((int)$data['id_khoa'], (string)$data['hv_cccd'], (string)$gv['gv_key']));
		if(!$hv) throw new InvalidArgumentException('Không tìm thấy học viên này trong khóa đã chọn thuộc danh sách bạn phụ trách.');
		$busy = $d->rawQueryOne("select gv_hoten, gio_tu, gio_den from #_dt_xe_thue where id_xe = ? and ngay = ? and trang_thai = 'dang_ky' and gio_tu < ? and gio_den > ? order by gio_tu limit 1",
			array((int)$data['id_xe'], $data['ngay'], $data['gio_den'], $data['gio_tu']));
		if($busy) throw new InvalidArgumentException('Xe '.$vehicle['bien_so'].' đã có '.($busy['gv_hoten'] !== '' ? $busy['gv_hoten'] : 'giáo viên khác').' đăng ký '.dt_xe_thue_hm($busy['gio_tu']).'–'.dt_xe_thue_hm($busy['gio_den']).' ngày '.date('d/m/Y', strtotime($data['ngay'])).'. Chọn giờ khác.');
		$d->rawQuery('insert into #_dt_xe_thue (id_xe,gv_key,gv_hoten,gv_cccd,id_khoa,hv_cccd,hv_hoten,ngay,gio_tu,gio_den,ghi_chu,trang_thai,ngaytao) values (?,?,?,?,?,?,?,?,?,?,?,?,?)',
			array((int)$data['id_xe'], (string)$gv['gv_key'], (string)($gv['hoten'] ?? ''), (string)($gv['cccd'] ?? ''), (int)$data['id_khoa'], (string)$data['hv_cccd'], (string)$hv['hoten'], $data['ngay'], $data['gio_tu'], $data['gio_den'], (string)$data['ghi_chu'], 'dang_ky', time()));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không lưu được đăng ký xe.');
		$id = (int)$d->getLastInsertId();
		if($d->commit() === false) throw new RuntimeException('Không hoàn tất được đăng ký xe.');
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
	if(!$row) throw new InvalidArgumentException('Không tìm thấy lịch đăng ký xe đang hiệu lực.');
	if($gvKey !== '' && $row['gv_key'] !== $gvKey) throw new InvalidArgumentException('Bạn chỉ hủy được lịch đăng ký xe của mình.');
	if($gvKey !== '' && $row['ngay'] < date('Y-m-d')) throw new InvalidArgumentException('Lịch đã qua, không hủy được.');
	$d->rawQuery("update #_dt_xe_thue set trang_thai = 'huy', nguoi_huy = ?, ngay_huy = ? where id = ?", array($by !== '' ? $by : $gvKey, time(), (int)$id));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không hủy được lịch đăng ký xe.');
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
	$rows = $d->rawQuery('select t.*, x.bien_so, x.hang_xe, x.loai_xe, x.nhan_hieu, k.ma_khoa from #_dt_xe_thue t left join #_dt_xe x on x.id = t.id_xe left join #_dt_khoa k on k.id = t.id_khoa'
		.($where ? ' where '.implode(' and ', $where) : '').' order by t.ngay asc, t.gio_tu asc, x.bien_so asc limit 2000', $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được lịch đăng ký xe.');
	return (array)$rows;
}

/* Gắn dat_tt cho từng lượt: ok | khac_xe | khong_dat | cho (ngày chưa có dữ liệu DAT) | khong_hv (lịch cũ), và dat_bien_so. */
function dt_xe_thue_dat_check($rows)
{
	global $d;
	$rows = (array)$rows;
	$dates = array(); $cccds = array();
	foreach($rows as $row) { $dates[] = $row['ngay']; if(trim((string)($row['hv_cccd'] ?? '')) !== '') $cccds[(string)$row['hv_cccd']] = true; }
	$synced = array(); $sessions = array();
	if($dates)
	{
		$from = min($dates); $to = max($dates);
		foreach((array)$d->rawQuery('select distinct ngay_hoc from #_dt_dat_phien where ngay_hoc between ? and ?', array($from, $to)) as $r) $synced[substr((string)$r['ngay_hoc'], 0, 10)] = true;
		foreach(array_chunk(array_keys($cccds), 500) as $chunk)
		{
			$rs = $d->rawQuery('select cccd, ngay_hoc, bien_so from #_dt_dat_phien where ngay_hoc between ? and ? and cccd in ('.implode(',', array_fill(0, count($chunk), '?')).')', array_merge(array($from, $to), $chunk));
			foreach((array)$rs as $r) $sessions[$r['cccd'].'|'.substr((string)$r['ngay_hoc'], 0, 10)][dt_xe_thue_plate($r['bien_so'])] = (string)$r['bien_so'];
		}
	}
	foreach($rows as &$row)
	{
		$row['dat_bien_so'] = '';
		$cccd = trim((string)($row['hv_cccd'] ?? ''));
		$key = $cccd.'|'.$row['ngay'];
		if($cccd === '') $row['dat_tt'] = 'khong_hv';
		elseif(isset($sessions[$key]))
		{
			$plate = dt_xe_thue_plate($row['bien_so'] ?? '');
			$row['dat_tt'] = ($plate !== '' && isset($sessions[$key][$plate])) ? 'ok' : 'khac_xe';
			$row['dat_bien_so'] = implode(', ', array_values($sessions[$key]));
		}
		elseif(isset($synced[$row['ngay']])) $row['dat_tt'] = 'khong_dat';
		else $row['dat_tt'] = 'cho';
	}
	unset($row);
	return $rows;
}

function dt_xe_thue_warnings($rows)
{
	return array_values(array_filter((array)$rows, function($row) { return in_array($row['dat_tt'] ?? '', array('khong_dat', 'khac_xe'), true) && ($row['trang_thai'] ?? 'dang_ky') === 'dang_ky'; }));
}

function dt_xe_thue_dat_label($status)
{
	$labels = array('ok' => 'Khớp DAT', 'khac_xe' => 'DAT chạy xe khác', 'khong_dat' => 'Không có phiên DAT', 'cho' => 'Chưa có dữ liệu DAT', 'khong_hv' => 'Không có học viên');
	return $labels[$status] ?? '';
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

/* $gvKey rỗng: mọi xe đang dùng (admin); có $gvKey: chỉ xe đã giao cho GV đó. */
function dt_xe_thue_vehicles($gvKey = null)
{
	global $d;
	if($gvKey === null) return (array)$d->rawQuery('select id, bien_so, hang_xe, loai_xe, nhan_hieu from #_dt_xe where coalesce(thanh_ly,0) = 0 and bien_so <> \'\' order by bien_so asc');
	dt_xe_thue_ensure_table();
	return (array)$d->rawQuery('select x.id, x.bien_so, x.hang_xe, x.loai_xe, x.nhan_hieu from #_dt_xe x join #_dt_xe_gan g on g.id_xe = x.id and g.gv_key = ? where coalesce(x.thanh_ly,0) = 0 and x.bien_so <> \'\' order by x.bien_so asc', array((string)$gvKey));
}

/* Tìm xe đang dùng theo biển số gõ tay (bỏ qua hoa/thường, gạch, chấm, khoảng trắng). */
function dt_xe_thue_find_plate($plate)
{
	$plate = dt_xe_thue_plate($plate);
	if($plate === '') return null;
	foreach(dt_xe_thue_vehicles() as $vehicle)
		if(dt_xe_thue_plate($vehicle['bien_so']) === $plate) return $vehicle;
	return null;
}

/* gv_key => array('hoten' => ..., 'xe' => array(id_xe => bien_so)) — một GV có thể giữ nhiều xe. */
function dt_xe_gan_by_teacher()
{
	global $d;
	dt_xe_thue_ensure_table();
	$out = array();
	foreach((array)$d->rawQuery('select g.gv_key, g.gv_hoten, x.id, x.bien_so from #_dt_xe_gan g join #_dt_xe x on x.id = g.id_xe order by g.gv_hoten asc, x.bien_so asc') as $row)
	{
		if(!isset($out[$row['gv_key']])) $out[$row['gv_key']] = array('hoten' => (string)$row['gv_hoten'], 'xe' => array());
		$out[$row['gv_key']]['xe'][(int)$row['id']] = (string)$row['bien_so'];
	}
	return $out;
}

/* Lịch nhiều ngày cho cổng GV: grid[id_xe][Y-m-d] = các lượt (mọi GV) theo giờ; tên học viên chỉ hiện với lượt của chính $gvKey. */
function dt_xe_thue_week($vehicles, $from, $days, $gvKey)
{
	$days = max(1, min(31, (int)$days));
	$dates = array();
	for($i = 0; $i < $days; $i++) $dates[] = date('Y-m-d', strtotime($from.' +'.$i.' days'));
	$grid = array();
	foreach((array)$vehicles as $vehicle) $grid[(int)$vehicle['id']] = array_fill_keys($dates, array());
	if($grid)
	{
		foreach(dt_xe_thue_list(array('from' => $dates[0], 'to' => end($dates))) as $row)
		{
			$id = (int)$row['id_xe'];
			if(!isset($grid[$id][$row['ngay']])) continue;
			$mine = (string)$row['gv_key'] === (string)$gvKey;
			$grid[$id][$row['ngay']][] = array('gio_tu' => dt_xe_thue_hm($row['gio_tu']), 'gio_den' => dt_xe_thue_hm($row['gio_den']), 'gv_hoten' => (string)$row['gv_hoten'], 'hv_hoten' => $mine ? (string)($row['hv_hoten'] ?? '') : '', 'mine' => $mine);
		}
	}
	return array('dates' => $dates, 'grid' => $grid);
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
		'trang_thai' => in_array($_GET['trang_thai'] ?? '', array('huy', 'all'), true) ? $_GET['trang_thai'] : 'dang_ky',
		'canh_bao' => !empty($_GET['canh_bao']) ? 1 : 0);
	if($filters['to'] < $filters['from']) $filters['to'] = $filters['from'];
	return $filters;
}

function dt_xe_thue_admin_page()
{
	global $d, $xe_thue_filters, $xe_thue_rows, $xe_thue_summary, $xe_thue_vehicles, $xe_thue_warning_count, $xe_gan_map, $xe_gan_teachers, $xe_gan_sel, $xe_gan_plate, $xe_gan_err, $xe_gan_by_gv;
	dt_xe_thue_ensure_table();
	$xe_thue_filters = dt_xe_thue_admin_filters();
	$xe_thue_rows = dt_xe_thue_dat_check(dt_xe_thue_list($xe_thue_filters));
	$warnings = dt_xe_thue_warnings($xe_thue_rows);
	$xe_thue_warning_count = count($warnings);
	if($xe_thue_filters['canh_bao']) $xe_thue_rows = $warnings;
	$xe_thue_summary = dt_xe_thue_summary($xe_thue_rows);
	$xe_thue_vehicles = dt_xe_thue_vehicles();
	$xe_gan_map = dt_xe_gan_map();
	$xe_gan_teachers = (array)$d->rawQuery("select gv_key, hoten, cccd from #_dt_giaovien where coalesce(thanh_ly,0) = 0 and gv_key <> '' order by hoten asc");
	$xe_gan_by_gv = dt_xe_gan_by_teacher();
	$xe_gan_sel = (int)($_GET['gan_xe'] ?? 0);
	$xe_gan_plate = is_scalar($_GET['gan_bs'] ?? null) ? mb_substr(trim((string)$_GET['gan_bs']), 0, 30) : '';
	$xe_gan_err = '';
	if($xe_gan_plate !== '')
	{
		$found = dt_xe_thue_find_plate($xe_gan_plate);
		if($found) $xe_gan_sel = (int)$found['id'];
		else { $xe_gan_sel = 0; $xe_gan_err = 'Không tìm thấy xe có biển số "'.$xe_gan_plate.'" trong Xe tập lái (hoặc xe đã thanh lý).'; }
	}
	elseif($xe_gan_sel)
		foreach($xe_thue_vehicles as $vehicle) if((int)$vehicle['id'] === $xe_gan_sel) $xe_gan_plate = (string)$vehicle['bien_so'];
}

/* Admin lưu danh sách GV được dùng một xe (thay toàn bộ). */
function dt_xe_gan_admin_save()
{
	global $d, $func;
	$idXe = (int)($_POST['id_xe'] ?? 0);
	$back = 'index.php?com=daotao&act=thueXe&gan_xe='.$idXe.'#phan-xe';
	$keys = array_filter((array)($_POST['gv_keys'] ?? array()), 'is_scalar');
	$names = array();
	if($keys)
	{
		$rows = $d->rawQuery('select gv_key, hoten from #_dt_giaovien where gv_key in ('.implode(',', array_fill(0, count($keys), '?')).')', array_values(array_map('strval', $keys)));
		foreach((array)$rows as $row) $names[$row['gv_key']] = $row['hoten'];
		$keys = array_keys($names);
	}
	try { $count = dt_xe_gan_set($idXe, $keys, $names); }
	catch(Exception $e) { $func->transfer($e->getMessage(), $back, false); }
	if(function_exists('dt_audit')) dt_audit('edit', 'xe_gan', $count, 'Phân xe #'.$idXe.' cho '.$count.' giáo viên');
	$func->transfer('Đã lưu phân công xe ('.$count.' giáo viên).', $back);
}

/* Admin xóa phân xe (một cặp, cả xe hoặc cả giáo viên). */
function dt_xe_gan_admin_remove()
{
	global $func;
	$idXe = (int)($_POST['id_xe'] ?? 0);
	$gvKey = is_scalar($_POST['gv_key'] ?? null) ? trim((string)$_POST['gv_key']) : '';
	$back = 'index.php?com=daotao&act=thueXe#phan-xe';
	try { $count = dt_xe_gan_remove($idXe, $gvKey); }
	catch(Exception $e) { $func->transfer($e->getMessage(), $back, false); }
	if(function_exists('dt_audit')) dt_audit('delete', 'xe_gan', $count, 'Xóa phân xe'.($idXe ? ' #'.$idXe : '').($gvKey !== '' ? ' của GV '.$gvKey : '').' ('.$count.' dòng)');
	$func->transfer('Đã xóa '.$count.' phân công xe.', $back);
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
	if(function_exists('dt_audit')) dt_audit('delete', 'thue_xe', 1, 'Hủy lịch đăng ký xe #'.$id);
	$func->transfer('Đã hủy lịch đăng ký xe.', $back);
}
