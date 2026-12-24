<?php
if(!defined('SOURCES')) die("Error");

/* Giá xăng dầu theo ngày do kế toán nhập; thanh toán dùng giá bình quân từ ngày KG đến ngày MK. */

function dt_gia_xd_ensure_schema()
{
	global $d;
	static $done = false;
	if($done) return;
	$d->rawQuery("create table if not exists #_dt_gia_xd_ngay (
		ngay date not null primary key,
		gia_xang decimal(12,0) not null default 0,
		gia_dau decimal(12,0) not null default 0,
		nguoi_nhap varchar(255) null,
		ngaytao int null
	) engine=InnoDB default charset=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không tạo được bảng giá xăng dầu theo ngày.');
	$done = true;
}

function dt_gia_xd_valid_date($date)
{
	$date = trim((string)$date);
	if(!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return '';
	return $date;
}

function dt_gia_xd_upsert($date, $gasoline, $diesel, $user)
{
	global $d;
	$date = dt_gia_xd_valid_date($date);
	if($date === '') throw new InvalidArgumentException('Ngày giá xăng dầu không hợp lệ.');
	$gasoline = (float)$gasoline; $diesel = (float)$diesel;
	if($gasoline < 0 || $diesel < 0 || $gasoline > 999999 || $diesel > 999999) throw new InvalidArgumentException('Giá xăng dầu không hợp lệ.');
	if($gasoline <= 0 && $diesel <= 0) throw new InvalidArgumentException('Nhập ít nhất giá xăng hoặc giá dầu.');
	dt_gia_xd_ensure_schema();
	$d->rawQuery('insert into #_dt_gia_xd_ngay (ngay,gia_xang,gia_dau,nguoi_nhap,ngaytao) values (?,?,?,?,?)
		on duplicate key update gia_xang=values(gia_xang),gia_dau=values(gia_dau),nguoi_nhap=values(nguoi_nhap),ngaytao=values(ngaytao)',
		array($date, $gasoline, $diesel, (string)$user, time()));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không lưu được giá xăng dầu ngày '.$date.'.');
}

/* Bình quân các ngày có nhập giá trong [from, to]; 0 nghĩa là chưa có giá ngày → dùng X1/X2. */
function dt_gia_xd_avg($from, $to)
{
	global $d;
	$result = array('xang' => 0, 'dau' => 0, 'n_xang' => 0, 'n_dau' => 0, 'from' => '', 'to' => '');
	$from = dt_gia_xd_valid_date($from);
	$to = dt_gia_xd_valid_date($to);
	if($from === '') return $result;
	if($to === '' || $to < $from) $to = max($from, date('Y-m-d'));
	dt_gia_xd_ensure_schema();
	$row = $d->rawQueryOne('select avg(nullif(gia_xang,0)) as xang,count(nullif(gia_xang,0)) as n_xang,avg(nullif(gia_dau,0)) as dau,count(nullif(gia_dau,0)) as n_dau
		from #_dt_gia_xd_ngay where ngay between ? and ?', array($from, $to));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được giá xăng dầu theo ngày.');
	return array('xang' => (int)round((float)($row['xang'] ?? 0)), 'dau' => (int)round((float)($row['dau'] ?? 0)),
		'n_xang' => (int)($row['n_xang'] ?? 0), 'n_dau' => (int)($row['n_dau'] ?? 0), 'from' => $from, 'to' => $to);
}

function dt_gia_xd_course_avg($courseId)
{
	global $d;
	static $cache = array();
	$courseId = (int)$courseId;
	if(isset($cache[$courseId])) return $cache[$courseId];
	$course = $courseId > 0 ? $d->rawQueryOne('select ngay_khaigiang,ngay_manhoa from #_dt_khoa where id=?', array($courseId)) : null;
	return $cache[$courseId] = dt_gia_xd_avg($course['ngay_khaigiang'] ?? '', $course['ngay_manhoa'] ?? '');
}

/* Có giá ngày thì giá X/D = bình quân giá ngày (bỏ X1/D1); chưa có thì giữ X1/X2 cũ. */
function dt_gia_xd_apply($input, $ledger, $daily)
{
	$input['gia_xang_tu'] = $ledger['gia_xang_tu'] ?? 0;
	$input['gia_dau_tu'] = $ledger['gia_dau_tu'] ?? 0;
	if((float)($daily['xang'] ?? 0) > 0) { $input['gia_xang'] = (float)$daily['xang']; $input['gia_xang_tu'] = 0; }
	if((float)($daily['dau'] ?? 0) > 0) { $input['gia_dau'] = (float)$daily['dau']; $input['gia_dau_tu'] = 0; }
	return $input;
}

function dt_gia_xd_list($limit = 120)
{
	global $d;
	dt_gia_xd_ensure_schema();
	return (array)$d->rawQuery('select * from #_dt_gia_xd_ngay order by ngay desc limit '.(int)$limit);
}

/* Lưu giá: 1 ngày, hoặc cùng giá cho cả khoảng Từ ngày → Đến ngày (tối đa 92 ngày). */
function dt_gia_xd_save()
{
	global $func;
	$back = 'index.php?com=daotao&act=giaXd';
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$from = dt_gia_xd_valid_date($_POST['ngay'] ?? '');
	$to = dt_gia_xd_valid_date($_POST['den_ngay'] ?? '');
	if($to === '') $to = $from;
	try
	{
		if($from === '' || $to < $from) throw new InvalidArgumentException('Ngày giá xăng dầu không hợp lệ.');
		$days = (int)round((strtotime($to) - strtotime($from)) / 86400) + 1;
		if($days > 92) throw new InvalidArgumentException('Mỗi lần chỉ nhập tối đa 92 ngày.');
		$gasoline = dt_finance_optional_amount($_POST['gia_xang'] ?? '');
		$diesel = dt_finance_optional_amount($_POST['gia_dau'] ?? '');
		for($i = 0; $i < $days; $i++) dt_gia_xd_upsert(date('Y-m-d', strtotime($from.' +'.$i.' day')), $gasoline, $diesel, dt_username());
	}
	catch(InvalidArgumentException $error) { $func->transfer($error->getMessage(), $back, false); }
	dt_audit('config', 'gia_xd', $days, 'Giá XD '.$from.($to !== $from ? '→'.$to : '').': xăng '.$gasoline.' dầu '.$diesel);
	$func->transfer('Đã lưu giá xăng dầu cho '.$days.' ngày.', $back);
}

function dt_gia_xd_delete()
{
	global $d, $func;
	$back = 'index.php?com=daotao&act=giaXd';
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$date = dt_gia_xd_valid_date($_POST['ngay'] ?? '');
	if($date === '') $func->transfer('Ngày không hợp lệ.', $back, false);
	dt_gia_xd_ensure_schema();
	$d->rawQuery('delete from #_dt_gia_xd_ngay where ngay=?', array($date));
	dt_audit('delete', 'gia_xd', 1, 'Xóa giá XD ngày '.$date);
	$func->transfer('Đã xóa giá ngày '.date('d/m/Y', strtotime($date)).'.', $back);
}
